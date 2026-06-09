<?php
$pageTitle = 'Add User';
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('users');

$db = getDB();
$placeholders = implode(',', array_fill(0, count(ASSIGNABLE_ROLES), '?'));
$rolesStmt = $db->prepare("SELECT * FROM roles WHERE name IN ($placeholders) ORDER BY id");
$rolesStmt->execute(ASSIGNABLE_ROLES);
$roles = $rolesStmt->fetchAll();
$hasAccountStatus = false;
try {
    $colCheck = $db->query("SHOW COLUMNS FROM users LIKE 'account_status'");
    $hasAccountStatus = (bool) $colCheck->fetch();
} catch (Throwable $e) {
    $hasAccountStatus = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roleId = (int) ($_POST['role_id'] ?? 0);
    $roleCheck = $db->prepare("SELECT id FROM roles WHERE id = ? AND name IN ($placeholders)");
    $roleCheck->execute(array_merge([$roleId], ASSIGNABLE_ROLES));
    if (!$roleCheck->fetch()) {
        flash('danger', 'Invalid role. You can only assign enforcer, supervisor, cashier, or front desk.');
        redirect('/modules/users/create.php');
    }
    $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
    try {
        if ($hasAccountStatus) {
            $db->prepare('INSERT INTO users (role_id, username, email, password, full_name, phone, account_status) VALUES (?,?,?,?,?,?,?)')->execute([
                $roleId, trim($_POST['username']), trim($_POST['email']),
                $hash, trim($_POST['full_name']), trim($_POST['phone'] ?? ''), 'pending'
            ]);
        } else {
            $db->prepare('INSERT INTO users (role_id, username, email, password, full_name, phone) VALUES (?,?,?,?,?,?)')->execute([
                $roleId, trim($_POST['username']), trim($_POST['email']),
                $hash, trim($_POST['full_name']), trim($_POST['phone'] ?? '')
            ]);
        }
        $newId = (int) $db->lastInsertId();
        auditLog('create', 'users', $newId);
        flash('success', $hasAccountStatus
            ? 'User account created and set to <strong>Pending</strong>. Approve it from User Management.'
            : 'User account created. Run migrate_user_approval.sql to enable pending approval workflow.');
        redirect('/modules/users/index.php');
    } catch (PDOException $e) {
        flash('danger', 'Username or email already exists.');
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center"><div class="col-md-6">
<div class="card"><div class="card-body">
<form method="POST">
    <div class="mb-3"><label>Full Name</label><input type="text" name="full_name" class="form-control" required></div>
    <div class="mb-3"><label>Username</label><input type="text" name="username" class="form-control" required></div>
    <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" required></div>
    <div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required minlength="6"></div>
    <div class="mb-3"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
    <div class="mb-3"><label>Role</label><select name="role_id" class="form-select"><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>"><?= ucfirst(str_replace('_',' ',$r['name'])) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-primary">Create User</button>
</form>
</div></div></div></div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
