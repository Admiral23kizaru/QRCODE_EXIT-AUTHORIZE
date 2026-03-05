<?php
// admin/approve-leave.php
require_once __DIR__ . '/../app/AuthService.php';
require_once __DIR__ . '/../app/LeaveService.php';
require_once __DIR__ . '/../app/CsrfService.php';
require_once __DIR__ . '/../config/database.php';
// require_once __DIR__ . '/../config/headers.php';
require_once __DIR__ . '/../config/mailer.php';

AuthService::requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfService::validate($_POST['csrf_token'])) {
        die("Invalid CSRF Token");
    }

    $requestId = $_POST['request_id'] ?? null;
    $action = $_POST['action'] ?? '';

    if (!$requestId || empty($action)) {
        die("Missing Request ID or Action");
    }

    $status = ($action === 'approve') ? 'APPROVED' : 'REJECTED';

    $leaveService = new LeaveService($pdo);

    // Get request details for email
    $request = $leaveService->getRequestById($requestId);

    if ($leaveService->updateStatus($requestId, $status)) {

        // Generate Approval Token for APPROVED status
        $approvalToken = null;
        if ($status === 'APPROVED') {
            try {
                // 1. Generate Secure Token (32 chars)
                $token = bin2hex(random_bytes(16)); // 32 hex chars
                $tokenHash = password_hash($token, PASSWORD_DEFAULT);

                // 2. Store token in leave_requests table
                $updateStmt = $pdo->prepare("UPDATE leave_requests SET approval_token = ? WHERE id = ?");
                $updateStmt->execute([$tokenHash, $requestId]);

                // 3. Also store in approval_tokens for backward compatibility
                $expiresAt = $request['expected_return_at'] ?? date('Y-m-d H:i:s', strtotime('+1 day'));
                $delStmt = $pdo->prepare("DELETE FROM approval_tokens WHERE leave_request_id = ?");
                $delStmt->execute([$requestId]);
                $tokenStmt = $pdo->prepare("INSERT INTO approval_tokens (user_id, leave_request_id, token_hash, expires_at) VALUES (?, ?, ?, ?)");
                $tokenStmt->execute([$request['user_id'], $requestId, $tokenHash, $expiresAt]);

                $approvalToken = $token; // Raw token for email
            } catch (Exception $e) {
                die("Error generating approval token: " . $e->getMessage());
            }
        }

        // Send Email Notification
        // Send Email Notification via Service (Rate Limited)
        $emailSent = false;
        if ($request && $request['email'] && $status === 'APPROVED') {
            require_once __DIR__ . '/../app/EmailService.php';
            $emailService = new EmailService($pdo);
            $emailSent = $emailService->sendLocatorSlipApprovalEmail(
                $request['email'],
                $request['username'],
                $request,
                $approvalToken
            );
        }

        $msg = "Request " . strtolower($status);
        if (!$emailSent && $request['email']) {
            $msg .= " (Email skipped/limit reached)";
        }

        header("Location: dashboard.php?msg=" . urlencode($msg));
        exit;
    } else {
        die("Error updating status");
    }
}
header("Location: dashboard.php");
?>