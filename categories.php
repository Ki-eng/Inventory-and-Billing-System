<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
require_login();
$isAdmin = ($_SESSION['role'] === 'admin');

$msg = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin');
    csrf_check();

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $error = 'Category name must be 2-80 characters.';
        } else {
            try {
                $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
                $msg = 'Category added.';
            } catch (PDOException $ex) {
                $error = $ex->getCode() === '23000' ? 'That category already exists.' : 'Could not save.';
            }
        }
    } elseif ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            $msg = 'Category deleted. Its products are now uncategorized.';
        }
    }
}

$cats = $pdo->query(
    'SELECT c.id, c.name, COUNT(p.id) AS product_count
     FROM categories c LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name ORDER BY c.name'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Categories</title>
  <link rel="stylesheet" href="auth/css/auth.css">
  <style>
    .wide { width: 90%; max-width: 900px; }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    th, td { padding: 8px; border-bottom: 1px solid #555; text-align: left; }
  </style>
</head>
<body>
  <div class="box wide">
    <h2>Categories</h2>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>

    <?php if ($isAdmin): ?>
    <form method="post" action="categories.php" style="margin-bottom:15px">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <input type="text" name="name" placeholder="New category" required maxlength="80">
      <button type="submit">Add</button>
    </form>
    <?php endif; ?>

    <table>
      <tr><th>Name</th><th>Products</th><?php if ($isAdmin): ?><th>Action</th><?php endif; ?></tr>
      <?php foreach ($cats as $c): ?>
        <tr>
          <td><?= e($c['name']) ?></td>
          <td><?= e($c['product_count']) ?></td>
          <?php if ($isAdmin): ?>
          <td>
            <form method="post" action="categories.php" style="display:inline"
                  onsubmit="return confirm('Delete this category?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= e($c['id']) ?>">
              <button type="submit">Delete</button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </table>
    <p><a href="products.php">Products</a> | <a href="auth/dashboard.php">Dashboard</a></p>
  </div>
</body>
</html>