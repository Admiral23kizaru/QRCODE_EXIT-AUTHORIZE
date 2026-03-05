<?php
/**
 * Network Diagnostic Test File
 * 
 * This file helps diagnose network connectivity issues
 * Access via: http://YOUR_IP:8080/QRCODE_EXIT/debug/network-test.php
 */

// Prevent caching
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Network Diagnostic Test</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 900px;
            margin: 2rem auto;
            padding: 2rem;
            background: #f5f7fa;
        }
        .card {
            background: white;
            padding: 1.5rem;
            border-radius: 0.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        .card h2 {
            margin-top: 0;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 0.5rem;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .label {
            font-weight: 600;
            color: #475569;
        }
        .value {
            color: #1e293b;
            font-family: monospace;
            word-break: break-all;
        }
        .success {
            color: #10b981;
            font-weight: 600;
        }
        .warning {
            color: #f59e0b;
            font-weight: 600;
        }
        .error {
            color: #ef4444;
            font-weight: 600;
        }
        .test-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            cursor: pointer;
            font-size: 1rem;
            margin-top: 1rem;
        }
        .test-btn:hover {
            background: #5568d3;
        }
    </style>
</head>
<body>
    <div class="card">
        <h2>Network Diagnostic Test</h2>
        
        <?php
        // Load security config
        require_once __DIR__ . '/../config/security.php';
        
        // Server Information
        echo '<div class="info-row">';
        echo '<span class="label">Detected Server IP:</span>';
        $server_addr = $_SERVER['SERVER_ADDR'] ?? 'N/A';
        echo '<span class="value">' . htmlspecialchars($server_addr) . '</span>';
        echo '</div>';
        
        echo '<div class="info-row">';
        echo '<span class="label">Local Address:</span>';
        $local_addr = $_SERVER['LOCAL_ADDR'] ?? 'N/A';
        echo '<span class="value">' . htmlspecialchars($local_addr) . '</span>';
        echo '</div>';
        
        echo '<div class="info-row">';
        echo '<span class="label">HTTP Host:</span>';
        $http_host = $_SERVER['HTTP_HOST'] ?? 'N/A';
        echo '<span class="value">' . htmlspecialchars($http_host) . '</span>';
        echo '</div>';
        
        echo '<div class="info-row">';
        echo '<span class="label">Server Name:</span>';
        $server_name = $_SERVER['SERVER_NAME'] ?? 'N/A';
        echo '<span class="value">' . htmlspecialchars($server_name) . '</span>';
        echo '</div>';
        
        echo '<div class="info-row">';
        echo '<span class="label">Request URI:</span>';
        $request_uri = $_SERVER['REQUEST_URI'] ?? 'N/A';
        echo '<span class="value">' . htmlspecialchars($request_uri) . '</span>';
        echo '</div>';
        
        echo '<div class="info-row">';
        echo '<span class="label">Remote Address (Your IP):</span>';
        $remote_addr = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
        echo '<span class="value">' . htmlspecialchars($remote_addr) . '</span>';
        echo '</div>';
        
        // BASE_URL Information
        echo '<div class="info-row">';
        echo '<span class="label">BASE_URL (Configured):</span>';
        echo '<span class="value success">' . htmlspecialchars(BASE_URL) . '</span>';
        echo '</div>';
        
        echo '<div class="info-row">';
        echo '<span class="label">QR_TARGET_URL:</span>';
        echo '<span class="value success">' . htmlspecialchars(QR_TARGET_URL) . '</span>';
        echo '</div>';
        
        // Environment
        echo '<div class="info-row">';
        echo '<span class="label">Environment:</span>';
        echo '<span class="value">' . htmlspecialchars(APP_ENV) . '</span>';
        echo '</div>';
        
        // Port Detection
        echo '<div class="info-row">';
        echo '<span class="label">Server Port:</span>';
        $server_port = $_SERVER['SERVER_PORT'] ?? 'N/A';
        echo '<span class="value">' . htmlspecialchars($server_port) . '</span>';
        echo '</div>';
        
        // Hostname Detection
        echo '<div class="info-row">';
        echo '<span class="label">Hostname:</span>';
        $hostname = gethostname();
        $hostname_ip = $hostname ? gethostbyname($hostname) : 'N/A';
        echo '<span class="value">' . htmlspecialchars($hostname . ' → ' . $hostname_ip) . '</span>';
        echo '</div>';
        
        // Validation Checks
        echo '<h3 style="margin-top: 2rem; color: #333;">Validation Checks</h3>';
        
        // Check if BASE_URL contains localhost
        if (strpos(BASE_URL, 'localhost') !== false || strpos(BASE_URL, '127.0.0.1') !== false) {
            echo '<div class="info-row">';
            echo '<span class="label">QR Code Safety:</span>';
            echo '<span class="value error">❌ BASE_URL contains localhost/127.0.0.1 - QR codes will not work on other devices!</span>';
            echo '</div>';
        } else {
            echo '<div class="info-row">';
            echo '<span class="label">QR Code Safety:</span>';
            echo '<span class="value success">✅ BASE_URL uses LAN IP - QR codes will work</span>';
            echo '</div>';
        }
        
        // Check if IP is valid
        $url_parts = parse_url(BASE_URL);
        $base_ip = $url_parts['host'] ?? '';
        if (filter_var($base_ip, FILTER_VALIDATE_IP)) {
            echo '<div class="info-row">';
            echo '<span class="label">IP Validation:</span>';
            echo '<span class="value success">✅ Valid IP address format</span>';
            echo '</div>';
        } else {
            echo '<div class="info-row">';
            echo '<span class="label">IP Validation:</span>';
            echo '<span class="value error">❌ Invalid IP address format</span>';
            echo '</div>';
        }
        
        // Check port
        if (APP_ENV === 'dev' && strpos(BASE_URL, ':8080') === false) {
            echo '<div class="info-row">';
            echo '<span class="label">Port Configuration:</span>';
            echo '<span class="value warning">⚠️ DEV environment but port 8080 not in URL</span>';
            echo '</div>';
        } else {
            echo '<div class="info-row">';
            echo '<span class="label">Port Configuration:</span>';
            echo '<span class="value success">✅ Port configuration correct</span>';
            echo '</div>';
        }
        ?>
        
        <h3 style="margin-top: 2rem; color: #333;">Quick Links</h3>
        <div style="margin-top: 1rem;">
            <a href="<?php echo BASE_URL; ?>/scan/kiosk-display.php" target="_blank" class="test-btn" style="text-decoration: none; display: inline-block; margin-right: 1rem;">
                Test Kiosk Display
            </a>
            <a href="<?php echo BASE_URL; ?>/scan/scan-exit.php" target="_blank" class="test-btn" style="text-decoration: none; display: inline-block; margin-right: 1rem;">
                Test Scan Exit
            </a>
            <a href="<?php echo BASE_URL; ?>/auth/login.php" target="_blank" class="test-btn" style="text-decoration: none; display: inline-block;">
                Test Login
            </a>
        </div>
        
        <h3 style="margin-top: 2rem; color: #333;">Network Interface Information</h3>
        <?php
        // Try to get network interfaces (Windows)
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $output = [];
            exec('ipconfig', $output);
            echo '<pre style="background: #f8fafc; padding: 1rem; border-radius: 0.5rem; overflow-x: auto; font-size: 0.85rem;">';
            echo htmlspecialchars(implode("\n", $output));
            echo '</pre>';
        } else {
            // Linux/Unix
            $output = [];
            exec('ifconfig 2>/dev/null || ip addr 2>/dev/null', $output);
            echo '<pre style="background: #f8fafc; padding: 1rem; border-radius: 0.5rem; overflow-x: auto; font-size: 0.85rem;">';
            echo htmlspecialchars(implode("\n", $output));
            echo '</pre>';
        }
        ?>
    </div>
    
    <div class="card">
        <h2>Diagnostic Checklist</h2>
        <ul style="line-height: 2;">
            <li>✅ Apache should be running on port 8080</li>
            <li>✅ Firewall should allow port 8080</li>
            <li>✅ BASE_URL should match your actual IPv4 address</li>
            <li>✅ QR codes should use LAN IP, not localhost</li>
            <li>✅ Project should be in htdocs/www root</li>
            <li>✅ Network adapter should have active connection</li>
        </ul>
    </div>
</body>
</html>

