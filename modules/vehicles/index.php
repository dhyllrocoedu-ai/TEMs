<?php
$pageTitle = 'Vehicle Management';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('vehicles');

$db = getDB();
$search = trim($_GET['q'] ?? '');
$where = '1=1';
$params = [];
if ($search) {
    $where .= ' AND (v.plate_number LIKE ? OR v.make LIKE ? OR v.model LIKE ? OR d.last_name LIKE ?)';
    $s = "%$search%";
    $params = [$s, $s, $s, $s];
}

$stmt = $db->prepare("SELECT v.*, d.first_name, d.last_name FROM vehicles v LEFT JOIN drivers d ON v.driver_id = d.id WHERE $where ORDER BY v.plate_number");
$stmt->execute($params);
$vehicles = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between mb-4">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="q" class="form-control" placeholder="Search plate, make, owner..." value="<?= sanitize($search) ?>">
        <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
    </form>
    <?php if (moduleCanWrite('vehicles')): ?>
    <a href="create.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Vehicle</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Plate #</th><th>Make / Model</th><th>Year</th><th>Owner</th><th>Type</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($vehicles as $v): ?>
            <tr>
                <td><strong><?= sanitize($v['plate_number']) ?></strong></td>
                <td><?= sanitize(($v['make'] ?? '') . ' ' . ($v['model'] ?? '')) ?></td>
                <td><?= sanitize($v['year'] ?? '—') ?></td>
                <td><?= $v['last_name'] ? sanitize($v['last_name'] . ', ' . $v['first_name']) : '—' ?></td>
                <td><?= sanitize($v['vehicle_type'] ?? '—') ?></td>
                <td><?= statusBadge($v['status']) ?></td>
                <td>
                    <a href="view.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    <a href="edit.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
