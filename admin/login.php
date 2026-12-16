<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

startAdminSession();
if (isLoggedIn()) {
    header('Location: /admin/index.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $db = getDb();
            $result = logIn($db, $username, $password);
            if ($result['ok']) {
                header('Location: /admin/index.php');
                exit;
            }
            $error = $result['message'];
        } catch (Throwable $e) {
            error_log('Login error: ' . $e->getMessage());
            $error = 'A server error occurred. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login — Gujarat Plyboard Industries</title>
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="/admin/assets/admin.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
  <div class="login-box">
    <div class="logo">
      <strong>Gujarat Plyboard Industries</strong>
      <small>Admin Panel</small>
    </div>
    <h2>Sign in</h2>

    <?php if ($error): ?>
    <div class="alert alert--err"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="/admin/login.php" autocomplete="on">
      <div class="form-grid" style="margin-bottom:16px">
        <div class="field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>"
                 autocomplete="username" required autofocus>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" autocomplete="current-password" required>
        </div>
      </div>
      <button type="submit" class="btn btn--primary" style="width:100%;justify-content:center">Sign in</button>
    </form>

    <p style="margin-top:16px;font-size:.8rem;color:#8795a8;text-align:center">
      Default: <code>admin</code> / <code>admin@GPI2024</code><br>
      <strong>Change your password immediately after first login.</strong>
    </p>
  </div>
</div>
</body>
</html>
