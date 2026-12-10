<?php
require 'db.php';
require 'helpers.php';
require_role('admin');

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $id   = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $role = $_POST['role'] ?? '';

    if (!$id || !in_array($role, ['admin', 'staff'], true)) {
        $msg = 'Invalid input.';
    } elseif ($id === (int)$_SESSION['user_id']) {
        $msg = "You can't change your own role.";
    } else {
        $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$role, $id]);
        $msg = 'Role updated.';
    }
}

$users = $pdo->query(
    'SELECT id, username, email, role, created_at FROM users ORDER BY id'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - Users</title>
  <link rel="stylesheet" href="css/auth.css">
  <style>
    .wide { width: 90%; max-width: 900px; }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    th, td { padding: 8px; border-bottom: 1px solid #555; text-align: left; }
    select, button { padding: 4px 8px; }
  </style>
</head>
<body>
  <div class="box wide">
    <h2>User management</h2>
    <?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
    <table>
      <tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Action</th></tr>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['id']) ?></td>
          <td><?= e($u['username']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><?= e($u['role']) ?></td>
          <td>
            <form method="post" action="admin.php">
              <?= csrf_field() ?>
              <input type="hidden" name="user_id" value="<?= e($u['id']) ?>">
              <select name="role">
                <option value="staff" <?= $u['role'] === 'staff' ? 'selected' : '' ?>>staff</option>
                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
              </select>
              <button type="submit">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
    <p><a href="dashboard.php">Back to dashboard</a></p>
  </div>
</body>
</html>