<?php
// admin/dashboard.php
require_once __DIR__ . '/../app/AuthService.php';
require_once __DIR__ . '/../app/LeaveService.php';
require_once __DIR__ . '/../app/CsrfService.php';
require_once __DIR__ . '/../config/database.php';
// require_once __DIR__ . '/../config/headers.php';

AuthService::requireRole('admin');
$user = AuthService::user();

$leaveService = new LeaveService($pdo);
$pendingRequests = $leaveService->getPendingRequests();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css?v=1.1">
    <style>
        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .request-card {
            background: white;
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: transform 0.2s;
        }

        .request-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #f3f4f6;
        }

        .user-info {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--text-main);
        }

        .time-info {
            font-size: 0.85rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .reason-box {
            background: #F9FAFB;
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.25rem;
            font-style: italic;
            color: var(--text-main);
        }

        .request-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <div class="nav-bar">
        <h3><i class="fas fa-user-shield"></i> Admin Panel</h3>
        <div class="nav-links">
            <a href="reports.php" class="btn-secondary"><i class="fas fa-file-alt"></i> Reports</a>
            <a href="../auth/logout.php" class="btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="dashboard-container">

        <!-- 1. Status Summary Cards -->
        <?php $stats = $leaveService->getSummaryStats(); ?>
        <div class="grid-container" style="margin-bottom: 2rem;">
            <div class="request-card" style="text-align: center;">
                <h3 style="margin-bottom: 0.5rem; color: var(--warning-color);"><?php echo $stats['pending']; ?></h3>
                <span class="text-muted">Pending Requests</span>
            </div>
            <div class="request-card" style="text-align: center;">
                <h3 style="margin-bottom: 0.5rem; color: var(--success-color);"><?php echo $stats['approved_today']; ?>
                </h3>
                <span class="text-muted">Approved Today</span>
            </div>
            <div class="request-card" style="text-align: center;">
                <h3 style="margin-bottom: 0.5rem; color: var(--primary-color);"><?php echo $stats['outside']; ?></h3>
                <span class="text-muted">Currently Outside</span>
            </div>
            <div class="request-card" style="text-align: center;">
                <h3 style="margin-bottom: 0.5rem; color: var(--danger-color);"><?php echo $stats['overdue']; ?></h3>
                <span class="text-muted">Overdue Returns</span>
            </div>
        </div>

        <h2><i class="fas fa-clock"></i> Pending Approvals</h2>

        <?php if (isset($_GET['msg'])): ?>
            <div class="alert success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['msg']); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($pendingRequests)): ?>
            <div class="alert"><i class="fas fa-check-double"></i> All caught up! No pending requests.</div>
        <?php else: ?>
            <div class="grid-container">
                <?php foreach ($pendingRequests as $req): ?>
                    <div class="request-card">
                        <div class="request-header">
                            <span class="user-info"><i class="fas fa-user"></i>
                                <?php echo htmlspecialchars($req['username']); ?></span>
                            <span class="time-info"><i class="far fa-clock"></i>
                                <?php echo date('M d, H:i', strtotime($req['created_at'])); ?></span>
                        </div>
                        <div style="margin-bottom: 1rem; font-size: 0.9rem; color: #4b5563;">
                            <p><strong>Date of Filing:</strong> <?php echo date('M d, Y', strtotime($req['created_at'])); ?></p>
                            <?php if (!empty($req['purpose'])): ?>
                                <p><strong>Purpose:</strong> <?php echo htmlspecialchars($req['purpose']); ?></p>
                            <?php elseif (!empty($req['reason'])): ?>
                                <p><strong>Purpose:</strong> <?php echo htmlspecialchars($req['reason']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($req['time_out'])): ?>
                                <p><strong>Time Out:</strong> <?php echo htmlspecialchars($req['time_out']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($req['expected_return'])): ?>
                                <p><strong>Expected Return:</strong> <?php echo htmlspecialchars($req['expected_return']); ?></p>
                            <?php elseif (!empty($req['expected_return_at'])): ?>
                                <p><strong>Expected Return:</strong> <?php echo date('M d, h:i A', strtotime($req['expected_return_at'])); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($req['destination'])): ?>
                                <p><strong>Destination:</strong> <?php echo htmlspecialchars($req['destination']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div style="margin-bottom: 1rem;">
                            <button type="button" class="btn-secondary" style="width: 100%; margin-bottom: 0.5rem;" 
                                onclick="showFullSlip(<?php echo htmlspecialchars(json_encode($req)); ?>)">
                                <i class="fas fa-eye"></i> View Full Slip
                            </button>
                        </div>
                        <div class="request-actions">
                            <form method="POST" action="approve-leave.php" style="flex:1;">
                                <?php echo CsrfService::renderInput(); ?>
                                <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" class="status-badge status-approved btn-sm"
                                    style="width:100%; border:none;"><i class="fas fa-check"></i> Approve</button>
                            </form>

                            <form method="POST" action="approve-leave.php" style="flex:1;">
                                <?php echo CsrfService::renderInput(); ?>
                                <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="status-badge status-rejected btn-sm"
                                    style="width:100%; border:none;"><i class="fas fa-times"></i> Reject</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- 3. Currently Outside Table -->
        <h2 style="margin-top: 3rem; color: var(--danger-color);"><i class="fas fa-walking"></i> Currently Outside</h2>
        <?php $outside = $leaveService->getCurrentlyOutside(); ?>
        <?php if (empty($outside)): ?>
            <p class="text-muted">No teachers currently outside.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Teacher</th>
                        <th>Exit Time</th>
                        <th>Expected Return</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($outside as $row):
                        $expectedReturnTime = !empty($row['expected_return']) ? $row['expected_return'] : 
                            (!empty($row['expected_return_at']) ? date('H:i', strtotime($row['expected_return_at'])) : 'N/A');
                        $exitTime = !empty($row['exit_time']) ? date('H:i', strtotime($row['exit_time'])) : 'N/A';
                        $isOverdue = false;
                        if (!empty($row['expected_return']) && !empty($row['exit_time'])) {
                            $exitDateTime = new DateTime($row['exit_time']);
                            $returnTime = explode(':', $row['expected_return']);
                            $expectedDateTime = clone $exitDateTime;
                            $expectedDateTime->setTime((int)$returnTime[0], (int)$returnTime[1]);
                            $isOverdue = $expectedDateTime < new DateTime();
                        }
                        $rowClass = $isOverdue ? 'style="background-color: #fee2e2;"' : '';
                        ?>
                        <tr <?php echo $rowClass; ?>>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo $exitTime; ?></td>
                            <td><?php echo htmlspecialchars($expectedReturnTime); ?></td>
                            <td>
                                <?php if ($isOverdue): ?>
                                    <span class="status-badge status-rejected">OVERDUE</span>
                                <?php else: ?>
                                    <span class="status-badge status-approved">OUT</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- 4. Exit Log Feed -->
        <h2 style="margin-top: 3rem;"><i class="fas fa-list-alt"></i> Exit Log Feed</h2>
        
        <!-- Export Buttons -->
        <div style="margin-bottom: 1rem; display: flex; gap: 1rem; flex-wrap: wrap;">
            <a href="export.php?type=pdf&period=today" class="btn-secondary" target="_blank">
                <i class="fas fa-file-pdf"></i> Export Today (PDF)
            </a>
            <a href="export.php?type=csv&period=today" class="btn-secondary">
                <i class="fas fa-file-csv"></i> Export Today (CSV)
            </a>
            <a href="export.php?type=pdf&period=monthly" class="btn-secondary" target="_blank">
                <i class="fas fa-file-pdf"></i> Export Monthly (PDF)
            </a>
            <a href="export.php?type=csv&period=monthly" class="btn-secondary">
                <i class="fas fa-file-csv"></i> Export Monthly (CSV)
            </a>
        </div>
        
        <?php $logs = $leaveService->getExitLogs(20); ?>
        <table>
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Teacher</th>
                    <th>Leave ID</th>
                    <th>Action</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td style="font-family: monospace;"><?php echo date('Y-m-d H:i:s', strtotime($log['scan_time'])); ?>
                        </td>
                        <td><?php echo htmlspecialchars($log['username']); ?></td>
                        <td style="font-family: monospace;">#<?php echo htmlspecialchars($log['request_id'] ?? $log['id']); ?></td>
                        <td><span class="status-badge status-approved">EXIT</span></td>
                        <td style="font-family: monospace;"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>

    <!-- Modal for Full Slip View -->
    <div id="slipModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; overflow-y: auto;">
        <div style="max-width: 800px; margin: 2rem auto; background: white; padding: 2rem; border-radius: 0.75rem; box-shadow: var(--shadow-xl);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2><i class="fas fa-file-alt"></i> Locator Slip</h2>
                <button onclick="closeSlipModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div id="slipContent"></div>
        </div>
    </div>

    <script>
        function showFullSlip(data) {
            const modal = document.getElementById('slipModal');
            const content = document.getElementById('slipContent');
            
            content.innerHTML = `
                <div style="border: 2px solid #e5e7eb; padding: 2rem; border-radius: 0.5rem;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb; font-weight: bold; width: 40%;">Date of Filing:</td>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb;">${new Date(data.created_at).toLocaleDateString()}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Name:</td>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb;">${escapeHtml(data.username)}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Position / Designation:</td>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb;">${escapeHtml(data.position || 'N/A')}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Permanent Station:</td>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb;">${escapeHtml(data.station || 'N/A')}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Purpose of Travel:</td>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb;">${escapeHtml(data.purpose || data.reason || 'N/A')}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Official Type:</td>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb;">${escapeHtml(data.official_type || 'N/A')}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Date & Time:</td>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb;">${data.date_time ? new Date(data.date_time).toLocaleString() : 'N/A'}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Time Out:</td>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb;">${escapeHtml(data.time_out || 'N/A')}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Expected Return:</td>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb;">${escapeHtml(data.expected_return || 'N/A')}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb; font-weight: bold;">Destination:</td>
                            <td style="padding: 0.75rem; border-bottom: 1px solid #e5e7eb;">${escapeHtml(data.destination || 'N/A')}</td>
                        </tr>
                    </table>
                </div>
            `;
            
            modal.style.display = 'block';
        }
        
        function closeSlipModal() {
            document.getElementById('slipModal').style.display = 'none';
        }
        
        function escapeHtml(text) {
            if (!text) return 'N/A';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Close modal when clicking outside
        document.getElementById('slipModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeSlipModal();
            }
        });
    </script>
</body>

</html>