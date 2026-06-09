<?php
/**
 * Firebase Realtime Database Adapter - Wrapper functions for Firebase operations
 * 
 * Uses Firebase Realtime Database via REST API (no gRPC required)
 * for real-time features: GPS tracking, notifications, evidence storage.
 */

require_once __DIR__ . '/../config/firestore.php';

/**
 * Check if Firebase is available and configured
 */
function isFirestoreAvailable(): bool {
    return defined('FIRESTORE_AVAILABLE') && FIRESTORE_AVAILABLE;
}

/**
 * Get Firebase Realtime Database instance
 */
function getFirestoreDb() {
    return $GLOBALS['firebase_database'] ?? null;
}

// ============================================
// GPS OFFICER TRACKING
// ============================================

/**
 * Update officer's real-time location in Firebase Realtime Database
 * 
 * @param int $officerId Officer's user ID
 * @param float $lat Latitude
 * @param float $lng Longitude
 * @param string $status Officer status (online, offline, break)
 * @return bool Success
 */
function updateOfficerLocation(int $officerId, float $lat, float $lng, string $status = 'online'): bool {
    if (!isFirestoreAvailable()) return false;
    
    try {
        $db = getFirestoreDb();
        $ref = $db->getReference('officer_locations/' . $officerId);
        
        $ref->set([
            'officer_id' => $officerId,
            'latitude' => $lat,
            'longitude' => $lng,
            'status' => $status,
            'timestamp' => time()
        ]);
        
        return true;
    } catch (Exception $e) {
        error_log('Firebase: Failed to update officer location - ' . $e->getMessage());
        return false;
    }
}

/**
 * Get all active officer locations from Firebase Realtime Database
 * 
 * @param int $timeoutSeconds Consider officers offline after this many seconds
 * @return array Array of officer location data
 */
function getActiveOfficerLocations(int $timeoutSeconds = 300): array {
    if (!isFirestoreAvailable()) return [];
    
    try {
        $db = getFirestoreDb();
        $cutoff = time() - $timeoutSeconds;
        
        $snapshot = $db->getReference('officer_locations')
            ->getSnapshot();
        
        $officers = [];
        $data = $snapshot->getValue();
        
        if (is_array($data)) {
            foreach ($data as $officerId => $location) {
                if (isset($location['timestamp']) && $location['timestamp'] > $cutoff 
                    && isset($location['status']) && $location['status'] === 'online') {
                    $officers[] = $location;
                }
            }
        }
        
        return $officers;
    } catch (Exception $e) {
        error_log('Firebase: Failed to get officer locations - ' . $e->getMessage());
        return [];
    }
}

/**
 * Get single officer's location
 */
function getOfficerLocation(int $officerId): ?array {
    if (!isFirestoreAvailable()) return null;
    
    try {
        $db = getFirestoreDb();
        $value = $db->getReference('officer_locations/' . $officerId)->getValue();
        
        return is_array($value) ? $value : null;
    } catch (Exception $e) {
        error_log('Firebase: Failed to get officer location - ' . $e->getMessage());
        return null;
    }
}

// ============================================
// REAL-TIME NOTIFICATIONS
// ============================================

/**
 * Send real-time notification via Firebase Realtime Database
 * 
 * @param int $userId Target user ID (0 for broadcast)
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $type Notification type (info, warning, success, danger)
 * @param string $actionUrl Optional URL to navigate to
 * @return bool Success
 */
function sendFirestoreNotification(int $userId, string $title, string $message, string $type = 'info', string $actionUrl = ''): bool {
    if (!isFirestoreAvailable()) return false;
    
    try {
        $db = getFirestoreDb();
        
        $notificationData = [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'action_url' => $actionUrl,
            'read' => false,
            'timestamp' => time(),
            'created_at' => date('c')
        ];
        
        // Add to user's notification node
        if ($userId > 0) {
            $newKey = $db->getReference('users/' . $userId . '/notifications')->push()->getKey();
            $db->getReference('users/' . $userId . '/notifications/' . $newKey)->set($notificationData);
        }
        
        // Also add to global notifications feed
        $globalKey = $db->getReference('notifications')->push()->getKey();
        $db->getReference('notifications/' . $globalKey)->set($notificationData);
        
        return true;
    } catch (Exception $e) {
        error_log('Firebase: Failed to send notification - ' . $e->getMessage());
        return false;
    }
}

/**
 * Mark notification as read in Firebase Realtime Database
 */
function markFirestoreNotificationRead(int $userId, string $notificationId): bool {
    if (!isFirestoreAvailable()) return false;
    
    try {
        $db = getFirestoreDb();
        $db->getReference('users/' . $userId . '/notifications/' . $notificationId . '/read')->set(true);
        
        return true;
    } catch (Exception $e) {
        error_log('Firebase: Failed to mark notification read - ' . $e->getMessage());
        return false;
    }
}

/**
 * Get unread notification count from Firebase Realtime Database
 */
