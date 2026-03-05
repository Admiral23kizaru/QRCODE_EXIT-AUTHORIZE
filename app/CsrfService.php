<?php
// app/CsrfService.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class CsrfService
{

    /**
     * Generate a new CSRF token and store it in the session
     */
    public static function generateToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate the CSRF token from a form submission
     */
    public static function validate($token)
    {
        if (!isset($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Output a hidden input field for forms
     */
    public static function renderInput()
    {
        $token = self::generateToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }
}
?>