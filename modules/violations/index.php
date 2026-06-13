<?php
$pageTitle = 'Violation Management';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('violations');

$db = getDB();
$status = $_GET['status'] ?? '';
$where = '1=1';
$params = [];
if ($status) { $where .= ' AND v.status = ?'; $params[] = $status; }

$stmt = $db->prepare("
    SELECT v.*, d.first_name, d.last_name, vt.name AS violation_name, o.badge_number
    FROM violations v
    JOIN drivers d ON v.driver_id = d.id
    JOIN violation_types vt ON v.violation_type_id = vt.id
    JOIN officers o ON v.officer_id = o.id
    WHERE $where ORDER BY v.violation_date DESC LIMIT 50
");
$stmt->execute($params);
$violations = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between mb-4">
    <div class="btn-group">
        <a href="?status=" class="btn btn-sm btn-outline-secondary">All</a>
        <?php foreach (['pending','cited','paid','appealed','overdue'] as $s): ?>
        <a href="?status=<?= $s ?>" class="btn btn-sm btn-outline-secondary <?= $status===$s?'active':'' ?>"><?= ucfirst($s) ?></a>
        <?php endforeach; ?>
    </div>
    <?php if (moduleCanWrite('violations')): ?>
    <a href="create.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Record Violation</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 violations-table">
            <thead><tr><th>Number</th><th>Driver</th><th>Violation</th><th>Officer</th><th>Date</th><th>Fine</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($violations as $v): ?>
            <tr>
                <td data-label="Number"><a href="view.php?id=<?= $v['id'] ?>"><?= sanitize($v['violation_number']) ?></a></td>
                <td data-label="Driver"><?= sanitize($v['last_name'].', '.$v['first_name']) ?></td>
                <td data-label="Violation"><?= sanitize($v['violation_name']) ?></td>
                <td data-label="Officer"><?= sanitize($v['badge_number']) ?></td>
                <td data-label="Date"><?= formatDateTime($v['violation_date']) ?></td>
                <td data-label="Fine"><?= formatMoney($v['fine_amount']) ?></td>
                <td data-label="Status"><?= statusBadge($v['status']) ?></td>
                <td data-label="Action"><a href="view.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
