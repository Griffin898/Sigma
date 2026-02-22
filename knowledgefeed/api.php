<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$method = $_SERVER['REQUEST_METHOD'];
$path   = trim($_GET['path'] ?? '', '/');
$parts  = explode('/', $path);
$resource = $parts[0] ?? '';
$param    = $parts[1] ?? '';

// Helper: JSON response
function respond(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function requireAuth(): array {
    $user = currentUser();
    if (!$user) respond(['error' => 'Wymagane logowanie'], 401);
    return $user;
}

function verifyApiCsrf(): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!verifyCsrf($token)) respond(['error' => 'Nieprawidłowy token CSRF'], 403);
}

// ──────────────────────────────────────────────
// GET /api/posts
// ──────────────────────────────────────────────
if ($method === 'GET' && $resource === 'posts') {
    $offset   = max(0, (int)($_GET['offset'] ?? 0));
    $limit    = min(20, max(1, (int)($_GET['limit'] ?? POSTS_PER_PAGE)));
    $category = $_GET['category'] ?? 'all';
    $userId   = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

    $params = [];
    $catJoin = '';
    $catWhere = '';

    if ($category !== 'all') {
        $catJoin  = 'JOIN categories c ON p.category_id = c.id';
        $catWhere = 'AND c.slug = ?';
        $params[] = $category;
    }

    $params[] = $offset;
    $params[] = $limit;

    $likeSelect = $userId
        ? "EXISTS(SELECT 1 FROM likes l2 WHERE l2.post_id = p.id AND l2.user_id = {$userId}) AS user_liked,"
        : "0 AS user_liked,";

    $sql = "
        SELECT p.id, p.title, p.content, p.likes_count, p.views_count, p.ai_generated, p.created_at,
               u.id AS author_id, u.username AS author_username, u.avatar AS author_avatar,
               cat.name AS category_name, cat.slug AS category_slug, cat.color AS category_color,
               {$likeSelect}
               0 AS user_follows
        FROM posts p
        JOIN users u ON p.user_id = u.id
        JOIN categories cat ON p.category_id = cat.id
        {$catJoin}
        WHERE 1=1 {$catWhere}
        ORDER BY p.created_at DESC
        LIMIT ?, ?
    ";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();

    // Add avatar URLs + excerpt
    foreach ($posts as &$post) {
        $post['author_avatar_url'] = avatarUrl($post['author_avatar'], $post['author_username']);
        $post['excerpt'] = excerpt($post['content']);
        $post['created_ago'] = timeAgo($post['created_at']);
        // Check follow status for logged in user
        if ($userId && $post['author_id'] != $userId) {
            $fStmt = db()->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?');
            $fStmt->execute([$userId, $post['author_id']]);
            $post['user_follows'] = (int)(bool)$fStmt->fetch();
        }
    }
    unset($post);

    respond(['posts' => $posts, 'offset' => $offset + $limit]);
}

