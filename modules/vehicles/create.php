<?php
$pageTitle = 'Add Vehicle';
require_once __DIR__ . '/../../includes/auth.php';
requireModuleWrite('vehicles');

$db = getDB();
$drivers = $db->query('SELECT id, license_number, first_name, last_name FROM drivers WHERE status = "active" ORDER BY last_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        trim($_POST['plate_number'] ?? ''),
        $_POST['driver_id'] ?: null,
        trim($_POST['make'] ?? ''),
        trim($_POST['model'] ?? ''),
        $_POST['year'] ?: null,
        trim($_POST['color'] ?? ''),
        trim($_POST['vehicle_type'] ?? ''),
        $_POST['registration_expiry'] ?: null,
        $_POST['status'] ?? 'active',
    ];
    try {
        $db->prepare('INSERT INTO vehicles (plate_number, driver_id, make, model, year, color, vehicle_type, registration_expiry, status) VALUES (?,?,?,?,?,?,?,?,?)')->execute($data);
        $id = (int) $db->lastInsertId();
        auditLog('create', 'vehicles', $id);
        flash('success', 'Vehicle added.');
        redirect('/modules/vehicles/view.php?id=' . $id);
    } catch (PDOException $e) {
        flash('danger', 'Plate number may already exist.');
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center"><div class="col-lg-8">
<div class="card"><div class="card-body">
<form method="POST">
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Plate Number *</label><input type="text" name="plate_number" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Owner (Driver)</label>
            <select name="driver_id" class="form-select"><option value="">— None —</option>
            <?php foreach ($drivers as $d): ?><option value="<?= $d['id'] ?>"><?= sanitize($d['last_name'] . ', ' . $d['first_name'] . ' (' . $d['license_number'] . ')') ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-md-4"><label class="form-label">Make</label><input type="text" name="make" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Model</label><input type="text" name="model" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Year</label><input type="number" name="year" class="form-control" min="1900" max="2099"></div>
        <div class="col-md-4"><label class="form-label">Color</label><input type="text" name="color" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Vehicle Type</label><input type="text" name="vehicle_type" class="form-control" placeholder="Sedan, SUV, Motorcycle"></div>
        <div class="col-md-4"><label class="form-label">Registration Expiry</label><input type="date" name="registration_expiry" class="form-control"></div>
    </div>
    <div class="mt-4"><button class="btn btn-primary">Save</button><a href="index.php" class="btn btn-outline-secondary">Cancel</a></div>
</form>
</div></div></div></div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
