<?php
$pageTitle    = 'Inventory Management';
$pageSubtitle = 'Ingredients & stock levels';
$activePage   = 'inventory';
require_once __DIR__ . '/../includes/admin_header.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_ingredient') {
        $name  = trim($_POST['ingredient_name'] ?? '');
        $unit  = trim($_POST['unit_of_measure'] ?? 'pcs');
        $stock = (float)($_POST['current_stock'] ?? 0);
        $thresh= (float)($_POST['reorder_threshold'] ?? 10);
        if ($name) {
            $pdo->prepare("INSERT INTO inventory (ingredient_name,unit_of_measure,current_stock,reorder_threshold) VALUES (?,?,?,?)")
                ->execute([$name,$unit,$stock,$thresh]);
            $msg = 'success:Ingredient added successfully.';
        }
    }

    if ($action === 'edit_ingredient') {
        $id   = (int)$_POST['inventory_id'];
        $name = trim($_POST['ingredient_name'] ?? '');
        $unit = trim($_POST['unit_of_measure'] ?? '');
        $thresh = (float)($_POST['reorder_threshold'] ?? 10);
        if ($id && $name) {
            $pdo->prepare("UPDATE inventory SET ingredient_name=?,unit_of_measure=?,reorder_threshold=? WHERE inventory_id=?")
                ->execute([$name,$unit,$thresh,$id]);
            $msg = 'success:Ingredient updated.';
        }
    }

    if ($action === 'adjust_stock') {
        $id  = (int)$_POST['inventory_id'];
        $adj = (float)($_POST['adjustment'] ?? 0);
        $type = $_POST['adj_type'] ?? 'add';
        if ($id) {
            if ($type === 'set') {
                $pdo->prepare("UPDATE inventory SET current_stock=? WHERE inventory_id=?")->execute([$adj,$id]);
            } else {
                $op = ($type === 'add') ? '+' : '-';
                $pdo->prepare("UPDATE inventory SET current_stock=GREATEST(0,current_stock$op?) WHERE inventory_id=?")->execute([$adj,$id]);
            }
            $msg = 'success:Stock updated.';
        }
    }

    if ($action === 'delete_ingredient') {
        $id = (int)$_POST['inventory_id'];
        if ($id) {
            $pdo->prepare("DELETE FROM inventory WHERE inventory_id=?")->execute([$id]);
            $msg = 'success:Ingredient deleted.';
        }
    }
}

$inventory = get_inventory($pdo);
$lowStockItems = array_filter($inventory, fn($i) => $i['is_low_stock']);
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['',''];
?>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType ?>"><?= $msgType==='success' ? '✅' : '❌' ?> <?= h($msgText) ?></div>
<?php endif; ?>

<?php if (!empty($lowStockItems)): ?>
<div class="alert alert-warning" style="margin-bottom:1.25rem;">
  ⚠️ <strong><?= count($lowStockItems) ?> ingredient(s)</strong> are at or below reorder threshold:
  <?= implode(', ', array_map(fn($i) => '<strong>' . h($i['ingredient_name']) . '</strong>', $lowStockItems)) ?>
</div>
<?php endif; ?>

<!-- ── Top Bar ────────────────────────────────────────────── -->
<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
  <input type="text" id="tableSearch" placeholder="🔍 Search ingredients..." style="width:240px;">
  <button class="btn btn-teal" onclick="openModal('addIngredientModal')">＋ Add Ingredient</button>
</div>

<!-- ── Inventory Table ────────────────────────────────────── -->
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Ingredient</th><th>Unit</th><th>Current Stock</th><th>Threshold</th><th>Level</th><th>Last Updated</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($inventory as $item):
          $pct = $item['reorder_threshold'] > 0 ? min(100, ($item['current_stock'] / ($item['reorder_threshold'] * 2)) * 100) : 100;
          $barClass = $item['is_low_stock'] ? 'low' : ($pct < 60 ? 'mid' : '');
        ?>
        <tr>
          <td><strong><?= h($item['ingredient_name']) ?></strong></td>
          <td><?= h($item['unit_of_measure']) ?></td>
          <td>
            <strong><?= number_format($item['current_stock'],2) ?></strong>
            <span style="color:var(--text-dim); font-size:0.78rem;"> <?= h($item['unit_of_measure']) ?></span>
          </td>
          <td style="color:var(--text-muted);"><?= number_format($item['reorder_threshold'],2) ?></td>
          <td style="min-width:120px;">
            <div class="progress-bar-wrap">
              <div class="progress-bar <?= $barClass ?>" style="width:<?= round($pct) ?>%"></div>
            </div>
            <span class="badge badge-<?= $item['is_low_stock'] ? 'low' : 'ok' ?>" style="margin-top:4px;">
              <?= $item['is_low_stock'] ? '⚠ Low' : '✓ OK' ?>
            </span>
          </td>
          <td style="color:var(--text-muted); font-size:0.8rem;"><?= date('M j, g:i A', strtotime($item['last_updated'])) ?></td>
          <td>
            <div style="display:flex; gap:4px;">
              <button class="btn btn-teal btn-sm" onclick="openStockAdjModal(<?= $item['inventory_id'] ?>,'<?= h(addslashes($item['ingredient_name'])) ?>',<?= $item['current_stock'] ?>,'<?= h($item['unit_of_measure']) ?>')">📦 Adjust</button>
              <button class="btn btn-ghost btn-sm" onclick='openEditIngredient(<?= json_encode($item) ?>)'>✏️</button>
              <form method="POST" id="delInv<?= $item['inventory_id'] ?>">
                <input type="hidden" name="action" value="delete_ingredient">
                <input type="hidden" name="inventory_id" value="<?= $item['inventory_id'] ?>">
                <button type="button" class="btn btn-red btn-sm" onclick="confirmDelete('Delete this ingredient?','delInv<?= $item['inventory_id'] ?>')">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ── Add Ingredient Modal ───────────────────────────────── -->
