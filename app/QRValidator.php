<?php
// app/QRValidator.php

require_once __DIR__ . '/../config/database.php';

class QRValidator
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function validateExit($email, $code = '')
    {
        // NEW VALIDATION: Check session and approved slip with exit_used = 0
        // 1. Check if user is logged in (session-based)
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['user_id'])) {
            return ['success' => false, 'message' => 'Please log in first.'];
        }

        // 2. Find APPROVED Leave Request with exit_used = 0
        $stmt = $this->pdo->prepare("
            SELECT lr.id, lr.user_id, lr.status, lr.exit_used, lr.approval_token
            FROM leave_requests lr
            JOIN users u ON lr.user_id = u.id
            WHERE u.email = ? AND lr.status = 'APPROVED' AND lr.exit_used = 0
            ORDER BY lr.created_at DESC LIMIT 1
        ");
        $stmt->execute([$email]);
        $request = $stmt->fetch();

        if (!$request) {
            return ['success' => false, 'message' => 'No active approved locator slip found.'];
        }

        // 3. Verify approval_token only if code is provided (backward compatibility)
        if (!empty($code) && !empty($request['approval_token']) && !password_verify($code, $request['approval_token'])) {
            return ['success' => false, 'message' => 'Invalid approval code.'];
        }

        // 4. Transaction: Log Exit
        try {
            $this->pdo->beginTransaction();

            // Update leave_requests: exit_used = 1, exit_time = NOW()
            $updateStmt = $this->pdo->prepare("
                UPDATE leave_requests 
                SET exit_used = 1, exit_time = NOW() 
                WHERE id = ?
            ");
            $updateStmt->execute([$request['id']]);

            // Insert into exit_logs for audit trail
            $logStmt = $this->pdo->prepare("INSERT INTO exit_logs (user_id, request_id, ip_address) VALUES (?, ?, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
            $logStmt->execute([$request['user_id'], $request['id'], $ip]);

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Exit Approved • Have a safe journey'];

        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Exit Scan Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error recording exit.'];
        }
    }

    public function validateReturn($email)
    {
        // NEW VALIDATION: Check exit_used = 1 AND return_used = 0
        // 1. Check if user is logged in (session-based)
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['user_id'])) {
            return ['success' => false, 'message' => 'Please log in first.'];
        }

        // 2. Find Leave Request with exit_used = 1 AND return_used = 0
        $stmt = $this->pdo->prepare("
            SELECT lr.id, lr.user_id, lr.exit_used, lr.return_used
            FROM leave_requests lr
            JOIN users u ON lr.user_id = u.id
            WHERE u.email = ? AND lr.exit_used = 1 AND lr.return_used = 0
            ORDER BY lr.exit_time DESC LIMIT 1
        ");
        $stmt->execute([$email]);
        $request = $stmt->fetch();

        if (!$request) {
            return ['success' => false, 'message' => 'No active exit found. You must exit first before returning.'];
        }

        // 3. Transaction: Log Return
        try {
            $this->pdo->beginTransaction();

            // Update leave_requests: return_used = 1, return_time = NOW()
            $updateStmt = $this->pdo->prepare("
                UPDATE leave_requests 
                SET return_used = 1, return_time = NOW(), status = 'COMPLETED'
                WHERE id = ?
            ");
            $updateStmt->execute([$request['id']]);

            $this->pdo->commit();
            return ['success' => true, 'message' => 'Return Successfully Recorded'];

        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Return Scan Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'System error recording return.'];
        }
    }
}
?>