<?php
$pageTitle = 'Reports & Analytics';
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('reports');

$db = getDB();
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$violationReport = $db->prepare("
    SELECT vt.name, vt.category, COUNT(*) AS count, SUM(v.fine_amount) AS total_fines
    FROM violations v JOIN violation_types vt ON v.violation_type_id = vt.id
    WHERE v.violation_date BETWEEN ? AND ?
    GROUP BY vt.id ORDER BY count DESC
");
$violationReport->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
$violationReport = $violationReport->fetchAll();

$revenue = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_date BETWEEN ? AND ? AND status='completed'");
$revenue->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
$revenue = (float) $revenue->fetchColumn();

$officerPerf = $db->prepare("
    SELECT u.full_name, o.badge_number, COUNT(v.id) AS violations
    FROM violations v JOIN officers o ON v.officer_id = o.id JOIN users u ON o.user_id = u.id
    WHERE v.violation_date BETWEEN ? AND ?
    GROUP BY o.id ORDER BY violations DESC
");
$officerPerf->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
$officerPerf = $officerPerf->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<form class="row g-3 mb-4" method="GET">
    <div class="col-auto"><label class="form-label">From</label><input type="date" name="from" class="form-control" value="<?= sanitize($from) ?>"></div>
    <div class="col-auto"><label class="form-label">To</label><input type="date" name="to" class="form-control" value="<?= sanitize($to) ?>"></div>
    <div class="col-auto align-self-end"><button class="btn btn-primary">Generate</button></div>
    <div class="col-auto align-self-end"><button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button></div>
</form>

<div class="row g-4 mb-4">
    <div class="col-md-4"><div class="card stat-card"><div class="card-body">
        <div class="text-muted small">Revenue (Period)</div>
        <h3><?= formatMoney($revenue) ?></h3>
    </div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="card-body">
        <div class="text-muted small">Violation Types</div>
        <h3><?= count($violationReport) ?></h3>
    </div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="card-body">
        <div class="text-muted small">Active Officers</div>
        <h3><?= count($officerPerf) ?></h3>
    </div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card"><div class="card-header"><strong>Violation Summary</strong></div>
            <table class="table mb-0"><thead><tr><th>Type</th><th>Category</th><th>Count</th><th>Total Fines</th></tr></thead>
            <tbody><?php foreach ($violationReport as $r): ?><tr>
                <td><?= sanitize($r['name']) ?></td><td><?= sanitize($r['category']) ?></td>
                <td><?= $r['count'] ?></td><td><?= formatMoney($r['total_fines']) ?></td>
            </tr><?php endforeach; ?></tbody></table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-header"><strong>Officer Performance</strong></div>
            <table class="table mb-0"><thead><tr><th>Officer</th><th>Badge</th><th>Violations</th></tr></thead>
            <tbody><?php foreach ($officerPerf as $o): ?><tr>
                <td><?= sanitize($o['full_name']) ?></td><td><?= sanitize($o['badge_number']) ?></td><td><?= $o['violations'] ?></td>
            </tr><?php endforeach; ?></tbody></table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
