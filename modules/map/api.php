<?php
/**
 * GPS dashboard JSON API
 */
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
requireModule('map');

header('Content-Type: application/json');

$db = getDB();

try {
    $officers = $db->query("
        SELECT o.id, o.badge_number, o.rank, o.station, o.latitude, o.longitude,
               o.location_accuracy, o.duty_status, o.last_location_at,
               u.full_name, u.username
        FROM officers o
        JOIN users u ON o.user_id = u.id
        WHERE o.status = 'active'
        ORDER BY u.full_name
    ")->fetchAll();
} catch (PDOException $e) {
    $officers = $db->query("
        SELECT o.id, o.badge_number, o.rank, o.station,
               u.full_name, u.username
        FROM officers o
        JOIN users u ON o.user_id = u.id
        WHERE o.status = 'active'
        ORDER BY u.full_name
    ")->fetchAll();
    foreach ($officers as &$row) {
        $row['latitude'] = $row['longitude'] = $row['location_accuracy'] = null;
        $row['duty_status'] = 'offline';
        $row['last_location_at'] = null;
    }
    unset($row);
}

$violations = $db->query("
    SELECT v.id, v.violation_number, v.location, v.latitude, v.longitude,
           v.status, vt.name AS violation_name
    FROM violations v
    JOIN violation_types vt ON v.violation_type_id = vt.id
    WHERE v.latitude IS NOT NULL AND v.longitude IS NOT NULL
    ORDER BY v.violation_date DESC
    LIMIT 200
")->fetchAll();

$online = 0;
$now = time();
foreach ($officers as &$o) {
    $o['lat'] = $o['latitude'] !== null ? (float) $o['latitude'] : null;
    $o['lng'] = $o['longitude'] !== null ? (float) $o['longitude'] : null;
    $o['accuracy'] = $o['location_accuracy'] !== null ? (float) $o['location_accuracy'] : null;
    $isRecent = $o['last_location_at'] && (strtotime($o['last_location_at']) >= $now - 600);
    $o['is_online'] = ($o['duty_status'] === 'online' && $o['lat'] !== null && $isRecent);
    if ($o['is_online']) {
        $online++;
    }
}
unset($o);

$violationPoints = array_map(static function ($v) {
    return [
        'id'    => (int) $v['id'],
        'lat'   => (float) $v['latitude'],
        'lng'   => (float) $v['longitude'],
        'title' => $v['violation_number'],
        'info'  => $v['violation_name'] . ($v['location'] ? ' — ' . $v['location'] : ''),
        'url'   => BASE_URL . '/modules/violations/view.php?id=' . $v['id'],
        'status'=> $v['status'],
    ];
}, $violations);

echo json_encode([
    'success' => true,
    'updated_at' => date('H:i:s'),
    'stats' => [
        'active_officers' => $online,
        'total_officers'  => count($officers),
        'violations'      => count($violationPoints),
    ],
    'officers' => $officers,
    'violations' => $violationPoints,
    'center' => [14.5995, 120.9842],
]);
