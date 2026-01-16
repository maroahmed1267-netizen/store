<?php
// login.php
session_start();

// Load users
$users = require __DIR__ . '/admin_users.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';

    if (isset($users[$u]) && password_verify($p, $users[$u])) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $u;
        $_SESSION['last_login'] = time();
        header('Location: admin.php');
        exit;
    } else {
        $err = 'Invalid username or password.';
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Admin Login</title></head>
<body>
  <h2>Login</h2>
  <?php if($err): ?><div style="color:red"><?=htmlspecialchars($err)?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <label>Username<br><input name="username" required></label><br><br>
    <label>Password<br><input name="password" type="password" required></label><br><br>
    <button type="submit">Log in</button>
  </form>
</body>
</html>
