<?php
// scan/kiosk-display.php
// MERGED: QR Display + Exit Form in One Page
// PASSIVE DISPLAY: Shows QR code, then form when accessed via scan
require_once __DIR__ . '/../app/QRValidator.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

// Use BASE_URL constant (MANDATORY - NO localhost, NO dynamic URLs)
$targetUrl = QR_TARGET_URL;

// Check if this is a form submission (POST) or form display (GET with ?form=1)
$showForm = isset($_GET['form']) || $_SERVER['REQUEST_METHOD'] === 'POST';
$message = '';
$success = false;
$audioFile = null;

// Handle form submission (NEW: Session-based, no code needed)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Start session for validation
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['email'])) {
        $message = "Please log in first.";
        $audioFile = 'not_approved.mp3';
    } else {
        $email = $_SESSION['email'];
        $validator = new QRValidator($pdo);
        // NEW: No code needed, just email from session
        $result = $validator->validateExit($email, '');
        $message = $result['message'];
        $success = $result['success'];
        // Set audio file based on final server decision
        $audioFile = $success ? 'approved.mp3' : 'not_approved.mp3';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $showForm ? 'Exit Kiosk' : 'Gate Exit QR'; ?></title>
    <link rel="stylesheet" href="../assets/style.css?v=1.1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- QR Code Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body {
            background-color: <?php echo $showForm ? '#f0f2f5' : '#111827'; ?>;
            color: <?php echo $showForm ? '#1f2937' : 'white'; ?>;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            <?php if (!$showForm): ?>
            overflow: hidden;
            <?php endif; ?>
        }

        .signage-container {
            text-align: center;
            background: white;
            color: #1f2937;
            padding: 4rem;
            border-radius: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            max-width: 90vw;
        }

        .kiosk-container {
            max-width: 500px;
            margin: 5vh auto;
            padding: 2rem;
            background: white;
            border-radius: 1rem;
            box-shadow: var(--shadow-xl);
            text-align: center;
        }

        h1 {
            font-size: 4rem;
            margin: 0 0 2rem 0;
            font-weight: 800;
            letter-spacing: -0.05em;
        }

        #qrcode {
            display: flex;
            justify-content: center;
            margin: 2rem auto;
            border: 20px solid white;
            /* Quiet zone */
        }

        .instruction {
            font-size: 1.5rem;
            margin-top: 2rem;
            color: #4b5563;
        }

        .url-preview {
            margin-top: 1rem;
            font-family: monospace;
            color: #9ca3af;
            font-size: 0.9rem;
        }

        .full-input {
            width: 100%;
            padding: 1.2rem;
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            text-align: center;
            box-sizing: border-box;
        }

        .full-input:focus {
            border-color: var(--primary-color);
            outline: none;
        }
    </style>
</head>

