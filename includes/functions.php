<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

function generateNumber(string $prefix): string
{
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function formatMoney(float $amount): string
{
    return '₱' . number_format($amount, 2);
}

function formatDate(?string $date, string $format = 'M d, Y'): string
{
    if (!$date) return '—';
    return date($format, strtotime($date));
}

function formatDateTime(?string $datetime): string
{
    if (!$datetime) return '—';
    return date('M d, Y h:i A', strtotime($datetime));
}

function sanitize(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . BASE_URL . $path, true, 302);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function auditLog(string $action, string $module, ?int $recordId = null, ?array $old = null, ?array $new = null): void
{
    $db = getDB();
    $stmt = $db->prepare('INSERT INTO audit_logs (user_id, action, module, record_id, old_values, new_values, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $_SESSION['user_id'] ?? null,
        $action,
        $module,
        $recordId,
        $old ? json_encode($old) : null,
        $new ? json_encode($new) : null,
        $_SERVER['REMOTE_ADDR'] ?? null,
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

function createNotification(?int $userId, string $title, string $message, string $type = 'info', ?string $link = null): void
{
    $db = getDB();
    $stmt = $db->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

function paginate(int $total, int $page, int $perPage = ITEMS_PER_PAGE): array
{
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    return ['page' => $page, 'per_page' => $perPage, 'offset' => $offset, 'total' => $total, 'total_pages' => $totalPages];
}

function statusBadge(string $status): string
{
    $map = [
        'pending'       => 'warning',
        'cited'         => 'info',
        'paid'          => 'success',
        'appealed'      => 'primary',
        'dismissed'     => 'secondary',
        'overdue'       => 'danger',
        'active'        => 'success',
        'inactive'      => 'secondary',
        'suspended'     => 'danger',
        'issued'        => 'info',
        'completed'     => 'success',
        'under_review'  => 'primary',
        'approved'      => 'success',
        'denied'        => 'danger',
        'rejected'      => 'danger',
    ];
    $class = $map[strtolower($status)] ?? 'secondary';
    return '<span class="badge bg-' . $class . '">' . ucfirst(str_replace('_', ' ', $status)) . '</span>';
}

function validateUpload(array $file): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Upload failed.';
    }
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return 'File exceeds maximum size of 10MB.';
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        return 'File type not allowed.';
    }
    return null;
}

function getUnreadNotifications(int $userId): int
{
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function truncateText(string $text, int $max = 50): string
{
    return mb_strlen($text) > $max ? mb_substr($text, 0, $max) . '...' : $text;
}
