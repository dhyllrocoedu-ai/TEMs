<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/firestore_adapter.php';
$unreadCount = isLoggedIn() ? getUnreadNotifications($_SESSION['user_id']) : 0;

$navItems = [
    ['label' => 'Dashboard', 'url' => '/dashboard.php', 'icon' => 'bi-grid-1x2-fill', 'perm' => 'dashboard', 'module' => null],
    ['label' => 'Drivers', 'url' => '/modules/drivers/index.php', 'icon' => 'bi-person-badge-fill', 'perm' => 'drivers', 'module' => 'drivers'],
    ['label' => 'Vehicles', 'url' => '/modules/vehicles/index.php', 'icon' => 'bi-car-front-fill', 'perm' => 'vehicles', 'module' => 'vehicles'],
    ['label' => 'Violations', 'url' => '/modules/violations/index.php', 'icon' => 'bi-exclamation-triangle-fill', 'perm' => 'violations', 'module' => 'violations'],
    ['label' => 'Citations', 'url' => '/modules/citations/index.php', 'icon' => 'bi-receipt', 'perm' => 'citations', 'module' => 'citations'],
    ['label' => 'Front Desk', 'url' => '/modules/frontdesk/index.php', 'icon' => 'bi-building', 'perm' => 'front_desk', 'module' => null],
    ['label' => 'Payments', 'url' => '/modules/payments/index.php', 'icon' => 'bi-wallet2', 'perm' => 'payments', 'module' => 'payments'],
    ['label' => 'Clamping Requests', 'url' => '/modules/clamping/index.php', 'icon' => 'bi-lock-fill', 'perm' => 'clamping', 'module' => 'clamping'],
    ['label' => 'Appeals', 'url' => '/modules/appeals/index.php', 'icon' => 'bi-chat-square-text-fill', 'perm' => 'appeals', 'module' => null],
    ['label' => 'Reports', 'url' => '/modules/reports/index.php', 'icon' => 'bi-bar-chart-fill', 'perm' => 'reports', 'module' => null],
    ['label' => 'Map / GPS', 'url' => '/modules/map/index.php', 'icon' => 'bi-geo-alt-fill', 'perm' => 'map', 'module' => 'map'],
    ['label' => 'CCTV Monitor', 'url' => '/modules/cctv/index.php', 'icon' => 'bi-camera-video-fill', 'perm' => 'cctv', 'module' => 'cctv', 'hidden' => true],
    ['label' => 'Roles', 'url' => '/modules/roles/index.php', 'icon' => 'bi-shield-lock', 'perm' => 'roles', 'module' => null],
    ['label' => 'Users', 'url' => '/modules/users/index.php', 'icon' => 'bi-people-fill', 'perm' => 'users', 'module' => null],
    ['label' => 'Audit Logs', 'url' => '/modules/audit/index.php', 'icon' => 'bi-journal-text', 'perm' => 'audit', 'module' => null],
    ['label' => 'Backup', 'url' => '/modules/backup/index.php', 'icon' => 'bi-database-fill', 'perm' => 'backup', 'module' => null],
    // Citizen portal removed from staff nav — accessible externally at /portal/
];

$userInitials = '';
if (isLoggedIn()) {
    $parts = explode(' ', $_SESSION['full_name']);
    $userInitials = strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts)-1] ?? '', 0, 1));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' : '' ?><?= APP_SHORT ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <?php if (!empty($extraHead)) echo $extraHead; ?>
    
    <!-- Firebase SDK (for real-time features - transpoenfo project using Firestore) -->
    <?php if (isLoggedIn()): ?>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/firestore-realtime.js"></script>
    <?php endif; ?>
    
    <!-- TEM Utilities (Toast, Confirm, Loading, Ajax, FormValidator, DateTime, Utils) -->
    <script src="<?= BASE_URL ?>/assets/js/utilities.js"></script>
    
    <!-- TEM DataTable (Sorting, Filtering, Pagination) -->
    <script src="<?= BASE_URL ?>/assets/js/datatables.js"></script>
    
    <!-- TEM UX Enhancements (Dark Mode, Breadcrumbs, Keyboard Shortcuts, Auto-save, Mobile Nav) -->
    <script src="<?= BASE_URL ?>/assets/js/ux-enhancements.js"></script>
    
    <!-- TEM Advanced Features (Export, Analytics, Bulk Ops, Advanced Search, Notifications, Timeline) -->
    <script src="<?= BASE_URL ?>/assets/js/advanced-features.js"></script>
    
    <!-- CSRF Token for AJAX requests -->
    <?php if (function_exists('csrfMetaTag')) echo csrfMetaTag(); ?>
