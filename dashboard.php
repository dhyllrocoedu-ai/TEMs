<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$db = getDB();
$role = $_SESSION['role'];

// ── Core stats ────────────────────────────────────────────────────────────────
$stats = [
    'violations'      => (int) $db->query("SELECT COUNT(*) FROM violations")->fetchColumn(),
    'pending'         => (int) $db->query("SELECT COUNT(*) FROM violations WHERE status IN ('pending','cited','overdue')")->fetchColumn(),
    'paid'            => (int) $db->query("SELECT COUNT(*) FROM violations WHERE status = 'paid'")->fetchColumn(),
    'revenue'         => (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'completed'")->fetchColumn(),
    'drivers'         => (int) $db->query("SELECT COUNT(*) FROM drivers")->fetchColumn(),
    'vehicles'        => (int) $db->query("SELECT COUNT(*) FROM vehicles")->fetchColumn(),
    'appeals'         => (int) $db->query("SELECT COUNT(*) FROM appeals WHERE status = 'pending'")->fetchColumn(),
    'officers_online' => (int) $db->query("SELECT COUNT(*) FROM officers WHERE duty_status = 'online'")->fetchColumn(),
];

// Revenue this month vs last month
$revThisMonth = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='completed' AND MONTH(payment_date)=MONTH(NOW()) AND YEAR(payment_date)=YEAR(NOW())")->fetchColumn();
$revLastMonth = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='completed' AND MONTH(payment_date)=MONTH(DATE_SUB(NOW(),INTERVAL 1 MONTH)) AND YEAR(payment_date)=YEAR(DATE_SUB(NOW(),INTERVAL 1 MONTH))")->fetchColumn();
$revChange = $revLastMonth > 0 ? round((($revThisMonth - $revLastMonth) / $revLastMonth) * 100, 1) : 0;

// Violations this week
$weekViolations = (int) $db->query("SELECT COUNT(*) FROM violations WHERE violation_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();

// Pending users (admin)
$hasAccountStatus = false;
try {
    $colCheck = $db->query("SHOW COLUMNS FROM users LIKE 'account_status'");
    $hasAccountStatus = (bool) $colCheck->fetch();
} catch (Throwable $e) {
    $hasAccountStatus = false;
}

$pendingUsers = 0;
if (hasPermission('users') && $hasAccountStatus) {
    $pendingUsers = (int) $db->query("SELECT COUNT(*) FROM users WHERE account_status='pending'")->fetchColumn();
}

// Charts
$monthlyViolations = $db->query("
    SELECT DATE_FORMAT(violation_date,'%b %Y') AS label, COUNT(*) AS cnt
    FROM violations
    WHERE violation_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(violation_date,'%Y-%m')
    ORDER BY MIN(violation_date)
")->fetchAll();

$byStatus = $db->query("SELECT status, COUNT(*) AS cnt FROM violations GROUP BY status")->fetchAll();

$byCategory = $db->query("
    SELECT vt.category, COUNT(*) AS cnt
    FROM violations v JOIN violation_types vt ON v.violation_type_id = vt.id
    GROUP BY vt.category ORDER BY cnt DESC
")->fetchAll();

$topViolations = $db->query("
    SELECT vt.name, COUNT(*) AS cnt
    FROM violations v JOIN violation_types vt ON v.violation_type_id = vt.id
    GROUP BY vt.id ORDER BY cnt DESC LIMIT 5
")->fetchAll();

$dailyRevenue = $db->query("
    SELECT DATE_FORMAT(payment_date,'%b %d') AS label, SUM(amount) AS total
    FROM payments WHERE status='completed' AND payment_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(payment_date) ORDER BY MIN(payment_date)
")->fetchAll();

// Recent activity
$recentViolations = $db->query("
    SELECT v.*, d.first_name, d.last_name, vt.name AS violation_name
    FROM violations v
    JOIN drivers d ON v.driver_id = d.id
    JOIN violation_types vt ON v.violation_type_id = vt.id
    ORDER BY v.created_at DESC LIMIT 8
")->fetchAll();

$recentAudit = hasPermission('audit') ? $db->query("
    SELECT a.action, a.module, a.created_at, u.full_name
    FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id
    ORDER BY a.created_at DESC LIMIT 8
")->fetchAll() : [];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Welcome bar -->
<div class="dash-welcome mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
            <h4 class="mb-1 fw-bold">Good <?= date('H') < 12 ? 'morning' : (date('H') < 18 ? 'afternoon' : 'evening') ?>, <?= sanitize(explode(' ', $_SESSION['full_name'])[0]) ?> 👋</h4>
            <p class="text-muted mb-0 small"><?= date('l, F j, Y') ?> &nbsp;·&nbsp; <?= ucfirst(str_replace('_',' ',$role)) ?></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if (moduleCanWrite('violations')): ?>
            <a href="<?= BASE_URL ?>/modules/violations/create.php" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>New Violation
            </a>
            <?php endif; ?>
            <?php if ($pendingUsers > 0): ?>
            <a href="<?= BASE_URL ?>/modules/users/index.php?filter=pending" class="btn btn-warning btn-sm">
                <i class="bi bi-person-exclamation me-1"></i><?= $pendingUsers ?> Pending Approval
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="kpi-card kpi-danger">
            <div class="kpi-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="kpi-body">
                <div class="kpi-label">Total Violations</div>
                <div class="kpi-value"><?= number_format($stats['violations']) ?></div>
                <div class="kpi-sub"><?= number_format($weekViolations) ?> this week</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card kpi-warning">
            <div class="kpi-icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="kpi-body">
                <div class="kpi-label">Pending / Unpaid</div>
                <div class="kpi-value"><?= number_format($stats['pending']) ?></div>
                <div class="kpi-sub"><?= $stats['violations'] > 0 ? round($stats['pending']/$stats['violations']*100,1) : 0 ?>% of total</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card kpi-success">
            <div class="kpi-icon"><i class="bi bi-cash-stack"></i></div>
            <div class="kpi-body">
                <div class="kpi-label">Total Revenue</div>
                <div class="kpi-value"><?= formatMoney($stats['revenue']) ?></div>
                <div class="kpi-sub <?= $revChange >= 0 ? 'text-success' : 'text-danger' ?>">
                    <i class="bi bi-arrow-<?= $revChange >= 0 ? 'up' : 'down' ?>"></i>
                    <?= abs($revChange) ?>% vs last month
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card kpi-info">
            <div class="kpi-icon"><i class="bi bi-chat-left-text-fill"></i></div>
            <div class="kpi-body">
                <div class="kpi-label">Pending Appeals</div>
                <div class="kpi-value"><?= number_format($stats['appeals']) ?></div>
                <div class="kpi-sub"><?= $stats['officers_online'] ?> officers online</div>
            </div>
        </div>
    </div>
</div>

<!-- Secondary stats row -->
<div class="row g-3 mb-4">
    <div class="col-4 col-md-4">
        <div class="card stat-mini text-center p-3">
            <div class="stat-mini-value text-primary"><?= number_format($stats['drivers']) ?></div>
            <div class="stat-mini-label">Registered Drivers</div>
        </div>
    </div>
    <div class="col-4 col-md-4">
        <div class="card stat-mini text-center p-3">
            <div class="stat-mini-value text-accent"><?= number_format($stats['vehicles']) ?></div>
            <div class="stat-mini-label">Vehicles</div>
        </div>
    </div>
    <div class="col-4 col-md-4">
        <div class="card stat-mini text-center p-3">
            <div class="stat-mini-value text-success"><?= number_format($stats['paid']) ?></div>
            <div class="stat-mini-label">Paid Violations</div>
        </div>
    </div>
</div>

<!-- Charts row 1 -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <div>
                    <strong>Violations Trend</strong>
                    <span class="text-muted small ms-2">Last 6 months</span>
                </div>
            </div>
            <div class="card-body">
                <canvas id="violationsChart" height="80"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white"><strong>Violation Status</strong></div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <canvas id="statusChart" style="max-height:180px"></canvas>
                <div id="statusLegend" class="mt-3 w-100"></div>
            </div>
        </div>
    </div>
</div>

<!-- Charts row 2 -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white"><strong>Revenue (last 30 days)</strong></div>
            <div class="card-body">
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white"><strong>Top Violation Types</strong></div>
            <div class="card-body d-flex flex-column justify-content-center">
                <?php foreach ($topViolations as $tv): ?>
                <?php $pct = $stats['violations'] > 0 ? round($tv['cnt']/$stats['violations']*100) : 0; ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span><?= sanitize($tv['name']) ?></span>
                        <span class="text-muted"><?= $tv['cnt'] ?> (<?= $pct ?>%)</span>
                    </div>
                    <div class="progress" style="height:8px">
                        <div class="progress-bar bg-danger" style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($topViolations)): ?>
                <p class="text-muted text-center">No violations yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Bottom tables -->
<div class="row g-4">
    <div class="col-lg-<?= $recentAudit ? '8' : '12' ?>">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong>Recent Violations</strong>
                <a href="<?= BASE_URL ?>/modules/violations/index.php" class="btn btn-sm btn-outline-secondary">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Number</th><th>Driver</th><th>Violation</th><th>Date</th><th>Fine</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($recentViolations)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No violations recorded yet.</td></tr>
                    <?php else: foreach ($recentViolations as $v): ?>
                    <tr>
                        <td><a href="<?= BASE_URL ?>/modules/violations/view.php?id=<?= $v['id'] ?>" class="fw-semibold"><?= sanitize($v['violation_number']) ?></a></td>
                        <td><?= sanitize($v['last_name'] . ', ' . $v['first_name']) ?></td>
                        <td class="small"><?= sanitize($v['violation_name']) ?></td>
                        <td class="small text-muted"><?= formatDate($v['violation_date']) ?></td>
                        <td><?= formatMoney($v['fine_amount']) ?></td>
                        <td><?= statusBadge($v['status']) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($recentAudit): ?>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong>Recent Activity</strong>
                <a href="<?= BASE_URL ?>/modules/audit/index.php" class="btn btn-sm btn-outline-secondary">View all</a>
            </div>
            <ul class="list-group list-group-flush">
                <?php foreach ($recentAudit as $al): ?>
                <li class="list-group-item px-3 py-2">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="badge bg-light text-dark border me-1"><?= sanitize($al['module'] ?? '—') ?></span>
                            <code class="small"><?= sanitize($al['action']) ?></code>
                        </div>
                        <span class="text-muted" style="font-size:.7rem;white-space:nowrap"><?= formatDateTime($al['created_at']) ?></span>
                    </div>
                    <div class="text-muted small mt-1"><?= sanitize($al['full_name'] ?? 'System') ?></div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php
$chartLabels   = json_encode(array_column($monthlyViolations, 'label'));
$chartData     = json_encode(array_column($monthlyViolations, 'cnt'));
$statusLabels  = json_encode(array_column($byStatus, 'status'));
$statusData    = json_encode(array_column($byStatus, 'cnt'));
$revLabels     = json_encode(array_column($dailyRevenue, 'label'));
$revData       = json_encode(array_column($dailyRevenue, 'total'));

$extraScripts = <<<JS
<script>
// Violations trend
new Chart(document.getElementById('violationsChart'), {
    type: 'bar',
    data: {
        labels: $chartLabels,
        datasets: [{
            label: 'Violations',
            data: $chartData,
            backgroundColor: 'rgba(239,68,68,0.15)',
            borderColor: '#ef4444',
            borderWidth: 2,
            borderRadius: 6,
            borderSkipped: false
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
    }
});

// Status doughnut
const statusColors = {
    pending: '#f59e0b', cited: '#3b82f6', paid: '#10b981',
    overdue: '#ef4444', dismissed: '#94a3b8', appealed: '#8b5cf6'
};
const sLabels = $statusLabels;
const sData   = $statusData;
const sColors = sLabels.map(l => statusColors[l] || '#94a3b8');
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: { labels: sLabels, datasets: [{ data: sData, backgroundColor: sColors, borderWidth: 2, borderColor: '#fff' }] },
    options: { responsive: true, cutout: '68%', plugins: { legend: { display: false } } }
});
// Custom legend
const legend = document.getElementById('statusLegend');
sLabels.forEach((l, i) => {
    legend.innerHTML += `<div class="d-flex justify-content-between small mb-1">
        <span><span style="display:inline-block;width:10px;height:10px;background:\${sColors[i]};border-radius:50%;margin-right:6px"></span>\${l}</span>
        <strong>\${sData[i]}</strong></div>`;
});

// Revenue line
new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: $revLabels,
        datasets: [{
            label: 'Revenue (₱)',
            data: $revData,
            borderColor: '#10b981',
            backgroundColor: 'rgba(16,185,129,0.08)',
            fill: true,
            tension: 0.4,
            pointRadius: 3,
            pointBackgroundColor: '#10b981'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { callback: v => '₱' + v.toLocaleString() } },
            x: { grid: { display: false }, ticks: { maxRotation: 45 } }
        }
    }
});
</script>
JS;

require_once __DIR__ . '/includes/footer.php';
?>
