<?php
// ============================================================
// Turq Café — Shared Helper Functions
// ============================================================

/**
 * Format a number as Philippine Peso.
 */
function peso(float $amount): string
{
    return '₱' . number_format($amount, 2);
}

/**
 * Get all active products grouped by category.
 */
function get_menu_by_category(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT * FROM products WHERE is_available = 1 AND is_deleted = 0 ORDER BY category, product_name");
    $rows = $stmt->fetchAll();
    $grouped = [];
    foreach ($rows as $row) {
        $grouped[$row['category']][] = $row;
    }
    return $grouped;
}

/**
 * Get all products (for admin).
 */
function get_all_products(PDO $pdo): array
{
    return $pdo->query("SELECT * FROM products WHERE is_deleted = 0 ORDER BY category, product_name")->fetchAll();
}

/**
 * Get inventory list with low-stock flag.
 */
function get_inventory(PDO $pdo): array
{
    return $pdo->query(
        "SELECT *, (current_stock <= reorder_threshold) AS is_low_stock FROM inventory ORDER BY ingredient_name"
    )->fetchAll();
}

/**
 * Get today's summary stats for the dashboard.
 */
function get_today_stats(PDO $pdo): array
{
    $today = date('Y-m-d');
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(total_amount),0) AS total_sales,
                COUNT(*) AS total_orders
         FROM orders
         WHERE DATE(order_datetime) = ? AND order_status = 'Completed'"
    );
    $stmt->execute([$today]);
    return $stmt->fetch();
}

/**
 * Get pending orders count.
 */
function get_pending_orders_count(PDO $pdo): int
{
    return (int) $pdo->query(
        "SELECT COUNT(*) FROM orders WHERE order_status IN ('Pending','Preparing')"
    )->fetchColumn();
}

/**
 * Get low stock count.
 */
function get_low_stock_count(PDO $pdo): int
{
    return (int) $pdo->query(
        "SELECT COUNT(*) FROM inventory WHERE current_stock <= reorder_threshold"
    )->fetchColumn();
}

/**
 * Get recent orders for the admin order queue.
 */
function get_recent_orders(PDO $pdo, int $limit = 50): array
{
    $stmt = $pdo->prepare(
        "SELECT o.*, c.session_id,
                GROUP_CONCAT(p.product_name ORDER BY oi.order_item_id SEPARATOR ', ') AS items_summary
         FROM orders o
         JOIN customers c ON o.customer_id = c.customer_id
         JOIN order_items oi ON o.order_id = oi.order_id
         JOIN products p ON oi.product_id = p.product_id
         GROUP BY o.order_id
         ORDER BY o.order_datetime DESC
         LIMIT ?"
    );
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * Get top selling products.
 */
function get_top_products(PDO $pdo, int $limit = 5): array
{
    $stmt = $pdo->prepare(
        "SELECT p.product_name, p.category,
                SUM(oi.quantity) AS total_qty,
                SUM(oi.subtotal) AS total_revenue
         FROM order_items oi
         JOIN products p ON oi.product_id = p.product_id
         JOIN orders o ON oi.order_id = o.order_id
         WHERE o.order_status = 'Completed'
         GROUP BY p.product_id
         ORDER BY total_qty DESC
         LIMIT ?"
    );
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * Get last 7 days sales for chart.
 */
function get_weekly_sales(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT DATE(order_datetime) AS sale_date,
                SUM(total_amount) AS daily_sales,
                COUNT(*) AS daily_orders
         FROM orders
         WHERE order_status = 'Completed'
           AND order_datetime >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
         GROUP BY DATE(order_datetime)
         ORDER BY sale_date"
    );
    return $stmt->fetchAll();
}

/**
 * Deduct inventory for a given order.
 * Called after order is placed.
 */
function deduct_inventory_for_order(PDO $pdo, int $order_id): void
{
    $stmt = $pdo->prepare(
        "SELECT oi.product_id, oi.quantity,
                pi.inventory_id, pi.quantity_used
         FROM order_items oi
         JOIN product_ingredients pi ON oi.product_id = pi.product_id
         WHERE oi.order_id = ?"
    );
    $stmt->execute([$order_id]);
    $rows = $stmt->fetchAll();

    $update = $pdo->prepare(
        "UPDATE inventory
         SET current_stock = GREATEST(0, current_stock - ?)
         WHERE inventory_id = ?"
    );

    foreach ($rows as $row) {
        $deduct_amount = $row['quantity_used'] * $row['quantity'];
        $update->execute([$deduct_amount, $row['inventory_id']]);
    }
}

/**
 * Check if there is enough stock to fulfill an order.
 * Returns true if enough stock, false if not.
 */
function check_sufficient_stock_for_order(PDO $pdo, int $order_id): bool
{
    $stmt = $pdo->prepare(
        "SELECT pi.inventory_id, i.current_stock, SUM(oi.quantity * pi.quantity_used) as total_needed
         FROM order_items oi
         JOIN product_ingredients pi ON oi.product_id = pi.product_id
         JOIN inventory i ON pi.inventory_id = i.inventory_id
         WHERE oi.order_id = ?
         GROUP BY pi.inventory_id, i.current_stock"
    );
    $stmt->execute([$order_id]);
    $requirements = $stmt->fetchAll();

    foreach ($requirements as $req) {
        if ($req['current_stock'] < $req['total_needed']) {
            return false;
        }
    }
    return true;
}

/**
 * E-safe HTML output.
 */
function h(mixed $val): string
{
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}
