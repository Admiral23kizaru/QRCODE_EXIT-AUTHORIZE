<?php
// app/LeaveService.php

require_once __DIR__ . '/../config/database.php';

class LeaveService
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function createRequest($userId, $reason, $expectedReturnAt)
    {
        // Strict Rule: Teacher can only have ONE active request (PENDING or APPROVED)
        if ($this->getActiveRequest($userId)) {
            return false; // Already has active request
        }

        // Prepare statement for security
        $stmt = $this->pdo->prepare("INSERT INTO leave_requests (user_id, reason, expected_return_at, status) VALUES (?, ?, ?, 'PENDING')");
        // Store raw reason, escape on output
        return $stmt->execute([$userId, $reason, $expectedReturnAt]);
    }

    public function createLocatorSlip($userId, $data)
    {
        // Strict Rule: Teacher can only have ONE active approved slip (status = 'approved' AND return_used = 0)
        $activeApproved = $this->pdo->prepare("
            SELECT id FROM leave_requests 
            WHERE user_id = ? AND status = 'APPROVED' AND return_used = 0 
            LIMIT 1
        ");
        $activeApproved->execute([$userId]);
        if ($activeApproved->fetch()) {
            return ['success' => false, 'message' => 'You already have an active approved locator slip.'];
        }

        // Validate Time Out < Expected Return
        if (!empty($data['time_out']) && !empty($data['expected_return'])) {
            $timeOut = strtotime($data['time_out']);
            $expectedReturn = strtotime($data['expected_return']);
            if ($timeOut >= $expectedReturn) {
                return ['success' => false, 'message' => 'Time Out must be earlier than Expected Return.'];
            }
        }

        // Combine date_time and time_out for expected_return_at calculation
        $expectedReturnAt = null;
        if (!empty($data['date_time']) && !empty($data['expected_return'])) {
            $dateTime = new DateTime($data['date_time']);
            $timeParts = explode(':', $data['expected_return']);
            $dateTime->setTime((int)$timeParts[0], (int)$timeParts[1]);
            $expectedReturnAt = $dateTime->format('Y-m-d H:i:s');
        }

        // Insert locator slip
        $stmt = $this->pdo->prepare("
            INSERT INTO leave_requests (
                user_id, position, station, purpose, official_type, 
                date_time, time_out, expected_return, destination,
                reason, expected_return_at, status, exit_used, return_used
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING', 0, 0)
        ");

        $result = $stmt->execute([
            $userId,
            $data['position'] ?? null,
            $data['station'] ?? null,
            $data['purpose'] ?? null,
            $data['official_type'] ?? null,
            $data['date_time'] ?? null,
            $data['time_out'] ?? null,
            $data['expected_return'] ?? null,
            $data['destination'] ?? null,
            $data['purpose'] ?? null, // reason field for backward compatibility
            $expectedReturnAt
        ]);

        if ($result) {
            return ['success' => true, 'message' => 'Locator slip submitted successfully.'];
        } else {
            return ['success' => false, 'message' => 'Failed to submit locator slip.'];
        }
    }

    public function getActiveRequest($userId)
    {
        // Active = PENDING or APPROVED (with return_used = 0 for approved)
        $stmt = $this->pdo->prepare("
            SELECT * FROM leave_requests 
            WHERE user_id = ? 
            AND (
                status = 'PENDING' 
                OR (status = 'APPROVED' AND return_used = 0)
            )
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    public function getAllRequests()
    {
        // Fetch all requests with user details, newest first
        $sql = "SELECT lr.*, u.username, u.email, u.first_name, u.last_name 
                FROM leave_requests lr 
                JOIN users u ON lr.user_id = u.id 
                ORDER BY lr.created_at DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getPendingRequests()
    {
        // Fetch PENDING requests only with all locator slip fields
        $sql = "SELECT lr.*, u.username, u.email, u.first_name, u.last_name 
                FROM leave_requests lr 
                JOIN users u ON lr.user_id = u.id 
                WHERE lr.status = 'PENDING'
                ORDER BY lr.created_at ASC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getMyRequests($userId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM leave_requests WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function updateStatus($requestId, $status)
    {
        $validStatuses = ['APPROVED', 'REJECTED', 'COMPLETED', 'PENDING'];
        if (!in_array($status, $validStatuses)) {
            return false;
        }

        $now = ($status === 'APPROVED') ? date('Y-m-d H:i:s') : null;

        $sql = "UPDATE leave_requests SET status = ?";
        $params = [$status];

        if ($status === 'APPROVED') {
            $sql .= ", approved_at = ?";
            $params[] = $now;
        }

        $sql .= " WHERE id = ?";
        $params[] = $requestId;

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function getRequestById($id)
    {
        $stmt = $this->pdo->prepare("SELECT lr.*, u.email, u.username FROM leave_requests lr JOIN users u ON lr.user_id = u.id WHERE lr.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    // --- Admin Reporting Methods ---

    public function getSummaryStats()
    {
        $stats = [
            'pending' => 0,
            'approved_today' => 0,
            'outside' => 0,
            'overdue' => 0
        ];

        // Pending
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'PENDING'");
        $stats['pending'] = $stmt->fetchColumn();

        // Approved Today
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'APPROVED' AND DATE(approved_at) = CURDATE()");
        $stats['approved_today'] = $stmt->fetchColumn();

        // Currently Outside (Completed but not returned? Wait, COMPLETED means they exited. How do we know if they returned?
        // Ah, the system doesn't seem to have a "Scan In" feature in the requirements. 
        // "One leave request = one physical exit". 
        // "All exits are logged".
        // Maybe "Currently Outside" means "Exited (COMPLETED) but Expected Return Time < NOW"? 
        // Or does COMPLETED mean "Exit Process Complete"?
        // Requirement: "Currently Outside Table... Fields: Exit time, Expected return".
        // It implies we know they are outside. 
        // If there is no "Return Scan", we assume they are outside until... when? 
        // Or maybe COMPLETED means they scanned OUT. So anyone with COMPLETED status within a recent timeframe is "Outside"?
        // Let's assume Status='COMPLETED' means they are currently outside.
        // And they are removed from this list... never? Or maybe the system resets?
        // Requirement 10 says: "Mark: approval code -> USED, leave -> COMPLETED".
        // So COMPLETED = OUTSIDE.

        $stats['outside'] = $this->pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'COMPLETED'")->fetchColumn();

        // Overdue: Status = COMPLETED AND expected_return_at < NOW()
        $stats['overdue'] = $this->pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'COMPLETED' AND expected_return_at < NOW()")->fetchColumn();

        return $stats;
    }

    public function getCurrentlyOutside()
    {
        // Fetch teachers who are currently outside (exit_used = 1 AND return_used = 0)
        $sql = "SELECT lr.*, u.username, u.first_name, u.last_name, lr.exit_time
                FROM leave_requests lr
                JOIN users u ON lr.user_id = u.id
                WHERE lr.exit_used = 1 AND lr.return_used = 0
                ORDER BY lr.exit_time DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getExitLogs($limit = 50)
    {
        $sql = "SELECT el.*, el.request_id, u.username, u.first_name, u.last_name, lr.status
                FROM exit_logs el
                JOIN users u ON el.user_id = u.id
                JOIN leave_requests lr ON el.request_id = lr.id
                ORDER BY el.scan_time DESC
                LIMIT " . (int) $limit;
        return $this->pdo->query($sql)->fetchAll();
    }
}
?>