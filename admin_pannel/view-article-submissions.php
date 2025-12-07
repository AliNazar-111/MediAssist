<?php
// Start session
session_start();



// Include database connection
require_once 'config.php';
// Add this near the top of the file, after the database connection include:
require_once '../includes/email-functions.php';

// Process resend notification request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_notification'])) {
    $submission_id = (int)$_POST['submission_id'];

    $stmt = $conn->query("SELECT status, name, email, title, notes FROM article_submissions WHERE id = $submission_id");
    $submission = $stmt->fetch();

    if ($submission && ($submission['status'] === 'approved' || $submission['status'] === 'rejected')) {
        $emailSent = sendSubmissionStatusEmail($submission, $submission['status'], $submission['notes']);

        $sentValue = $emailSent ? 1 : 0;
        $conn->exec("UPDATE article_submissions SET notification_sent = $sentValue WHERE id = $submission_id");

        if ($emailSent) {
            $success_message = "Notification email resent successfully.";
        } else {
            $error_message = "Failed to resend notification email.";
            error_log("Failed to resend email notification to " . $submission['email']);
        }

        $stmt = $conn->query("SELECT s.*, c.name as category_name 
                              FROM article_submissions s 
                              LEFT JOIN categories c ON s.category_id = c.id 
                              ORDER BY s.submission_date DESC");
        $submissions = $stmt->fetchAll();
    } else {
        $error_message = "Invalid submission or status for notification.";
    }
}

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $submission_id = (int)$_POST['submission_id'];
    $status = $_POST['status'];
    $notes = $_POST['notes'];

    $stmt = $conn->query("SELECT status, name, email, title FROM article_submissions WHERE id = $submission_id");
    $submission = $stmt->fetch();

    $statusChanged = $submission && $submission['status'] !== $status;

    $conn->exec("UPDATE article_submissions SET status = '$status', notes = '$notes' WHERE id = $submission_id");

    $success_message = "Submission status updated successfully.";

    if ($statusChanged && ($status === 'approved' || $status === 'rejected')) {
        $emailSent = sendSubmissionStatusEmail($submission, $status, $notes);

        $sentValue = $emailSent ? 1 : 0;
        $conn->exec("UPDATE article_submissions SET notification_sent = $sentValue WHERE id = $submission_id");

        if ($emailSent) {
            $success_message .= " Notification email sent to the user.";
        } else {
            $success_message .= " However, the notification email could not be sent.";
            error_log("Failed to send email notification to " . $submission['email']);
        }
    }

    $stmt = $conn->query("SELECT s.*, c.name as category_name 
                          FROM article_submissions s 
                          LEFT JOIN categories c ON s.category_id = c.id 
                          ORDER BY s.submission_date DESC");
    $submissions = $stmt->fetchAll();
}

