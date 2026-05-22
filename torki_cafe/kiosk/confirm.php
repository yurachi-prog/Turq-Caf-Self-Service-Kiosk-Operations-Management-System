<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$order_id = (int)($_GET['order_id'] ?? 0);
if (!$order_id) { header('Location: /torki_cafe/kiosk/index.php'); exit; }

// Fetch order
$stmt = $pdo->prepare("SELECT o.*, c.session_id FROM orders o JOIN customers c ON o.customer_id=c.customer_id WHERE o.order_id=?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();
if (!$order) { header('Location: /torki_cafe/kiosk/index.php'); exit; }

// Fetch items
$stmt2 = $pdo->prepare("SELECT oi.*, p.product_name FROM order_items oi JOIN products p ON oi.product_id=p.product_id WHERE oi.order_id=?");
$stmt2->execute([$order_id]);
$items = $stmt2->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order Confirmed — Turq Café</title>
  <link rel="stylesheet" href="/torki_cafe/assets/css/kiosk.css">
</head>
<body>
<div class="confirm-page">
  <div class="confirm-card">
    <div class="confirm-header">
      <div class="confirm-icon">✅</div>
      <h1 class="confirm-title">Order Confirmed!</h1>
      <p class="confirm-subtitle">Your order has been sent to the kitchen</p>
    </div>
    <div class="confirm-body">
      <div class="order-number">
        <div class="label">Order Number</div>
        <div class="number">#<?= str_pad($order['order_id'], 4, '0', STR_PAD_LEFT) ?></div>
      </div>

      <ul class="order-items-list">
        <?php foreach ($items as $item): ?>
        <li>
          <span><?= h($item['product_name']) ?> × <?= $item['quantity'] ?></span>
          <span><?= peso($item['subtotal']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>

      <div class="confirm-total">
        <span class="label">Total Paid (<?= h($order['payment_method']) ?>)</span>
        <span class="amount"><?= peso($order['total_amount']) ?></span>
      </div>

      <p style="font-size:0.85rem; color:var(--text-muted); margin-bottom:1.5rem; text-align:center;">
        🕐 Please wait for your name to be called. Estimated time: 5–10 minutes.
      </p>

      <div class="confirm-actions" style="display:flex; flex-direction:column; gap:0.75rem;">
        <a href="/torki_cafe/kiosk/feedback.php?order_id=<?= $order_id ?>&customer_id=<?= $order['customer_id'] ?>" class="btn-primary">
          📝 Survey
        </a>
        <a href="/torki_cafe/kiosk/index.php" class="btn-secondary">
          🛒 Order Again
        </a>
        <a href="/torki_cafe/kiosk/index.php" class="btn-secondary" style="border:none; color:var(--text-muted); opacity:0.8; padding:8px;">
          Skip
        </a>
      </div>
    </div>
  </div>
</div>
<script src="/torki_cafe/assets/js/kiosk.js"></script>
</body>
</html>
