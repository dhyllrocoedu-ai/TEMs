<?php
$pageTitle = 'Add CCTV Camera';
require_once __DIR__ . '/../../includes/auth.php';
requireModuleWrite('cctv');

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $url      = trim($_POST['stream_url'] ?? '');
    $type     = $_POST['connection_type'] ?? 'wifi';
    $notes    = trim($_POST['notes'] ?? '');

    if ($name === '' || $url === '') {
        flash('danger', 'Name and stream URL are required.');
    } else {
        $data = [
            'name'           => $name,
            'location'       => $location,
            'stream_url'     => $url,
            'connection_type'=> $type,
            'notes'          => $notes,
            'is_active'      => isset($_POST['is_active']) ? 1 : 0,
        ];
        $stmt = $db->prepare('INSERT INTO cctv_cameras (name, location, stream_url, connection_type, notes, is_active) VALUES (?,?,?,?,?,?)');
        $stmt->execute(array_values($data));
        $id = (int) $db->lastInsertId();
        auditLog('create', 'cctv', $id, null, $data);
        flash('success', 'CCTV camera added.');
        redirect('/modules/cctv/index.php');
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to monitor
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <strong>Add CCTV Camera</strong>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. EDSA Northbound - Camera 1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control" placeholder="Intersection, landmark, etc.">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stream URL *</label>
                        <input type="url" name="stream_url" class="form-control" required placeholder="https:// or http:// stream that the browser can play">
                        <div class="form-text">Must be a browser-playable URL (e.g. HLS, MP4, MJPEG over HTTP).</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Connection Type</label>
                            <select name="connection_type" class="form-select">
                                <option value="wifi">Wi‑Fi / Wireless</option>
                                <option value="ip">IP (LAN)</option>
                                <option value="bluetooth">Bluetooth</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
                                <label class="form-check-label" for="is_active">
                                    Mark as online
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Mounting details, contact person, Wi‑Fi SSID, etc."></textarea>
                    </div>
                    <button class="btn btn-primary">
                        <i class="bi bi-save"></i> Save Camera
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

