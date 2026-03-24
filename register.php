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
$username = '';

$captcha = getCaptcha();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validation = validateUserData($_POST);
    $errors = $validation['errors'];
    $username = $validation['data']['username'];

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request token. Please try again.';
    }

    if (!verifyCaptcha($_POST['captcha'] ?? null)) {
        $errors[] = 'Captcha answer is incorrect.';
    }

    if (!$errors && findUserByUsername($mysqli, $username)) {
        $errors[] = 'That username already exists.';
    }

    if (!$errors) {
        registerUser($mysqli, $username, $validation['data']['password']);
        unset($_SESSION['captcha_question'], $_SESSION['captcha_answer']);
        flash('Registration successful. You can now log in.', 'success');
        header('Location: login.php');
        exit;
    }

    if ($errors) {
        $captcha = refreshCaptcha();
    }
}

$csrfToken = generateCsrfToken();
$pageTitle = APP_NAME . ' - Register';
$bodyClass = 'login-body';
$showSidebar = false;
require 'templates/header.php';
?>
<div class="stars"></div>
<div class="twinkling"></div>

<div class="login-container">
    <div class="login-card">
        <div class="text-center mb-4">
            <div class="login-icon"><i class="fas fa-user-astronaut fa-4x"></i></div>
            <h1 class="login-title">Create Account</h1>
            <p class="login-subtitle">Passwords are hashed with password_hash()</p>
        </div>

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

            <label class="form-label text-light" for="confirm_password">Confirm Password</label>
            <input class="form-control mb-3" type="password" id="confirm_password" name="confirm_password" required>

            <label class="form-label text-light" for="captcha">Captcha: <?= e($captcha['question']) ?></label>
            <input class="form-control mb-4" type="text" id="captcha" name="captcha" required>

            <button type="submit" class="btn-enter">
                <span>Register</span>
                <i class="fas fa-user-plus"></i>
            </button>
        </form>

        <p class="text-center mt-4 text-light">Already have an account? <a href="login.php">Login here</a></p>
    </div>
</div>
<?php require 'templates/footer.php'; ?>
