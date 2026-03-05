<?php
// admin/reports.php
require_once __DIR__ . '/../app/AuthService.php';
require_once __DIR__ . '/../config/database.php';
// require_once __DIR__ . '/../config/headers.php';

AuthService::requireRole('admin');

// Fetch Exit Logs
$sql = "SELECT el.*, u.username, lr.reason 
        FROM exit_logs el 
        JOIN users u ON el.user_id = u.id 
        JOIN leave_requests lr ON el.request_id = lr.id 
        ORDER BY el.scan_time DESC";
$stmt = $pdo->query($sql);
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exit Reports</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>
    <div class="nav-bar">
        <h3>Exit Logs</h3>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="../auth/logout.php" class="btn-danger">Logout</a>
        </div>
    </div>

    <div class="dashboard-container">
        <h2>Exit History</h2>

        <?php if (empty($logs)): ?>
            <p>No exits recorded yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Reason for Leave</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td>
                                <?php echo date('Y-m-d H:i:s', strtotime($log['scan_time'])); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($log['username']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($log['reason']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($log['ip_address']); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>

</html>