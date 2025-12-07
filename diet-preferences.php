<?php
// Start session
session_start();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

// Redirect to login if not logged in
if (!$isLoggedIn) {
    header('Location: login.php?redirect=diet-preferences.php');
    exit;
}

// Include database connection
require_once 'config.php';

// Initialize variables
$userPreferences = null;
$saveSuccess = false;
$saveError = '';

// Get user's current preferences
try {
    $stmt = $conn->prepare("SELECT * FROM user_diet_preferences WHERE user_id = :user_id");
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $userPreferences = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_preferences'])) {
    try {
        // Get form data
        $dietaryRestrictions = isset($_POST['dietary_restrictions']) ? implode(',', $_POST['dietary_restrictions']) : '';
        $allergies = $_POST['allergies'];
        $healthGoals = isset($_POST['health_goals']) ? implode(',', $_POST['health_goals']) : '';
        $calorieTarget = $_POST['calorie_target'] ? intval($_POST['calorie_target']) : null;
        $proteinTarget = $_POST['protein_target'] ? intval($_POST['protein_target']) : null;
        $carbsTarget = $_POST['carbs_target'] ? intval($_POST['carbs_target']) : null;
        $fatTarget = $_POST['fat_target'] ? intval($_POST['fat_target']) : null;
        $preferredCuisines = isset($_POST['preferred_cuisines']) ? implode(',', $_POST['preferred_cuisines']) : '';
        $dislikedFoods = $_POST['disliked_foods'];
        $mealFrequency = $_POST['meal_frequency'];
        $additionalNotes = $_POST['additional_notes'];
        
        // Check if user already has preferences
        if ($userPreferences) {
            // Update existing preferences
            $stmt = $conn->prepare("UPDATE user_diet_preferences SET 
                                   dietary_restrictions = :dietary_restrictions,
                                   allergies = :allergies,
                                   health_goals = :health_goals,
                                   calorie_target = :calorie_target,
                                   protein_target = :protein_target,
                                   carbs_target = :carbs_target,
                                   fat_target = :fat_target,
                                   preferred_cuisines = :preferred_cuisines,
                                   disliked_foods = :disliked_foods,
                                   meal_frequency = :meal_frequency,
                                   additional_notes = :additional_notes,
                                   updated_at = NOW()
                                   WHERE user_id = :user_id");
        } else {
            // Insert new preferences
            $stmt = $conn->prepare("INSERT INTO user_diet_preferences 
                                   (user_id, dietary_restrictions, allergies, health_goals, 
                                   calorie_target, protein_target, carbs_target, fat_target,
                                   preferred_cuisines, disliked_foods, meal_frequency, additional_notes) 
                                   VALUES 
                                   (:user_id, :dietary_restrictions, :allergies, :health_goals,
                                   :calorie_target, :protein_target, :carbs_target, :fat_target,
                                   :preferred_cuisines, :disliked_foods, :meal_frequency, :additional_notes)");
        }
        
        // Bind parameters
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':dietary_restrictions', $dietaryRestrictions);
        $stmt->bindParam(':allergies', $allergies);
        $stmt->bindParam(':health_goals', $healthGoals);
        $stmt->bindParam(':calorie_target', $calorieTarget);
        $stmt->bindParam(':protein_target', $proteinTarget);
        $stmt->bindParam(':carbs_target', $carbsTarget);
        $stmt->bindParam(':fat_target', $fatTarget);
        $stmt->bindParam(':preferred_cuisines', $preferredCuisines);
        $stmt->bindParam(':disliked_foods', $dislikedFoods);
        $stmt->bindParam(':meal_frequency', $mealFrequency);
        $stmt->bindParam(':additional_notes', $additionalNotes);
        
        // Execute query
        $stmt->execute();
        
        $saveSuccess = true;
        
        // Refresh user preferences
        $stmt = $conn->prepare("SELECT * FROM user_diet_preferences WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        $userPreferences = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $saveError = 'Failed to save preferences. Please try again.';
        error_log("Preferences save error: " . $e->getMessage());
    }
}

// Helper function to check if a value is in a comma-separated list
function isSelected($list, $value) {
    if (!$list) return false;
    $items = explode(',', $list);
    return in_array($value, $items);
}

// Sample data for recommendation cards
$dietTips = [
    [
        'icon' => '🥗',
        'title' => 'Balanced Nutrition',
        'description' => 'Ensure your meals include a variety of nutrients from all food groups.',
        'category' => 'General Health'
    ],
    [
        'icon' => '💧',
        'title' => 'Stay Hydrated',
        'description' => 'Drink at least 8 glasses of water daily for optimal health.',
        'category' => 'Hydration'
    ],
    [
        'icon' => '🏃‍♂️',
        'title' => 'Active Lifestyle',
        'description' => 'Combine your diet plan with regular physical activity.',
        'category' => 'Exercise'
    ],
    [
        'icon' => '⏰',
        'title' => 'Meal Timing',
        'description' => 'Eat regular meals at consistent times to maintain energy levels.',
        'category' => 'Timing'
    ]
];

$nutritionFacts = [
    [
        'nutrient' => 'Protein',
        'daily_value' => '50g',
        'description' => 'Essential for muscle building and repair',
        'color' => 'var(--primary)'
    ],
    [
        'nutrient' => 'Carbohydrates',
        'daily_value' => '300g',
        'description' => 'Primary source of energy for your body',
        'color' => 'var(--accent)'
    ],
    [
        'nutrient' => 'Healthy Fats',
        'daily_value' => '65g',
        'description' => 'Important for brain function and hormone production',
        'color' => 'var(--secondary)'
    ],
    [
        'nutrient' => 'Fiber',
        'daily_value' => '25g',
        'description' => 'Promotes digestive health and satiety',
        'color' => 'var(--success)'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diet Preferences - MediAssist</title>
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
        
        /* Enhanced Alert */
        .alert {
            margin: 2rem 0;
            padding: 1.5rem;
            border-radius: var(--radius-xl);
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
        
        /* Enhanced Card */
        .card {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-xl);
            margin-bottom: 2rem;
            overflow: hidden;
            border: 1px solid var(--gray-200);
            position: relative;
            transition: var(--transition-normal);
        }
        
        .card::before {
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
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-2xl);
        }
        
        .card > * {
            position: relative;
            z-index: 2;
        }
        
        .card-header {
            padding: 2rem;
            border-bottom: 1px solid var(--gray-200);
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
        }
        
        .card-header h2 {
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }
        
        .card-header p {
            color: var(--gray-600);
            margin: 0;
            font-size: 1rem;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        /* New Card Types */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .tip-card {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
            position: relative;
            overflow: hidden;
        }
        
        .tip-card::before {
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
        
        .tip-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }
        
        .tip-card:hover::before {
            opacity: 0.03;
        }
        
        .tip-card > * {
            position: relative;
            z-index: 2;
        }
        
        .tip-card-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
        }
        
        .tip-card h3 {
            font-size: 1.3rem;
            margin-bottom: 0.75rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }
        
        .tip-card p {
            color: var(--gray-600);
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .tip-card-category {
            display: inline-block;
            background: var(--primary-light);
            color: var(--primary);
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .nutrition-card {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            padding: 1.5rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
            position: relative;
            overflow: hidden;
        }
        
        .nutrition-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--accent-gradient);
            opacity: 0;
            transition: var(--transition-normal);
            z-index: 1;
        }
        
        .nutrition-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-xl);
        }
        
        .nutrition-card:hover::before {
            opacity: 0.02;
        }
        
        .nutrition-card > * {
            position: relative;
            z-index: 2;
        }
        
        .nutrition-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .nutrition-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--gray-800);
        }
        
        .nutrition-value {
            font-size: 1.2rem;
            font-weight: 800;
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            color: var(--white);
        }
        
        .nutrition-description {
            color: var(--gray-600);
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
        .stats-card {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--gray-200);
            text-align: center;
            transition: var(--transition-normal);
            position: relative;
            overflow: hidden;
        }
        
        .stats-card::before {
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
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-2xl);
        }
        
        .stats-card:hover::before {
            opacity: 0.03;
        }
        
        .stats-card > * {
            position: relative;
            z-index: 2;
        }
        
        .stats-number {
            font-size: 3rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            color: var(--gray-600);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 0.9rem;
        }
        
        /* Form Styles (keeping existing) */
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.95rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-size: 0.95rem;
            color: var(--gray-800);
            background: var(--white);
            transition: var(--transition-normal);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-size: 0.95rem;
            color: var(--gray-800);
            background: var(--white);
            transition: var(--transition-normal);
            cursor: pointer;
        }
        
        .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-check-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .form-check {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            transition: var(--transition-normal);
            cursor: pointer;
        }
        
        .form-check:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-sm);
            transform: translateY(-1px);
        }
        
        .form-check-input {
            margin-right: 0.75rem;
            width: 1.2rem;
            height: 1.2rem;
            accent-color: var(--primary);
        }
        
        .form-check-label {
            font-weight: 500;
            color: var(--gray-700);
            cursor: pointer;
        }
        
        .form-section {
            margin-bottom: 2.5rem;
        }
        
        .form-section-title {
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
        
        .form-help-text {
            font-size: 0.85rem;
            color: var(--gray-500);
            margin-top: 0.5rem;
            line-height: 1.4;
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
            .form-check-group {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            }
            
            .cards-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
            
            .card-header,
            .card-body {
                padding: 1.5rem;
            }
            
            .form-check-group {
                grid-template-columns: 1fr;
            }
            
            .cards-grid {
                grid-template-columns: 1fr;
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
            
            .form-section-title {
                font-size: 1.25rem;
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
        <h1>Diet Preferences</h1>
        <p>Customize your dietary preferences to get personalized diet plans and recommendations tailored to your health goals and lifestyle.</p>
    </div>
</section>

<!-- Main Content -->
<section class="container" style="padding: 3rem 0;">
    <?php if ($saveSuccess): ?>
        <div class="alert alert-success">
            <strong>Success!</strong> Your diet preferences have been saved successfully!
        </div>
    <?php endif; ?>
    
    <?php if ($saveError): ?>
        <div class="alert alert-danger">
            <strong>Error!</strong> <?php echo $saveError; ?>
        </div>
    <?php endif; ?>
    
    <!-- Stats Cards -->
    <div class="cards-grid">
        <div class="stats-card">
            <div class="stats-number"><?php echo $userPreferences ? '✓' : '0'; ?></div>
            <div class="stats-label">Preferences Set</div>
        </div>
        <div class="stats-card">
            <div class="stats-number"><?php echo $userPreferences && $userPreferences['dietary_restrictions'] ? count(explode(',', $userPreferences['dietary_restrictions'])) : '0'; ?></div>
            <div class="stats-label">Diet Types</div>
        </div>
        <div class="stats-card">
            <div class="stats-number"><?php echo $userPreferences && $userPreferences['health_goals'] ? count(explode(',', $userPreferences['health_goals'])) : '0'; ?></div>
            <div class="stats-label">Health Goals</div>
        </div>
        <div class="stats-card">
            <div class="stats-number"><?php echo $userPreferences && $userPreferences['preferred_cuisines'] ? count(explode(',', $userPreferences['preferred_cuisines'])) : '0'; ?></div>
            <div class="stats-label">Cuisines</div>
        </div>
    </div>
    
    <!-- Diet Tips Cards -->
    <div class="card">
        <div class="card-header">
            <h2>Nutrition Tips</h2>
            <p>Expert recommendations to help you achieve your health goals.</p>
        </div>
        <div class="card-body">
            <div class="cards-grid">
                <?php foreach ($dietTips as $tip): ?>
                <div class="tip-card">
                    <span class="tip-card-icon"><?php echo $tip['icon']; ?></span>
                    <h3><?php echo htmlspecialchars($tip['title']); ?></h3>
                    <p><?php echo htmlspecialchars($tip['description']); ?></p>
                    <span class="tip-card-category"><?php echo htmlspecialchars($tip['category']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Nutrition Facts Cards -->
    <div class="card">
        <div class="card-header">
            <h2>Daily Nutrition Guidelines</h2>
            <p>Recommended daily values for essential nutrients.</p>
        </div>
        <div class="card-body">
            <div class="cards-grid">
                <?php foreach ($nutritionFacts as $fact): ?>
                <div class="nutrition-card">
                    <div class="nutrition-header">
                        <span class="nutrition-name"><?php echo htmlspecialchars($fact['nutrient']); ?></span>
                        <span class="nutrition-value" style="background: <?php echo $fact['color']; ?>;">
                            <?php echo htmlspecialchars($fact['daily_value']); ?>
                        </span>
                    </div>
                    <p class="nutrition-description"><?php echo htmlspecialchars($fact['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Main Preferences Form -->
    <div class="card">
        <div class="card-header">
            <h2>Your Diet Preferences</h2>
            <p>Tell us about your dietary needs and preferences to help us provide better recommendations.</p>
        </div>
        <div class="card-body">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <!-- Dietary Restrictions Section -->
                <div class="form-section">
                    <h3 class="form-section-title">Dietary Restrictions</h3>
                    
                    <div class="form-group">
                        <label class="form-label">Do you follow any specific diet?</label>
                        <div class="form-check-group">
                            <div class="form-check">
                                <input type="checkbox" id="vegetarian" name="dietary_restrictions[]" value="vegetarian" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['dietary_restrictions'], 'vegetarian') ? 'checked' : ''; ?>>
                                <label for="vegetarian" class="form-check-label">Vegetarian</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="vegan" name="dietary_restrictions[]" value="vegan" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['dietary_restrictions'], 'vegan') ? 'checked' : ''; ?>>
                                <label for="vegan" class="form-check-label">Vegan</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="pescatarian" name="dietary_restrictions[]" value="pescatarian" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['dietary_restrictions'], 'pescatarian') ? 'checked' : ''; ?>>
                                <label for="pescatarian" class="form-check-label">Pescatarian</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="gluten_free" name="dietary_restrictions[]" value="gluten_free" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['dietary_restrictions'], 'gluten_free') ? 'checked' : ''; ?>>
                                <label for="gluten_free" class="form-check-label">Gluten-Free</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="dairy_free" name="dietary_restrictions[]" value="dairy_free" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['dietary_restrictions'], 'dairy_free') ? 'checked' : ''; ?>>
                                <label for="dairy_free" class="form-check-label">Dairy-Free</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="keto" name="dietary_restrictions[]" value="keto" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['dietary_restrictions'], 'keto') ? 'checked' : ''; ?>>
                                <label for="keto" class="form-check-label">Keto</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="paleo" name="dietary_restrictions[]" value="paleo" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['dietary_restrictions'], 'paleo') ? 'checked' : ''; ?>>
                                <label for="paleo" class="form-check-label">Paleo</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="low_carb" name="dietary_restrictions[]" value="low_carb" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['dietary_restrictions'], 'low_carb') ? 'checked' : ''; ?>>
                                <label for="low_carb" class="form-check-label">Low-Carb</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="allergies" class="form-label">Do you have any food allergies or intolerances?</label>
                        <textarea id="allergies" name="allergies" class="form-control" rows="3" placeholder="E.g., peanuts, shellfish, eggs, etc."><?php echo $userPreferences ? htmlspecialchars($userPreferences['allergies']) : ''; ?></textarea>
                        <p class="form-help-text">List any foods that you are allergic to or cannot tolerate.</p>
                    </div>
                </div>
                
                <!-- Health Goals Section -->
                <div class="form-section">
                    <h3 class="form-section-title">Health Goals</h3>
                    
                    <div class="form-group">
                        <label class="form-label">What are your health goals?</label>
                        <div class="form-check-group">
                            <div class="form-check">
                                <input type="checkbox" id="weight_loss" name="health_goals[]" value="weight_loss" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['health_goals'], 'weight_loss') ? 'checked' : ''; ?>>
                                <label for="weight_loss" class="form-check-label">Weight Loss</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="weight_gain" name="health_goals[]" value="weight_gain" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['health_goals'], 'weight_gain') ? 'checked' : ''; ?>>
                                <label for="weight_gain" class="form-check-label">Weight Gain</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="maintenance" name="health_goals[]" value="maintenance" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['health_goals'], 'maintenance') ? 'checked' : ''; ?>>
                                <label for="maintenance" class="form-check-label">Weight Maintenance</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="muscle_gain" name="health_goals[]" value="muscle_gain" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['health_goals'], 'muscle_gain') ? 'checked' : ''; ?>>
                                <label for="muscle_gain" class="form-check-label">Muscle Gain</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="improved_energy" name="health_goals[]" value="improved_energy" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['health_goals'], 'improved_energy') ? 'checked' : ''; ?>>
                                <label for="improved_energy" class="form-check-label">Improved Energy</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="better_digestion" name="health_goals[]" value="better_digestion" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['health_goals'], 'better_digestion') ? 'checked' : ''; ?>>
                                <label for="better_digestion" class="form-check-label">Better Digestion</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="heart_health" name="health_goals[]" value="heart_health" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['health_goals'], 'heart_health') ? 'checked' : ''; ?>>
                                <label for="heart_health" class="form-check-label">Heart Health</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="blood_sugar" name="health_goals[]" value="blood_sugar" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['health_goals'], 'blood_sugar') ? 'checked' : ''; ?>>
                                <label for="blood_sugar" class="form-check-label">Blood Sugar Management</label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Nutritional Targets Section -->
                <div class="form-section">
                    <h3 class="form-section-title">Nutritional Targets</h3>
                    
                    <div class="form-group">
                        <label for="calorie_target" class="form-label">Daily Calorie Target (optional)</label>
                        <input type="number" id="calorie_target" name="calorie_target" class="form-control" min="1000" max="5000" placeholder="E.g., 2000" value="<?php echo $userPreferences ? htmlspecialchars($userPreferences['calorie_target']) : ''; ?>">
                        <p class="form-help-text">Enter your target daily calorie intake in kcal.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="protein_target" class="form-label">Daily Protein Target (optional)</label>
                        <input type="number" id="protein_target" name="protein_target" class="form-control" min="20" max="300" placeholder="E.g., 100" value="<?php echo $userPreferences ? htmlspecialchars($userPreferences['protein_target']) : ''; ?>">
                        <p class="form-help-text">Enter your target daily protein intake in grams.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="carbs_target" class="form-label">Daily Carbs Target (optional)</label>
                        <input type="number" id="carbs_target" name="carbs_target" class="form-control" min="20" max="500" placeholder="E.g., 200" value="<?php echo $userPreferences ? htmlspecialchars($userPreferences['carbs_target']) : ''; ?>">
                        <p class="form-help-text">Enter your target daily carbohydrate intake in grams.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="fat_target" class="form-label">Daily Fat Target (optional)</label>
                        <input type="number" id="fat_target" name="fat_target" class="form-control" min="20" max="200" placeholder="E.g., 70" value="<?php echo $userPreferences ? htmlspecialchars($userPreferences['fat_target']) : ''; ?>">
                        <p class="form-help-text">Enter your target daily fat intake in grams.</p>
                    </div>
                </div>
                
                <!-- Food Preferences Section -->
                <div class="form-section">
                    <h3 class="form-section-title">Food Preferences</h3>
                    
                    <div class="form-group">
                        <label class="form-label">Preferred Cuisines</label>
                        <div class="form-check-group">
                            <div class="form-check">
                                <input type="checkbox" id="italian" name="preferred_cuisines[]" value="italian" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['preferred_cuisines'], 'italian') ? 'checked' : ''; ?>>
                                <label for="italian" class="form-check-label">Italian</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="mexican" name="preferred_cuisines[]" value="mexican" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['preferred_cuisines'], 'mexican') ? 'checked' : ''; ?>>
                                <label for="mexican" class="form-check-label">Mexican</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="chinese" name="preferred_cuisines[]" value="chinese" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['preferred_cuisines'], 'chinese') ? 'checked' : ''; ?>>
                                <label for="chinese" class="form-check-label">Chinese</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="indian" name="preferred_cuisines[]" value="indian" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['preferred_cuisines'], 'indian') ? 'checked' : ''; ?>>
                                <label for="indian" class="form-check-label">Indian</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="japanese" name="preferred_cuisines[]" value="japanese" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['preferred_cuisines'], 'japanese') ? 'checked' : ''; ?>>
                                <label for="japanese" class="form-check-label">Japanese</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="thai" name="preferred_cuisines[]" value="thai" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['preferred_cuisines'], 'thai') ? 'checked' : ''; ?>>
                                <label for="thai" class="form-check-label">Thai</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="mediterranean" name="preferred_cuisines[]" value="mediterranean" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['preferred_cuisines'], 'mediterranean') ? 'checked' : ''; ?>>
                                <label for="mediterranean" class="form-check-label">Mediterranean</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" id="american" name="preferred_cuisines[]" value="american" class="form-check-input" <?php echo $userPreferences && isSelected($userPreferences['preferred_cuisines'], 'american') ? 'checked' : ''; ?>>
                                <label for="american" class="form-check-label">American</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="disliked_foods" class="form-label">Foods You Dislike</label>
                        <textarea id="disliked_foods" name="disliked_foods" class="form-control" rows="3" placeholder="E.g., broccoli, mushrooms, olives, etc."><?php echo $userPreferences ? htmlspecialchars($userPreferences['disliked_foods']) : ''; ?></textarea>
                        <p class="form-help-text">List any foods that you prefer to avoid in your diet.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="meal_frequency" class="form-label">Preferred Meal Frequency</label>
                        <select id="meal_frequency" name="meal_frequency" class="form-select">
                            <option value="3" <?php echo $userPreferences && $userPreferences['meal_frequency'] == '3' ? 'selected' : ''; ?>>3 meals per day</option>
                            <option value="4" <?php echo $userPreferences && $userPreferences['meal_frequency'] == '4' ? 'selected' : ''; ?>>3 meals + 1 snack</option>
                            <option value="5" <?php echo $userPreferences && $userPreferences['meal_frequency'] == '5' ? 'selected' : ''; ?>>3 meals + 2 snacks</option>
                            <option value="6" <?php echo $userPreferences && $userPreferences['meal_frequency'] == '6' ? 'selected' : ''; ?>>6 small meals</option>
                        </select>
                    </div>
                </div>
                
                <!-- Additional Information Section -->
                <div class="form-section">
                    <h3 class="form-section-title">Additional Information</h3>
                    
                    <div class="form-group">
                        <label for="additional_notes" class="form-label">Additional Notes</label>
                        <textarea id="additional_notes" name="additional_notes" class="form-control" rows="4" placeholder="Any other information you'd like us to know about your diet preferences..."><?php echo $userPreferences ? htmlspecialchars($userPreferences['additional_notes']) : ''; ?></textarea>
                    </div>
                </div>
                
                <div class="form-group" style="text-align: center; margin-top: 2rem;">
                    <button type="submit" name="save_preferences" class="btn btn-primary">Save Preferences</button>
                    <button type="submit" name="reset_preferences" class="btn btn-primary">Reset Preferences</button>
                </div>
            </form>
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
    });
</script>
</body>
</html>