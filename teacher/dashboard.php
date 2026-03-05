<?php
// Teacher Dashboard - Card-Based Layout (Mirrors Admin)
// teacher/dashboard.php
require_once __DIR__ . '/../app/AuthService.php';
require_once __DIR__ . '/../app/LeaveService.php';
require_once __DIR__ . '/../app/CsrfService.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
// require_once __DIR__ . '/../config/headers.php';

AuthService::requireRole('teacher');
$user = AuthService::user();

$leaveService = new LeaveService($pdo);
$requests = $leaveService->getMyRequests($user['user_id']);
$activeRequest = $leaveService->getActiveRequest($user['user_id']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title>Teacher Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css?v=1.2">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            transition: all 0.3s ease;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .nav-bar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: none;
        }

        .nav-bar h3 {
            color: white;
            font-weight: 600;
        }

        .nav-bar .btn-danger {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
        }

        .nav-bar .btn-danger:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .status-card {
            background: white;
            padding: 2.5rem;
            border-radius: 1.25rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: none;
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .status-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }

        .status-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
        }

        .status-card.pending::before {
            background: linear-gradient(90deg, #f59e0b, #f97316);
        }

        .status-card.approved::before {
            background: linear-gradient(90deg, #10b981, #059669);
        }

        .status-card.rejected::before {
            background: linear-gradient(90deg, #ef4444, #dc2626);
        }

        .status-card.completed::before {
            background: linear-gradient(90deg, #667eea, #764ba2);
        }

        .status-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            display: inline-block;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .status-icon.pending {
            color: #f59e0b;
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
        }

        .status-icon.approved {
            color: #10b981;
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .status-icon.rejected {
            color: #ef4444;
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }

        .status-icon.completed {
            color: #667eea;
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .status-card h2 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .status-card.pending h2 {
            background: linear-gradient(135deg, #f59e0b, #f97316);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .status-card.approved h2 {
            background: linear-gradient(135deg, #10b981, #059669);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .status-card.rejected h2 {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .card-details {
            margin-top: 2rem;
            padding: 1.5rem;
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border-radius: 1rem;
            text-align: left;
            border: 1px solid #e2e8f0;
        }

        .card-details p {
            margin: 0.75rem 0;
            color: var(--text-main);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-details p strong {
            color: #475569;
            min-width: 140px;
        }

        .scan-qr-btn {
            margin-top: 2rem;
            width: 100%;
            padding: 1.25rem;
            font-size: 1.1rem;
            font-weight: 600;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 0.75rem;
            color: white;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
        }

        .scan-qr-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }

        .scan-qr-btn:active {
            transform: translateY(-1px);
        }

        .scan-qr-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        /* Form Enhancements */
        .status-card form {
            margin-top: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: #374151;
            font-size: 0.95rem;
        }

        .form-group label i {
            color: #667eea;
            margin-right: 0.5rem;
        }

        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group input[type="datetime-local"],
        .form-group input[type="time"],
        .form-group textarea {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.75rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group input[readonly] {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            cursor: not-allowed;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group input[type="radio"] {
            width: auto;
            margin-right: 0.5rem;
            accent-color: #667eea;
            min-width: 20px;
            min-height: 20px;
        }

        /* Ensure form groups stack properly on mobile */
        .form-group > div[style*="grid"] {
            display: grid;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 0.75rem;
            padding: 1rem 2rem;
            font-weight: 600;
            color: white;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }

        /* History Table */
        .status-card table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .status-card table thead {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
        }

        .status-card table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #475569;
            border-bottom: 2px solid #e2e8f0;
        }

        .status-card table td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .status-card table tbody tr:hover {
            background: #f8fafc;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-badge.status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-badge.status-approved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-badge.status-completed {
            background: #e0e7ff;
            color: #3730a3;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 0.75rem;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .alert.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Responsive Design - Mobile First Approach */
        
        /* Extra Large Devices (Large Desktops, 1400px and up) */
        @media (min-width: 1400px) {
            .dashboard-container {
                max-width: 1400px;
            }
        }

        /* Large Devices (Desktops, 1200px and up) */
        @media (max-width: 1200px) {
            .dashboard-container {
                max-width: 100%;
                padding: 0 1.5rem;
            }
        }

        /* Medium Devices (Tablets, 992px and down) */
        @media (max-width: 992px) {
            .dashboard-container {
                padding: 0 1.25rem;
            }

            .grid-container {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 1.5rem;
            }

            .status-card {
                padding: 2rem;
            }

            .status-icon {
                width: 80px;
                height: 80px;
                font-size: 3rem;
            }

            .nav-bar {
                padding: 1rem 1.5rem;
            }

            .nav-bar h3 {
                font-size: 1.1rem;
            }
        }

        /* Small Devices (Landscape Phones, 768px and down) */
        @media (max-width: 768px) {
            body {
                background: #f5f7fa;
            }

            .dashboard-container {
                padding: 0 1rem;
                margin: 1rem auto;
            }

            .nav-bar {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
                text-align: center;
            }

            .nav-bar h3 {
                font-size: 1rem;
                margin: 0;
            }

            .nav-bar .nav-links {
                width: 100%;
                display: flex;
                justify-content: center;
            }

            .nav-bar .btn-danger {
                width: auto;
                padding: 0.75rem 1.5rem;
            }

            .grid-container {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .status-card {
                padding: 1.75rem;
                border-radius: 1rem;
            }

            .status-icon {
                width: 80px;
                height: 80px;
                font-size: 2.5rem;
                margin-bottom: 1rem;
            }

            .status-card h2 {
                font-size: 1.5rem;
            }

            .status-card h3 {
                font-size: 1.15rem;
            }

            .card-details {
                padding: 1.25rem;
                margin-top: 1.5rem;
            }

            .card-details p {
                font-size: 0.9rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 0.25rem;
            }

            .card-details p strong {
                min-width: auto;
                margin-bottom: 0.25rem;
            }

            .scan-qr-btn {
                padding: 1rem;
                font-size: 1rem;
            }

            .form-group {
                margin-bottom: 1.25rem;
            }

            .form-group label {
                font-size: 0.9rem;
            }

            .form-group input[type="text"],
            .form-group input[type="date"],
            .form-group input[type="datetime-local"],
            .form-group input[type="time"],
            .form-group textarea {
                padding: 0.75rem;
                font-size: 0.9rem;
            }

            .form-group input[type="radio"] + span {
                font-size: 0.9rem;
            }

            .form-group > div[style*="grid"] {
                grid-template-columns: 1fr !important;
                gap: 0.75rem !important;
            }

            .form-group label[style*="cursor: pointer"] {
                padding: 0.875rem !important;
                min-height: 44px;
                display: flex;
                align-items: center;
            }

            /* Ensure form header icon container is responsive */
            .status-card > div[style*="text-align: center"] > div[style*="display: inline-block"] {
                width: 50px !important;
                height: 50px !important;
            }

            .btn-primary {
                padding: 1rem;
                font-size: 1rem;
            }

            .status-card table {
                font-size: 0.85rem;
            }

            .status-card table th,
            .status-card table td {
                padding: 0.75rem 0.5rem;
            }

            .status-badge {
                font-size: 0.75rem;
                padding: 0.4rem 0.75rem;
            }

            .alert {
                padding: 0.875rem 1rem;
                font-size: 0.9rem;
            }
        }

        /* Extra Small Devices (Portrait Phones, 576px and down) */
        @media (max-width: 576px) {
            .dashboard-container {
                padding: 0 0.75rem;
                margin: 0.75rem auto;
            }

            .nav-bar {
                padding: 0.875rem;
            }

            .nav-bar h3 {
                font-size: 0.95rem;
            }

            .nav-bar .btn-danger {
                padding: 0.625rem 1.25rem;
                font-size: 0.875rem;
            }

            .status-card {
                padding: 1.5rem;
                border-radius: 0.875rem;
            }

            .status-icon {
                width: 70px;
                height: 70px;
                font-size: 2rem;
            }

            .status-card h2 {
                font-size: 1.25rem;
                margin-bottom: 0.75rem;
            }

            .status-card h3 {
                font-size: 1.05rem;
            }

            .status-card p {
                font-size: 0.9rem;
            }

            .card-details {
                padding: 1rem;
            }

            .card-details p {
                font-size: 0.85rem;
                margin: 0.5rem 0;
            }

            .scan-qr-btn {
                padding: 0.875rem;
                font-size: 0.95rem;
            }

            .form-group {
                margin-bottom: 1rem;
            }

            .form-group label {
                font-size: 0.875rem;
                margin-bottom: 0.5rem;
            }

            .form-group input[type="text"],
            .form-group input[type="date"],
            .form-group input[type="datetime-local"],
            .form-group input[type="time"],
            .form-group textarea {
                padding: 0.625rem 0.75rem;
                font-size: 0.875rem;
                border-radius: 0.625rem;
            }

            .form-group textarea {
                min-height: 80px;
            }

            .btn-primary {
                padding: 0.875rem;
                font-size: 0.95rem;
            }

            .status-card table {
                font-size: 0.8rem;
                display: block;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            .status-card table thead,
            .status-card table tbody,
            .status-card table tr {
                display: block;
            }

            .status-card table thead {
                display: none;
            }

            .status-card table tr {
                margin-bottom: 1rem;
                border: 1px solid #e2e8f0;
                border-radius: 0.5rem;
                padding: 0.75rem;
                background: white;
            }

            .status-card table td {
                display: flex;
                justify-content: space-between;
                padding: 0.5rem 0;
                border: none;
                border-bottom: 1px solid #f1f5f9;
            }

            .status-card table td:last-child {
                border-bottom: none;
            }

            .status-card table td::before {
                content: attr(data-label);
                font-weight: 600;
                color: #475569;
                margin-right: 1rem;
            }

            .status-badge {
                font-size: 0.7rem;
                padding: 0.35rem 0.65rem;
            }

            .alert {
                padding: 0.75rem;
                font-size: 0.875rem;
            }

            /* Form header adjustments */
            .status-card > div[style*="text-align: center"] {
                padding-bottom: 1rem !important;
                margin-bottom: 1.5rem !important;
            }

            .status-card > div[style*="text-align: center"] > div[style*="display: inline-block"] {
                width: 50px !important;
                height: 50px !important;
            }

            .status-card > div[style*="text-align: center"] > div[style*="display: inline-block"] i {
                font-size: 1.25rem !important;
            }
        }

        /* Very Small Devices (320px and down) */
        @media (max-width: 320px) {
            .dashboard-container {
                padding: 0 0.5rem;
            }

            .status-card {
                padding: 1.25rem;
            }

            .status-icon {
                width: 60px;
                height: 60px;
                font-size: 1.75rem;
            }

            .status-card h2 {
                font-size: 1.15rem;
            }

            .form-group input[type="text"],
            .form-group input[type="date"],
            .form-group input[type="datetime-local"],
            .form-group input[type="time"],
            .form-group textarea {
                font-size: 0.8rem;
                padding: 0.5rem;
            }
        }

        /* Landscape Orientation for Mobile */
        @media (max-width: 768px) and (orientation: landscape) {
            .status-card {
                padding: 1.5rem;
            }

            .status-icon {
                width: 70px;
                height: 70px;
                font-size: 2.25rem;
            }
        }

        /* Print Styles */
        @media print {
            .nav-bar,
            .scan-qr-btn,
            .btn-primary {
                display: none;
            }

            .status-card {
                box-shadow: none;
                border: 1px solid #000;
                page-break-inside: avoid;
            }
        }

        /* High DPI Displays */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .status-icon {
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            }
        }

        /* Touch Device Optimizations */
        @media (hover: none) and (pointer: coarse) {
            .scan-qr-btn,
            .btn-primary {
                min-height: 44px; /* Minimum touch target size */
                min-width: 44px;
            }

            .form-group input,
            .form-group textarea {
                min-height: 44px;
            }

            .form-group label[style*="cursor: pointer"] {
                min-height: 44px;
                padding: 1rem !important;
            }

            .status-card:hover {
                transform: none; /* Disable hover effects on touch devices */
            }

            .nav-bar .btn-danger {
                min-height: 44px;
                min-width: 44px;
            }
        }

        /* Prevent text size adjustment on iOS */
        @media screen and (max-width: 768px) {
            input[type="text"],
            input[type="date"],
            input[type="datetime-local"],
            input[type="time"],
            textarea,
            select {
                font-size: 16px !important; /* Prevents zoom on iOS */
            }
        }

        /* Smooth scrolling for better mobile experience */
        html {
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
        }

        /* Prevent horizontal scroll */
        body {
            overflow-x: hidden;
            width: 100%;
        }

        /* Ensure containers don't exceed viewport */
        .dashboard-container,
        .status-card {
            max-width: 100%;
            box-sizing: border-box;
        }
    </style>
</head>

<body>
    <div class="nav-bar">
        <h3><i class="fas fa-chalkboard-teacher"></i> Welcome, <?php echo htmlspecialchars($user['username']); ?></h3>
        <div class="nav-links">
            <a href="../auth/logout.php" class="btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="dashboard-container">

        <!-- CARD 1: CURRENT STATUS (ALWAYS VISIBLE) -->
        <div class="status-card <?php echo $activeRequest ? strtolower($activeRequest['status']) : 'no-active'; ?>">
            <?php if (!$activeRequest): ?>
                <div class="status-icon" style="background: linear-gradient(135deg, #e2e8f0, #cbd5e1); color: #64748b; box-shadow: 0 4px 15px rgba(100, 116, 139, 0.2);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2 style="background: linear-gradient(135deg, #64748b, #475569); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">NO ACTIVE REQUEST</h2>
                <p style="color: #64748b; font-size: 1.05rem;">You can submit a new locator slip below.</p>
            <?php elseif ($activeRequest['status'] === 'PENDING'): ?>
                <div class="status-icon pending"><i class="fas fa-hourglass-half"></i></div>
                <h2>🟡 PENDING</h2>
                <p><strong>Badge: Pending Approval</strong></p>
                <p>Your locator slip is awaiting admin approval.</p>
                <div class="card-details">
                    <?php if (!empty($activeRequest['purpose'])): ?>
                        <p><strong>Purpose:</strong> <?php echo htmlspecialchars($activeRequest['purpose']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($activeRequest['expected_return'])): ?>
                        <p><strong>Expected Return:</strong> <?php echo htmlspecialchars($activeRequest['expected_return']); ?></p>
                    <?php endif; ?>
                </div>
            <?php elseif ($activeRequest['status'] === 'APPROVED' && $activeRequest['exit_used'] == 0): ?>
                <div class="status-icon approved"><i class="fas fa-check-circle"></i></div>
                <h2>🟢 APPROVED</h2>
                <p>Your locator slip has been approved.</p>
                <div class="card-details">
                    <?php if (!empty($activeRequest['purpose'])): ?>
                        <p><strong>Purpose:</strong> <?php echo htmlspecialchars($activeRequest['purpose']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($activeRequest['time_out'])): ?>
                        <p><strong>Time Out:</strong> <?php echo htmlspecialchars($activeRequest['time_out']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($activeRequest['expected_return'])): ?>
                        <p><strong>Expected Return:</strong> <?php echo htmlspecialchars($activeRequest['expected_return']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($activeRequest['destination'])): ?>
                        <p><strong>Destination:</strong> <?php echo htmlspecialchars($activeRequest['destination']); ?></p>
                    <?php endif; ?>
                </div>
                <button class="btn-primary scan-qr-btn" onclick="window.open('<?php echo QR_TARGET_URL; ?>', '_blank');">
                    <i class="fas fa-qrcode"></i> Scan Exit QR
                </button>
            <?php elseif ($activeRequest['status'] === 'REJECTED'): ?>
                <div class="status-icon rejected"><i class="fas fa-times-circle"></i></div>
                <h2>🔴 REJECTED</h2>
                <p><strong>Badge: Rejected</strong></p>
                <p>Your locator slip has been rejected. Please contact administration.</p>
            <?php elseif ($activeRequest['exit_used'] == 1 && $activeRequest['return_used'] == 0): ?>
                <div class="status-icon" style="background: linear-gradient(135deg, #fef3c7, #fde68a); color: #f59e0b; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);">
                    <i class="fas fa-walking"></i>
                </div>
                <h2 style="background: linear-gradient(135deg, #f59e0b, #f97316); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">🚶 CURRENTLY OUTSIDE</h2>
                <p style="color: #64748b; font-size: 1.05rem;">You are currently outside the premises.</p>
                <div class="card-details">
                    <?php if (!empty($activeRequest['exit_time'])): ?>
                        <p><strong>Exited At:</strong> <?php echo date('M d, h:i A', strtotime($activeRequest['exit_time'])); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($activeRequest['expected_return'])): ?>
                        <p><strong>Expected Return:</strong> <?php echo htmlspecialchars($activeRequest['expected_return']); ?></p>
                    <?php endif; ?>
                </div>
                <button class="btn-primary scan-qr-btn" onclick="window.open('<?php echo BASE_URL; ?>/scan/scan-return.php', '_blank');">
                    <i class="fas fa-qrcode"></i> Scan Return QR
                </button>
            <?php elseif ($activeRequest['return_used'] == 1): ?>
                <div class="status-icon completed"><i class="fas fa-check-double"></i></div>
                <h2>✅ RETURNED</h2>
                <p><strong>Badge: Completed</strong></p>
                <p>You have successfully returned.</p>
            <?php endif; ?>
        </div>


        <!-- CARD 3: LEAVE HISTORY (READ-ONLY) -->
        <div class="status-card" style="text-align: left;">
            <h3><i class="fas fa-history"></i> Leave History</h3>
            <p style="color: var(--text-muted); margin-bottom: 1rem;">Last 5 requests</p>
            <?php if (empty($requests)): ?>
                <p class="text-muted">No history found.</p>
            <?php else: ?>
                <table style="width: 100%; margin-top: 1rem;">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reason</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $count = 0;
                        foreach ($requests as $req):
                            if ($count >= 5)
                                break;
                            $count++;
                            ?>
                            <tr>
                                <td data-label="Date"><?php echo date('M d, H:i', strtotime($req['created_at'])); ?></td>
                                <td data-label="Reason"><?php echo htmlspecialchars(substr($req['reason'] ?? ($req['purpose'] ?? ''), 0, 50)) . (strlen($req['reason'] ?? ($req['purpose'] ?? '')) > 50 ? '...' : ''); ?>
                                </td>
                                <td data-label="Status"><span
                                        class="status-badge status-<?php echo strtolower($req['status']); ?>"><?php echo $req['status']; ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- LOCATOR SLIP FORM (Only if no active request) -->
        <?php if (!$activeRequest): ?>
            <div class="status-card" style="text-align: left; max-width: 800px; margin: 0 auto;">
                <div style="text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 2px solid #e2e8f0;">
                    <div style="display: inline-block; background: linear-gradient(135deg, #667eea, #764ba2); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
                        <i class="fas fa-file-alt" style="color: white; font-size: 1.5rem;"></i>
                    </div>
                    <h3 style="background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin: 0;">Locator Slip Form</h3>
                    <p style="color: #64748b; margin-top: 0.5rem;">Fill out all required fields to submit your request</p>
                </div>
                <?php if (isset($_GET['msg']) && $_GET['msg'] === 'submitted'): ?>
                    <div class="alert success">Locator slip submitted successfully!</div>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert error"><?php echo htmlspecialchars($_GET['error']); ?></div>
                <?php endif; ?>

                <form method="POST" action="submit-locator-slip.php" style="margin-top: 1.5rem;">
                    <?php echo CsrfService::renderInput(); ?>
                    
                    <div class="form-group">
                        <label for="date_filing"><i class="fas fa-calendar"></i> Date of Filing</label>
                        <input type="date" id="date_filing" name="date_filing" 
                            value="<?php echo date('Y-m-d'); ?>" readonly style="background-color: #f3f4f6;">
                    </div>

                    <div class="form-group">
                        <label for="name"><i class="fas fa-user"></i> Name</label>
                        <input type="text" id="name" name="name" 
                            value="<?php echo htmlspecialchars($user['username']); ?>" readonly 
                            style="background-color: #f3f4f6;">
                    </div>

                    <div class="form-group">
                        <label for="position"><i class="fas fa-briefcase"></i> Position / Designation</label>
                        <input type="text" id="position" name="position" required 
                            placeholder="e.g., Teacher I, Master Teacher">
                    </div>

                    <div class="form-group">
                        <label for="station"><i class="fas fa-building"></i> Permanent Station</label>
                        <input type="text" id="station" name="station" required 
                            placeholder="e.g., DepEd Division Office">
                    </div>

                    <div class="form-group">
                        <label for="purpose"><i class="fas fa-edit"></i> Purpose of Travel</label>
                        <textarea id="purpose" name="purpose" rows="4" required 
                            placeholder="Describe the purpose of your travel..."
                            style="resize: vertical;"></textarea>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-check-square"></i> Official Type</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 0.5rem;">
                            <label style="display: flex; align-items: center; gap: 0.75rem; font-weight: normal; padding: 1rem; border: 2px solid #e5e7eb; border-radius: 0.75rem; cursor: pointer; transition: all 0.3s ease; background: white;">
                                <input type="radio" name="official_type" value="Official Business" required style="width: auto;">
                                <span><i class="fas fa-briefcase" style="color: #667eea; margin-right: 0.5rem;"></i>Official Business</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.75rem; font-weight: normal; padding: 1rem; border: 2px solid #e5e7eb; border-radius: 0.75rem; cursor: pointer; transition: all 0.3s ease; background: white;">
                                <input type="radio" name="official_type" value="Official Time" required style="width: auto;">
                                <span><i class="fas fa-clock" style="color: #667eea; margin-right: 0.5rem;"></i>Official Time</span>
                            </label>
                        </div>
                        <style>
                            .form-group input[type="radio"]:checked + span {
                                color: #667eea;
                                font-weight: 600;
                            }
                            .form-group label:has(input[type="radio"]:checked) {
                                border-color: #667eea;
                                background: linear-gradient(135deg, #f8fafc, #f1f5f9);
                                box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
                            }
                        </style>
                    </div>

                    <div class="form-group">
                        <label for="date_time"><i class="fas fa-calendar-alt"></i> Date & Time</label>
                        <input type="datetime-local" id="date_time" name="date_time" required>
                    </div>

                    <div class="form-group">
                        <label for="time_out"><i class="fas fa-clock"></i> Time Out</label>
                        <input type="time" id="time_out" name="time_out" required>
                    </div>

                    <div class="form-group">
                        <label for="expected_return"><i class="fas fa-clock"></i> Expected Return</label>
                        <input type="time" id="expected_return" name="expected_return" required>
                    </div>

                    <div class="form-group">
                        <label for="destination"><i class="fas fa-map-marker-alt"></i> Destination</label>
                        <input type="text" id="destination" name="destination" required 
                            placeholder="Where are you going?">
                    </div>

                    <button type="submit" class="btn-primary" style="width: 100%; padding: 1.25rem; margin-top: 2rem; font-size: 1.1rem;">
                        <i class="fas fa-paper-plane"></i> Submit Locator Slip
                    </button>
                </form>
            </div>
        <?php endif; ?>

    </div>
</body>

</html>