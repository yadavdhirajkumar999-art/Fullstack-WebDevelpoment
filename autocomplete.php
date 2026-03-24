<?php
declare(strict_types=1);
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';

requireLogin();
header('Content-Type: application/json; charset=utf-8');

$term = cleanText($_GET['term'] ?? '');
if (mb_strlen($term) < 2) {
    echo json_encode([]);
    exit;
}

echo json_encode(autocompleteSearch($mysqli, $term), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
