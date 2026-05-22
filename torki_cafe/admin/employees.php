<?php
$pageTitle    = 'Employee Management';
$pageSubtitle = 'Accounts, roles, and access control';
$activePage   = 'employees';
require_once __DIR__ . '/../includes/admin_header.php';
require_role(['Owner','Supervisor']);

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $full_name = trim($_POST['full_name'] ?? '');
        $role      = $_POST['role'] ?? 'Barista';
        $username  = trim($_POST['username'] ?? '');
        $password  = $_POST['password'] ?? '';
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if ($full_name && $username && strlen($password) >= 6) {
            // Check username unique
            $check = $pdo->prepare("SELECT employee_id FROM employees WHERE username=?");
            $check->execute([$username]);
            if ($check->fetch()) {
                $msg = 'error:Username already exists. Choose a different one.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO employees (full_name,role,username,password_hash,is_active) VALUES (?,?,?,?,?)")
                    ->execute([$full_name,$role,$username,$hash,$is_active]);
                $msg = 'success:Employee account created.';
            }
        } else {
            $msg = 'error:Please fill all fields. Password must be at least 6 characters.';
        }
    }

    if ($action === 'edit') {
        $id        = (int)$_POST['employee_id'];
        $full_name = trim($_POST['full_name'] ?? '');
        $role      = $_POST['role'] ?? 'Barista';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $newpass   = $_POST['new_password'] ?? '';

        if ($id && $full_name) {
            if ($newpass && strlen($newpass) >= 6) {
                $hash = password_hash($newpass, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE employees SET full_name=?,role=?,is_active=?,password_hash=? WHERE employee_id=?")
                    ->execute([$full_name,$role,$is_active,$hash,$id]);
            } else {
                $pdo->prepare("UPDATE employees SET full_name=?,role=?,is_active=? WHERE employee_id=?")
                    ->execute([$full_name,$role,$is_active,$id]);
            }
            $msg = 'success:Employee updated.';
        }
    }

    if ($action === 'delete') {
        $id = (int)$_POST['employee_id'];
        if ($id && $id !== (int)$_SESSION['employee_id']) {
            $pdo->prepare("DELETE FROM employees WHERE employee_id=?")->execute([$id]);
            $msg = 'success:Employee deleted.';
        } else {
            $msg = 'error:You cannot delete your own account.';
        }
    }
}

$employees = $pdo->query("SELECT * FROM employees ORDER BY is_active DESC, full_name")->fetchAll();
$roles = ['Owner','Supervisor','Barista','Cashier','Chef'];
[$msgType,$msgText] = $msg ? explode(':',$msg,2) : ['',''];
?>

<?php if ($msgText): ?>
  <div class="alert alert-<?= $msgType ?>"><?= $msgType==='success' ? '✅' : '❌' ?> <?= h($msgText) ?></div>
<?php endif; ?>

<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
  <input type="text" id="tableSearch" placeholder="🔍 Search employees..." style="width:240px;">
  <button class="btn btn-teal" onclick="openModal('addEmpModal')">＋ Add Employee</button>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Name</th><th>Role</th><th>Username</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($employees as $emp): ?>
        <tr>
          <td>
            <div style="display:flex; align-items:center; gap:10px;">
              <div style="width:34px;height:34px;background:linear-gradient(135deg,var(--purple),var(--teal));border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;flex-shrink:0;">
                <?= strtoupper(substr($emp['full_name'],0,1)) ?>
              </div>
              <strong><?= h($emp['full_name']) ?></strong>
            </div>
          </td>
          <td><?= h($emp['role']) ?></td>
          <td><code style="background:var(--surface-2); padding:2px 8px; border-radius:4px; font-size:0.82rem;"><?= h($emp['username']) ?></code></td>
          <td><span class="badge badge-<?= $emp['is_active'] ? 'active' : 'inactive' ?>"><?= $emp['is_active'] ? 'Active' : 'Inactive' ?></span></td>
          <td style="color:var(--text-muted); font-size:0.82rem;"><?= date('M j, Y', strtotime($emp['created_at'])) ?></td>
          <td>
            <div style="display:flex; gap:4px;">
              <button class="btn btn-ghost btn-sm" onclick='openEditEmp(<?= json_encode(["employee_id"=>$emp['employee_id'],"full_name"=>$emp['full_name'],"role"=>$emp['role'],"is_active"=>$emp['is_active']]) ?>)'>✏️ Edit</button>
              <?php if ($emp['employee_id'] !== (int)$_SESSION['employee_id']): ?>
              <form method="POST" id="delEmp<?= $emp['employee_id'] ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="employee_id" value="<?= $emp['employee_id'] ?>">
                <button type="button" class="btn btn-red btn-sm" onclick="confirmDelete('Delete employee <?= h(addslashes($emp['full_name'])) ?>?','delEmp<?= $emp['employee_id'] ?>')">🗑️</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Employee Modal -->
<div class="modal-overlay" id="addEmpModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Add Employee</div>
      <button class="modal-close" onclick="closeModal('addEmpModal')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
          <div class="form-group" style="grid-column:1/-1;">
            <label>Full Name *</label>
            <input type="text" name="full_name" required placeholder="e.g. Juan dela Cruz">
          </div>
          <div class="form-group">
            <label>Role *</label>
            <select name="role"><?php foreach($roles as $r): ?><option><?= $r ?></option><?php endforeach; ?></select>
          </div>
          <div class="form-group" style="display:flex; align-items:flex-end;">
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; text-transform:none; font-size:0.875rem;">
              <input type="checkbox" name="is_active" checked style="width:auto;"> Active Account
            </label>
          </div>
          <div class="form-group">
            <label>Username *</label>
            <input type="text" name="username" required placeholder="login username">
          </div>
          <div class="form-group">
            <label>Password * (min 6 chars)</label>
            <input type="password" name="password" required placeholder="••••••••">
          </div>
        </div>
        <div class="form-footer">
          <button type="button" class="btn btn-ghost" onclick="closeModal('addEmpModal')">Cancel</button>
          <button type="submit" class="btn btn-teal">Add Employee</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Employee Modal -->
<div class="modal-overlay" id="editEmpModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Edit Employee</div>
      <button class="modal-close" onclick="closeModal('editEmpModal')">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="employee_id" id="editEmpId">
        <div class="form-grid">
          <div class="form-group" style="grid-column:1/-1;">
            <label>Full Name</label>
            <input type="text" name="full_name" id="editEmpName" required>
          </div>
          <div class="form-group">
            <label>Role</label>
            <select name="role" id="editEmpRole"><?php foreach($roles as $r): ?><option value="<?= $r ?>"><?= $r ?></option><?php endforeach; ?></select>
          </div>
          <div class="form-group" style="display:flex; align-items:flex-end;">
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; text-transform:none; font-size:0.875rem;">
              <input type="checkbox" name="is_active" id="editEmpActive" style="width:auto;"> Active
            </label>
          </div>
          <div class="form-group" style="grid-column:1/-1;">
            <label>New Password (leave blank to keep current)</label>
            <input type="password" name="new_password" placeholder="••••••••">
          </div>
        </div>
        <div class="form-footer">
          <button type="button" class="btn btn-ghost" onclick="closeModal('editEmpModal')">Cancel</button>
          <button type="submit" class="btn btn-teal">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openEditEmp(data) {
  document.getElementById('editEmpId').value    = data.employee_id;
  document.getElementById('editEmpName').value  = data.full_name;
  document.getElementById('editEmpRole').value  = data.role;
  document.getElementById('editEmpActive').checked = data.is_active == 1;
  openModal('editEmpModal');
}
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
