<?php
require 'helpers.php';
require_login();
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

    <a href="<?= BASE_URL ?>/products.php">Products</a>
    <a href="<?= BASE_URL ?>/categories.php">Categories</a>

    <?php if ($_SESSION['role'] === 'admin'): ?>
      <p><a href="admin.php">Manage users</a></p>
    <?php endif; ?>

    <form method="post" action="logout.php">
      <?= csrf_field() ?>
      <input type="submit" value="Log out">
    </form>
  </div>
</body>
</html>