<?php
$pageTitle = 'Driver Management';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('drivers');

$db = getDB();
$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = '1=1';
$params = [];
if ($search) {
    $where .= ' AND (license_number LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR phone LIKE ?)';
    $s = "%$search%";
    $params = [$s, $s, $s, $s];
}

$countStmt = $db->prepare("SELECT COUNT(*) FROM drivers WHERE $where");
$countStmt->execute($params);
$pager = paginate((int) $countStmt->fetchColumn(), $page);

$stmt = $db->prepare("SELECT * FROM drivers WHERE $where ORDER BY last_name, first_name LIMIT {$pager['per_page']} OFFSET {$pager['offset']}");
$stmt->execute($params);
$drivers = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="q" class="form-control" placeholder="Search drivers..." value="<?= sanitize($search) ?>">
        <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
    </form>
    <?php if (moduleCanWrite('drivers')): ?>
    <a href="create.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Driver</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr>
                <th>License #</th><th>Name</th><th>Phone</th><th>License Type</th><th>Expiry</th><th>Status</th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($drivers as $d): ?>
            <tr data-searchable>
                <td><code><?= sanitize($d['license_number']) ?></code></td>
                <td><?= sanitize($d['last_name'] . ', ' . $d['first_name']) ?></td>
                <td><?= sanitize($d['phone'] ?? '—') ?></td>
                <td><?= sanitize($d['license_type'] ?? '—') ?></td>
                <td><?= formatDate($d['license_expiry']) ?></td>
                <td><?= statusBadge($d['status']) ?></td>
                <td>
                    <a href="view.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    <a href="edit.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
