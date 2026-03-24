<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function cleanText(?string $value): string
{
    return trim((string)$value);
}

function validateBookData(array $input): array
{
    $errors = [];

    $title = cleanText($input['title'] ?? '');
    $author = cleanText($input['author'] ?? '');
    $genre = cleanText($input['genre'] ?? '');
    $yearRaw = cleanText($input['year'] ?? '');
    $isbn = cleanText($input['isbn'] ?? '');

    if ($title === '' || mb_strlen($title) < 2 || mb_strlen($title) > 255) {
        $errors[] = 'Title must be between 2 and 255 characters.';
    }

    if ($author === '' || mb_strlen($author) < 2 || mb_strlen($author) > 255) {
        $errors[] = 'Author must be between 2 and 255 characters.';
    }

    if ($genre === '' || mb_strlen($genre) > 100) {
        $errors[] = 'Genre is required.';
    }

    $year = filter_var($yearRaw, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1900, 'max_range' => 2100]
    ]);
    if ($year === false) {
        $errors[] = 'Year must be a number between 1900 and 2100.';
    }

    if ($isbn !== '' && !preg_match('/^[0-9Xx\- ]{10,20}$/', $isbn)) {
        $errors[] = 'ISBN must be 10 to 20 characters and contain only numbers, spaces, hyphens, or X.';
    }

    return [
        'errors' => $errors,
        'data' => [
            'title' => $title,
            'author' => $author,
            'genre' => $genre,
            'year' => $year === false ? 0 : (int)$year,
            'isbn' => $isbn,
        ]
    ];
}

function addBook(mysqli $mysqli, string $title, string $author, string $genre, int $year, string $isbn): bool
{
    $stmt = $mysqli->prepare('INSERT INTO scifi_books (title, author, genre, year_published, isbn) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('sssis', $title, $author, $genre, $year, $isbn);
    return $stmt->execute();
}

function updateBook(mysqli $mysqli, int $id, string $title, string $author, string $genre, int $year, string $isbn): bool
{
    $stmt = $mysqli->prepare('UPDATE scifi_books SET title=?, author=?, genre=?, year_published=?, isbn=? WHERE id=?');
    $stmt->bind_param('sssisi', $title, $author, $genre, $year, $isbn, $id);
    return $stmt->execute();
}

function deleteBook(mysqli $mysqli, int $id): bool
{
    $stmt = $mysqli->prepare('DELETE FROM scifi_books WHERE id = ?');
    $stmt->bind_param('i', $id);
    return $stmt->execute();
}

function getBookById(mysqli $mysqli, int $id): ?array
{
    $stmt = $mysqli->prepare('SELECT * FROM scifi_books WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    return $book ?: null;
}

function searchBooks(mysqli $mysqli, string $searchTerm = '', string $genre = '', string $year = ''): mysqli_result
{
    $where = [];
    $params = [];
    $types = '';

    if ($genre !== '') {
        $where[] = 'genre = ?';
        $params[] = $genre;
        $types .= 's';
    }

    if ($year !== '') {
        $validYear = filter_var($year, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1900, 'max_range' => 2100]
        ]);
        if ($validYear !== false) {
            $where[] = 'year_published = ?';
            $params[] = $validYear;
            $types .= 'i';
        }
    }

    if ($searchTerm !== '') {
        $where[] = '(title LIKE ? OR author LIKE ? OR isbn LIKE ?)';
        $like = '%' . $searchTerm . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= 'sss';
    }

    $sql = 'SELECT * FROM scifi_books';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY added_on DESC, title ASC';

    $stmt = $mysqli->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}

function autocompleteSearch(mysqli $mysqli, string $term): array
{
    $term = '%' . $term . '%';
    $stmt = $mysqli->prepare('SELECT DISTINCT title, author FROM scifi_books WHERE title LIKE ? OR author LIKE ? ORDER BY title ASC LIMIT 8');
    $stmt->bind_param('ss', $term, $term);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = [];

    while ($row = $result->fetch_assoc()) {
        $items[] = [
            'label' => $row['title'] . ' — ' . $row['author'],
            'value' => $row['title']
        ];
    }

    return $items;
}

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function createCaptcha(): array
{
    $a = random_int(1, 9);
    $b = random_int(1, 9);

    $_SESSION['captcha_question'] = $a . ' + ' . $b . ' = ?';
    $_SESSION['captcha_answer'] = (string)($a + $b);

    return [
        'question' => $_SESSION['captcha_question']
    ];
}

function getCaptcha(): array
{
    if (empty($_SESSION['captcha_question']) || !isset($_SESSION['captcha_answer'])) {
        return createCaptcha();
    }

    return [
        'question' => $_SESSION['captcha_question']
    ];
}

function refreshCaptcha(): array
{
    unset($_SESSION['captcha_question'], $_SESSION['captcha_answer']);
    return createCaptcha();
}

function generateCaptcha(): array
{
    return getCaptcha();
}

function verifyCaptcha(?string $answer): bool
{
    if (!isset($_SESSION['captcha_answer'])) {
        return false;
    }

    return trim((string)$answer) === (string)$_SESSION['captcha_answer'];
}

function findUserByUsername(mysqli $mysqli, string $username): ?array
{
    $stmt = $mysqli->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    return $user ?: null;
}

function registerUser(mysqli $mysqli, string $username, string $password): bool
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $mysqli->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
    $stmt->bind_param('ss', $username, $hash);
    return $stmt->execute();
}

function validateUserData(array $input): array
{
    $errors = [];
    $username = cleanText($input['username'] ?? '');
    $password = (string)($input['password'] ?? '');
    $confirmPassword = (string)($input['confirm_password'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username must be 3 to 30 characters and use only letters, numbers, and underscores.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    return [
        'errors' => $errors,
        'data' => [
            'username' => $username,
            'password' => $password,
        ]
    ];
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
