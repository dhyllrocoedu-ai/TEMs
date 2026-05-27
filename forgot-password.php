<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) redirect('/dashboard.php');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $db = getDB();
            $stmt = $db->prepare('SELECT id FROM users WHERE email = ? AND is_active = 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                $db->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
                $db->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)')->execute([$email, $token, $expires]);
                auditLog('password_reset_requested', 'auth');
                $resetLink = 'http://' . $_SERVER['HTTP_HOST'] . BASE_URL . '/reset-password.php?token=' . $token;
                $message = 'If the email exists, a reset link has been generated. (Demo: ' . $resetLink . ')';
            } else {
                $message = 'If the email exists, a reset link has been sent.';
            }
        } catch (PDOException $e) {
            $error = 'System error. Please try again later.';
        }
    } else {
        $error = 'Please enter a valid email address.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?= APP_SHORT ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page d-flex align-items-center justify-content-center">
    <div class="col-md-4">
        <div class="card login-card p-4">
            <h5 class="mb-3">Password Recovery</h5>
            <?php if ($message): ?><div class="alert alert-success"><?= sanitize($message) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Send Reset Link</button>
            </form>
            <a href="<?= BASE_URL ?>/index.php" class="d-block text-center mt-3 small">Back to login</a>
        </div>
    </div>
</body>
</html>
