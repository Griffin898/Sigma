<?php
// KnowledgeFeed – Konfiguracja
define('DB_HOST', 'localhost');
define('DB_NAME', 'knowledgefeed');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'KnowledgeFeed');
define('APP_URL', 'http://localhost/knowledgefeed');
define('APP_VERSION', '1.0.0');

define('POSTS_PER_PAGE', 10);
define('MAX_TITLE_LEN', 255);
define('MAX_BIO_LEN', 500);
define('MIN_PASSWORD_LEN', 8);
define('AI_USER_ID', 1); // ID konta AI w bazie

// Sesja
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Połączenie z bazą danych (singleton PDO)
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Błąd połączenia z bazą danych']));
        }
    }
    return $pdo;
}

// Aktualnie zalogowany użytkownik
function currentUser(): ?array {
    if (!isset($_SESSION['user_id'])) return null;
    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare('SELECT id, username, email, avatar, bio FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

// CSRF token
function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verifyCsrf(string $token): bool {
    return hash_equals($_SESSION['csrf'] ?? '', $token);
}

// Sanitize output
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Avatar URL (inicjały jeśli brak)
function avatarUrl(?string $avatar, string $username): string {
    if ($avatar && file_exists(__DIR__ . '/avatars/' . $avatar)) {
        return APP_URL . '/avatars/' . urlencode($avatar);
    }
    return 'https://ui-avatars.com/api/?name=' . urlencode($username) . '&background=6366f1&color=fff&size=96';
}

// Skróć tekst
function excerpt(string $text, int $len = 180): string {
    $text = preg_replace('/#{1,6}\s+/', '', $text); // usuń nagłówki markdown
    $text = preg_replace('/\*{1,2}([^*]+)\*{1,2}/', '$1', $text); // usuń bold/italic
    $text = strip_tags($text);
    if (mb_strlen($text) <= $len) return $text;
    return mb_substr($text, 0, $len) . '…';
}
