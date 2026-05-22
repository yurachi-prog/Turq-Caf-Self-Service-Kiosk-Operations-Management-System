<?php
$pageTitle    = 'Order Queue';
$pageSubtitle = 'Live order management';
$activePage   = 'orders';
require_once __DIR__ . '/../includes/admin_header.php';

// Status filter
$filterStatus = $_GET['status'] ?? 'All';
$validStatuses = ['All','Pending','Preparing','Completed','Cancelled'];
if (!in_array($filterStatus, $validStatuses)) $filterStatus = 'All';

$where = ($filterStatus !== 'All') ? "WHERE o.order_status = " . $pdo->quote($filterStatus) : '';

$orders = $pdo->query(
    "SELECT o.*, c.session_id, c.feedback_rating,
            GROUP_CONCAT(p.product_name ORDER BY oi.order_item_id SEPARATOR ' | ') AS items_list,
            o.cancel_reason
     FROM orders o
     JOIN customers c ON o.customer_id=c.customer_id
     JOIN order_items oi ON o.order_id=oi.order_id
     JOIN products p ON oi.product_id=p.product_id
     $where
     GROUP BY o.order_id
     ORDER BY o.order_datetime DESC
     LIMIT 100"
)->fetchAll();

$statusCounts = [];
foreach ($validStatuses as $s) {
    if ($s === 'All') continue;
    $statusCounts[$s] = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status='$s'")->fetchColumn();
}
?>

<!-- ── Filters ────────────────────────────────────────────── -->
<div style="display:flex; gap:0.75rem; margin-bottom:1.5rem; flex-wrap:wrap;">
  <?php foreach ($validStatuses as $s): ?>
    <a href="?status=<?= $s ?>" class="btn <?= $filterStatus===$s ? 'btn-teal' : 'btn-ghost' ?>">
      <?= $s ?>
      <?php if ($s !== 'All' && isset($statusCounts[$s])): ?>
        <span style="background:rgba(255,255,255,0.2); border-radius:20px; padding:1px 7px; font-size:0.7rem;"><?= $statusCounts[$s] ?></span>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
  <div style="margin-left:auto;">
    <input type="text" id="tableSearch" placeholder="🔍 Search orders..." style="width:220px;">
  </div>
</div>

<!-- ── Orders Table ───────────────────────────────────────── -->
<div class="card">
  <div class="table-wrap">
    <?php if (empty($orders)): ?>
      <div class="empty-state"><div class="empty-state-icon">🧾</div><p>No orders found for this filter.</p></div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Order #</th>
          <th>Date & Time</th>
          <th>Items</th>
          <th>Total</th>
          <th>Payment</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
        <tr>
          <td><strong>#<?= str_pad($o['order_id'],4,'0',STR_PAD_LEFT) ?></strong></td>
          <td style="white-space:nowrap; color:var(--text-muted); font-size:0.82rem;">
            <?= date('M j, Y', strtotime($o['order_datetime'])) ?><br>
            <?= date('h:i A', strtotime($o['order_datetime'])) ?>
          </td>
          <td style="max-width:280px; font-size:0.82rem; color:var(--text-muted);">
            <?= h($o['items_list']) ?>
          </td>
          <td><strong><?= peso($o['total_amount']) ?></strong></td>
          <td><?= h($o['payment_method']) ?></td>
          <td>
            <span class="badge badge-<?= strtolower($o['order_status']) ?>"><?= h($o['order_status']) ?></span>
            <?php if ($o['order_status'] === 'Cancelled' && !empty($o['cancel_reason'])): ?>
              <div style="font-size:0.75rem; color:var(--red); margin-top:4px; max-width:120px; line-height:1.2;">
                <?= h($o['cancel_reason']) ?>
              </div>
            <?php endif; ?>
          </td>
          <td>
            <div style="display:flex; gap:4px; flex-wrap:wrap;">
              <?php if ($o['order_status'] === 'Pending'): ?>
                <button class="btn btn-teal btn-sm" onclick="updateOrderStatus(<?= $o['order_id'] ?>,'Preparing')">Prepare</button>
                <button class="btn btn-ghost btn-sm" onclick="updateOrderStatus(<?= $o['order_id'] ?>,'Cancelled')">Cancel</button>
              <?php elseif ($o['order_status'] === 'Preparing'): ?>
                <button class="btn btn-teal btn-sm" onclick="updateOrderStatus(<?= $o['order_id'] ?>,'Completed')">Complete ✓</button>
              <?php else: ?>
                <span style="color:var(--text-dim); font-size:0.78rem;">—</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
