<?php
/**
 * API Endpoint: Officer Location Updates
 * 
 * Handles GPS location updates from field enforcers
 * and syncs to Firestore for real-time tracking.
 * 
 * POST /modules/map/api_location.php
 * - Update officer's current location
 * 
 * GET /modules/map/api_location.php?action=active
 * - Get all active officer locations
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

// ============================================
// POST: Update officer location
// ============================================
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $lat = floatval($input['latitude'] ?? 0);
    $lng = floatval($input['longitude'] ?? 0);
    $status = $input['status'] ?? 'online';
    $officerId = intval($_SESSION['user_id']);
    
    if ($lat == 0 && $lng == 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid coordinates']);
        exit;
    }
    
    // Validate status
    $validStatuses = ['online', 'offline', 'break'];
    if (!in_array($status, $validStatuses)) {
        $status = 'online';
    }
    
    // Try Firestore first, fallback to MySQL
    $firestoreSuccess = false;
    if (isFirestoreAvailable()) {
        $firestoreSuccess = updateOfficerLocation($officerId, $lat, $lng, $status);
    }
    
    // Also store in MySQL (existing system)
    $mysqlSuccess = false;
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO officer_locations (user_id, latitude, longitude, status, updated_at)
            VALUES (?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE 
                latitude = VALUES(latitude),
                longitude = VALUES(longitude),
                status = VALUES(status),
                updated_at = NOW()
        ");
        $mysqlSuccess = $stmt->execute([$officerId, $lat, $lng, $status]);
    } catch (Exception $e) {
        // Table might not exist yet
        error_log('MySQL location update failed: ' . $e->getMessage());
    }
    
    if ($firestoreSuccess || $mysqlSuccess) {
        echo json_encode([
            'success' => true,
            'firestore' => $firestoreSuccess,
            'message' => 'Location updated'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update location']);
    }
    exit;
}

// ============================================
// GET: Get active officer locations
// ============================================
if ($method === 'GET' && $action === 'active') {
    $officers = [];
    
    // Try Firestore first
    if (isFirestoreAvailable()) {
        $officers = getActiveOfficerLocations(300);
    }
    
    // Fallback to MySQL if Firestore unavailable or empty
    if (empty($officers)) {
        try {
            $db = getDB();
            $stmt = $db->query("
                SELECT ol.*, u.full_name, u.role
                FROM officer_locations ol
                JOIN users u ON u.id = ol.user_id
                WHERE ol.updated_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                AND ol.status = 'online'
                ORDER BY ol.updated_at DESC
            ");
            $officers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('MySQL location fetch failed: ' . $e->getMessage());
        }
    }
    
    echo json_encode([
        'success' => true,
        'officers' => $officers,
        'source' => isFirestoreAvailable() ? 'firestore' : 'mysql',
        'count' => count($officers)
    ]);
    exit;
}

// ============================================
// GET: Get single officer location
// ============================================
if ($method === 'GET' && $action === 'officer') {
    $officerId = intval($_GET['officer_id'] ?? $_SESSION['user_id']);
    
    $location = null;
    
    if (isFirestoreAvailable()) {
        $location = getOfficerLocation($officerId);
    }
    
    if (!$location) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT * FROM officer_locations 
                WHERE user_id = ? 
                ORDER BY updated_at DESC LIMIT 1
            ");
            $stmt->execute([$officerId]);
            $location = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('MySQL location fetch failed: ' . $e->getMessage());
        }
    }
    
    echo json_encode([
        'success' => true,
        'location' => $location
    ]);
    exit;
}

// ============================================
// POST: Update officer status (break/online/offline)
// ============================================
if ($method === 'POST' && $action === 'status') {
    $input = json_decode(file_get_contents('php://input'), true);
    $status = $input['status'] ?? 'online';
    $officerId = intval($_SESSION['user_id']);
    
    $validStatuses = ['online', 'offline', 'break'];
    if (!in_array($status, $validStatuses)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid status']);
        exit;
    }
    
    // Update in Firestore
    $firestoreSuccess = false;
    if (isFirestoreAvailable()) {
        try {
            $db = getFirestoreDb();
            $docRef = $db->collection('officer_locations')->document((string)$officerId);
            $docRef->set([
                'status' => $status,
                'timestamp' => time()
            ], ['merge' => true]);
            $firestoreSuccess = true;
        } catch (Exception $e) {
            error_log('Firestore status update failed: ' . $e->getMessage());
        }
    }
    
    // Update in MySQL
    $mysqlSuccess = false;
    try {
        $db = getDB();
        $stmt = $db->prepare("
            UPDATE officer_locations SET status = ?, updated_at = NOW()
            WHERE user_id = ?
        ");
        $mysqlSuccess = $stmt->execute([$status, $officerId]);
    } catch (Exception $e) {
        error_log('MySQL status update failed: ' . $e->getMessage());
    }
    
    echo json_encode([
        'success' => $firestoreSuccess || $mysqlSuccess,
        'firestore' => $firestoreSuccess,
        'status' => $status
    ]);
    exit;
}

// Default: method not allowed
http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);