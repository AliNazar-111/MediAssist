<?php
// Start session
session_start();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';


// Include database connection
require_once 'config.php';

// Get symptoms from database
$symptoms = [];
try {
    $stmt = $conn->prepare("SELECT * FROM symptoms ORDER BY name ASC");
    $stmt->execute();
    $symptoms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Get conditions for results (in a real app, these would be determined by an algorithm)
$conditions = [];
try {
    $stmt = $conn->prepare("SELECT * FROM conditions LIMIT 3");
    $stmt->execute();
    $conditions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Process form submission
$assessmentId = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_assessment'])) {
    try {
        // Begin transaction
        $conn->beginTransaction();
        
        // Insert into assessments table
        $stmt = $conn->prepare("INSERT INTO assessments (user_id, gender, age_range, created_at) 
                               VALUES (:user_id, :gender, :age_range, NOW())");
        
        $userId = $isLoggedIn ? $_SESSION['user_id'] : null;
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':gender', $_POST['gender']);
        $stmt->bindParam(':age_range', $_POST['age']);
        $stmt->execute();
        
        $assessmentId = $conn->lastInsertId();
        
        // Save medical conditions
        if (isset($_POST['conditions']) && is_array($_POST['conditions'])) {
            foreach ($_POST['conditions'] as $condition) {
                if ($condition !== 'none') {
                    $stmt = $conn->prepare("INSERT INTO assessment_conditions (assessment_id, condition_name) 
                                           VALUES (:assessment_id, :condition_name)");
                    $stmt->bindParam(':assessment_id', $assessmentId);
                    $stmt->bindParam(':condition_name', $condition);
                    $stmt->execute();
                }
            }
        }
        
        // Save symptoms
        if (isset($_POST['symptoms']) && is_array($_POST['symptoms'])) {
            foreach ($_POST['symptoms'] as $symptom) {
                $stmt = $conn->prepare("INSERT INTO assessment_symptoms (assessment_id, symptom_id, severity) 
                                       VALUES (:assessment_id, :symptom_id, :severity)");
                $stmt->bindParam(':assessment_id', $assessmentId);
                $stmt->bindParam(':symptom_id', $symptom);
                $stmt->bindParam(':severity', $_POST['severity']);
                $stmt->execute();
            }
        }
        
        // Save symptom details
        $stmt = $conn->prepare("INSERT INTO assessment_details (assessment_id, duration, severity, description) 
                               VALUES (:assessment_id, :duration, :severity, :description)");
        $stmt->bindParam(':assessment_id', $assessmentId);
        $stmt->bindParam(':duration', $_POST['duration']);
        $stmt->bindParam(':severity', $_POST['severity']);
        $stmt->bindParam(':description', $_POST['symptom_description']);
        $stmt->execute();
        
        // Save risk factors
        $stmt = $conn->prepare("INSERT INTO assessment_risk_factors (assessment_id, travel, sick_contact, medications) 
                               VALUES (:assessment_id, :travel, :sick_contact, :medications)");
        $stmt->bindParam(':assessment_id', $assessmentId);
        $stmt->bindParam(':travel', $_POST['travel']);
        $stmt->bindParam(':sick_contact', $_POST['contact']);
        
        // Convert medications array to comma-separated string
        $medications = isset($_POST['medications']) && is_array($_POST['medications']) ? 
                      implode(',', $_POST['medications']) : '';
        $stmt->bindParam(':medications', $medications);
        $stmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        // Redirect to results page
        header("Location: assessment-results.php?id=" . $assessmentId);
        exit;
        
    } catch (PDOException $e) {
        // Rollback transaction on error
        $conn->rollBack();
        error_log("Assessment error: " . $e->getMessage());
        $error_message = "There was an error saving your assessment. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Symptom Checker - MediAssist</title>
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
        
        
        /* Enhanced Main Content */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 8rem 2rem 4rem;
        }
        
        .page-title {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .page-title h1 {
            font-size: 3.5rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .page-title p {
            color: var(--gray-600);
            font-size: 1.25rem;
            max-width: 600px;
            margin: 0 auto;
            font-weight: 400;
        }
        
        /* Enhanced Symptom Checker */
        .symptom-checker {
            background: var(--white);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-2xl);
            margin-top: 2rem;
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }
        
        .checker-header {
            background: var(--primary-gradient);
            color: var(--white);
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .checker-header::before {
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
        
        .checker-title {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 1rem;
            position: relative;
            z-index: 2;
        }
        
        .progress-container {
            position: relative;
            z-index: 2;
            max-width: 500px;
        }
        
        .progress-bar {
            height: 12px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-full);
            overflow: hidden;
            position: relative;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--white), var(--accent));
            border-radius: var(--radius-full);
            width: 0%;
            transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .progress-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            right: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.5), transparent);
            animation: shimmer 2s infinite;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        .progress-text {
            display: flex;
            justify-content: space-between;
            font-size: 0.95rem;
            margin-top: 0.75rem;
            font-weight: 500;
        }
        
        .checker-content {
            padding: 3rem;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
        }
        
        /* Enhanced Steps */
        .step {
            display: none;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .step.active {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }
        
        .step-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--gray-900);
            position: relative;
        }
        
        .step-title::after {
            content: '';
            position: absolute;
            bottom: -0.5rem;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--primary-gradient);
            border-radius: var(--radius-full);
        }
        
        .step-description {
            color: var(--gray-600);
            margin-bottom: 2.5rem;
            font-size: 1.1rem;
            line-height: 1.7;
        }
        
        /* Enhanced Form Elements */
        .form-group {
            margin-bottom: 2rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: var(--gray-800);
            font-size: 1.1rem;
        }
        
        .form-control {
            width: 100%;
            padding: 1rem 1.25rem;
            font-size: 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            transition: var(--transition-normal);
            font-family: 'Inter', sans-serif;
            background: var(--white);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            transform: translateY(-1px);
        }
        
        .form-select {
            width: 100%;
            padding: 1rem 1.25rem;
            font-size: 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            transition: var(--transition-normal);
            font-family: 'Inter', sans-serif;
            background: var(--white);
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.75rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 3rem;
        }
        
        .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        /* Enhanced Radio Cards */
        .radio-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 0.75rem;
        }
        
        .radio-card {
            position: relative;
        }
        
        .radio-card input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .radio-card label {
            display: block;
            padding: 1.5rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            text-align: center;
            cursor: pointer;
            transition: var(--transition-normal);
            background: var(--white);
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }
        
        .radio-card label::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--primary-gradient);
            opacity: 0;
            transition: var(--transition-normal);
            z-index: 1;
        }
        
        .radio-card label > * {
            position: relative;
            z-index: 2;
        }
        
        .radio-card label::after {
            content: '';
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 20px;
            height: 20px;
            border: 2px solid var(--gray-300);
            border-radius: 50%;
            background: var(--white);
            transition: var(--transition-normal);
            z-index: 3;
        }
        
        .radio-card:hover label {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .radio-card input[type="radio"]:checked + label {
            border-color: var(--primary);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .radio-card input[type="radio"]:checked + label::before {
            opacity: 1;
        }
        
        .radio-card input[type="radio"]:checked + label::after {
            background: var(--success);
            border-color: var(--success);
            content: '✓';
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            color: white;
        }
        
        /* Enhanced Checkbox Group */
        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
            margin-top: 0.75rem;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            transition: var(--transition-normal);
            background: var(--white);
            cursor: pointer;
            position: relative;
        }
        
        .checkbox-item:hover {
            border-color: var(--primary);
            background: var(--primary-light);
            transform: translateY(-1px);
        }
        
        .checkbox-item input[type="checkbox"] {
            margin-right: 0.75rem;
            width: 20px;
            height: 20px;
            accent-color: var(--primary);
            cursor: pointer;
        }
        
        .checkbox-item label {
            font-weight: 500;
            cursor: pointer;
            flex: 1;
        }
        
        .checkbox-item input[type="checkbox"]:checked + label {
            color: var(--primary);
            font-weight: 600;
        }
        
        /* Enhanced Symptom Search */
        .symptom-search {
            position: relative;
            margin-bottom: 2rem;
        }
        
        .search-icon {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            font-size: 1.1rem;
            z-index: 2;
        }
        
        .symptom-search input {
            padding-left: 3.5rem;
            background: var(--white);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
        }
        
        .symptom-search input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        /* Enhanced Symptom Tags */
        .symptom-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.5rem;
            min-height: 60px;
            padding: 1rem;
            border: 2px dashed var(--gray-200);
            border-radius: var(--radius-lg);
            background: var(--gray-50);
        }
        
        .symptom-tag {
            background: var(--primary-gradient);
            color: var(--white);
            padding: 0.75rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideIn 0.3s ease-out;
            box-shadow: var(--shadow-sm);
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px) scale(0.8);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .remove-tag {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            cursor: pointer;
            color: var(--white);
            font-size: 1.2rem;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition-fast);
        }
        
        .remove-tag:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.1);
        }
        
        /* Enhanced Symptom List */
        .symptom-list {
            max-height: 300px;
            overflow-y: auto;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            margin-top: 1rem;
            background: var(--white);
        }
        
        .symptom-item {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--gray-100);
            cursor: pointer;
            transition: var(--transition-fast);
            font-weight: 500;
            position: relative;
        }
        
        .symptom-item:last-child {
            border-bottom: none;
        }
        
        .symptom-item:hover {
            background: var(--primary-light);
            color: var(--primary-dark);
            transform: translateX(4px);
        }
        
        .symptom-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--primary);
            transform: scaleY(0);
            transition: var(--transition-fast);
        }
        
        .symptom-item:hover::before {
            transform: scaleY(1);
        }
        
        /* Enhanced Severity Slider */
        .severity-slider {
            width: 100%;
            margin-top: 1.5rem;
            -webkit-appearance: none;
            appearance: none;
            height: 8px;
            border-radius: var(--radius-full);
            background: var(--gray-200);
            outline: none;
            position: relative;
        }
        
        .severity-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--primary-gradient);
            cursor: pointer;
            box-shadow: var(--shadow-md);
            transition: var(--transition-normal);
        }
        
        .severity-slider::-webkit-slider-thumb:hover {
            transform: scale(1.2);
            box-shadow: var(--shadow-lg);
        }
        
        .severity-slider::-moz-range-thumb {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--primary-gradient);
            cursor: pointer;
            border: none;
            box-shadow: var(--shadow-md);
        }
        
        .slider-labels {
            display: flex;
            justify-content: space-between;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: var(--gray-600);
            font-weight: 500;
        }
        
        /* Enhanced Step Buttons */
        .step-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 3rem;
            gap: 1rem;
        }
        
        .btn-back {
            background: var(--white);
            border: 2px solid var(--gray-300);
            color: var(--gray-700);
            padding: 1rem 2rem;
            border-radius: var(--radius-lg);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-normal);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-back:hover {
            background: var(--gray-100);
            border-color: var(--gray-400);
            transform: translateY(-2px);
        }
        
        .btn-back:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-continue {
            background: var(--primary-gradient);
            color: var(--white);
            padding: 1rem 2rem;
            border-radius: var(--radius-lg);
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: var(--transition-normal);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            overflow: hidden;
        }
        
        .btn-continue:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .btn-continue:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        /* Enhanced Disclaimer */
        .disclaimer {
            margin-top: 3rem;
            padding: 2rem;
            background: linear-gradient(135deg, var(--warning-light) 0%, #fef7cd 100%);
            border-radius: var(--radius-xl);
            border-left: 4px solid var(--warning);
            box-shadow: var(--shadow-sm);
        }
        
        .disclaimer h4 {
            margin-bottom: 0.75rem;
            color: var(--gray-900);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .disclaimer p {
            font-size: 0.95rem;
            color: var(--gray-700);
            line-height: 1.7;
        }
        
        /* Error message styling */
        .error-message {
            background: linear-gradient(135deg, var(--danger-light), #fecaca);
            color: var(--danger);
            padding: 1rem 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--danger);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        /* Footer styles - keeping original structure */
        footer {
            background: var(--gray-900);
            color: var(--white);
            padding: 3rem 0 1.5rem;
            margin-top: 4rem;
        }
        
        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .footer-column h3 {
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            color: var(--white);
            font-weight: 600;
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
        
        /* Enhanced Responsive Design */
        @media (max-width: 1024px) {
            .main-container {
                padding: 7rem 1.5rem 3rem;
            }
            
            .page-title h1 {
                font-size: 3rem;
            }
            
            .checker-content {
                padding: 2rem;
            }
        }
        
        @media (max-width: 768px) {
            .header-container {
                padding: 1rem;
            }
            
            nav ul {
                display: none;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .main-container {
                padding: 6rem 1rem 2rem;
            }
            
            .page-title h1 {
                font-size: 2.5rem;
            }
            
            .checker-header {
                padding: 1.5rem;
                text-align: center;
            }
            
            .checker-content {
                padding: 1.5rem;
            }
            
            .step-title {
                font-size: 1.75rem;
            }
            
            .step-buttons {
                flex-direction: column;
            }
            
            .btn-back, .btn-continue {
                width: 100%;
                justify-content: center;
            }
            
            .radio-group {
                grid-template-columns: 1fr;
            }
            
            .checkbox-group {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .page-title h1 {
                font-size: 2rem;
            }
            
            .logo {
                font-size: 1.25rem;
            }
            
            .logo-icon {
                font-size: 1.5rem;
            }
            
            .step-title {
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
                    <li><a href="my-assessments.php">My Assessment</a></li>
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
            <a href="login.php" class="btn1 btn-outline-login">Login</a>
            <?php endif; ?>
            
            <button class="mobile-menu-btn1">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <!-- Enhanced Main Content -->
    <main class="main-container">
        <div class="page-title">
            <h1>Symptom Checker</h1>
            <p>Get personalized health insights through our advanced AI-powered assessment system</p>
        </div>
        
        <?php if (isset($error_message)): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>
        
        <div class="symptom-checker">
            <div class="checker-header">
                <div class="checker-title">
                    <i class="fas fa-stethoscope" style="margin-right: 0.5rem;"></i>
                    Smart Health Assessment
                </div>
                <div class="progress-container">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progress-fill"></div>
                    </div>
                    <div class="progress-text">
                        <span id="current-step">Step 1 of 5</span>
                        <span id="progress-percent">20%</span>
                    </div>
                </div>
            </div>
            
            <div class="checker-content">
                <form id="symptom-checker-form" method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <!-- Step 1: Basic Information -->
                    <div class="step active" id="step-1">
                        <h2 class="step-title">
                            <i class="fas fa-user-circle" style="margin-right: 0.5rem; color: var(--primary);"></i>
                            Basic Information
                        </h2>
                        <p class="step-description">Help us provide more accurate results by sharing some basic information about yourself.</p>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-venus-mars" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Gender
                            </label>
                            <div class="radio-group">
                                <div class="radio-card">
                                    <input type="radio" name="gender" id="gender-male" value="male" required>
                                    <label for="gender-male">
                                        <i class="fas fa-mars" style="margin-bottom: 0.5rem; font-size: 1.5rem;"></i><br>
                                        Male
                                    </label>
                                </div>
                                <div class="radio-card">
                                    <input type="radio" name="gender" id="gender-female" value="female">
                                    <label for="gender-female">
                                        <i class="fas fa-venus" style="margin-bottom: 0.5rem; font-size: 1.5rem;"></i><br>
                                        Female
                                    </label>
                                </div>
                                <div class="radio-card">
                                    <input type="radio" name="gender" id="gender-other" value="other">
                                    <label for="gender-other">
                                        <i class="fas fa-genderless" style="margin-bottom: 0.5rem; font-size: 1.5rem;"></i><br>
                                        Other
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="age" class="form-label">
                                <i class="fas fa-birthday-cake" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Age Range
                            </label>
                            <select id="age" name="age" class="form-select" required>
                                <option value="" selected disabled>Select your age range</option>
                                <option value="0-12">0-12 years (Child)</option>
                                <option value="13-18">13-18 years (Teenager)</option>
                                <option value="19-30">19-30 years (Young Adult)</option>
                                <option value="31-45">31-45 years (Adult)</option>
                                <option value="46-60">46-60 years (Middle Age)</option>
                                <option value="60+">60+ years (Senior)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-notes-medical" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Pre-existing Medical Conditions
                            </label>
                            <div class="checkbox-group">
                                <div class="checkbox-item">
                                    <input type="checkbox" id="condition-diabetes" name="conditions[]" value="diabetes">
                                    <label for="condition-diabetes">
                                        <i class="fas fa-syringe" style="margin-right: 0.5rem;"></i>
                                        Diabetes
                                    </label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="condition-hypertension" name="conditions[]" value="hypertension">
                                    <label for="condition-hypertension">
                                        <i class="fas fa-heartbeat" style="margin-right: 0.5rem;"></i>
                                        Hypertension
                                    </label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="condition-asthma" name="conditions[]" value="asthma">
                                    <label for="condition-asthma">
                                        <i class="fas fa-lungs" style="margin-right: 0.5rem;"></i>
                                        Asthma
                                    </label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="condition-heart" name="conditions[]" value="heart">
                                    <label for="condition-heart">
                                        <i class="fas fa-heart" style="margin-right: 0.5rem;"></i>
                                        Heart Disease
                                    </label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="condition-thyroid" name="conditions[]" value="thyroid">
                                    <label for="condition-thyroid">
                                        <i class="fas fa-pills" style="margin-right: 0.5rem;"></i>
                                        Thyroid Disorder
                                    </label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="condition-none" name="conditions[]" value="none">
                                    <label for="condition-none">
                                        <i class="fas fa-check-circle" style="margin-right: 0.5rem;"></i>
                                        None of the above
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="step-buttons">
                            <button type="button" class="btn-back" disabled>
                                <i class="fas fa-arrow-left"></i>
                                Back
                            </button>
                            <button type="button" class="btn-continue" id="btn-step-1-next">
                                Continue
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Step 2: Primary Symptoms -->
                    <div class="step" id="step-2">
                        <h2 class="step-title">
                            <i class="fas fa-search-plus" style="margin-right: 0.5rem; color: var(--primary);"></i>
                            Primary Symptoms
                        </h2>
                        <p class="step-description">Search and select all symptoms you're currently experiencing. Be as specific as possible for better results.</p>
                        
                        <div class="symptom-search">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" id="symptom-search" class="form-control" placeholder="Type to search symptoms (e.g., headache, fever, cough)...">
                        </div>
                        
                        <div class="symptom-tags" id="selected-symptoms">
                            <!-- Selected symptoms will appear here -->
                        </div>
                        
                        <div class="symptom-list" id="symptom-list">
                            <?php foreach ($symptoms as $symptom): ?>
                            <div class="symptom-item" data-symptom="<?php echo $symptom['id']; ?>" data-name="<?php echo htmlspecialchars($symptom['name']); ?>">
                                <i class="fas fa-plus-circle" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                <?php echo htmlspecialchars($symptom['name']); ?>
                            </div>
                            <?php endforeach; ?>
                            
                            <?php if (empty($symptoms)): ?>
                            <!-- Enhanced fallback symptoms with icons -->
                            <div class="symptom-item" data-symptom="headache" data-name="Headache">
                                <i class="fas fa-head-side-cough" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Headache
                            </div>
                            <div class="symptom-item" data-symptom="fever" data-name="Fever">
                                <i class="fas fa-thermometer-half" style="margin-right: 0.5rem; color: var(--danger);"></i>
                                Fever
                            </div>
                            <div class="symptom-item" data-symptom="cough" data-name="Cough">
                                <i class="fas fa-lungs-virus" style="margin-right: 0.5rem; color: var(--warning);"></i>
                                Cough
                            </div>
                            <div class="symptom-item" data-symptom="sore-throat" data-name="Sore Throat">
                                <i class="fas fa-head-side-virus" style="margin-right: 0.5rem; color: var(--danger);"></i>
                                Sore Throat
                            </div>
                            <div class="symptom-item" data-symptom="fatigue" data-name="Fatigue">
                                <i class="fas fa-tired" style="margin-right: 0.5rem; color: var(--gray-500);"></i>
                                Fatigue
                            </div>
                            <div class="symptom-item" data-symptom="nausea" data-name="Nausea">
                                <i class="fas fa-dizzy" style="margin-right: 0.5rem; color: var(--success);"></i>
                                Nausea
                            </div>
                            <div class="symptom-item" data-symptom="vomiting" data-name="Vomiting">
                                <i class="fas fa-sad-cry" style="margin-right: 0.5rem; color: var(--danger);"></i>
                                Vomiting
                            </div>
                            <div class="symptom-item" data-symptom="diarrhea" data-name="Diarrhea">
                                <i class="fas fa-toilet" style="margin-right: 0.5rem; color: var(--warning);"></i>
                                Diarrhea
                            </div>
                            <div class="symptom-item" data-symptom="shortness-of-breath" data-name="Shortness of Breath">
                                <i class="fas fa-lungs" style="margin-right: 0.5rem; color: var(--danger);"></i>
                                Shortness of Breath
                            </div>
                            <div class="symptom-item" data-symptom="chest-pain" data-name="Chest Pain">
                                <i class="fas fa-heart-broken" style="margin-right: 0.5rem; color: var(--danger);"></i>
                                Chest Pain
                            </div>
                            <div class="symptom-item" data-symptom="abdominal-pain" data-name="Abdominal Pain">
                                <i class="fas fa-hand-holding-medical" style="margin-right: 0.5rem; color: var(--warning);"></i>
                                Abdominal Pain
                            </div>
                            <div class="symptom-item" data-symptom="back-pain" data-name="Back Pain">
                                <i class="fas fa-user-injured" style="margin-right: 0.5rem; color: var(--warning);"></i>
                                Back Pain
                            </div>
                            <div class="symptom-item" data-symptom="joint-pain" data-name="Joint Pain">
                                <i class="fas fa-bone" style="margin-right: 0.5rem; color: var(--warning);"></i>
                                Joint Pain
                            </div>
                            <div class="symptom-item" data-symptom="muscle-pain" data-name="Muscle Pain">
                                <i class="fas fa-dumbbell" style="margin-right: 0.5rem; color: var(--warning);"></i>
                                Muscle Pain
                            </div>
                            <div class="symptom-item" data-symptom="rash" data-name="Rash">
                                <i class="fas fa-allergies" style="margin-right: 0.5rem; color: var(--danger);"></i>
                                Rash
                            </div>
                            <div class="symptom-item" data-symptom="dizziness" data-name="Dizziness">
                                <i class="fas fa-dizzy" style="margin-right: 0.5rem; color: var(--warning);"></i>
                                Dizziness
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Hidden input container for selected symptoms -->
                        <div id="symptoms-container"></div>
                        
                        <div class="step-buttons">
                            <button type="button" class="btn-back" id="btn-step-2-back">
                                <i class="fas fa-arrow-left"></i>
                                Back
                            </button>
                            <button type="button" class="btn-continue" id="btn-step-2-next">
                                Continue
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Step 3: Symptom Details -->
                    <div class="step" id="step-3">
                        <h2 class="step-title">
                            <i class="fas fa-clipboard-list" style="margin-right: 0.5rem; color: var(--primary);"></i>
                            Symptom Details
                        </h2>
                        <p class="step-description">Provide more details about your symptoms to help us give you the most accurate assessment.</p>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-calendar-alt" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                When did your symptoms start?
                            </label>
                            <div class="radio-group">
                                <div class="radio-card">
                                    <input type="radio" name="duration" id="duration-today" value="today" required>
                                    <label for="duration-today">
                                        <i class="fas fa-clock" style="margin-bottom: 0.5rem; font-size: 1.5rem;"></i><br>
                                        Today
                                    </label>
                                </div>
                                <div class="radio-card">
                                    <input type="radio" name="duration" id="duration-yesterday" value="yesterday">
                                    <label for="duration-yesterday">
                                        <i class="fas fa-calendar-day" style="margin-bottom: 0.5rem; font-size: 1.5rem;"></i><br>
                                        Yesterday
                                    </label>
                                </div>
                                <div class="radio-card">
                                    <input type="radio" name="duration" id="duration-few-days" value="few-days">
                                    <label for="duration-few-days">
                                        <i class="fas fa-calendar-week" style="margin-bottom: 0.5rem; font-size: 1.5rem;"></i><br>
                                        Few days ago
                                    </label>
                                </div>
                                <div class="radio-card">
                                    <input type="radio" name="duration" id="duration-week" value="week">
                                    <label for="duration-week">
                                        <i class="fas fa-calendar-alt" style="margin-bottom: 0.5rem; font-size: 1.5rem;"></i><br>
                                        About a week
                                    </label>
                                </div>
                                <div class="radio-card">
                                    <input type="radio" name="duration" id="duration-longer" value="longer">
                                    <label for="duration-longer">
                                        <i class="fas fa-calendar-times" style="margin-bottom: 0.5rem; font-size: 1.5rem;"></i><br>
                                        Longer than a week
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-exclamation-triangle" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                How severe are your symptoms? <span id="severity-value" style="color: var(--primary); font-weight: 700;">(5/10)</span>
                            </label>
                            <input type="range" id="severity" name="severity" class="severity-slider" min="1" max="10" value="5">
                            <div class="slider-labels">
                                <span><i class="fas fa-smile" style="color: var(--success);"></i> Mild</span>
                                <span><i class="fas fa-meh" style="color: var(--warning);"></i> Moderate</span>
                                <span><i class="fas fa-frown" style="color: var(--danger);"></i> Severe</span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="symptom-description" class="form-label">
                                <i class="fas fa-comment-medical" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Additional details about your symptoms
                            </label>
                            <textarea id="symptom-description" name="symptom_description" class="form-control" rows="4" placeholder="Describe any other details that might be relevant (e.g., triggers, patterns, associated symptoms)..."></textarea>
                        </div>
                        
                        <div class="step-buttons">
                            <button type="button" class="btn-back" id="btn-step-3-back">
                                <i class="fas fa-arrow-left"></i>
                                Back
                            </button>
                            <button type="button" class="btn-continue" id="btn-step-3-next">
                                Continue
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Step 4: Risk Factors -->
                    <div class="step" id="step-4">
                        <h2 class="step-title">
                            <i class="fas fa-shield-alt" style="margin-right: 0.5rem; color: var(--primary);"></i>
                            Risk Factors
                        </h2>
                        <p class="step-description">Help us understand potential risk factors that might be relevant to your symptoms.</p>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-plane" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Have you traveled internationally in the last 30 days?
                            </label>
                            <div class="radio-group">
                                <div class="radio-card">
                                    <input type="radio" name="travel" id="travel-yes" value="yes" required>
                                    <label for="travel-yes">
                                        <i class="fas fa-check-circle" style="margin-bottom: 0.5rem; font-size: 1.5rem; color: var(--success);"></i><br>
                                        Yes
                                    </label>
                                </div>
                                <div class="radio-card">
                                    <input type="radio" name="travel" id="travel-no" value="no">
                                    <label for="travel-no">
                                        <i class="fas fa-times-circle" style="margin-bottom: 0.5rem; font-size: 1.5rem; color: var(--danger);"></i><br>
                                        No
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-users" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Have you been in contact with someone who was sick?
                            </label>
                            <div class="radio-group">
                                <div class="radio-card">
                                    <input type="radio" name="contact" id="contact-yes" value="yes" required>
                                    <label for="contact-yes">
                                        <i class="fas fa-check-circle" style="margin-bottom: 0.5rem; font-size: 1.5rem; color: var(--success);"></i><br>
                                        Yes
                                    </label>
                                </div>
                                <div class="radio-card">
                                    <input type="radio" name="contact" id="contact-no" value="no">
                                    <label for="contact-no">
                                        <i class="fas fa-times-circle" style="margin-bottom: 0.5rem; font-size: 1.5rem; color: var(--danger);"></i><br>
                                        No
                                    </label>
                                </div>
                                <div class="radio-card">
                                    <input type="radio" name="contact" id="contact-unsure" value="unsure">
                                    <label for="contact-unsure">
                                        <i class="fas fa-question-circle" style="margin-bottom: 0.5rem; font-size: 1.5rem; color: var(--warning);"></i><br>
                                        Not sure
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-pills" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Are you currently taking any medications?
                            </label>
                            <div class="checkbox-group">
                                <div class="checkbox-item">
                                    <input type="checkbox" id="med-pain" name="medications[]" value="pain">
                                    <label for="med-pain">
                                        <i class="fas fa-tablets" style="margin-right: 0.5rem;"></i>
                                        Pain relievers
                                    </label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="med-antibiotics" name="medications[]" value="antibiotics">
                                    <label for="med-antibiotics">
                                        <i class="fas fa-capsules" style="margin-right: 0.5rem;"></i>
                                        Antibiotics
                                    </label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="med-blood-pressure" name="medications[]" value="blood-pressure">
                                    <label for="med-blood-pressure">
                                        <i class="fas fa-heartbeat" style="margin-right: 0.5rem;"></i>
                                        Blood pressure medication
                                    </label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="med-allergy" name="medications[]" value="allergy">
                                    <label for="med-allergy">
                                        <i class="fas fa-allergies" style="margin-right: 0.5rem;"></i>
                                        Allergy medication
                                    </label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="med-other" name="medications[]" value="other">
                                    <label for="med-other">
                                        <i class="fas fa-prescription-bottle" style="margin-right: 0.5rem;"></i>
                                        Other medications
                                    </label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" id="med-none" name="medications[]" value="none">
                                    <label for="med-none">
                                        <i class="fas fa-ban" style="margin-right: 0.5rem;"></i>
                                        None
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="step-buttons">
                            <button type="button" class="btn-back" id="btn-step-4-back">
                                <i class="fas fa-arrow-left"></i>
                                Back
                            </button>
                            <button type="button" class="btn-continue" id="btn-step-4-next">
                                Continue
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Step 5: Review & Submit -->
                    <div class="step" id="step-5">
                        <h2 class="step-title">
                            <i class="fas fa-clipboard-check" style="margin-right: 0.5rem; color: var(--primary);"></i>
                            Review & Submit
                        </h2>
                        <p class="step-description">Please review your information before submitting for AI analysis.</p>
                        
                        <div id="review-content" style="background: var(--gray-50); padding: 2rem; border-radius: var(--radius-lg); margin-bottom: 2rem;">
                            <!-- This will be populated via JavaScript -->
                        </div>
                        
                        <div class="disclaimer">
                            <h4>
                                <i class="fas fa-exclamation-triangle" style="color: var(--warning);"></i>
                                Important Medical Disclaimer
                            </h4>
                            <p>This symptom checker is for informational purposes only and is not a qualified medical opinion. Always consult with a healthcare professional for proper diagnosis and treatment. If you're experiencing severe symptoms, seek emergency medical attention immediately.</p>
                        </div>
                        
                        <div class="step-buttons">
                            <button type="button" class="btn-back" id="btn-step-5-back">
                                <i class="fas fa-arrow-left"></i>
                                Back
                            </button>
                            <button type="submit" name="save_assessment" class="btn-continue">
                                <i class="fas fa-brain" style="margin-right: 0.5rem;"></i>
                                Get AI Analysis
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <!-- Footer - keeping original structure -->
    <footer>
        <div class="footer-container">
            <div class="footer-grid">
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
                        <li><a href="tutorials.php">Tutorials</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Legal</h3>
                    <ul>
                        <li><a href="terms.php">Terms of Service</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                        <li><a href="disclaimer.php">Medical Disclaimer</a></li>
                        <li><a href="cookies.php">Cookie Policy</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> MediAssist. All rights reserved. MediAssist is not a substitute for professional medical advice, diagnosis, or treatment.</p>
            </div>
        </div>
    </footer>
    
    <script>
        // WORKING FUNCTIONALITY FROM MY PREVIOUS CODE
        // Step navigation
        const totalSteps = 5;
        let currentStep = 1;
        
        // Update progress bar
        function updateProgress() {
            const progressPercent = (currentStep / totalSteps) * 100;
            document.getElementById('progress-fill').style.width = `${progressPercent}%`;
            document.getElementById('current-step').textContent = `Step ${currentStep} of ${totalSteps}`;
            document.getElementById('progress-percent').textContent = `${Math.round(progressPercent)}%`;
        }
        
        // Show a specific step
        function showStep(stepNumber) {
            // Validate current step before proceeding
            if (stepNumber > currentStep && !validateStep(currentStep)) {
                return false;
            }
            
            // Hide all steps
            document.querySelectorAll('.step').forEach(step => {
                step.classList.remove('active');
            });
            
            // Show the current step
            document.getElementById(`step-${stepNumber}`).classList.add('active');
            
            // Update current step and progress
            currentStep = stepNumber;
            updateProgress();
            
            // If it's the review step, populate the review content
            if (stepNumber === 5) {
                populateReview();
            }
            
            return true;
        }
        
        // Validate the current step
        function validateStep(step) {
            switch(step) {
                case 1:
                    // Check if gender is selected
                    const genderSelected = document.querySelector('input[name="gender"]:checked');
                    if (!genderSelected) {
                        alert('Please select your gender');
                        return false;
                    }
                    
                    // Check if age is selected
                    const ageSelected = document.getElementById('age').value;
                    if (!ageSelected) {
                        alert('Please select your age range');
                        return false;
                    }
                    
                    return true;
                    
                case 2:
                    // Check if at least one symptom is selected
                    const selectedSymptoms = document.querySelectorAll('.symptom-tag');
                    if (selectedSymptoms.length === 0) {
                        alert('Please select at least one symptom');
                        return false;
                    }
                    
                    return true;
                    
                case 3:
                    // Check if duration is selected
                    const durationSelected = document.querySelector('input[name="duration"]:checked');
                    if (!durationSelected) {
                        alert('Please select when your symptoms started');
                        return false;
                    }
                    
                    return true;
                    
                case 4:
                    // Check if travel question is answered
                    const travelSelected = document.querySelector('input[name="travel"]:checked');
                    if (!travelSelected) {
                        alert('Please answer if you have traveled internationally');
                        return false;
                    }
                    
                    // Check if contact question is answered
                    const contactSelected = document.querySelector('input[name="contact"]:checked');
                    if (!contactSelected) {
                        alert('Please answer if you have been in contact with someone who was sick');
                        return false;
                    }
                    
                    return true;
                    
                default:
                    return true;
            }
        }
        
        // Populate the review step
        function populateReview() {
            const reviewContent = document.getElementById('review-content');
            
            // Basic information
            const gender = document.querySelector('input[name="gender"]:checked').value;
            const age = document.getElementById('age').value;
            
            // Medical conditions
            const conditions = [];
            document.querySelectorAll('input[name="conditions[]"]:checked').forEach(checkbox => {
                conditions.push(checkbox.value);
            });
            
            // Symptoms
            const symptoms = [];
            document.querySelectorAll('.symptom-tag').forEach(tag => {
                symptoms.push(tag.textContent.trim().replace('×', '').trim());
            });
            
            // Symptom details
            const duration = document.querySelector('input[name="duration"]:checked').value;
            const severity = document.getElementById('severity').value;
            const description = document.getElementById('symptom-description').value;
            
            // Risk factors
            const travel = document.querySelector('input[name="travel"]:checked').value;
            const contact = document.querySelector('input[name="contact"]:checked').value;
            
            const medications = [];
            document.querySelectorAll('input[name="medications[]"]:checked').forEach(checkbox => {
                medications.push(checkbox.value);
            });
            
            // Create the review HTML
            let reviewHTML = `
                <div style="display: grid; gap: 2rem;">
                    <div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius-lg); border-left: 4px solid var(--primary);">
                        <h3 style="color: var(--primary); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-user"></i> Basic Information
                        </h3>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                            <div>
                                <strong style="color: var(--gray-700);">Gender:</strong><br>
                                <span style="color: var(--gray-900);">${gender.charAt(0).toUpperCase() + gender.slice(1)}</span>
                            </div>
                            <div>
                                <strong style="color: var(--gray-700);">Age Range:</strong><br>
                                <span style="color: var(--gray-900);">${age}</span>
                            </div>
                            <div>
                                <strong style="color: var(--gray-700);">Medical Conditions:</strong><br>
                                <span style="color: var(--gray-900);">${conditions.length > 0 ? conditions.join(', ') : 'None'}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius-lg); border-left: 4px solid var(--secondary);">
                        <h3 style="color: var(--secondary); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-stethoscope"></i> Symptoms & Details
                        </h3>
                        <div style="margin-bottom: 1rem;">
                            <strong style="color: var(--gray-700);">Selected Symptoms:</strong><br>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.5rem;">
                                ${symptoms.map(symptom => `<span style="background: var(--secondary-light); color: var(--secondary-dark); padding: 0.25rem 0.75rem; border-radius: var(--radius-full); font-size: 0.9rem;">${symptom}</span>`).join('')}
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                            <div>
                                <strong style="color: var(--gray-700);">Duration:</strong><br>
                                <span style="color: var(--gray-900);">${duration.replace('-', ' ')}</span>
                            </div>
                            <div>
                                <strong style="color: var(--gray-700);">Severity:</strong><br>
                                <span style="color: var(--gray-900);">${severity}/10</span>
                            </div>
                        </div>
                        ${description ? `
                        <div style="margin-top: 1rem;">
                            <strong style="color: var(--gray-700);">Additional Details:</strong><br>
                            <span style="color: var(--gray-900);">${description}</span>
                        </div>
                        ` : ''}
                    </div>
                    
                    <div style="background: var(--white); padding: 1.5rem; border-radius: var(--radius-lg); border-left: 4px solid var(--accent);">
                        <h3 style="color: var(--accent); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-shield-alt"></i> Risk Factors
                        </h3>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                            <div>
                                <strong style="color: var(--gray-700);">Recent Travel:</strong><br>
                                <span style="color: var(--gray-900);">${travel.charAt(0).toUpperCase() + travel.slice(1)}</span>
                            </div>
                            <div>
                                <strong style="color: var(--gray-700);">Sick Contact:</strong><br>
                                <span style="color: var(--gray-900);">${contact.charAt(0).toUpperCase() + contact.slice(1)}</span>
                            </div>
                            <div>
                                <strong style="color: var(--gray-700);">Medications:</strong><br>
                                <span style="color: var(--gray-900);">${medications.length > 0 && !medications.includes('none') ? medications.join(', ') : 'None'}</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            reviewContent.innerHTML = reviewHTML;
        }
        
        // Next button event listeners
        document.getElementById('btn-step-1-next').addEventListener('click', function() {
            showStep(2);
        });
        
        document.getElementById('btn-step-2-next').addEventListener('click', function() {
            showStep(3);
        });
        
        document.getElementById('btn-step-3-next').addEventListener('click', function() {
            showStep(4);
        });
        
        document.getElementById('btn-step-4-next').addEventListener('click', function() {
            showStep(5);
        });
        
        // Back button event listeners
        document.getElementById('btn-step-2-back').addEventListener('click', function() {
            showStep(1);
        });
        
        document.getElementById('btn-step-3-back').addEventListener('click', function() {
            showStep(2);
        });
        
        document.getElementById('btn-step-4-back').addEventListener('click', function() {
            showStep(3);
        });
        
        document.getElementById('btn-step-5-back').addEventListener('click', function() {
            showStep(4);
        });
        
        // Symptom selection
        const selectedSymptoms = new Set();
        const symptomsContainer = document.getElementById('symptoms-container');
        
        document.getElementById('symptom-list').addEventListener('click', function(e) {
            if (e.target.classList.contains('symptom-item')) {
                const symptomId = e.target.dataset.symptom;
                const symptomName = e.target.dataset.name || e.target.textContent.trim().replace(/^.*?\s/, ''); // Remove icon
                
                if (!selectedSymptoms.has(symptomId)) {
                    selectedSymptoms.add(symptomId);
                    
                    const symptomTag = document.createElement('div');
                    symptomTag.className = 'symptom-tag';
                    symptomTag.dataset.symptom = symptomId;
                    symptomTag.innerHTML = `
                        ${symptomName}
                        <button type="button" class="remove-tag" data-symptom="${symptomId}">×</button>
                    `;
                    
                    document.getElementById('selected-symptoms').appendChild(symptomTag);
                    
                    // Add hidden input for form submission
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'symptoms[]';
                    hiddenInput.value = symptomId;
                    hiddenInput.id = `symptom-input-${symptomId}`;
                    symptomsContainer.appendChild(hiddenInput);
                }
            }
        });
        
        document.getElementById('selected-symptoms').addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-tag')) {
                const symptomId = e.target.dataset.symptom;
                selectedSymptoms.delete(symptomId);
                e.target.parentElement.remove();
                
                // Remove hidden input
                const hiddenInput = document.getElementById(`symptom-input-${symptomId}`);
                if (hiddenInput) {
                    hiddenInput.remove();
                }
            }
        });
        
        // Symptom search
        document.getElementById('symptom-search').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const symptomItems = document.querySelectorAll('.symptom-item');
            
            symptomItems.forEach(item => {
                const symptomText = item.textContent.toLowerCase();
                if (symptomText.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
        
        // Severity slider
        const severitySlider = document.getElementById('severity');
        const severityValue = document.getElementById('severity-value');
        
        severitySlider.addEventListener('input', function(e) {
            const value = e.target.value;
            severityValue.textContent = `(${value}/10)`;
            
            // Change color based on severity
            if (value <= 3) {
                severityValue.style.color = 'var(--success)';
            } else if (value <= 7) {
                severityValue.style.color = 'var(--warning)';
            } else {
                severityValue.style.color = 'var(--danger)';
            }
        });
        
        // Handle "None" checkbox for medical conditions
        document.getElementById('condition-none').addEventListener('change', function() {
            const conditionCheckboxes = document.querySelectorAll('input[name="conditions[]"]:not(#condition-none)');
            if (this.checked) {
                conditionCheckboxes.forEach(checkbox => {
                    checkbox.checked = false;
                    checkbox.disabled = true;
                });
            } else {
                conditionCheckboxes.forEach(checkbox => {
                    checkbox.disabled = false;
                });
            }
        });
        
        // Handle "None" checkbox for medications
        document.getElementById('med-none').addEventListener('change', function() {
            const medCheckboxes = document.querySelectorAll('input[name="medications[]"]:not(#med-none)');
            if (this.checked) {
                medCheckboxes.forEach(checkbox => {
                    checkbox.checked = false;
                    checkbox.disabled = true;
                });
            } else {
                medCheckboxes.forEach(checkbox => {
                    checkbox.disabled = false;
                });
            }
        });
        
        // Initialize
        updateProgress();
        
        // Mobile menu toggle
        document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
            const navLinks = document.querySelector('nav ul');
            
            if (navLinks.style.display === 'flex') {
                navLinks.style.display = 'none';
            } else {
                navLinks.style.display = 'flex';
                navLinks.style.flexDirection = 'column';
                navLinks.style.position = 'absolute';
                navLinks.style.top = '100%';
                navLinks.style.left = '0';
                navLinks.style.width = '100%';
                navLinks.style.backgroundColor = 'rgba(255, 255, 255, 0.95)';
                navLinks.style.backdropFilter = 'blur(20px)';
                navLinks.style.padding = '1rem';
                navLinks.style.boxShadow = 'var(--shadow-lg)';
                navLinks.style.zIndex = '50';
                navLinks.style.borderRadius = '0 0 var(--radius-lg) var(--radius-lg)';
                navLinks.style.gap = '0.5rem';
            }
        });
    </script>
</body>
</html>

