<?php
$pageTitle = 'Violation Details';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('violations');

$id = (int) ($_GET['id'] ?? 0);
$db = getDB();
$v = $db->prepare("
    SELECT v.*, d.first_name, d.last_name, d.license_number, vt.name AS violation_name, vt.code,
           veh.plate_number, o.badge_number, u.full_name AS officer_name
    FROM violations v
    JOIN drivers d ON v.driver_id = d.id
    JOIN violation_types vt ON v.violation_type_id = vt.id
    JOIN officers o ON v.officer_id = o.id
    JOIN users u ON o.user_id = u.id
    LEFT JOIN vehicles veh ON v.vehicle_id = veh.id
    WHERE v.id = ?
");
$v->execute([$id]); $v = $v->fetch();
if (!$v) { flash('danger', 'Not found.'); redirect('/modules/violations/index.php'); }

$citation = $db->prepare('SELECT * FROM citations WHERE violation_id = ?');
$citation->execute([$id]); $citation = $citation->fetch();

$evidence = $db->prepare('SELECT e.*, u.full_name AS uploader FROM evidence_files e LEFT JOIN users u ON e.uploaded_by = u.id WHERE e.violation_id = ?');
$evidence->execute([$id]); $evidence = $evidence->fetchAll();

$payments = $db->prepare('SELECT * FROM payments WHERE violation_id = ?');
$payments->execute([$id]); $payments = $payments->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between mb-4">
    <div><h5><?= sanitize($v['violation_number']) ?></h5><?= statusBadge($v['status']) ?></div>
    <div class="d-flex gap-2">
        <?php if ($citation): ?><a href="<?= BASE_URL ?>/modules/citations/print.php?id=<?= $citation['id'] ?>" class="btn btn-outline-dark" target="_blank"><i class="bi bi-printer"></i> Print Citation</a><?php endif; ?>
        <?php if (moduleCanWrite('evidence')): ?><a href="<?= BASE_URL ?>/modules/evidence/upload.php?violation_id=<?= $id ?>" class="btn btn-outline-info"><i class="bi bi-camera"></i> Upload Evidence</a><?php endif; ?>
        <?php if (moduleCanWrite('payments') && $v['status'] !== 'paid'): ?><a href="<?= BASE_URL ?>/modules/payments/create.php?violation_id=<?= $id ?>" class="btn btn-success"><i class="bi bi-cash"></i> Process Payment</a><?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card"><div class="card-header"><strong>Violation Info</strong></div><div class="card-body">
            <table class="table table-sm">
                <tr><th>Type</th><td><?= sanitize($v['code'].' - '.$v['violation_name']) ?></td></tr>
                <tr><th>Driver</th><td><a href="<?= BASE_URL ?>/modules/drivers/view.php?id=<?= $v['driver_id'] ?>"><?= sanitize($v['last_name'].', '.$v['first_name']) ?></a></td></tr>
                <tr><th>Vehicle</th><td><?= sanitize($v['plate_number'] ?? '—') ?></td></tr>
                <tr><th>Officer</th><td><?= sanitize($v['officer_name']) ?> (<?= sanitize($v['badge_number']) ?>)</td></tr>
                <tr><th>Date</th><td><?= formatDateTime($v['violation_date']) ?></td></tr>
                <tr><th>Location</th><td><?= sanitize($v['location'] ?? '—') ?></td></tr>
                <tr><th>Fine</th><td><strong><?= formatMoney($v['fine_amount']) ?></strong></td></tr>
                <tr><th>Description</th><td><?= sanitize($v['description'] ?? '—') ?></td></tr>
            </table>
        </div></div>
    </div>
    <div class="col-md-6">
        <?php if ($citation): ?>
        <div class="card"><div class="card-header"><strong>Citation</strong></div><div class="card-body text-center">
            <p><code><?= sanitize($citation['citation_number']) ?></code></p>
            <p class="small text-muted">Due: <?= formatDate($citation['due_date']) ?></p>
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?= urlencode($citation['qr_code']) ?>" alt="QR" class="qr-preview">
            <p class="small mt-2 text-muted">Sig: <?= substr(sanitize($citation['digital_signature']), 0, 16) ?>...</p>
        </div></div>
        <?php endif; ?>
        <div class="card mt-3"><div class="card-header"><strong>Evidence (<?= count($evidence) ?>)</strong></div>
            <ul class="list-group list-group-flush">
            <?php foreach ($evidence as $e): ?>
            <li class="list-group-item d-flex justify-content-between align-items-start flex-column">
                <div class="d-flex w-100 justify-content-between">
                    <a href="<?= BASE_URL ?>/modules/evidence/view.php?id=<?= $e['id'] ?>"><?= sanitize($e['file_name']) ?></a>
                    <?= $e['is_validated'] ? '<span class="badge bg-success">Validated</span>' : '<span class="badge bg-warning">Pending</span>' ?>
                </div>
                <?php if ($e['description']): ?>
                <small class="text-muted mt-1"><?= sanitize($e['description']) ?></small>
                <?php endif; ?>
            </li>
            <?php endforeach; if (empty($evidence)): ?><li class="list-group-item text-muted">No evidence uploaded.</li><?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
