<?php
declare(strict_types=1);
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';

requireLogin();

$errors = [];
$formData = ['title' => '', 'author' => '', 'genre' => 'Sci-Fi', 'year' => '', 'isbn' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request token. Please refresh and try again.';
    }

    $validation = validateBookData($_POST);
    $errors = array_merge($errors, $validation['errors']);
    $formData = $validation['data'];

    if (!$errors) {
        if (addBook($mysqli, $formData['title'], $formData['author'], $formData['genre'], $formData['year'], $formData['isbn'])) {
            flash('Book added successfully.');
            header('Location: index.php');
            exit;
        }
        $errors[] = 'Failed to add book.';
    }
}

$csrfToken = generateCsrfToken();
$pageTitle = APP_NAME . ' - Add Book';
$showSidebar = true;
$activePage = 'add';
require 'templates/header.php';
?>
<div class="main-content">
    <div class="content-header">
        <h1><i class="fas fa-plus-circle"></i> Add New Book</h1>
        <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Collection</a>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="form-container">
        <form method="post" class="book-form">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="form-section">
                <h3><i class="fas fa-book"></i> Book Information</h3>

                <div class="form-row">
                    <div class="form-group">
                        <label for="title"><i class="fas fa-heading"></i> Book Title *</label>
                        <input type="text" id="title" name="title" value="<?= e($formData['title']) ?>" maxlength="255" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="author"><i class="fas fa-user"></i> Author *</label>
                        <input type="text" id="author" name="author" value="<?= e($formData['author']) ?>" maxlength="255" required>
                    </div>
                    <div class="form-group">
                        <label for="genre"><i class="fas fa-tag"></i> Genre *</label>
                        <select id="genre" name="genre" required>
                            <option value="Sci-Fi" <?= $formData['genre'] === 'Sci-Fi' ? 'selected' : '' ?>>Sci-Fi</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="year"><i class="fas fa-calendar"></i> Publication Year *</label>
                        <input type="number" id="year" name="year" min="1900" max="2100" value="<?= e((string)$formData['year']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="isbn"><i class="fas fa-barcode"></i> ISBN</label>
                        <input type="text" id="isbn" name="isbn" value="<?= e($formData['isbn']) ?>" maxlength="20">
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Add Book</button>
                <a href="index.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php require 'templates/footer.php'; ?>
