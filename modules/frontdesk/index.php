<?php
$pageTitle = 'Front Desk';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('front_desk');

$db = getDB();
$q = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'all';
$results = [];
$searched = false;

if ($q !== '') {
    $searched = true;
    $like = '%' . $q . '%';
    $params = [];
    $conditions = [];

    switch ($type) {
        case 'citation':
            $conditions[] = '(c.citation_number LIKE ? OR v.violation_number LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            break;
        case 'plate':
            $conditions[] = 'veh.plate_number LIKE ?';
            $params[] = $like;
            break;
        case 'owner':
            $conditions[] = '(d.first_name LIKE ? OR d.last_name LIKE ? OR d.license_number LIKE ?
                OR CONCAT(d.first_name, " ", d.last_name) LIKE ? OR CONCAT(d.last_name, ", ", d.first_name) LIKE ?)';
            $params = array_merge($params, [$like, $like, $like, $like, $like]);
            break;
        default:
            $conditions[] = '(c.citation_number LIKE ? OR v.violation_number LIKE ?
                OR veh.plate_number LIKE ?
                OR d.first_name LIKE ? OR d.last_name LIKE ? OR d.license_number LIKE ?
                OR CONCAT(d.first_name, " ", d.last_name) LIKE ?)';
            $params = [$like, $like, $like, $like, $like, $like, $like];
    }

    $where = implode(' AND ', $conditions);

    $sql = "
        SELECT v.id AS violation_id, v.violation_number, v.violation_date, v.fine_amount, v.status,
               c.id AS citation_id, c.citation_number, c.due_date,
               d.id AS driver_id, d.first_name, d.last_name, d.license_number, d.phone,
               veh.id AS vehicle_id, veh.plate_number, veh.make, veh.model,
               vt.name AS violation_name,
               pay.id AS payment_id, pay.payment_number, pay.receipt_number, pay.payment_date
        FROM violations v
        JOIN drivers d ON v.driver_id = d.id
        JOIN violation_types vt ON v.violation_type_id = vt.id
        LEFT JOIN citations c ON c.violation_id = v.id
        LEFT JOIN vehicles veh ON v.vehicle_id = veh.id
        LEFT JOIN payments pay ON pay.violation_id = v.id AND pay.status = 'completed'
        WHERE $where
        ORDER BY v.violation_date DESC
        LIMIT 50
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4">
    <div class="d-flex align-items-center gap-3">
        <div class="gps-page-icon"><i class="bi bi-building"></i></div>
        <div>
            <h4 class="fw-bold mb-1">Front Desk — Office Counter</h4>
            <p class="text-muted mb-0">Search citations, plates, or owners. Process walk-in payments on site.</p>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-lg-8">
                <label class="form-label fw-semibold">Search</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Citation #, violation #, plate, owner name, or license..."
                           value="<?= sanitize($q) ?>" autofocus required>
                </div>
            </div>
            <div class="col-lg-2">
                <label class="form-label">Search by</label>
                <select name="type" class="form-select">
                    <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>All fields</option>
                    <option value="citation" <?= $type === 'citation' ? 'selected' : '' ?>>Citation / Violation #</option>
                    <option value="plate" <?= $type === 'plate' ? 'selected' : '' ?>>Plate number</option>
                    <option value="owner" <?= $type === 'owner' ? 'selected' : '' ?>>Owner / Driver</option>
                </select>
            </div>
            <div class="col-lg-2">
                <button type="submit" class="btn btn-primary btn-lg w-100">Search</button>
            </div>
        </form>
        <div class="mt-3 d-flex flex-wrap gap-2">
            <span class="text-muted small">Examples:</span>
            <code class="small">CIT-20260527-ABC123</code>
            <code class="small">ABC 1234</code>
            <code class="small">Garcia</code>
        </div>
    </div>
</div>

<?php if ($searched): ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Search Results</strong>
        <span class="badge bg-secondary"><?= count($results) ?> found</span>
    </div>
    <?php if (empty($results)): ?>
    <div class="card-body text-center text-muted py-5">
        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
        No records found for <strong><?= sanitize($q) ?></strong>.
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>Citation / Violation</th>
                    <th>Owner</th>
                    <th>Plate</th>
                    <th>Violation</th>
                    <th>Fine</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($results as $r): ?>
            <tr>
                <td>
                    <?php if ($r['citation_number']): ?>
                    <code><?= sanitize($r['citation_number']) ?></code><br>
                    <?php endif; ?>
                    <small class="text-muted"><?= sanitize($r['violation_number']) ?></small>
                </td>
                <td>
                    <?= sanitize($r['last_name'] . ', ' . $r['first_name']) ?><br>
                    <small class="text-muted"><?= sanitize($r['license_number']) ?></small>
                </td>
                <td><?= sanitize($r['plate_number'] ?? '—') ?></td>
                <td class="small"><?= sanitize($r['violation_name']) ?></td>
                <td><?= formatMoney($r['fine_amount']) ?></td>
                <td>
                    <?= statusBadge($r['status']) ?>
                    <?php if ($r['payment_id']): ?>
                    <br><small class="text-success">Paid</small>
                    <?php endif; ?>
                </td>
                <td class="text-nowrap">
                    <a href="record.php?id=<?= (int) $r['violation_id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i> View
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3 mt-2">
    <div class="col-md-6">
        <div class="card h-100 border-primary border-opacity-25">
            <div class="card-body">
                <h6 class="fw-bold"><i class="bi bi-receipt text-primary"></i> Citation lookup</h6>
                <p class="small text-muted mb-0">Walk-in violators can present their citation or violation number from the ticket or SMS.</p>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100 border-success border-opacity-25">
            <div class="card-body">
                <h6 class="fw-bold"><i class="bi bi-journal-text text-success"></i> Follow-up notes</h6>
                <p class="small text-muted mb-0">Log office inquiries and status updates. Payments are handled by the cashier.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
