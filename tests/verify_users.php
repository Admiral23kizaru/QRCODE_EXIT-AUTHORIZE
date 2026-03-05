<?php
// tests/verify_users.php - Manually verify test users
require_once __DIR__ . '/../config/database.php';

$pdo->exec("UPDATE users SET is_verified = 1 WHERE id IN (5, 7)");
echo "Users 5 and 7 have been manually verified.\n";

// Show current status
$stmt = $pdo->query("SELECT id, email, is_verified FROM users");
while ($row = $stmt->fetch()) {
    echo "User {$row['id']}: {$row['email']} - Verified: " . ($row['is_verified'] ? 'YES' : 'NO') . "\n";
}
?>