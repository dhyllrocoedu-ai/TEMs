<?php
/**
 * TEM Cache & Performance Helper - Phase 3
 * 
 * Features:
 * - File-based query caching
 * - Output buffering helpers
 * - Asset versioning
 * - Lazy loading helpers
 * - Performance monitoring
 */

// ─── Cache Manager ───

class CacheManager {
    private static $instance = null;
    private $cacheDir;
    private $defaultTTL;
    private $enabled;
    
    private function __construct() {
        $this->cacheDir = __DIR__ . '/../cache/';
        $this->defaultTTL = 3600; // 1 hour
        $this->enabled = true;
        
        // Create cache directory if it doesn't exist
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
        
        // Create .htaccess to prevent direct access
        $htaccess = $this->cacheDir . '.htaccess';
        if (!file_exists($htaccess)) {
            @file_put_contents($htaccess, "Deny from all");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get cached value
     * 
     * @param string $key Cache key
     * @param mixed $default Default value if not found
     * @return mixed
     */
    public function get($key, $default = null) {
        if (!$this->enabled) return $default;
        
        $file = $this->getCacheFile($key);
        
        if (!file_exists($file)) {
            return $default;
        }
        
        $data = @file_get_contents($file);
        if ($data === false) {
            return $default;
        }
        
        $cached = @unserialize($data);
        if ($cached === false) {
            return $default;
        }
        
        // Check expiration
        if ($cached['expires'] !== 0 && time() > $cached['expires']) {
            $this->delete($key);
            return $default;
        }
        
        return $cached['data'];
    }
    
    /**
     * Set cache value
     * 
     * @param string $key Cache key
     * @param mixed $value Value to cache
     * @param int $ttl Time to live in seconds (0 = never expire)
     * @return bool
     */
    public function set($key, $value, $ttl = null) {
        if (!$this->enabled) return false;
        
        $ttl = $ttl ?? $this->defaultTTL;
        $expires = $ttl === 0 ? 0 : time() + $ttl;
        
        $data = serialize([
            'data' => $value,
            'expires' => $expires,
            'created' => time()
        ]);
        
        $file = $this->getCacheFile($key);
        return @file_put_contents($file, $data, LOCK_EX) !== false;
    }
    
    /**
     * Delete cache entry
     */
    public function delete($key) {
        $file = $this->getCacheFile($key);
        if (file_exists($file)) {
            @unlink($file);
        }
    }
    
    /**
     * Check if cache entry exists and is valid
     */
    public function has($key) {
        if (!$this->enabled) return false;
        
        $file = $this->getCacheFile($key);
        if (!file_exists($file)) return false;
        
        $data = @unserialize(@file_get_contents($file));
        if ($data === false) return false;
        
        return $data['expires'] === 0 || time() <= $data['expires'];
    }
    
    /**
     * Remember - get from cache or execute callback and cache result
     */
    public function remember($key, $callback, $ttl = null) {
        $value = $this->get($key);
        if ($value !== null) {
            return $value;
        }
        
        $value = $callback();
        $this->set($key, $value, $ttl);
        return $value;
    }
    
    /**
     * Clear all cache or by prefix
     */
    public function clear($prefix = '') {
        $files = glob($this->cacheDir . $prefix . '*');
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
    
    /**
     * Get cache statistics
     */
    public function getStats() {
        $files = glob($this->cacheDir . '*');
        $stats = [
            'total_files' => 0,
            'total_size' => 0,
            'expired' => 0,
            'valid' => 0
        ];
        
        foreach ($files as $file) {
            if (!is_file($file) || basename($file) === '.htaccess') continue;
            
            $stats['total_files']++;
            $stats['total_size'] += filesize($file);
            
            $data = @unserialize(@file_get_contents($file));
            if ($data && $data['expires'] !== 0 && time() > $data['expires']) {
                $stats['expired']++;
            } else {
                $stats['valid']++;
            }
        }
        
        return $stats;
    }
    
    /**
     * Enable/disable caching
     */
    public function setEnabled($enabled) {
        $this->enabled = $enabled;
    }
    
    /**
     * Set default TTL
     */
    public function setDefaultTTL($ttl) {
        $this->defaultTTL = $ttl;
    }
    
    private function getCacheFile($key) {
        // Sanitize key to safe filename
        $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $key);
        $hash = md5($key);
        return $this->cacheDir . $safeKey . '_' . $hash . '.cache';
    }
}

// ─── Database Query Cache ───

/**
 * Cache a database query result
 * 
 * @param string $sql SQL query
 * @param array $params Query parameters
 * @param int $ttl Cache TTL in seconds
 * @return array Query result
 */
function cachedQuery($sql, $params = [], $ttl = 300) {
    global $conn;
    
    $cache = CacheManager::getInstance();
    $cacheKey = 'query_' . md5($sql . serialize($params));
    
    return $cache->remember($cacheKey, function() use ($conn, $sql, $params) {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return [];
        }
        
        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) $types .= 'i';
                elseif (is_float($param)) $types .= 'd';
                elseif (is_string($param)) $types .= 's';
                else $types .= 'b';
            }
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result) {
            $rows = $result->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $rows;
        }
        
        $stmt->close();
        return [];
    }, $ttl);
}

/**
 * Clear query cache
 */
function clearQueryCache() {
    $cache = CacheManager::getInstance();
    $cache->clear('query_');
}

// ─── Output Buffering ───

/**
 * Start output buffering with compression
 */
function startOutputBuffer() {
    if (!ob_get_level()) {
        ob_start('ob_gzhandler');
    }
}

/**
 * End output buffering and flush
 */
function endOutputBuffer() {
    while (ob_get_level() > 0) {
        ob_end_flush();
    }
}

// ─── Asset Versioning ───

