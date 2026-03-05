<?php
// admin/export.php
require_once __DIR__ . '/../app/AuthService.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

AuthService::requireRole('admin');

$type = $_GET['type'] ?? 'csv'; // csv or pdf
$period = $_GET['period'] ?? 'today'; // today or monthly

// Calculate date range
if ($period === 'today') {
    $startDate = date('Y-m-d 00:00:00');
    $endDate = date('Y-m-d 23:59:59');
    $filename = 'exit_logs_today_' . date('Y-m-d') . '.' . $type;
} else {
    // Monthly: current month
    $startDate = date('Y-m-01 00:00:00');
    $endDate = date('Y-m-t 23:59:59');
    $filename = 'exit_logs_monthly_' . date('Y-m') . '.' . $type;
}

// Fetch exit logs
$sql = "SELECT el.scan_time, u.username, u.email, lr.reason, el.ip_address, lr.expected_return_at
        FROM exit_logs el 
        JOIN users u ON el.user_id = u.id 
        JOIN leave_requests lr ON el.request_id = lr.id 
        WHERE el.scan_time BETWEEN ? AND ?
        ORDER BY el.scan_time DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$startDate, $endDate]);
$logs = $stmt->fetchAll();

if ($type === 'csv') {
    // CSV Export
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // BOM for Excel UTF-8 support
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers
    fputcsv($output, ['Timestamp', 'Teacher', 'Email', 'Reason', 'Expected Return', 'IP Address']);
    
    // Data rows
    foreach ($logs as $log) {
        fputcsv($output, [
            $log['scan_time'],
            $log['username'],
            $log['email'],
            $log['reason'],
            $log['expected_return_at'],
            $log['ip_address']
        ]);
    }
    
    fclose($output);
    exit;
} else {
    // PDF Export (Simple HTML to PDF using browser print)
    // For production, consider using TCPDF or FPDF
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Exit Logs - <?php echo $period === 'today' ? 'Today' : 'Monthly'; ?></title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #333; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; font-weight: bold; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            @media print {
                body { margin: 0; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <h1>Exit Logs - <?php echo $period === 'today' ? 'Today (' . date('Y-m-d') . ')' : 'Monthly (' . date('Y-m') . ')'; ?></h1>
        <p class="no-print">Generated: <?php echo date('Y-m-d H:i:s'); ?></p>
        
        <table>
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Teacher</th>
                    <th>Email</th>
                    <th>Reason</th>
                    <th>Expected Return</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">No exits recorded for this period.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($log['scan_time']); ?></td>
                            <td><?php echo htmlspecialchars($log['username']); ?></td>
                            <td><?php echo htmlspecialchars($log['email']); ?></td>
                            <td><?php echo htmlspecialchars($log['reason']); ?></td>
                            <td><?php echo htmlspecialchars($log['expected_return_at']); ?></td>
                            <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <script>
            window.onload = function() {
                window.print();
            };
        </script>
    </body>
    </html>
    <?php
    exit;
}
?>





