<?php
// tests/test_mailer_config.php
// This script tests the ACTUAL config/mailer.php function used by the app

require_once __DIR__ . '/../config/mailer.php';

header('Content-Type: text/plain');
echo "Testing getMailer() configuration...\n";

$mail = getMailer();

if (!$mail) {
    die("❌ getMailer() returned NULL. Check error logs.\n");
}

echo "✅ getMailer() returned a PHPMailer instance.\n";

$targetEmail = $_GET['email'] ?? 'aaronryo.gemang@nmsc.edu.ph';

try {
    $mail->addAddress($targetEmail);
    $mail->Subject = "Config Test Email - " . date('H:i:s');
    $mail->Body = "This email was sent using the APP'S configuration (config/mailer.php).";

    // Enable debug to screen for this test
    $mail->SMTPDebug = 2; // DEBUG_SERVER
    $mail->Debugoutput = function ($str, $level) {
        echo "DEBUG: $str\n";
    };

    echo "Attempting to send to $targetEmail...\n";

    if ($mail->send()) {
        echo "\n✅ Email sent successfully using app config!\n";
    } else {
        echo "\n❌ Email failed to send.\n";
        echo "Error: " . $mail->ErrorInfo . "\n";
    }

} catch (Exception $e) {
    echo "\n❌ Exception: " . $e->getMessage() . "\n";
}
?>