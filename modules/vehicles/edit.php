<?php
require_once __DIR__ . '/../../includes/auth.php';
requireModuleWrite('vehicles');
$id = (int) ($_GET['id'] ?? 0);
$db = getDB();
$v = $db->prepare('SELECT * FROM vehicles WHERE id = ?'); $v->execute([$id]); $v = $v->fetch();
if (!$v) { flash('danger', 'Not found.'); redirect('/modules/vehicles/index.php'); }
$pageTitle = 'Edit Vehicle';
$drivers = $db->query('SELECT id, first_name, last_name, license_number FROM drivers ORDER BY last_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->prepare('UPDATE vehicles SET plate_number=?, driver_id=?, make=?, model=?, year=?, color=?, vehicle_type=?, registration_expiry=?, status=? WHERE id=?')->execute([
        trim($_POST['plate_number']), $_POST['driver_id'] ?: null, trim($_POST['make']), trim($_POST['model']),
        $_POST['year'] ?: null, trim($_POST['color']), trim($_POST['vehicle_type']), $_POST['registration_expiry'] ?: null,
        $_POST['status'], $id
    ]);
    auditLog('update', 'vehicles', $id);
    flash('success', 'Updated.');
    redirect('/modules/vehicles/view.php?id=' . $id);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center"><div class="col-lg-8">
<div class="card"><div class="card-body">
<form method="POST">
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Plate Number</label><input type="text" name="plate_number" class="form-control" required value="<?= sanitize($v['plate_number']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Owner</label><select name="driver_id" class="form-select"><option value="">— None —</option><?php foreach ($drivers as $d): ?><option value="<?= $d['id'] ?>" <?= $v['driver_id']==$d['id']?'selected':'' ?>><?= sanitize($d['last_name'].', '.$d['first_name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Make</label><input type="text" name="make" class="form-control" value="<?= sanitize($v['make']??'') ?>"></div>
        <div class="col-md-4"><label class="form-label">Model</label><input type="text" name="model" class="form-control" value="<?= sanitize($v['model']??'') ?>"></div>
        <div class="col-md-4"><label class="form-label">Year</label><input type="number" name="year" class="form-control" value="<?= sanitize($v['year']??'') ?>"></div>
        <div class="col-md-4"><label class="form-label">Color</label><input type="text" name="color" class="form-control" value="<?= sanitize($v['color']??'') ?>"></div>
        <div class="col-md-4"><label class="form-label">Type</label><input type="text" name="vehicle_type" class="form-control" value="<?= sanitize($v['vehicle_type']??'') ?>"></div>
        <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['active','impounded','deregistered'] as $s): ?><option value="<?= $s ?>" <?= $v['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label">Registration Expiry</label><input type="date" name="registration_expiry" class="form-control" value="<?= sanitize($v['registration_expiry']??'') ?>"></div>
    </div>
    <div class="mt-4"><button class="btn btn-primary">Update</button></div>
</form>
</div></div></div></div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
