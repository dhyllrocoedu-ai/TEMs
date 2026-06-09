<?php
/**
 * TEM Initialization File
 * 
 * Loads all core components:
 * - Configuration
 * - Database connection
 * - Security helpers (CSRF, rate limiting, CSP, session security)
 * - Cache & performance helpers
 * - Authentication & session management
 * - Functions & permissions
 */

// Prevent direct access
if (!defined('TEM_INIT')) {
    define('TEM_INIT', true);
}

// Start output buffering with compression
if (!ob_get_level() && !defined('NO_OUTPUT_BUFFER')) {
    ob_start('ob_gzhandler');
}

// Load configuration
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Load security helpers (must be loaded before session starts)
require_once __DIR__ . '/security.php';

// Load cache & performance helpers
require_once __DIR__ . '/cache.php';

// Start secure session
secureSessionStart();

// Send security headers (CSP, etc.)
if (!defined('NO_SECURITY_HEADERS')) {
    sendCspHeaders();
}

// Load database connection
if (isset($conn) && $conn instanceof mysqli) {
    // Connection already established
} else {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('Database connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
}

// Load core functions
require_once __DIR__ . '/functions.php';

// Load authentication
require_once __DIR__ . '/auth.php';

// Load permissions
require_once __DIR__ . '/permissions.php';

// Generate CSRF token for the session
generateCsrfToken();

// Set default timezone
date_default_timezone_set('Asia/Manila');