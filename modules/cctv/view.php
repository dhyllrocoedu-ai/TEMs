<?php
$pageTitle = 'View CCTV';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('cctv');

$db = getDB();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT * FROM cctv_cameras WHERE id = ?');
$stmt->execute([$id]);
$cam = $stmt->fetch();

if (!$cam) {
    flash('danger', 'CCTV camera not found.');
    redirect('/modules/cctv/index.php');
}

// Update last_seen_at whenever someone opens the fullscreen view
$db->prepare('UPDATE cctv_cameras SET last_seen_at = NOW() WHERE id = ?')->execute([$id]);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to monitor
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <div>
            <strong><?= sanitize($cam['name']) ?></strong>
            <div class="text-muted small">
                <i class="bi bi-geo-alt me-1"></i><?= sanitize($cam['location'] ?: 'No location') ?>
            </div>
        </div>
        <div class="text-end small">
            <div>
                <span class="badge bg-light text-dark border text-capitalize"><?= sanitize($cam['connection_type']) ?></span>
                <?php if ($cam['is_active']): ?>
                    <span class="badge bg-success-subtle text-success border-success-subtle ms-1">Online</span>
                <?php else: ?>
                    <span class="badge bg-secondary ms-1">Offline</span>
                <?php endif; ?>
            </div>
            <div class="text-muted mt-1">
                Last seen: <?= $cam['last_seen_at'] ? formatDateTime($cam['last_seen_at']) : '—' ?>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="ratio ratio-16x9 bg-black">
            <video src="<?= sanitize($cam['stream_url']) ?>" autoplay muted controls playsinline
                   style="width:100%;height:100%;object-fit:cover;background:#020617;">
                Your browser does not support embedded CCTV video.
            </video>
        </div>
    </div>
    <?php if (!empty($cam['notes'])): ?>
    <div class="card-footer small text-muted">
        <?= nl2br(sanitize($cam['notes'])) ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

