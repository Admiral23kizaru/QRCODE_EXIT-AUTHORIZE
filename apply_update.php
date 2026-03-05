<?php
require_once 'config/database.php';

try {
    echo "Checking for 'is_verified' column in 'users' table...\n";
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'is_verified'");
    if ($stmt->rowCount() == 0) {
        echo "Adding 'is_verified' column...\n";
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `is_verified` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_active`");
    } else {
        echo "Column 'is_verified' already exists.\n";
    }

    echo "Checking for 'email_verifications' table...\n";
    $stmt = $pdo->query("SHOW TABLES LIKE 'email_verifications'");
    if ($stmt->rowCount() == 0) {
        echo "Creating 'email_verifications' table...\n";
        $pdo->exec("
            CREATE TABLE `email_verifications` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `user_id` int(11) NOT NULL,
              `otp_hash` varchar(255) NOT NULL,
              `expires_at` datetime NOT NULL,
              `used` tinyint(1) NOT NULL DEFAULT 0,
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`),
              KEY `user_id` (`user_id`),
              CONSTRAINT `fk_verification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
        ");
    } else {
        echo "Table 'email_verifications' already exists.\n";
    }

    echo "Database update complete.\n";

} catch (PDOException $e) {
    echo "Error updating database: " . $e->getMessage() . "\n";
    exit(1);
}
?>