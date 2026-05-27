<?php
$pageTitle = 'Appeal Management';
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('appeals');

$db = getDB();
$canAdjustFine = hasPermission('appeals_fine');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_id'])) {
    $aid = (int) $_POST['review_id'];
    $status = $_POST['status'] ?? '';
    $resolution = trim($_POST['resolution'] ?? '');
    $newFine = isset($_POST['new_fine_amount']) && $_POST['new_fine_amount'] !== ''
        ? (float) $_POST['new_fine_amount'] : null;

    $appeal = $db->prepare('SELECT a.*, v.fine_amount FROM appeals a JOIN violations v ON a.violation_id = v.id WHERE a.id = ?');
    $appeal->execute([$aid]);
    $appeal = $appeal->fetch();

    if (!$appeal) {
        flash('danger', 'Appeal not found.');
        redirect('/modules/appeals/index.php');
    }

    $db->prepare('UPDATE appeals SET status=?, resolution=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?')->execute([
        $status, $resolution, $_SESSION['user_id'], $aid,
    ]);

    $violationId = (int) $appeal['violation_id'];

    if ($status === 'approved') {
        $db->prepare("UPDATE violations SET status = 'dismissed' WHERE id = ?")->execute([$violationId]);
    } elseif ($status === 'approved_adjusted' && $canAdjustFine && $newFine !== null && $newFine >= 0) {
        $db->prepare("UPDATE violations SET fine_amount = ?, status = 'cited' WHERE id = ?")->execute([$newFine, $violationId]);
    } elseif ($status === 'denied') {
        $db->prepare("UPDATE violations SET status = 'cited' WHERE id = ? AND status = 'appealed'")->execute([$violationId]);
    }

    auditLog('review', 'appeals', $aid, null, [
        'status' => $status,
        'new_fine' => $newFine,
        'violation_id' => $violationId,
    ]);
    flash('success', 'Appeal reviewed successfully.');
    redirect('/modules/appeals/index.php');
}

$appeals = $db->query("
    SELECT a.*, v.violation_number, v.fine_amount, v.status AS violation_status, d.last_name, d.first_name
    FROM appeals a
    JOIN violations v ON a.violation_id = v.id
    JOIN drivers d ON v.driver_id = d.id
    ORDER BY a.filed_at DESC
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card">
    <div class="card-header"><strong>Pending &amp; reviewed appeals</strong></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr>
                <th>Appeal #</th><th>Violation</th><th>Driver</th><th>Fine</th><th>Filed</th><th>Status</th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($appeals as $a): ?>
            <tr>
                <td><?= sanitize($a['appeal_number']) ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/modules/violations/view.php?id=<?= $a['violation_id'] ?>"><?= sanitize($a['violation_number']) ?></a>
                    <?= statusBadge($a['violation_status']) ?>
                </td>
                <td><?= sanitize($a['last_name'] . ', ' . $a['first_name']) ?></td>
                <td><?= formatMoney($a['fine_amount']) ?></td>
                <td><?= formatDateTime($a['filed_at']) ?></td>
                <td><?= statusBadge($a['status']) ?></td>
                <td>
                    <?php if (in_array($a['status'], ['pending', 'under_review'], true)): ?>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#review<?= $a['id'] ?>">Review</button>
                    <div class="modal fade" id="review<?= $a['id'] ?>">
                        <div class="modal-dialog"><form method="POST" class="modal-content">
                            <input type="hidden" name="review_id" value="<?= $a['id'] ?>">
                            <div class="modal-header">
                                <h5 class="modal-title">Review appeal</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p><strong>Reason:</strong> <?= sanitize($a['reason']) ?></p>
                                <p><strong>Current fine:</strong> <?= formatMoney($a['fine_amount']) ?></p>
                                <div class="mb-3">
                                    <label class="form-label">Decision</label>
                                    <select name="status" class="form-select" id="decision<?= $a['id'] ?>">
                                        <option value="approved">Approved — dismiss violation</option>
                                        <?php if ($canAdjustFine): ?>
                                        <option value="approved_adjusted">Approved — reduce/adjust fine</option>
                                        <?php endif; ?>
                                        <option value="denied">Denied — uphold original fine</option>
                                        <option value="under_review">Keep under review</option>
                                    </select>
                                </div>
                                <?php if ($canAdjustFine): ?>
                                <div class="mb-3" id="fineBox<?= $a['id'] ?>">
                                    <label class="form-label">New fine amount (if adjusting)</label>
                                    <input type="number" name="new_fine_amount" class="form-control" step="0.01" min="0"
                                           placeholder="<?= sanitize((string) $a['fine_amount']) ?>">
                                </div>
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label class="form-label">Resolution notes</label>
                                    <textarea name="resolution" class="form-control" rows="3" required></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" class="btn btn-primary">Submit decision</button>
                            </div>
                        </form></div>
                    </div>
                    <?php else: ?>
                    <small class="text-muted"><?= sanitize($a['resolution'] ?? '—') ?></small>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
