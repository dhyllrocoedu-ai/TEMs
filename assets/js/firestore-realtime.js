/**
 * TEM Firebase Firestore Client
 * 
 * Handles real-time features using Cloud Firestore:
 * - GPS Officer Tracking (live map updates)
 * - Notifications (instant push notifications)
 * - Citation status updates
 * - Evidence uploads
 * 
 * Uses Firebase v9 compat SDK (loaded via CDN in header.php)
 * Project: transpoenfo
 */

// ============================================
// FIREBASE CONFIGURATION
// ============================================

const FIREBASE_CONFIG = {
    apiKey: "AIzaSyCdm_0wzEapQHbpJw77ljS9erqlVur2LQg",
    authDomain: "transpoenfo.firebaseapp.com",
    projectId: "transpoenfo",
    storageBucket: "transpoenfo.firebasestorage.app",
    messagingSenderId: "868297472926",
    appId: "1:868297472926:web:2d33b126739cb2873ef48f",
    measurementId: "G-54ERRZ90Z4"
};

let firebaseApp = null;
let firestoreDb = null;
let firebaseAuth = null;
let firebaseStorage = null;
let currentUserId = null;
let notificationCallback = null;
let geoWatchId = null;

// Track active listeners for cleanup
let activeUnsubscribes = [];

// ============================================
// FIREBASE INITIALIZATION
// ============================================

/**
 * Initialize Firebase client with Firestore
 * @param {Object} config Optional config override (uses FIREBASE_CONFIG by default)
 */
function initFirebaseClient(config) {
    if (firebaseApp) {
        console.log('Firebase: Already initialized');
        return firebaseApp;
    }

    const firebaseConfig = config || FIREBASE_CONFIG;
    
    try {
        firebaseApp = firebase.initializeApp(firebaseConfig);
        firestoreDb = firebase.firestore();
        firebaseAuth = firebase.auth();
        firebaseStorage = firebase.storage();
        
        // Enable offline persistence
        firestoreDb.enablePersistence({ synchronizeTabs: true }).catch((err) => {
            if (err.code === 'failed-precondition') {
                console.warn('Firebase: Multiple tabs open, persistence in one tab only');
            } else if (err.code === 'unimplemented') {
                console.warn('Firebase: Browser does not support persistence');
            }
        });
        
        console.log('Firebase: Initialized successfully with Firestore (Project: ' + firebaseConfig.projectId + ')');
        
        return firebaseApp;
    } catch (error) {
        console.error('Firebase: Initialization failed', error);
        return null;
    }
}

/**
 * Sign in with email/password (TEM user credentials)
 * @param {string} email User email
 * @param {string} password User password
 */
async function signInWithEmailPassword(email, password) {
    if (!firebaseAuth) {
        console.warn('Firebase: Auth not initialized');
        return false;
    }
    
    try {
        const result = await firebaseAuth.signInWithEmailAndPassword(email, password);
        currentUserId = result.user.uid;
        console.log('Firebase: Authenticated as', currentUserId);
        return true;
    } catch (error) {
        console.error('Firebase: Authentication failed', error);
        return false;
    }
}

/**
 * Sign in with custom token from server
 * @param {string} token Custom auth token
 */
async function signInWithCustomToken(token) {
    if (!firebaseAuth) {
        console.warn('Firebase: Auth not initialized');
        return false;
    }
    
    try {
        const result = await firebaseAuth.signInWithCustomToken(token);
        currentUserId = result.user.uid;
        console.log('Firebase: Authenticated with custom token as', currentUserId);
        return true;
    } catch (error) {
        console.error('Firebase: Custom token authentication failed', error);
        return false;
    }
}

/**
 * Sign out from Firebase
 */
async function signOutFirebase() {
    if (firebaseAuth) {
        await firebaseAuth.signOut();
        currentUserId = null;
        disconnectFirebase();
        console.log('Firebase: Signed out');
    }
}

/**
 * Check if Firebase is initialized and ready
 */
function isFirebaseReady() {
    return firebaseApp !== null && firestoreDb !== null;
}

// ============================================
// REAL-TIME NOTIFICATIONS (Firestore)
// ============================================

