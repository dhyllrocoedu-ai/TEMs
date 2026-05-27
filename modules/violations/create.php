<?php
$pageTitle = 'Record Violation';
require_once __DIR__ . '/../../includes/auth.php';
requireModuleWrite('violations');

$db = getDB();
$drivers = $db->query('SELECT id, first_name, last_name, license_number FROM drivers ORDER BY last_name')->fetchAll();
$vehicles = $db->query('SELECT id, plate_number, driver_id FROM vehicles ORDER BY plate_number')->fetchAll();
$types = $db->query('SELECT * FROM violation_types WHERE is_active = 1 ORDER BY name')->fetchAll();

$officerId = getOfficerId($_SESSION['user_id']);
if (!$officerId && $_SESSION['role'] === 'administrator') {
    $officerId = $db->query('SELECT id FROM officers LIMIT 1')->fetchColumn();
}
if (!$officerId) {
    flash('warning', 'No officer profile linked to your account.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $officerId) {
    $typeId = (int) $_POST['violation_type_id'];
    $type = $db->prepare('SELECT base_fine FROM violation_types WHERE id = ?');
    $type->execute([$typeId]);
    $fine = (float) ($type->fetchColumn() ?: 0);

    $violationNumber = generateNumber('VIO');
    $data = [
        $violationNumber,
        (int) $_POST['driver_id'],
        $_POST['vehicle_id'] ?: null,
        $officerId,
        $typeId,
        trim($_POST['location'] ?? ''),
        $_POST['latitude'] ?: null,
        $_POST['longitude'] ?: null,
        $_POST['violation_date'] ?: date('Y-m-d H:i:s'),
        trim($_POST['description'] ?? ''),
        $fine,
        'cited',
        trim($_POST['notes'] ?? ''),
    ];

    $db->prepare('INSERT INTO violations (violation_number, driver_id, vehicle_id, officer_id, violation_type_id, location, latitude, longitude, violation_date, description, fine_amount, status, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($data);
    $vid = (int) $db->lastInsertId();

    $citationNumber = generateNumber('CIT');
    $dueDate = date('Y-m-d', strtotime('+30 days'));
    $qrData = json_encode(['citation' => $citationNumber, 'violation' => $violationNumber, 'fine' => $fine]);
    $signature = hash('sha256', $citationNumber . $violationNumber . time());

    $db->prepare('INSERT INTO citations (citation_number, violation_id, qr_code, digital_signature, issued_at, due_date) VALUES (?,?,?,?,?,?)')->execute([
        $citationNumber, $vid, $qrData, $signature, date('Y-m-d H:i:s'), $dueDate
    ]);

    auditLog('create', 'violations', $vid);
    createNotification(null, 'New Violation', "Violation $violationNumber recorded.", 'info', BASE_URL . '/modules/violations/view.php?id=' . $vid);
    flash('success', "Violation recorded. Citation $citationNumber generated.");
    redirect('/modules/violations/view.php?id=' . $vid);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center"><div class="col-lg-9">
<div class="card"><div class="card-body">
<form method="POST" id="violationForm">
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Driver *</label>
            <select name="driver_id" class="form-select" required id="driverSelect">
                <option value="">Select driver</option>
                <?php foreach ($drivers as $d): ?><option value="<?= $d['id'] ?>"><?= sanitize($d['last_name'].', '.$d['first_name'].' ('.$d['license_number'].')') ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-md-6"><label class="form-label">Vehicle</label>
            <select name="vehicle_id" class="form-select" id="vehicleSelect"><option value="">— Optional —</option>
            <?php foreach ($vehicles as $veh): ?><option value="<?= $veh['id'] ?>" data-driver="<?= $veh['driver_id'] ?>"><?= sanitize($veh['plate_number']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-md-6"><label class="form-label">Violation Type *</label>
            <select name="violation_type_id" class="form-select" required id="typeSelect">
                <?php foreach ($types as $t): ?><option value="<?= $t['id'] ?>" data-fine="<?= $t['base_fine'] ?>"><?= sanitize($t['code'].' - '.$t['name'].' ('.formatMoney($t['base_fine']).')') ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-md-6"><label class="form-label">Violation Date/Time</label>
            <input type="datetime-local" name="violation_date" class="form-control" value="<?= date('Y-m-d\TH:i') ?>"></div>
        <div class="col-md-8"><label class="form-label">Location</label><input type="text" name="location" class="form-control" placeholder="Street, Barangay, City"></div>
        <div class="col-md-2"><label class="form-label">Latitude</label><input type="text" name="latitude" class="form-control" id="lat" placeholder="14.5995"></div>
        <div class="col-md-2"><label class="form-label">Longitude</label><input type="text" name="longitude" class="form-control" id="lng" placeholder="120.9842"></div>
        <div class="col-12"><button type="button" class="btn btn-sm btn-outline-info" onclick="getLocation()"><i class="bi bi-geo-alt"></i> Use Current GPS</button></div>
        <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
        <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="1"></textarea></div>
        <div class="col-12"><div class="alert alert-info">Estimated fine: <strong id="finePreview">—</strong></div></div>
    </div>
    <div class="mt-4"><button class="btn btn-primary" <?= !$officerId?'disabled':'' ?>>Record & Generate Citation</button></div>
</form>
</div></div></div></div>

<?php
$extraScripts = '<script>
function getLocation(){if(navigator.geolocation){navigator.geolocation.getCurrentPosition(p=>{document.getElementById("lat").value=p.coords.latitude.toFixed(6);document.getElementById("lng").value=p.coords.longitude.toFixed(6);});}}
const ts=document.getElementById("typeSelect"),fp=document.getElementById("finePreview");
function updateFine(){const o=ts.options[ts.selectedIndex];fp.textContent=o.dataset.fine?"₱"+parseFloat(o.dataset.fine).toLocaleString("en",{minimumFractionDigits:2}):"—";}
ts.addEventListener("change",updateFine);updateFine();
</script>';
require_once __DIR__ . '/../../includes/footer.php';
