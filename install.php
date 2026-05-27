<?php
/**
 * TEMS Database Installer
 */
require_once __DIR__ . '/config/database.php';

$installed = file_exists(__DIR__ . '/.installed');
$success = false;
$error = '';
$repair = isset($_GET['repair']) || (isset($_POST['repair']) && $_POST['repair']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' || $repair) {
    require_once __DIR__ . '/includes/auth.php';

    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        if ($repair && $installed) {
            $pdo->exec('USE ' . DB_NAME);
            resetDemoPasswords($pdo);
            $success = true;
            $successMsg = 'Demo passwords have been reset. You can log in now.';
        } elseif (!$installed) {
            $sql = file_get_contents(__DIR__ . '/database/schema.sql');
            // Remove comments and split carefully
            $sql = preg_replace('/--.*$/m', '', $sql);
            $statements = preg_split('/;\s*\n/', $sql);

            foreach ($statements as $statement) {
                $statement = trim($statement);
                if ($statement !== '') {
                    $pdo->exec($statement);
                }
            }

            $pdo->exec('USE ' . DB_NAME);
            resetDemoPasswords($pdo);

            if (!is_dir(__DIR__ . '/uploads/evidence')) {
                mkdir(__DIR__ . '/uploads/evidence', 0755, true);
            }

            file_put_contents(__DIR__ . '/.installed', date('Y-m-d H:i:s'));
            $success = true;
            $successMsg = 'Installation complete!';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

require_once __DIR__ . '/config/app.php';
$base = BASE_URL;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install TEMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $base ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-card-wrap">
        <div class="auth-card">
            <div class="text-center mb-4">
                <div class="auth-logo"><i class="bi bi-database-gear"></i></div>
                <h4 class="fw-bold">TEMS Installer</h4>
            </div>

            <?php if ($installed && !$success && !$repair): ?>
            <div class="alert alert-soft-info">Already installed.</div>
            <a href="<?= $base ?>/index.php" class="btn btn-primary w-100 mb-2">Go to Login</a>
            <form method="POST">
                <input type="hidden" name="repair" value="1">
                <button type="submit" class="btn btn-outline-secondary w-100">Reset Demo Passwords</button>
            </form>
            <?php elseif ($success): ?>
            <div class="alert alert-soft-success"><?= htmlspecialchars($successMsg ?? 'Done!') ?></div>
            <ul class="demo-credentials list-unstyled mb-4">
                <li><span>admin</span> / <code>admin123</code></li>
                <li><span>enforcer1</span> / <code>enforcer123</code></li>
                <li><span>cashier1</span> / <code>cashier123</code></li>
                <li><span>supervisor1</span> / <code>super123</code></li>
                <li><span>frontdesk1</span> / <code>frontdesk123</code></li>
            </ul>
            <a href="<?= $base ?>/index.php" class="btn btn-primary w-100">Go to Login</a>
            <?php elseif ($error): ?>
            <div class="alert alert-soft-danger"><?= htmlspecialchars($error) ?></div>
            <p class="small text-muted">Ensure MySQL is running in XAMPP and check <code>config/database.php</code>.</p>
            <form method="POST"><button class="btn btn-primary w-100">Retry Installation</button></form>
            <?php else: ?>
            <p class="text-muted">Creates the <code>tems_db</code> database with sample data and demo accounts.</p>
            <form method="POST">
                <button type="submit" class="btn btn-primary w-100 btn-lg">Install Database</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
