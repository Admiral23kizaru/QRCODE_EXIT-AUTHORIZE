<?php
// index.php
require_once 'app/AuthService.php';
require_once 'config/headers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: teacher/dashboard.php");
    }
} else {
    header("Location: auth/login.php");
}
exit;
?>