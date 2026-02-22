<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$action = $_GET['action'] ?? 'login';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? '')) {
        $errors[] = 'Nieprawidłowy token CSRF. Odśwież stronę.';
    } else {
        $action = $_POST['action'] ?? 'login';

        if ($action === 'register') {
            $username = trim($_POST['username'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $bio      = trim($_POST['bio'] ?? '');

            // Walidacja
            if (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
                $errors[] = 'Nazwa użytkownika musi mieć 3–50 znaków.';
            }
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                $errors[] = 'Nazwa użytkownika może zawierać tylko litery, cyfry i _.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Nieprawidłowy adres email.';
            }
            if (mb_strlen($password) < MIN_PASSWORD_LEN) {
                $errors[] = 'Hasło musi mieć co najmniej ' . MIN_PASSWORD_LEN . ' znaków.';
            }
            if (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
                $errors[] = 'Hasło musi zawierać co najmniej jedną wielką literę i cyfrę.';
            }

            if (empty($errors)) {
                // Sprawdź unikalność
                $stmt = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
                $stmt->execute([$username, $email]);
                if ($stmt->fetch()) {
                    $errors[] = 'Podana nazwa użytkownika lub email jest już zajęta.';
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                    $stmt = db()->prepare('INSERT INTO users (username, email, password_hash, bio) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$username, $email, $hash, $bio]);
                    $newId = db()->lastInsertId();

                    $_SESSION['user_id'] = $newId;
                    header('Location: index.php');
                    exit;
                }
            }
        } elseif ($action === 'login') {
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ? AND is_ai = 0');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors[] = 'Nieprawidłowy email lub hasło.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                header('Location: index.php');
                exit;
            }
        }
    }
}

$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $action === 'register' ? 'Rejestracja' : 'Logowanie' ?> – <?= APP_NAME ?></title>
<link rel="stylesheet" href="style.css">
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#6366f1">
</head>
<body class="auth-page">
<div class="auth-container">
    <div class="auth-card glass">
        <div class="auth-logo">
            <svg width="40" height="40" viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="12" fill="#6366f1"/>
                <path d="M10 20 L20 10 L30 20 L20 30 Z" fill="white" opacity="0.9"/>
                <circle cx="20" cy="20" r="5" fill="#6366f1"/>
            </svg>
            <h1><?= APP_NAME ?></h1>
        </div>
        <p class="auth-tagline">Platforma wiedzy dla ciekawych świata</p>

        <div class="auth-tabs">
            <a href="auth.php?action=login" class="tab-btn <?= $action === 'login' ? 'active' : '' ?>">Logowanie</a>
            <a href="auth.php?action=register" class="tab-btn <?= $action === 'register' ? 'active' : '' ?>">Rejestracja</a>
        </div>

        <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= e($err) ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($action === 'login'): ?>
        <form method="POST" class="auth-form" novalidate>
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="twoj@email.pl" required
                       value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Hasło</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Zaloguj się</button>
        </form>
        <p class="auth-hint">Konta testowe: <code>anna@example.com</code> / <code>TestUser123</code></p>

        <?php else: ?>
        <form method="POST" class="auth-form" novalidate>
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="register">
            <div class="form-group">
                <label for="username">Nazwa użytkownika</label>
                <input type="text" id="username" name="username" placeholder="jan_kowalski"
                       pattern="[a-zA-Z0-9_]+" minlength="3" maxlength="50" required
                       value="<?= e($_POST['username'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="twoj@email.pl" required
                       value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Hasło <small>(min. 8 znaków, 1 wielka litera, 1 cyfra)</small></label>
                <input type="password" id="password" name="password" placeholder="••••••••"
                       minlength="8" required>
            </div>
            <div class="form-group">
                <label for="bio">Bio <small>(opcjonalne)</small></label>
                <textarea id="bio" name="bio" placeholder="Kilka słów o sobie..." maxlength="<?= MAX_BIO_LEN ?>" rows="2"><?= e($_POST['bio'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Zarejestruj się</button>
        </form>
        <?php endif; ?>
    </div>
</div>
<script>
// Theme from storage
if (localStorage.getItem('theme') === 'dark' || 
    (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
    document.body.classList.add('dark');
}
</script>
</body>
</html>
