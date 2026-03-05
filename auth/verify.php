<?php
require_once __DIR__ . '/../app/AuthService.php';
session_start();

$auth = new AuthService($pdo);
$error = '';
$success = '';
$email = $_GET['email'] ?? $_POST['email'] ?? '';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Security validation failed. Please refresh.";
    } else {
        $action = $_POST['action'] ?? 'verify';
        $email = $_POST['email'] ?? '';

        if ($action === 'resend') {
            // RESEND OTP
            // Rate limit: Max 3 resends per 5 minutes
            $resendKey = 'resend_count_' . md5($email);
            $resendTimeKey = 'resend_time_' . md5($email);

            $resendCount = $_SESSION[$resendKey] ?? 0;
            $lastResend = $_SESSION[$resendTimeKey] ?? 0;

            // Reset counter if 5 minutes passed
            if (time() - $lastResend > 300) {
                $resendCount = 0;
            }

            if ($resendCount >= 3) {
                $error = "Too many resend attempts. Please wait 5 minutes.";
            } else {
                // Get user ID from email
                $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user) {
                    $result = $auth->sendOTP($user['id'], $email, $user['username']);
                    if ($result['success']) {
                        $success = "New verification code sent! Check your email.";
                        $_SESSION[$resendKey] = $resendCount + 1;
                        $_SESSION[$resendTimeKey] = time();
                    } else {
                        $error = $result['message'];
                    }
                } else {
                    $error = "Email not found. Please register first.";
                }
            }
        } else {
            // VERIFY OTP
            $otp = $_POST['otp'] ?? '';
            $result = $auth->verifyOTP($email, $otp);

            if ($result['success']) {
                header("Location: login.php?msg=verified");
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Generate CSRF Token if needed
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$msg = $_GET['msg'] ?? '';
if ($msg === 'sent') {
    $success = "Verification code sent! Please check your email inbox (and spam folder).";
} elseif ($msg === 'resent') {
    $success = "New verification code sent! Check your email.";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - QR Exit System</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f4f4f9;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
        }

        .auth-container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        h2 {
            color: #333;
            margin-bottom: 0.5rem;
        }

        p {
            color: #666;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 1rem;
            text-align: left;
        }

        input[type="text"] {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1.5rem;
            box-sizing: border-box;
            text-align: center;
            letter-spacing: 8px;
            font-weight: bold;
        }

        button {
            width: 100%;
            padding: 0.75rem;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
        }

        button:hover {
            background: #218838;
        }

        .resend-btn {
            background: transparent;
            color: #007bff;
            border: none;
            padding: 0.5rem;
            font-size: 0.9rem;
            cursor: pointer;
            margin-top: 1rem;
            text-decoration: underline;
        }

        .resend-btn:hover {
            color: #0056b3;
            background: transparent;
        }

        .error {
            color: #dc3545;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            background: #fde8e8;
            padding: 0.5rem;
            border-radius: 4px;
        }

        .success {
            color: #28a745;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            background: #d4edda;
            padding: 0.5rem;
            border-radius: 4px;
        }

        .info {
            color: #666;
            font-size: 0.8rem;
            margin-top: 1rem;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 4px;
        }
    </style>
</head>

<body>
    <div class="auth-container">
        <h2>Verify Account</h2>
        <p>Enter the 6-digit code sent to<br><strong>
                <?php echo htmlspecialchars($email); ?>
            </strong></p>

        <?php if ($error): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <!-- Verify Form -->
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <input type="hidden" name="action" value="verify">

            <div class="form-group">
                <input type="text" name="otp" required maxlength="6" pattern="\d{6}" placeholder="------" autofocus>
            </div>

            <button type="submit">Verify</button>
        </form>

        <!-- Resend Form -->
        <form method="POST" action="" style="margin-top: 0.5rem;">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <input type="hidden" name="action" value="resend">
            <button type="submit" class="resend-btn">Didn't receive a code? Resend</button>
        </form>

        <div class="info">
            💡 Check your spam/junk folder if you don't see the email.
        </div>
    </div>
</body>

</html>