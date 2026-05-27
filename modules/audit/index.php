<?php
$pageTitle = 'Audit Logs';
require_once __DIR__ . '/../../includes/auth.php';
requirePermission('audit');

$db  = getDB();

// ── Filters ────────────────────────────────────────────────────────────────────
$search    = trim($_GET['q']      ?? '');
$module    = trim($_GET['module'] ?? '');
$action    = trim($_GET['action'] ?? '');
$userId    = (int) ($_GET['user_id'] ?? 0);
$dateFrom  = trim($_GET['date_from'] ?? '');
$dateTo    = trim($_GET['date_to']   ?? '');
$page      = max(1, (int) ($_GET['page'] ?? 1));
$perPage   = 25;

// Build WHERE
$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]  = '(u.full_name LIKE ? OR u.username LIKE ? OR a.action LIKE ? OR a.module LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($module !== '') { $where[] = 'a.module = ?'; $params[] = $module; }
if ($action !== '') { $where[] = 'a.action = ?'; $params[] = $action; }
if ($userId > 0)    { $where[] = 'a.user_id = ?'; $params[] = $userId; }
if ($dateFrom !== '') { $where[] = 'DATE(a.created_at) >= ?'; $params[] = $dateFrom; }
if ($dateTo   !== '') { $where[] = 'DATE(a.created_at) <= ?'; $params[] = $dateTo; }

$whereSQL = implode(' AND ', $where);

$total  = (int) $db->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id WHERE $whereSQL")->execute($params) ? $db->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id WHERE $whereSQL")->execute($params) : 0;
// Re-run count properly
$countStmt = $db->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id WHERE $whereSQL");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $db->prepare("
    SELECT a.*, u.full_name, u.username, u.role_id,
           r.name AS role_name
    FROM audit_logs a
    LEFT JOIN users u ON a.user_id = u.id
    LEFT JOIN roles r ON u.role_id = r.id
    WHERE $whereSQL
    ORDER BY a.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Distinct values for filter dropdowns
$modules = $db->query("SELECT DISTINCT module FROM audit_logs WHERE module IS NOT NULL ORDER BY module")->fetchAll(PDO::FETCH_COLUMN);
$actions = $db->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
$users   = $db->query("SELECT id, full_name FROM users ORDER BY full_name")->fetchAll();

// Action badge colour map
function actionBadge(string $action): string {
    $map = [
        'login'         => 'bg-success-subtle text-success border-success-subtle',
        'logout'        => 'bg-secondary-subtle text-secondary border-secondary-subtle',
        'login_failed'  => 'bg-danger-subtle text-danger border-danger-subtle',
        'create'        => 'bg-primary-subtle text-primary border-primary-subtle',
        'update'        => 'bg-info-subtle text-info border-info-subtle',
        'delete'        => 'bg-danger-subtle text-danger border-danger-subtle',
        'approve'       => 'bg-success-subtle text-success border-success-subtle',
        'reject'        => 'bg-warning-subtle text-warning border-warning-subtle',
        'toggle_status' => 'bg-warning-subtle text-warning border-warning-subtle',
        'payment'       => 'bg-success-subtle text-success border-success-subtle',
        'review'        => 'bg-info-subtle text-info border-info-subtle',
        'follow_up'     => 'bg-secondary-subtle text-secondary border-secondary-subtle',
    ];
    $cls = $map[$action] ?? 'bg-light text-dark border';
    return "<span class=\"badge border $cls\">" . htmlspecialchars($action) . "</span>";
}

