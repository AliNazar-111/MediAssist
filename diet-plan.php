<?php
// Start session
session_start();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

// Include database connection
require_once 'config.php';

// Get diet categories
$categories = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM diet_categories ORDER BY name");
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
    }
}

// Get health conditions for filter
$conditions = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM conditions ORDER BY name");
        $stmt->execute();
        $conditions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
    }
}

// Get user preferences if logged in
$userPreferences = null;
$userDietaryRestrictions = [];
$userHealthGoals = [];
$userPreferredCuisines = [];

if ($isLoggedIn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM user_diet_preferences WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        $userPreferences = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($userPreferences) {
            // Parse comma-separated values into arrays
            if (!empty($userPreferences['dietary_restrictions'])) {
                $userDietaryRestrictions = explode(',', $userPreferences['dietary_restrictions']);
            }
            
            if (!empty($userPreferences['health_goals'])) {
                $userHealthGoals = explode(',', $userPreferences['health_goals']);
            }
            
            if (!empty($userPreferences['preferred_cuisines'])) {
                $userPreferredCuisines = explode(',', $userPreferences['preferred_cuisines']);
            }
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
    }
}

// Process filters
$categoryFilter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$conditionFilter = isset($_GET['condition']) ? intval($_GET['condition']) : 0;
$difficultyFilter = isset($_GET['difficulty']) ? $_GET['difficulty'] : '';
$usePreferences = isset($_GET['use_preferences']) ? (bool)$_GET['use_preferences'] : false;

// Build query based on filters
$query = "SELECT DISTINCT dp.*, dc.name as category_name 
          FROM diet_plans dp 
          LEFT JOIN diet_categories dc ON dp.category_id = dc.id";

// Join tables for conditions if needed
if ($conditionFilter > 0) {
    $query .= " LEFT JOIN diet_plan_conditions dpc ON dp.id = dpc.diet_plan_id";
}

// Join tables for dietary restrictions if user has preferences and wants to use them
if ($usePreferences && $userPreferences && !empty($userDietaryRestrictions)) {
    $query .= " LEFT JOIN diet_plan_restrictions dpr ON dp.id = dpr.diet_plan_id";
}

// Join tables for health goals if user has preferences and wants to use them
if ($usePreferences && $userPreferences && !empty($userHealthGoals)) {
    $query .= " LEFT JOIN diet_plan_goals dpg ON dp.id = dpg.diet_plan_id";
}

// Join tables for cuisines if user has preferences and wants to use them
if ($usePreferences && $userPreferences && !empty($userPreferredCuisines)) {
    $query .= " LEFT JOIN diet_plan_cuisines dpc_cuisine ON dp.id = dpc_cuisine.diet_plan_id";
}

$whereConditions = [];
$params = [];

if ($categoryFilter > 0) {
    $whereConditions[] = "dp.category_id = :category_id";
    $params[':category_id'] = $categoryFilter;
}

if ($conditionFilter > 0) {
    $whereConditions[] = "dpc.condition_id = :condition_id";
    $params[':condition_id'] = $conditionFilter;
}

if (!empty($difficultyFilter)) {
    $whereConditions[] = "dp.difficulty = :difficulty";
    $params[':difficulty'] = $difficultyFilter;
}

// Add user preferences to the query if requested
if ($usePreferences && $userPreferences) {
    $preferenceConditions = [];
    
    // Add dietary restrictions
    if (!empty($userDietaryRestrictions)) {
        $restrictionPlaceholders = [];
        foreach ($userDietaryRestrictions as $index => $restriction) {
            $paramName = ":restriction{$index}";
            $restrictionPlaceholders[] = $paramName;
            $params[$paramName] = $restriction;
        }
        $preferenceConditions[] = "dpr.restriction_name IN (" . implode(", ", $restrictionPlaceholders) . ")";
    }
    
    // Add health goals
    if (!empty($userHealthGoals)) {
        $goalPlaceholders = [];
        foreach ($userHealthGoals as $index => $goal) {
            $paramName = ":goal{$index}";
            $goalPlaceholders[] = $paramName;
            $params[$paramName] = $goal;
        }
        $preferenceConditions[] = "dpg.goal_name IN (" . implode(", ", $goalPlaceholders) . ")";
    }
    
    // Add preferred cuisines
    if (!empty($userPreferredCuisines)) {
        $cuisinePlaceholders = [];
        foreach ($userPreferredCuisines as $index => $cuisine) {
            $paramName = ":cuisine{$index}";
            $cuisinePlaceholders[] = $paramName;
            $params[$paramName] = $cuisine;
        }
        $preferenceConditions[] = "dpc_cuisine.cuisine_name IN (" . implode(", ", $cuisinePlaceholders) . ")";
    }
    
    // Add preference conditions to where clause with OR operator
    if (!empty($preferenceConditions)) {
        $whereConditions[] = "(" . implode(" OR ", $preferenceConditions) . ")";
    }
}

