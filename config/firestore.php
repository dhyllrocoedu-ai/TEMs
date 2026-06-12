<?php
/**
 * Firestore Configuration and Initialization
 * 
 * Uses Firebase REST API (no gRPC required) for real-time features:
 * - GPS Officer Tracking
 * - Live Notifications
 * - Evidence Storage (Firebase Storage)
 */

// Load Composer autoloader
$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($composerAutoload)) {
    define('FIRESTORE_AVAILABLE', false);
    return;
}

try {
    set_error_handler(static fn() => true);
    require_once $composerAutoload;
    restore_error_handler();
} catch (Throwable $e) {
    restore_error_handler();
    define('FIRESTORE_AVAILABLE', false);
    return;
}

use Kreait\Firebase\Factory;

// Check if credentials file exists and is properly configured
$credentialsPath = __DIR__ . '/firebase-credentials.json';

if (!file_exists($credentialsPath)) {
    define('FIRESTORE_AVAILABLE', false);
    return;
}

// Read and validate credentials
$credentialsContent = file_get_contents($credentialsPath);
$credentials = json_decode($credentialsContent, true);

// Check if credentials are placeholder values
if (
    empty($credentials['private_key']) ||
    strpos($credentials['private_key'], 'YOUR_PRIVATE_KEY') !== false ||
    empty($credentials['project_id']) ||
    ($credentials['project_id'] === 'transpoenfo' && empty($credentials['client_id']))
) {
    define('FIRESTORE_AVAILABLE', false);
    return;
}

try {
    // Use kreait/firebase-php with REST transport (no gRPC needed)
    $factory = (new Factory)
        ->withServiceAccount($credentialsPath)
        ->withDatabaseUri('https://' . $credentials['project_id'] . '.firebaseio.com');
    
    // Create Realtime Database instance (REST-based, no gRPC)
    $database = $factory->createDatabase();
    
    // Create Storage instance
    $storage = $factory->createStorage();
    
    // Create Auth instance (for custom tokens)
    $auth = $factory->createAuth();
    
    // Make globally available
    $GLOBALS['firebase_factory'] = $factory;
    $GLOBALS['firebase_database'] = $database;
    $GLOBALS['firebase_storage'] = $storage;
    $GLOBALS['firebase_auth'] = $auth;
    $GLOBALS['firebase_credentials'] = $credentials;
    
    define('FIRESTORE_AVAILABLE', true);
    define('FIRESTORE_PROJECT_ID', $credentials['project_id']);
    define('FIRESTORE_USE_REST', true);
    
} catch (Exception $e) {
    error_log('Firestore initialization failed: ' . $e->getMessage());
    define('FIRESTORE_AVAILABLE', false);
}