/**
 * Start listening for real-time notifications via Firestore
 * @param {number|string} userId Current user ID
 * @param {Function} callback Called with (notifications, totalUnread)
 */
function startNotificationListener(userId, callback) {
    if (!firestoreDb) {
        console.warn('Firebase: Firestore not initialized');
        return;
    }
    
    currentUserId = userId;
    notificationCallback = callback;
    
    // Listen to user-specific notifications
    const userNotifRef = firestoreDb.collection('users').doc(String(userId)).collection('notifications');
    const userUnsubscribe = userNotifRef
        .where('read', '==', false)
        .orderBy('created_at', 'desc')
        .onSnapshot((snapshot) => {
            const notifications = [];
            snapshot.docChanges().forEach((change) => {
                if (change.type === 'added') {
                    const data = change.doc.data();
                    data.id = change.doc.id;
                    notifications.push(data);
                    showNotificationToast(data);
                }
            });
            if (callback && notifications.length > 0) {
                callback(notifications, snapshot.size);
            }
        }, (error) => {
            console.error('Firebase: User notification listener error', error);
        });
    
    activeUnsubscribes.push(userUnsubscribe);
    
    // Listen to global/broadcast notifications
    const globalNotifRef = firestoreDb.collection('notifications');
    const globalUnsubscribe = globalNotifRef
        .where('user_id', '==', 0)
        .where('read', '==', false)
        .orderBy('created_at', 'desc')
        .onSnapshot((snapshot) => {
            const notifications = [];
            snapshot.docChanges().forEach((change) => {
                if (change.type === 'added') {
                    const data = change.doc.data();
                    data.id = change.doc.id;
                    notifications.push(data);
                    showNotificationToast(data);
                }
            });
            if (callback && notifications.length > 0) {
                callback(notifications, snapshot.size);
            }
        }, (error) => {
            console.error('Firebase: Global notification listener error', error);
        });
    
    activeUnsubscribes.push(globalUnsubscribe);
    
    console.log('Firebase: Notification listeners started for user', userId);
}

/**
 * Mark notification as read in Firestore
 * @param {string} notificationId Document ID
 * @param {boolean} isGlobal Whether it's a global notification
 */
async function markNotificationRead(notificationId, isGlobal = false) {
    if (!firestoreDb || !currentUserId) return false;
    
    try {
        if (isGlobal) {
            await firestoreDb.collection('notifications').doc(notificationId).update({
                read: true,
                read_at: firebase.firestore.FieldValue.serverTimestamp()
            });
        } else {
            await firestoreDb.collection('users').doc(String(currentUserId)).collection('notifications').doc(notificationId).update({
                read: true,
                read_at: firebase.firestore.FieldValue.serverTimestamp()
            });
        }
        return true;
    } catch (error) {
        console.error('Firebase: Failed to mark notification read', error);
        return false;
    }
}

/**
 * Send a notification via Firestore
 * @param {Object} notification Notification data
 */
async function sendNotification(notification) {
    if (!firestoreDb) return false;
    
    try {
        const notifData = {
            title: notification.title || 'TEM Notification',
            message: notification.message || '',
            type: notification.type || 'info',
            user_id: notification.userId || 0,
            action_url: notification.actionUrl || null,
            read: false,
            created_at: firebase.firestore.FieldValue.serverTimestamp()
        };
        
        if (notification.userId && notification.userId > 0) {
            // User-specific notification
            await firestoreDb.collection('users').doc(String(notification.userId)).collection('notifications').add(notifData);
        } else {
            // Global/broadcast notification
            await firestoreDb.collection('notifications').add(notifData);
        }
        
        return true;
    } catch (error) {
        console.error('Firebase: Failed to send notification', error);
        return false;
    }
}

// ============================================
// GPS OFFICER TRACKING (Firestore)
// ============================================

let officerLocationUnsubscribe = null;

/**
 * Start listening for officer location updates via Firestore
 * @param {Function} callback Called with array of officer locations
 */
