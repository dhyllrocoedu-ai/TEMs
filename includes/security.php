<?php
/**
 * TEM Security Helper - Phase 3
 * 
 * Features:
 * - CSRF token generation and validation
 * - Rate limiting
 * - Content Security Policy headers
 * - Session fixation protection
 * - Input sanitization helpers
 * - XSS protection
 */

// ─── CSRF Protection ───

/**
 * Generate a CSRF token and store it in session
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Get CSRF token input field HTML
 */
function csrfField() {
    $token = generateCsrfToken();
    return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Get CSRF token meta tag HTML
 */
function csrfMetaTag() {
    $token = generateCsrfToken();
    return '<meta name="csrf-token" content="' . htmlspecialchars($token) . '">';
}

/**
 * Validate CSRF token from request
 */
function validateCsrfToken($token = null) {
    if ($token === null) {
        $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }
    
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        if (isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }
        die('Invalid CSRF token. Please refresh the page and try again.');
    }
    
    return true;
}

/**
 * Regenerate CSRF token
 */
function regenerateCsrfToken() {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

// ─── Rate Limiting ───

/**
 * Check if request is rate limited
 * 
 * @param string $key Rate limit key (e.g., 'login', 'api')
 * @param int $maxAttempts Maximum attempts allowed
 * @param int $windowSeconds Time window in seconds
 * @return bool True if rate limited
 */
function isRateLimited($key = 'default', $maxAttempts = 10, $windowSeconds = 60) {
    $ip = getClientIp();
    $rateKey = "rate_limit_{$key}_{$ip}";
    
    // Use session-based rate limiting (for simple setups)
    if (!isset($_SESSION[$rateKey])) {
        $_SESSION[$rateKey] = ['count' => 0, 'reset_at' => time() + $windowSeconds];
    }
    
    $rateData = $_SESSION[$rateKey];
    
    // Reset if window expired
    if (time() > $rateData['reset_at']) {
        $_SESSION[$rateKey] = ['count' => 1, 'reset_at' => time() + $windowSeconds];
        return false;
    }
    
    // Increment count
    $_SESSION[$rateKey]['count']++;
    
    // Check if exceeded
    if ($_SESSION[$rateKey]['count'] > $maxAttempts) {
        return true;
    }
    
    return false;
}

/**
 * Get rate limit info for response headers
 */
function getRateLimitHeaders($key = 'default', $maxAttempts = 10, $windowSeconds = 60) {
    $ip = getClientIp();
    $rateKey = "rate_limit_{$key}_{$ip}";
    
    $remaining = $maxAttempts;
    $resetAt = time() + $windowSeconds;
    
    if (isset($_SESSION[$rateKey])) {
        $remaining = max(0, $maxAttempts - $_SESSION[$rateKey]['count']);
        $resetAt = $_SESSION[$rateKey]['reset_at'];
    }
    
    return [
        'X-RateLimit-Limit' => $maxAttempts,
        'X-RateLimit-Remaining' => $remaining,
        'X-RateLimit-Reset' => $resetAt
    ];
}

/**
 * Handle rate limit exceeded response
 */
function rateLimitExceededResponse() {
    http_response_code(429);
    if (isAjaxRequest()) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Too many requests. Please try again later.',
            'retry_after' => 60
        ]);
    } else {
        echo '<h1>429 - Too Many Requests</h1>';
        echo '<p>Please wait a moment before trying again.</p>';
    }
    exit;
}

// ─── Content Security Policy ───

/**
 * Send Content Security Policy headers
 */
function sendCspHeaders() {
    $cspDirectives = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://www.gstatic.com https://fonts.googleapis.com https://unpkg.com https://cdnjs.cloudflare.com",
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdnjs.cloudflare.com",
        "img-src 'self' data: blob: https: http:",
        "font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com https://cdnjs.cloudflare.com",
        "connect-src 'self' https://*.firebaseio.com https://*.googleapis.com https://*.firebaseapp.com",
        "frame-src 'self' https://www.google.com",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'none'",
        "upgrade-insecure-requests"
    ];
    
    header("Content-Security-Policy: " . implode('; ', $cspDirectives));
    
    // Additional security headers
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Permissions-Policy: camera=(), microphone=(), geolocation=(self)");
}

// ─── Session Security ───

/**
 * Secure session initialization
 */
function secureSessionStart() {
    // Set secure session cookie parameters
    $cookieParams = session_get_cookie_params();
    
    session_set_cookie_params([
        'lifetime' => $cookieParams['lifetime'],
        'path' => $cookieParams['path'],
        'domain' => $cookieParams['domain'],
        'secure' => isset($_SERVER['HTTPS']), // Only send over HTTPS
        'httponly' => true, // Prevent JavaScript access
        'samesite' => 'Lax' // CSRF protection
    ]);
    
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Session fixation protection
    preventSessionFixation();
}

/**
 * Prevent session fixation attacks
 */
