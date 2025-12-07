<?php
session_start();
require_once 'config.php';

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
        case 'update_personal_info':
            try {
                // Update personal information
                $stmt = $conn->prepare("INSERT INTO personal_details (user_id, age, gender, phone, address, emergency_contact) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE age = VALUES(age), gender = VALUES(gender), phone = VALUES(phone), address = VALUES(address), emergency_contact = VALUES(emergency_contact)");
                $stmt->execute([$userId, $_POST['age'], $_POST['gender'], $_POST['phone'], $_POST['address'], $_POST['emergency_contact']]);
                
                // Also update name in users table
                $stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
                $stmt->execute([$_POST['name'], $userId]);
                
                echo json_encode(['success' => true, 'message' => 'Personal information updated successfully']);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error updating personal information: ' . $e->getMessage()]);
            }
            exit();
        case 'delete_file':
    try {
        if (!isset($_POST['file_id'])) {
            echo json_encode(['success' => false, 'message' => 'File ID is missing.']);
            exit();
        }

        $fileId = intval($_POST['file_id']);
        // Ensure $userId is defined (e.g. from session)
        $stmt = $conn->prepare("DELETE FROM health_files WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $fileId, $userId);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'File deleted successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'No file found or permission denied.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to execute delete query.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();

        case 'update_medical_info':
            try {
                // Update medical information
                $stmt = $conn->prepare("INSERT INTO user_medical_info (user_id, blood_group, chronic_conditions, allergies, emergency_contact) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE blood_group = VALUES(blood_group), chronic_conditions = VALUES(chronic_conditions), allergies = VALUES(allergies), emergency_contact = VALUES(emergency_contact)");
                $stmt->execute([$userId, $_POST['blood_group'], $_POST['chronic_conditions'], $_POST['allergies'], $_POST['emergency_contact']]);
                
                echo json_encode(['success' => true, 'message' => 'Medical information updated successfully']);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error updating medical information: ' . $e->getMessage()]);
            }
            exit();
            
        case 'add_doctor_visit':
            try {
                // Add doctor visit record
                $stmt = $conn->prepare("INSERT INTO doctor_visits (user_id, visit_date, doctor_name, specialty, notes, prescription) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$userId, $_POST['visit_date'], $_POST['doctor_name'], $_POST['specialty'], $_POST['notes'], $_POST['prescription']]);
                
                echo json_encode(['success' => true, 'message' => 'Doctor visit record added successfully']);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error adding doctor visit record: ' . $e->getMessage()]);
            }
            exit();
            
        case 'add_vital_record':
            try {
                // Add vital signs record
                $stmt = $conn->prepare("INSERT INTO vital_records (user_id, record_date, blood_pressure_systolic, blood_pressure_diastolic, heart_rate, temperature, weight, height, blood_sugar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$userId, $_POST['record_date'], $_POST['bp_systolic'], $_POST['bp_diastolic'], $_POST['heart_rate'], $_POST['temperature'], $_POST['weight'], $_POST['height'], $_POST['blood_sugar']]);
                
                echo json_encode(['success' => true, 'message' => 'Vital signs record added successfully']);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error adding vital signs record: ' . $e->getMessage()]);
            }
            exit();
            
        case 'get_health_data':
            try {
                // Get all health data for the user
                $data = [];
                
                // Personal info from users table and personal_details table
                $stmt = $conn->prepare("SELECT u.name, u.email, pd.age, pd.gender, pd.phone, pd.address, pd.emergency_contact FROM users u LEFT JOIN personal_details pd ON u.id = pd.user_id WHERE u.id = ?");
                $stmt->execute([$userId]);
                $data['personal'] = $stmt->fetch() ?: [];
                
                // Medical info
                $stmt = $conn->prepare("SELECT * FROM user_medical_info WHERE user_id = ?");
                $stmt->execute([$userId]);
                $data['medical'] = $stmt->fetch() ?: [];
                
                // Doctor visits
                $stmt = $conn->prepare("SELECT * FROM doctor_visits WHERE user_id = ? ORDER BY visit_date DESC");
                $stmt->execute([$userId]);
                $data['visits'] = $stmt->fetchAll();
                
                // Vital records
                $stmt = $conn->prepare("SELECT * FROM vital_records WHERE user_id = ? ORDER BY record_date DESC LIMIT 10");
                $stmt->execute([$userId]);
                $data['vitals'] = $stmt->fetchAll();
                
                // Uploaded files
                $stmt = $conn->prepare("SELECT * FROM health_files WHERE user_id = ? ORDER BY upload_date DESC");
                $stmt->execute([$userId]);
                $data['files'] = $stmt->fetchAll();
                
                echo json_encode(['success' => true, 'data' => $data]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error loading health data: ' . $e->getMessage()]);
            }
            exit();
    }
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['health_file'])) {
    $uploadDir = 'uploads/health_records/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $file = $_FILES['health_file'];
    $fileName = time() . '_' . basename($file['name']);
    $filePath = $uploadDir . $fileName;
    $fileType = $_POST['file_type'] ?? 'other';
    $description = $_POST['file_description'] ?? '';
    
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        try {
            $stmt = $conn->prepare("INSERT INTO health_files (user_id, file_name, file_path, file_type, description, file_size) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $file['name'], $filePath, $fileType, $description, $file['size']]);
            
            echo json_encode(['success' => true, 'message' => 'File uploaded successfully']);

        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Error saving file information: ' . $e->getMessage()]);
        }
    }   
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Records - MediAssist</title>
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
        
        /* Enhanced Header styles */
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
            gap: 1rem;
        }

        .user-greeting {
            font-weight: 500;
            color: var(--gray-700);
            padding: 0.5rem 1rem;
            background: var(--gray-100);
            border-radius: var(--radius-full);
            font-size: 0.9rem;
        }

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

        .btn-primary {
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

        .btn-secondary {
            background: var(--gray-200);
            color: var(--gray-700);
        }

        .btn-secondary:hover {
            background: var(--gray-300);
            color: var(--gray-800);
        }

        .btn-success {
            background: var(--success);
            color: var(--white);
        }

        .btn-danger {
            background: var(--danger);
            color: var(--white);
        }

        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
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
            margin-top: 40px;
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

        /* Main Content */
        .main-content {
            padding: 2rem 0;
        }

        .health-dashboard {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .sidebar {
            background: var(--white);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            height: fit-content;
            position: sticky;
            top: 120px;
        }

        .sidebar h3 {
            margin-bottom: 1.5rem;
            color: var(--gray-900);
            font-weight: 600;
        }

        .sidebar-nav {
            list-style: none;
        }

        .sidebar-nav li {
            margin-bottom: 0.5rem;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: var(--gray-600);
            text-decoration: none;
            border-radius: var(--radius-lg);
            transition: var(--transition-normal);
            font-weight: 500;
        }

        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: var(--primary-light);
            color: var(--primary);
        }

        .sidebar-nav i {
            margin-right: 0.75rem;
            width: 20px;
        }

        .content-area {
            background: var(--white);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            min-height: 600px;
        }

        .section {
            display: none;
        }

        .section.active {
            display: block;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .section-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .section-subtitle {
            color: var(--gray-600);
            font-size: 1rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--gray-700);
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-size: 1rem;
            transition: var(--transition-normal);
            background: var(--white);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-control:disabled {
            background: var(--gray-100);
            color: var(--gray-500);
        }

        .card {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
            margin-bottom: 1.5rem;
            transition: var(--transition-normal);
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-900);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: var(--radius-full);
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: var(--white);
            font-size: 1.25rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--gray-600);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .file-upload-area {
            border: 2px dashed var(--gray-300);
            border-radius: var(--radius-xl);
            padding: 3rem 2rem;
            text-align: center;
            background: var(--gray-50);
            transition: var(--transition-normal);
            cursor: pointer;
        }

        .file-upload-area:hover {
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .file-upload-area.dragover {
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .file-upload-icon {
            font-size: 3rem;
            color: var(--gray-400);
            margin-bottom: 1rem;
        }

        .file-list {
            margin-top: 2rem;
        }

        .file-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            background: var(--gray-50);
            border-radius: var(--radius-lg);
            margin-bottom: 0.5rem;
            transition: var(--transition-normal);
        }

        .file-item:hover {
            background: var(--gray-100);
        }

        .file-info {
            display: flex;
            align-items: center;
        }

        .file-icon {
            margin-right: 1rem;
            font-size: 1.5rem;
            color: var(--primary);
        }

        .file-details h4 {
            margin-bottom: 0.25rem;
            color: var(--gray-900);
        }

        .file-details p {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .file-actions {
            display: flex;
            gap: 0.5rem;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }

        .table th {
            background: var(--gray-50);
            font-weight: 600;
            color: var(--gray-700);
        }

        .table tbody tr:hover {
            background: var(--gray-50);
        }

        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge-success {
            background: var(--success-light);
            color: var(--success);
        }

        .badge-warning {
            background: var(--warning-light);
            color: var(--warning);
        }

        .badge-danger {
            background: var(--danger-light);
            color: var(--danger);
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--gray-200);
            border-radius: var(--radius-full);
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary-gradient);
            transition: width 0.3s ease;
        }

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
            background: var(--white);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            box-shadow: var(--shadow-2xl);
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

        .notification {
            position: fixed;
            top: 100px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-lg);
            color: var(--white);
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

        /* Enhanced Footer Styles */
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

        /* Responsive Design */
        @media (max-width: 1024px) {
            .health-dashboard {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: static;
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

            .page-header h1 {
                font-size: 2.5rem;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                width: 95%;
                padding: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 1rem;
            }

            .page-header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Enhanced Header -->
     <header>
        <div class="container header-container">
            <a href="index.php" class="logo">
                <span class="logo-icon">💊</span> MediAssist
            </a>
            
            <nav>
                <ul>
                    <li><a href="medicine-tracker-spa.php">Medicine Tracker</a></li>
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
            
            <button class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1>Health Records</h1>
            <p>Manage your complete health information in one secure place</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="main-content">
            <!-- Stats Overview -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-medical"></i>
                    </div>
                    <div class="stat-number" id="total-records">0</div>
                    <div class="stat-label">Total Records</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <div class="stat-number" id="doctor-visits">0</div>
                    <div class="stat-label">Doctor Visits</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <div class="stat-number" id="vital-records">0</div>
                    <div class="stat-label">Vital Records</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-upload"></i>
                    </div>
                    <div class="stat-number" id="uploaded-files">0</div>
                    <div class="stat-label">Uploaded Files</div>
                </div>
            </div>

            <!-- Health Dashboard -->
            <div class="health-dashboard">
                <!-- Sidebar Navigation -->
                <div class="sidebar">
                    <h3>Health Records</h3>
                    <ul class="sidebar-nav">
                        <li><a href="#" class="nav-link active" data-section="overview"><i class="fas fa-tachometer-alt"></i> Overview</a></li>
                        <li><a href="#" class="nav-link" data-section="personal-info"><i class="fas fa-user"></i> Personal Info</a></li>
                        <li><a href="#" class="nav-link" data-section="medical-info"><i class="fas fa-stethoscope"></i> Medical Info</a></li>
                        <li><a href="#" class="nav-link" data-section="doctor-visits"><i class="fas fa-user-md"></i> Doctor Visits</a></li>
                        <li><a href="#" class="nav-link" data-section="vital-signs"><i class="fas fa-heartbeat"></i> Vital Signs</a></li>
                        <li><a href="#" class="nav-link" data-section="files"><i class="fas fa-file-upload"></i> Files & Reports</a></li>
                    </ul>
                </div>

                <!-- Content Area -->
                <div class="content-area">
                    <!-- Overview Section -->
                    <div id="overview" class="section active">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Health Overview</h2>
                                <p class="section-subtitle">Your complete health summary at a glance</p>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Recent Activity</h3>
                                </div>
                                <div id="recent-activity">
                                    <p class="text-center text-gray-500">Loading recent activity...</p>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Health Summary</h3>
                                </div>
                                <div id="health-summary">
                                    <p class="text-center text-gray-500">Loading health summary...</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Personal Info Section -->
                    <div id="personal-info" class="section">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Personal Information</h2>
                                <p class="section-subtitle">Manage your basic personal details</p>
                            </div>
                            <button class="btn btn-primary" id="edit-personal-btn">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </div>

                        <form id="personal-info-form">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" id="full-name" name="name" class="form-control" disabled>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" id="email" name="email" class="form-control" disabled>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Age</label>
                                    <input type="number" id="age" name="age" class="form-control" disabled>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Gender</label>
                                    <select id="gender" name="gender" class="form-control" disabled>
                                        <option value="">Select Gender</option>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" class="form-control" disabled>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Address</label>
                                    <textarea id="address" name="address" class="form-control" rows="3" disabled></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Emergency Contact</label>
                                    <input type="text" id="emergency-contact-personal" name="emergency_contact" class="form-control" disabled>
                                </div>
                            </div>
                            <div id="personal-form-actions" style="display: none; margin-top: 2rem;">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <button type="button" class="btn btn-secondary" id="cancel-personal-btn">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Medical Info Section -->
                    <div id="medical-info" class="section">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Medical Information</h2>
                                <p class="section-subtitle">Your medical history and conditions</p>
                            </div>
                            <button class="btn btn-primary" id="edit-medical-btn">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </div>

                        <form id="medical-info-form">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Blood Group</label>
                                    <select id="blood-group" name="blood_group" class="form-control" disabled>
                                        <option value="">Select Blood Group</option>
                                        <option value="A+">A+</option>
                                        <option value="A-">A-</option>
                                        <option value="B+">B+</option>
                                        <option value="B-">B-</option>
                                        <option value="AB+">AB+</option>
                                        <option value="AB-">AB-</option>
                                        <option value="O+">O+</option>
                                        <option value="O-">O-</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Emergency Contact</label>
                                    <input type="text" id="emergency-contact" name="emergency_contact" class="form-control" disabled>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Chronic Conditions</label>
                                    <textarea id="chronic-conditions" name="chronic_conditions" class="form-control" rows="3" placeholder="e.g., Diabetes, Hypertension" disabled></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Allergies</label>
                                    <textarea id="allergies" name="allergies" class="form-control" rows="3" placeholder="e.g., Penicillin, Peanuts" disabled></textarea>
                                </div>
                            </div>
                            <div id="medical-form-actions" style="display: none; margin-top: 2rem;">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <button type="button" class="btn btn-secondary" id="cancel-medical-btn">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Doctor Visits Section -->
                    <div id="doctor-visits" class="section">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Doctor Visits</h2>
                                <p class="section-subtitle">Track your medical appointments and consultations</p>
                            </div>
                            <button class="btn btn-primary" id="add-visit-btn">
                                <i class="fas fa-plus"></i> Add Visit
                            </button>
                        </div>

                        <div id="visits-list">
                            <p class="text-center text-gray-500">Loading doctor visits...</p>
                        </div>
                    </div>

                    <!-- Vital Signs Section -->
                    <div id="vital-signs" class="section">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Vital Signs</h2>
                                <p class="section-subtitle">Monitor your health metrics over time</p>
                            </div>
                            <button class="btn btn-primary" id="add-vital-btn">
                                <i class="fas fa-plus"></i> Add Record
                            </button>
                        </div>

                        <div id="vitals-list">
                            <p class="text-center text-gray-500">Loading vital signs...</p>
                        </div>
                    </div>

                    <!-- Files & Reports Section -->
                    <div id="files" class="section">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Files & Reports</h2>
                                <p class="section-subtitle">Upload and manage your medical documents</p>
                            </div>
                        </div>

                        <!-- File Upload Area -->
                        <div class="file-upload-area" id="file-upload-area">
                            <div class="file-upload-icon">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <h3>Drop files here or click to upload</h3>
                            <p>Supported formats: PDF, JPG, PNG (Max 10MB)</p>
                            <input type="file" id="file-input" multiple accept=".pdf,.jpg,.jpeg,.png" style="display: none;">
                        </div>

                        <!-- Upload Form -->
                        <div id="upload-form" style="display: none; margin-top: 2rem;">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">File Type</label>
                                    <select id="file-type" class="form-control">
                                        <option value="lab-report">Lab Report</option>
                                        <option value="prescription">Prescription</option>
                                        <option value="xray">X-Ray</option>
                                        <option value="mri">MRI Scan</option>
                                        <option value="ct-scan">CT Scan</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Description</label>
                                    <input type="text" id="file-description" class="form-control" placeholder="Brief description of the file">
                                </div>
                            </div>
                            <div style="margin-top: 1rem;">
                                <button class="btn btn-success" id="upload-btn">
                                    <i class="fas fa-upload"></i> Upload Files
                                </button>
                                <button class="btn btn-secondary" id="cancel-upload-btn">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                            </div>
                        </div>

                        <!-- Files List -->
                        <div class="file-list" id="files-list">
                            <p class="text-center text-gray-500">Loading files...</p>
                        </div>
                    </div>

                    <!-- Export Data Section -->
                    <div id="export" class="section">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Export Health Data</h2>
                                <p class="section-subtitle">Download your health records for backup or sharing</p>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Complete Health Report</h3>
                                </div>
                                <p>Download a comprehensive PDF report containing all your health information.</p>
                                <button class="btn btn-primary" id="export-all-btn">
                                    <i class="fas fa-file-pdf"></i> Download Complete Report
                                </button>
                            </div>

                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Medical Summary</h3>
                                </div>
                                <p>Get a concise summary of your medical information and recent visits.</p>
                                <button class="btn btn-primary" id="export-summary-btn">
                                    <i class="fas fa-file-alt"></i> Download Summary
                                </button>
                            </div>

                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Vital Signs Chart</h3>
                                </div>
                                <p>Export your vital signs data as a chart or spreadsheet.</p>
                                <button class="btn btn-primary" id="export-vitals-btn">
                                    <i class="fas fa-chart-line"></i> Download Vitals
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Doctor Visit Modal -->
    <div id="visit-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add Doctor Visit</h3>
                <button class="close-btn" id="close-visit-modal">&times;</button>
            </div>
            <form id="visit-form">
                <div class="form-group">
                    <label class="form-label">Visit Date</label>
                    <input type="date" id="visit-date" name="visit_date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Doctor Name</label>
                    <input type="text" id="doctor-name" name="doctor_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Specialty</label>
                    <input type="text" id="specialty" name="specialty" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea id="visit-notes" name="notes" class="form-control" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Prescription</label>
                    <textarea id="prescription" name="prescription" class="form-control" rows="3"></textarea>
                </div>
                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                    <button type="button" class="btn btn-secondary" id="cancel-visit-btn">Cancel</button>
                    <button type="submit" class="btn btn-success">Add Visit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Vital Signs Modal -->
    <div id="vital-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add Vital Signs</h3>
                <button class="close-btn" id="close-vital-modal">&times;</button>
            </div>
            <form id="vital-form">
                <div class="form-group">
                    <label class="form-label">Record Date</label>
                    <input type="date" id="record-date" name="record_date" class="form-control" required>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Blood Pressure (Systolic)</label>
                        <input type="number" id="bp-systolic" name="bp_systolic" class="form-control" placeholder="120">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Blood Pressure (Diastolic)</label>
                        <input type="number" id="bp-diastolic" name="bp_diastolic" class="form-control" placeholder="80">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Heart Rate (bpm)</label>
                        <input type="number" id="heart-rate" name="heart_rate" class="form-control" placeholder="72">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Temperature (°F)</label>
                        <input type="number" id="temperature" name="temperature" class="form-control" step="0.1" placeholder="98.6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Weight (lbs)</label>
                        <input type="number" id="weight" name="weight" class="form-control" step="0.1" placeholder="150">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Height (inches)</label>
                        <input type="number" id="height" name="height" class="form-control" step="0.1" placeholder="68">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Blood Sugar (mg/dL)</label>
                        <input type="number" id="blood-sugar" name="blood_sugar" class="form-control" placeholder="100">
                    </div>
                </div>
                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                    <button type="button" class="btn btn-secondary" id="cancel-vital-btn">Cancel</button>
                    <button type="submit" class="btn btn-success">Add Record</button>
                </div>
            </form>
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

    <script>
        // Global variables
        let currentSection = 'overview';
        let selectedFiles = [];
        let healthData = {};

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadHealthData();
            setupEventListeners();
            setupFileUpload();
        });

        // Setup event listeners
        function setupEventListeners() {
            // Navigation
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    switchSection(this.dataset.section);
                });
            });

            // Personal info form
            document.getElementById('edit-personal-btn').addEventListener('click', togglePersonalEdit);
            document.getElementById('cancel-personal-btn').addEventListener('click', cancelPersonalEdit);
            document.getElementById('personal-info-form').addEventListener('submit', savePersonalInfo);

            // Medical info form
            document.getElementById('edit-medical-btn').addEventListener('click', toggleMedicalEdit);
            document.getElementById('cancel-medical-btn').addEventListener('click', cancelMedicalEdit);
            document.getElementById('medical-info-form').addEventListener('submit', saveMedicalInfo);

            // Doctor visit modal
            document.getElementById('add-visit-btn').addEventListener('click', openVisitModal);
            document.getElementById('close-visit-modal').addEventListener('click', closeVisitModal);
            document.getElementById('cancel-visit-btn').addEventListener('click', closeVisitModal);
            document.getElementById('visit-form').addEventListener('submit', saveVisit);

            // Vital signs modal
            document.getElementById('add-vital-btn').addEventListener('click', openVitalModal);
            document.getElementById('close-vital-modal').addEventListener('click', closeVitalModal);
            document.getElementById('cancel-vital-btn').addEventListener('click', closeVitalModal);
            document.getElementById('vital-form').addEventListener('submit', saveVital);

            // File upload
            document.getElementById('upload-btn').addEventListener('click', uploadFiles);
            document.getElementById('cancel-upload-btn').addEventListener('click', cancelUpload);

            // Export buttons
            document.getElementById('export-all-btn').addEventListener('click', () => exportData('all'));
            document.getElementById('export-summary-btn').addEventListener('click', () => exportData('summary'));
            document.getElementById('export-vitals-btn').addEventListener('click', () => exportData('vitals'));

            // Mobile menu
            document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
                const nav = document.querySelector('nav');
                nav.style.display = nav.style.display === 'block' ? 'none' : 'block';
            });

            // Close modals when clicking outside
            window.addEventListener('click', function(e) {
                if (e.target.classList.contains('modal')) {
                    e.target.style.display = 'none';
                }
            });
        }

        // Load health data
        function loadHealthData() {
            fetch('health-records.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_health_data'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    healthData = data.data;
                    updateUI();
                } else {
                    showNotification('Error loading health data', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error loading health data', 'error');
            });
        }

        // Update UI with health data
        function updateUI() {
            // Update stats
            document.getElementById('total-records').textContent = 
                (healthData.visits?.length || 0) + (healthData.vitals?.length || 0) + (healthData.files?.length || 0);
            document.getElementById('doctor-visits').textContent = healthData.visits?.length || 0;
            document.getElementById('vital-records').textContent = healthData.vitals?.length || 0;
            document.getElementById('uploaded-files').textContent = healthData.files?.length || 0;

            // Update personal info
            if (healthData.personal) {
                document.getElementById('full-name').value = healthData.personal.name || '';
                document.getElementById('email').value = healthData.personal.email || '';
                document.getElementById('age').value = healthData.personal.age || '';
                document.getElementById('gender').value = healthData.personal.gender || '';
                document.getElementById('phone').value = healthData.personal.phone || '';
                document.getElementById('address').value = healthData.personal.address || '';
                document.getElementById('emergency-contact-personal').value = healthData.personal.emergency_contact || '';
            }

            // Update medical info
            if (healthData.medical) {
                document.getElementById('blood-group').value = healthData.medical.blood_group || '';
                document.getElementById('emergency-contact').value = healthData.medical.emergency_contact || '';
                document.getElementById('chronic-conditions').value = healthData.medical.chronic_conditions || '';
                document.getElementById('allergies').value = healthData.medical.allergies || '';
            }

            // Update doctor visits
            updateVisitsList();

            // Update vital signs
            updateVitalsList();

            // Update files list
            updateFilesList();

            // Update overview
            updateOverview();
        }

        // Switch section
        function switchSection(sectionId) {
            // Update navigation
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.toggle('active', link.dataset.section === sectionId);
            });

            // Update content
            document.querySelectorAll('.section').forEach(section => {
                section.classList.toggle('active', section.id === sectionId);
            });

            currentSection = sectionId;
        }

        // Personal info functions
        function togglePersonalEdit() {
            const form = document.getElementById('personal-info-form');
            const inputs = form.querySelectorAll('input, select, textarea');
            const actions = document.getElementById('personal-form-actions');
            const editBtn = document.getElementById('edit-personal-btn');

            inputs.forEach(input => {
                if (input.id !== 'email') { // Email should remain disabled
                    input.disabled = false;
                }
            });

            actions.style.display = 'block';
            editBtn.style.display = 'none';
        }

        function cancelPersonalEdit() {
            const form = document.getElementById('personal-info-form');
            const inputs = form.querySelectorAll('input, select, textarea');
            const actions = document.getElementById('personal-form-actions');
            const editBtn = document.getElementById('edit-personal-btn');

            inputs.forEach(input => input.disabled = true);
            actions.style.display = 'none';
            editBtn.style.display = 'inline-flex';

            // Reset form values
            if (healthData.personal) {
                document.getElementById('full-name').value = healthData.personal.name || '';
                document.getElementById('age').value = healthData.personal.age || '';
                document.getElementById('gender').value = healthData.personal.gender || '';
                document.getElementById('phone').value = healthData.personal.phone || '';
                document.getElementById('address').value = healthData.personal.address || '';
                document.getElementById('emergency-contact-personal').value = healthData.personal.emergency_contact || '';
            }
        }

        function savePersonalInfo(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'update_personal_info');

            fetch('health-records.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    cancelPersonalEdit();
                    loadHealthData(); // Refresh data
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error saving personal information', 'error');
            });
        }

        // Medical info functions
        function toggleMedicalEdit() {
            const form = document.getElementById('medical-info-form');
            const inputs = form.querySelectorAll('input, select, textarea');
            const actions = document.getElementById('medical-form-actions');
            const editBtn = document.getElementById('edit-medical-btn');

            inputs.forEach(input => input.disabled = false);
            actions.style.display = 'block';
            editBtn.style.display = 'none';
        }

        function cancelMedicalEdit() {
            const form = document.getElementById('medical-info-form');
            const inputs = form.querySelectorAll('input, select, textarea');
            const actions = document.getElementById('medical-form-actions');
            const editBtn = document.getElementById('edit-medical-btn');

            inputs.forEach(input => input.disabled = true);
            actions.style.display = 'none';
            editBtn.style.display = 'inline-flex';

            // Reset form values
            if (healthData.medical) {
                document.getElementById('blood-group').value = healthData.medical.blood_group || '';
                document.getElementById('emergency-contact').value = healthData.medical.emergency_contact || '';
                document.getElementById('chronic-conditions').value = healthData.medical.chronic_conditions || '';
                document.getElementById('allergies').value = healthData.medical.allergies || '';
            }
        }

        function saveMedicalInfo(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'update_medical_info');

            fetch('health-records.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    cancelMedicalEdit();
                    loadHealthData(); // Refresh data
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error saving medical information', 'error');
            });
        }

        // Doctor visit functions
        function openVisitModal() {
            document.getElementById('visit-date').value = new Date().toISOString().split('T')[0];
            document.getElementById('visit-modal').style.display = 'block';
        }

        function closeVisitModal() {
            document.getElementById('visit-modal').style.display = 'none';
            document.getElementById('visit-form').reset();
        }

        function saveVisit(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'add_doctor_visit');

            fetch('health-records.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    closeVisitModal();
                    loadHealthData(); // Refresh data
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error saving doctor visit', 'error');
            });
        }

        function updateVisitsList() {
            const listEl = document.getElementById('visits-list');
            
            if (!healthData.visits || healthData.visits.length === 0) {
                listEl.innerHTML = `
                    <div class="card">
                        <div style="text-align: center; padding: 2rem; color: var(--gray-500);">
                            <i class="fas fa-user-md" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                            <h3>No doctor visits recorded</h3>
                            <p>Add your first doctor visit to start tracking your medical consultations</p>
                        </div>
                    </div>
                `;
                return;
            }

            listEl.innerHTML = '';
            healthData.visits.forEach(visit => {
                const visitDate = new Date(visit.visit_date).toLocaleDateString();
                const card = document.createElement('div');
                card.className = 'card';
                
                card.innerHTML = `
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">${visit.doctor_name}</h3>
                            <p style="color: var(--gray-600); margin: 0;">${visit.specialty || 'General Consultation'}</p>
                        </div>
                        <span class="badge badge-success">${visitDate}</span>
                    </div>
                    ${visit.notes ? `<p style="margin-bottom: 1rem;"><strong>Notes:</strong> ${visit.notes}</p>` : ''}
                    ${visit.prescription ? `<p style="margin-bottom: 0;"><strong>Prescription:</strong> ${visit.prescription}</p>` : ''}
                `;
                
                listEl.appendChild(card);
            });
        }

        // Vital signs functions
        function openVitalModal() {
            document.getElementById('record-date').value = new Date().toISOString().split('T')[0];
            document.getElementById('vital-modal').style.display = 'block';
        }

        function closeVitalModal() {
            document.getElementById('vital-modal').style.display = 'none';
            document.getElementById('vital-form').reset();
        }

        function saveVital(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'add_vital_record');

            fetch('health-records.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    closeVitalModal();
                    loadHealthData(); // Refresh data
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error saving vital signs', 'error');
            });
        }

        function updateVitalsList() {
            const listEl = document.getElementById('vitals-list');
            
            if (!healthData.vitals || healthData.vitals.length === 0) {
                listEl.innerHTML = `
                    <div class="card">
                        <div style="text-align: center; padding: 2rem; color: var(--gray-500);">
                            <i class="fas fa-heartbeat" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                            <h3>No vital signs recorded</h3>
                            <p>Start tracking your vital signs to monitor your health over time</p>
                        </div>
                    </div>
                `;
                return;
            }

            listEl.innerHTML = '';
            healthData.vitals.forEach(vital => {
                const recordDate = new Date(vital.record_date).toLocaleDateString();
                const card = document.createElement('div');
                card.className = 'card';
                
                const vitals = [];
                if (vital.blood_pressure_systolic && vital.blood_pressure_diastolic) {
                    vitals.push(`BP: ${vital.blood_pressure_systolic}/${vital.blood_pressure_diastolic} mmHg`);
                }
                if (vital.heart_rate) vitals.push(`HR: ${vital.heart_rate} bpm`);
                if (vital.temperature) vitals.push(`Temp: ${vital.temperature}°F`);
                if (vital.weight) vitals.push(`Weight: ${vital.weight} lbs`);
                if (vital.blood_sugar) vitals.push(`Blood Sugar: ${vital.blood_sugar} mg/dL`);
                
                card.innerHTML = `
                    <div class="card-header">
                        <h3 class="card-title">Vital Signs</h3>
                        <span class="badge badge-success">${recordDate}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                        ${vitals.map(vital => `<div style="padding: 0.5rem; background: var(--gray-50); border-radius: var(--radius-lg); text-align: center;">${vital}</div>`).join('')}
                    </div>
                `;
                
                listEl.appendChild(card);
            });
        }

        // File upload functions
        function setupFileUpload() {
            const uploadArea = document.getElementById('file-upload-area');
            const fileInput = document.getElementById('file-input');

            uploadArea.addEventListener('click', () => fileInput.click());
            uploadArea.addEventListener('dragover', handleDragOver);
            uploadArea.addEventListener('drop', handleDrop);
            fileInput.addEventListener('change', handleFileSelect);
        }

        function handleDragOver(e) {
            e.preventDefault();
            e.currentTarget.classList.add('dragover');
        }

        function handleDrop(e) {
            e.preventDefault();
            e.currentTarget.classList.remove('dragover');
            
            const files = Array.from(e.dataTransfer.files);
            handleFiles(files);
        }

        function handleFileSelect(e) {
            const files = Array.from(e.target.files);
            handleFiles(files);
        }

        function handleFiles(files) {
            selectedFiles = files.filter(file => {
                const validTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
                const maxSize = 10 * 1024 * 1024; // 10MB
                
                if (!validTypes.includes(file.type)) {
                    showNotification(`${file.name} is not a supported file type`, 'error');
                    return false;
                }
                
                if (file.size > maxSize) {
                    showNotification(`${file.name} is too large (max 10MB)`, 'error');
                    return false;
                }
                
                return true;
            });

            if (selectedFiles.length > 0) {
                document.getElementById('upload-form').style.display = 'block';
                updateFilePreview();
            }
        }

        function updateFilePreview() {
            const uploadArea = document.getElementById('file-upload-area');
            uploadArea.innerHTML = `
                <div class="file-upload-icon">
                    <i class="fas fa-check-circle" style="color: var(--success);"></i>
                </div>
                <h3>${selectedFiles.length} file(s) selected</h3>
                <p>${selectedFiles.map(f => f.name).join(', ')}</p>
            `;
        }

        function uploadFiles() {
            if (selectedFiles.length === 0) return;

            const formData = new FormData();
            selectedFiles.forEach(file => {
                formData.append('health_file', file);
            });
            formData.append('file_type', document.getElementById('file-type').value);
            formData.append('file_description', document.getElementById('file-description').value);

            const uploadBtn = document.getElementById('upload-btn');
            uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
            uploadBtn.disabled = true;

            fetch('health-records.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    cancelUpload();
                    updateUI();
                    loadHealthData(); // Refresh data
                    window.location.href = "http://localhost/FYP/health-records.php";


                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                loadHealthData();
               
            })
            .finally(() => {
                uploadBtn.innerHTML = '<i class="fas fa-upload"></i> Upload Files';
                uploadBtn.disabled = false;

            });


            window.location.href = "http://localhost/FYP/health-records.php";
        }

        function cancelUpload() {
            selectedFiles = [];
            document.getElementById('upload-form').style.display = 'none';
            document.getElementById('file-input').value = '';
            
            const uploadArea = document.getElementById('file-upload-area');
            uploadArea.innerHTML = `
                <div class="file-upload-icon">
                    <i class="fas fa-cloud-upload-alt"></i>
                </div>
                <h3>Drop files here or click to upload</h3>
                <p>Supported formats: PDF, JPG, PNG (Max 10MB)</p>
            `;
        }

        function updateFilesList() {
            const listEl = document.getElementById('files-list');
            
            if (!healthData.files || healthData.files.length === 0) {
                listEl.innerHTML = `
                    <div class="card">
                        <div style="text-align: center; padding: 2rem; color: var(--gray-500);">
                            <i class="fas fa-file-upload" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                            <h3>No files uploaded</h3>
                            <p>Upload your medical documents to keep them organized and accessible</p>
                        </div>
                    </div>
                `;
                return;
            }

            listEl.innerHTML = '';
            healthData.files.forEach(file => {
                const uploadDate = new Date(file.upload_date).toLocaleDateString();
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item';
                
                const fileIcon = getFileIcon(file.file_name);
                
                fileItem.innerHTML = `
                    <div class="file-info">
                        <div class="file-icon">
                            <i class="${fileIcon}"></i>
                        </div>
                        <div class="file-details">
                            <h4>${file.file_name}</h4>
                            <p>${file.description || 'No description'} • ${file.file_type} • ${uploadDate}</p>
                        </div>
                    </div>
                    <div class="file-actions">
                        <button class="btn btn-secondary btn-small" onclick="downloadFile('${file.file_path}', '${file.file_name}')">
                            <i class="fas fa-download"></i>
                        </button>
                        <button class="btn btn-danger btn-small" onclick="deleteFile(${file.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                `;
                
                listEl.appendChild(fileItem);
            });
        }

        function getFileIcon(fileName) {
            const extension = fileName.split('.').pop().toLowerCase();
            switch (extension) {
                case 'pdf': return 'fas fa-file-pdf';
                case 'jpg':
                case 'jpeg':
                case 'png': return 'fas fa-file-image';
                default: return 'fas fa-file';
            }
        }

        function downloadFile(filePath, fileName) {
            const link = document.createElement('a');
            link.href = filePath;
            link.download = fileName;
            link.click();
        }

         function deleteFile(fileId) {
          
    if (!confirm('Are you sure you want to delete this file?')) return;

   fetch('health-records.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `action=delete_file&file_id=${encodeURIComponent(fileId)}`
})
.then(response => {
    if (!response.ok) throw new Error('Network response was not ok');
    return response.json();
})
.then(data => {
    if (data.success) {
        showNotification(data.message, 'success');
        loadHealthData();
    } else {
        showNotification(data.message, 'error');
    }
})
.catch(error => {
    console.error('Fetch error:', error);
    showNotification('An error occurred while deleting the file.', 'error');
});

}

        

        // Overview functions
        function updateOverview() {
            const recentActivity = document.getElementById('recent-activity');
            const healthSummary = document.getElementById('health-summary');
            
            // Recent activity
            const activities = [];
            if (healthData.visits && healthData.visits.length > 0) {
                activities.push(`Last doctor visit: ${new Date(healthData.visits[0].visit_date).toLocaleDateString()}`);
            }
            if (healthData.vitals && healthData.vitals.length > 0) {
                activities.push(`Last vital signs: ${new Date(healthData.vitals[0].record_date).toLocaleDateString()}`);
            }
            if (healthData.files && healthData.files.length > 0) {
                activities.push(`Last file upload: ${new Date(healthData.files[0].upload_date).toLocaleDateString()}`);
            }
            
            recentActivity.innerHTML = activities.length > 0 ? 
                activities.map(activity => `<p><i class="fas fa-clock"></i> ${activity}</p>`).join('') :
                '<p style="color: var(--gray-500);">No recent activity</p>';
            
            // Health summary
            const summary = [];
            if (healthData.medical?.blood_group) {
                summary.push(`Blood Group: ${healthData.medical.blood_group}`);
            }
            if (healthData.medical?.chronic_conditions) {
                summary.push(`Conditions: ${healthData.medical.chronic_conditions}`);
            }
            if (healthData.medical?.allergies) {
                summary.push(`Allergies: ${healthData.medical.allergies}`);
            }
            
            healthSummary.innerHTML = summary.length > 0 ? 
                summary.map(item => `<p><i class="fas fa-info-circle"></i> ${item}</p>`).join('') :
                '<p style="color: var(--gray-500);">Complete your medical information to see summary</p>';
        }

        // Export functions
        function exportData(type) {
            showNotification(`${type.charAt(0).toUpperCase() + type.slice(1)} export feature coming soon`, 'info');
        }

        // Utility functions
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `<i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation-triangle' : 'info-circle'}"></i> ${message}`;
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
