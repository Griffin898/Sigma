<?php
require_once 'config.php';

$user = currentUser();
$csrf = csrfToken();

// Load categories
$categories = db()->query('SELECT id, name, slug, color FROM categories ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> – Wiedza w Twoich rękach</title>
<meta name="description" content="Platforma społecznościowa z treściami edukacyjnymi z zakresu technologii, biznesu, nauki i produktywności.">
<link rel="stylesheet" href="style.css">
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#6366f1">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'><rect width='40' height='40' rx='12' fill='%236366f1'/><path d='M10 20 L20 10 L30 20 L20 30 Z' fill='white' opacity='.9'/><circle cx='20' cy='20' r='5' fill='%236366f1'/></svg>">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar glass">
    <div class="nav-inner">
        <a href="index.php" class="nav-logo">
            <svg width="28" height="28" viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="10" fill="#6366f1"/>
                <path d="M10 20 L20 10 L30 20 L20 30 Z" fill="white" opacity="0.9"/>
                <circle cx="20" cy="20" r="5" fill="#6366f1"/>
            </svg>
            <span><?= APP_NAME ?></span>
        </a>

        <button class="hamburger" id="hamburger" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>

        <div class="nav-links" id="navLinks">
            <?php if ($user): ?>
            <button class="btn btn-ghost" id="newPostBtn">✏️ Nowy post</button>
            <a href="#profile" class="nav-user" id="profileBtn" data-username="<?= e($user['username']) ?>">
                <img src="<?= e(avatarUrl($user['avatar'], $user['username'])) ?>"
                     alt="<?= e($user['username']) ?>" class="nav-avatar">
                <span><?= e($user['username']) ?></span>
            </a>
            <a href="auth.php?action=logout" class="btn btn-ghost" onclick="logout(event)">Wyloguj</a>
            <?php else: ?>
            <a href="auth.php?action=login" class="btn btn-ghost">Zaloguj</a>
            <a href="auth.php?action=register" class="btn btn-primary">Dołącz</a>
            <?php endif; ?>
            <button class="theme-toggle" id="themeToggle" aria-label="Zmień motyw">🌙</button>
        </div>
    </div>
</nav>

<!-- MAIN LAYOUT -->
<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-section">
            <h3 class="sidebar-title">Kategorie</h3>
            <ul class="category-list">
                <li>
                    <button class="category-btn active" data-slug="all">
                        <span class="cat-dot" style="background:#6366f1"></span>
                        Wszystkie
                    </button>
                </li>
                <?php foreach ($categories as $cat): ?>
                <li>
                    <button class="category-btn" data-slug="<?= e($cat['slug']) ?>">
                        <span class="cat-dot" style="background:<?= e($cat['color']) ?>"></span>
                        <?= e($cat['name']) ?>
                    </button>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php if ($user): ?>
        <div class="sidebar-section">
            <h3 class="sidebar-title">Twój profil</h3>
            <div class="sidebar-profile">
                <img src="<?= e(avatarUrl($user['avatar'], $user['username'])) ?>"
                     alt="<?= e($user['username']) ?>" class="sidebar-avatar">
                <div>
                    <strong><?= e($user['username']) ?></strong>
                    <?php if ($user['bio']): ?>
                    <p class="sidebar-bio"><?= e(mb_substr($user['bio'], 0, 80)) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <button class="btn btn-outline btn-full" onclick="showProfile('<?= e($user['username']) ?>')">
                Mój profil
            </button>
        </div>
        <?php endif; ?>

        <div class="sidebar-section">
            <h3 class="sidebar-title">O aplikacji</h3>
            <p class="sidebar-meta">KnowledgeFeed to platforma do dzielenia się wiedzą. Posty AI są generowane automatycznie.</p>
        </div>
    </aside>

    <!-- MAIN FEED -->
    <main class="feed-main">
        <div class="feed-header">
            <h2 id="feedTitle">📚 Aktualności</h2>
        </div>

        <div id="postsFeed" class="posts-feed"></div>

        <div id="loadingSpinner" class="spinner-wrap" style="display:none">
            <div class="spinner"></div>
        </div>

        <div id="noMorePosts" class="no-more" style="display:none">
            ✨ To wszystkie posty w tej kategorii
        </div>
    </main>
</div>

<!-- MODAL: New Post -->
<div class="modal-overlay" id="newPostModal" style="display:none">
    <div class="modal glass">
        <div class="modal-header">
            <h3>Nowy post</h3>
            <button class="modal-close" onclick="closeModal('newPostModal')">✕</button>
        </div>
        <form id="newPostForm" novalidate>
            <div class="form-group">
                <label>Tytuł</label>
                <input type="text" id="postTitle" placeholder="Tytuł posta..." maxlength="255" required>
            </div>
            <div class="form-group">
                <label>Kategoria</label>
                <select id="postCategory">
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Treść <small>(obsługuje Markdown)</small></label>
                <textarea id="postContent" rows="10" placeholder="## Nagłówek&#10;&#10;Treść posta (min. 50 znaków)..." required></textarea>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('newPostModal')">Anuluj</button>
                <button type="submit" class="btn btn-primary">Opublikuj</button>
            </div>
            <div id="postError" class="alert alert-error" style="display:none"></div>
        </form>
    </div>
</div>

<!-- MODAL: Profile -->
<div class="modal-overlay" id="profileModal" style="display:none">
    <div class="modal glass modal-wide">
        <div class="modal-header">
            <h3 id="profileModalTitle">Profil</h3>
            <button class="modal-close" onclick="closeModal('profileModal')">✕</button>
        </div>
        <div id="profileContent" class="profile-content"></div>
    </div>
</div>

<!-- MODAL: Post Detail -->
<div class="modal-overlay" id="postModal" style="display:none">
    <div class="modal glass modal-wide">
        <div class="modal-header">
            <h3 id="postModalTitle">Post</h3>
            <button class="modal-close" onclick="closeModal('postModal')">✕</button>
        </div>
        <div id="postContent" class="post-full-content"></div>
    </div>
</div>

<!-- PWA Install Banner -->
<div id="installBanner" class="install-banner glass" style="display:none">
    <span>📱 Zainstaluj KnowledgeFeed jako aplikację!</span>
    <button class="btn btn-primary btn-sm" id="installBtn">Zainstaluj</button>
    <button class="btn btn-ghost btn-sm" onclick="document.getElementById('installBanner').style.display='none'">✕</button>
</div>

<script>
// Pass PHP data to JS
const APP = {
    csrf: '<?= e($csrf) ?>',
    isLoggedIn: <?= $user ? 'true' : 'false' ?>,
    currentUser: <?= $user ? json_encode(['id' => $user['id'], 'username' => $user['username']]) : 'null' ?>
};
</script>
<script src="script.js"></script>

<?php
// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}
?>

</body>
</html>
