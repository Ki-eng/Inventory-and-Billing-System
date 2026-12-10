<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
require_login();
$isAdmin = ($_SESSION['role'] === 'admin');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin');
    csrf_check();
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($id) {
        // Old invoices keep existing: customer_id becomes NULL (ON DELETE SET NULL)
        $pdo->prepare('DELETE FROM customers WHERE id = ?')->execute([$id]);
        $msg = 'Customer deleted.';
    }
}

$q = trim($_GET['q'] ?? '');
$safe = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
$like = '%' . $safe . '%';

$stmt = $pdo->prepare(
    'SELECT id, name, phone, email, address FROM customers
     WHERE name LIKE ? OR phone LIKE ?
     ORDER BY name LIMIT 100'
);
$stmt->execute([$like, $like]);
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Customers</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/auth/css/auth.css">
  <style>
    .wide { width: 90%; max-width: 1000px; }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    th, td { padding: 8px; border-bottom: 1px solid #555; text-align: left; }
  </style>
</head>
<body>
  <div class="box wide">
    <h2>Customers</h2>
    <?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
    <?php if (($_GET['msg'] ?? '') === 'saved'): ?><p class="ok">Customer saved.</p><?php endif; ?>

    <form method="get" action="customers.php" style="margin-bottom:15px">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name or phone">
      <button type="submit">Search</button>
      <a href="<?= BASE_URL ?>/customer_form.php">Add customer</a>
    </form>

    <table>
      <tr><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th>Action</th></tr>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td><?= e($c['name']) ?></td>
          <td><?= e($c['phone']) ?></td>
          <td><?= e($c['email']) ?></td>
          <td><?= e($c['address']) ?></td>
          <td>
            <a href="<?= BASE_URL ?>/customer_form.php?id=<?= e($c['id']) ?>">Edit</a>
            <?php if ($isAdmin): ?>
            <form method="post" action="customers.php" style="display:inline"
                  onsubmit="return confirm('Delete this customer?');">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= e($c['id']) ?>">
              <button type="submit">Delete</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
    <p><a href="<?= BASE_URL ?>/new_invoice.php">New invoice</a> |
       <a href="<?= BASE_URL ?>/auth/dashboard.php">Dashboard</a></p>
  </div>
</body>
</html>