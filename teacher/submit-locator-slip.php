<?php
// teacher/submit-locator-slip.php
require_once __DIR__ . '/../app/AuthService.php';
require_once __DIR__ . '/../app/LeaveService.php';
require_once __DIR__ . '/../app/CsrfService.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

AuthService::requireRole('teacher');
$user = AuthService::user();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfService::validate($_POST['csrf_token'] ?? '')) {
        die("CSRF Token Verification Failed");
    }

    // Collect all form data
    $data = [
        'position' => trim($_POST['position'] ?? ''),
        'station' => trim($_POST['station'] ?? ''),
        'purpose' => trim($_POST['purpose'] ?? ''),
        'official_type' => trim($_POST['official_type'] ?? ''),
        'date_time' => trim($_POST['date_time'] ?? ''),
        'time_out' => trim($_POST['time_out'] ?? ''),
        'expected_return' => trim($_POST['expected_return'] ?? ''),
        'destination' => trim($_POST['destination'] ?? '')
    ];

    // Validate required fields
    $required = ['position', 'station', 'purpose', 'date_time', 'time_out', 'expected_return', 'destination'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            $error = "All fields are required.";
            break;
        }
    }

    if (empty($error)) {
        $leaveService = new LeaveService($pdo);
        $userId = $user['user_id'];

        $result = $leaveService->createLocatorSlip($userId, $data);

        if ($result['success']) {
            header("Location: dashboard.php?msg=submitted");
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

header("Location: dashboard.php?error=" . urlencode($error));
exit;
?>



