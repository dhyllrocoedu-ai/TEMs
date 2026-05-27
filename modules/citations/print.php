<?php
require_once __DIR__ . '/../../includes/auth.php';
requireModule('citations');

$id = (int) ($_GET['id'] ?? 0);
$db = getDB();
$c = $db->prepare("
    SELECT c.*, v.*, d.first_name, d.last_name, d.license_number, vt.name AS violation_name, vt.code,
           veh.plate_number, u.full_name AS officer_name, o.badge_number
    FROM citations c
    JOIN violations v ON c.violation_id = v.id
    JOIN drivers d ON v.driver_id = d.id
    JOIN violation_types vt ON v.violation_type_id = vt.id
    JOIN officers o ON v.officer_id = o.id
    JOIN users u ON o.user_id = u.id
    LEFT JOIN vehicles veh ON v.vehicle_id = veh.id
    WHERE c.id = ?
");
$c->execute([$id]); $c = $c->fetch();
if (!$c) die('Citation not found.');

$db->prepare('UPDATE citations SET printed_at = NOW() WHERE id = ?')->execute([$id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Citation <?= sanitize($c['citation_number']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>@media print{.no-print{display:none}} body{font-size:12px}.ticket{border:2px solid #000;padding:20px;max-width:700px;margin:20px auto}</style>
</head>
<body>
<div class="text-center no-print my-3">
    <button onclick="window.print()" class="btn btn-primary">Print Ticket</button>
    <button onclick="window.close()" class="btn btn-secondary">Close</button>
</div>
<div class="ticket">
    <div class="text-center border-bottom pb-2 mb-3">
        <h5 class="mb-0">REPUBLIC OF THE PHILIPPINES</h5>
        <h6>TRAFFIC ENFORCEMENT CITATION</h6>
        <small><?= APP_NAME ?></small>
    </div>
    <div class="row mb-2">
        <div class="col-6"><strong>Citation No:</strong> <?= sanitize($c['citation_number']) ?></div>
        <div class="col-6 text-end"><strong>Date:</strong> <?= formatDateTime($c['issued_at']) ?></div>
    </div>
    <div class="row mb-2">
        <div class="col-6"><strong>Violation No:</strong> <?= sanitize($c['violation_number']) ?></div>
        <div class="col-6 text-end"><strong>Due Date:</strong> <?= formatDate($c['due_date']) ?></div>
    </div>
    <hr>
    <p><strong>Violator:</strong> <?= sanitize($c['last_name'].', '.$c['first_name']) ?></p>
    <p><strong>License:</strong> <?= sanitize($c['license_number']) ?> &nbsp; <strong>Plate:</strong> <?= sanitize($c['plate_number'] ?? 'N/A') ?></p>
    <p><strong>Violation:</strong> <?= sanitize($c['code'].' - '.$c['violation_name']) ?></p>
    <p><strong>Location:</strong> <?= sanitize($c['location'] ?? 'N/A') ?></p>
    <p><strong>Description:</strong> <?= sanitize($c['description'] ?? 'N/A') ?></p>
    <p class="fs-5"><strong>Penalty Amount: <?= formatMoney($c['fine_amount']) ?></strong></p>
    <hr>
    <p><strong>Issuing Officer:</strong> <?= sanitize($c['officer_name']) ?> (Badge: <?= sanitize($c['badge_number']) ?>)</p>
    <div class="row align-items-center mt-3">
        <div class="col-4 text-center">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=<?= urlencode($c['qr_code']) ?>" alt="QR">
            <br><small>Scan to verify</small>
        </div>
        <div class="col-8">
            <small><strong>Digital Signature:</strong><br><?= sanitize($c['digital_signature']) ?></small>
        </div>
    </div>
    <div class="text-center mt-4 border-top pt-2">
        <small>This is an official electronic citation. Payment must be made before the due date to avoid additional penalties.</small>
    </div>
</div>
</body>
</html>
