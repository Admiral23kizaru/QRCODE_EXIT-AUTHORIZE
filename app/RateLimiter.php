<?php
// app/RateLimiter.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

class RateLimiter
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Check if a user is currently locked out
     */
    public function isLockedOut($ip, $username)
    {
        $stmt = $this->pdo->prepare("SELECT locked_until FROM login_attempts WHERE ip_address = ? AND username = ?");
        $stmt->execute([$ip, $username]);
        $result = $stmt->fetch();

        if ($result && $result['locked_until']) {
            if (strtotime($result['locked_until']) > time()) {
                return true;
            } else {
                // Lockout expired, reset attempts (optional, or just allow retry)
                // We'll reset on successful login instead to keep history clean
                return false;
            }
        }
        return false;
    }

    /**
     * Record a failed login attempt
     */
    public function logFailedAttempt($ip, $username)
    {
        // Check existing attempts
        $stmt = $this->pdo->prepare("SELECT attempt_count FROM login_attempts WHERE ip_address = ? AND username = ?");
        $stmt->execute([$ip, $username]);
        $row = $stmt->fetch();

        if ($row) {
            $attempts = $row['attempt_count'] + 1;

            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                // Lock out user
                $lockUntil = date('Y-m-d H:i:s', time() + LOCKOUT_DURATION_SECONDS);
                $update = $this->pdo->prepare("UPDATE login_attempts SET attempt_count = ?, locked_until = ?, last_attempt = NOW() WHERE ip_address = ? AND username = ?");
                $update->execute([$attempts, $lockUntil, $ip, $username]);
            } else {
                // Just increment
                $update = $this->pdo->prepare("UPDATE login_attempts SET attempt_count = ?, last_attempt = NOW() WHERE ip_address = ? AND username = ?");
                $update->execute([$attempts, $ip, $username]);
            }
        } else {
            // First failure
            $insert = $this->pdo->prepare("INSERT INTO login_attempts (ip_address, username, attempt_count, last_attempt) VALUES (?, ?, 1, NOW())");
            $insert->execute([$ip, $username]);
        }
    }

    /**
     * Reset login attempts on successful login
     */
    public function clearAttempts($ip, $username)
    {
        $stmt = $this->pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND username = ?");
        $stmt->execute([$ip, $username]);
    }

    /**
     * Get remaining attempts before lockout
     */
    public function getRemainingAttempts($ip, $username)
    {
        $stmt = $this->pdo->prepare("SELECT attempt_count FROM login_attempts WHERE ip_address = ? AND username = ?");
        $stmt->execute([$ip, $username]);
        $row = $stmt->fetch();

        if ($row) {
            return max(0, MAX_LOGIN_ATTEMPTS - $row['attempt_count']);
        }
        return MAX_LOGIN_ATTEMPTS;
    }
}
?>