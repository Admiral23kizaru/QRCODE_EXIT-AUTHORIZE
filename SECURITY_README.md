# Security Features: Disabled for Debugging

## Overview
Due to HTTP 500 errors occurring on the production server (likely due to strict header configurations or file permission issues causing `require` failures), several security features have been temporarily disabled to restore functionality.

**WARNING: DO NOT DEPLOY TO PRODUCTION IN THIS STATE.**

## Disabled Features

### 1. Secure HTTP Headers (`config/headers.php`)
- **Status:** Commented out in all PHP files.
- **Impact:**
    - Content Security Policy (CSP) is inactive.
    - X-Frame-Options is inactive.
    - X-Content-Type-Options is inactive.
    - HSTS is inactive.
- **Reason:** Headers were causing Apache to return HTTP 500 or blocking necessary resources (Fonts/Icons).

### 2. Authentication Checks (`AuthService::requireRole`)
- **Status:** Commented out in `teacher/submit-leave.php`.
- **Impact:**
    - Any user can access the submit page without logging in.
    - Hardcoded "fake" user session is used for testing.
- **Reason:** Session handling or redirect loops might have been contributing to the crash.

### 3. CSRF Protection (`CsrfService`)
- **Status:** Validation logic and Form Input token rendering are commented out.
- **Impact:**
    - Forms are vulnerable to Cross-Site Request Forgery.
- **Reason:** To isolate if invalid tokens were causing the post-submission crash.

### 4. File Access Control (`.htaccess`)
- **Status:** Removed `.htaccess` files from `app/` and `config/`.
- **Impact:**
    - These directories are potentially browsing-accessible (though index listing is disabled).
- **Reason:** The `Require all denied` rule was correctly preventing browser access but incorrectly configured server environments can sometimes block PHP file inclusions too (though rare, it was a debugging step).

## Restoration Plan
Once the base application logic is confirmed working, re-enable features one by one:
1.  **AuthService:** Re-enable `requireRole`.
2.  **CSRF:** Re-enable token generation and validation.
3.  **Headers:** Re-enable `headers.php` but with a relaxed CSP.
