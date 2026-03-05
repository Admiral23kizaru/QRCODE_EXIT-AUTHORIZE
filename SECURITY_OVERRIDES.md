# Security Configuration

## Email Registration
- **Status**: **RESTRICTED** ✓
- **Rule**: Only `@deped.gov.ph` email addresses are allowed for registration
- **Location**: `app/AuthService.php` line 33-37

## Public Access
- **Status**: `scan/scan-exit.php` is publicly accessible for kiosk use
- **Protected**: All other pages require authentication

## Authentication Flow
1. Teacher registers with `@deped.gov.ph` email
2. OTP sent to email for verification
3. After verification, teacher can log in
4. Admin can approve/reject leave requests
5. Approved teachers receive exit code via email

## For Testing with Non-DepEd Emails
If you need to test with other email domains, modify `app/AuthService.php`:

```php
// Change this:
if ($domain !== 'deped.gov.ph') {

// To allow multiple domains:
$allowedDomains = ['deped.gov.ph', 'nmsc.edu.ph', 'gmail.com'];
if (!in_array($domain, $allowedDomains)) {
```

---
*Last updated: February 9, 2026*
