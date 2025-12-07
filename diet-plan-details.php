<?php
// Start session
session_start();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

// Redirect to login if not logged in
if (!$isLoggedIn) {
    header('Location: login.php?redirect=diet-plan-details.php');
    exit;
}

// Include database connection
require_once 'config.php';

// Get plan ID from URL
$planId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// If no plan ID is provided, redirect to diet plans page
if (!$planId) {
    header('Location: diet-plan.php');
    exit;
}

// Get diet plan details
$dietPlan = null;
$planMeals = [];
$planExercises = [];
$daySchedules = [];

try {
    // Get plan details
    $stmt = $conn->prepare("SELECT dp.*, dc.name as category_name 
                           FROM diet_plans dp 
                           LEFT JOIN diet_categories dc ON dp.category_id = dc.id 
                           WHERE dp.id = :id");
    $stmt->bindParam(':id', $planId);
    $stmt->execute();
    $dietPlan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If plan doesn't exist, redirect to diet plans page
    if (!$dietPlan) {
        header('Location: diet-plan.php');
        exit;
    }
    
    // Get plan meals
      $stmt = $conn->prepare("SELECT * FROM diet_plan_meals WHERE plan_id = :plan_id ORDER BY day_number, meal_type");
    $stmt->bindParam(':plan_id', $planId);
    $stmt->execute();
    $planMeals = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get plan exercises
    $stmt = $conn->prepare("SELECT * FROM diet_plan_exercises WHERE plan_id = :plan_id ORDER BY day_number");
    $stmt->bindParam(':plan_id', $planId);
    $stmt->execute();
    $planExercises = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if user already has this plan active
    $stmt = $conn->prepare("SELECT * FROM user_diet_plans 
                           WHERE user_id = :user_id AND diet_plan_id = :plan_id AND status = 'active'");
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':plan_id', $planId);
    $stmt->execute();
    $userActivePlan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get user's day completion statuses if they have the plan
    $dayStatuses = [];
    if ($userActivePlan) {
        $stmt = $conn->prepare("SELECT * FROM user_diet_day_status 
                               WHERE user_id = :user_id AND plan_id = :plan_id");
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':plan_id', $planId);
        $stmt->execute();
        $dayStatusResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Create a lookup array for day statuses
        foreach ($dayStatusResults as $status) {
            $dayStatuses[$status['day_number']] = $status['status'];
        }
    }
    
    // Organize meals and exercises by day
    $duration = intval($dietPlan['duration']) ?: 30;
    for ($day = 1; $day <= $duration; $day++) {
        $daySchedules[$day] = [
            'meals' => [],
            'exercises' => [],
            'status' => isset($dayStatuses[$day]) ? $dayStatuses[$day] : null
        ];
        
        // Add meals for this day
        foreach ($planMeals as $meal) {
            if ($meal['day_number'] == $day) {
                $daySchedules[$day]['meals'][] = $meal;
            }
        }
        
        // Add exercises for this day
        foreach ($planExercises as $exercise) {
            if ($exercise['day_number'] == $day) {
                $daySchedules[$day]['exercises'][] = $exercise;
            }
        }
    }
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    // Don't redirect here, just show an error message
    $dbError = "There was an error retrieving the diet plan. Please try again later.";
}

// Process start plan form submission
$startPlanSuccess = '';
$startPlanError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_plan'])) {
    try {
        // Check if user already has an active plan
        $stmt = $conn->prepare("SELECT * FROM user_diet_plans WHERE user_id = :user_id AND status = 'active'");
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        $existingPlan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existingPlan) {
            // Update existing plan to inactive
            $stmt = $conn->prepare("UPDATE user_diet_plans SET status = 'completed', end_date = CURRENT_DATE() WHERE id = :id");
            $stmt->bindParam(':id', $existingPlan['id']);
            $stmt->execute();
        }
        
        // Calculate end date based on plan duration
        $duration = intval($dietPlan['duration']) ?: 30; // Default to 30 days if not specified
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d', strtotime("+{$duration} days"));
        
        // Insert new diet plan for user
        $stmt = $conn->prepare("INSERT INTO user_diet_plans (user_id, diet_plan_id, start_date, end_date, status) 
                               VALUES (:user_id, :plan_id, :start_date, :end_date, 'active')");
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':plan_id', $planId);
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
        $stmt->execute();
        
        $startPlanSuccess = "You have successfully started the " . htmlspecialchars($dietPlan['name']) . " diet plan!";
        
        // Set a session variable instead of redirecting immediately
        $_SESSION['plan_started'] = true;
        $_SESSION['plan_success_message'] = $startPlanSuccess;
        
        // Use JavaScript to redirect after a short delay
        echo "<script>
            setTimeout(function() {
                window.location.href = 'diet-tracking.php?success=1';
            }, 1000);
        </script>";
        
    } catch (PDOException $e) {
        $startPlanError = "There was an error starting the diet plan. Please try again.";
        error_log("Diet plan start error: " . $e->getMessage());
    }
}

