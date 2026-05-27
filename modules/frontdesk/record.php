<?php
require_once __DIR__ . '/../../includes/auth.php';
requireModule('front_desk');

$id = (int) ($_GET['id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("
    SELECT v.*, c.citation_number, c.due_date, c.issued_at, c.status AS citation_status,
           d.first_name, d.last_name, d.license_number, d.phone, d.address,
           veh.plate_number, veh.make, veh.model, veh.color,
           vt.name AS violation_name, vt.code AS violation_code
    FROM violations v
    JOIN drivers d ON v.driver_id = d.id
    JOIN violation_types vt ON v.violation_type_id = vt.id
    LEFT JOIN citations c ON c.violation_id = v.id
    LEFT JOIN vehicles veh ON v.vehicle_id = veh.id
    WHERE v.id = ?
");
$stmt->execute([$id]);
$record = $stmt->fetch();

if (!$record) {
    flash('danger', 'Record not found.');
    redirect('/modules/frontdesk/index.php');
}

$pageTitle = 'Record — ' . $record['violation_number'];

$payments = $db->prepare('SELECT * FROM payments WHERE violation_id = ? ORDER BY payment_date DESC');
$payments->execute([$id]);
$payments = $payments->fetchAll();

$citStmt = $db->prepare('SELECT id FROM citations WHERE violation_id = ?');
$citStmt->execute([$id]);
$citationId = (int) $citStmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_follow_up'])) {
    $note = trim($_POST['follow_up_text'] ?? '');
    if ($note !== '') {
        $existing = trim($record['notes'] ?? '');
        $stamp = date('Y-m-d H:i') . ' [Front Desk - ' . $_SESSION['full_name'] . ']: ' . $note;
        $combined = $existing ? $existing . "\n" . $stamp : $stamp;
        $db->prepare('UPDATE violations SET notes = ? WHERE id = ?')->execute([$combined, $id]);
        auditLog('follow_up', 'front_desk', $id, null, ['note' => $note]);
        flash('success', 'Follow-up note saved.');
        redirect('/modules/frontdesk/record.php?id=' . $id);
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back to search</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Violation & Citation</strong>
                <?= statusBadge($record['status']) ?>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted small">Violation #</div>
                        <div class="fw-semibold"><?= sanitize($record['violation_number']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Citation #</div>
                        <div class="fw-semibold"><?= sanitize($record['citation_number'] ?? '—') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Violation type</div>
                        <div><?= sanitize($record['violation_code'] . ' — ' . $record['violation_name']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Date / Due</div>
                        <div><?= formatDateTime($record['violation_date']) ?>
                            <?php if ($record['due_date']): ?> · Due <?= formatDate($record['due_date']) ?><?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small">Location</div>
                        <div><?= sanitize($record['location'] ?? '—') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><strong>Owner / Driver</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted small">Name</div>
                        <div class="fw-semibold"><?= sanitize($record['last_name'] . ', ' . $record['first_name']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">License</div>
                        <div><code><?= sanitize($record['license_number']) ?></code></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Phone</div>
                        <div><?= sanitize($record['phone'] ?? '—') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Vehicle</div>
                        <div>
                            <?php if ($record['plate_number']): ?>
                            <strong><?= sanitize($record['plate_number']) ?></strong>
                            — <?= sanitize(trim(($record['make'] ?? '') . ' ' . ($record['model'] ?? ''))) ?>
                            <?= $record['color'] ? '(' . sanitize($record['color']) . ')' : '' ?>
                            <?php else: ?>—<?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small">Address</div>
                        <div><?= sanitize($record['address'] ?? '—') ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3 border-primary">
            <div class="card-body text-center">
                <div class="text-muted small">Penalty due</div>
                <div class="display-6 fw-bold text-primary"><?= formatMoney($record['fine_amount']) ?></div>
            </div>
        </div>

        <?php if (!empty($payments)): ?>
        <div class="card mb-3 border-success">
            <div class="card-header bg-success-subtle text-success"><strong>Already paid</strong></div>
            <ul class="list-group list-group-flush">
            <?php foreach ($payments as $p): ?>
            <li class="list-group-item small">
                <?= formatMoney($p['amount']) ?> — <?= formatDateTime($p['payment_date']) ?><br>
                <a href="<?= BASE_URL ?>/modules/payments/receipt.php?id=<?= $p['id'] ?>" target="_blank">Receipt <?= sanitize($p['receipt_number']) ?></a>
            </li>
            <?php endforeach; ?>
            </ul>
        </div>
        <?php elseif (!in_array($record['status'], ['paid', 'dismissed'], true)): ?>
        <div class="alert alert-info small">
            <i class="bi bi-info-circle"></i> For payment, direct the visitor to the <strong>Cashier</strong> window.
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><strong>Follow-up note</strong></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="save_follow_up" value="1">
                    <div class="mb-3">
                        <label class="form-label">Office follow-up / inquiry log</label>
                        <textarea name="follow_up_text" class="form-control" rows="3" required
                                  placeholder="e.g. Visitor asked about appeal status, documents submitted..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Save follow-up</button>
                </form>
                <?php if (!empty($record['notes'])): ?>
                <hr>
                <div class="small text-muted">Previous notes</div>
                <pre class="small bg-light p-2 rounded mb-0" style="white-space:pre-wrap"><?= sanitize($record['notes']) ?></pre>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($citationId && moduleCanAccess('citations')): ?>
        <a href="<?= BASE_URL ?>/modules/citations/print.php?id=<?= $citationId ?>"
           class="btn btn-outline-dark w-100 mt-2" target="_blank">
            <i class="bi bi-printer"></i> Print citation copy
        </a>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
