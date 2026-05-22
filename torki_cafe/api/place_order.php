<?php
// ============================================================
// API: Place Order + Deduct Inventory
// ============================================================
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$items          = $input['items']          ?? [];
$payment_method = $input['payment_method'] ?? 'Cash';

if (empty($items)) {
    echo json_encode(['success' => false, 'message' => 'No items in order.']);
    exit;
}

$allowed_payment = ['Cash', 'GCash', 'Card'];
if (!in_array($payment_method, $allowed_payment)) $payment_method = 'Cash';

try {
    $pdo->beginTransaction();

    // 1. Create customer session
    $session_id = 'sess_' . date('YmdHis') . '_' . bin2hex(random_bytes(4));
    $stmt = $pdo->prepare("INSERT INTO customers (session_id, order_date) VALUES (?, NOW())");
    $stmt->execute([$session_id]);
    $customer_id = (int)$pdo->lastInsertId();

    // 2. Validate products and compute total
    $total = 0;
    $validated = [];
    $prodStmt = $pdo->prepare("SELECT product_id, price, is_available FROM products WHERE product_id = ?");
    foreach ($items as $item) {
        $pid = (int)($item['product_id'] ?? 0);
        $qty = max(1, (int)($item['qty'] ?? 1));
        $prodStmt->execute([$pid]);
        $product = $prodStmt->fetch();
        if (!$product || !$product['is_available']) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'A product is unavailable. Please refresh the menu.']);
            exit;
        }
        $validated[] = ['product_id' => $pid, 'qty' => $qty, 'unit_price' => (float)$product['price']];
        $total += $qty * (float)$product['price'];
    }

    // 3. Create order
    $stmt = $pdo->prepare("INSERT INTO orders (customer_id, order_datetime, total_amount, payment_method, order_status) VALUES (?, NOW(), ?, ?, 'Pending')");
    $stmt->execute([$customer_id, $total, $payment_method]);
    $order_id = (int)$pdo->lastInsertId();

    // 4. Insert order items
    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
    foreach ($validated as $v) {
        $itemStmt->execute([$order_id, $v['product_id'], $v['qty'], $v['unit_price']]);
    }

    // 5. Inventory deduction is now handled when admin clicks Prepare

    // 6. Update or insert daily sales report
    $pdo->prepare(
        "INSERT INTO sales_reports (report_date, total_sales, total_orders)
         VALUES (CURDATE(), ?, 1)
         ON DUPLICATE KEY UPDATE
           total_sales  = total_sales  + VALUES(total_sales),
           total_orders = total_orders + 1"
    )->execute([$total]);

    $pdo->commit();

    echo json_encode(['success' => true, 'order_id' => $order_id, 'total' => $total]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
