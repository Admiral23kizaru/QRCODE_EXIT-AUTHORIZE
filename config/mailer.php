<?php
// config/mailer.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

// Load Env ONLY if not already loaded (prevent double-load crash)
if (!isset($_ENV['SMTP_HOST']) || empty($_ENV['SMTP_HOST'])) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->safeLoad();
}

/**
 * Returns a configured PHPMailer instance ready to send email.
 * @return PHPMailer|null
 */
function getMailer(): ?PHPMailer
{
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $_ENV['SMTP_USER'] ?? '';
        $mail->Password = $_ENV['SMTP_PASS'] ?? '';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $_ENV['SMTP_PORT'] ?? 587;

        // Recipients
        $fromEmail = $_ENV['SMTP_FROM_EMAIL'] ?? $_ENV['SMTP_USER'] ?? 'noreply@school.edu';
        $fromName = $_ENV['SMTP_FROM_NAME'] ?? 'School Exit System';
        $mail->setFrom($fromEmail, $fromName);

        // Content
        $mail->isHTML(true);

        return $mail;
    } catch (Exception $e) {
        // Log error but don't expose it to user directly unless debugging
        error_log("Mailer Error: {$mail->ErrorInfo}");
        return null;
    }
}
?>