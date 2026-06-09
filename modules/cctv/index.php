<?php
$pageTitle = 'CCTV Monitor';
require_once __DIR__ . '/../../includes/auth.php';
requireModule('cctv');

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id']) && moduleCanWrite('cctv')) {
    $id = (int) $_POST['delete_id'];
    $cam = $db->prepare('SELECT * FROM cctv_cameras WHERE id = ?');
    $cam->execute([$id]);
    $cam = $cam->fetch();
    if ($cam) {
        $db->prepare('DELETE FROM cctv_cameras WHERE id = ?')->execute([$id]);
        auditLog('delete', 'cctv', $id, $cam, null);
        flash('success', 'CCTV camera removed.');
    }
    redirect('/modules/cctv/index.php');
}

$cameras = $db->query('SELECT * FROM cctv_cameras ORDER BY is_active DESC, name')->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-sm btn-outline-secondary me-2">
            <i class="bi bi-arrow-left"></i> Back
        </a>
        <span class="fw-semibold">Live CCTV Feeds</span>
        <span class="text-muted small ms-2">Monitor traffic & intersections in real time.</span>
    </div>
    <?php if (moduleCanWrite('cctv')): ?>
    <a href="create.php" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Add CCTV
    </a>
    <?php endif; ?>
</div>

<?php if (empty($cameras)): ?>
    <div class="card">
        <div class="card-body text-center text-muted py-5">
            <i class="bi bi-camera-video-off fs-1 d-block mb-2"></i>
            <p class="mb-1">No CCTV cameras have been registered yet.</p>
            <?php if (moduleCanWrite('cctv')): ?>
            <a href="create.php" class="btn btn-primary mt-2">Add first CCTV</a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
        <?php foreach ($cameras as $c): ?>
        <div class="col">
            <div class="card h-100 shadow-sm cctv-card">
                <div class="cctv-thumb position-relative">
                    <video src="<?= sanitize($c['stream_url']) ?>" class="w-100 rounded-top"
                           autoplay muted loop playsinline
                           style="max-height: 180px; object-fit: cover; background:#020617;">
                        Your browser does not support embedded CCTV video.
                    </video>
                    <div class="cctv-overlay d-flex justify-content-between align-items-center px-2 py-1">
                        <span class="badge bg-danger"><i class="bi bi-dot"></i> LIVE</span>
                        <?php if ($c['is_active']): ?>
                            <span class="badge bg-success-subtle text-success">Online</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Offline</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body d-flex flex-column">
                    <div class="mb-1 d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <h6 class="mb-0"><?= sanitize($c['name']) ?></h6>
                            <div class="text-muted small">
                                <i class="bi bi-geo-alt me-1"></i><?= sanitize($c['location'] ?: 'No location set') ?>
                            </div>
                        </div>
                        <span class="badge bg-light text-dark border small text-capitalize">
                            <?= sanitize($c['connection_type']) ?>
                        </span>
                    </div>
                    <div class="text-muted small mb-2">
                        Last seen:
                        <?= $c['last_seen_at'] ? formatDateTime($c['last_seen_at']) : '—' ?>
                    </div>
                    <?php if (!empty($c['notes'])): ?>
                        <div class="small text-muted mb-2" style="max-height:2.5rem;overflow:hidden;">
                            <?= nl2br(sanitize($c['notes'])) ?>
                        </div>
                    <?php endif; ?>
                    <div class="mt-auto d-flex justify-content-between align-items-center">
                        <a href="view.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-arrows-fullscreen"></i> View
                        </a>
                        <?php if (moduleCanWrite('cctv')): ?>
                        <div class="btn-group btn-group-sm">
                            <a href="edit.php?id=<?= $c['id'] ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" onsubmit="return confirm('Delete CCTV <?= sanitize($c['name']) ?>?');">
                                <input type="hidden" name="delete_id" value="<?= $c['id'] ?>">
                                <button class="btn btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

