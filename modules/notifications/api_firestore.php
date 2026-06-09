<?php
/**
 * API Endpoint: Firestore Notifications
 * 
 * Handles real-time notification operations via Firestore.
 * 
 * GET /modules/notifications/api_firestore.php?action=unread
 * - Get unread notification count
 * 
 * GET /modules/notifications/api_firestore.php?action=list
 * - List recent notifications
 * 
 * POST /modules/notifications/api_firestore.php?action=mark_read
 * - Mark notification as read
 * 
 * POST /modules/notifications/api_firestore.php?action=send
 * - Send notification (admin only)
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/firestore_adapter.php';

header('Content-Type: application/json');

// Require authentication
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$userId = intval($_SESSION['user_id']);

// ============================================
// GET: Get unread notification count
// ============================================
if ($method === 'GET' && $action === 'unread') {
    $count = 0;
    $source = 'mysql';
    
    // Try Firestore first
    if (isFirestoreAvailable()) {
        $count = getFirestoreUnreadCount($userId);
        $source = 'firestore';
    }
    
    // Fallback to MySQL
    if ($count === 0) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT COUNT(*) as cnt FROM notifications 
                WHERE user_id = ? AND is_read = 0
            ");
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $count = intval($row['cnt'] ?? 0);
        } catch (Exception $e) {
            error_log('MySQL notification count failed: ' . $e->getMessage());
        }
    }
    
    echo json_encode([
        'success' => true,
        'count' => $count,
        'source' => $source
    ]);
    exit;
}

// ============================================
// GET: List recent notifications
// ============================================
if ($method === 'GET' && $action === 'list') {
    $limit = intval($_GET['limit'] ?? 20);
    $notifications = [];
    $source = 'mysql';
    
    // Fallback to MySQL (Firestore notifications are handled client-side via real-time listener)
    try {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? OR user_id = 0
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $source = 'mysql';
    } catch (Exception $e) {
        error_log('MySQL notification list failed: ' . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'source' => $source,
        'firestore_available' => isFirestoreAvailable()
    ]);
    exit;
}

// ============================================
// POST: Mark notification as read
// ============================================
if ($method === 'POST' && $action === 'mark_read') {
    $input = json_decode(file_get_contents('php://input'), true);
    $notificationId = $input['notification_id'] ?? '';
    
    $success = false;
    
    // Mark in Firestore
    if (isFirestoreAvailable() && $notificationId) {
        $success = markFirestoreNotificationRead($userId, $notificationId);
    }
    
    // Mark in MySQL
    try {
        $db = getDB();
        $stmt = $db->prepare("
            UPDATE notifications SET is_read = 1 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$notificationId, $userId]);
        $success = true;
    } catch (Exception $e) {
        error_log('MySQL mark read failed: ' . $e->getMessage());
    }
    
    echo json_encode([
        'success' => $success,
        'notification_id' => $notificationId
    ]);
    exit;
}

// ============================================
// POST: Send notification
// ============================================
if ($method === 'POST' && $action === 'send') {
    // Only admins and enforcers can send notifications
    if (!in_array($_SESSION['role'], ['admin', 'enforcer'])) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $targetUserId = intval($input['user_id'] ?? 0);
    $title = trim($input['title'] ?? '');
    $message = trim($input['message'] ?? '');
    $type = $input['type'] ?? 'info';
    $actionUrl = $input['action_url'] ?? '';
    
    if (!$title || !$message) {
        http_response_code(400);
        echo json_encode(['error' => 'Title and message required']);
        exit;
    }
    
    $firestoreSuccess = false;
    $mysqlSuccess = false;
    
    // Send via Firestore for real-time delivery
    if (isFirestoreAvailable()) {
        $firestoreSuccess = sendFirestoreNotification(
            $targetUserId, $title, $message, $type, $actionUrl
        );
    }
    
    // Also store in MySQL
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, type, action_url, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $mysqlSuccess = $stmt->execute([$targetUserId, $title, $message, $type, $actionUrl]);
    } catch (Exception $e) {
        error_log('MySQL notification send failed: ' . $e->getMessage());
    }
    
    echo json_encode([
        'success' => $firestoreSuccess || $mysqlSuccess,
        'firestore' => $firestoreSuccess,
        'mysql' => $mysqlSuccess
    ]);
    exit;
}

// ============================================
// GET: Get Firebase client config
// ============================================
if ($method === 'GET' && $action === 'config') {
    $config = getFirebaseClientConfig();
    $authToken = false;
    
    if (isFirestoreAvailable()) {
        $authToken = generateFirebaseAuthToken(
            $userId,
            $_SESSION['email'] ?? '',
            $_SESSION['role'] ?? ''
        );
    }
    
    echo json_encode([
        'success' => true,
        'available' => isFirestoreAvailable(),
        'config' => $config,
        'auth_token' => $authToken,
        'user_id' => $userId
    ]);
    exit;
}

// Default: method not allowed
http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);