<?php
// teacher/submit-leave-minimal.php - MINIMAL TEST VERSION
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html><html><head><title>Minimal Test</title></head><body>";
echo "<h1>Step 1: PHP is working</h1>";

try {
    echo "<h2>Step 2: Loading database...</h2>";
    require_once __DIR__ . '/../config/database.php';
    echo "✅ Database loaded<br>";

    echo "<h2>Step 3: Testing database connection...</h2>";
    $stmt = $pdo->query("SELECT 1");
    echo "✅ Database connected<br>";

    echo "<h2>Step 4: Loading AuthService...</h2>";
    require_once __DIR__ . '/../app/AuthService.php';
    echo "✅ AuthService loaded<br>";

    echo "<h2>Step 5: Loading LeaveService...</h2>";
    require_once __DIR__ . '/../app/LeaveService.php';
    echo "✅ LeaveService loaded<br>";

    echo "<h2>Step 6: Loading CsrfService...</h2>";
    require_once __DIR__ . '/../app/CsrfService.php';
    echo "✅ CsrfService loaded<br>";

    echo "<h2>Step 7: Starting session...</h2>";
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    echo "✅ Session started<br>";

    echo "<h2>Step 8: Checking login status...</h2>";
    if (isset($_SESSION['user_id'])) {
        echo "✅ User is logged in (ID: " . $_SESSION['user_id'] . ", Role: " . $_SESSION['role'] . ")<br>";
    } else {
        echo "❌ User is NOT logged in<br>";
        echo "<a href='../auth/login.php'>Click here to login</a><br>";
    }

    echo "<h2>ALL TESTS PASSED!</h2>";
    echo "<p>If you see this, the code is working. The issue is likely authentication-related.</p>";
    echo "<p><a href='submit-leave.php'>Try the real submit-leave.php page</a></p>";

} catch (Exception $e) {
    echo "<h2 style='color:red'>❌ ERROR FOUND!</h2>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "</body></html>";
?>