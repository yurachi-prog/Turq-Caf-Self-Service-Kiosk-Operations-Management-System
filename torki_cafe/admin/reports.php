<?php
$pageTitle    = 'Sales Reports';
$pageSubtitle = 'Analytics and revenue tracking';
$activePage   = 'reports';
require_once __DIR__ . '/../includes/admin_header.php';

$period = $_GET['period'] ?? '7days';
$validPeriods = ['7days','30days','thismonth','alltime'];
if (!in_array($period, $validPeriods)) $period = '7days';

switch ($period) {
    case '30days':   $dateWhere = "order_datetime >= DATE_SUB(NOW(), INTERVAL 30 DAY)"; $label = 'Last 30 Days'; break;
    case 'thismonth':$dateWhere = "MONTH(order_datetime)=MONTH(NOW()) AND YEAR(order_datetime)=YEAR(NOW())"; $label = 'This Month'; break;
    case 'alltime':  $dateWhere = "1=1"; $label = 'All Time'; break;
    default:         $dateWhere = "order_datetime >= DATE_SUB(NOW(), INTERVAL 7 DAY)"; $label = 'Last 7 Days';
}

$summary = $pdo->query(
    "SELECT COALESCE(SUM(total_amount),0) AS total_sales,
            COUNT(*) AS total_orders,
            COALESCE(AVG(total_amount),0) AS avg_order
     FROM orders WHERE order_status='Completed' AND $dateWhere"
)->fetch();

$dailySales = $pdo->query(
    "SELECT DATE(order_datetime) AS sale_date,
            SUM(total_amount) AS daily_sales,
            COUNT(*) AS daily_orders
     FROM orders WHERE order_status='Completed' AND $dateWhere
     GROUP BY DATE(order_datetime) ORDER BY sale_date"
)->fetchAll();

$topProducts = $pdo->query(
    "SELECT p.product_name, p.category,
            SUM(oi.quantity) AS total_qty, SUM(oi.subtotal) AS total_revenue
     FROM order_items oi
     JOIN products p ON oi.product_id=p.product_id
     JOIN orders o ON oi.order_id=o.order_id
     WHERE o.order_status='Completed' AND $dateWhere
     GROUP BY p.product_id ORDER BY total_revenue DESC LIMIT 10"
)->fetchAll();

$paymentBreakdown = $pdo->query(
    "SELECT payment_method, COUNT(*) AS cnt, SUM(total_amount) AS revenue
     FROM orders WHERE order_status='Completed' AND $dateWhere
     GROUP BY payment_method"
)->fetchAll();
?>

<!-- ── Period Selector ────────────────────────────────────── -->
<div style="display:flex; align-items:center; gap:1rem; margin-bottom:1.5rem; flex-wrap:wrap;">
  <div>
    <select id="reportPeriod" style="width:200px;">
      <option value="7days"    <?= $period==='7days'    ?'selected':'' ?>>Last 7 Days</option>
      <option value="30days"   <?= $period==='30days'   ?'selected':'' ?>>Last 30 Days</option>
      <option value="thismonth"<?= $period==='thismonth'?'selected':'' ?>>This Month</option>
      <option value="alltime"  <?= $period==='alltime'  ?'selected':'' ?>>All Time</option>
    </select>
  </div>
  <span style="color:var(--text-muted); font-size:0.875rem;">Showing: <strong style="color:var(--teal);"><?= $label ?></strong></span>
</div>

<!-- ── Summary Cards ─────────────────────────────────────── -->
<div class="stats-grid" style="margin-bottom:1.5rem;">
  <div class="stat-card teal">
    <div class="stat-header"><span class="stat-label">Total Revenue</span><div class="stat-icon teal">💰</div></div>
    <div class="stat-value"><?= peso($summary['total_sales']) ?></div>
    <div class="stat-sub"><?= $label ?></div>
  </div>
  <div class="stat-card amber">
    <div class="stat-header"><span class="stat-label">Total Orders</span><div class="stat-icon amber">🧾</div></div>
    <div class="stat-value"><?= $summary['total_orders'] ?></div>
    <div class="stat-sub">Completed orders</div>
  </div>
  <div class="stat-card green">
    <div class="stat-header"><span class="stat-label">Avg. Order Value</span><div class="stat-icon green">📊</div></div>
    <div class="stat-value"><?= peso($summary['avg_order']) ?></div>
    <div class="stat-sub">Per completed order</div>
  </div>
</div>

<!-- ── Sales Chart ────────────────────────────────────────── -->
<div class="card" style="margin-bottom:1.5rem;">
  <div class="card-header">
    <div class="card-title"><div class="card-title-icon">📈</div> Daily Revenue — <?= $label ?></div>
  </div>
  <div class="chart-wrap"><canvas id="salesChart"></canvas></div>
</div>

<!-- ── Bottom Row ─────────────────────────────────────────── -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem;">
  <!-- Top Products -->
  <div class="card">
    <div class="card-header"><div class="card-title"><div class="card-title-icon">🏆</div> Top Products</div></div>
    <?php if (empty($topProducts)): ?>
      <div class="empty-state"><div class="empty-state-icon">📊</div><p>No data available.</p></div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Product</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($topProducts as $i => $p): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= h($p['product_name']) ?><br><span style="font-size:0.75rem; color:var(--text-dim);"><?= h($p['category']) ?></span></td>
            <td><?= $p['total_qty'] ?></td>
            <td><?= peso($p['total_revenue']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- Payment Breakdown -->
  <div class="card">
    <div class="card-header"><div class="card-title"><div class="card-title-icon">💳</div> Payment Methods</div></div>
    <?php if (empty($paymentBreakdown)): ?>
      <div class="empty-state"><div class="empty-state-icon">💳</div><p>No data available.</p></div>
    <?php else: ?>
    <div style="margin-top:0.5rem;">
      <?php foreach ($paymentBreakdown as $pm):
        $icons = ['Cash'=>'💵','GCash'=>'📱','Card'=>'💳'];
      ?>
      <div style="display:flex; justify-content:space-between; align-items:center; padding:1rem 0; border-bottom:1px solid var(--border);">
        <div>
          <div style="font-weight:600;"><?= $icons[$pm['payment_method']] ?? '' ?> <?= h($pm['payment_method']) ?></div>
          <div style="font-size:0.78rem; color:var(--text-dim);"><?= $pm['cnt'] ?> orders</div>
        </div>
        <div style="font-weight:700; color:var(--teal);"><?= peso($pm['revenue']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
initSalesChart(
  <?= json_encode(array_map(fn($r) => date('M j', strtotime($r['sale_date'])), $dailySales)) ?>,
  <?= json_encode(array_map(fn($r) => (float)$r['daily_sales'], $dailySales)) ?>
);
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
