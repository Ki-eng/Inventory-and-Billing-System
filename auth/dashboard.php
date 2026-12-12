<?php
require 'db.php';
require 'helpers.php';
require_login();
date_default_timezone_set('Asia/Karachi');
$isAdmin = ($_SESSION['role'] === 'admin');

// Active products at or below their reorder level
$lowStock = (int)$pdo->query(
    'SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock <= reorder_level'
)->fetchColumn();

// Today's sales
$stmt = $pdo->prepare(
    'SELECT COUNT(*), COALESCE(SUM(total), 0) FROM invoices
     WHERE created_at >= ? AND created_at < ?'
);
$stmt->execute([date('Y-m-d') . ' 00:00:00', date('Y-m-d', strtotime('+1 day')) . ' 00:00:00']);
[$todayCount, $todayTotal] = $stmt->fetch(PDO::FETCH_NUM);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>
  <link rel="stylesheet" href="css/auth.css">
</head>
<body>
  <div class="box">
    <h2>Welcome, <?= e($_SESSION['username']) ?></h2>
    <p>Role: <?= e($_SESSION['role']) ?></p>

    <?php if ($lowStock > 0): ?>
      <p class="error">
        <?= e($lowStock) ?> product(s) low on stock.
        <a href="<?= BASE_URL ?>/products.php?low=1">View</a>
      </p>
    <?php endif; ?>

    <p style="color:#fff">
      Today: <?= e($todayCount) ?> invoice(s)<?= $isAdmin ? ', PKR ' . e(number_format((float)$todayTotal, 2)) : '' ?>
    </p>

    <p><a href="<?= BASE_URL ?>/new_invoice.php">New invoice</a></p>
    <p><a href="<?= BASE_URL ?>/invoices.php">Invoices</a></p>
    <p><a href="<?= BASE_URL ?>/products.php">Products</a></p>
    <p><a href="<?= BASE_URL ?>/categories.php">Categories</a></p>
    <p><a href="<?= BASE_URL ?>/customers.php">Customers</a></p>

    <?php if ($isAdmin): ?>
      <p><a href="<?= BASE_URL ?>/sales_report.php">Sales report</a></p>
      <p><a href="admin.php">Manage users</a></p>
    <?php endif; ?>

    <form method="post" action="logout.php">
      <?= csrf_field() ?>
      <input type="submit" value="Log out">
    </form>
  </div>
</body>
</html>
