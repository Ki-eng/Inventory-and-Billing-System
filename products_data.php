<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    exit(json_encode(['error' => 'Unauthorized']));
}

$q = trim($_GET['q'] ?? '');
// Make % and _ typed by the user count as normal characters, not wildcards
$safe = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
$like = '%' . $safe . '%';

$sql = 'SELECT p.id, p.sku, p.name, p.price, p.stock, p.reorder_level, p.is_active,
               c.name AS category
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE (p.name LIKE ? OR p.sku LIKE ?)';
if (($_GET['low'] ?? '') === '1') {
    $sql .= ' AND p.stock <= p.reorder_level AND p.is_active = 1';
}
if (($_GET['active'] ?? '') === '1') {
    $sql .= ' AND p.is_active = 1';
}
$sql .= ' ORDER BY p.name LIMIT 50';

$stmt = $pdo->prepare($sql);
$stmt->execute([$like, $like]);
echo json_encode($stmt->fetchAll());