// Build query-string helper (preserves filters)
function auditUrl(array $overrides = []): string {
    $base = array_filter([
        'q'         => $_GET['q']         ?? '',
        'module'    => $_GET['module']    ?? '',
        'action'    => $_GET['action']    ?? '',
        'user_id'   => $_GET['user_id']   ?? '',
        'date_from' => $_GET['date_from'] ?? '',
        'date_to'   => $_GET['date_to']   ?? '',
        'page'      => $_GET['page']      ?? '',
    ]);
    $merged = array_merge($base, $overrides);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== '0' && $v !== 0);
    return '?' . http_build_query($merged);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Filter bar -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Search</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="User, action, module…" value="<?= sanitize($search) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Module</label>
                <select name="module" class="form-select">
                    <option value="">All modules</option>
                    <?php foreach ($modules as $m): ?>
                    <option value="<?= sanitize($m) ?>" <?= $module === $m ? 'selected' : '' ?>><?= sanitize(ucfirst($m)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Action</label>
                <select name="action" class="form-select">
                    <option value="">All actions</option>
                    <?php foreach ($actions as $ac): ?>
                    <option value="<?= sanitize($ac) ?>" <?= $action === $ac ? 'selected' : '' ?>><?= sanitize($ac) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">User</label>
                <select name="user_id" class="form-select">
                    <option value="">All users</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $userId === (int)$u['id'] ? 'selected' : '' ?>><?= sanitize($u['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-semibold">From</label>
                <input type="date" name="date_from" class="form-control" value="<?= sanitize($dateFrom) ?>">
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-semibold">To</label>
                <input type="date" name="date_to" class="form-control" value="<?= sanitize($dateTo) ?>">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button class="btn btn-primary w-100"><i class="bi bi-funnel"></i></button>
                <a href="?" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Results summary -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="text-muted small">
        Showing <strong><?= number_format(min($offset + 1, $total)) ?>–<?= number_format(min($offset + $perPage, $total)) ?></strong>
        of <strong><?= number_format($total) ?></strong> log entries
        <?= ($search || $module || $action || $userId || $dateFrom || $dateTo) ? '<span class="badge bg-primary-subtle text-primary ms-2">Filtered</span>' : '' ?>
    </div>
    <div class="text-muted small">Page <?= $page ?> of <?= $totalPages ?></div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:160px">Date / Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Module</th>
                    <th>Record</th>
                    <th>Changes</th>
                    <th style="width:130px">IP Address</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
            <tr><td colspan="7" class="text-center text-muted py-5">
                <i class="bi bi-journal-x fs-3 d-block mb-2"></i>No log entries match your filters.
            </td></tr>
            <?php else: foreach ($logs as $l): ?>
            <tr>
                <td class="small text-muted text-nowrap"><?= formatDateTime($l['created_at']) ?></td>
                <td>
                    <div class="fw-semibold small"><?= sanitize($l['full_name'] ?? 'System') ?></div>
                    <?php if ($l['username']): ?>
                    <div class="text-muted" style="font-size:.7rem">@<?= sanitize($l['username']) ?>
                    <?php if ($l['role_name']): ?>· <?= sanitize(str_replace('_',' ',$l['role_name'])) ?><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </td>
                <td><?= actionBadge($l['action']) ?></td>
                <td>
                    <?php if ($l['module']): ?>
                    <span class="badge bg-light text-dark border"><?= sanitize(ucfirst($l['module'])) ?></span>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td class="small"><?= $l['record_id'] ?? '—' ?></td>
                <td class="small" style="max-width:220px">
                    <?php
                    $old = $l['old_values'] ? json_decode($l['old_values'], true) : null;
                    $new = $l['new_values'] ? json_decode($l['new_values'], true) : null;
                    if ($new): ?>
                    <button class="btn btn-xs btn-outline-secondary btn-sm py-0 px-2"
                            data-bs-toggle="popover" data-bs-trigger="click" data-bs-placement="left"
                            data-bs-html="true"
                            data-bs-content="<?= htmlspecialchars('<pre class=\'mb-0 small\'>' . htmlspecialchars(json_encode($new, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) . '</pre>') ?>">
                        <i class="bi bi-eye"></i> Details
                    </button>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td class="small text-muted"><?= sanitize($l['ip_address'] ?? '—') ?></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<nav class="mt-4">
    <ul class="pagination justify-content-center">
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= auditUrl(['page' => $page - 1]) ?>"><i class="bi bi-chevron-left"></i></a>
        </li>
        <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
            <a class="page-link" href="<?= auditUrl(['page' => $i]) ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= auditUrl(['page' => $page + 1]) ?>"><i class="bi bi-chevron-right"></i></a>
        </li>
    </ul>
</nav>
<?php endif; ?>

<?php
$extraScripts = <<<'JS'
<script>
document.querySelectorAll('[data-bs-toggle="popover"]').forEach(el => {
    new bootstrap.Popover(el, { sanitize: false });
});
</script>
JS;
require_once __DIR__ . '/../../includes/footer.php';
?>
