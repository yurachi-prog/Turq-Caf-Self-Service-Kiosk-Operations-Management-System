<?php
$pageTitle    = 'Dashboard';
$pageSubtitle = 'Today\'s Overview — ' . date('F j, Y');
$activePage   = 'dashboard';
require_once __DIR__ . '/../includes/admin_header.php';

$stats   = get_today_stats($pdo);
$topProds = get_top_products($pdo, 5);
$weekly  = get_weekly_sales($pdo);
$recentOrders = get_recent_orders($pdo, 8);

// Weekly chart data
$chartLabels = [];
$chartValues = [];
$period = new DateTime('-6 days');
$allDates = [];
for ($i = 0; $i <= 6; $i++) {
    $allDates[(clone $period)->modify("+$i days")->format('Y-m-d')] = 0;
}
foreach ($weekly as $row) $allDates[$row['sale_date']] = (float)$row['daily_sales'];
foreach ($allDates as $date => $val) {
    $chartLabels[] = date('D', strtotime($date));
    $chartValues[] = $val;
}

// Category sales
$catSales = $pdo->query(
    "SELECT p.category, SUM(oi.subtotal) AS rev
     FROM order_items oi
     JOIN products p ON oi.product_id=p.product_id
     JOIN orders o ON oi.order_id=o.order_id
     WHERE o.order_status='Completed'
     GROUP BY p.category"
)->fetchAll();

$avgRating = $pdo->query("SELECT COALESCE(AVG(feedback_rating),0) FROM customers WHERE feedback_rating IS NOT NULL")->fetchColumn();
$totalCustomers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
?>

<!-- ── KPI Cards ──────────────────────────────────────────── -->
<div class="stats-grid">
  <div class="stat-card teal">
    <div class="stat-header">
      <span class="stat-label">Today's Sales</span>
      <div class="stat-icon teal">💰</div>
    </div>
    <div class="stat-value"><?= peso($stats['total_sales']) ?></div>
    <div class="stat-sub">Completed orders today</div>
  </div>
  <div class="stat-card amber">
    <div class="stat-header">
      <span class="stat-label">Today's Orders</span>
      <div class="stat-icon amber">🧾</div>
    </div>
    <div class="stat-value"><?= $stats['total_orders'] ?></div>
    <div class="stat-sub">Orders placed today</div>
  </div>
  <div class="stat-card green">
    <div class="stat-header">
      <span class="stat-label">Pending Orders</span>
      <div class="stat-icon green">⏳</div>
    </div>
    <div class="stat-value"><?= get_pending_orders_count($pdo) ?></div>
    <div class="stat-sub">Awaiting preparation</div>
  </div>
  <div class="stat-card red">
    <div class="stat-header">
      <span class="stat-label">Low Stock</span>
      <div class="stat-icon red">⚠️</div>
    </div>
    <div class="stat-value"><?= get_low_stock_count($pdo) ?></div>
    <div class="stat-sub">Ingredients below threshold</div>
  </div>
  <div class="stat-card purple">
    <div class="stat-header">
      <span class="stat-label">Avg. Rating</span>
      <div class="stat-icon purple">⭐</div>
    </div>
    <div class="stat-value"><?= number_format($avgRating, 1) ?></div>
    <div class="stat-sub">From <?= $totalCustomers ?> customer sessions</div>
  </div>
</div>

<!-- ── Charts Row ─────────────────────────────────────────── -->
<div style="display:grid; grid-template-columns:2fr 1fr; gap:1.25rem; margin-bottom:1.5rem;">
  <div class="card">
    <div class="card-header">
      <div class="card-title"><div class="card-title-icon">📈</div> 7-Day Sales</div>
    </div>
    <div class="chart-wrap"><canvas id="salesChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header">
      <div class="card-title"><div class="card-title-icon">🍽️</div> By Category</div>
    </div>
    <div class="chart-wrap"><canvas id="categoryChart"></canvas></div>
  </div>
</div>

<!-- ── Bottom Row ─────────────────────────────────────────── -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem;">
  <!-- Top Products -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><div class="card-title-icon">🏆</div> Top Selling Products</div>
    </div>
    <?php if (empty($topProds)): ?>
      <div class="empty-state"><div class="empty-state-icon">📊</div><p>No sales data yet.</p></div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Product</th><th>Qty</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($topProds as $i => $p): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= h($p['product_name']) ?></td>
            <td><?= $p['total_qty'] ?></td>
            <td><?= peso($p['total_revenue']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- Recent Orders -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><div class="card-title-icon">🧾</div> Recent Orders</div>
      <a href="/torki_cafe/admin/orders.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <?php if (empty($recentOrders)): ?>
      <div class="empty-state"><div class="empty-state-icon">🛒</div><p>No orders yet.</p></div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Order</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td>#<?= str_pad($o['order_id'],4,'0',STR_PAD_LEFT) ?></td>
            <td><?= peso($o['total_amount']) ?></td>
            <td><span class="badge badge-<?= strtolower($o['order_status']) ?>"><?= h($o['order_status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
initSalesChart(<?= json_encode($chartLabels) ?>, <?= json_encode($chartValues) ?>);
initCategoryChart(
  <?= json_encode(array_column($catSales, 'category')) ?>,
  <?= json_encode(array_map(fn($r) => (float)$r['rev'], $catSales)) ?>
);
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
