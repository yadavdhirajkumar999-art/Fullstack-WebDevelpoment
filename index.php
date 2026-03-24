<?php
declare(strict_types=1);
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        flash('Invalid request token. Delete was blocked.', 'danger');
        header('Location: index.php');
        exit;
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id && deleteBook($mysqli, (int)$id)) {
        flash('Book deleted successfully.');
    } else {
        flash('Failed to delete book.', 'danger');
    }
    header('Location: index.php');
    exit;
}

$flash = getFlash();
$searchTerm = cleanText($_GET['search'] ?? '');
$genre = cleanText($_GET['genre'] ?? '');
$year = cleanText($_GET['year'] ?? '');
$books = searchBooks($mysqli, $searchTerm, $genre, $year);
$csrfToken = generateCsrfToken();
$pageTitle = APP_NAME . ' - Collection';
$showSidebar = true;
$activePage = 'index';
require 'templates/header.php';
?>
<div class="main-content">
    <div class="content-header">
        <h1><i class="fas fa-book-open"></i> Book Collection</h1>
        <a href="add.php" class="btn-add">
            <i class="fas fa-plus"></i> Add New Book
        </a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="search-panel">
        <form class="search-form" method="get">
            <div class="search-grid">
                <div class="search-field">
                    <label><i class="fas fa-search"></i> Search Title / Author / ISBN</label>
                    <div class="input-wrapper">
                        <input type="text" name="search" id="searchInput" placeholder="Enter title, author, or ISBN..." value="<?= e($searchTerm) ?>">
                        <div id="suggestions" class="autocomplete-suggestions"></div>
                    </div>
                </div>

                <div class="search-field">
                    <label><i class="fas fa-tag"></i> Genre</label>
                    <select name="genre">
                        <option value="">All Genres</option>
                        <option value="Sci-Fi" <?= $genre === 'Sci-Fi' ? 'selected' : '' ?>>Sci-Fi</option>
                    </select>
                </div>

                <div class="search-field">
                    <label><i class="fas fa-calendar"></i> Year</label>
                    <input type="number" name="year" placeholder="Publication year" min="1900" max="2100" value="<?= e($year) ?>">
                </div>

                <div class="search-actions">
                    <button type="submit" class="btn-search"><i class="fas fa-search"></i> Search</button>
                    <a href="index.php" class="btn-clear"><i class="fas fa-times"></i> Clear</a>
                </div>
            </div>
        </form>
    </div>

    <div class="books-grid">
        <?php $hasBooks = false; while ($book = $books->fetch_assoc()): $hasBooks = true; ?>
            <div class="book-card">
                <div class="book-cover"><i class="fas fa-book"></i></div>
                <div class="book-details">
                    <h3 class="book-title"><?= e($book['title']) ?></h3>
                    <p class="book-author"><i class="fas fa-user"></i> <?= e($book['author']) ?></p>
                    <div class="book-meta">
                        <span class="badge-genre"><i class="fas fa-tag"></i> <?= e($book['genre']) ?></span>
                        <span class="badge-year"><i class="fas fa-calendar"></i> <?= e((string)$book['year_published']) ?></span>
                    </div>
                    <p class="book-isbn"><i class="fas fa-barcode"></i> ISBN: <?= e($book['isbn']) ?></p>
                </div>
                <div class="book-actions">
                    <a href="edit.php?id=<?= (int)$book['id'] ?>" class="btn-edit"><i class="fas fa-edit"></i> Edit</a>
                    <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this book?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$book['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <button type="submit" class="btn-delete"><i class="fas fa-trash"></i> Delete</button>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>

        <?php if (!$hasBooks): ?>
            <div class="no-books">
                <i class="fas fa-folder-open"></i>
                <h3>No books found</h3>
                <p>Try changing your search filters or add a new book.</p>
                <a href="add.php" class="btn-add"><i class="fas fa-plus"></i> Add Your First Book</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require 'templates/footer.php'; ?>