</head>
<body>
<?php if (isLoggedIn()): ?>
<div id="wrapper">
    <nav id="sidebar">
        <div class="sidebar-brand">
            <img src="<?= BASE_URL ?>/uploads/transpoenfor_new.png" alt="TEM Logo" class="sidebar-brand-logo" style="width: 52px; height: 52px; object-fit: contain; border-radius: 10px;">
            <div>
                <div class="sidebar-brand-text"><?= APP_SHORT ?></div>
                <div class="sidebar-brand-sub"><?= isset($_SESSION['role']) ? ucfirst(str_replace('_', ' ', $_SESSION['role'])) : 'Enforcement' ?></div>
            </div>
        </div>
        <ul class="nav flex-column">
            <?php foreach ($navItems as $item):
                if ($item['perm'] === 'portal') {
                    if (!hasPermission('portal') && $_SESSION['role'] !== 'citizen') continue;
                } elseif ($item['module']) {
                    if (!moduleCanAccess($item['module'])) continue;
                } elseif (!hasPermission($item['perm'])) {
                    continue;
                }
                $active = str_contains($_SERVER['REQUEST_URI'], $item['url']) ? 'active' : '';
            ?>
             <li class="nav-item"<?= !empty($item['hidden']) ? ' style="display:none"' : '' ?>>
                <a class="nav-link <?= $active ?>" href="<?= BASE_URL . $item['url'] ?>">
                    <i class="bi <?= $item['icon'] ?>"></i>
                    <?= $item['label'] ?>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= sanitize($userInitials) ?></div>
            <div>
                <div class="sidebar-user-name"><?= sanitize($_SESSION['full_name']) ?></div>
                <div class="sidebar-user-role"><?= ucfirst(str_replace('_', ' ', $_SESSION['role'])) ?></div>
            </div>
        </div>
    </nav>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <div id="page-content">
        <header class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="top-navbar-title"><?= sanitize($pageTitle ?? 'Dashboard') ?></h1>
            </div>
            <div class="top-navbar-actions">
                <a href="<?= BASE_URL ?>/modules/notifications/index.php" class="btn-icon" title="Notifications">
                    <i class="bi bi-bell"></i>
                    <?php if ($unreadCount > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/logout.php" class="btn btn-sm btn-outline-danger rounded-3 px-3">
                    <i class="bi bi-box-arrow-right"></i> <span class="d-none d-sm-inline">Logout</span>
                </a>
            </div>
        </header>
        <main class="app-main">
            <?php $flash = getFlash(); if ($flash): ?>
            <div class="alert alert-soft-<?= $flash['type'] === 'danger' ? 'danger' : ($flash['type'] === 'warning' ? 'warning' : 'success') ?> alert-dismissible fade show mb-4">
                <?= sanitize($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

    <!-- Firestore Real-Time Initialization -->
    <?php if (isLoggedIn()): ?>
    <script>
    (function() {
        // Initialize Firebase with direct config (transpoenfo project)
        if (typeof initFirebaseClient === 'function') {
            initFirebaseClient();
            
            // Start notification listener for current user
            if (typeof startNotificationListener === 'function') {
                startNotificationListener(<?= intval($_SESSION['user_id']) ?>, function(notifications, totalUnread) {
                    // Update notification badge
                    const badge = document.querySelector('.btn-icon .badge');
                    if (totalUnread > 0 && badge) {
                        badge.textContent = totalUnread;
                    }
                });
            }
        }
    })();
    </script>
    <?php endif; ?>
<?php endif; ?>
