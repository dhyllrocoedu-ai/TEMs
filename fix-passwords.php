<?php
/**
 * One-click fix for login issues — resets demo account passwords.
 * Visit: http://localhost/TEMs/fix-passwords.php
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$message = '';
$ok = false;

try {
    $db = getDB();
    resetDemoPasswords($db);
    $ok = true;
    $message = 'Demo passwords reset successfully. You can log in now.';
} catch (Throwable $e) {
    $message = 'Error: ' . $e->getMessage() . ' — Make sure MySQL is running and you have run install.php first.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Passwords - TEMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-card-wrap">
        <div class="auth-card text-center">
            <div class="auth-icon <?= $ok ? 'auth-icon-success' : 'auth-icon-error' ?>">
                <i class="bi bi-<?= $ok ? 'check-lg' : 'exclamation-lg' ?>"></i>
            </div>
            <h4 class="fw-bold mb-2"><?= $ok ? 'Passwords Fixed' : 'Could Not Fix' ?></h4>
            <p class="text-muted"><?= htmlspecialchars($message) ?></p>
            <?php if ($ok): ?>
            <div class="demo-credentials mt-3">
                <div><span>admin</span> / <code>admin123</code></div>
            </div>
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary w-100 mt-4">Go to Login</a>
            <?php else: ?>
            <a href="<?= BASE_URL ?>/install.php" class="btn btn-primary w-100 mt-3">Run Installer</a>
            <?php endif; ?>
        </div>
    </div>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</body>
</html>
