<?php
require_once '../config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $usr = sanitize($_POST['username'] ?? '');
  $pwd = $_POST['password'] ?? '';
  if ($usr && $pwd) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->execute([$usr]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($pwd, $admin['password'])) {
      $_SESSION['admin_id'] = $admin['id'];
      $_SESSION['admin_nama'] = $admin['nama'];
      header('Location: dashboard.php');
      exit;
    } else {
      $error = 'Username atau password salah!';
    }
  } else {
    $error = 'Isi username dan password!';
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Admin — LaporSampah</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Space+Mono:wght@700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: linear-gradient(135deg, #14532d 0%, #166534 50%, #15803d 100%);
      min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
      padding: 24px;
    }
    .login-card {
      background: #fff; border-radius: 24px;
      box-shadow: 0 24px 80px rgba(0,0,0,0.25);
      width: 100%; max-width: 400px;
      overflow: hidden;
    }
    .login-top {
      background: linear-gradient(135deg, #14532d, #166534);
      padding: 36px 32px 28px; text-align: center;
    }
    .login-top .icon {
      width: 64px; height: 64px; border-radius: 18px;
      background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
      border: 2px solid rgba(255,255,255,0.2);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.8rem; margin: 0 auto 16px;
    }
    .login-top h1 { color: #fff; font-size: 1.3rem; font-weight: 800; }
    .login-top p { color: #86efac; font-size: 0.85rem; margin-top: 4px; }
    .login-body { padding: 32px; }
    .form-group { margin-bottom: 18px; }
    label { display: block; font-weight: 700; font-size: 0.82rem; color: #374151; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
    input {
      width: 100%; padding: 11px 14px;
      border: 2px solid #d1fae5; border-radius: 10px;
      font-family: inherit; font-size: 0.95rem; color: #1a2e1a;
      outline: none; transition: all 0.2s;
      background: #f8fff8;
    }
    input:focus { border-color: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,0.12); background: #fff; }
    .btn-login {
      width: 100%; padding: 13px;
      background: linear-gradient(135deg, #16a34a, #22c55e);
      color: #fff; border: none; border-radius: 12px;
      font-family: inherit; font-weight: 800; font-size: 1rem;
      cursor: pointer; transition: all 0.2s;
      box-shadow: 0 4px 16px rgba(34,197,94,0.30);
    }
    .btn-login:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(34,197,94,0.40); }
    .alert-error {
      background: #fee2e2; color: #991b1b;
      border: 1px solid #fca5a5; border-radius: 10px;
      padding: 12px 16px; font-size: 0.88rem; font-weight: 600;
      margin-bottom: 18px; display: flex; align-items: center; gap: 8px;
    }
    .back-link {
      text-align: center; margin-top: 16px; font-size: 0.85rem;
    }
    .back-link a { color: #16a34a; font-weight: 700; text-decoration: none; }
    .hint { font-size:0.78rem; color:#9ca3af; margin-top:4px; font-style:italic; }
  </style>
</head>
<body>
<div class="login-card">
  <div class="login-top">
    <div class="icon">🗑️</div>
    <h1>LaporSampah Admin</h1>
    <p>Panel Pengelolaan Laporan</p>
  </div>
  <div class="login-body">
    <?php if ($error): ?>
    <div class="alert-error">⚠️ <?= $error ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" placeholder="admin" autocomplete="username" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
        <div class="hint">Default: username=admin, password=password</div>
      </div>
      <button type="submit" class="btn-login">🔐 Masuk ke Dashboard</button>
    </form>
    <div class="back-link">
      <a href="../index.php">← Kembali ke Halaman Publik</a>
    </div>
  </div>
</div>
</body>
</html>