// Helper function to get meal type label
function getMealTypeLabel($type) {
    switch ($type) {
        case 'breakfast':
            return 'Breakfast';
        case 'lunch':
            return 'Lunch';
        case 'dinner':
            return 'Dinner';
        case 'snack_morning':
            return 'Morning Snack';
        case 'snack_afternoon':
            return 'Afternoon Snack';
        case 'snack_evening':
            return 'Evening Snack';
        default:
            return ucfirst($type);
    }
}

// Helper function to get meal type icon
function getMealTypeIcon($type) {
    switch ($type) {
        case 'breakfast':
            return '☕';
        case 'lunch':
            return '🍲';
        case 'dinner':
            return '🍽️';
        case 'snack_morning':
        case 'snack_afternoon':
        case 'snack_evening':
            return '🥪';
        default:
            return '🍴';
    }
}

// Helper function to get exercise type icon
function getExerciseTypeIcon($type) {
    switch (strtolower($type)) {
        case 'cardio':
            return '🏃';
        case 'strength':
            return '💪';
        case 'flexibility':
            return '🧘';
        case 'balance':
            return '⚖️';
        case 'yoga':
            return '🧘‍♀️';
        case 'hiit':
            return '⏱️';
        default:
            return '🏋️';
    }
}

// Get current day (if specified in URL)
$currentDayNumber = isset($_GET['day']) ? intval($_GET['day']) : 1;
if ($currentDayNumber < 1 || ($dietPlan && $currentDayNumber > $dietPlan['duration'])) {
    $currentDayNumber = 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $dietPlan ? htmlspecialchars($dietPlan['name']) : 'Diet Plan Details'; ?> - MediAssist</title>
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
        
        
        nav ul li a:hover,
        nav ul li a.active {
            color: var(--primary);
            background: var(--primary-light);
            transform: translateY(-1px);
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
        
        /* Enhanced Page Header */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #4facfe 100%);
            padding: 8rem 2rem 4rem;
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
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.6;
            position: relative;
            z-index: 2;
        }
        
        /* Enhanced Alert Styles */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            border-left: 4px solid;
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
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
            color: var(--success);
            border-left-color: var(--success);
        }
        
        .alert-success::before {
            background: var(--success);
        }
        
        .alert-danger {
            background: linear-gradient(135deg, var(--danger-light) 0%, rgba(239, 68, 68, 0.1) 100%);
            color: var(--danger);
            border-left-color: var(--danger);
        }
        
        .alert-danger::before {
            background: var(--danger);
        }
        
        .alert-info {
            background: linear-gradient(135deg, var(--accent-light) 0%, rgba(79, 172, 254, 0.1) 100%);
            color: var(--accent-dark);
            border-left-color: var(--accent);
        }
        
        .alert-info::before {
            background: var(--accent);
        }
        
        /* Enhanced Plan Overview */
        .plan-overview {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-xl);
            padding: 2rem;
            margin: -2rem 2rem 2rem;
            position: relative;
            z-index: 10;
            border: 1px solid var(--gray-200);
            overflow: hidden;
        }
        
        .plan-overview::before {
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
        
        .plan-overview > * {
            position: relative;
            z-index: 2;
        }
        
        .plan-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }
        
        .plan-title h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
        }
        
        .plan-category {
            display: inline-block;
            background: rgba(102, 126, 234, 0.1);
            color: var(--primary);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            border: 1px solid rgba(102, 126, 234, 0.2);
        }
        
        .plan-difficulty {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            font-weight: 600;
            margin-left: 0.5rem;
            border: 1px solid;
        }
        
        .difficulty-easy {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border-color: rgba(16, 185, 129, 0.2);
        }
        
        .difficulty-moderate {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border-color: rgba(245, 158, 11, 0.2);
        }
        
        .difficulty-challenging {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border-color: rgba(239, 68, 68, 0.2);
        }
        
        .plan-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .plan-description {
            margin-bottom: 1.5rem;
            color: var(--gray-600);
            line-height: 1.6;
        }
        
        .plan-meta {
            display: flex;
            gap: 2rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }
        
        .plan-meta-item {
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--white) 100%);
            padding: 0.75rem 1rem;
            border-radius: var(--radius-lg);
            border: 1px solid var(--gray-200);
        }
        
        .plan-meta-icon {
            font-size: 1.2rem;
            margin-right: 0.75rem;
        }
        
        .plan-meta-text {
            font-weight: 600;
            color: var(--gray-700);
        }
        
        /* Enhanced Timeline Container */
        .timeline-container {
            margin-top: 2rem;
            padding: 0 2rem 2rem;
        }
        
        .timeline-header {
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .timeline-header h2 {
            font-size: 2rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
            margin-bottom: 1rem;
        }
        
        .timeline-header p {
            color: var(--gray-600);
            max-width: 700px;
            margin: 0 auto 0.5rem;
        }
        
        .timeline-header small {
            color: var(--gray-500);
            font-style: italic;
        }
        
        /* Enhanced Day Tabs */
        .day-tabs {
            display: flex;
            overflow-x: auto;
            margin-bottom: 2rem;
            padding: 1rem 0;
            scroll-behavior: smooth;
            gap: 0.75rem;
        }
        
        .day-tab {
            flex: 0 0 auto;
            padding: 0.75rem 1.25rem;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: var(--transition-normal);
            position: relative;
            text-decoration: none;
            color: var(--gray-700);
            font-weight: 500;
            box-shadow: var(--shadow-sm);
        }
        
        .day-tab:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            border-color: var(--primary);
        }
        
        .day-tab.active {
            background: var(--primary-gradient);
            color: var(--white);
            border-color: var(--primary);
            box-shadow: var(--shadow-lg);
        }
        
        .day-tab .day-status {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 20px;
            height: 20px;
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            box-shadow: var(--shadow-sm);
        }
        
        .day-tab .day-status.completed {
            background: var(--success);
            color: var(--white);
        }
        
        .day-tab .day-status.skipped {
            background: var(--danger);
            color: var(--white);
        }
        
        /* Enhanced Daily Plan Content */
        .daily-plan-content {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-xl);
            padding: 2rem;
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .daily-plan-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--primary-gradient);
            opacity: 0.01;
            z-index: 1;
        }
        
        .daily-plan-content > * {
            position: relative;
            z-index: 2;
        }
        
        .daily-plan-header {
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .daily-plan-header h3 {
            font-size: 1.75rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .daily-plan-header p {
            color: var(--gray-600);
        }
        
        /* Enhanced Sections */
        .meals-section,
        .exercises-section {
            margin-bottom: 3rem;
        }
        
        .meals-section h4,
        .exercises-section h4 {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
            border-bottom: 2px solid var(--gray-200);
            padding-bottom: 0.75rem;
        }
        
        /* Enhanced Card Grids */
        .meal-cards,
        .exercise-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
        }
        
        /* Enhanced Meal Cards */
        .meal-card {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            transition: var(--transition-normal);
            border: 1px solid var(--gray-200);
            position: relative;
        }
        
        .meal-card::before {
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
        
        .meal-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-xl);
        }
        
        .meal-card:hover::before {
            opacity: 0.02;
        }
        
        .meal-card > * {
            position: relative;
            z-index: 2;
        }
        
        .meal-card-header {
            padding: 1rem 1.25rem;
            background: linear-gradient(135deg, var(--primary-light) 0%, rgba(102, 126, 234, 0.1) 100%);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .meal-card-title {
            font-weight: 600;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
        }
        
        .meal-card-icon {
            margin-right: 0.75rem;
            font-size: 1.2rem;
        }
        
        .meal-card-time {
            color: var(--primary);
            font-size: 0.9rem;
            font-weight: 500;
            background: rgba(255, 255, 255, 0.8);
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
        }
        
        .meal-card-body {
            padding: 1.25rem;
        }
        
        .meal-card-description {
            margin-bottom: 1rem;
            color: var(--gray-600);
            line-height: 1.5;
        }
        
        .meal-card-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
        }
        
        .meal-card-detail {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--white) 100%);
            padding: 0.75rem;
            border-radius: var(--radius-lg);
            border: 1px solid var(--gray-200);
            text-align: center;
        }
        
        .meal-card-detail-label {
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.85rem;
            display: block;
            margin-bottom: 0.25rem;
        }
        
        .meal-card-detail-value {
            color: var(--primary);
            font-weight: 700;
            font-size: 1rem;
        }
        
        /* Enhanced Exercise Cards */
        .exercise-card {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            transition: var(--transition-normal);
            border: 1px solid var(--gray-200);
            position: relative;
        }
        
        .exercise-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--secondary-gradient);
            opacity: 0;
            transition: var(--transition-normal);
            z-index: 1;
        }
        
        .exercise-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-xl);
        }
        
        .exercise-card:hover::before {
            opacity: 0.02;
        }
        
        .exercise-card > * {
            position: relative;
            z-index: 2;
        }
        
        .exercise-card-header {
            padding: 1rem 1.25rem;
            background: linear-gradient(135deg, var(--secondary-light) 0%, rgba(240, 147, 251, 0.1) 100%);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .exercise-card-title {
            font-weight: 600;
            color: var(--secondary-dark);
            display: flex;
            align-items: center;
        }
        
        .exercise-card-icon {
            margin-right: 0.75rem;
            font-size: 1.2rem;
        }
        
        .exercise-card-duration {
            color: var(--secondary);
            font-size: 0.9rem;
            font-weight: 500;
            background: rgba(255, 255, 255, 0.8);
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
        }
        
        .exercise-card-body {
            padding: 1.25rem;
        }
        
        .exercise-card-description {
            margin-bottom: 1rem;
            color: var(--gray-600);
            line-height: 1.5;
        }
        
        /* Enhanced Context Menu */
        .context-menu {
            display: none;
            position: absolute;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-2xl);
            z-index: 1000;
            overflow: hidden;
            border: 1px solid var(--gray-200);
            backdrop-filter: blur(10px);
        }
        
        .context-menu-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            transition: var(--transition-normal);
            display: flex;
            align-items: center;
            color: var(--gray-700);
            font-weight: 500;
        }
        
        .context-menu-item:hover {
            background: linear-gradient(135deg, var(--primary-light) 0%, rgba(102, 126, 234, 0.1) 100%);
            color: var(--primary-dark);
        }
        
        .context-menu-item i {
            margin-right: 0.75rem;
            width: 1rem;
        }
        
        /* Enhanced Error Container */
        .error-container {
            text-align: center;
            padding: 3rem 2rem;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-xl);
            margin: 2rem;
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .error-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--danger);
            opacity: 0.02;
            z-index: 1;
        }
        
        .error-container > * {
            position: relative;
            z-index: 2;
        }
        
        .error-container h2 {
            font-size: 1.8rem;
            color: var(--danger);
            margin-bottom: 1rem;
            font-weight: 700;
        }
        
        .error-container p {
            color: var(--gray-600);
            margin-bottom: 1.5rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.6;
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
        
        /* Enhanced Responsive styles */
        @media (max-width: 1024px) {
            .meal-cards,
            .exercise-cards {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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
            
            .page-header {
                padding: 6rem 1rem 3rem;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .plan-overview {
                margin: -1rem 1rem 1rem;
                padding: 1.5rem;
            }
            
            .plan-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .plan-actions {
                width: 100%;
            }
            
            .plan-actions .btn {
                flex: 1;
                text-align: center;
            }
            
            .plan-meta {
                flex-direction: column;
                gap: 0.75rem;
            }
            
            .timeline-container {
                padding: 0 1rem 1rem;
            }
            
            .meal-cards,
            .exercise-cards {
                grid-template-columns: 1fr;
            }
            
            .meal-card-details {
                grid-template-columns: 1fr;
            }
            
            .day-tabs {
                padding: 0.5rem 0;
            }
            
            .day-tab {
                padding: 0.5rem 1rem;
                font-size: 0.9rem;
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
            
            .timeline-header h2 {
                font-size: 1.5rem;
            }
            
            .daily-plan-header h3 {
                font-size: 1.5rem;
            }
        }
        
        /* Enhanced scrollbar */
        .day-tabs::-webkit-scrollbar {
            height: 6px;
        }
        
        .day-tabs::-webkit-scrollbar-track {
            background: linear-gradient(90deg, var(--gray-100) 0%, var(--gray-200) 100%);
            border-radius: var(--radius-sm);
        }
        
        .day-tabs::-webkit-scrollbar-thumb {
            background: var(--primary-gradient);
            border-radius: var(--radius-sm);
        }
        
        .day-tabs::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(90deg, var(--primary-dark) 0%, #4c63d2 100%);
        }
    </style>
</head>
<body>
    <!-- Header -->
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

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1><?php echo $dietPlan ? htmlspecialchars($dietPlan['name']) : 'Diet Plan Details'; ?></h1>
            <p>Detailed information and day-by-day plan for your selected diet.</p>
        </div>
    </section>

    <!-- Main Content -->
    <section class="container" style="padding-top: 0;">
        <?php if (isset($dbError)): ?>
            <div class="error-container">
                <h2>Error</h2>
                <p><?php echo $dbError; ?></p>
                <a href="diet-plan.php" class="btn btn-primary">Back to Diet Plans</a>
            </div>
        <?php else: ?>
            <?php if ($startPlanSuccess): ?>
                <div class="alert alert-success">
                    <?php echo $startPlanSuccess; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($startPlanError): ?>
                <div class="alert alert-danger">
                    <?php echo $startPlanError; ?>
                </div>
            <?php endif; ?>
            
            <!-- Plan Overview -->
            <div class="plan-overview">
                <div class="plan-header">
                    <div class="plan-title">
                        <h2><?php echo htmlspecialchars($dietPlan['name']); ?></h2>
                        <div>
                            <span class="plan-category"><?php echo htmlspecialchars($dietPlan['category_name']); ?></span>
                            <span class="plan-difficulty difficulty-<?php echo strtolower($dietPlan['difficulty']); ?>">
                                <?php 
                                switch($dietPlan['difficulty']) {
                                    case 'Easy':
                                        echo '⭐ Easy';
                                        break;
                                    case 'Moderate':
                                        echo '⭐⭐ Moderate';
                                        break;
                                    case 'Challenging':
                                        echo '⭐⭐⭐ Challenging';
                                        break;
                                    default:
                                        echo htmlspecialchars($dietPlan['difficulty']);
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="plan-actions">
                        <?php if (!$userActivePlan): ?>
                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?id=' . $planId); ?>">
                                <button type="submit" name="start_plan" class="btn btn-primary">Start This Plan</button>
                            </form>
                        <?php else: ?>
                            <a href="diet-tracking.php" class="btn btn-primary">Go to Tracking</a>
                        <?php endif; ?>
                        <a href="diet-plan.php" class="btn btn-outline">Back to Plans</a>
                    </div>
                </div>
                
                <div class="plan-description">
                    <?php echo nl2br(htmlspecialchars($dietPlan['description'])); ?>
                </div>
                
                <div class="plan-meta">
                    <div class="plan-meta-item">
                        <span class="plan-meta-icon">⏱️</span>
                        <span class="plan-meta-text"><?php echo htmlspecialchars($dietPlan['duration']); ?> days</span>
                    </div>
                    
                    <div class="plan-meta-item">
                        <span class="plan-meta-icon">🍽️</span>
                        <span class="plan-meta-text"><?php echo count($planMeals); ?> meals</span>
                    </div>
                    
                    <div class="plan-meta-item">
                        <span class="plan-meta-icon">🏋️</span>
                        <span class="plan-meta-text"><?php echo count($planExercises); ?> exercises</span>
                    </div>
                </div>
            </div>
            
            <!-- Day-by-day Timeline -->
            <div class="timeline-container">
                <div class="timeline-header">
                    <h2>Day-by-Day Plan</h2>
                    <p>View your complete diet and exercise schedule for each day of the plan.</p>
                    <p><small>Right-click on any day to mark it as completed or skipped.</small></p>
                </div>
                
                <!-- Day tabs -->
                <div class="day-tabs">
                    <?php 
                    $duration = intval($dietPlan['duration']) ?: 30;
                    for ($day = 1; $day <= $duration; $day++): 
                        $isActive = ($day == $currentDayNumber);
                        $dayStatus = isset($dayStatuses[$day]) ? $dayStatuses[$day] : null;
                    ?>
                        <a href="?id=<?php echo $planId; ?>&day=<?php echo $day; ?>" 
                           class="day-tab <?php echo $isActive ? 'active' : ''; ?>"
                           data-day="<?php echo $day; ?>"
                           data-plan="<?php echo $planId; ?>">
                            Day <?php echo $day; ?>
                            <?php if ($dayStatus === 'completed'): ?>
                                <span class="day-status completed">✓</span>
                            <?php elseif ($dayStatus === 'skipped'): ?>
                                <span class="day-status skipped">✗</span>
                            <?php endif; ?>
                        </a>
                    <?php endfor; ?>
                </div>
                
                <!-- Daily Plan Content -->
                <div class="daily-plan-content">
                    <div class="daily-plan-header">
                        <h3>Day <?php echo $currentDayNumber; ?> Plan</h3>
                        <p>Follow this plan for optimal results.</p>
                    </div>
                    
                    <!-- Meals Section -->
                    <div class="meals-section">
                        <h4>Meals</h4>
                        
                        <div class="meal-cards">
                            <?php 
                            if (isset($daySchedules[$currentDayNumber]) && !empty($daySchedules[$currentDayNumber]['meals'])): 
                                foreach ($daySchedules[$currentDayNumber]['meals'] as $meal):
                            ?>
                                <div class="meal-card">
                                    <div class="meal-card-header">
                                        <div class="meal-card-title">
                                            <span class="meal-card-icon"><?php echo getMealTypeIcon($meal['meal_type']); ?></span>
                                            <?php echo getMealTypeLabel($meal['meal_type']); ?>
                                        </div>
                                        <div class="meal-card-time"><?php echo htmlspecialchars($meal['time']); ?></div>
                                    </div>
                                    <div class="meal-card-body">
                                        <div class="meal-card-description">
                                            <?php echo htmlspecialchars($meal['description']); ?>
                                        </div>
                                        <div class="meal-card-details">
                                            <div class="meal-card-detail">
                                                <span class="meal-card-detail-label">Calories</span>
                                                <span class="meal-card-detail-value"><?php echo htmlspecialchars($meal['calories']); ?> kcal</span>
                                            </div>
                                            <div class="meal-card-detail">
                                                <span class="meal-card-detail-label">Protein</span>
                                                <span class="meal-card-detail-value"><?php echo htmlspecialchars($meal['protein']); ?> g</span>
                                            </div>
                                            <div class="meal-card-detail">
                                                <span class="meal-card-detail-label">Carbs</span>
                                                <span class="meal-card-detail-value"><?php echo htmlspecialchars($meal['carbs']); ?> g</span>
                                            </div>
                                            <div class="meal-card-detail">
                                                <span class="meal-card-detail-label">Fat</span>
                                                <span class="meal-card-detail-value"><?php echo htmlspecialchars($meal['fat']); ?> g</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php 
                                endforeach;
                            else: 
                            ?>
                                <div class="alert alert-info" style="grid-column: 1 / -1;">
                                    No meals scheduled for Day <?php echo $currentDayNumber; ?>.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Exercises Section -->
                    <div class="exercises-section">
                        <h4>Exercises</h4>
                        
                        <div class="exercise-cards">
                            <?php 
                            if (isset($daySchedules[$currentDayNumber]) && !empty($daySchedules[$currentDayNumber]['exercises'])): 
                                foreach ($daySchedules[$currentDayNumber]['exercises'] as $exercise):
                            ?>
                                <div class="exercise-card">
                                    <div class="exercise-card-header">
                                        <div class="exercise-card-title">
                                            <span class="exercise-card-icon"><?php echo getExerciseTypeIcon($exercise['type']); ?></span>
                                            <?php echo htmlspecialchars($exercise['name']); ?>
                                        </div>
                                        <div class="exercise-card-duration"><?php echo htmlspecialchars($exercise['duration']); ?> min</div>
                                    </div>
                                    <div class="exercise-card-body">
                                        <div class="exercise-card-description">
                                            <?php echo htmlspecialchars($exercise['description']); ?>
                                        </div>
                                        <div>
                                            <strong>Intensity:</strong> <?php echo htmlspecialchars($exercise['intensity']); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php 
                                endforeach;
                            else: 
                            ?>
                                <div class="alert alert-info" style="grid-column: 1 / -1;">
                                    No exercises scheduled for Day <?php echo $currentDayNumber; ?>.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>
    
    <!-- Context Menu for Day Status -->
    <div class="context-menu" id="dayContextMenu">
        <div class="context-menu-item" id="markCompleted">
            <i class="fas fa-check" style="color: var(--success);"></i> Mark as Completed
        </div>
        <div class="context-menu-item" id="markSkipped">
            <i class="fas fa-times" style="color: var(--danger);"></i> Mark as Skipped
        </div>
        <div class="context-menu-item" id="clearStatus">
            <i class="fas fa-undo" style="color: var(--gray-500);"></i> Clear Status
        </div>
    </div>

    <!-- Footer -->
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
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile menu toggle
            document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
                const nav = document.querySelector('nav ul');
                if (nav.style.display === 'flex') {
                    nav.style.display = 'none';
                } else {
                    nav.style.display = 'flex';
                    nav.style.flexDirection = 'column';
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
                    nav.style.gap = '0.5rem';
                }
            });
            
            // Scroll to current day in timeline
            const dayTabs = document.querySelector('.day-tabs');
            const activeDay = document.querySelector('.day-tab.active');
            
            if (dayTabs && activeDay) {
                dayTabs.scrollLeft = activeDay.offsetLeft - dayTabs.offsetWidth / 2 + activeDay.offsetWidth / 2;
            }
            
            // Context menu for day status
            const contextMenu = document.getElementById('dayContextMenu');
            const dayTabsElements = document.querySelectorAll('.day-tab');
            let selectedDay = null;
            let selectedPlan = null;
            
            // Add context menu event to each day tab
            dayTabsElements.forEach(tab => {
                tab.addEventListener('contextmenu', function(e) {
                    e.preventDefault();
                    
                    // Hide any
                    e.preventDefault();
                    
                    // Hide any visible context menu
                    contextMenu.style.display = 'none';
                    
                    // Set selected day and plan
                    selectedDay = this.getAttribute('data-day');
                    selectedPlan = this.getAttribute('data-plan');
                    
                    // Position and show context menu
                    contextMenu.style.left = e.pageX + 'px';
                    contextMenu.style.top = e.pageY + 'px';
                    contextMenu.style.display = 'block';
                });
            });
            
            // Hide context menu when clicking elsewhere
            document.addEventListener('click', function() {
                contextMenu.style.display = 'none';
            });
            
            // Prevent context menu from closing when clicking on it
            contextMenu.addEventListener('click', function(e) {
                e.stopPropagation();
            });
            
            // Mark day as completed
            document.getElementById('markCompleted').addEventListener('click', function() {
                if (selectedDay && selectedPlan) {
                    updateDayStatus(selectedDay, selectedPlan, 'completed');
                }
            });
            
            // Mark day as skipped
            document.getElementById('markSkipped').addEventListener('click', function() {
                if (selectedDay && selectedPlan) {
                    updateDayStatus(selectedDay, selectedPlan, 'skipped');
                }
            });
            
            // Clear day status
            document.getElementById('clearStatus').addEventListener('click', function() {
                if (selectedDay && selectedPlan) {
                    updateDayStatus(selectedDay, selectedPlan, 'clear');
                }
            });
            
            // Function to update day status via AJAX
            function updateDayStatus(day, plan, status) {
                // Create form data
                const formData = new FormData();
                formData.append('update_day_status', '1');
                formData.append('day_number', day);
                formData.append('plan_id', plan);
                formData.append('status', status);
                
                // Send AJAX request
                fetch('update-day-status.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update UI based on status
                        const dayTab = document.querySelector(`.day-tab[data-day="${day}"]`);
                        let statusElement = dayTab.querySelector('.day-status');
                        
                        if (status === 'clear') {
                            // Remove status indicator
                            if (statusElement) {
                                statusElement.remove();
                            }
                        } else {
                            // Create or update status indicator
                            if (!statusElement) {
                                statusElement = document.createElement('span');
                                statusElement.className = `day-status ${status}`;
                                dayTab.appendChild(statusElement);
                            } else {
                                statusElement.className = `day-status ${status}`;
                            }
                            
                            // Set icon based on status
                            statusElement.innerHTML = status === 'completed' ? '✓' : '✗';
                        }
                    } else {
                        alert('Failed to update day status. Please try again.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                });
                
                // Hide context menu
                contextMenu.style.display = 'none';
            }
        });
    </script>
</body>
</html>