<?php
require_once __DIR__ . '/../../includes/auth.php';
requireModuleWrite('drivers');

$id = (int) ($_GET['id'] ?? 0);
$db = getDB();
$stmt = $db->prepare('SELECT * FROM drivers WHERE id = ?');
$stmt->execute([$id]);
$driver = $stmt->fetch();
if (!$driver) { flash('danger', 'Driver not found.'); redirect('/modules/drivers/index.php'); }

$pageTitle = 'Edit Driver';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'license_number' => trim($_POST['license_number'] ?? ''),
        'first_name'     => trim($_POST['first_name'] ?? ''),
        'last_name'      => trim($_POST['last_name'] ?? ''),
        'middle_name'    => trim($_POST['middle_name'] ?? ''),
        'date_of_birth'  => $_POST['date_of_birth'] ?: null,
        'address'        => trim($_POST['address'] ?? ''),
        'phone'          => trim($_POST['phone'] ?? ''),
        'email'          => trim($_POST['email'] ?? ''),
        'license_type'   => trim($_POST['license_type'] ?? ''),
        'license_expiry' => $_POST['license_expiry'] ?: null,
        'status'         => $_POST['status'] ?? 'active',
    ];
    $stmt = $db->prepare('UPDATE drivers SET license_number=?, first_name=?, last_name=?, middle_name=?, date_of_birth=?, address=?, phone=?, email=?, license_type=?, license_expiry=?, status=? WHERE id=?');
    $stmt->execute([...array_values($data), $id]);
    auditLog('update', 'drivers', $id, $driver, $data);
    flash('success', 'Driver updated.');
    redirect('/modules/drivers/view.php?id=' . $id);
}
$d = array_merge($driver, $_POST);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card"><div class="card-body">
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">License Number</label><input type="text" name="license_number" class="form-control" required value="<?= sanitize($d['license_number']) ?>"></div>
                    <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach (['active','suspended','revoked'] as $s): ?><option value="<?= $s ?>" <?= $d['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" required value="<?= sanitize($d['first_name']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control" value="<?= sanitize($d['middle_name'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" required value="<?= sanitize($d['last_name']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" class="form-control" value="<?= sanitize($d['date_of_birth'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= sanitize($d['phone'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= sanitize($d['email'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label">License Type</label><input type="text" name="license_type" class="form-control" value="<?= sanitize($d['license_type'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label">License Expiry</label><input type="date" name="license_expiry" class="form-control" value="<?= sanitize($d['license_expiry'] ?? '') ?>"></div>
                    <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= sanitize($d['address'] ?? '') ?></textarea></div>
                </div>
                <div class="mt-4"><button class="btn btn-primary">Update</button><a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancel</a></div>
            </form>
        </div></div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