/**
 * Get versioned asset URL for cache busting
 * 
 * @param string $path Asset path relative to base URL
 * @return string Versioned URL
 */
function asset($path) {
    $fullPath = __DIR__ . '/../' . ltrim($path, '/');
    $version = file_exists($fullPath) ? filemtime($fullPath) : time();
    return BASE_URL . '/' . ltrim($path, '/') . '?v=' . $version;
}

/**
 * Get inline file contents (for critical CSS/JS)
 */
function inlineAsset($path) {
    $fullPath = __DIR__ . '/../' . ltrim($path, '/');
    if (file_exists($fullPath)) {
        return file_get_contents($fullPath);
    }
    return '';
}

// ─── Performance Monitoring ───

class PerformanceMonitor {
    private static $timers = [];
    private static $metrics = [];
    private static $startTime;
    
    public static function init() {
        self::$startTime = microtime(true);
    }
    
    /**
     * Start a timer
     */
    public static function startTimer($name) {
        self::$timers[$name] = microtime(true);
    }
    
    /**
     * Stop a timer and record duration
     */
    public static function stopTimer($name) {
        if (isset(self::$timers[$name])) {
            $duration = microtime(true) - self::$timers[$name];
            self::$metrics[$name] = $duration;
            unset(self::$timers[$name]);
            return $duration;
        }
        return 0;
    }
    
    /**
     * Get total execution time
     */
    public static function getTotalTime() {
        return microtime(true) - self::$startTime;
    }
    
    /**
     * Get memory usage
     */
    public static function getMemoryUsage() {
        return [
            'current' => memory_get_usage(),
            'peak' => memory_get_peak_usage(),
            'current_formatted' => formatBytes(memory_get_usage()),
            'peak_formatted' => formatBytes(memory_get_peak_usage())
        ];
    }
    
    /**
     * Get all metrics
     */
    public static function getMetrics() {
        return [
            'total_time' => self::getTotalTime(),
            'timers' => self::$metrics,
            'memory' => self::getMemoryUsage(),
            'queries' => self::$metrics['db_queries'] ?? 0
        ];
    }
    
    /**
     * Output performance bar (for development)
     */
    public static function renderDebugBar() {
        if (!defined('DEBUG_MODE') || !DEBUG_MODE) return '';
        
        $metrics = self::getMetrics();
        $time = round($metrics['total_time'] * 1000, 2);
        $memory = $metrics['memory']['peak_formatted'];
        
        $html = '<div style="position:fixed;bottom:0;left:0;right:0;background:#1a1a2e;color:#eee;padding:8px 16px;font-size:12px;font-family:monospace;z-index:99999;display:flex;gap:20px;align-items:center;">';
        $html .= '<span>⏱ ' . $time . 'ms</span>';
        $html .= '<span>💾 ' . $memory . '</span>';
        
        if (!empty($metrics['timers'])) {
            foreach ($metrics['timers'] as $name => $duration) {
                $html .= '<span>' . htmlspecialchars($name) . ': ' . round($duration * 1000, 2) . 'ms</span>';
            }
        }
        
        $html .= '</div>';
        return $html;
    }
}

// ─── Lazy Loading Helpers ───

/**
 * Lazy load image HTML with placeholder
 */
function lazyImage($src, $alt = '', $class = '', $width = null, $height = null) {
    $placeholder = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"%3E%3Crect fill="%23f0f0f0" width="100" height="100"/%3E%3C/svg%3E';
    
    $attrs = [
        'class="' . htmlspecialchars($class . ' lazy') . '"',
        'data-src="' . htmlspecialchars($src) . '"',
        'src="' . $placeholder . '"',
        'alt="' . htmlspecialchars($alt) . '"',
        'loading="lazy"'
    ];
    
    if ($width) $attrs[] = 'width="' . intval($width) . '"';
    if ($height) $attrs[] = 'height="' . intval($height) . '"';
    
    return '<img ' . implode(' ', $attrs) . '>';
}

/**
 * Lazy load iframe
 */
function lazyIframe($src, $class = '', $title = '') {
    return '<iframe class="' . htmlspecialchars($class) . '" data-src="' . htmlspecialchars($src) . '" loading="lazy" title="' . htmlspecialchars($title) . '"></iframe>';
}

// ─── Database Connection Pool (Simple) ───

class DatabasePool {
    private static $connections = [];
    private static $maxConnections = 5;
    
    public static function getConnection() {
        global $conn;
        
        // For now, just return the global connection
        // In production, implement proper connection pooling
        return $conn;
    }
    
    public static function closeAll() {
        foreach (self::$connections as $connection) {
            if ($connection instanceof mysqli) {
                $connection->close();
            }
        }
        self::$connections = [];
    }
}

// ─── Response Helpers ───

/**
 * Send JSON response with cache headers
 */
function jsonResponse($data, $statusCode = 200, $cacheTTL = 0) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    
    if ($cacheTTL > 0) {
        header("Cache-Control: public, max-age=$cacheTTL");
        header("Expires: " . gmdate('D, d M Y H:i:s', time() + $cacheTTL) . ' GMT');
    } else {
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
    }
    
    echo json_encode($data);
    exit;
}

/**
 * Send cached response if available
 */
function cachedResponse($key, $callback, $ttl = 300) {
    $cache = CacheManager::getInstance();
    
    $response = $cache->get($key);
    if ($response !== null) {
        header('X-Cache: HIT');
        echo $response;
        return;
    }
    
    header('X-Cache: MISS');
    ob_start();
    $callback();
    $output = ob_get_clean();
    
    $cache->set($key, $output, $ttl);
    echo $output;
}

// ─── Initialize Performance Monitor ───
PerformanceMonitor::init();

// ─── Helper function to get cache instance ───
function cache() {
    return CacheManager::getInstance();
}