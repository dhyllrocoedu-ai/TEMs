<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(homePathForRole($_SESSION['role']));
}

$error = '';
$dbOk = true;
$dbMessage = '';

try {
    getDB()->query('SELECT 1');
} catch (PDOException $e) {
    $dbOk = false;
    $dbMessage = 'Database not connected. Start MySQL in XAMPP, then run the installer.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbOk) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        $result = login($username, $password);
        if ($result['success']) {
            redirect(homePathForRole($result['role']));
        }
        $error = $result['message'];
    } else {
        $error = 'Please enter username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - <?= APP_SHORT ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-layout">
        <!-- Left panel -->
        <div class="auth-hero d-none d-lg-flex">
            <div class="auth-hero-content">
            <div class="auth-hero-badge"><i class="bi bi-shield-check"></i> Official System</div>
            <h1>TRANSPORTATION<br>ENFORCEMENT<br>MANAGEMENT</h1>
            <p>Digital violations, citations, payments, and analytics — all in one secure platform.</p>
                <div class="auth-features">
                    <div class="auth-feature"><i class="bi bi-receipt"></i> E-Ticketing</div>
                    <div class="auth-feature"><i class="bi bi-geo-alt"></i> GPS Tracking</div>
                    <div class="auth-feature"><i class="bi bi-bar-chart"></i> Analytics</div>
                </div>
            </div>
        <div class="auth-hero-pattern" style="background-image: url('<?= BASE_URL ?>/uploads/transpoenfor_new.png'); background-size: 550px auto; background-position: center; background-repeat: no-repeat; opacity: 0.22;"></div>
        </div>

        <!-- Right panel - login form -->
        <div class="auth-form-panel">
            <div class="auth-card">
                <div class="auth-card-header">
                    <img src="<?= BASE_URL ?>/uploads/transpoenfor_new.png" alt="TEM Logo" class="auth-logo-sm-img" style="width: 56px; height: 56px; object-fit: contain; border-radius: 10px;">
                    <div>
                        <h4 class="mb-0 fw-bold">Welcome back</h4>
                        <p class="text-muted small mb-0">Sign in to <?= APP_SHORT ?></p>
                    </div>
                </div>

                <?php $flash = getFlash(); if ($flash): ?>
                <div class="alert alert-soft-<?= $flash['type'] === 'danger' ? 'danger' : ($flash['type'] === 'warning' ? 'warning' : 'success') ?>">
                    <?= sanitize($flash['message']) ?>
                </div>
                <?php endif; ?>

                <?php if (!$dbOk): ?>
                <div class="alert alert-soft-warning">
                    <i class="bi bi-database-exclamation me-1"></i>
                    <?= sanitize($dbMessage) ?>
                    <div class="mt-2 d-flex gap-2 flex-wrap">
                        <a href="<?= BASE_URL ?>/install.php" class="btn btn-sm btn-warning">Run Installer</a>
                        <a href="<?= BASE_URL ?>/fix-passwords.php" class="btn btn-sm btn-outline-secondary">Fix Passwords</a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-soft-danger">
                    <i class="bi bi-exclamation-circle me-1"></i><?= sanitize($error) ?>
                    <?php if (str_contains($error, 'Invalid')): ?>
                    <div class="mt-2"><a href="<?= BASE_URL ?>/fix-passwords.php" class="alert-link small">Reset demo passwords</a></div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <form method="POST" class="auth-form" <?= !$dbOk ? 'style="opacity:.5;pointer-events:none"' : '' ?>>
                    <div class="form-floating mb-3">
                        <input type="text" name="username" id="username" class="form-control" placeholder="Username"
                               required autofocus value="<?= sanitize($_POST['username'] ?? '') ?>">
                        <label for="username"><i class="bi bi-person me-1"></i> Username or Email</label>
                    </div>
                    <div class="form-floating mb-4">
                        <input type="password" name="password" id="password" class="form-control" placeholder="Password" required>
                        <label for="password"><i class="bi bi-lock me-1"></i> Password</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-auth w-100">
                        Sign In <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </form>

                <div class="auth-footer-links">
                    <a href="<?= BASE_URL ?>/forgot-password.php">Forgot password?</a>
                </div>

                <div class="mt-3 text-center">
                    <a href="<?= BASE_URL ?>/portal/clamping-request.php" class="btn btn-outline-warning w-100">
                        <i class="bi bi-lock"></i> Citizen Portal
                    </a>
                </div>

                <div class="demo-credentials mt-4">
                    <div class="demo-credentials-title">Demo accounts</div>
                    <div class="demo-cred-row"><span>admin</span><code>admin123</code></div>
                    <div class="demo-cred-row"><span>enforcer1</span><code>enforcer123</code></div>
                    <div class="demo-cred-row"><span>frontdesk1</span><code>frontdesk123</code></div>
                </div>
            </div>

            <p class="auth-install-hint text-center">
                First time? <a href="<?= BASE_URL ?>/install.php">Install database</a>
            </p>
        </div>
    </div>
</body>
</html>
