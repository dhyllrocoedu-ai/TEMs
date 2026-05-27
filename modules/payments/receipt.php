<?php
require_once __DIR__ . '/../../includes/auth.php';
requireModule('payments');

$id = (int) ($_GET['id'] ?? 0);
$db = getDB();
$p = $db->prepare("
    SELECT p.*, v.violation_number, v.fine_amount, d.first_name, d.last_name, u.full_name AS cashier
    FROM payments p
    JOIN violations v ON p.violation_id = v.id
    JOIN drivers d ON v.driver_id = d.id
    LEFT JOIN users u ON p.cashier_id = u.id
    WHERE p.id = ?
");
$p->execute([$id]); $p = $p->fetch();
if (!$p) die('Receipt not found.');
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Receipt <?= sanitize($p['receipt_number']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>@media print{.no-print{display:none}}.receipt{max-width:400px;margin:20px auto;border:1px dashed #333;padding:20px;font-family:monospace}</style>
</head><body>
<div class="text-center no-print my-3"><button onclick="window.print()" class="btn btn-primary">Print</button></div>
<div class="receipt text-center">
    <h6>OFFICIAL RECEIPT</h6>
    <p class="mb-0"><?= APP_NAME ?></p>
    <hr>
    <p><strong>OR #:</strong> <?= sanitize($p['receipt_number']) ?><br>
    <strong>Payment #:</strong> <?= sanitize($p['payment_number']) ?></p>
    <p><?= formatDateTime($p['payment_date']) ?></p>
    <hr>
    <p class="text-start"><strong>Violation:</strong> <?= sanitize($p['violation_number']) ?><br>
    <strong>Payor:</strong> <?= sanitize($p['last_name'].', '.$p['first_name']) ?><br>
    <strong>Amount Paid:</strong> <?= formatMoney($p['amount']) ?><br>
    <strong>Method:</strong> <?= ucfirst($p['payment_method']) ?><br>
    <strong>Cashier:</strong> <?= sanitize($p['cashier'] ?? 'N/A') ?></p>
    <hr>
    <p class="small">Thank you for your payment.</p>
</div>
</body></html>