if (!empty($whereConditions)) {
    $query .= " WHERE " . implode(" AND ", $whereConditions);
}

$query .= " ORDER BY dp.name";

// Get diet plans
$dietPlans = [];
if ($conn) {
    try {
        $stmt = $conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $dietPlans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
    }
}

// Function to get difficulty badge class
function getDifficultyBadgeClass($difficulty) {
    switch ($difficulty) {
        case 'Easy':
            return 'bg-green-50 text-green-800';
        case 'Moderate':
            return 'bg-yellow-50 text-yellow-800';
        case 'Challenging':
            return 'bg-red-50 text-red-800';
        default:
            return 'bg-gray-50 text-gray-800';
    }
}

// Function to get difficulty badge text
function getDifficultyText($difficulty) {
    switch ($difficulty) {
        case 'Easy':
            return '⭐ Easy';
        case 'Moderate':
            return '⭐⭐ Moderate';
        case 'Challenging':
            return '⭐⭐⭐ Challenging';
        default:
            return $difficulty;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diet Plans - MediAssist</title>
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
        
        /* Enhanced Header styles */
      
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
            gap: 0rem;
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
        
        /* Enhanced Filter Section */
        .filter-section {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-xl);
            padding: 2rem;
            margin: -2rem 2rem 3rem;
            position: relative;
            z-index: 10;
            border: 1px solid var(--gray-200);
            overflow: hidden;
        }
        
        .filter-section::before {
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
        
        .filter-section > * {
            position: relative;
            z-index: 2;
        }
        
        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            align-items: flex-end;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.9rem;
        }
        
        .form-group select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-size: 0.95rem;
            color: var(--gray-800);
            background: var(--white);
            transition: var(--transition-normal);
        }
        
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .filter-actions {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
        }
        
        .preferences-toggle {
            margin-top: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .preferences-toggle input {
            width: 1.2rem;
            height: 1.2rem;
            accent-color: var(--primary);
        }
        
        .preferences-toggle label {
            font-weight: 500;
            color: var(--gray-700);
            cursor: pointer;
        }
        
        .preferences-badge {
            background: var(--success-light);
            color: var(--success);
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        /* Enhanced Diet Plans Grid */
        .diet-plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
            padding: 0 2rem;
        }
        
        .diet-plan-card {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: var(--transition-normal);
            height: 100%;
            display: flex;
            flex-direction: column;
            border: 1px solid var(--gray-200);
            position: relative;
        }
        
        .diet-plan-card::before {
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
        
        .diet-plan-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-2xl);
        }
        
        .diet-plan-card:hover::before {
            opacity: 0.02;
        }
        
        .diet-plan-card > * {
            position: relative;
            z-index: 2;
        }
        
        .diet-plan-image {
            height: 200px;
            background-size: cover;
            background-position: center;
            position: relative;
            overflow: hidden;
        }
        
        .diet-plan-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(102, 126, 234, 0.1) 0%, rgba(116, 75, 162, 0.1) 100%);
            z-index: 1;
        }
        
        .diet-plan-category {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--primary);
            z-index: 2;
            box-shadow: var(--shadow-sm);
        }
        
        .diet-plan-difficulty {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow-sm);
        }
        
        .bg-green-50 {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .bg-yellow-50 {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }
        
        .bg-red-50 {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        .diet-plan-content {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .diet-plan-content h3 {
            font-size: 1.3rem;
            margin-bottom: 0.75rem;
            color: var(--gray-800);
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .diet-plan-content p {
            color: var(--gray-600);
            margin-bottom: 1rem;
            flex-grow: 1;
            line-height: 1.6;
        }
        
        .diet-plan-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
        }
        
        .diet-plan-duration {
            display: flex;
            align-items: center;
            color: var(--gray-600);
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .diet-plan-duration span {
            margin-right: 0.5rem;
            font-size: 1rem;
        }
        
        /* Enhanced Info Section */
        .diet-info-section {
            padding: 4rem 0;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--white) 100%);
            position: relative;
            overflow: hidden;
        }
        
        .diet-info-section::before {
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
        
        .diet-info-section > * {
            position: relative;
            z-index: 2;
        }
        
        .section-header {
            margin-bottom: 3rem;
            text-align: center;
        }
        
        .section-header h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
        }
        
        .section-header p {
            font-size: 1.1rem;
            color: var(--gray-600);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .diet-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            padding: 0 2rem;
        }
        
        .diet-info-card {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            transition: var(--transition-normal);
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .diet-info-card::before {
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
        
        .diet-info-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }
        
        .diet-info-card:hover::before {
            opacity: 0.03;
        }
        
        .diet-info-card > * {
            position: relative;
            z-index: 2;
        }
        
        .diet-info-icon {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            display: block;
        }
        
        .diet-info-card h3 {
            font-size: 1.3rem;
            margin-bottom: 1rem;
            color: var(--gray-800);
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .diet-info-card p {
            color: var(--gray-600);
            line-height: 1.6;
        }
        
        /* Enhanced No Results */
        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-lg);
            margin: 0 2rem;
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .no-results::before {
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
        
        .no-results > * {
            position: relative;
            z-index: 2;
        }
        
        .no-results h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }
        
        .no-results p {
            color: var(--gray-600);
            margin-bottom: 1.5rem;
        }
        
        /* Enhanced Alert */
        .alert {
            margin: 0 2rem 2rem;
            padding: 1.5rem;
            border-radius: var(--radius-xl);
            background: linear-gradient(135deg, var(--accent-light) 0%, rgba(79, 172, 254, 0.1) 100%);
            border: 1px solid rgba(79, 172, 254, 0.2);
            box-shadow: var(--shadow-sm);
        }
        
        .alert p {
            color: var(--accent-dark);
            margin: 0;
        }
        
        .alert a {
            color: var(--accent-dark);
            text-decoration: underline;
            font-weight: 600;
        }
        
        /* Enhanced Footer */
        footer {
            background: var(--gray-900);
            color: var(--white);
            padding: 4rem 0 2rem;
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
            .diet-plans-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 1.5rem;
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
            
            .filter-section {
                margin: -1rem 1rem 2rem;
                padding: 1.5rem;
            }
            
            .filter-form {
                flex-direction: column;
                gap: 1rem;
            }
            
            .form-group {
                min-width: auto;
            }
            
            .filter-actions {
                flex-direction: column;
                width: 100%;
            }
            
            .filter-actions .btn {
                width: 100%;
            }
            
            .diet-plans-grid {
                grid-template-columns: 1fr;
                padding: 0 1rem;
            }
            
            .diet-info-grid {
                grid-template-columns: 1fr;
                padding: 0 1rem;
            }
            
            .no-results {
                margin: 0 1rem;
                padding: 2rem 1rem;
            }
            
            .alert {
                margin: 0 1rem 1rem;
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
            
            .section-header h2 {
                font-size: 2rem;
            }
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
                    <li><a href="diet-preferences.php">Diet Preference</a></li>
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
            <h1>Personalized Diet Plans</h1>
            <p>Discover diet plans tailored to your health needs and goals. Our expert-designed plans help you maintain a balanced diet and improve your overall health.</p>
        </div>
    </section>

    <!-- Main Content -->
    <section class="container" style="padding: 0 0 3rem;">
        <!-- Filter Section -->
        <div class="filter-section">
            <form class="filter-form" method="GET" action="diet-plan.php">
                <div class="form-group">
                    <label for="category">Diet Category</label>
                    <select name="category" id="category">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php echo ($categoryFilter == $category['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="condition">Health Condition</label>
                    <select name="condition" id="condition">
                        <option value="0">All Conditions</option>
                        <?php foreach ($conditions as $condition): ?>
                        <option value="<?php echo $condition['id']; ?>" <?php echo ($conditionFilter == $condition['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($condition['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="difficulty">Difficulty Level</label>
                    <select name="difficulty" id="difficulty">
                        <option value="">All Levels</option>
                        <option value="Easy" <?php echo ($difficultyFilter == 'Easy') ? 'selected' : ''; ?>>Easy</option>
                        <option value="Moderate" <?php echo ($difficultyFilter == 'Moderate') ? 'selected' : ''; ?>>Moderate</option>
                        <option value="Challenging" <?php echo ($difficultyFilter == 'Challenging') ? 'selected' : ''; ?>>Challenging</option>
                    </select>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="diet-plan.php" class="btn btn-outline">Reset</a>
                </div>
                
                <?php if ($isLoggedIn && $userPreferences): ?>
                <div class="preferences-toggle">
                    <input type="checkbox" id="use_preferences" name="use_preferences" value="1" <?php echo $usePreferences ? 'checked' : ''; ?>>
                    <label for="use_preferences">Show plans matching my preferences</label>
                    <?php if ($usePreferences): ?>
                    <span class="preferences-badge">Personalized</span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </form>
        </div>
        
        <?php if ($isLoggedIn && !$userPreferences): ?>
        <div class="alert">
            <p>Set up your <a href="diet-preferences.php">diet preferences</a> to get personalized diet plan recommendations!</p>
        </div>
        <?php endif; ?>
        
        <!-- Diet Plans Grid -->
        <?php if (!empty($dietPlans)): ?>
        <div class="diet-plans-grid">
            <?php foreach ($dietPlans as $plan): ?>
            <div class="diet-plan-card">
                <div class="diet-plan-image" style="background-image: url('<?php echo !empty($plan['image']) ? 'uploads/diet-plans/' . htmlspecialchars($plan['image']) : 'placeholder.png?height=200&width=350'; ?>');">
                    <div class="diet-plan-category"><?php echo htmlspecialchars($plan['category_name']); ?></div>
                    <div class="diet-plan-difficulty <?php echo getDifficultyBadgeClass($plan['difficulty']); ?>">
                        <?php echo getDifficultyText($plan['difficulty']); ?>
                    </div>
                </div>
                <div class="diet-plan-content">
                    <h3><?php echo htmlspecialchars($plan['name']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($plan['description'], 0, 120)) . '...'; ?></p>
                    <div class="diet-plan-meta">
                        <div class="diet-plan-duration">
                            <span>⏱️</span> <?php echo htmlspecialchars($plan['duration']); ?> days
                        </div>
                        <a href="diet-plan-details.php?id=<?php echo $plan['id']; ?>" class="btn btn-outline">View Plan</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="no-results">
            <h3>No Diet Plans Found</h3>
            <p>Try adjusting your filters or check back later for new diet plans.</p>
            <a href="diet-plan.php" class="btn btn-primary">View All Diet Plans</a>
        </div>
        <?php endif; ?>
    </section>

    <!-- Diet Info Section -->
    <section class="diet-info-section">
        <div class="container">
            <div class="section-header">
                <h2>Why Diet Planning Matters</h2>
                <p>A well-planned diet is essential for maintaining good health and preventing various diseases.</p>
            </div>
            
            <div class="diet-info-grid">
                <div class="diet-info-card">
                    <div class="diet-info-icon">🥗</div>
                    <h3>Balanced Nutrition</h3>
                    <p>Our diet plans ensure you get all the essential nutrients your body needs for optimal functioning, including proteins, carbohydrates, fats, vitamins, and minerals.</p>
                </div>
                
                <div class="diet-info-card">
                    <div class="diet-info-icon">❤️</div>
                    <h3>Disease Management</h3>
                    <p>Specific diets can help manage chronic conditions like diabetes, hypertension, and heart disease by controlling blood sugar, blood pressure, and cholesterol levels.</p>
                </div>
                
                <div class="diet-info-card">
                    <div class="diet-info-icon">🧠</div>
                    <h3>Mental Wellbeing</h3>
                    <p>A healthy diet promotes better mental health by providing essential nutrients for brain function and reducing inflammation that can contribute to depression and anxiety.</p>
                </div>
                
                <div class="diet-info-card">
                    <div class="diet-info-icon">⚖️</div>
                    <h3>Weight Management</h3>
                    <p>Our diet plans help you achieve and maintain a healthy weight by balancing calorie intake with your body's energy needs and promoting sustainable eating habits.</p>
                </div>
            </div>
        </div>
    </section>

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
            
            // Auto-submit form when preferences checkbox changes
            const preferencesCheckbox = document.getElementById('use_preferences');
            if (preferencesCheckbox) {
                preferencesCheckbox.addEventListener('change', function() {
                    this.form.submit();
                });
            }
        });
    </script>
</body>
</html>