<?php
$pageTitle = 'Edit CCTV Camera';
require_once __DIR__ . '/../../includes/auth.php';
requireModuleWrite('cctv');

$db = getDB();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT * FROM cctv_cameras WHERE id = ?');
$stmt->execute([$id]);
$cam = $stmt->fetch();

if (!$cam) {
    flash('danger', 'CCTV camera not found.');
    redirect('/modules/cctv/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $url      = trim($_POST['stream_url'] ?? '');
    $type     = $_POST['connection_type'] ?? 'wifi';
    $notes    = trim($_POST['notes'] ?? '');
    $active   = isset($_POST['is_active']) ? 1 : 0;

    if ($name === '' || $url === '') {
        flash('danger', 'Name and stream URL are required.');
    } else {
        $old = $cam;
        $data = [
            'name'           => $name,
            'location'       => $location,
            'stream_url'     => $url,
            'connection_type'=> $type,
            'notes'          => $notes,
            'is_active'      => $active,
        ];
        $stmt = $db->prepare('UPDATE cctv_cameras SET name=?, location=?, stream_url=?, connection_type=?, notes=?, is_active=? WHERE id=?');
        $stmt->execute([$name, $location, $url, $type, $notes, $active, $id]);
        auditLog('update', 'cctv', $id, $old, $data);
        flash('success', 'CCTV camera updated.');
        redirect('/modules/cctv/index.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-3 d-flex justify-content-between align-items-center">
    <a href="index.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to monitor
    </a>
    <span class="text-muted small">Editing: <?= sanitize($cam['name']) ?></span>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <strong>Edit CCTV Camera</strong>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" name="name" class="form-control" required value="<?= sanitize($cam['name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control" value="<?= sanitize($cam['location']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stream URL *</label>
                        <input type="url" name="stream_url" class="form-control" required value="<?= sanitize($cam['stream_url']) ?>">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Connection Type</label>
                            <select name="connection_type" class="form-select">
                                <option value="wifi" <?= $cam['connection_type']==='wifi'?'selected':'' ?>>Wi‑Fi / Wireless</option>
                                <option value="ip" <?= $cam['connection_type']==='ip'?'selected':'' ?>>IP (LAN)</option>
                                <option value="bluetooth" <?= $cam['connection_type']==='bluetooth'?'selected':'' ?>>Bluetooth</option>
                                <option value="other" <?= $cam['connection_type']==='other'?'selected':'' ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= $cam['is_active'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_active">
                                    Mark as online
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3"><?= sanitize($cam['notes']) ?></textarea>
                    </div>
                    <button class="btn btn-primary">
                        <i class="bi bi-save"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

