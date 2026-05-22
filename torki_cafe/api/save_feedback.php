<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$order_id    = (int)($_POST['order_id'] ?? 0);
$customer_id = (int)($_POST['customer_id'] ?? 0);
$rating      = (int)($_POST['rating'] ?? 0);
$comment     = trim($_POST['comment'] ?? '');

if (!$order_id || !$customer_id || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid feedback data.']); exit;
}

// Verify customer
$stmt = $pdo->prepare("SELECT customer_id FROM customers WHERE customer_id=?");
$stmt->execute([$customer_id]);
if (!$stmt->fetch()) { echo json_encode(['success' => false, 'message' => 'Customer not found.']); exit; }

$pdo->prepare("UPDATE customers SET feedback_rating=?, feedback_comment=? WHERE customer_id=?")
    ->execute([$rating, $comment ?: null, $customer_id]);

echo json_encode(['success' => true]);
