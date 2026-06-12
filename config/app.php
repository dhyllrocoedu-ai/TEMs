<?php
/**
 * Application configuration
 */
// Buffer output so redirects work after includes (prevents "headers already sent")
if (ob_get_level() === 0) {
    ob_start();
}

define('APP_NAME', 'TRANSPORTATION ENFORCEMENT MANAGEMENT');define('APP_SHORT', 'TEM');
define('APP_VERSION', '1.0.0');

// Auto-detect base URL from document root (works if folder is renamed or nested)
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)));
$baseUrl = '';
if ($docRoot && $appRoot && str_starts_with($appRoot, $docRoot)) {
    $baseUrl = rtrim(str_replace($docRoot, '', $appRoot), '/');
}
define('BASE_URL', $baseUrl);

define('UPLOAD_PATH', dirname(__DIR__) . '/uploads/evidence/');
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'mp4', 'webm']);
define('CLAMPING_UPLOAD_PATH', dirname(__DIR__) . '/uploads/clamping/');
define('SESSION_TIMEOUT', 3600);
define('ITEMS_PER_PAGE', 15);

date_default_timezone_set('Asia/Manila');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_TIMEOUT,
        'path'     => (BASE_URL ?: '/') . '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
