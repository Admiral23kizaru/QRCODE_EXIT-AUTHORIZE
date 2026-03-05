<?php
// teacher/submit-leave.php
require_once __DIR__ . '/../app/AuthService.php';
require_once __DIR__ . '/../app/LeaveService.php';
require_once __DIR__ . '/../app/CsrfService.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
// require_once __DIR__ . '/../config/headers.php';

AuthService::requireRole('teacher');
$user = AuthService::user();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfService::validate($_POST['csrf_token'] ?? '')) {
        die("CSRF Token Verification Failed");
    }

    $reason = trim($_POST['reason'] ?? '');
    $returnTime = trim($_POST['return_time'] ?? '');

    if (empty($reason) || empty($returnTime)) {
        $error = "Reason and Return Time are required.";
    } else {
        $leaveService = new LeaveService($pdo);

        // Strict Rule: Check if active request exists BEFORE submitting
        // (Double enforcement: Service also checks, but good for UX feedback)
        $userId = $user['user_id'];

        if ($leaveService->getActiveRequest($userId)) {
            $error = "You already have an active leave request.";
        } else {
            // Validate return time format if necessary, generally string is ok for DB if valid datetime
            $expectedReturnAt = date('Y-m-d H:i:s', strtotime($returnTime));

            if ($leaveService->createRequest($userId, $reason, $expectedReturnAt)) {
                header("Location: dashboard.php?msg=submitted");
                exit;
            } else {
                $error = "Failed to submit request.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Leave Request</title>
    <link rel="stylesheet" href="../assets/style.css?v=1.1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="nav-bar">
        <h3><i class="fas fa-paper-plane"></i> Submit Leave</h3>
        <div class="nav-links">
            <a href="dashboard.php" class="btn-secondary"><i class="fas fa-arrow-left"></i> Dashboard</a>
            <a href="../auth/logout.php" class="btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="dashboard-container">
        <div class="login-container" style="max-width: 600px; margin: 0 auto; box-shadow: var(--shadow-lg);">
            <h2 style="border-bottom: 2px solid #f3f4f6; padding-bottom: 1rem; margin-bottom: 1.5rem;"><i
                    class="fas fa-pen-fancy"></i> Request Details</h2>

            <?php if ($error): ?>
                <div class="alert error"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="submit-leave.php">
                <?php echo CsrfService::renderInput(); ?>

                <div class="form-group">
                    <label for="return_time"><i class="fas fa-clock"></i> Expected Return Time</label>
                    <input type="datetime-local" id="return_time" name="return_time" required>
                </div>

                <div class="form-group">
                    <label for="reason"><i class="fas fa-edit"></i> Reason for Leaving</label>
                    <textarea id="reason" name="reason" rows="6" required
                        placeholder="Please provide specific details for your request..."
                        style="resize: vertical;"></textarea>
                </div>

                <button type="submit" class="btn-primary" style="font-size: 1.1rem; padding: 1rem;"><i
                        class="fas fa-check"></i> Submit Request</button>
            </form>
        </div>
    </div>
</body>

</html>