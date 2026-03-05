<?php
// tests/reset_admin.php
// Manually update the Admin password to 'admin123'

require_once __DIR__ . '/../config/database.php';

echo "=== ADMIN PASSWORD RESET ===\n\n";

$email = 'admin@school.edu';
$newPassword = 'admin123';
$hash = password_hash($newPassword, PASSWORD_DEFAULT);

// Update user with this email
$stmt = $pdo->prepare("UPDATE users SET password = ?, role = 'admin', is_active = 1 WHERE email = ?");
$result = $stmt->execute([$hash, $email]);

if ($result && $stmt->rowCount() > 0) {
    echo "✅ Password updated for: $email\n";
    echo "   New Password: $newPassword\n";
} else {
    echo "❌ Failed to update. User may not exist.\n";
    // Try to CREATE if not exists
    $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role, is_active, is_verified) VALUES (?, ?, ?, 'admin', 1, 1)");
    try {
        $stmt->execute(['Administrator', $hash, $email]);
        echo "✅ CREATED new admin user: $email\n";
    } catch (Exception $e) {
        echo "❌ Create also failed: " . $e->getMessage() . "\n";
    }
}
?>