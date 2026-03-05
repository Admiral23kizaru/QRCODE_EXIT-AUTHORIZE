<?php
// tests/debug_approval_email.php
// Run this AFTER approving a leave request to test email path

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/EmailService.php';

header('Content-Type: text/plain');
echo "=== EMAIL SERVICE DEBUG ===\n\n";

// Test Parameters (change to your test email)
$testEmail = $_GET['email'] ?? 'aaronryo.gemang@nmsc.edu.ph';
$testName = $_GET['name'] ?? 'Test User';
$testCode = '123ABC';

echo "1. Testing EmailService->sendApprovalEmail()\n";
echo "   Recipient: $testEmail\n";
echo "   Name: $testName\n";
echo "   Status: APPROVED\n";
echo "   Code: $testCode\n\n";

// Check rate limit first
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM email_logs WHERE sent_at > (NOW() - INTERVAL 60 SECOND)");
$stmt->execute();
$result = $stmt->fetch();
echo "2. Rate Limit Check: {$result['count']}/4 emails in last 60s\n";

if ($result['count'] >= 4) {
    echo "   ⚠️ RATE LIMIT REACHED - Email will be skipped!\n";
    echo "   Clear email_logs table or wait 60 seconds.\n";
    exit;
}

echo "   ✓ Rate limit OK\n\n";

// Test getMailer
echo "3. Testing getMailer() function...\n";
require_once __DIR__ . '/../config/mailer.php';
$mail = getMailer();

if (!$mail) {
    echo "   ❌ getMailer() returned NULL!\n";
    echo "   Check config/mailer.php and .env file.\n";
    exit;
}
echo "   ✓ PHPMailer instance created\n\n";

// Enable SMTP Debug
echo "4. Enabling SMTP Debug and sending...\n\n";
$mail->SMTPDebug = 2;
$mail->Debugoutput = function ($str, $level) {
    echo "   [SMTP] $str\n";
};

try {
    $mail->addAddress($testEmail, $testName);
    $mail->Subject = "Test Approval Email - " . date('H:i:s');
    $mail->Body = "<h2>Test Email</h2><p>Code: <strong>$testCode</strong></p>";

    echo "--- SMTP OUTPUT ---\n";
    $mail->send();
    echo "--- END SMTP OUTPUT ---\n\n";

    echo "5. ✅ EMAIL SENT SUCCESSFULLY!\n";

    // Log it
    $logStmt = $pdo->prepare("INSERT INTO email_logs (recipient) VALUES (?)");
    $logStmt->execute([$testEmail]);
    echo "   Logged to email_logs table.\n";

} catch (Exception $e) {
    echo "--- END SMTP OUTPUT ---\n\n";
    echo "5. ❌ EMAIL FAILED!\n";
    echo "   Error: " . $e->getMessage() . "\n";
    echo "   PHPMailer Error: " . $mail->ErrorInfo . "\n";
}
?>