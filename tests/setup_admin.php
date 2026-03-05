<?php
// tests/setup_admin.php - Verify admin account
require_once __DIR__ . '/../config/database.php';

echo "=== ADMIN ACCOUNT SETUP ===\n\n";

// 1. Verify admin account
$pdo->exec("UPDATE users SET is_verified = 1 WHERE role = 'admin'");
echo "✓ Admin accounts marked as verified\n\n";

// 2. Show admin accounts
echo "Current Admin Accounts:\n";
$stmt = $pdo->query("SELECT id, username, email, is_verified FROM users WHERE role = 'admin'");
while ($row = $stmt->fetch()) {
    $verified = $row['is_verified'] ? '✓' : '✗';
    echo "  - {$row['email']} (Verified: $verified)\n";
}

echo "\n=== LOGIN URL ===\n";
echo "http://10.0.0.35:8080/QRCODE_EXIT/auth/login.php\n";
?>