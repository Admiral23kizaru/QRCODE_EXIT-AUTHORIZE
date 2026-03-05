<?php
// scan/test-qr.php
// Test page to verify QR code URL is correct
require_once __DIR__ . '/../config/security.php';

$qrUrl = QR_TARGET_URL;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>QR Code URL Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        .test-box {
            background: #f0f0f0;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .url-display {
            font-family: monospace;
            background: white;
            padding: 10px;
            border: 1px solid #ccc;
            word-break: break-all;
        }
        .test-link {
            display: inline-block;
            margin-top: 10px;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .test-link:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <h1>QR Code URL Test</h1>
    
    <div class="test-box">
        <h2>Expected QR Code URL:</h2>
        <div class="url-display"><?php echo htmlspecialchars($qrUrl); ?></div>
        
        <h3>Test the URL:</h3>
        <a href="<?php echo htmlspecialchars($qrUrl); ?>" class="test-link" target="_blank">
            Click to test URL (should open exit form)
        </a>
    </div>
    
    <div class="test-box">
        <h2>Configuration Check:</h2>
        <ul>
            <li><strong>BASE_URL:</strong> <?php echo BASE_URL; ?></li>
            <li><strong>QR_TARGET_URL:</strong> <?php echo QR_TARGET_URL; ?></li>
            <li><strong>URL Length:</strong> <?php echo strlen($qrUrl); ?> characters</li>
            <li><strong>Starts with http://:</strong> <?php echo (strpos($qrUrl, 'http://') === 0) ? '✅ Yes' : '❌ No'; ?></li>
            <li><strong>Contains localhost:</strong> <?php echo (stripos($qrUrl, 'localhost') !== false) ? '❌ Yes (BAD!)' : '✅ No (Good)'; ?></li>
        </ul>
    </div>
    
    <div class="test-box">
        <h2>Instructions:</h2>
        <ol>
            <li>Copy the URL above</li>
            <li>Paste it in your phone's browser</li>
            <li>If it works, the QR code should work too</li>
            <li>If it doesn't work, check your network connection and server accessibility</li>
        </ol>
    </div>
    
    <div class="test-box">
        <h2>QR Code Preview:</h2>
        <p>Go to <a href="kiosk-display.php">kiosk-display.php</a> to see the actual QR code</p>
    </div>
</body>
</html>

