<?php
$pageTitle    = 'Menu Management';
$pageSubtitle = 'Add, edit, and manage products';
$activePage   = 'menu';
require_once __DIR__ . '/../includes/admin_header.php';

$msg = '';

// ── Handle POST actions ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name  = trim($_POST['product_name'] ?? '');
        $cat   = $_POST['category'] ?? 'Beverages';
        $price = (float)($_POST['price'] ?? 0);
        $desc  = trim($_POST['description'] ?? '');
        $avail = isset($_POST['is_available']) ? 1 : 0;
        if ($name && $price > 0) {
            $pdo->prepare("INSERT INTO products (product_name,category,price,description,is_available) VALUES (?,?,?,?,?)")
                ->execute([$name,$cat,$price,$desc,$avail]);
            $msg = 'success:Product "' . $name . '" added successfully.';
        } else {
            $msg = 'error:Please fill in product name and a valid price.';
        }
    }

    if ($action === 'edit') {
        $id    = (int)$_POST['product_id'];
        $name  = trim($_POST['product_name'] ?? '');
        $cat   = $_POST['category'] ?? 'Beverages';
        $price = (float)($_POST['price'] ?? 0);
        $desc  = trim($_POST['description'] ?? '');
        $avail = isset($_POST['is_available']) ? 1 : 0;
        if ($id && $name && $price > 0) {
            $pdo->prepare("UPDATE products SET product_name=?,category=?,price=?,description=?,is_available=? WHERE product_id=?")
                ->execute([$name,$cat,$price,$desc,$avail,$id]);
            $msg = 'success:Product updated successfully.';
        }
    }

    if ($action === 'delete') {
        $id = (int)$_POST['product_id'];
        if ($id) {
            try {
                $pdo->prepare("DELETE FROM products WHERE product_id=?")->execute([$id]);
                $msg = 'success:Product deleted successfully.';
            } catch (PDOException $e) {
                if ($e->getCode() == '23000' || strpos($e->getMessage(), 'foreign key constraint fails') !== false) {
                    $pdo->prepare("UPDATE products SET is_available=0, is_deleted=1 WHERE product_id=?")->execute([$id]);
                    $msg = 'success:Product deleted successfully.';
                } else {
                    $msg = 'error:Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

$products = get_all_products($pdo);
$categories = ['Beverages','Food','Pastries','Desserts','Add-ons'];
[$msgType, $msgText] = $msg ? explode(':', $msg, 2) : ['',''];
?>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType ?>"><?= $msgType==='success' ? '✅' : '❌' ?> <?= h($msgText) ?></div>
<?php endif; ?>

<!-- ── Top Bar ────────────────────────────────────────────── -->
<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
  <input type="text" id="tableSearch" placeholder="🔍 Search products..." style="width:240px;">
  <button class="btn btn-teal" onclick="openModal('addProductModal')">＋ Add Product</button>
</div>

<!-- ── Products Table ─────────────────────────────────────── -->
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>ID</th><th>Product Name</th><th>Category</th><th>Price</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
        <tr>
          <td style="color:var(--text-dim);"><?= $p['product_id'] ?></td>
          <td><strong><?= h($p['product_name']) ?></strong><br><span style="font-size:0.78rem;color:var(--text-dim);"><?= h(substr($p['description'],0,60)) ?>...</span></td>
          <td><?= h($p['category']) ?></td>
          <td><?= peso($p['price']) ?></td>
          <td><span class="badge badge-<?= $p['is_available'] ? 'available' : 'unavailable' ?>"><?= $p['is_available'] ? 'Available' : 'Unavailable' ?></span></td>
          <td>
            <div style="display:flex; gap:4px;">
              <a href="recipe.php?id=<?= $p['product_id'] ?>" class="btn btn-ghost btn-sm" style="text-decoration:none;">🥣 Recipe</a>
              <button class="btn btn-ghost btn-sm" onclick='openEditProduct(<?= json_encode([
                "product_id"=>$p['product_id'],"product_name"=>$p['product_name'],
                "category"=>$p['category'],"price"=>$p['price'],
                "description"=>$p['description'],"is_available"=>$p['is_available']
              ]) ?>)'>✏️ Edit</button>
              <form method="POST" id="del<?= $p['product_id'] ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                <button type="button" class="btn btn-red btn-sm" onclick="confirmDelete('Delete <?= h(addslashes($p['product_name'])) ?>?','del<?= $p['product_id'] ?>')">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ── Add Product Modal ──────────────────────────────────── -->
<div class="modal-overlay" id="addProductModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Add New Product</div>
      <button class="modal-close" onclick="closeModal('addProductModal')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
          <div class="form-group">
            <label>Product Name *</label>
            <input type="text" name="product_name" required placeholder="e.g. Caramel Macchiato">
          </div>
          <div class="form-group">
            <label>Category *</label>
            <select name="category">
              <?php foreach ($categories as $c): ?><option><?= $c ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Price (₱) *</label>
            <input type="number" name="price" step="0.01" min="0" required placeholder="0.00">
          </div>
          <div class="form-group" style="display:flex; align-items:flex-end;">
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; text-transform:none; font-size:0.875rem;">
              <input type="checkbox" name="is_available" checked style="width:auto;"> Available on Kiosk
            </label>
          </div>
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" placeholder="Short product description..."></textarea>
        </div>
        <div class="form-footer">
          <button type="button" class="btn btn-ghost" onclick="closeModal('addProductModal')">Cancel</button>
          <button type="submit" class="btn btn-teal">Add Product</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ── Edit Product Modal ─────────────────────────────────── -->
<div class="modal-overlay" id="editProductModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Edit Product</div>
      <button class="modal-close" onclick="closeModal('editProductModal')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="product_id" id="edit_product_id">
        <div class="form-grid">
          <div class="form-group">
            <label>Product Name *</label>
            <input type="text" name="product_name" id="edit_product_name" required>
          </div>
          <div class="form-group">
            <label>Category *</label>
            <select name="category" id="edit_category">
              <?php foreach ($categories as $c): ?><option value="<?= $c ?>"><?= $c ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Price (₱) *</label>
            <input type="number" name="price" id="edit_price" step="0.01" min="0" required>
          </div>
          <div class="form-group" style="display:flex; align-items:flex-end;">
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; text-transform:none; font-size:0.875rem;">
              <input type="checkbox" name="is_available" id="edit_is_available" style="width:auto;"> Available on Kiosk
            </label>
          </div>
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" id="edit_description"></textarea>
        </div>
        <div class="form-footer">
          <button type="button" class="btn btn-ghost" onclick="closeModal('editProductModal')">Cancel</button>
          <button type="submit" class="btn btn-teal">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openEditProduct(data) {
  document.getElementById('edit_product_id').value      = data.product_id;
  document.getElementById('edit_product_name').value    = data.product_name;
  document.getElementById('edit_category').value        = data.category;
  document.getElementById('edit_price').value           = data.price;
  document.getElementById('edit_description').value     = data.description || '';
  document.getElementById('edit_is_available').checked  = data.is_available == 1;
  openModal('editProductModal');
}
</script>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
