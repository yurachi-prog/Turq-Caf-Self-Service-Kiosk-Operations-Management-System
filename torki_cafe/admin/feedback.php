<?php
$pageTitle    = 'Customer Feedback';
$pageSubtitle = 'Ratings and comments from customers';
$activePage   = 'feedback';
require_once __DIR__ . '/../includes/admin_header.php';

$filterRating = (int)($_GET['rating'] ?? 0);
$where = ($filterRating >= 1 && $filterRating <= 5) ? "WHERE c.feedback_rating = $filterRating" : "WHERE c.feedback_rating IS NOT NULL";

$feedbacks = $pdo->query(
    "SELECT c.*, o.order_id, o.total_amount, o.payment_method, o.order_datetime
     FROM customers c
     LEFT JOIN orders o ON c.customer_id=o.customer_id
     $where
     ORDER BY c.order_date DESC
     LIMIT 100"
)->fetchAll();

$avgRating = $pdo->query("SELECT COALESCE(AVG(feedback_rating),0) FROM customers WHERE feedback_rating IS NOT NULL")->fetchColumn();
$ratingDist = $pdo->query("SELECT feedback_rating, COUNT(*) AS cnt FROM customers WHERE feedback_rating IS NOT NULL GROUP BY feedback_rating ORDER BY feedback_rating DESC")->fetchAll();
$totalFeedback = $pdo->query("SELECT COUNT(*) FROM customers WHERE feedback_rating IS NOT NULL")->fetchColumn();

function stars(int $n): string {
    return str_repeat('★', $n) . str_repeat('☆', 5 - $n);
}
?>

<!-- ── Summary ────────────────────────────────────────────── -->
<div style="display:grid; grid-template-columns:auto 1fr; gap:1.25rem; margin-bottom:1.5rem;">
  <div class="card" style="text-align:center; min-width:200px;">
    <div style="font-size:3.5rem; font-weight:800; color:var(--amber);"><?= number_format($avgRating,1) ?></div>
    <div class="stars" style="font-size:1.5rem;"><?= str_repeat('★', round($avgRating)) ?><?= str_repeat('☆', 5-round($avgRating)) ?></div>
    <div style="color:var(--text-muted); font-size:0.82rem; margin-top:6px;">Avg. Rating from <?= $totalFeedback ?> reviews</div>
  </div>
  <div class="card">
    <div class="card-title" style="margin-bottom:1rem;"><div class="card-title-icon">📊</div> Rating Distribution</div>
    <?php
    $countMap = [];
    foreach ($ratingDist as $r) $countMap[$r['feedback_rating']] = (int)$r['cnt'];
    for ($i = 5; $i >= 1; $i--):
      $cnt = $countMap[$i] ?? 0;
      $pct = $totalFeedback > 0 ? ($cnt / $totalFeedback) * 100 : 0;
    ?>
    <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
      <span style="width:20px; text-align:right; font-size:0.82rem; color:var(--amber);"><?= $i ?>★</span>
      <div class="progress-bar-wrap" style="flex:1;">
        <div class="progress-bar" style="width:<?= $pct ?>%; background:var(--amber);"></div>
      </div>
      <span style="width:30px; font-size:0.78rem; color:var(--text-muted);"><?= $cnt ?></span>
    </div>
    <?php endfor; ?>
  </div>
</div>

<!-- ── Filter ─────────────────────────────────────────────── -->
<div style="display:flex; gap:0.5rem; margin-bottom:1.25rem; flex-wrap:wrap;">
  <a href="?" class="btn <?= !$filterRating ? 'btn-teal' : 'btn-ghost' ?> btn-sm">All</a>
  <?php for ($i=5;$i>=1;$i--): ?>
  <a href="?rating=<?= $i ?>" class="btn <?= $filterRating===$i ? 'btn-teal' : 'btn-ghost' ?> btn-sm"><?= $i ?>★</a>
  <?php endfor; ?>
</div>

<!-- ── Feedback List ─────────────────────────────────────── -->
<div style="display:flex; flex-direction:column; gap:1rem;">
  <?php if (empty($feedbacks)): ?>
    <div class="card"><div class="empty-state"><div class="empty-state-icon">⭐</div><p>No feedback found.</p></div></div>
  <?php else: ?>
  <?php foreach ($feedbacks as $fb): ?>
  <div class="card" style="padding:1.25rem;">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.5rem;">
      <div>
        <div class="stars" style="font-size:1.1rem; color:var(--amber);"><?= stars($fb['feedback_rating']) ?></div>
        <div style="font-size:0.78rem; color:var(--text-dim); margin-top:4px;">
          Session: <?= h($fb['session_id']) ?> •
          <?= date('M j, Y h:i A', strtotime($fb['order_date'])) ?>
          <?php if ($fb['order_id']): ?> • Order #<?= str_pad($fb['order_id'],4,'0',STR_PAD_LEFT) ?> (<?= peso($fb['total_amount']) ?>)<?php endif; ?>
        </div>
      </div>
    </div>
    <?php if ($fb['feedback_comment']): ?>
    <div style="margin-top:0.75rem; background:var(--surface-2); border-left:3px solid var(--teal); padding:0.75rem 1rem; border-radius:0 8px 8px 0; font-size:0.9rem; color:var(--text-muted); font-style:italic;">
      "<?= h($fb['feedback_comment']) ?>"
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
