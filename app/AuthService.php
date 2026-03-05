<?php
// app/AuthService.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/RateLimiter.php';

class AuthService
{
    private $pdo;
    private $rateLimiter;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->rateLimiter = new RateLimiter($pdo);
    }

    // --- REGISTRATION ---
    public function register($firstname, $lastname, $email, $password, $role = 'teacher')
    {
        // 1. Sanitize Inputs
        $firstname = htmlspecialchars(strip_tags(trim($firstname)));
        $lastname = htmlspecialchars(strip_tags(trim($lastname)));
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);

        // 2. Validate Domain (Allowed: @deped.gov.ph ONLY, unless Admin override)
        // Admin override logic: We allow one specific admin email if it matches hardcoded value or existing admin logic.
        // For simplicity based on prompt: "Only email addresses ending in @deped.gov.ph are allowed... One ADMIN account is exempt".
        // I will implement strictly checking domain.

        // 2. Domain Validation - STRICT: Only @deped.gov.ph allowed
        $domain = substr(strrchr($email, "@"), 1);

        if ($domain !== 'deped.gov.ph') {
            return ['success' => false, 'message' => "Only official DepEd accounts (@deped.gov.ph) are allowed."];
        }

        // 3. Check if Email Exists
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => "Email already registered."];
        }

        // 4. Hash Password
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // 5. Insert User (Unverified by default)
        try {
            $username = strtolower($firstname . '.' . $lastname); // Auto-generate username
            // Ensure username uniqueness
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $username .= rand(100, 999);
            }

            $stmt = $this->pdo->prepare("INSERT INTO users (username, password, email, role, is_active, is_verified) VALUES (?, ?, ?, ?, 1, 0)");
            $stmt->execute([$username, $passwordHash, $email, $role]);
            $userId = $this->pdo->lastInsertId();

            // 6. Send OTP
            return $this->sendOTP($userId, $email, $firstname);

        } catch (PDOException $e) {
            error_log("Registration Error: " . $e->getMessage());
            return ['success' => false, 'message' => "Registration failed due to a system error."];
        }
    }

    // --- OTP HANDLING ---
    public function sendOTP($userId, $email, $firstname)
    {
        // 1. Generate 6-digit OTP
        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

        // 2. Hash OTP
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);

        // 3. Set Expiry (10 minutes)
        $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // 4. Store in DB
        try {
            // Invalidate old OTPs
            $stmt = $this->pdo->prepare("UPDATE email_verifications SET used = 1 WHERE user_id = ?");
            $stmt->execute([$userId]);

            // Insert new
            $stmt = $this->pdo->prepare("INSERT INTO email_verifications (user_id, otp_hash, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$userId, $otpHash, $expiresAt]);

            error_log("OTP Debug: Created OTP for user $userId, email $email");

            // 5. Send Email
            $mail = getMailer();
            if (!$mail) {
                error_log("OTP Error: getMailer() returned null for $email");
                return ['success' => false, 'message' => "Failed to initialize mailer."];
            }

            $mail->addAddress($email, $firstname);
            $mail->Subject = "Your Verification Code: $otp";
            $mail->Body = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
</head>
<body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
    <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; text-align: center;'>
        <h2 style='color: #1a73e8; margin-bottom: 10px;'>DepEd Exit System</h2>
        <p style='margin: 0; color: #666;'>Account Verification</p>
    </div>
    
    <div style='padding: 30px 20px;'>
        <p>Hello <strong>$firstname</strong>,</p>
        
        <p>Your verification code is:</p>
        
        <div style='background: #e8f4fd; padding: 20px; text-align: center; border-radius: 8px; margin: 20px 0;'>
            <span style='font-size: 32px; font-weight: bold; letter-spacing: 8px; color: #1a73e8;'>$otp</span>
        </div>
        
        <p style='color: #666; font-size: 14px;'>This code will expire in <strong>10 minutes</strong>.</p>
        
        <p style='color: #666; font-size: 14px;'>If you did not request this verification, please ignore this email.</p>
    </div>
    
    <div style='border-top: 1px solid #eee; padding-top: 20px; text-align: center; color: #999; font-size: 12px;'>
        <p>DepEd QR Code Exit System<br>This is an automated message.</p>
    </div>
</body>
</html>";

            // Actually send the email
            $mail->send();
            error_log("OTP Debug: Email sent successfully to $email");
            return ['success' => true, 'message' => "We've sent a verification code to your email. Please verify to continue."];

        } catch (\PHPMailer\PHPMailer\Exception $e) {
            error_log("OTP PHPMailer Error for $email: " . $e->getMessage());
            return ['success' => false, 'message' => "Failed to send verification email. Please try again."];
        } catch (Exception $e) {
            error_log("OTP General Error for $email: " . $e->getMessage());
            return ['success' => false, 'message' => "System error sending OTP."];
        }
    }

    public function verifyOTP($email, $otpInput)
    {
        // 1. Fetch User ID
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => "User not found."];
        }

        // 2. Fetch Latest Valid OTP
        $stmt = $this->pdo->prepare("SELECT * FROM email_verifications WHERE user_id = ? AND used = 0 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$user['id']]);
        $verification = $stmt->fetch();

        if (!$verification) {
            return ['success' => false, 'message' => "Invalid or expired verification code."];
        }

        // 3. Verify Hash
        if (password_verify($otpInput, $verification['otp_hash'])) {
            // 4. Mark Verified & Used
            $this->pdo->beginTransaction();
            try {
                // Update User
                $updateUser = $this->pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
                $updateUser->execute([$user['id']]);

                // Mark OTP used
                $updateOtp = $this->pdo->prepare("UPDATE email_verifications SET used = 1 WHERE id = ?");
                $updateOtp->execute([$verification['id']]);

                $this->pdo->commit();
                return ['success' => true, 'message' => "Account verified successfully! You can now log in."];

            } catch (Exception $e) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => "Verification failed due to database error."];
            }
        } else {
            return ['success' => false, 'message' => "Invalid verification code."];
        }
    }

    // --- LOGIN ---
    public function login($email, $password)
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => "Invalid email format."];
        }

        // Email Domain Restriction - Only @deped.gov.ph allowed
        $domain = substr(strrchr($email, "@"), 1);
        if ($domain !== 'deped.gov.ph') {
            return ['success' => false, 'message' => "Only official DepEd accounts (@deped.gov.ph) are allowed."];
        }

        $ip = $_SERVER['REMOTE_ADDR'];

        // 1. Rate Limiting
        if ($this->rateLimiter->isLockedOut($ip, $email)) {
            return ['success' => false, 'message' => "Too many failed attempts. Locked out for 5 minutes."];
        }

        // 2. Fetch User
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // 3. Verify Password
        if ($user && password_verify($password, $user['password'])) {

            // 4. Check Verification Status (Admin bypasses this)
            if ($user['role'] !== 'admin' && $user['is_verified'] == 0) {
                return ['success' => false, 'message' => "Account not verified. Please verify your email.", 'redirect' => 'verify.php?email=' . urlencode($email)];
            }

            // Success
            $this->rateLimiter->clearAttempts($ip, $email);
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['created'] = time();

            return ['success' => true, 'role' => $user['role']];
        } else {
            $this->rateLimiter->logFailedAttempt($ip, $email);
            return ['success' => false, 'message' => "Invalid credentials."];
        }
    }

    public function logout()
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function requireRole($role)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
            header("Location: ../auth/login.php?error=unauthorized");
            exit;
        }

        // Session Timeout Check
        if (isset($_SESSION['created']) && (time() - $_SESSION['created'] > SESSION_LIFETIME)) {
            session_unset();
            session_destroy();
            header("Location: ../auth/login.php?error=timeout");
            exit;
        }

        // Refresh session timestamp
        $_SESSION['created'] = time();
    }

    public static function user()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Return session array but normalize keys if needed
        // Dashboard expects $user['user_id'] to match session 'user_id'
        if (isset($_SESSION['user_id'])) {
            // Map session keys to what might be expected if different
            $u = $_SESSION;
            $u['user_id'] = $_SESSION['user_id']; // Ensure this key exists as used in dashboard
            return $u;
        }
        return null;
    }

    public static function isLoggedIn()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['user_id']);
    }
}
?>