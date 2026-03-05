<?php
// config/headers.php
// Security Headers

// Prevent Clickjacking
header("X-Frame-Options: DENY");

// Prevent MIME type sniffing
header("X-Content-Type-Options: nosniff");

// Content Security Policy - Frame ancestors none
header("Content-Security-Policy: frame-ancestors 'none';");

// strict-origin-when-cross-origin is a safe default for Referrer Policy
header("Referrer-Policy: strict-origin-when-cross-origin");

// Strict Transport Security (HSTS) - Enable if HTTPS is on
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
}

// Disable X-Powered-By to hide PHP version
header_remove("X-Powered-By");
?>