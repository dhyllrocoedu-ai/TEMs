<?php
$pageTitle = 'Evidence Management';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('evidence');

$db = getDB();
$files = $db->query("
    SELECT e.*, v.violation_number, u.full_name AS uploader
    FROM evidence_files e
    JOIN violations v ON e.violation_id = v.id
    LEFT JOIN users u ON e.uploaded_by = u.id
    ORDER BY e.created_at DESC LIMIT 50
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<?php if (moduleCanWrite('evidence')): ?>
<div class="d-flex justify-content-end mb-3">
    <a href="upload.php" class="btn btn-primary"><i class="bi bi-upload"></i> Upload Evidence</a>
</div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>File</th><th>Violation</th><th>Type</th><th>Size</th><th>Uploaded By</th><th>Validated</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($files as $f): ?>
            <tr>
                <td><?= sanitize($f['file_name']) ?></td>
                <td><a href="<?= BASE_URL ?>/modules/violations/view.php?id=<?= $f['violation_id'] ?>"><?= sanitize($f['violation_number']) ?></a></td>
                <td><?= sanitize($f['file_type'] ?? '—') ?></td>
                <td><?= $f['file_size'] ? round($f['file_size']/1024, 1).' KB' : '—' ?></td>
                <td><?= sanitize($f['uploader'] ?? '—') ?></td>
                <td><?= $f['is_validated'] ? statusBadge('approved') : statusBadge('pending') ?></td>
                <td><a href="view.php?id=<?= $f['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
