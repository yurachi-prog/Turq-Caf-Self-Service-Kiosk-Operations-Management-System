<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE username=? AND is_active=1 LIMIT 1");
        $stmt->execute([$username]);
        $emp = $stmt->fetch();

        if ($emp && password_verify($password, $emp['password_hash'])) {
            $_SESSION['employee_id'] = $emp['employee_id'];
            $_SESSION['full_name']   = $emp['full_name'];
            $_SESSION['role']        = $emp['role'];
            $_SESSION['username']    = $emp['username'];
            header('Location: /torki_cafe/admin/dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password. Please try again.';
        }
    } else {
        $error = 'Please enter both username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — Turq Café</title>
  <meta name="description" content="Turq Café Admin Portal Login">
  <link rel="stylesheet" href="/torki_cafe/assets/css/admin.css">
</head>
<body>
<div class="login-page">
  <!-- Left Hero -->
  <div class="login-hero">
    <div class="login-hero-content">
      <span class="login-hero-icon">☕</span>
      <h2>Turq Café</h2>
      <p>Operations Management System for Turq Café, Tagum City. Manage orders, inventory, sales, and your team — all in one place.</p>
      <div style="margin-top:2rem; display:flex; flex-direction:column; gap:0.75rem; opacity:0.7; font-size:0.82rem;">
        <div>📦 Real-time Inventory Tracking</div>
        <div>📊 Sales Analytics & Reports</div>
        <div>⭐ Customer Feedback Dashboard</div>
        <div>👥 Employee Account Management</div>
      </div>
    </div>
  </div>

  <!-- Right Login Form -->
  <div class="login-form-side">
    <div class="login-form-box">
      <h1>Welcome Back</h1>
      <p class="sub">Sign in to your admin account to continue.</p>

      <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <form method="POST" action="" id="loginForm">
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username"
                 value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                 placeholder="Enter your username" autocomplete="username" required>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password"
                 placeholder="Enter your password" autocomplete="current-password" required>
        </div>

        <button type="submit" class="btn btn-teal btn-lg" style="width:100%; justify-content:center; margin-top:0.5rem;">
          Sign In →
        </button>
      </form>

      <div style="margin-top:2rem; padding:1rem; background:var(--surface-2); border-radius:10px; font-size:0.8rem; color:var(--text-dim);">
        <strong style="color:var(--text-muted); display:block; margin-bottom:6px;">Demo Credentials</strong>
        <div>👑 Owner: <code>sharon</code> / <code>password</code></div>
        <div>🔑 Supervisor: <code>maria</code> / <code>password</code></div>
      </div>

      <div style="margin-top:1.5rem; text-align:center;">
        <a href="/torki_cafe/kiosk/index.php" style="color:var(--text-dim); font-size:0.82rem; text-decoration:none;">
          ← Back to Customer Kiosk
        </a>
      </div>
    </div>
  </div>
</div>
<script src="/torki_cafe/assets/js/admin.js"></script>
</body>
</html>
