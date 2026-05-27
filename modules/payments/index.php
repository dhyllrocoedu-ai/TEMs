<?php
$pageTitle = 'Payment Management';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('payments');

$db = getDB();
$payments = $db->query("
    SELECT p.*, v.violation_number, d.last_name, d.first_name, u.full_name AS cashier
    FROM payments p
    JOIN violations v ON p.violation_id = v.id
    JOIN drivers d ON v.driver_id = d.id
    LEFT JOIN users u ON p.cashier_id = u.id
    ORDER BY p.payment_date DESC LIMIT 50
")->fetchAll();

$totalRevenue = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='completed'")->fetchColumn();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between mb-4">
    <div class="alert alert-success mb-0 py-2"><strong>Total Revenue:</strong> <?= formatMoney((float)$totalRevenue) ?></div>
    <?php if (moduleCanWrite('payments')): ?>
    <a href="create.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Process Payment</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Payment #</th><th>Receipt #</th><th>Violation</th><th>Driver</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
            <tr>
                <td><a href="receipt.php?id=<?= $p['id'] ?>"><?= sanitize($p['payment_number']) ?></a></td>
                <td><?= sanitize($p['receipt_number'] ?? '—') ?></td>
                <td><?= sanitize($p['violation_number']) ?></td>
                <td><?= sanitize($p['last_name'].', '.$p['first_name']) ?></td>
                <td><?= formatMoney($p['amount']) ?></td>
                <td><?= ucfirst($p['payment_method']) ?></td>
                <td><?= formatDateTime($p['payment_date']) ?></td>
                <td><?= statusBadge($p['status']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
