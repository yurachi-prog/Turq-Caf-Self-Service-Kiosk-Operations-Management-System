<?php
// Admin shared header/sidebar include
// Variables expected: $pageTitle, $pageSubtitle, $activePage
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin_login();

$pendingCount  = get_pending_orders_count($pdo);
$lowStockCount = get_low_stock_count($pdo);
$userInitial   = strtoupper(substr($_SESSION['full_name'] ?? 'A', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle ?? 'Dashboard') ?> — Turq Café Admin</title>
  <meta name="description" content="Turq Café Operations Management System — Admin Portal">
  <link rel="stylesheet" href="/torki_cafe/assets/css/admin.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="admin-layout">

<!-- ── Sidebar ───────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">☕</div>
    <div class="logo-text">
      <div class="brand">Turq Café</div>
      <div class="sub">Admin Portal</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Overview</div>
    <a href="/torki_cafe/admin/dashboard.php"  class="nav-link <?= ($activePage==='dashboard')  ? 'active' : '' ?>"><span class="nav-icon">📊</span> Dashboard</a>
    <a href="/torki_cafe/admin/orders.php"     class="nav-link <?= ($activePage==='orders')     ? 'active' : '' ?>">
      <span class="nav-icon">🧾</span> Orders
      <?php if ($pendingCount > 0): ?><span class="nav-badge"><?= $pendingCount ?></span><?php endif; ?>
    </a>

    <div class="nav-section-label" style="margin-top:0.75rem;">Management</div>
    <a href="/torki_cafe/admin/menu.php"       class="nav-link <?= ($activePage==='menu')       ? 'active' : '' ?>"><span class="nav-icon">🍽️</span> Menu / Products</a>
    <a href="/torki_cafe/admin/inventory.php"  class="nav-link <?= ($activePage==='inventory')  ? 'active' : '' ?>">
      <span class="nav-icon">📦</span> Inventory
      <?php if ($lowStockCount > 0): ?><span class="nav-badge"><?= $lowStockCount ?></span><?php endif; ?>
    </a>
    <a href="/torki_cafe/admin/employees.php"  class="nav-link <?= ($activePage==='employees')  ? 'active' : '' ?>"><span class="nav-icon">👥</span> Employees</a>

    <div class="nav-section-label" style="margin-top:0.75rem;">Analytics</div>
    <a href="/torki_cafe/admin/reports.php"    class="nav-link <?= ($activePage==='reports')    ? 'active' : '' ?>"><span class="nav-icon">📈</span> Sales Reports</a>
    <a href="/torki_cafe/admin/feedback.php"   class="nav-link <?= ($activePage==='feedback')   ? 'active' : '' ?>"><span class="nav-icon">⭐</span> Customer Feedback</a>
  </nav>

  <div class="sidebar-user">
    <div class="user-avatar"><?= h($userInitial) ?></div>
    <div class="user-info">
      <div class="user-name"><?= h($_SESSION['full_name'] ?? 'Admin') ?></div>
      <div class="user-role"><?= h($_SESSION['role'] ?? '') ?></div>
    </div>
    <a href="/torki_cafe/admin/logout.php" class="logout-btn" title="Logout">⏻</a>
  </div>
</aside>

<!-- ── Main ──────────────────────────────────────────────── -->
<div class="admin-main">
  <header class="admin-topbar">
    <div style="display:flex; align-items:center; gap:1rem;">
      <button id="menuToggle" class="btn btn-ghost btn-sm" style="display:none;">☰</button>
      <div class="topbar-title">
        <h1><?= h($pageTitle ?? 'Dashboard') ?></h1>
        <p><?= h($pageSubtitle ?? '') ?></p>
      </div>
    </div>
    <div class="topbar-right">
      <?php if ($lowStockCount > 0): ?>
        <a href="/torki_cafe/admin/inventory.php" class="btn btn-ghost btn-sm" style="color:var(--red);">
          ⚠️ <?= $lowStockCount ?> Low Stock
        </a>
      <?php endif; ?>
      <span class="topbar-time" id="adminTime"></span>
    </div>
  </header>
  <div class="admin-content">
