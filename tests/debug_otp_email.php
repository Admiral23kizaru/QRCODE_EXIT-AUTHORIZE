<?php
// tests/debug_otp_email.php
// Test the EXACT OTP sending flow from AuthService

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/AuthService.php';

header('Content-Type: text/plain');
echo "=== OTP EMAIL DEBUG ===\n\n";

$testEmail = $_GET['email'] ?? 'aaronryo.gemang@nmsc.edu.ph';
$testName = $_GET['name'] ?? 'Test';

echo "1. Looking up user by email: $testEmail\n";

// Find user
$stmt = $pdo->prepare("SELECT id, email, username, is_verified FROM users WHERE email = ?");
$stmt->execute([$testEmail]);
$user = $stmt->fetch();

if (!$user) {
    echo "   ❌ User NOT FOUND in database!\n";
    echo "   The registration might have failed silently.\n";
    exit;
}

echo "   ✓ User found:\n";
echo "     - ID: {$user['id']}\n";
echo "     - Email: {$user['email']}\n";
echo "     - Username: {$user['username']}\n";
echo "     - Verified: " . ($user['is_verified'] ? 'Yes' : 'No') . "\n\n";

echo "2. Testing sendOTP() directly...\n";

// Test getMailer first
require_once __DIR__ . '/../config/mailer.php';
$mail = getMailer();
if (!$mail) {
    echo "   ❌ getMailer() returned NULL!\n";
    exit;
}
echo "   ✓ getMailer() OK\n";

// Enable debug
$mail->SMTPDebug = 2;
$mail->Debugoutput = function ($str, $level) {
    echo "   [SMTP] $str\n";
};

echo "\n3. Sending OTP email...\n";

$otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
echo "   Generated OTP: $otp\n\n";

try {
    $mail->addAddress($testEmail, $testName);
    $mail->Subject = "Verify Your Account - QR Code Exit System";
    $mail->Body = "
        <h3>Hello $testName,</h3>
        <p>Your verification code is: <strong>$otp</strong></p>
        <p>This code expires in 10 minutes.</p>
        <p>If you did not request this, please ignore this email.</p>
    ";

    echo "--- SMTP OUTPUT ---\n";
    $mail->send();
    echo "--- END SMTP OUTPUT ---\n\n";

    echo "4. ✅ OTP EMAIL SENT SUCCESSFULLY!\n";
    echo "   OTP Code: $otp\n";
    echo "   Check your inbox!\n";

    // Store in DB for testing
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    // Invalidate old
    $pdo->prepare("UPDATE email_verifications SET used = 1 WHERE user_id = ?")->execute([$user['id']]);
    // Insert new
    $pdo->prepare("INSERT INTO email_verifications (user_id, otp_hash, expires_at) VALUES (?, ?, ?)")->execute([$user['id'], $otpHash, $expiresAt]);
    echo "   OTP saved to database.\n";

} catch (Exception $e) {
    echo "--- END SMTP OUTPUT ---\n\n";
    echo "4. ❌ OTP EMAIL FAILED!\n";
    echo "   Error: " . $e->getMessage() . "\n";
    echo "   PHPMailer Error: " . $mail->ErrorInfo . "\n";
}
?>