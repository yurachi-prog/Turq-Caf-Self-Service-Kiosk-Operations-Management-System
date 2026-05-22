<?php
$pageTitle    = 'Product Recipe';
$pageSubtitle = 'Manage ingredients needed for this product';
$activePage   = 'menu';
require_once __DIR__ . '/../includes/admin_header.php';

$product_id = (int)($_GET['id'] ?? 0);
if (!$product_id) {
    header('Location: /torki_cafe/admin/menu.php');
    exit;
}

// Fetch Product
$stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /torki_cafe/admin/menu.php');
    exit;
}

$msg = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_ingredient') {
        $inv_id = (int)$_POST['inventory_id'];
        $qty = (float)$_POST['quantity_used'];
        
        // Check if exists
        $check = $pdo->prepare("SELECT id FROM product_ingredients WHERE product_id = ? AND inventory_id = ?");
        $check->execute([$product_id, $inv_id]);
        if ($check->fetch()) {
            $msg = 'error:This ingredient is already added to the recipe.';
        } else {
            $pdo->prepare("INSERT INTO product_ingredients (product_id, inventory_id, quantity_used) VALUES (?, ?, ?)")
                ->execute([$product_id, $inv_id, $qty]);
            $msg = 'success:Ingredient added to recipe.';
        }
    }

    if ($action === 'remove_ingredient') {
        $pi_id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM product_ingredients WHERE id = ? AND product_id = ?")->execute([$pi_id, $product_id]);
        $msg = 'success:Ingredient removed from recipe.';
    }
}

// Fetch recipe ingredients
$ingredients = $pdo->prepare("
    SELECT pi.id, pi.quantity_used, i.ingredient_name, i.unit_of_measure 
    FROM product_ingredients pi
    JOIN inventory i ON pi.inventory_id = i.inventory_id
    WHERE pi.product_id = ?
");
$ingredients->execute([$product_id]);
$recipe = $ingredients->fetchAll();

// Fetch all inventory items for the dropdown
$inventory = $pdo->query("SELECT * FROM inventory ORDER BY ingredient_name ASC")->fetchAll();

[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['',''];
?>

<div style="margin-bottom:1rem;">
    <a href="/torki_cafe/admin/menu.php" class="btn btn-ghost">← Back to Menu</a>
</div>

<div class="card" style="max-width: 800px;">
    <div style="padding: 1.5rem; border-bottom: 1px solid var(--cream-dark);">
        <h2 style="font-family: 'Playfair Display', serif; color: var(--teal-dark); margin-bottom: 0.5rem;">
            <?= h($product['product_name']) ?> — Recipe
        </h2>
        <p style="color: var(--text-muted); font-size: 0.9rem;">
            When an order for this product is <strong>Prepared</strong>, these specific ingredients will be automatically deducted from your inventory.
        </p>
    </div>

    <div style="padding: 1.5rem;">
        <?php if ($msgText): ?>
            <div class="alert alert-<?= $msgType ?>"><?= $msgType==='success' ? '✅' : '❌' ?> <?= h($msgText) ?></div>
        <?php endif; ?>

        <!-- Add Ingredient Form -->
        <form method="POST" style="display: flex; gap: 1rem; align-items: flex-end; margin-bottom: 2rem; background: var(--cream); padding: 1rem; border-radius: var(--radius-sm);">
            <input type="hidden" name="action" value="add_ingredient">
            <div class="form-group" style="flex: 2; margin-bottom: 0;">
                <label>Select Ingredient</label>
                <select name="inventory_id" required>
                    <option value="">-- Choose --</option>
                    <?php foreach ($inventory as $i): ?>
                        <option value="<?= $i['inventory_id'] ?>"><?= h($i['ingredient_name']) ?> (<?= h($i['unit_of_measure']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                <label>Amount Used</label>
                <input type="number" name="quantity_used" step="0.001" min="0.001" required placeholder="0.00">
            </div>
            <button type="submit" class="btn btn-teal">Add</button>
        </form>

        <!-- Current Recipe Table -->
        <div class="table-wrap">
            <?php if (empty($recipe)): ?>
                <div class="empty-state">
                    <p>No ingredients have been added to this product yet.</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Ingredient</th>
                            <th>Amount Deducted per Order</th>
                            <th style="width: 80px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recipe as $r): ?>
                        <tr>
                            <td><strong><?= h($r['ingredient_name']) ?></strong></td>
                            <td><?= number_format($r['quantity_used'], 3) ?> <?= h($r['unit_of_measure']) ?></td>
                            <td>
                                <form method="POST">
                                    <input type="hidden" name="action" value="remove_ingredient">
                                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                    <button type="submit" class="btn btn-red btn-sm" onclick="return confirm('Remove ingredient?');">Remove</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
