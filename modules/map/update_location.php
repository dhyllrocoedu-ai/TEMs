<?php
/**
 * Enforcer GPS heartbeat (accuracy must be ≤ 50m)
 */
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$officerId = getOfficerId((int) $_SESSION['user_id']);
if (!$officerId && !hasPermission('gps') && !moduleCanWrite('map')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not linked to an officer profile.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$lat = isset($input['latitude']) ? (float) $input['latitude'] : null;
$lng = isset($input['longitude']) ? (float) $input['longitude'] : null;
$accuracy = isset($input['accuracy']) ? (float) $input['accuracy'] : null;
$dutyStatus = $input['duty_status'] ?? 'online';

if ($lat === null || $lng === null || $accuracy === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'latitude, longitude, and accuracy are required.']);
    exit;
}

if ($accuracy > 50) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'GPS accuracy must be 50 meters or better (current: ' . round($accuracy) . 'm).',
        'accuracy' => $accuracy,
    ]);
    exit;
}

if (!in_array($dutyStatus, ['online', 'offline', 'break'], true)) {
    $dutyStatus = 'online';
}

$db = getDB();
$stmt = $db->prepare("
    UPDATE officers SET
        latitude = ?, longitude = ?, location_accuracy = ?,
        duty_status = ?, last_location_at = NOW()
    WHERE id = ?
");
$stmt->execute([$lat, $lng, $accuracy, $dutyStatus, $officerId]);

echo json_encode(['success' => true, 'message' => 'Location updated.', 'accuracy' => $accuracy]);
