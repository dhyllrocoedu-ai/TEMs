<?php
$pageTitle = 'View Evidence';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('evidence');

$id = (int) ($_GET['id'] ?? 0);
$db = getDB();
$f = $db->prepare('SELECT e.*, v.violation_number FROM evidence_files e JOIN violations v ON e.violation_id = v.id WHERE e.id = ?');
$f->execute([$id]); $f = $f->fetch();
if (!$f) { flash('danger', 'Not found.'); redirect('/modules/evidence/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['validate']) && moduleCanWrite('violations')) {
    $db->prepare('UPDATE evidence_files SET is_validated=1, validated_by=?, validated_at=NOW() WHERE id=?')->execute([$_SESSION['user_id'], $id]);
    auditLog('validate', 'evidence', $id);
    flash('success', 'Evidence validated.');
    redirect('/modules/evidence/view.php?id=' . $id);
}

$fileUrl = BASE_URL . '/uploads/evidence/' . rawurlencode($f['file_path']);
$isImage = in_array($f['file_type'], ['jpg','jpeg','png','gif'], true);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card"><div class="card-body text-center">
            <?php if ($isImage): ?>
            <img src="<?= $fileUrl ?>" class="img-fluid rounded" alt="Evidence">
            <?php elseif ($f['file_type'] === 'pdf'): ?>
            <iframe src="<?= $fileUrl ?>" width="100%" height="500" class="border rounded"></iframe>
            <?php else: ?>
            <p class="text-muted py-5"><i class="bi bi-file-earmark-play fs-1"></i><br>Preview not available for this file type.</p>
            <a href="<?= $fileUrl ?>" class="btn btn-primary" download>Download File</a>
            <?php endif; ?>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <p><strong>File:</strong> <?= sanitize($f['file_name']) ?></p>
            <p><strong>Violation:</strong> <a href="<?= BASE_URL ?>/modules/violations/view.php?id=<?= $f['violation_id'] ?>"><?= sanitize($f['violation_number']) ?></a></p>
            <p><strong>Description:</strong> <?= sanitize($f['description'] ?? '—') ?></p>
            <p><strong>Validated:</strong> <?= $f['is_validated'] ? 'Yes' : 'No' ?></p>
            <?php if (!$f['is_validated']): ?>
            <form method="POST"><button name="validate" value="1" class="btn btn-success w-100">Validate Evidence</button></form>
            <?php endif; ?>
        </div></div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
