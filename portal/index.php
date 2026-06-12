<?php
/**
 * Citizen Portal - public lookup and appeal filing
 */
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Citizen Portal';
$result = null;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['lookup'])) {
        $ref = trim($_POST['reference'] ?? '');
        $db = getDB();
        $stmt = $db->prepare("
            SELECT v.*, d.first_name, d.last_name, vt.name AS violation_name, c.citation_number
            FROM violations v
            JOIN drivers d ON v.driver_id = d.id
            JOIN violation_types vt ON v.violation_type_id = vt.id
            LEFT JOIN citations c ON c.violation_id = v.id
            WHERE v.violation_number = ? OR c.citation_number = ?
        ");
        $stmt->execute([$ref, $ref]);
        $result = $stmt->fetch();
        if (!$result) $message = 'No record found for that reference number.';
    }
    if (isset($_POST['file_appeal']) && !empty($_POST['violation_id'])) {
        $db = getDB();
        $appealNumber = generateNumber('APL');
        $db->prepare('INSERT INTO appeals (appeal_number, violation_id, appellant_name, reason, filed_at) VALUES (?,?,?,?,?)')->execute([
            $appealNumber, (int)$_POST['violation_id'], trim($_POST['appellant_name']), trim($_POST['reason']), date('Y-m-d H:i:s')
        ]);
        $db->prepare("UPDATE violations SET status = 'appealed' WHERE id = ?")->execute([(int)$_POST['violation_id']]);
        auditLog('appeal_filed', 'appeals', (int)$db->lastInsertId());
        $message = "Appeal filed successfully. Reference: $appealNumber";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Citizen Portal - <?= APP_SHORT ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <span class="navbar-brand"><i class="bi bi-shield-check"></i> <?= APP_SHORT ?> — Citizen Portal</span>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/portal/clamping-request.php" class="btn btn-sm btn-outline-warning"><i class="bi bi-lock"></i> Request Clamping</a>
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-sm btn-outline-light">Staff Login</a>
        </div>
    </div>
</nav>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <?php if ($message): ?><div class="alert alert-info"><?= sanitize($message) ?></div><?php endif; ?>

            <div class="card mb-4">
                <div class="card-header"><strong>Look Up Violation / Citation</strong></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="input-group">
                            <input type="text" name="reference" class="form-control" placeholder="Enter Violation or Citation Number" required>
                            <button type="submit" name="lookup" value="1" class="btn btn-primary">Search</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($result): ?>
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between">
                    <strong><?= sanitize($result['violation_number']) ?></strong>
                    <?= statusBadge($result['status']) ?>
                </div>
                <div class="card-body">
                    <p><strong>Driver:</strong> <?= sanitize($result['last_name'].', '.$result['first_name']) ?></p>
                    <p><strong>Violation:</strong> <?= sanitize($result['violation_name']) ?></p>
                    <p><strong>Date:</strong> <?= formatDateTime($result['violation_date']) ?></p>
                    <p><strong>Fine:</strong> <?= formatMoney($result['fine_amount']) ?></p>
                    <?php if ($result['citation_number']): ?><p><strong>Citation:</strong> <?= sanitize($result['citation_number']) ?></p><?php endif; ?>
                </div>
            </div>

            <?php if ($result['status'] !== 'paid' && $result['status'] !== 'dismissed'): ?>
            <div class="card">
                <div class="card-header"><strong>File an Appeal</strong></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="violation_id" value="<?= $result['id'] ?>">
                        <div class="mb-3"><label>Your Name</label><input type="text" name="appellant_name" class="form-control" required></div>
                        <div class="mb-3"><label>Reason for Appeal</label><textarea name="reason" class="form-control" rows="4" required></textarea></div>
                        <button type="submit" name="file_appeal" value="1" class="btn btn-warning">Submit Appeal</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