function preventSessionFixation() {
    if (!isset($_SESSION['initiated'])) {
        session_regenerate_id(true);
        $_SESSION['initiated'] = true;
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $_SESSION['ip_address'] = getClientIp();
    } else {
        // Verify session integrity
        $currentUserAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $currentIp = getClientIp();
        
        // Regenerate session ID periodically (every 5 minutes)
        if (!isset($_SESSION['last_regeneration']) || (time() - $_SESSION['last_regeneration']) > 300) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
        
        // Detect session hijacking (user agent changed)
        if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $currentUserAgent) {
            session_destroy();
            header('Location: /logout.php?reason=session_invalid');
            exit;
        }
    }
}

/**
 * Regenerate session ID (call after login/privilege change)
 */
function regenerateSession() {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// ─── Input Sanitization ───

/**
 * Sanitize string output (XSS protection)
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Sanitize for HTML attribute context
 */
function eAttr($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Sanitize for JavaScript context
 */
function eJs($string) {
    return json_encode($string ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
}

/**
 * Sanitize URL
 */
function sanitizeUrl($url) {
    $url = filter_var($url, FILTER_SANITIZE_URL);
    if (filter_var($url, FILTER_VALIDATE_URL)) {
        return $url;
    }
    return '';
}

/**
 * Sanitize email
 */
function sanitizeEmail($email) {
    return filter_var($email, FILTER_SANITIZE_EMAIL);
}

/**
 * Sanitize integer
 */
function sanitizeInt($value) {
    return filter_var($value, FILTER_SANITIZE_NUMBER_INT);
}

/**
 * Sanitize float
 */
function sanitizeFloat($value) {
    return filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
}

/**
 * Strip tags and trim
 */
function clean($string) {
    return trim(strip_tags($string ?? ''));
}

// ─── File Upload Security ───

/**
 * Validate uploaded file
 */
function validateUpload($file, $allowedTypes = [], $maxSize = 5242880) {
    $errors = [];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = getUploadErrorMessage($file['error']);
        return ['valid' => false, 'errors' => $errors];
    }
    
    // Check file size
    if ($file['size'] > $maxSize) {
        $errors[] = 'File size exceeds maximum allowed (' . formatBytes($maxSize) . ')';
    }
    
    // Check MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    
    if (!empty($allowedTypes) && !in_array($mimeType, $allowedTypes)) {
        $errors[] = 'Invalid file type. Allowed: ' . implode(', ', $allowedTypes);
    }
    
    // Check for malicious content in images
    if (strpos($mimeType, 'image/') === 0) {
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            $errors[] = 'Invalid image file';
        }
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'mime_type' => $mimeType
    ];
}

/**
 * Generate safe filename
 */
function safeFilename($filename) {
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $basename = pathinfo($filename, PATHINFO_FILENAME);
    
    // Remove special characters
    $basename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $basename);
    
    // Add timestamp and random string
    $safeName = $basename . '_' . time() . '_' . bin2hex(random_bytes(4));
    
    return $safeName . '.' . $extension;
}

/**
 * Get upload error message
 */
function getUploadErrorMessage($errorCode) {
    $messages = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds server maximum size',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds form maximum size',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'Upload stopped by extension'
    ];
    
    return $messages[$errorCode] ?? 'Unknown upload error';
}

/**
 * Format bytes to human readable
 */
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

// ─── Helper Functions ───

/**
 * Get client IP address
 */
function getClientIp() {
    $ipKeys = [
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    ];
    
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            // Handle multiple IPs in X-Forwarded-For
            if (strpos($ip, ',') !== false) {
                $ip = explode(',', $ip)[0];
            }
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    
    return '127.0.0.1';
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Check if request is POST
 */
function isPostRequest() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Check if request is GET
 */
function isGetRequest() {
    return $_SERVER['REQUEST_METHOD'] === 'GET';
}

/**
 * Generate secure random string
 */
function secureRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Hash sensitive data for logging
 */
function hashForLog($data) {
    return hash('sha256', $data);
}

/**
 * Validate password strength
 */
function validatePasswordStrength($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Password must contain at least one special character';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'score' => 5 - count($errors)
    ];
}

/**
 * Time-constant string comparison (prevents timing attacks)
 */
function secureCompare($a, $b) {
    return hash_equals($a, $b);
}

/**
 * Sanitize SQL ORDER BY clause
 */
function sanitizeOrderBy($orderBy, $allowedColumns, $defaultColumn = 'id', $defaultDirection = 'ASC') {
    $parts = explode(' ', trim($orderBy));
    $column = $parts[0] ?? $defaultColumn;
    $direction = strtoupper($parts[1] ?? $defaultDirection);
    
    if (!in_array($column, $allowedColumns)) {
        $column = $defaultColumn;
    }
    
    if (!in_array($direction, ['ASC', 'DESC'])) {
        $direction = $defaultDirection;
    }
    
    return "$column $direction";
}

/**
 * Sanitize pagination parameters
 */
function sanitizePagination($page, $perPage, $maxPerPage = 100) {
    $page = max(1, intval($page));
    $perPage = min($maxPerPage, max(1, intval($perPage)));
    
    return [
        'page' => $page,
        'per_page' => $perPage,
        'offset' => ($page - 1) * $perPage
    ];
}