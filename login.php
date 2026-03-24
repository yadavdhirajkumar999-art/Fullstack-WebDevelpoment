<?php
declare(strict_types=1);
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$flash = getFlash();
$username = '';

$captcha = getCaptcha();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanText($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request token. Please try again.';
    }

    if (!verifyCaptcha($_POST['captcha'] ?? null)) {
        $errors[] = 'Captcha answer is incorrect.';
    }

    if ($username === '' || $password === '') {
        $errors[] = 'Username and password are required.';
    }

    if (!$errors) {
        $user = findUserByUsername($mysqli, $username);
        if ($user && password_verify($password, $user['password_hash'])) {
            loginUser($user);
            unset($_SESSION['captcha_question'], $_SESSION['captcha_answer']);
            flash('Login successful. Welcome back, ' . $user['username'] . '!');
            header('Location: index.php');
            exit;
        }
        $errors[] = 'Invalid username or password.';
    }

    if ($errors) {
        $captcha = refreshCaptcha();
    }
}

$csrfToken = generateCsrfToken();
$pageTitle = APP_NAME . ' - Login';
$bodyClass = 'login-body';
$showSidebar = false;
require 'templates/header.php';
?>
<div class="stars"></div>
<div class="twinkling"></div>

<div class="login-container">
    <div class="login-card">
        <div class="text-center mb-4">
            <div class="login-icon">
                <i class="fas fa-book-open-reader fa-4x"></i>
            </div>
            <h1 class="login-title"><?= e(APP_NAME) ?></h1>
            <p class="login-subtitle">Secure PHP + MySQL coursework project</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="stack-form" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <label class="form-label text-light" for="username">Username</label>
            <input class="form-control mb-3" type="text" id="username" name="username" maxlength="30" value="<?= e($username) ?>" required>

            <label class="form-label text-light" for="password">Password</label>
            <input class="form-control mb-3" type="password" id="password" name="password" required>

            <label class="form-label text-light" for="captcha">Captcha: <?= e($captcha['question']) ?></label>
            <input class="form-control mb-4" type="text" id="captcha" name="captcha" required>

            <button type="submit" class="btn-enter">
                <span>Login</span>
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <p class="text-center mt-4 text-light">No account yet? <a href="register.php">Create one</a></p>
    </div>
</div>
<?php require 'templates/footer.php'; ?>
