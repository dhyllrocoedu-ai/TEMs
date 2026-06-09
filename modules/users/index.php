<?php
$pageTitle = 'User Management';
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('users');

$db = getDB();
$currentUserId = (int) $_SESSION['user_id'];
$hasAccountStatus = false;
try {
    $colCheck = $db->query("SHOW COLUMNS FROM users LIKE 'account_status'");
    $hasAccountStatus = (bool) $colCheck->fetch();
} catch (Throwable $e) {
    $hasAccountStatus = false;
}

// ── Actions ──────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = (int) ($_POST['uid'] ?? 0);
    if ($uid === $currentUserId) {
        flash('danger', 'You cannot modify your own account here.');
        redirect('/modules/users/index.php');
    }

    if (isset($_POST['toggle_status'])) {
        $db->prepare('UPDATE users SET is_active = NOT is_active WHERE id = ?')->execute([$uid]);
        auditLog('toggle_status', 'users', $uid);
        flash('success', 'User status updated.');

    } elseif (isset($_POST['approve']) && $hasAccountStatus) {
        $db->prepare("UPDATE users SET account_status='approved', is_active=1 WHERE id = ?")->execute([$uid]);
        auditLog('approve', 'users', $uid);
        flash('success', 'Account approved.');

    } elseif (isset($_POST['reject']) && $hasAccountStatus) {
        $db->prepare("UPDATE users SET account_status='rejected', is_active=0 WHERE id = ?")->execute([$uid]);
        auditLog('reject', 'users', $uid);
        flash('warning', 'Account rejected.');

    } elseif (isset($_POST['delete'])) {
        $user = $db->prepare('SELECT username FROM users WHERE id = ?');
        $user->execute([$uid]); $user = $user->fetch();
        $db->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        auditLog('delete', 'users', $uid, ['username' => $user['username'] ?? '?']);
        flash('success', 'User deleted.');
    }
    redirect('/modules/users/index.php');
}

// ── Filter ────────────────────────────────────────────────────────────────────
$filterStatus = $_GET['filter'] ?? 'all';
$whereClause = match($filterStatus) {
    'pending'  => $hasAccountStatus ? "WHERE u.account_status = 'pending'" : "WHERE 1=0",
    'approved' => $hasAccountStatus ? "WHERE u.account_status = 'approved'" : "",
    'rejected' => $hasAccountStatus ? "WHERE u.account_status = 'rejected'" : "WHERE 1=0",
    'inactive' => "WHERE u.is_active = 0",
    default    => '',
};
$orderClause = $hasAccountStatus
    ? "ORDER BY u.account_status = 'pending' DESC, u.created_at DESC"
    : "ORDER BY u.created_at DESC";

$users = $db->query("
    SELECT u.*, r.name AS role_name
    FROM users u JOIN roles r ON u.role_id = r.id
    $whereClause
    $orderClause
")->fetchAll();

$pendingCount = 0;
if ($hasAccountStatus) {
    $pendingCount = (int) $db->query("SELECT COUNT(*) FROM users WHERE account_status='pending'")->fetchColumn();
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div class="d-flex gap-2 flex-wrap">
        <?php
        $filters = $hasAccountStatus
            ? ['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'inactive' => 'Inactive']
            : ['all' => 'All', 'inactive' => 'Inactive'];
        foreach ($filters as $key => $label):
            $active = $filterStatus === $key ? 'btn-primary' : 'btn-outline-secondary';
        ?>
        <a href="?filter=<?= $key ?>" class="btn btn-sm <?= $active ?>">
            <?= $label ?>
            <?php if ($key === 'pending' && $pendingCount > 0): ?>
            <span class="badge bg-danger"><?= $pendingCount ?></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>
    <a href="create.php" class="btn btn-primary"><i class="bi bi-person-plus"></i> Add User</a>
</div>

<?php if ($hasAccountStatus && $pendingCount > 0 && $filterStatus !== 'pending'): ?>
<div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-person-exclamation fs-5"></i>
    <div><strong><?= $pendingCount ?> account<?= $pendingCount > 1 ? 's' : '' ?> pending approval.</strong>
    <a href="?filter=pending" class="alert-link ms-1">Review now →</a></div>
</div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Last Login</th>
                    <th>Status</th>
                    <th>Account</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">No users found.</td></tr>
            <?php else: foreach ($users as $u): ?>
            <tr class="<?= (($u['account_status'] ?? 'approved') === 'pending') ? 'table-warning' : '' ?>">
                <td>
                    <div class="fw-semibold"><?= sanitize($u['full_name']) ?></div>
                    <?php if ($u['phone']): ?><div class="text-muted small"><?= sanitize($u['phone']) ?></div><?php endif; ?>
                </td>
                <td><code><?= sanitize($u['username']) ?></code></td>
                <td class="small"><?= sanitize($u['email']) ?></td>
                <td>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                        <?= ucfirst(str_replace('_', ' ', $u['role_name'])) ?>
                    </span>
                </td>
                <td class="small text-muted"><?= formatDateTime($u['last_login']) ?></td>
                <td><?= $u['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
                <td>
                    <?php
                    $ac = $u['account_status'] ?? 'approved';
                    $badge = match($ac) {
                        'pending'  => '<span class="badge bg-warning text-dark">Pending</span>',
                        'rejected' => '<span class="badge bg-danger">Rejected</span>',
                        default    => '<span class="badge bg-success">Approved</span>',
                    };
                    echo $badge;
                    ?>
                </td>
                <td class="text-end">
                    <?php if ($u['id'] !== $currentUserId): ?>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                            Actions
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if ($hasAccountStatus && ($u['account_status'] ?? 'approved') === 'pending'): ?>
                            <li>
                                <form method="POST">
                                    <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                                    <button name="approve" class="dropdown-item text-success">
                                        <i class="bi bi-check-circle me-2"></i>Approve
                                    </button>
                                </form>
                            </li>
                            <li>
                                <form method="POST">
                                    <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                                    <button name="reject" class="dropdown-item text-warning">
                                        <i class="bi bi-x-circle me-2"></i>Reject
                                    </button>
                                </form>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li>
                                <form method="POST">
                                    <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                                    <button name="toggle_status" class="dropdown-item">
                                        <i class="bi bi-toggle-on me-2"></i><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" onsubmit="return confirm('Delete <?= sanitize($u['full_name']) ?>? This cannot be undone.')">
                                    <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                                    <button name="delete" class="dropdown-item text-danger">
                                        <i class="bi bi-trash3 me-2"></i>Delete
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                    <?php else: ?>
                    <span class="text-muted small">You</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
