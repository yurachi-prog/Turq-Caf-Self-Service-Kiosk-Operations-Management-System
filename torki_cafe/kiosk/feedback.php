<?php
require_once __DIR__ . '/../config/db.php';

$order_id    = (int)($_GET['order_id'] ?? 0);
$customer_id = (int)($_GET['customer_id'] ?? 0);
if (!$order_id || !$customer_id) { header('Location: /torki_cafe/kiosk/index.php'); exit; }

// Verify order belongs to this customer
$stmt = $pdo->prepare("SELECT order_id FROM orders WHERE order_id=? AND customer_id=?");
$stmt->execute([$order_id, $customer_id]);
if (!$stmt->fetch()) { header('Location: /torki_cafe/kiosk/index.php'); exit; }

// Check if already submitted
$stmt2 = $pdo->prepare("SELECT feedback_rating FROM customers WHERE customer_id=? AND feedback_rating IS NOT NULL");
$stmt2->execute([$customer_id]);
$already = $stmt2->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Share Your Experience — Turq Café</title>
  <link rel="stylesheet" href="/torki_cafe/assets/css/kiosk.css">
</head>
<body>
<div class="loading-overlay" id="loadingOverlay"><div class="spinner"></div></div>
<div class="toast" id="toast"></div>

<div class="feedback-page">
  <div class="feedback-card">
    <?php if ($already): ?>
      <div style="font-size:4rem; margin-bottom:1rem;">💚</div>
      <h1>Feedback Received!</h1>
      <p>Thank you for sharing your experience with us.</p>
      <a href="/torki_cafe/kiosk/index.php" class="btn-primary" style="display:inline-block; margin-top:1.5rem; text-decoration:none;">← Back to Menu</a>
    <?php else: ?>
      <div style="font-size:3.5rem; margin-bottom:0.5rem;">⭐</div>
      <h1>How was your experience?</h1>
      <p>Your feedback helps us serve you better at Turq Café!</p>

      <form id="feedbackForm">
        <input type="hidden" name="order_id"    value="<?= $order_id ?>">
        <input type="hidden" name="customer_id" value="<?= $customer_id ?>">
        <input type="hidden" name="rating"      id="ratingInput" value="">

        <div class="star-rating">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <button type="button" class="star-btn" data-value="<?= $i ?>">★</button>
          <?php endfor; ?>
        </div>

        <textarea class="feedback-textarea" name="comment" placeholder="Tell us what you loved (optional)..."></textarea>

        <button type="submit" class="btn-primary" style="width:100%; padding:14px; border:none; cursor:pointer; font-size:1rem;">
          Submit Feedback
        </button>
        <a href="/torki_cafe/kiosk/index.php" class="btn-secondary" style="display:block; margin-top:0.75rem; text-align:center; text-decoration:none;">Skip</a>
      </form>
    <?php endif; ?>
  </div>
</div>
<script src="/torki_cafe/assets/js/kiosk.js"></script>
</body>
</html>
