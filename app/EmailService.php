<?php
// app/EmailService.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/mailer.php';

class EmailService
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Send approval email with Rate Limiting
     */
    public function sendApprovalEmail($recipientEmail, $recipientName, $status, $code = null, $expiresAt = null)
    {
        if (empty($recipientEmail)) {
            return false;
        }

        // 1. Check Rate Limit
        $limit = 4; // Max emails per minute
        $window = 60; // seconds

        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM email_logs 
            WHERE sent_at > (NOW() - INTERVAL ? SECOND)
        ");
        $stmt->execute([$window]);
        $result = $stmt->fetch();

        if ($result['count'] >= $limit) {
            // Limit reached. Log warning and SKIP email.
            error_log("Email Rate Limit Reached. Skipped email to: $recipientEmail");
            return false; // Indicating email was NOT sent
        }

        // 2. Send Email
        $mail = getMailer();
        if (!$mail) {
            return false;
        }

        try {
            $mail->addAddress($recipientEmail, $recipientName);

            if ($status === 'APPROVED' && $code) {
                $expiryStr = $expiresAt ? date('h:i A', strtotime($expiresAt)) : 'soon';
                $mail->Subject = "Leave Approved - Exit Code: $code";
                $mail->Body = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
    <div style='background: #d4edda; padding: 20px; border-radius: 8px; text-align: center;'>
        <h2 style='color: #155724; margin: 0;'>✓ Leave Request Approved</h2>
    </div>
    
    <div style='padding: 30px 20px;'>
        <p>Hello <strong>" . htmlspecialchars($recipientName) . "</strong>,</p>
        
        <p>Your leave request has been <strong style='color: #28a745;'>APPROVED</strong>.</p>
        
        <p>Please proceed to the exit kiosk and scan the QR code. Enter your email and this exit code:</p>
        
        <div style='background: #f8f9fa; padding: 20px; text-align: center; border-radius: 8px; margin: 20px 0; border: 2px dashed #28a745;'>
            <span style='font-size: 28px; font-weight: bold; letter-spacing: 6px; color: #155724;'>" . htmlspecialchars($code) . "</span>
        </div>
        
        <p style='color: #666; font-size: 14px;'>⏰ This code expires at: <strong>$expiryStr</strong></p>
        <p style='color: #dc3545; font-size: 13px;'>⚠️ Do not share this code. It is single-use only.</p>
    </div>
    
    <div style='border-top: 1px solid #eee; padding-top: 20px; text-align: center; color: #999; font-size: 12px;'>
        <p>DepEd QR Code Exit System</p>
    </div>
</body>
</html>";
            } else {
                $mail->Subject = "Leave Request Update";
                $mail->Body = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
    <div style='background: #f8d7da; padding: 20px; border-radius: 8px; text-align: center;'>
        <h2 style='color: #721c24; margin: 0;'>Leave Request Rejected</h2>
    </div>
    
    <div style='padding: 30px 20px;'>
        <p>Hello <strong>" . htmlspecialchars($recipientName) . "</strong>,</p>
        
        <p>Your leave request has been <strong style='color: #dc3545;'>REJECTED</strong>.</p>
        
        <p>Please contact the administration office for more details.</p>
    </div>
    
    <div style='border-top: 1px solid #eee; padding-top: 20px; text-align: center; color: #999; font-size: 12px;'>
        <p>DepEd QR Code Exit System</p>
    </div>
</body>
</html>";
            }

            $mail->send();

            // 3. Log Success
            $logStmt = $this->pdo->prepare("INSERT INTO email_logs (recipient) VALUES (?)");
            $logStmt->execute([$recipientEmail]);

            return true;

        } catch (Exception $e) {
            error_log("Failed to send email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send locator slip approval email with QR codes
     */
    public function sendLocatorSlipApprovalEmail($recipientEmail, $recipientName, $request, $approvalToken)
    {
        if (empty($recipientEmail)) {
            return false;
        }

        // 1. Check Rate Limit
        $limit = 4;
        $window = 60;
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM email_logs 
            WHERE sent_at > (NOW() - INTERVAL ? SECOND)
        ");
        $stmt->execute([$window]);
        $result = $stmt->fetch();

        if ($result['count'] >= $limit) {
            error_log("Email Rate Limit Reached. Skipped email to: $recipientEmail");
            return false;
        }

        // 2. Generate QR Codes
        require_once __DIR__ . '/../config/security.php';
        $exitQRUrl = QR_TARGET_URL;
        $returnQRUrl = BASE_URL . '/scan/scan-return.php';

        // Generate QR code images using a simple API or library
        // For now, we'll include the URLs in the email
        $exitQRData = base64_encode(file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($exitQRUrl)));
        $returnQRData = base64_encode(file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($returnQRUrl)));

        // 3. Send Email
        $mail = getMailer();
        if (!$mail) {
            return false;
        }

        try {
            $mail->addAddress($recipientEmail, $recipientName);
            $mail->Subject = "Locator Slip Approved - Exit & Return QR Codes";

            $timeOut = !empty($request['time_out']) ? $request['time_out'] : 'N/A';
            $expectedReturn = !empty($request['expected_return']) ? $request['expected_return'] : 'N/A';
            $destination = !empty($request['destination']) ? htmlspecialchars($request['destination']) : 'N/A';
            $purpose = !empty($request['purpose']) ? htmlspecialchars($request['purpose']) : (!empty($request['reason']) ? htmlspecialchars($request['reason']) : 'N/A');

            $mail->Body = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
    <div style='background: #d4edda; padding: 20px; border-radius: 8px; text-align: center;'>
        <h2 style='color: #155724; margin: 0;'>✓ Locator Slip Approved</h2>
    </div>
    
    <div style='padding: 30px 20px;'>
        <p>Hello <strong>" . htmlspecialchars($recipientName) . "</strong>,</p>
        
        <p>Your locator slip has been <strong style='color: #28a745;'>APPROVED</strong>.</p>
        
        <div style='background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin: 20px 0;'>
            <h3 style='margin-top: 0;'>Slip Details:</h3>
            <p><strong>Purpose:</strong> $purpose</p>
            <p><strong>Time Out:</strong> $timeOut</p>
            <p><strong>Expected Return:</strong> $expectedReturn</p>
            <p><strong>Destination:</strong> $destination</p>
        </div>
        
        <h3 style='margin-top: 2rem;'>Exit QR Code</h3>
        <p>Scan this QR code when exiting:</p>
        <div style='text-align: center; margin: 20px 0;'>
            <img src='https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($exitQRUrl) . "' alt='Exit QR Code' style='border: 2px solid #28a745; padding: 10px; border-radius: 8px;'>
        </div>
        
        <h3 style='margin-top: 2rem;'>Return QR Code</h3>
        <p>Scan this QR code when returning:</p>
        <div style='text-align: center; margin: 20px 0;'>
            <img src='https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($returnQRUrl) . "' alt='Return QR Code' style='border: 2px solid #1a73e8; padding: 10px; border-radius: 8px;'>
        </div>
        
        <p style='color: #dc3545; font-size: 13px; margin-top: 2rem;'>⚠️ Keep these QR codes secure. They are for your use only.</p>
    </div>
    
    <div style='border-top: 1px solid #eee; padding-top: 20px; text-align: center; color: #999; font-size: 12px;'>
        <p>DepEd QR Code Exit System</p>
    </div>
</body>
</html>";

            $mail->isHTML(true);
            $mail->send();

            // 4. Log Success
            $logStmt = $this->pdo->prepare("INSERT INTO email_logs (recipient) VALUES (?)");
            $logStmt->execute([$recipientEmail]);

            return true;

        } catch (Exception $e) {
            error_log("Failed to send email: " . $e->getMessage());
            return false;
        }
    }
}
?>