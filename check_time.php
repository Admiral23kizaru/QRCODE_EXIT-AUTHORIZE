<?php
// check_time.php
require_once 'config/database.php';

echo "<h2>Server Time Diagnostic</h2>";
echo "<p><strong>Default Timezone:</strong> " . date_default_timezone_get() . "</p>";
echo "<p><strong>Current Server Time (PHP):</strong> " . date('Y-m-d H:i:s') . "</p>";
echo "<p><strong>Current DB Time (MySQL):</strong> " . $pdo->query("SELECT NOW()")->fetchColumn() . "</p>";
echo "<p><strong>Timestamp (time()):</strong> " . time() . "</p>";

// Check a hypothetical expiry
$expiry = isset($_GET['expiry']) ? $_GET['expiry'] : date('Y-m-d H:i:s', time() + 3600);
echo "<hr>";
echo "<p>Test Expiry String: '$expiry'</p>";
echo "<p>Parsed Expiry Timestamp: " . strtotime($expiry) . "</p>";
echo "<p>Is Expired? " . (strtotime($expiry) < time() ? '<span style="color:red">YES (Expired)</span>' : '<span style="color:green">NO (Valid)</span>') . "</p>";
?>