// ──────────────────────────────────────────────
// GET /api/profile/{username}
// ──────────────────────────────────────────────
if ($method === 'GET' && $resource === 'profile' && $param) {
    $stmt = db()->prepare('SELECT id, username, bio, avatar, created_at FROM users WHERE username = ? AND is_ai = 0');
    $stmt->execute([$param]);
    $profile = $stmt->fetch();

    if (!$profile) respond(['error' => 'Nie znaleziono użytkownika'], 404);

    $uid = (int)$profile['id'];
    $profile['avatar_url'] = avatarUrl($profile['avatar'], $profile['username']);

    // Stats
    $stmt = db()->prepare('SELECT COUNT(*) FROM posts WHERE user_id = ?');
    $stmt->execute([$uid]);
    $profile['posts_count'] = (int)$stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COALESCE(SUM(likes_count),0) FROM posts WHERE user_id = ?');
    $stmt->execute([$uid]);
    $profile['total_likes'] = (int)$stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COUNT(*) FROM follows WHERE following_id = ?');
    $stmt->execute([$uid]);
    $profile['followers_count'] = (int)$stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COUNT(*) FROM follows WHERE follower_id = ?');
    $stmt->execute([$uid]);
    $profile['following_count'] = (int)$stmt->fetchColumn();

    // Is following?
    $currentUid = $_SESSION['user_id'] ?? 0;
    $profile['user_follows'] = 0;
    if ($currentUid && $currentUid != $uid) {
        $stmt = db()->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?');
        $stmt->execute([$currentUid, $uid]);
        $profile['user_follows'] = (int)(bool)$stmt->fetch();
    }

    // Posts
    $stmt = db()->prepare('
        SELECT p.id, p.title, p.content, p.likes_count, p.views_count, p.created_at, p.ai_generated,
               c.name AS category_name, c.slug AS category_slug, c.color AS category_color
        FROM posts p
        JOIN categories c ON p.category_id = c.id
        WHERE p.user_id = ?
        ORDER BY p.created_at DESC LIMIT 20
    ');
    $stmt->execute([$uid]);
    $posts = $stmt->fetchAll();
    foreach ($posts as &$p) {
        $p['excerpt'] = excerpt($p['content']);
        $p['created_ago'] = timeAgo($p['created_at']);
    }
    unset($p);
    $profile['posts'] = $posts;

    respond($profile);
}

// ──────────────────────────────────────────────
// POST /api/posts – create post
// ──────────────────────────────────────────────
if ($method === 'POST' && $resource === 'posts') {
    $user = requireAuth();
    verifyApiCsrf();

    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $title   = trim($input['title'] ?? '');
    $content = trim($input['content'] ?? '');
    $catSlug = trim($input['category'] ?? '');

    if (mb_strlen($title) < 3 || mb_strlen($title) > MAX_TITLE_LEN)
        respond(['error' => 'Tytuł musi mieć 3–255 znaków'], 422);
    if (mb_strlen($content) < 50)
        respond(['error' => 'Treść musi mieć co najmniej 50 znaków'], 422);

    $stmt = db()->prepare('SELECT id FROM categories WHERE slug = ?');
    $stmt->execute([$catSlug]);
    $cat = $stmt->fetch();
    if (!$cat) respond(['error' => 'Nieprawidłowa kategoria'], 422);

    $stmt = db()->prepare('INSERT INTO posts (user_id, title, content, category_id) VALUES (?, ?, ?, ?)');
    $stmt->execute([$user['id'], $title, $content, $cat['id']]);
    $newId = db()->lastInsertId();

    respond(['success' => true, 'post_id' => (int)$newId], 201);
}

// ──────────────────────────────────────────────
// POST /api/like/{post_id}
// ──────────────────────────────────────────────
if ($method === 'POST' && $resource === 'like' && $param) {
    $user = requireAuth();
    verifyApiCsrf();

    $postId = (int)$param;
    $stmt = db()->prepare('SELECT id, likes_count FROM posts WHERE id = ?');
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    if (!$post) respond(['error' => 'Post nie istnieje'], 404);

    // Toggle like
    $stmt = db()->prepare('SELECT 1 FROM likes WHERE user_id = ? AND post_id = ?');
    $stmt->execute([$user['id'], $postId]);
    $exists = $stmt->fetch();

    if ($exists) {
        db()->prepare('DELETE FROM likes WHERE user_id = ? AND post_id = ?')->execute([$user['id'], $postId]);
        db()->prepare('UPDATE posts SET likes_count = GREATEST(0, likes_count - 1) WHERE id = ?')->execute([$postId]);
        $liked = false;
    } else {
        db()->prepare('INSERT IGNORE INTO likes (user_id, post_id) VALUES (?, ?)')->execute([$user['id'], $postId]);
        db()->prepare('UPDATE posts SET likes_count = likes_count + 1 WHERE id = ?')->execute([$postId]);
        $liked = true;
    }

    $stmt = db()->prepare('SELECT likes_count FROM posts WHERE id = ?');
    $stmt->execute([$postId]);
    $count = (int)$stmt->fetchColumn();

    respond(['liked' => $liked, 'count' => $count]);
}

// ──────────────────────────────────────────────
// POST /api/follow/{user_id}
// ──────────────────────────────────────────────
if ($method === 'POST' && $resource === 'follow' && $param) {
    $user = requireAuth();
    verifyApiCsrf();

    $targetId = (int)$param;
    if ($targetId === (int)$user['id']) respond(['error' => 'Nie możesz obserwować siebie'], 422);

    $stmt = db()->prepare('SELECT id FROM users WHERE id = ?');
    $stmt->execute([$targetId]);
    if (!$stmt->fetch()) respond(['error' => 'Użytkownik nie istnieje'], 404);

    $stmt = db()->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?');
    $stmt->execute([$user['id'], $targetId]);
    $exists = $stmt->fetch();

    if ($exists) {
        db()->prepare('DELETE FROM follows WHERE follower_id = ? AND following_id = ?')->execute([$user['id'], $targetId]);
        $following = false;
    } else {
        db()->prepare('INSERT IGNORE INTO follows (follower_id, following_id) VALUES (?, ?)')->execute([$user['id'], $targetId]);
        $following = true;
    }

    respond(['following' => $following]);
}

// ──────────────────────────────────────────────
// GET /api/categories
// ──────────────────────────────────────────────
if ($method === 'GET' && $resource === 'categories') {
    $stmt = db()->query('SELECT id, name, slug, color FROM categories ORDER BY id');
    respond(['categories' => $stmt->fetchAll()]);
}

// ──────────────────────────────────────────────
// POST /api/profile/update
// ──────────────────────────────────────────────
if ($method === 'POST' && $resource === 'profile' && $param === 'update') {
    $user = requireAuth();
    verifyApiCsrf();

    $bio = trim($_POST['bio'] ?? '');
    if (mb_strlen($bio) > MAX_BIO_LEN) respond(['error' => 'Bio za długie (max 500 znaków)'], 422);

    $avatarName = $user['avatar'] ?? null;

    if (!empty($_FILES['avatar']['tmp_name'])) {
        $file = $_FILES['avatar'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp','gif']))
            respond(['error' => 'Dozwolone formaty: jpg, png, webp, gif'], 422);
        if ($file['size'] > 2 * 1024 * 1024)
            respond(['error' => 'Plik za duży (max 2MB)'], 422);

        $dir = __DIR__ . '/avatars/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $avatarName = $user['id'] . '_' . time() . '.' . $ext;
        move_uploaded_file($file['tmp_name'], $dir . $avatarName);
    }

    db()->prepare('UPDATE users SET bio = ?, avatar = ? WHERE id = ?')
        ->execute([$bio, $avatarName, $user['id']]);

    respond(['success' => true, 'avatar_url' => avatarUrl($avatarName, $user['username'])]);
}

// ──────────────────────────────────────────────
// POST /api/generate-ai-post (cron endpoint)
// ──────────────────────────────────────────────
if ($method === 'POST' && $resource === 'generate-ai-post') {
    $secret = $_SERVER['HTTP_X_CRON_SECRET'] ?? '';
    if ($secret !== (getenv('CRON_SECRET') ?: 'change-me-in-production'))
        respond(['error' => 'Brak autoryzacji'], 403);

    $posts = [
        [
            'title' => 'Mikronawyyki: Jak małe zmiany tworzą wielkie rezultaty',
            'content' => "## Siła mikronawyków\n\nJames Clear w książce „Atomowe nawyki" opisuje zasadę 1% – jeśli każdego dnia poprawiasz się o zaledwie 1%, po roku jesteś 37 razy lepszy. To matematyka wykładnicza zastosowana do ludzkiego rozwoju.\n\n### Co to jest mikronawyyk?\n\nMikronawyki to najmniejsze możliwe wersje nawyków, które chcesz zbudować. Zamiast „będę ćwiczyć 1 godzinę dziennie", zacznij od „zrobię 2 pompki po przebudzeniu". Zamiast „przeczytam 30 stron", zacznij od „otworzę książkę i przeczytam pierwsze zdanie".\n\n### Dlaczego małe zmiany działają?\n\nMózg opiera się dużym zmianom – to mechanizm ewolucyjny. Małe kroki omijaą ten opór. Co więcej, każde wykonanie mikronawyku buduje tożsamość: „Jestem osobą, która ćwiczy/czyta/medytuje".\n\n### Technika stosu nawyków\n\nPołącz nowy nawyk z istniejącym: „Po wylaniu porannej kawy – napiszę 3 zdania w dzienniku wdzięczności." Istniejący nawyk staje się wyzwalaczem nowego.\n\n### Środowisko projektowanie\n\nClear podkreśla: zmień środowisko, nie siebie. Jeśli chcesz czytać więcej, połóż książkę na poduszce. Jeśli chcesz jeść zdrowo, usunie niezdrowe jedzenie z zasięgu wzroku.\n\nRozpoczyna się od jednego małego kroku. Dziś.",
            'category_slug' => 'rozwoj',
        ],
        [
            'title' => 'Cloud Computing 2025: Trendy, które zmienią Twój biznes',
            'content' => "## Chmura jako fundament nowoczesnego biznesu\n\nRynek cloud computing przekroczył w 2024 roku wartość 600 miliardów dolarów i nie zwalnia. Co czeka nas w najbliższych latach i jak przygotować firmę na te zmiany?\n\n### Edge Computing zyskuje na znaczeniu\n\nZamiast przesyłać wszystkie dane do centralnych data center, edge computing przetwarza je jak najbliżej źródła. Dla IoT, autonomicznych pojazdów i aplikacji wymagających ultra-niskiego opóźnienia to nie przyszłość – to teraźniejszość.\n\n### Serverless i Function-as-a-Service\n\nModel serverless eliminuje zarządzanie infrastrukturą. Płacisz wyłącznie za rzeczywiste wykonania funkcji. AWS Lambda, Google Cloud Functions, Azure Functions – te technologie demokratyzują dostęp do skalowalnej infrastruktury dla startupów.\n\n### Multi-Cloud jako strategia\n\n87% dużych firm używa dziś więcej niż jednego dostawcy chmury. Unikanie vendor lock-in, optymalizacja kosztów i regulatory compliance to główne motywatory.\n\n### FinOps – zarządzanie kosztami chmury\n\nŚrednie firmy marnują 30% budżetu cloud na nieużywane zasoby. FinOps to praktyka łącząca finanse, technologię i biznes dla optymalizacji wydatków chmurowych.\n\nChmura to nie produkt – to strategia transformacji.",
            'category_slug' => 'technologia',
        ],
    ];

    $post = $posts[array_rand($posts)];
    $stmt = db()->prepare('SELECT id FROM categories WHERE slug = ?');
    $stmt->execute([$post['category_slug']]);
    $cat = $stmt->fetch();

    if ($cat) {
        db()->prepare('INSERT INTO posts (user_id, title, content, category_id, ai_generated) VALUES (?, ?, ?, ?, 1)')
            ->execute([AI_USER_ID, $post['title'], $post['content'], $cat['id']]);
        respond(['success' => true, 'message' => 'Post AI wygenerowany']);
    }

    respond(['error' => 'Błąd generowania'], 500);
}

respond(['error' => 'Nie znaleziono endpointu'], 404);

// ─── Helpers ────────────────────────────────
function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'przed chwilą';
    if ($diff < 3600) return floor($diff / 60) . ' min. temu';
    if ($diff < 86400) return floor($diff / 3600) . ' godz. temu';
    if ($diff < 604800) return floor($diff / 86400) . ' dni temu';
    return date('d.m.Y', strtotime($datetime));
}
