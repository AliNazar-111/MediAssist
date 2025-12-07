<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

if (!$isLoggedIn) {
    header("Location: login.php");
    exit;
}

// Include database connection
require_once 'config.php';

$assessmentId = $_GET['id'] ?? null;
$assessment = null;
$symptoms = [];
$details = null;
$aiResults = null;
$error = '';

if ($assessmentId) {
    try {
        // Get assessment data
        $stmt = $conn->prepare("SELECT a.*, u.name as user_name 
                               FROM assessments a 
                               LEFT JOIN users u ON a.user_id = u.id 
                               WHERE a.id = :id");
        $stmt->bindParam(':id', $assessmentId);
        $stmt->execute();
        $assessment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$assessment) {
            $error = "Assessment not found.";
        } else {
            // Check if user has access to this assessment
            $stmt = $conn->prepare("SELECT id FROM saved_assessments WHERE user_id = ? AND assessment_id = ?");
            $stmt->execute([$userId, $assessmentId]);

            if (!$stmt->fetch()) {
                $error = "You don't have access to this assessment.";
            } else {
                // Get saved AI results
                $stmt = $conn->prepare("SELECT * FROM ai_analysis_results WHERE assessment_id = ?");
                $stmt->execute([$assessmentId]);
                $aiResults = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$aiResults) {
                    $error = "No saved AI analysis found for this assessment.";
                } else {
                    // Get assessment symptoms with names
                    $stmt = $conn->prepare("SELECT as_symp.*, s.name as symptom_name, s.category
                                           FROM assessment_symptoms as_symp
                                           JOIN symptoms s ON as_symp.symptom_id = s.id 
                                           WHERE as_symp.assessment_id = :id");
                    $stmt->bindParam(':id', $assessmentId);
                    $stmt->execute();
                    $symptoms = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    // Clean symptom names (remove asterisks)
                    foreach ($symptoms as &$symptom) {
                        if (isset($symptom['symptom_name'])) {
                            $symptom['symptom_name'] = preg_replace('/\*+/', '', $symptom['symptom_name']);
                        }
                        if (isset($symptom['category'])) {
                            $symptom['category'] = preg_replace('/\*+/', '', $symptom['category']);
                        }
                    }

                    // Get assessment details
                    $stmt = $conn->prepare("SELECT * FROM assessment_details WHERE assessment_id = :id");
                    $stmt->bindParam(':id', $assessmentId);
                    $stmt->execute();
                    $details = $stmt->fetch(PDO::FETCH_ASSOC);

                    // Clean AI results fields (remove asterisks)
                    if ($aiResults) {
                        foreach ($aiResults as $key => $value) {
                            if (is_string($value)) {
                                $aiResults[$key] = preg_replace('/\*+/', '', $value);
                            }
                        }
                    }

                    // Clean assessment details fields (remove asterisks)
                    if ($details) {
                        foreach ($details as $key => $value) {
                            if (is_string($value)) {
                                $details[$key] = preg_replace('/\*+/', '', $value);
                            }
                        }
                    }

                    // Parse secondary diagnoses
                    if (!empty($aiResults['secondary_diagnoses'])) {
                        $aiResults['secondary_diagnoses_array'] = explode(';', $aiResults['secondary_diagnoses']);
                    } else {
                        $aiResults['secondary_diagnoses_array'] = [];
                    }
                }
            }
        }

    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $error = "Database error occurred. Please try again.";
    }
} else {
    $error = "No assessment ID provided.";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saved Assessment Results - MediAssist</title>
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
            background: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }
        
        .btn-secondary:hover {
            background: var(--gray-200);
            color: var(--gray-800);
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-menu span {
            font-weight: 500;
            color: var(--gray-700);
            padding: 0.5rem 1rem;
            background: var(--gray-100);
            border-radius: var(--radius-full);
            font-size: 0.9rem;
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
        
        /* Main content */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
            padding-top: 100px;
        }
        
        /* Page header */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #4facfe 100%);
            text-align: center;
            position: relative;
            overflow: hidden;
            padding-bottom: 20px;
            border-radius: var(--radius-2xl);
            margin-bottom: 3rem;
            box-shadow: var(--shadow-xl);
        }
        
        .page-header::before {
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
            50% { transform: translateY(-30px) rotate(180deg); }
        }
        
        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--white);
            font-weight: 800;
            position: relative;
            z-index: 2;
        }
        
        .saved-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            color: var(--white);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            font-weight: 600;
            margin-left: 0.5rem;
            margin-top: 40px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .page-header p {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.9);
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
            position: relative;
            z-index: 2;
        }
        
        .saved-date {
            background: rgba(255, 255, 255, 0.15);
            color: var(--white);
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            font-weight: 600;
            margin-top: 1rem;
            display: inline-block;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        /* Assessment summary */
        .assessment-summary {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .assessment-summary::before {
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
        
        .assessment-summary > * {
            position: relative;
            z-index: 2;
        }
        
        .summary-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .summary-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .summary-item {
            text-align: center;
            padding: 1rem;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--white) 100%);
            border-radius: var(--radius-lg);
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
        }
        
        .summary-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .summary-label {
            font-size: 0.9rem;
            color: var(--gray-500);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .summary-value {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--gray-800);
        }
        
        .reported-symptoms {
            margin-top: 2rem;
        }
        
        .reported-symptoms h4 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--gray-800);
        }
        
        .symptoms-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        
        .symptom-tag {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--accent-light) 100%);
            color: var(--primary-dark);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            font-weight: 600;
            border: 1px solid rgba(102, 126, 234, 0.2);
            transition: var(--transition-normal);
        }
        
        .symptom-tag:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }
        
        /* AI Analysis Section */
        .ai-analysis {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            padding: 2.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .ai-analysis::before {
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
        
        .ai-analysis > * {
            position: relative;
            z-index: 2;
        }
        
        .ai-analysis-header {
            display: flex;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .ai-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-gradient);
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.5rem;
            box-shadow: var(--shadow-md);
        }
        
        .ai-analysis-title {
            font-size: 1.8rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .confidence-badge {
            margin-left: auto;
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius-full);
            font-weight: 700;
            font-size: 0.9rem;
            box-shadow: var(--shadow-sm);
        }
        
        .confidence-high {
            background: linear-gradient(135deg, var(--success-light) 0%, #d1fae5 100%);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        
        .confidence-medium {
            background: linear-gradient(135deg, var(--warning-light) 0%, #fef3c7 100%);
            color: #d69e2e;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        
        .confidence-low {
            background: linear-gradient(135deg, var(--danger-light) 0%, #fee2e2 100%);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .diagnosis-section {
            margin-bottom: 2rem;
        }
        
        .primary-diagnosis {
            background: linear-gradient(135deg, var(--success-light) 0%, #f0fdf4 100%);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(16, 185, 129, 0.2);
            box-shadow: var(--shadow-sm);
        }
        
        .primary-diagnosis h3 {
            color: var(--success);
            font-size: 1.4rem;
            margin-bottom: 1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .secondary-diagnoses {
            background: linear-gradient(135deg, var(--warning-light) 0%, #fffbeb 100%);
            border-radius: var(--radius-lg);
            padding: 2rem;
            border: 1px solid rgba(245, 158, 11, 0.2);
            box-shadow: var(--shadow-sm);
        }
        
        .secondary-diagnoses h4 {
            color: #d69e2e;
            font-size: 1.2rem;
            margin-bottom: 1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .secondary-list {
            list-style: none;
            padding: 0;
        }
        
        .secondary-list li {
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(245, 158, 11, 0.1);
            font-weight: 500;
        }
        
        .secondary-list li:last-child {
            border-bottom: none;
        }
        
        .analysis-content {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--white) 100%);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-bottom: 1.5rem;
            line-height: 1.7;
            border: 1px solid var(--gray-200);
            box-shadow: var(--shadow-sm);
        }
        
        .analysis-content h4 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--gray-800);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .recommendations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .recommendation-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            transition: var(--transition-normal);
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .recommendation-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            opacity: 0.03;
            z-index: 1;
        }
        
        .recommendation-card > * {
            position: relative;
            z-index: 2;
        }
        
        .recommendation-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }
        
        .recommendation-card.urgent {
            border-left: 4px solid var(--danger);
        }
        
        .recommendation-card.urgent::before {
            background: linear-gradient(135deg, var(--danger-light) 0%, #fef2f2 100%);
        }
        
        .recommendation-card.care {
            border-left: 4px solid var(--primary);
        }
        
        .recommendation-card.care::before {
            background: linear-gradient(135deg, var(--primary-light) 0%, #f0f9ff 100%);
        }
        
        .recommendation-card.followup {
            border-left: 4px solid var(--warning);
        }
        
        .recommendation-card.followup::before {
            background: linear-gradient(135deg, var(--warning-light) 0%, #fffbeb 100%);
        }
        
        .recommendation-card.prevention {
            border-left: 4px solid var(--success);
        }
        
        .recommendation-card.prevention::before {
            background: linear-gradient(135deg, var(--success-light) 0%, #f0fdf4 100%);
        }
        
        .recommendation-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
        }
        
        .urgent .recommendation-icon {
            background: linear-gradient(135deg, var(--danger-light) 0%, #fee2e2 100%);
            color: var(--danger);
        }
        
        .care .recommendation-icon {
            background: linear-gradient(135deg, var(--primary-light) 0%, #e0f7ff 100%);
            color: var(--primary);
        }
        
        .followup .recommendation-icon {
            background: linear-gradient(135deg, var(--warning-light) 0%, #fef3c7 100%);
            color: #d69e2e;
        }
        
        .prevention .recommendation-icon {
            background: linear-gradient(135deg, var(--success-light) 0%, #d3f9d8 100%);
            color: var(--success);
        }
        
        .recommendation-card h4 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--gray-800);
        }
        
        .recommendation-card p {
            color: var(--gray-600);
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        
        .error-message {
            background: linear-gradient(135deg, var(--danger-light) 0%, #fef2f2 100%);
            color: var(--danger);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 2rem;
            font-weight: 600;
            border: 1px solid rgba(239, 68, 68, 0.2);
            box-shadow: var(--shadow-sm);
        }
        
        .disclaimer {
            background: linear-gradient(135deg, var(--warning-light) 0%, #fffbeb 100%);
            border: 1px solid rgba(245, 158, 11, 0.2);
            padding: 2rem;
            border-radius: var(--radius-lg);
            margin-top: 3rem;
            box-shadow: var(--shadow-sm);
        }
        
        .disclaimer h4 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--gray-800);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .disclaimer p {
            color: var(--gray-700);
            font-size: 0.95rem;
            line-height: 1.6;
        }
        
        .actions {
            margin-top: 3rem;
            text-align: center;
            padding: 2rem 0;
        }
        
        .actions .btn {
            margin: 0 0.75rem 1rem;
            min-width: 180px;
            padding: 1rem 2rem;
            font-size: 1rem;
        }
        
        /* Enhanced Footer */
        footer {
            background: var(--gray-900);
            color: var(--white);
            padding: 4rem 0 2rem;
            margin-top: 4rem;
            position: relative;
            overflow: hidden;
        }
        
        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, var(--gray-900) 0%, var(--gray-800) 100%);
            z-index: 1;
        }
        
        footer > * {
            position: relative;
            z-index: 2;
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
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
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
            padding: 0.25rem 0;
            display: inline-block;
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
        
        /* Responsive styles */
        @media (max-width: 1024px) {
            .recommendations-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            }
            
            .summary-content {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
            
            nav ul {
                display: none;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .main-container {
                padding: 1rem;
                padding-top: 90px;
            }
            
            .page-header {
                padding: 3rem 1.5rem;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .ai-analysis-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .confidence-badge {
                margin-left: 0;
            }
            
            .recommendations-grid {
                grid-template-columns: 1fr;
            }
            
            .summary-content {
                grid-template-columns: 1fr;
            }
            
            .actions .btn {
                display: block;
                width: 100%;
                margin: 0 0 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 1.75rem;
            }
            
            .logo {
                font-size: 1.25rem;
            }
            
            .logo-icon {
                font-size: 1.5rem;
            }
            
            .ai-analysis,
            .assessment-summary {
                padding: 1.5rem;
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
                        <li><a href="symptom-checker.php">Symptom Checker</a></li>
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

    <!-- Enhanced Main Content -->
    <main class="main-container">
        <?php if ($error): ?>
            <div class="page-header">
                <h1>Error</h1>
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
            
            <div class="actions">
                <a href="my-assessments.php" class="btn btn-primary">Back to My Assessments</a>
                <a href="index.php" class="btn btn-secondary">Back to Home</a>
            </div>
        <?php else: ?>
        <!-- Page header -->
        <div class="page-header">
            <h1>Saved Assessment Results <span class="saved-badge">📋 Saved</span></h1>
            <p>Your complete AI analysis and medical assessment results.</p>
            <div class="saved-date">
                <i class="fas fa-calendar" style="margin-right: 0.5rem;"></i>
                Saved on: <?php echo date('F d, Y \a\t g:i A', strtotime($aiResults['created_at'])); ?>
            </div>
        </div>
        
        <!-- Assessment Summary -->
        <div class="assessment-summary">
            <h3 class="summary-title">
                <i class="fas fa-clipboard-list" style="margin-right: 0.5rem;"></i>
                Assessment Summary
            </h3>
            <div class="summary-content">
                <div class="summary-item">
                    <div class="summary-label">Gender</div>
                    <div class="summary-value"><?php echo ucfirst($assessment['gender']); ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Age Range</div>
                    <div class="summary-value"><?php echo htmlspecialchars($assessment['age_range']); ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Duration</div>
                    <div class="summary-value"><?php echo ucfirst(str_replace('-', ' ', $details['duration'] ?? 'Not specified')); ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Severity</div>
                    <div class="summary-value"><?php echo ($details['severity'] ?? 5) . '/10'; ?></div>
                </div>
            </div>
            
            <?php if (!empty($symptoms)): ?>
            <div class="reported-symptoms">
                <h4>
                    <i class="fas fa-stethoscope" style="margin-right: 0.5rem;"></i>
                    Reported Symptoms:
                </h4>
                <div class="symptoms-grid">
                    <?php foreach ($symptoms as $symptom): ?>
                        <span class="symptom-tag"><?php echo htmlspecialchars($symptom['symptom_name']); ?> (<?php echo $symptom['severity']; ?>/10)</span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- AI Analysis Section -->
        <div class="ai-analysis">
            <div class="ai-analysis-header">
                <div class="ai-icon">🤖</div>
                <h2 class="ai-analysis-title">AI Medical Analysis</h2>
                <div class="confidence-badge confidence-<?php echo $aiResults['confidence_level']; ?>">
                    <i class="fas fa-chart-line" style="margin-right: 0.5rem;"></i>
                    <?php echo ucfirst($aiResults['confidence_level']); ?> Confidence
                </div>
            </div>
            
            <div class="diagnosis-section">
                <?php if ($aiResults['primary_diagnosis']): ?>
                <div class="primary-diagnosis">
                    <h3>
                        🎯 Primary Diagnosis
                    </h3>
                    <p><?php echo htmlspecialchars($aiResults['primary_diagnosis']); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($aiResults['secondary_diagnoses_array'])): ?>
                <div class="secondary-diagnoses">
                    <h4>
                        🔍 Other Possible Conditions
                    </h4>
                    <ul class="secondary-list">
                        <?php foreach ($aiResults['secondary_diagnoses_array'] as $diagnosis): ?>
                            <li><?php echo htmlspecialchars(trim($diagnosis)); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if ($aiResults['detailed_analysis']): ?>
            <div class="analysis-content">
                <h4>
                    📋 Detailed Analysis
                </h4>
                <p><?php echo nl2br(htmlspecialchars($aiResults['detailed_analysis'])); ?></p>
            </div>
            <?php endif; ?>
            
            <div class="recommendations-grid">
                <?php if ($aiResults['red_flags'] && trim($aiResults['red_flags'], "* ") !== ''): ?>
                <div class="recommendation-card urgent">
                    <div class="recommendation-icon">⚠️</div>
                    <h4>Urgent Attention</h4>
                    <p><?php echo nl2br(htmlspecialchars($aiResults['red_flags'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($aiResults['immediate_recommendations'] && trim($aiResults['immediate_recommendations'], "* ") !== ''): ?>
                <div class="recommendation-card care">
                    <div class="recommendation-icon">💊</div>
                    <h4>Immediate Recommendations</h4>
                    <p><?php echo nl2br(htmlspecialchars($aiResults['immediate_recommendations'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($aiResults['home_care'] && trim($aiResults['home_care'], "* ") !== ''): ?>
                <div class="recommendation-card care">
                    <div class="recommendation-icon">🏠</div>
                    <h4>Home Care</h4>
                    <p><?php echo nl2br(htmlspecialchars($aiResults['home_care'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($aiResults['follow_up'] && trim($aiResults['follow_up'], "* ") !== ''): ?>
                <div class="recommendation-card followup">
                    <div class="recommendation-icon">📅</div>
                    <h4>Follow-up Care</h4>
                    <p><?php echo nl2br(htmlspecialchars($aiResults['follow_up'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($aiResults['prevention'] && trim($aiResults['prevention'], "* ") !== ''): ?>
                <div class="recommendation-card prevention">
                    <div class="recommendation-icon">🛡️</div>
                    <h4>Prevention</h4>
                    <p><?php echo nl2br(htmlspecialchars($aiResults['prevention'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="disclaimer">
            <h4>
                ⚠️ Important Medical Disclaimer
            </h4>
            <p>This AI analysis is for informational purposes only and is not a substitute for professional medical advice, diagnosis, or treatment. The AI system provides suggestions based on patterns in medical data but cannot replace the expertise of qualified healthcare professionals. Always consult with a healthcare provider for medical concerns. If you're experiencing severe symptoms or a medical emergency, seek immediate medical attention or call emergency services.</p>
        </div>
        
        <div class="actions">
            <a href="my-assessments.php" class="btn btn-primary">
                <i class="fas fa-arrow-left" style="margin-right: 0.5rem;"></i>
                Back to My Assessments
            </a>
            <a href="symptom-checker.php" class="btn btn-secondary">
                <i class="fas fa-plus" style="margin-right: 0.5rem;"></i>
                New Assessment
            </a>
            <a href="index.php" class="btn btn-outline">
                <i class="fas fa-home" style="margin-right: 0.5rem;"></i>
                Back to Home
            </a>
        </div>
        <?php endif; ?>
    </main>
    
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
        // Enhanced mobile menu toggle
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