<?php
$pageTitle = 'Upload Evidence';
require_once __DIR__ . '/../../includes/auth.php';
requireModuleWrite('evidence');

$db = getDB();
$violationId = (int) ($_GET['violation_id'] ?? $_POST['violation_id'] ?? 0);
$violations = $db->query('SELECT id, violation_number FROM violations ORDER BY created_at DESC LIMIT 100')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $violationId = (int) $_POST['violation_id'];
    $err = validateUpload($_FILES['evidence'] ?? []);
    if ($err) {
        flash('danger', $err);
    } elseif ($violationId) {
        $file = $_FILES['evidence'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $newName = 'EVD-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
        $dest = UPLOAD_PATH . $newName;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $db->prepare('INSERT INTO evidence_files (violation_id, file_name, file_path, file_type, file_size, description, uploaded_by) VALUES (?,?,?,?,?,?,?)')->execute([
                $violationId, $file['name'], $newName, $ext, $file['size'], trim($_POST['description'] ?? ''), $_SESSION['user_id']
            ]);
            auditLog('upload', 'evidence', (int) $db->lastInsertId());
            flash('success', 'Evidence uploaded successfully.');
            redirect('/modules/violations/view.php?id=' . $violationId);
        } else {
            flash('danger', 'Failed to save file.');
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center"><div class="col-md-6">
<div class="card"><div class="card-body">
<form method="POST" enctype="multipart/form-data">
    <?php
    $staticViolation = null;
    if ($violationId) {
        $sv = $db->prepare("SELECT violation_number FROM violations WHERE id = ?");
        $sv->execute([$violationId]);
        $staticViolation = $sv->fetchColumn();
    }
    ?>
    <div class="mb-3"><label class="form-label">Violation</label>
        <input type="hidden" name="violation_id" value="<?= $violationId ?>">
        <p class="form-control-static fw-semibold pt-2"><?= sanitize($staticViolation ?? 'Not specified') ?></p></div>
    <div class="mb-3"><label class="form-label">File *</label>
        <input type="file" name="evidence" class="form-control" required accept=".jpg,.jpeg,.png,.gif,.pdf,.mp4,.webm">
        <small class="text-muted">Max 10MB. Allowed: JPG, PNG, PDF, MP4</small></div>
    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
    <button class="btn btn-primary">Upload</button>
</form>
</div></div></div></div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
