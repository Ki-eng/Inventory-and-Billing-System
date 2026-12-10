<?php
require 'db.php';
require 'helpers.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $username = trim($_POST['username'] ?? '');
    $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $error = 'Username must be 3-50 letters, numbers or underscores.';
    } elseif (!$email) {
        $error = 'Please enter a valid email.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
        $stmt->execute([$email, $username]);

        if ($stmt->fetch()) {
            $error = 'That username or email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)'
            );
            $stmt->execute([$username, $email, $hash]);
            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register</title>
  <link rel="stylesheet" href="css/auth.css">
</head>
<body>
  <div class="box">
    <h2>Register</h2>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="register.php">
      <?= csrf_field() ?>
      <div class="input-box">
        <input type="text" id="username" name="username" required value="<?= e($_POST['username'] ?? '') ?>">
        <label for="username">Username</label>
      </div>
      <div class="input-box">
        <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
        <label for="email">Email</label>
      </div>
      <div class="input-box">
        <input type="password" id="password" name="password" required minlength="8">
        <label for="password">Password</label>
      </div>
      <input type="submit" value="Create account">
    </form>
    <p><a href="login.php">Already have an account?</a></p>
  </div>
</body>
</html>