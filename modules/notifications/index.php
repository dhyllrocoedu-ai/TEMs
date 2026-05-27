<?php
$pageTitle = 'Notifications';
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];

if (isset($_GET['read'])) {
    $db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([(int)$_GET['read'], $userId]);
    redirect('/modules/notifications/index.php');
}
if (isset($_GET['read_all'])) {
    $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
    redirect('/modules/notifications/index.php');
}

$notifications = $db->prepare('SELECT * FROM notifications WHERE user_id = ? OR user_id IS NULL ORDER BY created_at DESC LIMIT 50');
$notifications->execute([$userId]);
$notifications = $notifications->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-end mb-3">
    <a href="?read_all=1" class="btn btn-sm btn-outline-secondary">Mark all as read</a>
</div>

<div class="list-group">
<?php foreach ($notifications as $n): ?>
<a href="<?= $n['link'] ? sanitize($n['link']) : '?read='.$n['id'] ?>" class="list-group-item list-group-item-action <?= !$n['is_read']?'list-group-item-primary':'' ?>">
    <div class="d-flex justify-content-between">
        <strong><?= sanitize($n['title']) ?></strong>
        <small class="text-muted"><?= formatDateTime($n['created_at']) ?></small>
    </div>
    <p class="mb-0 small"><?= sanitize($n['message']) ?></p>
</a>
<?php endforeach; if (empty($notifications)): ?>
<div class="text-muted text-center py-5">No notifications.</div>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
