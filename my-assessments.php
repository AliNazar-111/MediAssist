<?php
// Start session
session_start();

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

$assessments = [];
$error = '';

try {
    // Get saved assessments for the user with AI results info
    $stmt = $conn->prepare("
        SELECT 
            sa.id as saved_id,
            sa.saved_at,
            sa.notes,
            a.id as assessment_id,
            a.gender,
            a.age_range,
            a.created_at,
            ad.duration,
            ad.severity,
            COUNT(asy.id) as symptom_count,
            GROUP_CONCAT(s.name SEPARATOR ', ') as symptoms_list,
            air.id as ai_result_id,
            air.primary_diagnosis,
            air.confidence_level
        FROM saved_assessments sa
        JOIN assessments a ON sa.assessment_id = a.id
        LEFT JOIN assessment_details ad ON a.id = ad.assessment_id
        LEFT JOIN assessment_symptoms asy ON a.id = asy.assessment_id
        LEFT JOIN symptoms s ON asy.symptom_id = s.id
        LEFT JOIN ai_analysis_results air ON a.id = air.assessment_id
        WHERE sa.user_id = ?
        GROUP BY sa.id, a.id
        ORDER BY sa.saved_at DESC
    ");
    $stmt->execute([$userId]);
    $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Failed to load assessments. Please try again.";
    error_log("My Assessments error: " . $e->getMessage());
}

// Handle delete assessment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_assessment'])) {
    $savedId = $_POST['saved_id'];

    try {
        $stmt = $conn->prepare("DELETE FROM saved_assessments WHERE id = ? AND user_id = ?");
        $stmt->execute([$savedId, $userId]);
        
        // Refresh the page
        header("Location: my-assessments.php");
        exit;
    } catch (PDOException $e) {
        $error = "Failed to delete assessment. Please try again.";
        error_log("Delete assessment error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Assessments - MediAssist</title>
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
    
    .btn-danger {
        background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%);
        color: var(--white);
    }
    
    .btn-sm {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
    }
    
  
    
    /* Enhanced Main content */
    .main-container {
       max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
            padding-top: 100px; /* FIXED: Proper spacing from fixed header */
    }
    
    /* Enhanced Page header */
    .page-header {
       background: var(--primary-gradient);
        padding: 4rem 0;
        text-align: center;
        position: relative;
        overflow: hidden;
        border-radius: var(--radius-2xl);
        margin-bottom: 3rem;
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
    
    .page-header p {
        font-size: 1.1rem;
        color: rgba(255, 255, 255, 0.9);
        max-width: 600px;
        margin: 0 auto;
        line-height: 1.6;
        position: relative;
        z-index: 2;
    }
    
    /* Enhanced Stats section */
    .stats-section {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 2rem;
        margin-bottom: 3rem;
    }
    
    .stat-card {
        background: var(--white);
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow-lg);
        padding: 2rem;
        text-align: center;
        border: 1px solid var(--gray-200);
        position: relative;
        overflow: hidden;
        transition: var(--transition-normal);
    }
    
    .stat-card::before {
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
    
    .stat-card > * {
        position: relative;
        z-index: 2;
    }
    
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-xl);
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
        background: var(--primary-gradient);
        border-radius: var(--radius-full);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        font-size: 1.5rem;
        color: var(--white);
        box-shadow: var(--shadow-md);
    }
    
    .stat-number {
        font-size: 2rem;
        font-weight: 800;
        color: var(--gray-800);
        margin-bottom: 0.5rem;
    }
    
    .stat-label {
        color: var(--gray-600);
        font-weight: 500;
    }
    
    /* Enhanced Assessments grid */
    .assessments-section {
        margin-bottom: 3rem;
    }
    
    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .section-title {
        font-size: 1.8rem;
        font-weight: 700;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .assessments-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 2rem;
    }
    
    .assessment-card {
        background: var(--white);
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow-lg);
        padding: 2rem;
        border: 1px solid var(--gray-200);
        position: relative;
        overflow: hidden;
        transition: var(--transition-normal);
        cursor: pointer;
    }
    
    .assessment-card::before {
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
    
    .assessment-card > * {
        position: relative;
        z-index: 2;
    }
    
    .assessment-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-xl);
    }
    
    .assessment-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1.5rem;
    }
    
    .assessment-date {
        font-size: 0.875rem;
        color: var(--gray-500);
        font-weight: 500;
    }
    
    .assessment-id {
        background: linear-gradient(135deg, var(--primary-light) 0%, var(--accent-light) 100%);
        color: var(--primary-dark);
        padding: 0.25rem 0.75rem;
        border-radius: var(--radius-full);
        font-size: 0.8rem;
        font-weight: 600;
    }
    
    .assessment-info {
        margin-bottom: 1.5rem;
    }
    
    .assessment-meta {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .meta-item {
        text-align: center;
        padding: 0.75rem;
        background: linear-gradient(135deg, var(--gray-50) 0%, var(--white) 100%);
        border-radius: var(--radius-lg);
        border: 1px solid var(--gray-200);
    }
    
    .meta-label {
        font-size: 0.8rem;
        color: var(--gray-500);
        margin-bottom: 0.25rem;
        font-weight: 500;
    }
    
    .meta-value {
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--gray-800);
    }
    
    .symptoms-preview {
        margin-bottom: 1.5rem;
    }
    
    .symptoms-preview h4 {
        font-size: 0.9rem;
        font-weight: 600;
        margin-bottom: 0.75rem;
        color: var(--gray-700);
    }
    
    .symptoms-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .symptom-tag {
        background: linear-gradient(135deg, var(--primary-light) 0%, var(--accent-light) 100%);
        color: var(--primary-dark);
        padding: 0.25rem 0.75rem;
        border-radius: var(--radius-full);
        font-size: 0.8rem;
        font-weight: 500;
        border: 1px solid rgba(102, 126, 234, 0.2);
    }
    
    .assessment-actions {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    
    /* AI Results Badge */
    .ai-results-badge {
        display: inline-flex;
        align-items: center;
        background: linear-gradient(135deg, var(--success-light) 0%, #d1fae5 100%);
        color: var(--success);
        padding: 0.25rem 0.75rem;
        border-radius: var(--radius-full);
        font-size: 0.75rem;
        font-weight: 600;
        margin-bottom: 1rem;
        border: 1px solid rgba(16, 185, 129, 0.2);
    }
    
    .ai-results-badge.no-results {
        background: linear-gradient(135deg, var(--warning-light) 0%, #fef3c7 100%);
        color: #d69e2e;
        border: 1px solid rgba(245, 158, 11, 0.2);
    }
    
    .primary-diagnosis-preview {
        background: linear-gradient(135deg, var(--success-light) 0%, #f0fdf4 100%);
        border-radius: var(--radius-lg);
        padding: 1rem;
        margin-bottom: 1rem;
        border: 1px solid rgba(16, 185, 129, 0.2);
    }
    
    .primary-diagnosis-preview h5 {
        font-size: 0.85rem;
        color: var(--success);
        margin-bottom: 0.5rem;
        font-weight: 600;
    }
    
    .primary-diagnosis-preview p {
        font-size: 0.9rem;
        color: var(--gray-700);
        line-height: 1.4;
    }
    
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        background: var(--white);
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
    }
    
    .empty-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, var(--gray-100) 0%, var(--gray-50) 100%);
        border-radius: var(--radius-full);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 2rem;
        font-size: 2rem;
        color: var(--gray-400);
    }
    
    .empty-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--gray-800);
        margin-bottom: 1rem;
    }
    
    .empty-description {
        color: var(--gray-600);
        margin-bottom: 2rem;
        line-height: 1.6;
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
    
    /* Enhanced Modal styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(5px);
    }
    
    .modal-content {
        background: var(--white);
        margin: 10% auto;
        padding: 2.5rem;
        border-radius: var(--radius-xl);
        width: 90%;
        max-width: 500px;
        box-shadow: var(--shadow-2xl);
        position: relative;
        border: 1px solid var(--gray-200);
    }
    
    .close-modal {
        position: absolute;
        top: 1.5rem;
        right: 2rem;
        font-size: 1.8rem;
        font-weight: bold;
        color: var(--gray-400);
        cursor: pointer;
        transition: var(--transition-normal);
    }
    
    .close-modal:hover {
        color: var(--gray-600);
        transform: scale(1.1);
    }
    
    .modal-title {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 1.5rem;
        color: var(--gray-800);
    }
    
    .modal-text {
        color: var(--gray-600);
        margin-bottom: 2rem;
        line-height: 1.6;
    }
    
    .modal-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
    }
    
    /* Enhanced Responsive styles */
    @media (max-width: 1024px) {
        .assessments-grid {
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        }
        
        .stats-section {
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
            padding: 6rem 1rem 2rem;
        }
        
        .page-header h1 {
            font-size: 2rem;
        }
        
        .assessments-grid {
            grid-template-columns: 1fr;
        }
        
        .stats-section {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .section-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .assessment-actions {
            flex-direction: column;
        }
        
        .assessment-actions .btn {
            width: 100%;
            justify-content: center;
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
        
        .assessment-card,
        .stat-card {
            padding: 1.5rem;
        }
        
        .stats-section {
            grid-template-columns: 1fr;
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
            <a href="login.php" class="btn1 btn-outline-login">Login</a>
            <?php endif; ?>
            
            <button class="mobile-menu-btn1">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>


<!-- Enhanced Main Content -->
<main class="main-container">
    <div class="page-header">
        <h1>
            <i class="fas fa-history" style="margin-right: 0.5rem;"></i>
            My Health Assessments
        </h1>
        <p>Track your health journey with saved AI assessments and medical insights.</p>
    </div>
    
    <?php if ($error): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle" style="margin-right: 0.5rem;"></i>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <!-- Enhanced Stats Section -->
    <div class="stats-section">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="stat-number"><?php echo count($assessments); ?></div>
            <div class="stat-label">Total Assessments</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-calendar-week"></i>
            </div>
            <div class="stat-number">
                <?php 
                $thisWeek = array_filter($assessments, function($a) {
                    return strtotime($a['saved_at']) > strtotime('-7 days');
                });
                echo count($thisWeek);
                ?>
            </div>
            <div class="stat-label">This Week</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-number">
                <?php 
                $thisMonth = array_filter($assessments, function($a) {
                    return strtotime($a['saved_at']) > strtotime('-30 days');
                });
                echo count($thisMonth);
                ?>
            </div>
            <div class="stat-label">This Month</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-robot"></i>
            </div>
            <div class="stat-number">
                <?php 
                $withAI = array_filter($assessments, function($a) {
                    return !empty($a['ai_result_id']);
                });
                echo count($withAI);
                ?>
            </div>
            <div class="stat-label">AI Analyzed</div>
        </div>
    </div>
    
    <!-- Enhanced Assessments Section -->
    <div class="assessments-section">
        <div class="section-header">
            <h2 class="section-title">
                <i class="fas fa-folder-open" style="margin-right: 0.5rem;"></i>
                Saved Assessments
            </h2>
            <a href="symptom-checker.php" class="btn btn-primary">
                <i class="fas fa-plus" style="margin-right: 0.5rem;"></i>
                New Assessment
            </a>
        </div>
        
        <?php if (empty($assessments)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-clipboard"></i>
                </div>
                <h3 class="empty-title">No Saved Assessments</h3>
                <p class="empty-description">
                    You haven't saved any health assessments yet. Start by taking a symptom assessment and save it to track your health journey.
                </p>
                <a href="symptom-checker.php" class="btn btn-primary">
                    <i class="fas fa-stethoscope" style="margin-right: 0.5rem;"></i>
                    Start Your First Assessment
                </a>
            </div>
        <?php else: ?>
            <div class="assessments-grid">
                <?php foreach ($assessments as $assessment): ?>
                    <div class="assessment-card">
                        <div class="assessment-header">
                            <div class="assessment-date">
                                <i class="fas fa-calendar" style="margin-right: 0.25rem;"></i>
                                Saved: <?php echo date('M d, Y', strtotime($assessment['saved_at'])); ?>
                            </div>
                            <div class="assessment-id">
                                #<?php echo str_pad($assessment['assessment_id'], 4, '0', STR_PAD_LEFT); ?>
                            </div>
                        </div>
                        
                        <!-- AI Results Status -->
                        <?php if (!empty($assessment['ai_result_id'])): ?>
                            <div class="ai-results-badge">
                                <i class="fas fa-robot" style="margin-right: 0.25rem;"></i>
                                AI Analysis Available
                            </div>
                        <?php else: ?>
                            <div class="ai-results-badge no-results">
                                <i class="fas fa-exclamation-triangle" style="margin-right: 0.25rem;"></i>
                                No AI Analysis
                            </div>
                        <?php endif; ?>
                        
                        <div class="assessment-info">
                            <div class="assessment-meta">
                                <div class="meta-item">
                                    <div class="meta-label">Gender</div>
                                    <div class="meta-value"><?php echo ucfirst($assessment['gender']); ?></div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-label">Age</div>
                                    <div class="meta-value"><?php echo htmlspecialchars($assessment['age_range']); ?></div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-label">Duration</div>
                                    <div class="meta-value"><?php echo ucfirst(str_replace('-', ' ', $assessment['duration'] ?? 'N/A')); ?></div>
                                </div>
                                <div class="meta-item">
                                    <div class="meta-label">Severity</div>
                                    <div class="meta-value"><?php echo ($assessment['severity'] ?? 'N/A') . '/10'; ?></div>
                                </div>
                            </div>
                            
                            <!-- Primary Diagnosis Preview -->
                            <?php if (!empty($assessment['primary_diagnosis'])): ?>
                                <div class="primary-diagnosis-preview">
                                    <h5>
                                        <i class="fas fa-stethoscope" style="margin-right: 0.25rem;"></i>
                                        Primary Diagnosis:
                                    </h5>
                                    <p><?php echo htmlspecialchars($assessment['primary_diagnosis']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($assessment['symptoms_list']): ?>
                                <div class="symptoms-preview">
                                    <h4>
                                        <i class="fas fa-list" style="margin-right: 0.25rem;"></i>
                                        Symptoms (<?php echo $assessment['symptom_count']; ?>):
                                    </h4>
                                    <div class="symptoms-tags">
                                        <?php 
                                        $symptoms = explode(', ', $assessment['symptoms_list']);
                                        $displaySymptoms = array_slice($symptoms, 0, 3);
                                        foreach ($displaySymptoms as $symptom): 
                                        ?>
                                            <span class="symptom-tag"><?php echo htmlspecialchars($symptom); ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($symptoms) > 3): ?>
                                            <span class="symptom-tag">+<?php echo count($symptoms) - 3; ?> more</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="assessment-actions" onclick="event.stopPropagation();">
                            <?php if (!empty($assessment['ai_result_id'])): ?>
                                <!-- Link to saved results page -->
                                <a href="view-saved-results.php?id=<?php echo $assessment['assessment_id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye" style="margin-right: 0.25rem;"></i>
                                    View Saved Results
                                </a>
                            <?php else: ?>
                                <!-- Link to generate new results -->
                                <a href="get-aianalysis-complete.php?id=<?php echo $assessment['assessment_id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-robot" style="margin-right: 0.25rem;"></i>
                                    Generate AI Analysis
                                </a>
                            <?php endif; ?>
                            <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?php echo $assessment['saved_id']; ?>)">
                                <i class="fas fa-trash" style="margin-right: 0.25rem;"></i>
                                Delete
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Enhanced Delete Confirmation Modal -->
<div id="delete-modal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeDeleteModal()">&times;</span>
        <h2 class="modal-title">
            <i class="fas fa-exclamation-triangle" style="margin-right: 0.5rem; color: var(--danger);"></i>
            Confirm Deletion
        </h2>
        <p class="modal-text">
            Are you sure you want to delete this saved assessment? This action cannot be undone and will also remove any associated AI analysis.
        </p>
        <div class="modal-actions">
            <button class="btn btn-outline" onclick="closeDeleteModal()">Cancel</button>
            <form method="POST" style="display: inline;" id="delete-form">
                <input type="hidden" name="saved_id" id="delete-saved-id">
                <button type="submit" name="delete_assessment" class="btn btn-danger">
                    <i class="fas fa-trash" style="margin-right: 0.25rem;"></i>
                    Delete Assessment
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // Enhanced delete confirmation
    function confirmDelete(savedId) {
        document.getElementById('delete-saved-id').value = savedId;
        document.getElementById('delete-modal').style.display = 'block';
    }
    
    function closeDeleteModal() {
        document.getElementById('delete-modal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('delete-modal');
        if (event.target == modal) {
            closeDeleteModal();
        }
    }
    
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