function startOfficerLocationListener(callback) {
    if (!firestoreDb) {
        console.warn('Firebase: Firestore not initialized');
        return;
    }
    
    const cutoff = new Date(Date.now() - 5 * 60 * 1000); // 5 minutes ago
    
    const ref = firestoreDb.collection('officer_locations')
        .where('status', '==', 'online')
        .where('timestamp', '>', cutoff);
    
    officerLocationUnsubscribe = ref.onSnapshot((snapshot) => {
        const officers = [];
        snapshot.forEach((doc) => {
            const location = doc.data();
            location.id = doc.id;
            officers.push(location);
        });
        callback(officers);
    }, (error) => {
        console.error('Firebase: Officer location listener error', error);
    });
    
    activeUnsubscribes.push(officerLocationUnsubscribe);
    console.log('Firebase: Officer location listener started');
}

/**
 * Stop officer location listener
 */
function stopOfficerLocationListener() {
    if (officerLocationUnsubscribe) {
        officerLocationUnsubscribe();
        officerLocationUnsubscribe = null;
        console.log('Firebase: Officer location listener stopped');
    }
}

/**
 * Update current officer's location in Firestore
 * @param {number} lat Latitude
 * @param {number} lng Longitude
 * @param {string} status Status (online, offline, break)
 */
async function updateOfficerLocation(lat, lng, status = 'online') {
    if (!firestoreDb || !currentUserId) {
        // Fallback: use server API
        return updateOfficerLocationViaApi(lat, lng, status);
    }
    
    try {
        await firestoreDb.collection('officer_locations').doc(String(currentUserId)).set({
            user_id: currentUserId,
            latitude: lat,
            longitude: lng,
            status: status,
            accuracy: 0,
            timestamp: new Date(),
            updated_at: firebase.firestore.FieldValue.serverTimestamp()
        });
        return true;
    } catch (error) {
        console.error('Firebase: Failed to update location', error);
        return updateOfficerLocationViaApi(lat, lng, status);
    }
}

/**
 * Fallback: Update location via server API
 */
async function updateOfficerLocationViaApi(lat, lng, status) {
    try {
        const response = await fetch('/modules/map/api_location.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                latitude: lat,
                longitude: lng,
                status: status
            })
        });
        
        const data = await response.json();
        return data.success;
    } catch (error) {
        console.error('Failed to update officer location via API:', error);
        return false;
    }
}

/**
 * Start automatic GPS tracking for current officer
 * @param {number} intervalMs Update interval in milliseconds (default: 30 seconds)
 */
function startGeoTracking(intervalMs = 30000) {
    if (!navigator.geolocation) {
        console.warn('Geolocation not supported by browser');
        return false;
    }
    
    geoWatchId = navigator.geolocation.watchPosition(
        (position) => {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            updateOfficerLocation(lat, lng, 'online');
        },
        (error) => {
            console.error('Geolocation error:', error);
        },
        {
            enableHighAccuracy: true,
            maximumAge: intervalMs,
            timeout: 10000
        }
    );
    
    console.log('Geo tracking started (interval: ' + intervalMs + 'ms)');
    return true;
}

/**
 * Stop GPS tracking
 */
function stopGeoTracking() {
    if (geoWatchId !== null) {
        navigator.geolocation.clearWatch(geoWatchId);
        geoWatchId = null;
        console.log('Geo tracking stopped');
    }
}

// ============================================
// CITATION REAL-TIME UPDATES (Firestore)
// ============================================

let citationUnsubscribe = null;

/**
 * Listen for citation status updates via Firestore
 * @param {Function} callback Called when citation changes
 */
function startCitationListener(callback) {
    if (!firestoreDb) return;
    
    const ref = firestoreDb.collection('citations').orderBy('created_at', 'desc');
    
    citationUnsubscribe = ref.onSnapshot((snapshot) => {
        snapshot.docChanges().forEach((change) => {
            if (change.type === 'modified') {
                const citation = change.doc.data();
                citation.id = change.doc.id;
                callback(citation);
            }
        });
    }, (error) => {
        console.error('Firebase: Citation listener error', error);
    });
    
    activeUnsubscribes.push(citationUnsubscribe);
    console.log('Firebase: Citation listener started');
}

