<?php

declare(strict_types=1);

session_start();
require __DIR__ . '/../src/autoload.php';

use LeadCapture\Database;

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = Database::connection()->prepare('SELECT * FROM admin_users WHERE username = :username');
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_username'] = $user['username'];
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login</title>
<style>
  :root{--ink:#0B1220; --panel:#101A2E; --line:#25324A; --amber:#FFB454; --text:#E7ECF5; --muted:#8C97AC;}
  *{box-sizing:border-box;}
  body{background:var(--ink); color:var(--text); font-family:-apple-system,'Segoe UI',sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0;}
  .card{background:var(--panel); border:1px solid var(--line); border-radius:12px; padding:36px; width:320px;}
  h1{font-size:1.15rem; margin:0 0 20px;}
  label{display:block; font-size:0.8rem; color:var(--muted); margin:14px 0 6px;}
  input{width:100%; padding:10px 12px; border-radius:6px; border:1px solid var(--line); background:var(--ink); color:var(--text);}
  button{margin-top:22px; width:100%; padding:12px; border:none; border-radius:6px; background:var(--amber); color:#12131a; font-weight:600; cursor:pointer;}
  .err{color:#ff8a8a; font-size:0.82rem; margin-top:12px;}
  .hint{color:var(--muted); font-size:0.75rem; margin-top:18px;}
</style>
</head>
<body>
  <form class="card" method="post">
    <h1>Lead Dashboard — Sign in</h1>
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required autofocus>
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>
    <button type="submit">Sign in</button>
    <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <div class="hint">Demo credentials: demo / demo1234</div>
  </form>
</body>
</html>