// Get all submissions (default load)
if (!isset($submissions)) {
    $stmt = $conn->query("SELECT s.*, c.name as category_name 
                          FROM article_submissions s 
                          LEFT JOIN categories c ON s.category_id = c.id 
                          ORDER BY s.submission_date DESC");
    $submissions = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Article Submissions - MediAssist Admin</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            /* Enhanced Color Palette */
            --primary: #667eea;
            --primary-dark: #5a67d8;
            --primary-light: #e6f3ff;
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            
            --secondary: #f093fb;
            --secondary-dark: #f093fb;
            --secondary-light: #fdf2f8;
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            
            --accent: #4facfe;
            --accent-dark: #00f2fe;
            --accent-light: #e0f7ff;
            --accent-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            
            --success: #10b981;
            --success-light: #d1fae5;
            --warning: #f59e0b;
            --warning-light: #fef3c7;
            --danger: #ef4444;
            --danger-light: #fee2e2;
            
            --dark: #1f2937;
            --gray-900: #111827;
            --gray-800: #1f2937;
            --gray-700: #374151;
            --gray-600: #4b5563;
            --gray-500: #6b7280;
            --gray-400: #9ca3af;
            --gray-300: #d1d5db;
            --gray-200: #e5e7eb;
            --gray-100: #f3f4f6;
            --gray-50: #f9fafb;
            --white: #ffffff;
            
            /* Enhanced Shadows */
            --shadow-xs: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-2xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            
            /* Enhanced Border Radius */
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            --radius-2xl: 1.5rem;
            --radius-full: 9999px;
            
            /* Enhanced Transitions */
            --transition-fast: 150ms ease-in-out;
            --transition-normal: 300ms ease-in-out;
            --transition-slow: 500ms ease-in-out;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            line-height: 1.6;
            color: var(--gray-800);
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-feature-settings: 'kern' 1, 'liga' 1;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* Enhanced Admin Header */
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #4facfe 100%);
            color: var(--white);
            padding: 1.5rem 0;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-xl);
        }

        .admin-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 8s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .admin-header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 2;
        }

        .admin-title {
            font-size: 1.75rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .admin-title::before {
            content: '⚡';
            font-size: 2rem;
            filter: drop-shadow(0 2px 4px rgba(255, 255, 255, 0.3));
        }

        .admin-actions {
            display: flex;
            gap: 1rem;
        }

        .admin-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.15);
            color: var(--white);
            border-radius: var(--radius-lg);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: var(--transition-normal);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .admin-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Enhanced Admin Content */
        .admin-content {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-2xl);
            padding: 3rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }

        .admin-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--primary-gradient);
            opacity: 0.02;
            z-index: 1;
        }

        .admin-content > * {
            position: relative;
            z-index: 2;
        }

        .admin-section-title {
            font-size: 2.25rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gray-200);
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
        }

        /* Enhanced Table Styles */
        .table-container {
            background: var(--white);
            border-radius: var(--radius-2xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--gray-200);
            margin-top: 2rem;
        }

        .submissions-table {
            width: 100%;
            border-collapse: collapse;
        }

        .submissions-table th,
        .submissions-table td {
            padding: 1.5rem 1.25rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }

        .submissions-table th {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            font-weight: 700;
            color: var(--gray-700);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .submissions-table tbody tr {
            transition: var(--transition-normal);
        }

        .submissions-table tbody tr:hover {
            background: linear-gradient(135deg, var(--primary-light) 0%, rgba(102, 126, 234, 0.05) 100%);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        .submissions-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Enhanced Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            position: relative;
            overflow: hidden;
        }

        .status-badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            opacity: 0.1;
            z-index: 1;
        }

        .status-badge > * {
            position: relative;
            z-index: 2;
        }

        .status-pending {
            background: linear-gradient(135deg, var(--warning-light) 0%, rgba(245, 158, 11, 0.1) 100%);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .status-pending::before {
            background: var(--warning);
        }

        .status-approved {
            background: linear-gradient(135deg, var(--success-light) 0%, rgba(16, 185, 129, 0.1) 100%);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .status-approved::before {
            background: var(--success);
        }

        .status-rejected {
            background: linear-gradient(135deg, var(--danger-light) 0%, rgba(239, 68, 68, 0.1) 100%);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .status-rejected::before {
            background: var(--danger);
        }

        /* Enhanced Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            margin: 5% auto;
            padding: 0;
            border-radius: var(--radius-2xl);
            width: 90%;
            max-width: 700px;
            box-shadow: var(--shadow-2xl);
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from { 
                opacity: 0;
                transform: translateY(-50px) scale(0.95);
            }
            to { 
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--primary-gradient);
            opacity: 0.02;
            z-index: 1;
        }

        .modal-content > * {
            position: relative;
            z-index: 2;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-light) 0%, rgba(102, 126, 234, 0.1) 100%);
            padding: 2rem;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 1.75rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
        }

        .close-modal {
            background: var(--white);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-full);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.25rem;
            color: var(--gray-600);
            transition: var(--transition-normal);
        }

        .close-modal:hover {
            background: var(--danger);
            color: var(--white);
            border-color: var(--danger);
            transform: scale(1.1);
        }

        .modal-body {
            padding: 2rem;
        }

        /* Enhanced Form Styles */
        .form-group {
            margin-bottom: 2rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: var(--gray-700);
            font-size: 1rem;
        }

        .form-control {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-xl);
            font-size: 1rem;
            font-family: inherit;
            color: var(--gray-800);
            background: var(--white);
            transition: var(--transition-normal);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-1px);
        }

        .form-control select {
            height: 3.5rem;
            cursor: pointer;
        }

        .form-control textarea {
            min-height: 120px;
            resize: vertical;
        }

        /* Enhanced Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius-lg);
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-normal);
            text-decoration: none;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: var(--transition-normal);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: var(--white);
        }

        .btn-secondary {
            background: var(--secondary-gradient);
            color: var(--white);
        }

        .btn-view {
            background: linear-gradient(135deg, var(--gray-100) 0%, var(--gray-200) 100%);
            color: var(--gray-700);
            border: 2px solid var(--gray-300);
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        .btn-view:hover {
            background: linear-gradient(135deg, var(--gray-200) 0%, var(--gray-300) 100%);
        }

        /* Enhanced Alert Messages */
        .alert {
            padding: 1.5rem;
            border-radius: var(--radius-xl);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            opacity: 0.05;
            z-index: 1;
        }

        .alert > * {
            position: relative;
            z-index: 2;
        }

        .alert-success {
            background: linear-gradient(135deg, var(--success-light) 0%, rgba(16, 185, 129, 0.1) 100%);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: var(--success);
        }

        .alert-success::before {
            background: var(--success);
        }

        .alert-danger {
            background: linear-gradient(135deg, var(--danger-light) 0%, rgba(239, 68, 68, 0.1) 100%);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }

        .alert-danger::before {
            background: var(--danger);
        }

        .alert-info {
            background: linear-gradient(135deg, var(--accent-light) 0%, rgba(79, 172, 254, 0.1) 100%);
            border: 1px solid rgba(79, 172, 254, 0.2);
            color: var(--accent);
        }

        .alert-info::before {
            background: var(--accent);
        }

        /* Enhanced Submission Details */
        .submission-details {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            padding: 2rem;
            border-radius: var(--radius-xl);
            margin-bottom: 2rem;
            border: 1px solid var(--gray-200);
        }

        .submission-details h3 {
            margin: 0 0 1.5rem 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gray-800);
        }

        .submission-details p {
            margin-bottom: 1rem;
            color: var(--gray-600);
            line-height: 1.6;
        }

        .submission-details strong {
            font-weight: 700;
            color: var(--gray-800);
        }

        /* Enhanced Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.75rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            padding-top: 2rem;
            border-top: 1px solid var(--gray-200);
        }

        /* Enhanced Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            border-radius: var(--radius-2xl);
            border: 2px dashed var(--gray-300);
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--gray-600);
            font-weight: 600;
        }

        .empty-state p {
            color: var(--gray-500);
            font-size: 1.1rem;
            max-width: 400px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .empty-state::before {
            content: '📝';
            font-size: 4rem;
            display: block;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Enhanced Text Utilities */
        .text-muted {
            color: var(--gray-500);
            font-weight: 500;
        }

        .text-success {
            color: var(--success);
            font-weight: 600;
        }

        .text-danger {
            color: var(--danger);
            font-weight: 600;
        }

        /* Enhanced Responsive Design */
        @media (max-width: 1024px) {
            .container {
                padding: 0 1rem;
            }
            
            .admin-content {
                padding: 2rem;
            }
            
            .submissions-table th,
            .submissions-table td {
                padding: 1rem 0.75rem;
            }
        }

        @media (max-width: 768px) {
            .admin-header-container {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .admin-actions {
                flex-wrap: wrap;
                justify-content: center;
            }

            .admin-section-title {
                font-size: 1.75rem;
            }

            .modal-content {
                width: 95%;
                margin: 2% auto;
            }

            .modal-header,
            .modal-body {
                padding: 1.5rem;
            }

            .form-actions {
                flex-direction: column;
            }

            .table-container {
                overflow-x: auto;
            }

            .submissions-table {
                min-width: 800px;
            }
        }

        @media (max-width: 480px) {
            .admin-title {
                font-size: 1.5rem;
            }

            .admin-content {
                padding: 1.5rem;
            }

            .submissions-table th,
            .submissions-table td {
                padding: 0.75rem 0.5rem;
                font-size: 0.875rem;
            }
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="container admin-header-container">
            <div class="admin-title">MediAssist Admin</div>
            <div class="admin-actions">
                <a href="index.php" class="admin-btn">
                    <i class="fas fa-home"></i> Back to Site
                </a>
                <a href="../logout.php" class="admin-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </header>
    
    <div class="container">
        <div class="admin-content">
            <?php 
            // Check if we're in a development environment
            $is_development = (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) || 
                              (strpos($_SERVER['SERVER_NAME'], 'localhost') !== false) ||
                              (in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']));

            if ($is_development): 
            ?>
            <!-- <div class="alert alert-info">
                <strong>Development Mode:</strong> Emails will be logged to the /logs directory instead of being sent.
                <?php if (file_exists(__DIR__ . '/../logs')): ?>
                    Check the logs directory to view email contents.
                <?php else: ?>
                    The logs directory will be created when an email is triggered.
                <?php endif; ?>
            </div> -->
            <?php endif; ?>
            <h1 class="admin-section-title">Article Submissions</h1>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($submissions)): ?>
                <div class="empty-state">
                    <h3>No Submissions Yet</h3>
                    <p>When users submit article ideas, they will appear here for review and approval.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="submissions-table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> ID</th>
                                <th><i class="fas fa-heading"></i> Title</th>
                                <th><i class="fas fa-user"></i> Submitted By</th>
                                <th><i class="fas fa-folder"></i> Category</th>
                                <th><i class="fas fa-calendar"></i> Date</th>
                                <th><i class="fas fa-flag"></i> Status</th>
                                <th><i class="fas fa-envelope"></i> Notification</th>
                                <th><i class="fas fa-cogs"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissions as $submission): ?>
                                <tr>
                                    <td><strong>#<?php echo $submission['id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($submission['title']); ?></td>
                                    <td><?php echo htmlspecialchars($submission['name']); ?></td>
                                    <td><?php echo $submission['category_name'] ? htmlspecialchars($submission['category_name']) : '<em>Not specified</em>'; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($submission['submission_date'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $submission['status']; ?>">
                                            <?php 
                                            $status_icons = [
                                                'pending' => 'fas fa-clock',
                                                'approved' => 'fas fa-check',
                                                'rejected' => 'fas fa-times'
                                            ];
                                            ?>
                                            <i class="<?php echo $status_icons[$submission['status']]; ?>"></i>
                                            <?php echo ucfirst($submission['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        // Check if notification was sent
                                        $notificationSent = !empty($submission['notification_sent']) && $submission['notification_sent'] == 1;
                                        if ($submission['status'] === 'pending'): ?>
                                            <span class="text-muted">
                                                <i class="fas fa-minus-circle"></i> Pending
                                            </span>
                                        <?php elseif ($notificationSent): ?>
                                            <span class="text-success">
                                                <i class="fas fa-check-circle"></i> Sent
                                            </span>
                                        <?php else: ?>
                                            <span class="text-danger">
                                                <i class="fas fa-exclamation-circle"></i> Not sent
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn btn-view" onclick="viewSubmission(<?php echo $submission['id']; ?>)">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Enhanced Modal for viewing submission details -->
    <div id="submissionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-file-alt"></i> Submission Details</h2>
                <span class="close-modal">
                    <i class="fas fa-times"></i>
                </span>
            </div>
            <div class="modal-body">
                <div id="submissionDetails"></div>
                <form id="updateStatusForm" method="POST">
                    <input type="hidden" id="submission_id" name="submission_id" value="">
                    <div class="form-group">
                        <label for="status">
                            <i class="fas fa-flag"></i> Status
                        </label>
                        <select id="status" name="status" class="form-control">
                            <option value="pending">Pending Review</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="notes">
                            <i class="fas fa-sticky-note"></i> Admin Notes
                        </label>
                        <textarea id="notes" name="notes" class="form-control" rows="4" placeholder="Add any notes or feedback for the user..."></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="resend_notification" class="btn btn-secondary" id="resendBtn" style="display:none;">
                            <i class="fas fa-paper-plane"></i> Resend Notification
                        </button>
                        <button type="submit" name="update_status" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Get the modal
        const modal = document.getElementById("submissionModal");
        
        // Get the <span> element that closes the modal
        const closeBtn = document.getElementsByClassName("close-modal")[0];
        
        // When the user clicks on <span> (x), close the modal
        closeBtn.onclick = function() {
            modal.style.display = "none";
        }
        
        // When the user clicks anywhere outside of the modal, close it
        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
        
        // Function to view submission details
        function viewSubmission(id) {
            // Get submission details via AJAX
            fetch(`get-submission.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const submission = data.submission;
                        
                        // Update modal content
                        document.getElementById("submissionDetails").innerHTML = `
                            <div class="submission-details">
                                <h3><i class=""></i> ${submission.title}</h3>
                                <p><strong><i class="fas fa-user"></i> Submitted by:</strong> ${submission.name} (${submission.email})</p>
                                <p><strong><i class="fas fa-folder"></i> Category:</strong> ${submission.category_name || 'Not specified'}</p>
                                <p><strong><i class="fas fa-calendar"></i> Date:</strong> ${new Date(submission.submission_date).toLocaleDateString()}</p>
                                <p><strong><i class="fas fa-align-left"></i> Description:</strong></p>
                                <p style="background: var(--white); padding: 1rem; border-radius: var(--radius-lg); border: 1px solid var(--gray-200); line-height: 1.6;">${submission.description}</p>
                            </div>
                        `;
                        
                        // Update form values
                        document.getElementById("submission_id").value = submission.id;
                        document.getElementById("status").value = submission.status;
                        document.getElementById("notes").value = submission.notes || '';
                        
                        // Show the modal
                        modal.style.display = "block";
                        
                        // Update resend button visibility
                        updateResendButtonVisibility();
                    } else {
                        alert("Failed to load submission details.");
                    }
                })
                .catch(error => {
                    console.error("Error:", error);
                    alert("An error occurred while loading submission details.");
                });
        }
        
        // Function to update resend button visibility
        function updateResendButtonVisibility() {
            const status = document.getElementById("status").value;
            const resendBtn = document.getElementById("resendBtn");
            
            if (status === 'approved' || status === 'rejected') {
                resendBtn.style.display = "inline-flex";
            } else {
                resendBtn.style.display = "none";
            }
        }
        
        // Show/hide resend notification button based on status
        document.getElementById("status").addEventListener("change", updateResendButtonVisibility);
        
        // Add smooth scrolling for better UX
        document.addEventListener('DOMContentLoaded', function() {
            // Add loading states to buttons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('click', function() {
                    if (this.type === 'submit') {
                        this.style.opacity = '0.7';
                        this.style.pointerEvents = 'none';
                        setTimeout(() => {
                            this.style.opacity = '1';
                            this.style.pointerEvents = 'auto';
                        }, 2000);
                    }
                });
            });
        });
    </script>
</body>
</html>