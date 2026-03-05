<?php
// debug_mailer.php
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

// Load .env
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
} else {
    die("❌ .env file NOT FOUND in " . __DIR__);
}

header('Content-Type: text/plain');

echo "🔹 SMTP DIAGNOSTIC TOOL 🔹\n";
echo "---------------------------------\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo "PHP Version: " . phpversion() . "\n";
echo "---------------------------------\n\n";

$targetEmail = $_GET['email'] ?? 'aaronryo.gemang@nmsc.edu.ph';

// Sanity Check Env Vars (Hide Passwords)
echo "Checking Environment Variables:\n";
$host = $_ENV['SMTP_HOST'] ?? 'NOT SET';
$user = $_ENV['SMTP_USER'] ?? 'NOT SET';
$port = $_ENV['SMTP_PORT'] ?? 'NOT SET';
$pass = isset($_ENV['SMTP_PASS']) ? '****** (Set)' : 'NOT SET';

echo "SMTP_HOST: $host\n";
echo "SMTP_PORT: $port\n";
echo "SMTP_USER: $user\n";
echo "SMTP_PASS: $pass\n";
echo "---------------------------------\n\n";

if ($host === 'NOT SET' || $user === 'NOT SET' || $pass === 'NOT SET') {
    die("❌ CRITICAL: SMTP Credentials are missing in .env file.\n");
}

$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->SMTPDebug = SMTP::DEBUG_CONNECTION; // Enable verbose debug output
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->SMTPAuth = true;
    $mail->Username = $user;
    $mail->Password = $_ENV['SMTP_PASS'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $port;

    // Recipients
    $mail->setFrom($user, 'Test Debugger');
    $mail->addAddress($targetEmail);

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'SMTP Test Email - ' . date('H:i:s');
    $mail->Body = 'This is a test email from debug_mailer.php to verify SMTP settings.';

    echo "Attempting to send email to: $targetEmail ...\n\n";
    $mail->send();
    echo "\n✅ SUCCESS: Email sent successfully!\n";

} catch (Exception $e) {
    echo "\n❌ ERROR: Message could not be sent.\n";
    echo "PHPMailer Error: {$mail->ErrorInfo}\n";
}
?>