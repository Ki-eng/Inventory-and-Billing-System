<?php
require 'db.php';
require 'helpers.php';

const MAX_ATTEMPTS = 5;
const LOCK_MINUTES = 15;

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '';

    // How many recent failures for this email from this IP?
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE email = ? AND ip_address = ?
           AND attempted_at > (NOW() - INTERVAL ' . LOCK_MINUTES . ' MINUTE)'
    );
    $stmt->execute([$email, $ip]);

    if ((int)$stmt->fetchColumn() >= MAX_ATTEMPTS) {
        $error = 'Too many failed attempts. Please try again in ' . LOCK_MINUTES . ' minutes.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, username, role, password_hash FROM users WHERE email = ?'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Success: clear old failures, start a fresh session
            $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);

            session_regenerate_id(true);
            $_SESSION['user_id']       = $user['id'];
            $_SESSION['username']      = $user['username'];
            $_SESSION['role']          = $user['role'];
            $_SESSION['last_activity'] = time();
            header('Location: dashboard.php');
            exit;
        }

        // Failure: record it
        $pdo->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)')
            ->execute([$email, $ip]);
        $error = 'Invalid email or password.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login</title>
  <link rel="stylesheet" href="css/auth.css">
</head>
<body>
  <div class="box">
    <h2>Login</h2>
    <?php if (isset($_GET['registered'])): ?><p class="ok">Account created. Please log in.</p><?php endif; ?>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="login.php">
      <?= csrf_field() ?>
      <div class="input-box">
        <input type="email" id="email" name="email" required>
        <label for="email">Email</label>
      </div>
      <div class="input-box">
        <input type="password" id="password" name="password" required>
        <label for="password">Password</label>
      </div>
      <input type="submit" value="Login">
    </form>
    <p><a href="register.php">Create an account</a></p>
    <?php if (isset($_GET['timeout'])): ?><p class="error">Your session expired. Please log in again.</p><?php endif; ?>
  </div>
</body>
</html>