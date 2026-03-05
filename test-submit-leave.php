<?php
// test-submit-leave.php - Diagnostic script
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Submit Leave Diagnostic Test</h1>";
echo "<hr>";

// Test 1: Database Connection
echo "<h2>Test 1: Database Connection</h2>";
try {
    require_once __DIR__ . '/config/database.php';
    echo "✅ Database connected successfully<br>";
    echo "Database: " . DB_NAME . "<br>";
} catch (Exception $e) {
    echo "❌ Database Error: " . $e->getMessage() . "<br>";
    die();
}

// Test 2: Load AuthService
echo "<hr><h2>Test 2: AuthService</h2>";
try {
    require_once __DIR__ . '/app/AuthService.php';
    echo "✅ AuthService loaded<br>";
} catch (Exception $e) {
    echo "❌ AuthService Error: " . $e->getMessage() . "<br>";
    die();
}

// Test 3: Load LeaveService
echo "<hr><h2>Test 3: LeaveService</h2>";
try {
    require_once __DIR__ . '/app/LeaveService.php';
    echo "✅ LeaveService loaded<br>";
} catch (Exception $e) {
    echo "❌ LeaveService Error: " . $e->getMessage() . "<br>";
    die();
}

// Test 4: Load CsrfService
echo "<hr><h2>Test 4: CsrfService</h2>";
try {
    require_once __DIR__ . '/app/CsrfService.php';
    echo "✅ CsrfService loaded<br>";
} catch (Exception $e) {
    echo "❌ CsrfService Error: " . $e->getMessage() . "<br>";
    die();
}

// Test 5: Session Check
echo "<hr><h2>Test 5: Session Status</h2>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "Session Status: " . (session_status() === PHP_SESSION_ACTIVE ? "✅ Active" : "❌ Not Active") . "<br>";
echo "User Logged In: " . (isset($_SESSION['user_id']) ? "✅ Yes (ID: " . $_SESSION['user_id'] . ")" : "❌ No") . "<br>";
echo "User Role: " . (isset($_SESSION['role']) ? $_SESSION['role'] : "Not set") . "<br>";

// Test 6: Headers
echo "<hr><h2>Test 6: Headers</h2>";
try {
    require_once __DIR__ . '/config/headers.php';
    echo "✅ Headers loaded<br>";
} catch (Exception $e) {
    echo "❌ Headers Error: " . $e->getMessage() . "<br>";
}

// Test 7: Check if user can access teacher pages
echo "<hr><h2>Test 7: Access Check</h2>";
if (!isset($_SESSION['user_id'])) {
    echo "❌ You are NOT logged in. Please <a href='auth/login.php'>login first</a><br>";
} elseif ($_SESSION['role'] !== 'teacher') {
    echo "❌ You are logged in as: " . $_SESSION['role'] . " (not teacher)<br>";
} else {
    echo "✅ You are logged in as a teacher<br>";
    echo "<a href='teacher/submit-leave.php'>Try accessing submit-leave.php now</a>";
}

echo "<hr><h2>Summary</h2>";
echo "If all tests pass and you're logged in as a teacher, the page should work.<br>";
echo "If you're not logged in, that's why you get HTTP 500 - the page redirects before showing an error.";
?>