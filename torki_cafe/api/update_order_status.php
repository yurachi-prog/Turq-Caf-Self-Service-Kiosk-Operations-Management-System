<?php
// ============================================================
// API: Update Order Status
// ============================================================
ob_start(); // Buffer any stray output
header('Content-Type: application/json');

// Start session manually so redirect doesn't break JSON response
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Auth check — return JSON error instead of redirect for API requests
if (empty($_SESSION['employee_id'])) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Not authenticated. Please log in.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$input  = json_decode(file_get_contents('php://input'), true);
$id     = (int)($input['order_id'] ?? 0);
$status = trim($input['status'] ?? '');
$reason = trim($input['cancel_reason'] ?? '');

$allowed = ['Pending', 'Preparing', 'Completed', 'Cancelled'];
if (!$id || !in_array($status, $allowed, true)) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid order ID or status.']);
    exit;
}

try {
    if ($status === 'Preparing') {
        // Only check and deduct if the order is actually pending (prevent double deduction)
        $currentStatus = $pdo->query("SELECT order_status FROM orders WHERE order_id = $id")->fetchColumn();
        if ($currentStatus === 'Pending') {
            if (!check_sufficient_stock_for_order($pdo, $id)) {
                $pdo->prepare("UPDATE orders SET order_status = 'Cancelled', cancel_reason = 'Cancelled due to low supply' WHERE order_id = ?")->execute([$id]);
                ob_end_clean();
                echo json_encode(['success' => false, 'message' => 'Cannot proceed order due to low stock. Order automatically cancelled.']);
                exit;
            }
            deduct_inventory_for_order($pdo, $id);
        }
    }

    if ($status === 'Cancelled') {
        $stmt = $pdo->prepare("UPDATE orders SET order_status = ?, cancel_reason = ? WHERE order_id = ?");
        $stmt->execute([$status, $reason, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
        $stmt->execute([$status, $id]);
    }
    
    ob_end_clean();
    echo json_encode(['success' => true, 'message' => "Order #$id updated to $status."]);
} catch (PDOException $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
