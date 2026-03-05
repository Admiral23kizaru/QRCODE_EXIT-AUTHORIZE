<?php
// auth/logout.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/AuthService.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new AuthService($pdo);
$auth->logout();

header("Location: ../index.php");
exit;
?>