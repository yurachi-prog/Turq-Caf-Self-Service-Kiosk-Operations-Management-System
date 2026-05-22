<?php
// ============================================================
// API: Toggle Product Availability
// ============================================================
ob_start();
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['employee_id'])) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id    = (int)($input['product_id'] ?? 0);
$val   = isset($input['is_available']) ? (int)$input['is_available'] : 0;

if (!$id) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
    exit;
}

try {
    $pdo->prepare("UPDATE products SET is_available = ? WHERE product_id = ?")
        ->execute([$val ? 1 : 0, $id]);
    ob_end_clean();
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
