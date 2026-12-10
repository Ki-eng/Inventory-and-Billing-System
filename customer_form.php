<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$cust = ['name' => '', 'phone' => '', 'email' => '', 'address' => ''];

if ($id) {
    $stmt = $pdo->prepare('SELECT name, phone, email, address FROM customers WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        http_response_code(404);
        exit('Customer not found.');
    }
    $cust = $found;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $emailIn = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $cust = ['name' => $name, 'phone' => $phone, 'email' => $emailIn, 'address' => $address];

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $error = 'Name must be 2-100 characters.';
    } elseif ($phone !== '' && !preg_match('/^[0-9+\- ]{7,20}$/', $phone)) {
        $error = 'Enter a valid phone number or leave it empty.';
    } elseif ($emailIn !== '' && !filter_var($emailIn, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email or leave it empty.';
    } elseif (mb_strlen($address) > 255) {
        $error = 'Address is too long.';
    } else {
        // Empty optional fields are stored as NULL, not ''
        $params = [$name, $phone ?: null, $emailIn ?: null, $address ?: null];
        if ($id) {
            $pdo->prepare('UPDATE customers SET name=?, phone=?, email=?, address=? WHERE id=?')
                ->execute([...$params, $id]);
        } else {
            $pdo->prepare('INSERT INTO customers (name, phone, email, address) VALUES (?, ?, ?, ?)')
                ->execute($params);
        }
        header('Location: ' . BASE_URL . '/customers.php?msg=saved');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $id ? 'Edit' : 'Add' ?> customer</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/auth/css/auth.css">
</head>
<body>
  <div class="box">
    <h2><?= $id ? 'Edit' : 'Add' ?> customer</h2>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="customer_form.php<?= $id ? '?id=' . e($id) : '' ?>">
      <?= csrf_field() ?>
      <div class="input-box">
        <input type="text" id="name" name="name" required value="<?= e($cust['name']) ?>">
        <label for="name">Name</label>
      </div>
      <div class="input-box">
        <input type="text" id="phone" name="phone" value="<?= e($cust['phone']) ?>" placeholder=" ">
        <label for="phone">Phone (optional)</label>
      </div>
      <div class="input-box">
        <input type="text" id="email" name="email" value="<?= e($cust['email']) ?>" placeholder=" ">
        <label for="email">Email (optional)</label>
      </div>
      <div class="input-box">
        <input type="text" id="address" name="address" value="<?= e($cust['address']) ?>" placeholder=" ">
        <label for="address">Address (optional)</label>
      </div>
      <input type="submit" value="Save">
    </form>
    <p><a href="<?= BASE_URL ?>/customers.php">Back to customers</a></p>
  </div>
</body>
</html>