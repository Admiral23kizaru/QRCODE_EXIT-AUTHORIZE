<?php
// test-wrapper.php - Wraps submit-leave.php to catch errors
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<!DOCTYPE html><html><head><title>Error Capture Test</title></head><body>";
echo "<h1>Attempting to load submit-leave.php...</h1><hr>";

// Capture output
ob_start();

try {
    // Set up minimal environment
    $_SERVER['REQUEST_METHOD'] = 'GET'; // Simulate GET request

    // Include the file
    include __DIR__ . '/teacher/submit-leave.php';

    $output = ob_get_clean();
    echo "<h2 style='color:green'>✅ SUCCESS! Page loaded without errors</h2>";
    echo "<hr>";
    echo $output;

} catch (Throwable $e) {
    ob_end_clean();
    echo "<h2 style='color:red'>❌ ERROR CAUGHT!</h2>";
    echo "<pre>";
    echo "Error Type: " . get_class($e) . "\n";
    echo "Message: " . htmlspecialchars($e->getMessage()) . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n\n";
    echo "Stack Trace:\n" . htmlspecialchars($e->getTraceAsString());
    echo "</pre>";
}

echo "</body></html>";
?>