<?php
$pageTitle = 'Clamping Requests';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('clamping');

$db = getDB();
$statusFilter = $_GET['status'] ?? '';

$sql = "SELECT cr.*, o.badge_number, u.full_name AS reviewer_name
        FROM clamping_requests cr
        LEFT JOIN officers o ON cr.assigned_officer_id = o.id
        LEFT JOIN users u ON cr.reviewed_by = u.id";
$params = [];
if ($statusFilter) {
    $sql .= " WHERE cr.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY cr.created_at DESC";

$requests = $db->prepare($sql);
$requests->execute($params);
$requests = $requests->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <a href="?status=" class="btn btn-sm <?= !$statusFilter ? 'btn-dark' : 'btn-outline-secondary' ?>">All</a>
        <a href="?status=pending" class="btn btn-sm <?= $statusFilter === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>">Pending</a>
        <a href="?status=approved" class="btn btn-sm <?= $statusFilter === 'approved' ? 'btn-success' : 'btn-outline-success' ?>">Approved</a>
        <a href="?status=rejected" class="btn btn-sm <?= $statusFilter === 'rejected' ? 'btn-danger' : 'btn-outline-danger' ?>">Rejected</a>
        <a href="?status=resolved" class="btn btn-sm <?= $statusFilter === 'resolved' ? 'btn-secondary' : 'btn-outline-secondary' ?>">Resolved</a>
    </div>
</div>

<div class="card">
    <div class="card-header"><strong>All clamping requests</strong></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr>
                <th>Request #</th><th>Requester</th><th>Plate</th><th>Property</th><th>Assigned</th><th>Status</th><th>Date</th><th></th>
            </tr></thead>
            <tbody>
            <?php if (empty($requests)): ?>
            <tr><td colspan="8" class="text-muted text-center">No clamping requests found.</td></tr>
            <?php endif; ?>
            <?php foreach ($requests as $r): ?>
            <tr>
                <td><a href="view.php?id=<?= $r['id'] ?>"><?= sanitize($r['request_number']) ?></a></td>
                <td><?= sanitize($r['requester_name']) ?></td>
                <td><?= sanitize($r['plate_number']) ?></td>
                <td><?= sanitize(truncateText($r['property_address'], 40)) ?></td>
                <td><?= sanitize($r['badge_number'] ?? '—') ?></td>
                <td><?= statusBadge($r['status']) ?></td>
                <td><?= formatDate($r['created_at']) ?></td>
                <td><a href="view.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">View</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
