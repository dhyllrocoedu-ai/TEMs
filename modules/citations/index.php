<?php
$pageTitle = 'Electronic Ticketing';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('citations');

$db = getDB();
$citations = $db->query("
    SELECT c.*, v.violation_number, v.fine_amount, d.last_name, d.first_name
    FROM citations c
    JOIN violations v ON c.violation_id = v.id
    JOIN drivers d ON v.driver_id = d.id
    ORDER BY c.issued_at DESC LIMIT 50
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Citation #</th><th>Violation #</th><th>Driver</th><th>Issued</th><th>Due Date</th><th>Fine</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($citations as $c): ?>
            <tr>
                <td><code><?= sanitize($c['citation_number']) ?></code></td>
                <td><a href="<?= BASE_URL ?>/modules/violations/view.php?id=<?= $c['violation_id'] ?>"><?= sanitize($c['violation_number']) ?></a></td>
                <td><?= sanitize($c['last_name'].', '.$c['first_name']) ?></td>
                <td><?= formatDateTime($c['issued_at']) ?></td>
                <td><?= formatDate($c['due_date']) ?></td>
                <td><?= formatMoney($c['fine_amount']) ?></td>
                <td><?= statusBadge($c['status']) ?></td>
                <td><a href="print.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-dark" target="_blank"><i class="bi bi-printer"></i></a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