<body>

    <?php if ($showForm): ?>
        <!-- FORM MODE: Teacher scanned QR, show form -->
        <div class="kiosk-container">

            <?php if ($success): ?>
                <!-- SUCCESS STATE -->
                <div style="animation: popIn 0.5s ease;">
                    <i class="fas fa-check-circle"
                        style="font-size: 6rem; color: var(--success-color); margin-bottom: 1rem;"></i>
                    <h1 style="color: var(--success-color); margin-bottom: 1rem; font-size: 2.5rem;">Exit Approved</h1>
                    <p style="font-size: 1.2rem; color: #374151;"><?php echo htmlspecialchars($message); ?></p>

                    <div style="margin-top: 3rem;">
                        <p style="color: #6b7280;">Auto-resetting in 5 seconds...</p>
                    </div>
                    <?php if ($audioFile): ?>
                    <audio id="exitAudio" autoplay>
                        <source src="../audio/<?php echo htmlspecialchars($audioFile); ?>" type="audio/mpeg">
                        <source src="../audio/<?php echo str_replace('.mp3', '.wav', htmlspecialchars($audioFile)); ?>" type="audio/wav">
                    </audio>
                    <script>
                        // Play audio ONCE after final server decision
                        document.getElementById('exitAudio').play().catch(e => console.log('Audio play failed:', e));
                        setTimeout(() => { window.location.href = 'kiosk-display.php'; }, 5000);
                    </script>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <!-- INPUT STATE -->
                <h1 style="margin-bottom: 2rem; color: var(--text-color); font-size: 2.5rem;"><i class="fas fa-door-open"></i> Exit Kiosk</h1>

                <?php if ($message): ?>
                    <div class="alert error" style="margin-bottom: 2rem; font-size: 1.1rem;">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($message); ?>
                    </div>
                    <?php if ($audioFile): ?>
                    <audio id="exitAudio" autoplay>
                        <source src="../audio/<?php echo htmlspecialchars($audioFile); ?>" type="audio/mpeg">
                        <source src="../audio/<?php echo str_replace('.mp3', '.wav', htmlspecialchars($audioFile)); ?>" type="audio/wav">
                    </audio>
                    <script>
                        // Play audio ONCE after final server decision (failure case)
                        document.getElementById('exitAudio').play().catch(e => console.log('Audio play failed:', e));
                    </script>
                    <?php endif; ?>
                <?php endif; ?>

                <?php
                // Check if user is logged in
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                
                if (!isset($_SESSION['user_id'])) {
                    // Not logged in - show login prompt
                    ?>
                    <div class="alert error" style="margin-bottom: 2rem;">
                        <i class="fas fa-exclamation-triangle"></i> Please log in to scan exit QR.
                    </div>
                    <a href="<?php echo BASE_URL; ?>/auth/login.php" class="btn-primary" style="width: 100%; padding: 1.5rem; font-size: 1.3rem; text-decoration: none; display: block; text-align: center;">
                        <i class="fas fa-sign-in-alt"></i> Go to Login
                    </a>
                    <?php
                } else {
                    // Logged in - show scan button
                    ?>
                    <p style="color: #6b7280; margin-bottom: 2rem;">
                        <i class="fas fa-user"></i> Logged in as: <?php echo htmlspecialchars($_SESSION['username'] ?? $_SESSION['email']); ?>
                    </p>
                    <form method="POST" action="kiosk-display.php" autocomplete="off">
                        <button type="submit" class="btn-primary" style="width: 100%; padding: 1.5rem; font-size: 1.3rem;">
                            <i class="fas fa-check"></i> Scan Exit QR
                        </button>
                    </form>
                    <?php
                }
                ?>

                <p style="margin-top: 2rem; color: #9ca3af; font-size: 0.9rem;">
                    <i class="fas fa-lock"></i> Secure Exit Verification System
                </p>
            <?php endif; ?>

        </div>

    <?php else: ?>
        <!-- QR DISPLAY MODE: Tablet shows QR code -->
        <div class="signage-container">
            <h1><i class="fas fa-qrcode"></i> Scan to Exit</h1>

            <div id="qrcode"></div>

            <div class="instruction">
                <i class="fas fa-camera"></i> Open your phone camera to scan
            </div>

            <div class="url-preview">
                <?php echo htmlspecialchars($targetUrl); ?>
            </div>
        </div>

        <script>
            // Generate QR Code pointing to scan-exit.php
            // URL must be complete with http:// protocol for QR scanners
            // CRITICAL: Use PHP to output URL directly to avoid JavaScript encoding issues
            var qrUrl = <?php echo json_encode($targetUrl, JSON_UNESCAPED_SLASHES); ?>;
            
            // Ensure URL is properly formatted
            qrUrl = qrUrl.trim();
            
            // Validate URL format
            if (!qrUrl.startsWith('http://') && !qrUrl.startsWith('https://')) {
                console.error("Invalid URL format:", qrUrl);
                qrUrl = 'http://' + qrUrl;
            }
            
            console.log("QR Code URL:", qrUrl);
            console.log("URL Length:", qrUrl.length);
            console.log("URL Valid:", qrUrl.match(/^https?:\/\/.+/));
            
            // Generate QR code - ensure library is loaded
            if (typeof QRCode === 'undefined') {
                console.error("QRCode library not loaded!");
                document.getElementById("qrcode").innerHTML = '<p style="color:red;">QR Code library failed to load. Check internet connection.</p>';
            } else {
                try {
                    // Clear any existing QR code
                    document.getElementById("qrcode").innerHTML = '';
                    
                    // Generate QR code with proper encoding
                    new QRCode(document.getElementById("qrcode"), {
                        text: qrUrl,
                        width: 400,
                        height: 400,
                        colorDark: "#000000",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.H
                    });
                    
                    // Verify QR code was generated
                    setTimeout(function() {
                        var qrImg = document.querySelector('#qrcode img, #qrcode canvas');
                        if (qrImg) {
                            console.log("✅ QR Code generated successfully");
                            console.log("QR Code element:", qrImg);
                        } else {
                            console.error("❌ QR Code generation failed - no image/canvas found");
                        }
                    }, 500);
                } catch (e) {
                    console.error("QR Code generation error:", e);
                    document.getElementById("qrcode").innerHTML = '<p style="color:red;">Error generating QR code: ' + e.message + '</p>';
                }
            }
        </script>
    <?php endif; ?>

</body>

</html>
