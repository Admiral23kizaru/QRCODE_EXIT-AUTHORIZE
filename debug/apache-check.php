<?php
/**
 * Apache Configuration Checker
 * This file helps diagnose Apache port and network issues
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
    <title>Apache Configuration Check</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 1000px;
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
        .code-block {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 0.5rem;
            border-left: 4px solid #667eea;
            margin: 1rem 0;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            overflow-x: auto;
        }
        .step {
            background: #f0f9ff;
            padding: 1rem;
            border-radius: 0.5rem;
            margin: 1rem 0;
            border-left: 4px solid #3b82f6;
        }
        .step h3 {
            margin-top: 0;
            color: #1e40af;
        }
    </style>
</head>
<body>
    <div class="card">
        <h2>Apache Port & Network Diagnostic</h2>
        
        <?php
        // Check if Apache is accessible
        $server_port = $_SERVER['SERVER_PORT'] ?? 'N/A';
        $server_addr = $_SERVER['SERVER_ADDR'] ?? 'N/A';
        $http_host = $_SERVER['HTTP_HOST'] ?? 'N/A';
        
        echo '<div class="info-row">';
        echo '<span class="label">Server Port (Current Request):</span>';
        echo '<span class="value">' . htmlspecialchars($server_port) . '</span>';
        echo '</div>';
        
        echo '<div class="info-row">';
        echo '<span class="label">Server Address:</span>';
        echo '<span class="value">' . htmlspecialchars($server_addr) . '</span>';
        echo '</div>';
        
        echo '<div class="info-row">';
        echo '<span class="label">HTTP Host:</span>';
        echo '<span class="value">' . htmlspecialchars($http_host) . '</span>';
        echo '</div>';
        
        // Check if port 8080 is expected
        if ($server_port != '8080') {
            echo '<div class="info-row">';
            echo '<span class="label">Port Status:</span>';
            echo '<span class="value error">⚠️ You are accessing on port ' . $server_port . ', but system expects 8080</span>';
            echo '</div>';
        } else {
            echo '<div class="info-row">';
            echo '<span class="label">Port Status:</span>';
            echo '<span class="value success">✅ Correct port (8080)</span>';
            echo '</div>';
        }
        
        // Check if server is listening on all interfaces
        if ($server_addr === '127.0.0.1' || $server_addr === '::1') {
            echo '<div class="info-row">';
            echo '<span class="label">Network Binding:</span>';
            echo '<span class="value error">❌ Apache is only listening on localhost - cannot be accessed from network!</span>';
            echo '</div>';
        } else {
            echo '<div class="info-row">';
            echo '<span class="label">Network Binding:</span>';
            echo '<span class="value success">✅ Apache is accessible from network</span>';
            echo '</div>';
        }
        ?>
    </div>
    
    <div class="card">
        <h2>🔧 Fix Actions Required</h2>
        
        <div class="step">
            <h3>Step 1: Check Apache Configuration File</h3>
            <p><strong>File Location:</strong> <code>C:\xampp\apache\conf\httpd.conf</code></p>
            <p><strong>What to check:</strong></p>
            <div class="code-block">
# Find these lines in httpd.conf:
Listen 80

# Change to:
Listen 0.0.0.0:8080

# OR if you want to keep port 80, add:
Listen 0.0.0.0:8080
            </div>
            <p><strong>Important:</strong> Use <code>0.0.0.0</code> (all interfaces) NOT <code>127.0.0.1</code> or <code>localhost</code></p>
        </div>
        
        <div class="step">
            <h3>Step 2: Check Virtual Host Configuration</h3>
            <p><strong>File Location:</strong> <code>C:\xampp\apache\conf\extra\httpd-vhosts.conf</code></p>
            <p><strong>What to add/check:</strong></p>
            <div class="code-block">
&lt;VirtualHost *:8080&gt;
    ServerName localhost
    DocumentRoot "C:/xampp/htdocs"
    &lt;Directory "C:/xampp/htdocs"&gt;
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    &lt;/Directory&gt;
&lt;/VirtualHost&gt;
            </div>
        </div>
        
        <div class="step">
            <h3>Step 3: Check Windows Firewall</h3>
            <p><strong>Action:</strong> Allow Apache through Windows Firewall</p>
            <div class="code-block">
1. Open Windows Defender Firewall
2. Click "Advanced settings"
3. Click "Inbound Rules" → "New Rule"
4. Select "Port" → Next
5. Select "TCP" and enter "8080" → Next
6. Select "Allow the connection" → Next
7. Check all profiles → Next
8. Name it "Apache Port 8080" → Finish
            </div>
        </div>
        
        <div class="step">
            <h3>Step 4: Verify Apache is Running</h3>
            <p><strong>Check in XAMPP Control Panel:</strong></p>
            <ul>
                <li>Apache should show "Running" status</li>
                <li>Port should show "80, 8080" or just "8080"</li>
            </ul>
            <p><strong>Or check via command:</strong></p>
            <div class="code-block">
netstat -an | findstr :8080
            </div>
            <p>Should show: <code>0.0.0.0:8080</code> or <code>:::8080</code></p>
        </div>
        
        <div class="step">
            <h3>Step 5: Restart Apache</h3>
            <p>After making changes:</p>
            <ol>
                <li>Stop Apache in XAMPP Control Panel</li>
                <li>Wait 5 seconds</li>
                <li>Start Apache again</li>
                <li>Check for errors in the log</li>
            </ol>
        </div>
    </div>
    
    <div class="card">
        <h2>📋 Quick Diagnostic Commands</h2>
        <p>Run these in Command Prompt (as Administrator):</p>
        
        <div class="code-block">
# Check if port 8080 is listening
netstat -an | findstr :8080

# Check Apache process
tasklist | findstr httpd

# Test connection (should work if Apache is configured correctly)
curl http://10.0.0.45:8080/QRCODE_EXIT/debug/apache-check.php
        </div>
    </div>
    
    <div class="card">
        <h2>🔍 Common Issues & Solutions</h2>
        
        <div class="step">
            <h3>Issue: "This site can't be reached"</h3>
            <p><strong>Possible Causes:</strong></p>
            <ul>
                <li>Apache not listening on 0.0.0.0:8080 (only on 127.0.0.1)</li>
                <li>Firewall blocking port 8080</li>
                <li>Apache not running</li>
                <li>Wrong port in httpd.conf</li>
            </ul>
        </div>
        
        <div class="step">
            <h3>Issue: "Connection refused"</h3>
            <p><strong>Solution:</strong> Apache is not listening on the network interface. Change <code>Listen 127.0.0.1:8080</code> to <code>Listen 0.0.0.0:8080</code></p>
        </div>
        
        <div class="step">
            <h3>Issue: Works on localhost but not from network</h3>
            <p><strong>Solution:</strong> Apache is bound to 127.0.0.1. Must change to 0.0.0.0 to accept network connections.</p>
        </div>
    </div>
    
    <div class="card">
        <h2>✅ Verification Checklist</h2>
        <ul style="line-height: 2;">
            <li>□ Apache httpd.conf has <code>Listen 0.0.0.0:8080</code></li>
            <li>□ Virtual host configured for port 8080</li>
            <li>□ Windows Firewall allows port 8080</li>
            <li>□ Apache is running in XAMPP Control Panel</li>
            <li>□ <code>netstat -an | findstr :8080</code> shows <code>0.0.0.0:8080</code></li>
            <li>□ Can access from mobile device on same network</li>
        </ul>
    </div>
</body>
</html>



