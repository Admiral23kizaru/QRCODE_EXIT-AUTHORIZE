<?php
// scan/scan-return.php
// Return QR Scanner - Session-based validation
require_once __DIR__ . '/../app/QRValidator.php';
require_once __DIR__ . '/../app/AuthService.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

// Start session for validation
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}

$message = '';
$success = false;
$audioFile = null;

// Handle return validation (QR-only, no code input needed)
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['validate'])) {
    $user = AuthService::user();
    if ($user && isset($user['email'])) {
        $validator = new QRValidator($pdo);
        $result = $validator->validateReturn($user['email']);
        $message = $result['message'];
        $success = $result['success'];
        $audioFile = $success ? 'approved.mp3' : 'not_approved.mp3';
    } else {
        $message = 'Please log in first.';
        $audioFile = 'not_approved.mp3';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return QR Scanner</title>
    <link rel="stylesheet" href="../assets/style.css?v=1.1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f0f2f5;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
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
    </style>
</head>
<body>
    <div class="kiosk-container">
        <?php if ($success): ?>
            <div style="animation: popIn 0.5s ease;">
                <i class="fas fa-check-circle" style="font-size: 6rem; color: var(--success-color); margin-bottom: 1rem;"></i>
                <h1 style="color: var(--success-color); margin-bottom: 1rem; font-size: 2.5rem;">Return Recorded</h1>
                <p style="font-size: 1.2rem; color: #374151;"><?php echo htmlspecialchars($message); ?></p>
                <div style="margin-top: 3rem;">
                    <p style="color: #6b7280;">Auto-resetting in 5 seconds...</p>
                </div>
                <?php if ($audioFile): ?>
                <audio id="returnAudio" autoplay>
                    <source src="../audio/<?php echo htmlspecialchars($audioFile); ?>" type="audio/mpeg">
                </audio>
                <script>
                    document.getElementById('returnAudio').play().catch(e => console.log('Audio play failed:', e));
                    setTimeout(() => { window.location.href = 'scan-return.php'; }, 5000);
                </script>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <h1 style="margin-bottom: 2rem; color: var(--text-color); font-size: 2.5rem;">
                <i class="fas fa-door-open"></i> Return Scanner
            </h1>
            <?php if ($message): ?>
                <div class="alert error" style="margin-bottom: 2rem; font-size: 1.1rem;">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($message); ?>
                </div>
                <?php if ($audioFile): ?>
                <audio id="returnAudio" autoplay>
                    <source src="../audio/<?php echo htmlspecialchars($audioFile); ?>" type="audio/mpeg">
                </audio>
                <script>
                    document.getElementById('returnAudio').play().catch(e => console.log('Audio play failed:', e));
                </script>
                <?php endif; ?>
            <?php else: ?>
                <p style="color: #6b7280; margin-bottom: 2rem;">Scan QR code to record your return.</p>
            <?php endif; ?>
            <form method="POST" action="scan-return.php">
                <button type="submit" class="btn-primary" style="width: 100%; padding: 1.5rem; font-size: 1.3rem;">
                    <i class="fas fa-check"></i> Validate Return
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

