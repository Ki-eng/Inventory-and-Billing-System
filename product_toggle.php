<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'Method not allowed']));
}
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit(json_encode(['error' => 'Forbidden']));
}
csrf_check();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit(json_encode(['error' => 'Invalid product']));
}

$pdo->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
echo json_encode(['ok' => true]);