<div class="modal-overlay" id="addIngredientModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Add Ingredient</div>
      <button class="modal-close" onclick="closeModal('addIngredientModal')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="add_ingredient">
        <div class="form-grid">
          <div class="form-group" style="grid-column:1/-1;">
            <label>Ingredient Name *</label>
            <input type="text" name="ingredient_name" required placeholder="e.g. Espresso Beans">
          </div>
          <div class="form-group">
            <label>Unit of Measure</label>
            <input type="text" name="unit_of_measure" placeholder="grams / ml / pcs" value="grams">
          </div>
          <div class="form-group">
            <label>Current Stock</label>
            <input type="number" name="current_stock" step="0.001" min="0" value="0">
          </div>
          <div class="form-group">
            <label>Reorder Threshold</label>
            <input type="number" name="reorder_threshold" step="0.001" min="0" value="10">
          </div>
        </div>
        <div class="form-footer">
          <button type="button" class="btn btn-ghost" onclick="closeModal('addIngredientModal')">Cancel</button>
          <button type="submit" class="btn btn-teal">Add Ingredient</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ── Stock Adjust Modal ─────────────────────────────────── -->
<div class="modal-overlay" id="stockAdjModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Adjust Stock — <span id="adjIngredientName"></span></div>
      <button class="modal-close" onclick="closeModal('stockAdjModal')">✕</button>
    </div>
    <div class="modal-body">
      <p style="color:var(--text-muted); margin-bottom:1rem; font-size:0.875rem;">
        Current Stock: <strong id="adjCurrentStock" style="color:var(--teal);"></strong>
      </p>
      <form method="POST">
        <input type="hidden" name="action" value="adjust_stock">
        <input type="hidden" name="inventory_id" id="adjInventoryId">
        <div class="form-grid">
          <div class="form-group">
            <label>Adjustment Type</label>
            <select name="adj_type">
              <option value="add">➕ Add Stock</option>
              <option value="subtract">➖ Subtract Stock</option>
              <option value="set">📌 Set Exact Value</option>
            </select>
          </div>
          <div class="form-group">
            <label>Amount</label>
            <input type="number" name="adjustment" id="stockAdjustAmt" step="0.001" min="0" required placeholder="0.000">
          </div>
        </div>
        <div class="form-footer">
          <button type="button" class="btn btn-ghost" onclick="closeModal('stockAdjModal')">Cancel</button>
          <button type="submit" class="btn btn-teal">Apply Adjustment</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ── Edit Ingredient Modal ──────────────────────────────── -->
<div class="modal-overlay" id="editIngredientModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Edit Ingredient</div>
      <button class="modal-close" onclick="closeModal('editIngredientModal')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="edit_ingredient">
        <input type="hidden" name="inventory_id" id="editInv_id">
        <div class="form-grid">
          <div class="form-group" style="grid-column:1/-1;">
            <label>Ingredient Name</label>
            <input type="text" name="ingredient_name" id="editInv_name" required>
          </div>
          <div class="form-group">
            <label>Unit of Measure</label>
            <input type="text" name="unit_of_measure" id="editInv_unit">
          </div>
          <div class="form-group">
            <label>Reorder Threshold</label>
            <input type="number" name="reorder_threshold" id="editInv_thresh" step="0.001" min="0">
          </div>
        </div>
        <div class="form-footer">
          <button type="button" class="btn btn-ghost" onclick="closeModal('editIngredientModal')">Cancel</button>
          <button type="submit" class="btn btn-teal">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openStockAdjModal(id, name, stock, unit) {
  document.getElementById('adjInventoryId').value = id;
  document.getElementById('adjIngredientName').textContent = name;
  document.getElementById('adjCurrentStock').textContent = stock + ' ' + unit;
  document.getElementById('stockAdjustAmt').value = '';
  openModal('stockAdjModal');
}

function openEditIngredient(data) {
  document.getElementById('editInv_id').value    = data.inventory_id;
  document.getElementById('editInv_name').value  = data.ingredient_name;
  document.getElementById('editInv_unit').value  = data.unit_of_measure;
  document.getElementById('editInv_thresh').value= data.reorder_threshold;
  openModal('editIngredientModal');
}
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
