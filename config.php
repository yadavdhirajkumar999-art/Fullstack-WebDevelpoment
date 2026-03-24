<?php
declare(strict_types=1);

// Hide notices/warnings on the live coursework site.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '0');

// Update these values for your student server.
define('DB_HOST', 'localhost');
define('DB_USER', '2437617');
define('DB_PASS', '@dhiraj789');
define('DB_NAME', 'db2437617');

define('APP_NAME', 'Sci-Fi Library');
define('BASE_URL', ''); // e.g. '/~2437617/Fullstack_fixed_secure'

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $mysqli->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Database connection failed. Check your database settings in config.php.');
}

$mysqli->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$mysqli->query("CREATE TABLE IF NOT EXISTS scifi_books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    genre VARCHAR(100) NOT NULL,
    year_published INT NOT NULL,
    isbn VARCHAR(20) DEFAULT '',
    added_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$checkBooks = $mysqli->query("SELECT COUNT(*) AS c FROM scifi_books")->fetch_assoc();
if ((int)$checkBooks['c'] === 0) {
    $seedBooks = [
        ['Dune', 'Frank Herbert', 'Sci-Fi', 1965, '9780441172719'],
        ['Foundation', 'Isaac Asimov', 'Sci-Fi', 1951, '9780553293357'],
        ['Neuromancer', 'William Gibson', 'Sci-Fi', 1984, '9780441569595'],
        ['The Left Hand of Darkness', 'Ursula K. Le Guin', 'Sci-Fi', 1969, '9780441478125'],
        ["Ender's Game", 'Orson Scott Card', 'Sci-Fi', 1985, '9780812550702'],
        ['Snow Crash', 'Neal Stephenson', 'Sci-Fi', 1992, '9780553380958']
    ];

    $stmt = $mysqli->prepare('INSERT INTO scifi_books (title, author, genre, year_published, isbn) VALUES (?, ?, ?, ?, ?)');
    foreach ($seedBooks as $book) {
        $stmt->bind_param('sssis', $book[0], $book[1], $book[2], $book[3], $book[4]);
        $stmt->execute();
    }
}
