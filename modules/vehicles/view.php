<?php
$pageTitle = 'Vehicle Details';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('vehicles');
$id = (int) ($_GET['id'] ?? 0);
$db = getDB();
$v = $db->prepare('SELECT v.*, d.first_name, d.last_name, d.license_number FROM vehicles v LEFT JOIN drivers d ON v.driver_id = d.id WHERE v.id = ?');
$v->execute([$id]); $v = $v->fetch();
if (!$v) { flash('danger', 'Not found.'); redirect('/modules/vehicles/index.php'); }

$history = $db->prepare('SELECT vi.*, vt.name AS violation_name FROM violations vi JOIN violation_types vt ON vi.violation_type_id = vt.id WHERE vi.vehicle_id = ? ORDER BY vi.violation_date DESC');
$history->execute([$id]);
$history = $history->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between mb-4">
    <h5><i class="bi bi-car-front"></i> <?= sanitize($v['plate_number']) ?></h5>
    <?php if (moduleCanWrite('vehicles')): ?><a href="edit.php?id=<?= $id ?>" class="btn btn-outline-primary">Edit</a><?php endif; ?>
</div>
<div class="row g-4">
    <div class="col-md-5">
        <div class="card"><div class="card-body">
            <table class="table table-sm">
                <tr><th>Make/Model</th><td><?= sanitize(($v['make']??'').' '.($v['model']??'')) ?></td></tr>
                <tr><th>Year / Color</th><td><?= sanitize(($v['year']??'—').' / '.($v['color']??'—')) ?></td></tr>
                <tr><th>Type</th><td><?= sanitize($v['vehicle_type']??'—') ?></td></tr>
                <tr><th>Owner</th><td><?= $v['last_name'] ? '<a href="'.BASE_URL.'/modules/drivers/view.php?id='.$v['driver_id'].'">'.sanitize($v['last_name'].', '.$v['first_name']).'</a>' : '—' ?></td></tr>
                <tr><th>Registration Expiry</th><td><?= formatDate($v['registration_expiry']) ?></td></tr>
                <tr><th>Status</th><td><?= statusBadge($v['status']) ?></td></tr>
            </table>
        </div></div>
    </div>
    <div class="col-md-7">
        <div class="card"><div class="card-header"><strong>Violation History</strong></div>
            <table class="table table-sm mb-0"><thead><tr><th>#</th><th>Violation</th><th>Date</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($history as $h): ?><tr>
                <td><a href="<?= BASE_URL ?>/modules/violations/view.php?id=<?= $h['id'] ?>"><?= sanitize($h['violation_number']) ?></a></td>
                <td><?= sanitize($h['violation_name']) ?></td>
                <td><?= formatDate($h['violation_date']) ?></td>
                <td><?= statusBadge($h['status']) ?></td>
            </tr><?php endforeach; if(empty($history)): ?><tr><td colspan="4" class="text-muted text-center">No violations.</td></tr><?php endif; ?>
            </tbody></table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