/**
 * Stop citation listener
 */
function stopCitationListener() {
    if (citationUnsubscribe) {
        citationUnsubscribe();
        citationUnsubscribe = null;
        console.log('Firebase: Citation listener stopped');
    }
}

/**
 * Sync a citation to Firestore
 * @param {Object} citation Citation data
 */
async function syncCitationToFirestore(citation) {
    if (!firestoreDb) return false;
    
    try {
        const docId = String(citation.id || citation.citation_id);
        await firestoreDb.collection('citations').doc(docId).set({
            citation_id: citation.citation_id || citation.id,
            driver_id: citation.driver_id || null,
            vehicle_id: citation.vehicle_id || null,
            violation_id: citation.violation_id || null,
            officer_id: citation.officer_id || null,
            status: citation.status || 'pending',
            citation_number: citation.citation_number || '',
            location: citation.location || '',
            notes: citation.notes || '',
            created_at: citation.created_at ? new Date(citation.created_at) : firebase.firestore.FieldValue.serverTimestamp(),
            updated_at: firebase.firestore.FieldValue.serverTimestamp()
        }, { merge: true });
        return true;
    } catch (error) {
        console.error('Firebase: Failed to sync citation', error);
        return false;
    }
}

// ============================================
// NOTIFICATION TOAST DISPLAY
// ============================================

/**
 * Show notification toast
 * @param {Object} notification Notification data
 */
function showNotificationToast(notification) {
    // Use TEM Toast utility if available
    if (typeof Toast !== 'undefined') {
        Toast.info(notification.message || notification.title || 'New Notification', {
            title: notification.title || 'TEM Notification',
            duration: 5000
        });
        return;
    }
    
    // Fallback: simple toast
    let container = document.getElementById('firebase-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'firebase-toast-container';
        container.style.cssText = 'position:fixed;top:80px;right:20px;z-index:9999;max-width:350px;';
        document.body.appendChild(container);
    }
    
    const toast = document.createElement('div');
    const type = notification.type || 'info';
    toast.className = 'alert alert-' + type + ' shadow-sm mb-2';
    toast.style.cssText = 'cursor:pointer;animation:firebaseSlideIn 0.3s ease;';
    toast.innerHTML = `
        <strong>${escapeHtml(notification.title || 'Notification')}</strong>
        <div class="small">${escapeHtml(notification.message || '')}</div>
    `;
    
    if (notification.action_url) {
        toast.addEventListener('click', () => {
            window.location.href = notification.action_url;
        });
    }
    
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s';
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

// ============================================
// UTILITY FUNCTIONS
// ============================================

/**
 * Get Firestore database reference
 */
function getFirestoreDb() {
    return firestoreDb;
}

/**
 * Get Firebase auth instance
 */
function getFirebaseAuth() {
    return firebaseAuth;
}

/**
 * Get Firebase storage instance
 */
function getFirebaseStorage() {
    return firebaseStorage;
}

/**
 * Get current authenticated user ID
 */
function getCurrentUserId() {
    return currentUserId;
}

/**
 * Get server timestamp
 */
function getServerTimestamp() {
    return firebase.firestore.FieldValue.serverTimestamp();
}

/**
 * Disconnect all Firebase listeners
 */
function disconnectFirebase() {
    stopOfficerLocationListener();
    stopCitationListener();
    stopGeoTracking();
    
    // Unsubscribe all active listeners
    activeUnsubscribes.forEach((unsubscribe) => {
        if (typeof unsubscribe === 'function') {
            unsubscribe();
        }
    });
    activeUnsubscribes = [];
    
    console.log('Firebase: All listeners disconnected');
}

// Add CSS animation for fallback toasts
(function() {
    const style = document.createElement('style');
    style.textContent = `
        @keyframes firebaseSlideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
})();

// Auto-initialize if Firebase SDK is loaded
document.addEventListener('DOMContentLoaded', function() {
    if (typeof firebase !== 'undefined' && !firebaseApp) {
        // Only auto-init if no server-side config is provided
        if (!window.temFirebaseConfig) {
            initFirebaseClient();
        }
    }
});