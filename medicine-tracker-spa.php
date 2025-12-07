<?php
session_start();
require_once 'config.php';
require_once 'medicine-functions-spa.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? '';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'get_dashboard_data':
            $result = getDashboardData($conn, $userId);
            echo json_encode($result);
            exit();
            
        case 'search_medicines':
            $query = $_POST['query'] ?? '';
            $result = searchMedicineNames($conn, $query);
            echo json_encode($result);
            exit();
            
        case 'add_medication':
            $result = addMedication($conn, $userId, $_POST);
            echo json_encode($result);
            exit();
            
        case 'update_medication':
            $medicationId = $_POST['medication_id'];
            $result = updateMedication($conn, $medicationId, $_POST);
            echo json_encode($result);
            exit();
            
        case 'delete_medication':
            $medicationId = $_POST['medication_id'];
            $result = deleteMedication($conn, $medicationId, $userId);
            echo json_encode($result);
            exit();
            
        case 'log_dose':
            $result = logDose($conn, $_POST, $userId);
            echo json_encode($result);
            exit();
            
        case 'snooze_reminder':
            $reminderId = $_POST['reminder_id'];
            $minutes = $_POST['minutes'] ?? 10;
            $result = snoozeReminder($conn,$_POST,$minutes,$userId);
            echo json_encode($result);
            exit();
            
        case 'get_medication':
            $medicationId = $_POST['medication_id'];
            $result = getMedicationById($conn, $medicationId, $userId);
            echo json_encode($result);
            exit();
            
        case 'update_preferences':
            $result = updateUserPreferences($conn, $userId, $_POST);
            echo json_encode($result);
            exit();
            
        case 'get_medication_history':
            $medicationId = $_POST['medication_id'];
            $result = getMedicationHistory($conn, $medicationId, $userId);
            echo json_encode($result);
            exit();
            
        case 'get_refill_status':
            $result = getRefillStatus($conn, $userId);
            echo json_encode($result);
            exit();
            
        case 'update_refill_status':
            $medicationId = $_POST['medication_id'];
            $quantity = $_POST['quantity'];
            $result = updateRefillStatus($conn, $medicationId, $quantity, $userId);
            echo json_encode($result);
            exit();
            
        case 'get_adherence_data':
            $days = $_POST['days'] ?? 30;
            $result = getAdherenceData($conn, $userId, $days);
            echo json_encode($result);
            exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicine Tracker - MediAssist</title>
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

        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            box-shadow:  0 1px 3px 0 rgba(44, 41, 41, 0.4), 0 1px 2px 0 rgba(53, 52, 52, 0.06);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
        }
        
        .logo {
            display: flex;
            align-items: center;
            font-weight: 800;
            font-size: 1.5rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-decoration: none;
            transition: var(--transition-normal);
        }
        
        .logo:hover {
            transform: translateY(-1px);
        }
        
        .logo-icon {
            margin-right: 0.75rem;
            font-size: 2rem;
            filter: drop-shadow(0 2px 4px rgba(102, 126, 234, 0.3));
        }

        nav ul {

            display: flex;
            list-style: none;
            margin-left: <?= $marginLeft ?>;

        }
        
        nav ul li a {
            
            text-decoration: none;
            color: var(--gray-700);
            font-weight: 500;
            font-size: 0.95rem;
            padding: 0.5rem 0.8rem;
            border-radius: var(--radius-lg);
            transition: var(--transition-normal);
            position: relative;
        }
        
        nav ul li a:hover {
            color: var(--primary);
            background: var(--primary-light);
            transform: translateY(-1px);
        }
        
        .btn1 {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: var(--radius-lg);
            text-decoration: none;
            transition: var(--transition-normal);
            cursor: pointer;
            border: none;
            position: relative;
            overflow: hidden;
        }
        
        .btn1::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: var(--transition-normal);
        }
        
        .btn1:hover::before {
            left: 100%;
        }
        
        .btn1:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .btn1-primary {
            background: var(--primary-gradient);
            color: var(--white);
        }
        
        .btn1-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        
        .btn1-outline:hover {
            background: var(--primary);
            color: var(--white);
        }
        .btn1-outline-login {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            margin-right: 20px;
        }
        
        .btn1-outline-login:hover {
            background: var(--primary);
            color: var(--white);
        }
        
        .user-menu {
            display: flex;
            align-items: center;

        }
        
        .user-menu span {
            font-weight: 500;
            color: var(--gray-700);
            padding: 0.5rem 1rem;
            background: var(--gray-100);
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            margin-bottom:2px;
        }
        
        .mobile-menu-btn1 {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray-700);
            padding: 0.5rem;
            border-radius: var(--radius-md);
            transition: var(--transition-normal);
        }
        
        .mobile-menu-btn1:hover {
            background: var(--gray-100);
        }
        
        /* Enhanced Hero section */
      
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: var(--radius-lg);
            text-decoration: none;
            transition: var(--transition-normal);
            cursor: pointer;
            border: none;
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

        .btn {
            background: var(--primary-gradient);
            color: var(--white);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: var(--white);
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray-700);
            padding: 0.5rem;
            border-radius: var(--radius-md);
            transition: var(--transition-normal);
        }

        .mobile-menu-btn:hover {
            background: var(--gray-100);
        }

        /* Enhanced Page Header */
        .page-header {
            background: var(--primary-gradient);
            color: var(--white);
            padding: 8rem 0 4rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            margin-top: 80px;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .page-header h1 {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            font-weight: 800;
            position: relative;
            z-index: 2;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .page-header p {
            font-size: 1.25rem;
            opacity: 0.9;
            position: relative;
            z-index: 2;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Enhanced Footer */
            footer {
                background: var(--gray-900);
                color: var(--white);
                padding: 4rem 0 2rem;
            }
            
            .footer-content {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 3rem;
                margin-bottom: 3rem;
                margin-left: 3rem;
            }
            
            .footer-column h3 {
                font-size: 1.3rem;
                margin-bottom: 1.5rem;
                color: var(--white);
                font-weight: 700;
            }
            
            .footer-column ul {
                list-style: none;
            }
            
            .footer-column ul li {
                margin-bottom: 0.75rem;
            }
            
            .footer-column ul li a {
                color: var(--gray-400);
                text-decoration: none;
                transition: var(--transition-normal);
                font-weight: 400;
            }
            
            .footer-column ul li a:hover {
                color: var(--white);
                transform: translateX(4px);
            }
            
            .footer-bottom {
                text-align: center;
                padding-top: 2rem;
                border-top: 1px solid var(--gray-700);
                color: var(--gray-400);
                font-size: 0.9rem;
            }
        /* Main Content Styles - Preserve Original Functionality */
        .main-wrapper {
            padding-top: 80px;
            padding-bottom: 2rem;
        }

        .title-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #4facfe 100%);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--gray-200);
            margin-top: 40px;
        }

        
        .title-section h1 {
            font-size: 2rem;
            color : rgb(255, 255, 255);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .title-section p {
            color : rgb(255, 255, 255);
            margin-top: 0.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius-2xl);
            padding: 25px;
            text-align: center;
            box-shadow: var(--shadow-lg);
            transition: transform 0.3s ease;
            border: 1px solid var(--gray-200);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 1.5rem;
            box-shadow: var(--shadow-md);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 5px;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            color: var(--gray-600);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
        }

        .main-content {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 20px;
        }

        .medications-section, .schedule-section {
            background: white;
            border-radius: var(--radius-2xl);
            padding: 25px;
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--gray-200);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--gray-900);
        }

        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }

        .btn-secondary {
            background: var(--gray-200);
            color: var(--gray-700);
        }

        .btn-secondary:hover {
            background: var(--gray-300);
            color: var(--gray-800);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray-500);
        }

        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.3;
        }

        .medication-card {
            background: var(--gray-50);
            border-radius: var(--radius-xl);
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary);
            box-shadow: var(--shadow-sm);
        }

        .medication-card:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-md);
        }

        .medication-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .medication-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 5px;
        }

        .medication-details {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .medication-actions {
            display: flex;
            gap: 8px;
        }

        .schedule-item {
            background: var(--gray-50);
            border-radius: var(--radius-xl);
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
            border-left: 4px solid var(--primary);
        }

        .schedule-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .schedule-time {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .schedule-medication {
            font-weight: 500;
            color: var(--gray-900);
            margin-bottom: 5px;
        }

        .schedule-dosage {
            color: var(--gray-600);
            font-size: 0.9rem;
            margin-bottom: 10px;
        }

        .schedule-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: var(--radius-full);
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-pending {
            background: var(--warning-light);
            color: var(--warning);
        }

        .status-taken {
            background: var(--success-light);
            color: var(--success);
        }

        .status-missed {
            background: var(--danger-light);
            color: var(--danger);
        }

        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--gray-200);
        }

        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .tab.active {
            border-bottom-color: var(--primary);
            color: var(--primary);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .pill-icon {
            display: inline-block;
            transform: rotate(-45deg);
            margin-right: 5px;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
            margin-bottom: 20px;
        }

        .calendar-day {
            text-align: center;
            padding: 10px;
            border-radius: var(--radius-md);
            background: var(--gray-100);
            font-weight: 500;
        }

        .calendar-day.today {
            background: var(--primary-gradient);
            color: white;
        }

        .calendar-day.has-doses {
            position: relative;
        }

        .calendar-day.has-doses::after {
            content: '';
            position: absolute;
            bottom: 5px;
            left: 50%;
            transform: translateX(-50%);
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--primary);
        }

        .calendar-day.today.has-doses::after {
            background: white;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: white;
            border-radius: var(--radius-2xl);
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            box-shadow: var(--shadow-2xl);
            border: 1px solid var(--gray-200);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--gray-900);
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--gray-500);
            cursor: pointer;
            transition: var(--transition-normal);
        }

        .close-btn:hover {
            color: var(--gray-900);
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--gray-700);
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--radius-lg);
            font-size: 1rem;
            transition: var(--transition-normal);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .autocomplete-container {
            position: relative;
        }

        .autocomplete-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid var(--gray-300);
            border-top: none;
            border-radius: 0 0 var(--radius-lg) var(--radius-lg);
            max-height: 200px;
            overflow-y: auto;
            z-index: 100;
            display: none;
            box-shadow: var(--shadow-lg);
        }

        .autocomplete-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            border-bottom: 1px solid var(--gray-100);
            transition: var(--transition-normal);
        }

        .autocomplete-item:hover {
            background: var(--gray-100);
        }

        .schedule-inputs {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }

        .add-schedule-btn {
            background: var(--gray-100);
            color: var(--primary);
            border: 1px dashed var(--primary);
            padding: 0.75rem;
            border-radius: var(--radius-lg);
            cursor: pointer;
            text-align: center;
            margin-top: 10px;
            transition: var(--transition-normal);
        }

        .add-schedule-btn:hover {
            background: var(--primary-light);
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-lg);
            color: white;
            font-weight: 500;
            z-index: 1001;
            box-shadow: var(--shadow-xl);
            max-width: 300px;
            animation: slideIn 0.3s ease-out forwards;
        }

        .notification.success {
            background: var(--success);
        }

        .notification.error {
            background: var(--danger);
        }

        .notification.info {
            background: var(--accent);
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @media (max-width: 1024px) {
            .container {
                padding: 0 1.5rem;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                padding: 1rem;
            }

            nav {
                display: none;
                width: 100%;
                order: 3;
            }

            .mobile-menu-btn {
                display: block;
            }

            .main-content {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .schedule-inputs {
                flex-direction: column;
            }

            .modal-content {
                width: 95%;
                padding: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .logo {
                font-size: 1.25rem;
            }
            
            .logo-icon {
                font-size: 1.5rem;
            }

            .title-section h1 {
                font-size: 1.5rem;
                
            }
        }
    </style>
</head>
<body>
<header>
        <div class="container header-container">
            <a href="index.php" class="logo">
                <span class="logo-icon">💊</span> MediAssist
            </a>
            
            <nav>
                <ul>
                    <li><a href="health-records.php">Health Records</a></li>
                    <li><a href="book-appointment.php">Appointments</a></li>
                    <li><a href="health-articles.php">Health Articles</a></li>
                    <li><a href="chatbot.php">Chat</a></li>
                    <li><a href="diet-plan.php">Diet Plan</a></li>
                </ul>
            </nav>
            
            <?php if ($isLoggedIn): ?>
            <div class="user-menu">
                <span>Welcome, <?php echo htmlspecialchars($userName); ?></span>
                <a href="logout.php" class="btn1 btn1-outline-login">Logout</a>
            </div>
            <?php else: ?>
            <a href="login.php" class="btn1 btn1-outline-login">Login</a>
            <?php endif; ?>
            
            <button class="mobile-menu-btn1">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>


    <!-- Main Content -->
    <div class="main-wrapper">
        <div class="container">
            <!-- Title Section -->
            <div class="title-section">
                <h1><i class="fas fa-pills pill-icon"></i> Medicine Tracker</h1>
                <p>Stay on top of your medication schedule with smart reminders and tracking</p>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-pills"></i>
                    </div>
                    <div class="stat-number" id="active-medications">0</div>
                    <div class="stat-label">Active Medications</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number" id="doses-today">0</div>
                    <div class="stat-label">Doses Today</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-number" id="adherence-rate">0%</div>
                    <div class="stat-label">Adherence Rate</div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="main-content">
                <!-- Medications Section -->
                <div class="medications-section">
                    <div class="section-header">
                        <h2 class="section-title">My Medications</h2>
                        <button class="btn" id="add-medication-btn">
                            <i class="fas fa-plus btn-icon"></i> Add Medication
                        </button>
                    </div>

                    <div class="tabs">
                        <div class="tab active" data-tab="all-medications">All Medications</div>
                        <div class="tab" data-tab="need-refill">Need Refill</div>
                        <div class="tab" data-tab="history">History</div>
                    </div>

                    <div class="tab-content active" id="all-medications">
                        <div id="medications-list">
                            <!-- Medications will be loaded here -->
                            <div class="empty-state">
                                <i class="fas fa-pills empty-state-icon"></i>
                                <h3>No medications added yet</h3>
                                <p>Click "Add Medication" to get started with tracking your medicines</p>
                            </div>
                        </div>
                    </div>

                    <div class="tab-content" id="need-refill">
                        <div id="refill-list">
                            <!-- Refill data will be loaded here -->
                            <div class="empty-state">
                                <i class="fas fa-prescription-bottle-alt empty-state-icon"></i>
                                <h3>No refills needed</h3>
                                <p>All your medications have sufficient quantity</p>
                            </div>
                        </div>
                    </div>

                    <div class="tab-content" id="history">
                        <div id="history-list">
                            <!-- History data will be loaded here -->
                            <div class="empty-state">
                                <i class="fas fa-history empty-state-icon"></i>
                                <h3>No medication history yet</h3>
                                <p>Your medication history will appear here once you start tracking</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Today's Schedule -->
                <div class="schedule-section">
                    <h2 class="section-title">Today's Schedule</h2>
                    
                    <div class="calendar-grid" id="mini-calendar">
                        <!-- Calendar days will be generated here -->
                    </div>
                    
                    <div id="schedule-list">
                        <!-- Schedule will be loaded here -->
                        <div class="empty-state">
                            <i class="fas fa-calendar-check empty-state-icon"></i>
                            <h3>No doses scheduled for today</h3>
                            <p>Add medications to see your schedule</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced Footer -->
    <footer>
            <div class="container">
                <div class="footer-content">
                    <div class="footer-column">
                        <h3>MediAssist</h3>
                        <ul>
                            <li><a href="about.php">About Us</a></li>
                            <li><a href="contact.php">Contact</a></li>
                            <li><a href="careers.php">Careers</a></li>
                            <li><a href="press.php">Press</a></li>
                        </ul>
                    </div>
                    
                    <div class="footer-column">
                        <h3>Features</h3>
                        <ul>
                            <li><a href="symptom-checker.php">Symptom Checker</a></li>
                            <li><a href="book-appointment.php">Appointments</a></li>
                            <li><a href="medicine-tracker-spa.php">Medicine Tracker</a></li>
                            <li><a href="diet-plan.php">Diet Plans</a></li>
                        </ul>
                    </div>
                    
                    <div class="footer-column">
                        <h3>Resources</h3>
                        <ul>
                            <li><a href="health-articles.php">Health Articles</a></li>
                            <li><a href="faq.php">FAQs</a></li>
                            <li><a href="support.php">Support</a></li>
                            <li><a href="#">Tutorials</a></li>
                        </ul>
                    </div>
                    
                    <div class="footer-column">
                        <h3>Legal</h3>
                        <ul>
                            <li><a href="#">Terms of Service</a></li>
                            <li><a href="#">Privacy Policy</a></li>
                            <li><a href="#">Medical Disclaimer</a></li>
                            <li><a href="#">Cookie Policy</a></li>
                        </ul>
                    </div>
                </div>
                
                <div class="footer-bottom">
                    <p>&copy; <?php echo date('Y'); ?> MediAssist. All rights reserved. MediAssist is not a substitute for professional medical advice, diagnosis, or treatment.</p>
                </div>
            </div>
        </footer>

    <!-- Add/Edit Medication Modal -->
    <div id="medication-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modal-title">Add Medication</h3>
                <button class="close-btn" id="close-modal">&times;</button>
            </div>
            <form id="medication-form">
                <input type="hidden" id="medication-id" name="medication_id">
                
                <div class="form-group">
                    <label class="form-label">Medication Name *</label>
                    <div class="autocomplete-container">
                        <input type="text" id="medication-name" name="name" class="form-control" required>
                        <div id="autocomplete-results" class="autocomplete-results"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Generic Name</label>
                    <input type="text" id="generic-name" name="generic_name" class="form-control">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label">Dosage *</label>
                        <input type="text" id="dosage" name="dosage" class="form-control" required placeholder="e.g., 1 tablet">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Form *</label>
                        <select id="form" name="form" class="form-control" required>
                            <option value="">Select form</option>
                            <option value="tablet">Tablet</option>
                            <option value="capsule">Capsule</option>
                            <option value="liquid">Liquid</option>
                            <option value="injection">Injection</option>
                            <option value="cream">Cream</option>
                            <option value="drops">Drops</option>
                            <option value="inhaler">Inhaler</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Strength</label>
                    <input type="text" id="strength" name="strength" class="form-control" placeholder="e.g., 500mg">
                </div>

                <div class="form-group">
                    <label class="form-label">Schedule Times</label>
                    <div id="schedule-container">
                        <div class="schedule-inputs">
                            <input type="time" name="schedule_times[]" class="form-control">
                            <input type="text" name="schedule_dosages[]" class="form-control" placeholder="Dosage">
                            <button type="button" class="btn btn-danger btn-small remove-schedule">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="add-schedule-btn" id="add-schedule-btn">
                        <i class="fas fa-plus"></i> Add Another Time
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label">Start Date</label>
                        <input type="date" id="start-date" name="start_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">End Date</label>
                        <input type="date" id="end-date" name="end_date" class="form-control">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label">Total Quantity</label>
                        <input type="number" id="total-quantity" name="total_quantity" class="form-control" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Remaining Quantity</label>
                        <input type="number" id="remaining-quantity" name="remaining_quantity" class="form-control" min="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Instructions</label>
                    <textarea id="instructions" name="instructions" class="form-control" rows="3" placeholder="Take with food, etc."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea id="notes" name="notes" class="form-control" rows="2" placeholder="Any additional notes"></textarea>
                </div>

                <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" id="cancel-btn">Cancel</button>
                    <button type="submit" class="btn" id="submit-btn">
                        <span id="submit-text">Add Medication</span>
                        <span id="submit-loader" class="loading" style="display: none;"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Global variables
        let isEditing = false;
        let autocompleteTimeout;
        let selectedIndex = -1;
        let currentTab = 'all-medications';

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Load dashboard data
            loadDashboardData();
            
            // Setup event listeners
            setupEventListeners();
            
            // Generate mini calendar
            generateMiniCalendar();
            
            // Check for reminders every minute
            setInterval(checkReminders, 60000);
        });

        // Load dashboard data
        function loadDashboardData() {
            fetch('medicine-tracker-spa.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_dashboard_data'
            })
            .then(response => response.json())
            .then(data => {
                console.log('Dashboard data:', data); // Debug log
                if (data.success) {
                    // Update stats with proper fallbacks
                    document.getElementById('active-medications').textContent = data.stats.active_medications || 0;
                    document.getElementById('doses-today').textContent = data.stats.doses_today || 0;
                    document.getElementById('adherence-rate').textContent = (data.stats.adherence_rate || 0) + '%';
                    
                    // Update medications list
                    updateMedicationsList(data.medications || []);
                    
                    // Update schedule list
                    updateScheduleList(data.todaySchedule || []);
                    
                    // Update refill list
                    updateRefillList(data.refillNeeded || []);
                    
                    // Update history list
                    updateHistoryList(data.recentLogs || []);
                } else {
                    console.error('Dashboard data error:', data.message);
                    showNotification('Error loading data: ' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(error => {
                console.error('Error loading dashboard data:', error);
                showNotification('Error loading data. Please refresh the page.', 'error');
            });
        }

        // Setup event listeners
        function setupEventListeners() {
            // Add medication button
            document.getElementById('add-medication-btn').addEventListener('click', openAddMedicationModal);
            
            // Close modal buttons
            document.getElementById('close-modal').addEventListener('click', closeMedicationModal);
            document.getElementById('cancel-btn').addEventListener('click', closeMedicationModal);
            
            // Form submission
            document.getElementById('medication-form').addEventListener('submit', handleFormSubmit);
            
            // Add schedule button
            document.getElementById('add-schedule-btn').addEventListener('click', addScheduleTime);
            
            // Tab switching
            document.querySelectorAll('.tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    switchTab(this.dataset.tab);
                });
            });
            
            // Close modal when clicking outside
            window.addEventListener('click', function(e) {
                if (e.target === document.getElementById('medication-modal')) {
                    closeMedicationModal();
                }
            });
            
            // Setup autocomplete
            setupAutocomplete();
            
            // Setup remove schedule buttons
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('remove-schedule') || e.target.parentElement.classList.contains('remove-schedule')) {
                    const button = e.target.classList.contains('remove-schedule') ? e.target : e.target.parentElement;
                    removeSchedule(button);
                }
            });
            
            // Mobile menu toggle
            document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
                const nav = document.querySelector('nav');
                
                if (nav.style.display === 'block') {
                    nav.style.display = 'none';
                } else {
                    nav.style.display = 'block';
                    nav.style.position = 'absolute';
                    nav.style.top = '100%';
                    nav.style.left = '0';
                    nav.style.width = '100%';
                    nav.style.backgroundColor = 'rgba(255, 255, 255, 0.95)';
                    nav.style.backdropFilter = 'blur(20px)';
                    nav.style.padding = '1rem';
                    nav.style.boxShadow = 'var(--shadow-lg)';
                    nav.style.zIndex = '50';
                    nav.style.borderRadius = '0 0 var(--radius-lg) var(--radius-lg)';
                }
            });
        }

        // Generate mini calendar
        function generateMiniCalendar() {
            const calendarEl = document.getElementById('mini-calendar');
            calendarEl.innerHTML = '';
            
            const today = new Date();
            const daysOfWeek = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            
            // Add day headers
            daysOfWeek.forEach(day => {
                const dayEl = document.createElement('div');
                dayEl.className = 'calendar-day';
                dayEl.textContent = day;
                calendarEl.appendChild(dayEl);
            });
            
            // Get first day of current month
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            
            // Add empty cells for days before first day of month
            for (let i = 0; i < firstDay.getDay(); i++) {
                const emptyDay = document.createElement('div');
                emptyDay.className = 'calendar-day';
                calendarEl.appendChild(emptyDay); 
            }
            
            // Add days of month
            for (let i = 1; i <= lastDay.getDate(); i++) {
                const dayEl = document.createElement('div');
                dayEl.className = 'calendar-day';
                if (i === today.getDate()) {
                    dayEl.classList.add('today');
                }
                dayEl.textContent = i;
                calendarEl.appendChild(dayEl);
            }
        }

        // Update medications list
        function updateMedicationsList(medications) {
            const listEl = document.getElementById('medications-list');
            
            if (!medications || medications.length === 0) {
                listEl.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-pills empty-state-icon"></i>
                        <h3>No medications added yet</h3>
                        <p>Click "Add Medication" to get started with tracking your medicines</p>
                    </div>
                `;
                return;
            }
            
            listEl.innerHTML = '';
            medications.forEach(med => {
                const card = document.createElement('div');
                card.className = 'medication-card';
                card.dataset.id = med.id;
                
                card.innerHTML = `
                    <div class="medication-header">
                        <div>
                            <div class="medication-name">${med.name}</div>
                            <div class="medication-details">
                                ${med.dosage} • ${med.form}
                                ${med.strength ? ' • ' + med.strength : ''}
                            </div>
                        </div>
                        <div class="medication-actions">
                            <button class="btn btn-secondary btn-small edit-medication" data-id="${med.id}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-danger btn-small delete-medication" data-id="${med.id}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    ${med.instructions ? `
                        <div style="margin-top: 10px; padding: 10px; background: var(--gray-50); border-radius: var(--radius-lg); font-size: 0.9rem; color: var(--gray-600);">
                            <i class="fas fa-info-circle"></i> ${med.instructions}
                        </div>
                    ` : ''}
                `;
                
                listEl.appendChild(card);
                
                // Add event listeners
                card.querySelector('.edit-medication').addEventListener('click', function() {
                    editMedication(this.dataset.id);
                });
                
                card.querySelector('.delete-medication').addEventListener('click', function() {
                    deleteMedication(this.dataset.id);
                });
            });
        }

        // Update schedule list
        function updateScheduleList(schedule) {
            const listEl = document.getElementById('schedule-list');
            
            if (!schedule || schedule.length === 0) {
                listEl.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-calendar-check empty-state-icon"></i>
                        <h3>No doses scheduled for today</h3>
                        <p>Add medications to see your schedule</p>
                    </div>
                `;
                return;
            }
            
            listEl.innerHTML = '';
            schedule.forEach(item => {
                const scheduleItem = document.createElement('div');
                scheduleItem.className = 'schedule-item';
                scheduleItem.dataset.scheduleId = item.schedule_id;
                
                const timeStr = new Date('2000-01-01T' + item.time_of_day).toLocaleTimeString([], {
                    hour: 'numeric',
                    minute: '2-digit'
                });
                
                scheduleItem.innerHTML = `
                    <div class="schedule-time">${timeStr}</div>
                    <div class="schedule-medication">${item.medication_name}</div>
                    <div class="schedule-dosage">${item.dosage_amount}</div>
                    <div class="schedule-status status-${item.status}">
                        ${item.status.charAt(0).toUpperCase() + item.status.slice(1)}
                    </div>
                    ${item.status === 'pending' ? `
                        <div style="margin-top: 10px; display: flex; gap: 8px;">
                            <button class="btn btn-small mark-taken" data-schedule-id="${item.schedule_id}" data-med-id="${item.medication_id}">
                                <i class="fas fa-check"></i> Taken
                            </button>
                            <button class="btn btn-secondary btn-small snooze-reminder" data-schedule-id="${item.schedule_id}" data-med-id="${item.medication_id}">
                                <i class="fas fa-clock"></i> Snooze
                            </button>
                        </div>
                    ` : ''}
                `;
                
                listEl.appendChild(scheduleItem);
                
                // Add event listeners if pending
                if (item.status === 'pending') {
                    scheduleItem.querySelector('.mark-taken').addEventListener('click', function() {
                        const scheduleId = this.dataset.scheduleId;
                        const medId = this.dataset.medId;
                        markAsTaken(scheduleId, medId);
                    });
                    
                    scheduleItem.querySelector('.snooze-reminder').addEventListener('click', function() {
                        const scheduleId = this.dataset.scheduleId;
                        const medId = this.dataset.medId;
                        snoozeReminder(scheduleId, medId);
                    });
                }
            });
        }

        // Update refill list
        function updateRefillList(refills) {
            const listEl = document.getElementById('refill-list');
            
            if (!refills || refills.length === 0) {
                listEl.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-prescription-bottle-alt empty-state-icon"></i>
                        <h3>No refills needed</h3>
                        <p>All your medications have sufficient quantity</p>
                    </div>
                `;
                return;
            }
            
            listEl.innerHTML = '';
            refills.forEach(med => {
                const card = document.createElement('div');
                card.className = 'medication-card';
                
                card.innerHTML = `
                    <div class="medication-header">
                        <div>
                            <div class="medication-name">${med.name}</div>
                            <div class="medication-details">
                                ${med.remaining_quantity} of ${med.total_quantity} remaining
                            </div>
                        </div>
                        <button class="btn btn-small refill-btn" data-id="${med.id}">
                            <i class="fas fa-prescription-bottle-alt"></i> Refill
                        </button>
                    </div>
                    <div class="progress" style="height: 8px; margin-top: 10px; background: var(--gray-200); border-radius: var(--radius-full); overflow: hidden;">
                        <div style="width: ${(med.remaining_quantity / med.total_quantity) * 100}%; height: 100%; background: ${(med.remaining_quantity / med.total_quantity) < 0.2 ? 'var(--danger)' : 'var(--primary)'}"></div>
                    </div>
                `;
                
                listEl.appendChild(card);
                
                // Add event listener
                card.querySelector('.refill-btn').addEventListener('click', function() {
                    refillMedication(this.dataset.id);
                });
            });
        }

        // Update history list
        function updateHistoryList(logs) {
            const listEl = document.getElementById('history-list');
            
            if (!logs || logs.length === 0) {
                listEl.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-history empty-state-icon"></i>
                        <h3>No medication history yet</h3>
                        <p>Your medication history will appear here once you start tracking</p>
                    </div>
                `;
                return;
            }
            
            listEl.innerHTML = '';
            logs.forEach(log => {
                const item = document.createElement('div');
                item.className = 'medication-card';
                
                const scheduledDate = new Date(log.scheduled_time).toLocaleDateString();
                const scheduledTime = new Date(log.scheduled_time).toLocaleTimeString([], {
                    hour: 'numeric',
                    minute: '2-digit'
                });
                
                item.innerHTML = `
                    <div class="medication-header">
                        <div>
                            <div class="medication-name">${log.medication_name}</div>
                            <div class="medication-details">
                               Doze Taken: ${log.dosage_taken ?? 0} • ${scheduledDate} ${scheduledTime}
                            </div>
                        </div>
                        <div class="schedule-status status-${log.status}">
                            ${log.status.charAt(0).toUpperCase() + log.status.slice(1)}
                        </div>
                    </div>
                `;
                
                listEl.appendChild(item);
            });
        }

        // Open add medication modal
        function openAddMedicationModal() {
            isEditing = false;
            document.getElementById('modal-title').textContent = 'Add Medication';
            document.getElementById('submit-text').textContent = 'Add Medication';
            document.getElementById('medication-form').reset();
            document.getElementById('medication-id').value = '';
            document.getElementById('start-date').value = new Date().toISOString().split('T')[0];
            
            // Reset schedule container
            const container = document.getElementById('schedule-container');
            container.innerHTML = `
                <div class="schedule-inputs">
                    <input type="time" name="schedule_times[]" class="form-control">
                    <input type="text" name="schedule_dosages[]" class="form-control" placeholder="Dosage">
                    <button type="button" class="btn btn-danger btn-small remove-schedule">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            document.getElementById('medication-modal').style.display = 'block';
        }

        // Close medication modal
        function closeMedicationModal() {
            document.getElementById('medication-modal').style.display = 'none';
            document.getElementById('autocomplete-results').style.display = 'none';
        }

        // Handle form submission
        function handleFormSubmit(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submit-btn');
            const submitText = document.getElementById('submit-text');
            const submitLoader = document.getElementById('submit-loader');
            
            submitText.style.display = 'none';
            submitLoader.style.display = 'inline-block';
            submitBtn.disabled = true;
            
            const formData = new FormData(this);
            const action = isEditing ? 'update_medication' : 'add_medication';
            formData.append('action', action);
            
            fetch('medicine-tracker-spa.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    closeMedicationModal();
                    loadDashboardData(); // Refresh data
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred', 'error');
            })
            .finally(() => {
                submitText.style.display = 'inline';
                submitLoader.style.display = 'none';
                submitBtn.disabled = false;
            });
        }

        // Edit medication
        function editMedication(medicationId) {
            isEditing = true;
            document.getElementById('modal-title').textContent = 'Edit Medication';
            document.getElementById('submit-text').textContent = 'Update Medication';
            
            // Fetch medication data
            fetch('medicine-tracker-spa.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_medication&medication_id=${medicationId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const med = data.medication;
                    const schedules = data.schedules;
                    
                    // Fill form
                    document.getElementById('medication-id').value = med.id;
                    document.getElementById('medication-name').value = med.name;
                    document.getElementById('generic-name').value = med.generic_name || '';
                    document.getElementById('dosage').value = med.dosage;
                    document.getElementById('form').value = med.form;
                    document.getElementById('strength').value = med.strength || '';
                    document.getElementById('start-date').value = med.start_date;
                    document.getElementById('end-date').value = med.end_date || '';
                    document.getElementById('total-quantity').value = med.total_quantity || '';
                    document.getElementById('remaining-quantity').value = med.remaining_quantity || '';
                    document.getElementById('instructions').value = med.instructions || '';
                    document.getElementById('notes').value = med.notes || '';
                    
                    // Fill schedules
                    const container = document.getElementById('schedule-container');
                    container.innerHTML = '';
                    
                    if (schedules.length > 0) {
                        schedules.forEach(schedule => {
                            addScheduleTime(schedule.time_of_day, schedule.dosage_amount);
                        });
                    } else {
                        addScheduleTime();
                    }
                    
                    document.getElementById('medication-modal').style.display = 'block';
                } else {
                    showNotification('Error loading medication data', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error loading medication data', 'error');
            });
        }

        // Delete medication
        function deleteMedication(medicationId) {
            if (!confirm('Are you sure you want to delete this medication?')) {
                return;
            }
            
            fetch('medicine-tracker-spa.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=delete_medication&medication_id=${medicationId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    loadDashboardData(); // Refresh data
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred', 'error');
            });
        }

        // Mark dose as taken
        function markAsTaken(scheduleId, medicationId) {
            const data = {
                action: 'log_dose',
                schedule_id: scheduleId,
                medication_id: medicationId,
                status: 'taken',
                actual_time: new Date().toISOString().slice(0, 19).replace('T', ' ')
            };
            
            fetch('medicine-tracker-spa.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: Object.keys(data).map(key => key + '=' + encodeURIComponent(data[key])).join('&')
            })
            .then(response => response.json())
            .then(data => {
                console.log('Mark taken response:', data); // Debug log
                if (data.success) {
                    showNotification('Dose marked as taken!', 'success');
                    loadDashboardData(); // Refresh data
                } else {
                    showNotification(data.message || 'Error marking dose', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred', 'error');
            });
        }

        // Snooze reminder
        function snoozeReminder(scheduleId, medicationId) {
            const minutes = prompt('Snooze for how many minutes?', '10');
            if (!minutes || isNaN(minutes)) return;

            const data = {
                action: 'snooze_reminder',
                reminder_id: scheduleId,
                medication_id: medicationId,
                minutes: minutes
            };

            fetch('medicine-tracker-spa.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: Object.keys(data).map(key => key + '=' + encodeURIComponent(data[key])).join('&')
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(`Reminder snoozed for ${minutes} minutes`, 'success');
                    loadDashboardData(); // Refresh data
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred', 'error');
            });
        }

        // Refill medication
        function refillMedication(medicationId) {
            const quantity = prompt('Enter new quantity after refill:');
            if (!quantity || isNaN(quantity)) return;
            
            fetch('medicine-tracker-spa.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=update_refill_status&medication_id=${medicationId}&quantity=${quantity}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Medication refilled successfully', 'success');
                    loadDashboardData(); // Refresh data
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred', 'error');
            });
        }

        // Add schedule time
        function addScheduleTime(time = '', dosage = '') {
            const container = document.getElementById('schedule-container');
            const scheduleDiv = document.createElement('div');
            scheduleDiv.className = 'schedule-inputs';
            scheduleDiv.innerHTML = `
                <input type="time" name="schedule_times[]" class="form-control" value="${time}">
                <input type="text" name="schedule_dosages[]" class="form-control" placeholder="Dosage" value="${dosage}">
                <button type="button" class="btn btn-danger btn-small remove-schedule">
                    <i class="fas fa-times"></i>
                </button>
            `;
            container.appendChild(scheduleDiv);
        }

        // Remove schedule
        function removeSchedule(button) {
            const container = document.getElementById('schedule-container');
            if (container.children.length > 1) {
                button.closest('.schedule-inputs').remove();
            }
        }

        // Switch tab
        function switchTab(tabId) {
            // Update active tab
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.toggle('active', tab.dataset.tab === tabId);
            });
            
            // Update active content
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.toggle('active', content.id === tabId);
            });
            
            currentTab = tabId;
        }

        // Setup autocomplete
        function setupAutocomplete() {
            const nameInput = document.getElementById('medication-name');
            const resultsDiv = document.getElementById('autocomplete-results');

            nameInput.addEventListener('input', function() {
                const query = this.value.trim();
                
                if (query.length < 2) {
                    resultsDiv.style.display = 'none';
                    return;
                }

                clearTimeout(autocompleteTimeout);
                autocompleteTimeout = setTimeout(() => {
                    searchMedicines(query);
                }, 300);
            });

            nameInput.addEventListener('keydown', function(e) {
                const items = resultsDiv.querySelectorAll('.autocomplete-item');
                
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedIndex = Math.min(selectedIndex + 1, items.length - 1);
                    updateSelection(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedIndex = Math.max(selectedIndex - 1, -1);
                    updateSelection(items);
                } else if (e.key === 'Enter' && selectedIndex >= 0) {
                    e.preventDefault();
                    items[selectedIndex].click();
                } else if (e.key === 'Escape') {
                    resultsDiv.style.display = 'none';
                    selectedIndex = -1;
                }
            });

            document.addEventListener('click', function(e) {
                if (!nameInput.contains(e.target) && !resultsDiv.contains(e.target)) {
                    resultsDiv.style.display = 'none';
                    selectedIndex = -1;
                }
            });
        }

        // Search medicines
        function searchMedicines(query) {
            fetch('medicine-tracker-spa.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=search_medicines&query=${encodeURIComponent(query)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayAutocompleteResults(data.medicines);
                }
            })
            .catch(error => {
                console.error('Error searching medicines:', error);
            });
        }

        // Display autocomplete results
        function displayAutocompleteResults(medicines) {
            const resultsDiv = document.getElementById('autocomplete-results');
            
            if (medicines.length === 0) {
                resultsDiv.style.display = 'none';
                return;
            }

            // Remove duplicates based on name
            const uniqueMedicines = medicines.filter((medicine, index, self) => 
                index === self.findIndex(m => m.name.toLowerCase() === medicine.name.toLowerCase())
            );

            resultsDiv.innerHTML = uniqueMedicines.map(medicine => `
                <div class="autocomplete-item" onclick="selectMedicine('${medicine.name}', '${medicine.generic_name || ''}', '${medicine.form || ''}')">
                    <strong>${medicine.name}</strong>
                    ${medicine.generic_name ? `<br><small>Generic: ${medicine.generic_name}</small>` : ''}
                    ${medicine.form ? `<br><small>Form: ${medicine.form}</small>` : ''}
                </div>
            `).join('');

            resultsDiv.style.display = 'block';
            selectedIndex = -1;
        }

        // Update selection
        function updateSelection(items) {
            items.forEach((item, index) => {
                item.style.backgroundColor = index === selectedIndex ? 'var(--gray-100)' : '';
            });
        }

        // Select medicine
        function selectMedicine(name, genericName, form) {
            document.getElementById('medication-name').value = name;
            document.getElementById('generic-name').value = genericName || '';
            if (form) {
                document.getElementById('form').value = form.toLowerCase();
            }
            document.getElementById('autocomplete-results').style.display = 'none';
            selectedIndex = -1;
        }

        // Check reminders
        function checkReminders() {
            // In a real app, this would check for due reminders
            // For now, we'll just refresh the dashboard data
            loadDashboardData();
        }

        // Show notification
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 3000);
        }
    </script>
</body>
</html>
