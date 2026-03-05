<?php
// test-email.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/mailer.php';

echo "<h2>PHPMailer Diagnostic Tool</h2>";

// 1. Check Vendor
if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    die("<p style='color:red'>[FAIL] vendor/autoload.php not found. Run 'composer install'.</p>");
} else {
    echo "<p style='color:green'>[PASS] vendor/autoload.php found.</p>";
}

// 2. Check Environment Variables
echo "<h3>Checking Configuration</h3>";
$required = ['SMTP_HOST', 'SMTP_USER', 'SMTP_PASS', 'SMTP_PORT', 'SMTP_FROM_EMAIL'];
$missing = [];

// Load Env manually to check
$envPath = __DIR__ . '/.env';
if (!file_exists($envPath)) {
    die("<p style='color:red'>[FAIL] .env file not found.</p>");
} else {
    echo "<p style='color:green'>[PASS] .env file found.</p>";
}

// Check loaded values (masked)
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

foreach ($required as $key) {
    if (empty($_ENV[$key])) {
        $missing[] = $key;
        echo "<p style='color:red'>[MISSING] $key is empty or not set.</p>";
    } else {
        $val = $_ENV[$key];
        if ($key === 'SMTP_PASS')
            $val = '********';
        echo "<p>[OK] $key = $val</p>";
    }
}

if (!empty($missing)) {
    die("<p style='color:red'>Aborting: Missing configuration.</p>");
}

// 3. Attempt Send
echo "<h3>Attempting to Send Email...</h3>";
$mail = getMailer();

if (!$mail) {
    die("<p style='color:red'>[FAIL] getMailer() returned null. Check logs.</p>");
}

try {
    // Send to the configured FROM address as a loopback test, or use a test address if provided
    $recipient = $_ENV['SMTP_FROM_EMAIL'];
    if (isset($_GET['to'])) {
        $recipient = $_GET['to'];
    }

    echo "<p>Sending test email to: <strong>$recipient</strong></p>";

    $mail->addAddress($recipient);
    $mail->Subject = "QRCODE_EXIT System Test Email";
    $mail->Body = "<h1>Test Successful</h1><p>This is a test email from the QR Code Exit System.</p><p>Time: " . date('Y-m-d H:i:s') . "</p>";

    $mail->SMTPDebug = 2; // Enable verbose debug output

    if ($mail->send()) {
        echo "<h3 style='color:green'>[SUCCESS] Email sent successfully!</h3>";
    } else {
        echo "<h3 style='color:red'>[FAIL] Email could not be sent.</h3>";
        echo "Mailer Error: " . $mail->ErrorInfo;
    }

} catch (Exception $e) {
    echo "<h3 style='color:red'>[EXCEPTION] " . $e->getMessage() . "</h3>";
}
?>