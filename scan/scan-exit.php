<?php
// scan/scan-exit.php
// REDIRECT: This file redirects to the merged kiosk-display.php
// Kept for backward compatibility and QR code target
require_once __DIR__ . '/../config/security.php';

// Use absolute URL for redirect to ensure it works from any context
$redirectUrl = BASE_URL . '/scan/kiosk-display.php?form=1';
header("Location: " . $redirectUrl);
exit;
?>
