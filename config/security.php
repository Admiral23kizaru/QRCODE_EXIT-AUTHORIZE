<?php
// config/security.php

// 1. ENVIRONMENT CONFIGURATION
define('APP_ENV', 'dev'); // 'dev' (8080) | 'prod' (80)

// 2. CENTRALIZED IP & PORT HANDLING - AUTO-DETECT SERVER IP
$base_path = '/QRCODE_EXIT'; // Keep existing path structure

// Auto-detect server IP address
// Priority: SERVER_ADDR (most reliable) > LOCAL_ADDR > fallback to 127.0.0.1
$detected_ip = '127.0.0.1'; // Default fallback

if (isset($_SERVER['SERVER_ADDR']) && !empty($_SERVER['SERVER_ADDR'])) {
    $detected_ip = $_SERVER['SERVER_ADDR'];
} elseif (isset($_SERVER['LOCAL_ADDR']) && !empty($_SERVER['LOCAL_ADDR'])) {
    $detected_ip = $_SERVER['LOCAL_ADDR'];
} elseif (isset($_SERVER['HTTP_HOST'])) {
    // Fallback: Extract IP from HTTP_HOST if available
    $host = $_SERVER['HTTP_HOST'];
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $detected_ip = $host;
    }
}

// Filter out localhost/loopback addresses - prefer LAN IP
// If detected IP is localhost, try to get actual LAN IP
if ($detected_ip === '127.0.0.1' || $detected_ip === '::1' || $detected_ip === 'localhost') {
    // Try to detect actual network IP
    $hostname = gethostname();
    if ($hostname) {
        $host_ip = gethostbyname($hostname);
        if ($host_ip && $host_ip !== $hostname && filter_var($host_ip, FILTER_VALIDATE_IP)) {
            $detected_ip = $host_ip;
        }
    }
}

// Ensure we have a valid IP, fallback to 127.0.0.1 if all else fails
if (!filter_var($detected_ip, FILTER_VALIDATE_IP)) {
    $detected_ip = '127.0.0.1';
}

// Build BASE_URL with detected IP
$port = (APP_ENV === 'dev') ? 'localhost:8080' : '';
define('BASE_URL', 'http://' . $detected_ip . $port . $base_path);

// QR TARGET (FIXED) - Points to scan-exit.php (which redirects to form)
// Using scan-exit.php for QR code since it's confirmed working
define('QR_TARGET_URL', BASE_URL . '/scan/scan-exit.php');

// Rate Limit Settings
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION_SECONDS', 300); // 5 minutes

// Session Security
define('SESSION_LIFETIME', 3600); // 1 hour

// CSRF Settings
define('CSRF_TOKEN_LIFETIME', 1800); // 30 minutes

// Password Requirement (if implementing signup/reset)
define('MIN_PASSWORD_LENGTH', 8);

// Debug Mode - Ensure this is false in PRODUCTION
define('DEBUG_MODE', false);
if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// 7. LAN ACCESS ENFORCEMENT (OPTIONAL - COMMENTED OUT TO FIX 403 ERROR)
// Uncomment this section if you want to restrict access to LAN only
/*
if (isset($_SERVER['REMOTE_ADDR'])) {
    $remote_ip = $_SERVER['REMOTE_ADDR'];
    $is_lan = false;

    // Check 10.0.0.0/8
    if (strpos($remote_ip, '10.') === 0) {
        $is_lan = true;
    }
    // Check 192.168.0.0/16
    elseif (strpos($remote_ip, '192.168.') === 0) {
        $is_lan = true;
    }
    // Check 172.16.0.0/12 - 172.31.0.0/12
    elseif (strpos($remote_ip, '172.') === 0) {
        $parts = explode('.', $remote_ip);
        if (isset($parts[1]) && intval($parts[1]) >= 16 && intval($parts[1]) <= 31) {
            $is_lan = true;
        }
    }
    // Allow localhost/127.0.0.1
    elseif ($remote_ip === '127.0.0.1' || $remote_ip === '::1') {
        $is_lan = true;
    }

    // Block if not LAN
    if (!$is_lan) {
        // Log the rejection without leaking info to user
        error_log("SECURITY: Blocked non-LAN connection attempt from " . $remote_ip);
        header("HTTP/1.1 403 Forbidden");
        exit;
    }
}
*/
// 8. CENTRALIZED AUTH CHECK (MIDDLEWARE)
// Automatically enforces access control on every file that includes security.php
if (php_sapi_name() !== 'cli') { // Don't block CLI scripts
    require_once __DIR__ . '/../app/Middleware.php';
    Middleware::enforceAccessControl();
}
?>