function getFirestoreUnreadCount(int $userId): int {
    if (!isFirestoreAvailable()) return 0;
    
    try {
        $db = getFirestoreDb();
        $value = $db->getReference('users/' . $userId . '/notifications')->getValue();
        
        if (!is_array($value)) return 0;
        
        $count = 0;
        foreach ($value as $notification) {
            if (isset($notification['read']) && !$notification['read']) {
                $count++;
            }
        }
        
        return $count;
    } catch (Exception $e) {
        error_log('Firebase: Failed to get unread count - ' . $e->getMessage());
        return 0;
    }
}

// ============================================
// EVIDENCE STORAGE (Firebase Storage)
// ============================================

/**
 * Upload evidence file to Firebase Storage
 * 
 * @param string $localFilePath Path to local file
 * @param string $fileName Desired filename in storage
 * @param string $folder Storage folder (evidence, citations, etc.)
 * @return string|false Public URL or false on failure
 */
function uploadToFirebaseStorage(string $localFilePath, string $fileName, string $folder = 'evidence') {
    if (!isFirestoreAvailable()) return false;
    
    try {
        $storage = $GLOBALS['firebase_storage'];
        $bucket = $storage->getBucket();
        
        $storagePath = $folder . '/' . date('Y/m') . '/' . $fileName;
        
        $object = $bucket->upload(
            fopen($localFilePath, 'r'),
            [
                'name' => $storagePath,
                'predefinedAcl' => 'publicRead'
            ]
        );
        
        return $object->info()['mediaLink'];
    } catch (Exception $e) {
        error_log('Firebase: Failed to upload to storage - ' . $e->getMessage());
        return false;
    }
}

/**
 * Delete file from Firebase Storage
 */
function deleteFromFirebaseStorage(string $storagePath): bool {
    if (!isFirestoreAvailable()) return false;
    
    try {
        $storage = $GLOBALS['firebase_storage'];
        $bucket = $storage->getBucket();
        $bucket->object($storagePath)->delete();
        
        return true;
    } catch (Exception $e) {
        error_log('Firebase: Failed to delete from storage - ' . $e->getMessage());
        return false;
    }
}

// ============================================
// CITATION SYNC
// ============================================

/**
 * Sync citation to Firebase Realtime Database for real-time access
 */
function syncCitationToFirestore(array $citationData): bool {
    if (!isFirestoreAvailable()) return false;
    
    try {
        $db = getFirestoreDb();
        $ref = $db->getReference('citations/' . $citationData['id']);
        
        $ref->set([
            'citation_id' => $citationData['id'],
            'citation_number' => $citationData['citation_number'] ?? '',
            'driver_id' => $citationData['driver_id'] ?? 0,
            'vehicle_id' => $citationData['vehicle_id'] ?? 0,
            'violation_id' => $citationData['violation_id'] ?? 0,
            'officer_id' => $citationData['officer_id'] ?? 0,
            'status' => $citationData['status'] ?? 'pending',
            'amount' => $citationData['amount'] ?? 0,
            'location' => $citationData['location'] ?? '',
            'latitude' => $citationData['latitude'] ?? 0,
            'longitude' => $citationData['longitude'] ?? 0,
            'created_at' => date('c'),
            'updated_at' => date('c')
        ]);
        
        return true;
    } catch (Exception $e) {
        error_log('Firebase: Failed to sync citation - ' . $e->getMessage());
        return false;
    }
}

// ============================================
// FIREBASE AUTH TOKEN (for client-side SDK)
// ============================================

/**
 * Generate Firebase custom auth token for client-side SDK
 * 
 * @param int $userId User ID
 * @param string $email User email
 * @param string $role User role
 * @return string|false Auth token or false
 */
function generateFirebaseAuthToken(int $userId, string $email, string $role): string|false {
    if (!isFirestoreAvailable()) return false;
    
    try {
        $auth = $GLOBALS['firebase_auth'];
        
        $customToken = $auth->createCustomToken((string)$userId, [
            'email' => $email,
            'role' => $role
        ]);
        
        return (string)$customToken;
    } catch (Exception $e) {
        error_log('Firebase: Failed to generate auth token - ' . $e->getMessage());
        return false;
    }
}

/**
 * Get Firebase config for client-side JavaScript SDK
 */
function getFirebaseClientConfig(): array {
    if (!isFirestoreAvailable()) return [];
    
    $credentials = $GLOBALS['firebase_credentials'] ?? [];
    
    return [
        'projectId' => FIRESTORE_PROJECT_ID,
        'apiKey' => $credentials['web_api_key'] ?? '',
        'authDomain' => FIRESTORE_PROJECT_ID . '.firebaseapp.com',
        'databaseURL' => 'https://' . FIRESTORE_PROJECT_ID . '.firebaseio.com',
        'storageBucket' => FIRESTORE_PROJECT_ID . '.appspot.com',
        'messagingSenderId' => $credentials['client_id'] ?? '',
        'appId' => $credentials['web_app_id'] ?? ''
    ];
}