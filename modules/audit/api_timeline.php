<?php
/**
 * TEM Activity Timeline API - Phase 4
 * 
 * Provides activity timeline data for entities
 */

require_once __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

// Require authentication
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$entityType = $_GET['type'] ?? '';
$entityId = intval($_GET['id'] ?? 0);
$limit = min(50, intval($_GET['limit'] ?? 20));

if (empty($entityType) || $entityId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$timeline = getEntityTimeline($entityType, $entityId, $limit);

echo json_encode([
    'success' => true,
    'timeline' => $timeline,
    'total' => count($timeline)
]);

/**
 * Get timeline events for an entity
 */
function getEntityTimeline($type, $id, $limit) {
    global $conn;
    
    $events = [];
    
    switch ($type) {
        case 'citation':
            $events = getCitationTimeline($id, $limit);
            break;
        
        case 'driver':
            $events = getDriverTimeline($id, $limit);
            break;
        
        case 'vehicle':
            $events = getVehicleTimeline($id, $limit);
            break;
        
        case 'payment':
            $events = getPaymentTimeline($id, $limit);
            break;
        
        case 'appeal':
            $events = getAppealTimeline($id, $limit);
            break;
        
        case 'user':
            $events = getUserTimeline($id, $limit);
            break;
        
        default:
            // Try audit logs
            $events = getAuditLogTimeline($type, $id, $limit);
    }
    
    return $events;
}

/**
 * Get citation timeline
 */
function getCitationTimeline($citationId, $limit) {
    global $conn;
    
    $events = [];
    
    // Citation creation
    $stmt = $conn->prepare("SELECT c.created_at, c.citation_number, u.full_name as officer_name,
                                   v.description as violation_desc
                            FROM citations c
                            LEFT JOIN users u ON c.officer_id = u.id
                            LEFT JOIN violations v ON c.violation_id = v.id
                            WHERE c.id = ?");
    $stmt->bind_param('i', $citationId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Created',
            'description' => "Citation #{$row['citation_number']} issued for {$row['violation_desc']}",
            'timestamp' => $row['created_at'],
            'user' => $row['officer_name'] ?? 'System'
        ];
    }
    $stmt->close();
    
    // Payment events
    $stmt = $conn->prepare("SELECT p.created_at, p.amount, p.receipt_number, p.payment_method,
                                   u.full_name as processed_by
                            FROM payments p
                            LEFT JOIN users u ON p.processed_by = u.id
                            WHERE p.citation_id = ?
                            ORDER BY p.created_at DESC");
    $stmt->bind_param('i', $citationId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Payment',
            'description' => "Payment of ₱" . number_format($row['amount'], 2) . " received ({$row['payment_method']}) - Receipt #{$row['receipt_number']}",
            'timestamp' => $row['created_at'],
            'user' => $row['processed_by'] ?? 'System'
        ];
    }
    $stmt->close();
    
    // Appeal events
    $stmt = $conn->prepare("SELECT a.created_at, a.status, a.reason, u.full_name as citizen_name
                            FROM appeals a
                            LEFT JOIN users u ON a.citizen_id = u.id
                            WHERE a.citation_id = ?
                            ORDER BY a.created_at DESC");
    $stmt->bind_param('i', $citationId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Appeal',
            'description' => "Appeal filed: {$row['reason']} (Status: {$row['status']})",
            'timestamp' => $row['created_at'],
            'user' => $row['citizen_name'] ?? 'Citizen'
        ];
    }
    $stmt->close();
    
    // Status change events from audit log
    $stmt = $conn->prepare("SELECT al.created_at, al.action, al.description, u.full_name
                            FROM audit_logs al
                            LEFT JOIN users u ON al.user_id = u.id
                            WHERE al.entity_type = 'citation' AND al.entity_id = ?
                            ORDER BY al.created_at DESC
                            LIMIT ?");
    $stmt->bind_param('ii', $citationId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => ucfirst($row['action']),
            'description' => $row['description'],
            'timestamp' => $row['created_at'],
            'user' => $row['full_name'] ?? 'System'
        ];
    }
    $stmt->close();
    
    // Sort by timestamp descending
    usort($events, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    
    return array_slice($events, 0, $limit);
}

/**
 * Get driver timeline
 */
function getDriverTimeline($driverId, $limit) {
    global $conn;
    
    $events = [];
    
    // Driver registration
    $stmt = $conn->prepare("SELECT created_at, first_name, last_name, license_number 
                            FROM drivers WHERE id = ?");
    $stmt->bind_param('i', $driverId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Registered',
            'description' => "Driver {$row['first_name']} {$row['last_name']} registered (License: {$row['license_number']})",
            'timestamp' => $row['created_at'],
            'user' => 'System'
        ];
    }
    $stmt->close();
    
    // Citations involving this driver
    $stmt = $conn->prepare("SELECT c.created_at, c.citation_number, v.description, u.full_name as officer
                            FROM citations c
                            LEFT JOIN violations v ON c.violation_id = v.id
                            LEFT JOIN users u ON c.officer_id = u.id
                            WHERE c.driver_id = ?
                            ORDER BY c.created_at DESC
                            LIMIT ?");
    $stmt->bind_param('ii', $driverId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Citation',
            'description' => "Citation #{$row['citation_number']} issued for {$row['description']} by {$row['officer']}",
            'timestamp' => $row['created_at'],
            'user' => $row['officer'] ?? 'Officer'
        ];
    }
    $stmt->close();
    
    usort($events, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    
    return array_slice($events, 0, $limit);
}

/**
 * Get vehicle timeline
 */
function getVehicleTimeline($vehicleId, $limit) {
    global $conn;
    
    $events = [];
    
    // Vehicle registration
    $stmt = $conn->prepare("SELECT created_at, plate_number, make, model 
                            FROM vehicles WHERE id = ?");
    $stmt->bind_param('i', $vehicleId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Registered',
            'description' => "Vehicle {$row['make']} {$row['model']} ({$row['plate_number']}) registered",
            'timestamp' => $row['created_at'],
            'user' => 'System'
        ];
    }
    $stmt->close();
    
    // Citations involving this vehicle
    $stmt = $conn->prepare("SELECT c.created_at, c.citation_number, v.description, u.full_name as officer
                            FROM citations c
                            LEFT JOIN violations v ON c.violation_id = v.id
                            LEFT JOIN users u ON c.officer_id = u.id
                            WHERE c.vehicle_id = ?
                            ORDER BY c.created_at DESC
                            LIMIT ?");
    $stmt->bind_param('ii', $vehicleId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Citation',
            'description' => "Citation #{$row['citation_number']} for {$row['description']}",
            'timestamp' => $row['created_at'],
            'user' => $row['officer'] ?? 'Officer'
        ];
    }
    $stmt->close();
    
    usort($events, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    
    return array_slice($events, 0, $limit);
}

/**
 * Get payment timeline
 */
function getPaymentTimeline($paymentId, $limit) {
    global $conn;
    
    $events = [];
    
    $stmt = $conn->prepare("SELECT p.created_at, p.amount, p.payment_method, p.receipt_number,
                                   p.status, c.citation_number, u.full_name as processed_by
                            FROM payments p
                            LEFT JOIN citations c ON p.citation_id = c.id
                            LEFT JOIN users u ON p.processed_by = u.id
                            WHERE p.id = ?");
    $stmt->bind_param('i', $paymentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Payment',
            'description' => "Payment of ₱" . number_format($row['amount'], 2) . " for Citation #{$row['citation_number']} via {$row['payment_method']}",
            'timestamp' => $row['created_at'],
            'user' => $row['processed_by'] ?? 'System'
        ];
    }
    $stmt->close();
    
    return $events;
}

/**
 * Get appeal timeline
 */
function getAppealTimeline($appealId, $limit) {
    global $conn;
    
    $events = [];
    
    // Appeal creation
    $stmt = $conn->prepare("SELECT a.created_at, a.status, a.reason, c.citation_number,
                                   u.full_name as citizen_name
                            FROM appeals a
                            LEFT JOIN citations c ON a.citation_id = c.id
                            LEFT JOIN users u ON a.citizen_id = u.id
                            WHERE a.id = ?");
    $stmt->bind_param('i', $appealId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Created',
            'description' => "Appeal filed for Citation #{$row['citation_number']}: {$row['reason']}",
            'timestamp' => $row['created_at'],
            'user' => $row['citizen_name'] ?? 'Citizen'
        ];
    }
    $stmt->close();
    
    // Status changes from audit log
    $stmt = $conn->prepare("SELECT al.created_at, al.action, al.description, u.full_name
                            FROM audit_logs al
                            LEFT JOIN users u ON al.user_id = u.id
                            WHERE al.entity_type = 'appeal' AND al.entity_id = ?
                            ORDER BY al.created_at DESC
                            LIMIT ?");
    $stmt->bind_param('ii', $appealId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => ucfirst($row['action']),
            'description' => $row['description'],
            'timestamp' => $row['created_at'],
            'user' => $row['full_name'] ?? 'System'
        ];
    }
    $stmt->close();
    
    usort($events, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    
    return array_slice($events, 0, $limit);
}

/**
 * Get user timeline
 */
function getUserTimeline($userId, $limit) {
    global $conn;
    
    $events = [];
    
    // User creation
    $stmt = $conn->prepare("SELECT created_at, full_name, role FROM users WHERE id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Created',
            'description' => "User account created (Role: {$row['role']})",
            'timestamp' => $row['created_at'],
            'user' => $row['full_name']
        ];
    }
    $stmt->close();
    
    // Login events
    $stmt = $conn->prepare("SELECT al.created_at, al.description
                            FROM audit_logs al
                            WHERE al.user_id = ? AND al.action = 'login'
                            ORDER BY al.created_at DESC
                            LIMIT 5");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => 'Login',
            'description' => $row['description'] ?: 'User logged in',
            'timestamp' => $row['created_at'],
            'user' => 'Self'
        ];
    }
    $stmt->close();
    
    // Activity from audit log
    $stmt = $conn->prepare("SELECT al.created_at, al.action, al.description, al.entity_type
                            FROM audit_logs al
                            WHERE al.user_id = ? AND al.action != 'login'
                            ORDER BY al.created_at DESC
                            LIMIT ?");
    $stmt->bind_param('ii', $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => ucfirst($row['action']),
            'description' => $row['description'],
            'timestamp' => $row['created_at'],
            'user' => 'Self'
        ];
    }
    $stmt->close();
    
    usort($events, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    
    return array_slice($events, 0, $limit);
}

/**
 * Generic audit log timeline
 */
function getAuditLogTimeline($entityType, $entityId, $limit) {
    global $conn;
    
    $events = [];
    
    $stmt = $conn->prepare("SELECT al.created_at, al.action, al.description, u.full_name
                            FROM audit_logs al
                            LEFT JOIN users u ON al.user_id = u.id
                            WHERE al.entity_type = ? AND al.entity_id = ?
                            ORDER BY al.created_at DESC
                            LIMIT ?");
    $stmt->bind_param('sii', $entityType, $entityId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'action' => ucfirst($row['action']),
            'description' => $row['description'],
            'timestamp' => $row['created_at'],
            'user' => $row['full_name'] ?? 'System'
        ];
    }
    $stmt->close();
    
    return $events;
}