<?php
$pageTitle = 'Process Payment';
require_once __DIR__ . '/../../includes/auth.php';
requireModuleWrite('payments');

$db = getDB();
$violationId = (int) ($_GET['violation_id'] ?? 0);

$unpaid = $db->query("
    SELECT v.id, v.violation_number, v.fine_amount, d.last_name, d.first_name
    FROM violations v JOIN drivers d ON v.driver_id = d.id
    WHERE v.status IN ('pending','cited','overdue')
    ORDER BY v.violation_date DESC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $violationId = (int) $_POST['violation_id'];
    $amount = (float) $_POST['amount'];
    $v = $db->prepare('SELECT fine_amount FROM violations WHERE id = ?');
    $v->execute([$violationId]);
    $fine = (float) $v->fetchColumn();

    if ($amount <= 0) {
        flash('danger', 'Invalid amount.');
    } else {
        $paymentNumber = generateNumber('PAY');
        $receiptNumber = generateNumber('OR');
        $db->prepare('INSERT INTO payments (payment_number, violation_id, amount, payment_method, cashier_id, receipt_number, payment_date, status) VALUES (?,?,?,?,?,?,?,?)')->execute([
            $paymentNumber, $violationId, $amount, $_POST['payment_method'] ?? 'cash',
            $_SESSION['user_id'], $receiptNumber, date('Y-m-d H:i:s'), 'completed'
        ]);
        $db->prepare("UPDATE violations SET status = 'paid' WHERE id = ?")->execute([$violationId]);
        $pid = (int) $db->lastInsertId();
        auditLog('payment', 'payments', $pid);
        createNotification(null, 'Payment Received', "Payment $paymentNumber for violation.", 'success');
        flash('success', 'Payment processed.');
        redirect('/modules/payments/receipt.php?id=' . $pid);
    }
}

$selected = null;
if ($violationId) {
    foreach ($unpaid as $u) { if ($u['id'] == $violationId) $selected = $u; }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center"><div class="col-md-6">
<div class="card"><div class="card-body">
<form method="POST">
    <div class="mb-3"><label class="form-label">Violation *</label>
        <select name="violation_id" class="form-select" required id="violationSelect">
            <option value="">Select unpaid violation</option>
            <?php foreach ($unpaid as $u): ?>
            <option value="<?= $u['id'] ?>" data-fine="<?= $u['fine_amount'] ?>" <?= $violationId==$u['id']?'selected':'' ?>>
                <?= sanitize($u['violation_number'].' - '.$u['last_name'].', '.$u['first_name'].' ('.formatMoney($u['fine_amount']).')') ?>
            </option>
            <?php endforeach; ?>
        </select></div>
    <div class="mb-3"><label class="form-label">Amount *</label>
        <input type="number" name="amount" class="form-control" step="0.01" required id="amountInput" value="<?= $selected ? $selected['fine_amount'] : '' ?>"></div>
    <div class="mb-3"><label class="form-label">Payment Method</label>
        <select name="payment_method" class="form-select">
            <option value="cash">Cash</option><option value="card">Card</option>
            <option value="online">Online</option><option value="check">Check</option>
        </select></div>
    <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
    <button class="btn btn-success w-100">Process Payment & Print Receipt</button>
</form>
</div></div></div></div>
<script>
document.getElementById('violationSelect')?.addEventListener('change',function(){
    const o=this.options[this.selectedIndex];if(o.dataset.fine)document.getElementById('amountInput').value=o.dataset.fine;
});
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
