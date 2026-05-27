<?php
$pageTitle = 'Driver Details';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('drivers');

$id = (int) ($_GET['id'] ?? 0);
$db = getDB();
$driver = $db->prepare('SELECT * FROM drivers WHERE id = ?');
$driver->execute([$id]);
$driver = $driver->fetch();
if (!$driver) { flash('danger', 'Driver not found.'); redirect('/modules/drivers/index.php'); }

require_once __DIR__ . '/../../includes/header.php';

$violations = $db->prepare('SELECT v.*, vt.name AS violation_name FROM violations v JOIN violation_types vt ON v.violation_type_id = vt.id WHERE v.driver_id = ? ORDER BY v.violation_date DESC');
$violations->execute([$id]);
$violations = $violations->fetchAll();

$vehicles = $db->prepare('SELECT * FROM vehicles WHERE driver_id = ?');
$vehicles->execute([$id]);
$vehicles = $vehicles->fetchAll();
?>

<div class="d-flex justify-content-between mb-4">
    <h5><?= sanitize($driver['last_name'] . ', ' . $driver['first_name']) ?></h5>
    <div>
        <?php if (moduleCanWrite('drivers')): ?>
        <?php if (moduleCanWrite('drivers')): ?><a href="edit.php?id=<?= $id ?>" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Edit</a><?php endif; ?>
        <?php endif; ?>
        <a href="index.php" class="btn btn-outline-secondary">Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card"><div class="card-body">
            <table class="table table-sm mb-0">
                <tr><th>License #</th><td><code><?= sanitize($driver['license_number']) ?></code></td></tr>
                <tr><th>Status</th><td><?= statusBadge($driver['status']) ?></td></tr>
                <tr><th>Phone</th><td><?= sanitize($driver['phone'] ?? '—') ?></td></tr>
                <tr><th>Email</th><td><?= sanitize($driver['email'] ?? '—') ?></td></tr>
                <tr><th>License Type</th><td><?= sanitize($driver['license_type'] ?? '—') ?></td></tr>
                <tr><th>Expiry</th><td><?= formatDate($driver['license_expiry']) ?></td></tr>
                <tr><th>Address</th><td><?= sanitize($driver['address'] ?? '—') ?></td></tr>
            </table>
        </div></div>
        <div class="card mt-3"><div class="card-header"><strong>Vehicles</strong></div>
            <ul class="list-group list-group-flush">
            <?php foreach ($vehicles as $v): ?>
            <li class="list-group-item"><a href="<?= BASE_URL ?>/modules/vehicles/view.php?id=<?= $v['id'] ?>"><?= sanitize($v['plate_number']) ?></a> — <?= sanitize($v['make'] . ' ' . $v['model']) ?></li>
            <?php endforeach; if (empty($vehicles)): ?><li class="list-group-item text-muted">No vehicles linked.</li><?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card"><div class="card-header"><strong>Violation History</strong></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Number</th><th>Violation</th><th>Date</th><th>Fine</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($violations as $v): ?>
                    <tr>
                        <td><a href="<?= BASE_URL ?>/modules/violations/view.php?id=<?= $v['id'] ?>"><?= sanitize($v['violation_number']) ?></a></td>
                        <td><?= sanitize($v['violation_name']) ?></td>
                        <td><?= formatDate($v['violation_date']) ?></td>
                        <td><?= formatMoney($v['fine_amount']) ?></td>
                        <td><?= statusBadge($v['status']) ?></td>
                    </tr>
                    <?php endforeach; if (empty($violations)): ?><tr><td colspan="5" class="text-muted text-center">No violations on record.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
