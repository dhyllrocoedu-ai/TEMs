<?php
$pageTitle = 'Backup & Restore';
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('backup');

$backupDir = __DIR__ . '/../../backups/';
if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['backup'])) {
        $filename = 'tems_backup_' . date('Y-m-d_His') . '.sql';
        $filepath = $backupDir . $filename;
        $cmd = sprintf('"%s" --user=%s %s %s > "%s" 2>&1',
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            DB_USER,
            DB_PASS ? '-p' . DB_PASS : '',
            DB_NAME,
            $filepath
        );
        exec($cmd, $output, $returnCode);
        if ($returnCode === 0 && file_exists($filepath)) {
            auditLog('backup', 'backup');
            $message = "Backup created: $filename";
        } else {
            $message = 'Backup failed. Ensure mysqldump path is correct.';
        }
    }
}

$backups = array_reverse(glob($backupDir . '*.sql') ?: []);

require_once __DIR__ . '/../../includes/header.php';
?>

<?php if ($message): ?><div class="alert alert-info"><?= sanitize($message) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card"><div class="card-body">
            <h6>Create Backup</h6>
            <p class="text-muted small">Creates a manual SQL dump of the database.</p>
            <form method="POST">
                <button type="submit" name="backup" value="1" class="btn btn-primary"><i class="bi bi-download"></i> Backup Now</button>
            </form>
        </div></div>
    </div>
    <div class="col-md-7">
        <div class="card"><div class="card-header"><strong>Available Backups</strong></div>
            <ul class="list-group list-group-flush">
            <?php foreach ($backups as $b): ?>
            <li class="list-group-item d-flex justify-content-between">
                <span><?= sanitize(basename($b)) ?></span>
                <span class="text-muted small"><?= formatDateTime(date('Y-m-d H:i:s', filemtime($b))) ?> — <?= round(filesize($b)/1024, 1) ?> KB</span>
            </li>
            <?php endforeach; if (empty($backups)): ?>
            <li class="list-group-item text-muted">No backups yet.</li>
            <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
