<?php
// Start session
session_start();
// Include database connection
require_once 'config.php';
// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

$stmt = $conn->prepare("SELECT start_date FROM user_diet_plans WHERE user_id = :user_id ORDER BY start_date DESC LIMIT 1");
$stmt->bindParam(':user_id', $userId);
$stmt->execute();

// Fetch the start_date
$latestPlan = $stmt->fetch(PDO::FETCH_ASSOC);

if ($latestPlan && !empty($latestPlan['start_date'])) {
    $planStartDate = $latestPlan['start_date']; // e.g. '2025-05-15'
} else {
    // Default start date if none found, e.g., today
    $planStartDate = date('Y-m-d');
}

// Now you can proceed with the date difference calculation:
$today = new DateTime(date('Y-m-d'));
$startDate = new DateTime($planStartDate);
$interval = $startDate->diff($today);
$daysPassed = $interval->days + 1; // +1 because day 1 is the start day

// Example duration (you might get this from your diet plan)
$duration = isset($dietPlan['duration']) && $dietPlan['duration'] ? intval($dietPlan['duration']) : 30;

// Clamp current day number to the max duration
$currentDayNumber = ($daysPassed <= $duration) ? $daysPassed : $duration;

// Redirect if no 'day' parameter in URL to the current day number
if (!isset($_GET['day']) || $_GET['day'] === '') {
    header("Location: ?day=" . $currentDayNumber);
    exit();
}

// Use day from GET parameter
$currentDayNumber = intval($_GET['day']);
$currentDay = intval($_GET['day']);
// Use day from GET (validated as int)
$day = intval($_GET['day']);

$today = date('Y-m-d');

// Redirect to login if not logged in
if (!$isLoggedIn) {
    header('Location: login.php?redirect=diet-tracking.php');
    exit;
}   

// Process new diet plan start if requested
$startPlanSuccess = '';
$startPlanError = '';

if (isset($_POST['start_plan']) && isset($_POST['plan_id'])) {
    $planId = intval($_POST['plan_id']);

    try {
        // First, check if the plan exists
        $stmt = $conn->prepare("SELECT * FROM diet_plans WHERE id = :plan_id");
        $stmt->bindParam(':plan_id', $planId);
        $stmt->execute();
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($plan) {
            // Check if user already has an active plan
            $stmt = $conn->prepare("SELECT * FROM user_diet_plans WHERE user_id = :user_id AND status = 'Active'");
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
            $duration = isset($plan['duration']) && $plan['duration'] ? intval($plan['duration']) : 30; // Default to 30 days if not specified
            $startDate = date('Y-m-d');
            $endDate = date('Y-m-d', strtotime("+{$duration} days"));

            // Insert new diet plan for user
            $stmt = $conn->prepare("INSERT INTO user_diet_plans (user_id, plan_id, start_date, end_date, status)
                                   VALUES (:user_id, :plan_id, :start_date, :end_date, 'active')");
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':plan_id', $planId);
            $stmt->bindParam(':start_date', $startDate);
            $stmt->bindParam(':end_date', $endDate);
            $stmt->execute();

            $startPlanSuccess = "You have successfully started the " . htmlspecialchars($plan['name']) . " diet plan!";
        } else {
            $startPlanError = "The selected diet plan does not exist.";
        }
    } catch (PDOException $e) {
        $startPlanError = "There was an error starting the diet plan. Please try again.";
        error_log("Diet plan start error: " . $e->getMessage());
    }
}

// Get user's active diet plan
$userActivePlan = null;
$dietPlan = null;
$userMealTracking = [];
$planMeals = [];
$planExercises = [];
$daySchedules = [];
$dayStatuses = [];

try {
    $stmt = $conn->prepare("SELECT udp.*, dp.name as plan_name, dp.description, dp.duration, dp.difficulty, dp.category_id,
                           c.name as category_name
                           FROM user_diet_plans udp
                           JOIN diet_plans dp ON udp.diet_plan_id = dp.id
                           LEFT JOIN diet_categories c ON dp.category_id = c.id
                           WHERE udp.user_id = :user_id AND udp.status = 'active'
                           ORDER BY udp.start_date DESC
                           LIMIT 1");
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $userActivePlan = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($userActivePlan) {
        // Get diet plan details
        $stmt = $conn->prepare("SELECT * FROM diet_plans WHERE id = :id");
        $stmt->bindParam(':id', $userActivePlan['diet_plan_id']);
        $stmt->execute();
        $dietPlan = $stmt->fetch(PDO::FETCH_ASSOC);

        // Get plan meals
        $stmt = $conn->prepare("SELECT * FROM diet_plan_meals WHERE plan_id = :plan_id ORDER BY day_number, meal_type");
        $stmt->bindParam(':plan_id', $userActivePlan['diet_plan_id']);
        $stmt->execute();
        $planMeals = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get plan exercises
        $stmt = $conn->prepare("SELECT * FROM diet_plan_exercises WHERE plan_id = :plan_id ORDER BY day_number");
        $stmt->bindParam(':plan_id', $userActivePlan['diet_plan_id']);
        $stmt->execute();
        $planExercises = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get user's meal tracking for today
        if ($day !== null) {
            // Query using day_number
            $stmt = $conn->prepare("SELECT * FROM user_meal_tracking
                                    WHERE user_id = :user_id AND day_number = :dayy
                                    ORDER BY meal_type");
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':dayy', $day);
        } else {
            // Query using today's date
            $stmt = $conn->prepare("SELECT * FROM user_meal_tracking
                                    WHERE user_id = :user_id AND date = :datee
                                    ORDER BY meal_type");
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':datee', $today);
        }

        $stmt->execute();
        $userMealTracking = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get user's day completion statuses
        $stmt = $conn->prepare("SELECT * FROM user_diet_day_status
                               WHERE user_id = :user_id AND plan_id = :plan_id");
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':plan_id', $userActivePlan['diet_plan_id']);
        $stmt->execute();
        $dayStatusResults = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Create a lookup array for day statuses
        foreach ($dayStatusResults as $status) {
            $dayStatuses[$status['day_number']] = $status['status'];
        }

        // Organize meals and exercises by day
        $duration = isset($dietPlan['duration']) && $dietPlan['duration'] ? intval($dietPlan['duration']) : 30;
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
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Handle meal tracking form submission
$trackingSuccess = false;
$trackingError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['track_meal'])) {
    try {
        $mealType = $_POST['meal_type'];
        $mealDescription = $_POST['meal_description'];
        $calories = isset($_POST['calories']) && $_POST['calories'] ? $_POST['calories'] : null;
        $completed = isset($_POST['completed']) ? 1 : 0;
        $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
        $date = date('Y-m-d');

        // Check if tracking for this meal type already exists for today
        $stmt = $conn->prepare("SELECT id FROM user_meal_tracking
                               WHERE user_id = :user_id AND day_number = :dayy AND meal_type = :meal_type");
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':dayy', $day);
        $stmt->bindParam(':meal_type', $mealType);
        $stmt->execute();
        $existingTracking = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingTracking) {
            // Update existing tracking
            $stmt = $conn->prepare("UPDATE user_meal_tracking
                                   SET meal_description = :meal_description, calories = :calories,
                                   completed = :completed, notes = :notes
                                   WHERE id = :id");
            $stmt->bindParam(':meal_description', $mealDescription);
            $stmt->bindParam(':calories', $calories);
            $stmt->bindParam(':completed', $completed);
            $stmt->bindParam(':notes', $notes);
            $stmt->bindParam(':id', $existingTracking['id']);
            $stmt->execute();
        } else {
            // Insert new tracking
            $stmt = $conn->prepare("INSERT INTO user_meal_tracking
                                   (user_id, date, day_number, meal_type, meal_description, calories, completed, notes)
                                   VALUES (:user_id, :date, :dayy, :meal_type, :meal_description, :calories, :completed, :notes)");
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':date', $date);
            $stmt->bindParam(':dayy', $currentDayNumber);
            $stmt->bindParam(':meal_type', $mealType);
            $stmt->bindParam(':meal_description', $mealDescription);
            $stmt->bindParam(':calories', $calories);
            $stmt->bindParam(':completed', $completed);
            $stmt->bindParam(':notes', $notes);
            $stmt->execute();
        }

        $trackingSuccess = true;

        // Refresh meal tracking data
        $stmt = $conn->prepare("SELECT * FROM user_meal_tracking
                               WHERE user_id = :user_id AND day_number = :dayy
                               ORDER BY meal_type");
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':dayy', $currentDayNumber);
        $stmt->execute();
        $userMealTracking = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $trackingError = 'Failed to save meal tracking. Please try again.';
        error_log("Meal tracking error: " . $e->getMessage());
    }
}

// Handle exercise tracking form submission
$exerciseTrackingSuccess = false;
$exerciseTrackingError = '';
$userExerciseTracking = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['track_exercise'])) {
    try {
        $exerciseType = $_POST['exercise_type'];
        $exerciseName = $_POST['exercise_name'];
        $duration = intval($_POST['exercise_duration']);
        $intensity = $_POST['exercise_intensity'];
        $caloriesBurned = isset($_POST['calories_burned']) && $_POST['calories_burned'] ? intval($_POST['calories_burned']) : null;
        $completed = isset($_POST['exercise_completed']) ? 1 : 0;
        $notes = isset($_POST['exercise_notes']) ? $_POST['exercise_notes'] : '';
        $date = date('Y-m-d');

        // Define required variables
        $userDietPlanId = $userActivePlan ? $userActivePlan['id'] : null;
        $currentDayNumber = $day ?? 1; // fallback default

        // Check if tracking already exists for the same user, day, and exercise
        $stmt = $conn->prepare("SELECT id FROM user_exercise_tracking
                                WHERE user_id = :user_id AND day_number = :day_number AND exercise_name = :exercise_name");
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':day_number', $currentDayNumber);
        $stmt->bindParam(':exercise_name', $exerciseName);
        $stmt->execute();
        $existingTracking = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingTracking) {
            // Update existing tracking
            $stmt = $conn->prepare("UPDATE user_exercise_tracking
                                   SET exercise_type = :exercise_type,
                                       duration = :duration,
                                       intensity = :intensity,
                                       calories_burned = :calories_burned,
                                       completed = :completed,
                                       notes = :notes
                                   WHERE id = :id");
            $stmt->bindParam(':exercise_type', $exerciseType);
            $stmt->bindParam(':duration', $duration);
            $stmt->bindParam(':intensity', $intensity);
            $stmt->bindParam(':calories_burned', $caloriesBurned);
            $stmt->bindParam(':completed', $completed);
            $stmt->bindParam(':notes', $notes);
            $stmt->bindParam(':id', $existingTracking['id']);
            $stmt->execute();
        } else {
            // Insert new tracking
            $stmt = $conn->prepare("INSERT INTO user_exercise_tracking
                                   (user_id, user_diet_plan_id, date, day_number, exercise_type, exercise_name,
                                    duration, intensity, calories_burned, completed, notes)
                                   VALUES (:user_id, :user_diet_plan_id, :date, :daty, :exercise_type, :exercise_name,
                                           :duration, :intensity, :calories_burned, :completed, :notes)");
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':user_diet_plan_id', $userDietPlanId);
            $stmt->bindParam(':date', $date);
            $stmt->bindParam(':daty', $currentDay);
            $stmt->bindParam(':exercise_type', $exerciseType);  
            $stmt->bindParam(':exercise_name', $exerciseName);
            $stmt->bindParam(':duration', $duration);
            $stmt->bindParam(':intensity', $intensity);
            $stmt->bindParam(':calories_burned', $caloriesBurned);
            $stmt->bindParam(':completed', $completed);
            $stmt->bindParam(':notes', $notes);
            $stmt->execute();
        }

        $exerciseTrackingSuccess = true;

        // Refresh exercise tracking data
        $stmt = $conn->prepare("SELECT * FROM user_exercise_tracking
                                WHERE user_id = :user_id AND day_number = :day_number
                                ORDER BY created_at DESC");
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':day_number', $currentDay);
        $stmt->execute();
        $userExerciseTracking = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $exerciseTrackingError = 'Failed to save exercise tracking. Please try again.';
        error_log("Exercise tracking error: " . $e->getMessage());
    }
}

// Calculate current day of the plan
$currentDayNumber = 1;
if ($userActivePlan) {
    $startDate = new DateTime($userActivePlan['start_date']);
    $today = new DateTime();
    $daysDiff = $startDate->diff($today)->days;
    $currentDayNumber = $daysDiff + 1;

    // Ensure it doesn't exceed the plan duration
    $duration = isset($dietPlan['duration']) && $dietPlan['duration'] ? intval($dietPlan['duration']) : 30;
    $currentDayNumber = min($currentDayNumber, $duration);
    $day = $currentDayNumber;
}

// Get current day (if specified in URL)
if (isset($_GET['day'])) {
    $requestedDay = intval($_GET['day']);
    if ($requestedDay > 0 && $dietPlan && isset($dietPlan['duration']) && $requestedDay <= $dietPlan['duration']) {
        $currentDayNumber = $requestedDay;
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

// Get user's exercise tracking for today
if ($userActivePlan) {
    $today = date('Y-m-d');
    try {
        $stmt = $conn->prepare("SELECT * FROM user_exercise_tracking
                               WHERE user_id = :user_id AND day_number = :dayy
                               ORDER BY created_at DESC");
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':dayy', $day);
        $stmt->execute();
        $userExerciseTracking = $stmt->fetchAll(PDO::FETCH_ASSOC);
              if ($day !== null) {
            // Query using day_number
            $stmt = $conn->prepare("SELECT * FROM user_exercise_tracking
                                    WHERE user_id = :user_id AND day_number = :dayy
                                    ORDER BY exercise_type");
            $stmt->bindParam(':user_id', $userId);
           $stmt->bindParam(':dayy', $currentDayNumber);
        } else {
            // Query using today's date
            $stmt = $conn->prepare("SELECT * FROM user_exercise_tracking
                                    WHERE user_id = :user_id AND date = :datee
                                     ORDER BY exercise_type");
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':datee', $today);
        }

        $stmt->execute();
        $userExerciseTracking = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diet Tracking - MediAssist</title>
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
            width: 97%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* Enhanced Header styles */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            box-shadow: var(--shadow-sm);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--gray-200);
            height: 80px;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            height: 100%;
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
            gap: 2rem;
        }

        nav ul li a {
            text-decoration: none;
            color: var(--gray-700);
            font-weight: 500;
            font-size: 0.95rem;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-lg);
            transition: var(--transition-normal);
            position: relative;
        }

        nav ul li a:hover {
            color: var(--primary);
            background: var(--primary-light);
            transform: translateY(-1px);
        }

        nav ul li a.active {
            color: var(--primary);
            background: var(--primary-light);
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
            background: var(--secondary-gradient);
            color: var(--white);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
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

        .alert-warning {
            background: linear-gradient(135deg, var(--warning-light) 0%, rgba(245, 158, 11, 0.1) 100%);
            border: 1px solid rgba(245, 158, 11, 0.2);
            color: var(--warning);
        }

        .alert-warning::before {
            background: var(--warning);
        }

        .alert-info {
            background: linear-gradient(135deg, var(--accent-light) 0%, rgba(79, 172, 254, 0.1) 100%);
            border: 1px solid rgba(79, 172, 254, 0.2);
            color: var(--accent);
        }

        .alert-info::before {
            background: var(--accent);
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

        /* Enhanced Form Styles */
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

        .form-check {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            padding: 0.75rem;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            transition: var(--transition-normal);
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

        /* Enhanced Day Tabs */
        .daily-plan-container {
            margin-top: 2rem;
        }

        .daily-plan-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .daily-plan-header h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }

        .daily-plan-header p {
            color: var(--gray-600);
            max-width: 700px;
            margin: 0 auto;
        }

        .day-tabs {
            display: flex;
            overflow-x: auto;
            margin-bottom: 2rem;
            padding: 1rem 2rem;
            gap: 1rem;
            scroll-behavior: smooth;
        }

        .day-tab {
            flex: 0 0 auto;
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-xl);
            cursor: pointer;
            transition: var(--transition-normal);
            position: relative;
            text-decoration: none;
            color: var(--gray-700);
            font-weight: 600;
            box-shadow: var(--shadow-sm);
        }

        .day-tab:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .day-tab.active {
            background: var(--primary-gradient);
            color: var(--white);
            border-color: var(--primary);
            box-shadow: var(--shadow-xl);
        }

        .day-tab .day-status {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            box-shadow: var(--shadow-md);
        }

        .day-tab .day-status.completed {
            background: var(--success);
            color: var(--white);
        }

        .day-tab .day-status.skipped {
            background: var(--danger);
            color: var(--white);
        }

        /* Enhanced Meal Cards */
        .meals-section, .exercises-section {
            margin-bottom: 3rem;
        }

        .meals-section h3, .exercises-section h3 {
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

        .meal-cards, .exercise-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
        }

        .meal-card, .exercise-card {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
            position: relative;
        }

        .meal-card::before, .exercise-card::before {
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

        .meal-card:hover, .exercise-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-2xl);
        }

        .meal-card:hover::before, .exercise-card:hover::before {
            opacity: 0.03;
        }

        .meal-card > *, .exercise-card > * {
            position: relative;
            z-index: 2;
        }

        .meal-card-header, .exercise-card-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--primary-light) 0%, rgba(102, 126, 234, 0.1) 100%);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .exercise-card-header {
            background: linear-gradient(135deg, var(--secondary-light) 0%, rgba(240, 147, 251, 0.1) 100%);
        }

        .meal-card-title, .exercise-card-title {
            font-weight: 700;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            font-size: 1.1rem;
        }

        .exercise-card-title {
            color: var(--secondary-dark);
        }

        .meal-card-icon, .exercise-card-icon {
            margin-right: 0.75rem;
            font-size: 1.5rem;
        }

        .meal-card-time, .exercise-card-duration {
            color: var(--primary);
            font-size: 0.9rem;
            font-weight: 600;
            background: var(--white);
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
        }

        .exercise-card-duration {
            color: var(--secondary);
        }

        .meal-card-body, .exercise-card-body {
            padding: 1.5rem;
        }

        .meal-card-description, .exercise-card-description {
            margin-bottom: 1rem;
            color: var(--gray-600);
            line-height: 1.6;
        }

        .meal-card-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .meal-card-detail {
            display: flex;
            flex-direction: column;
            padding: 0.75rem;
            background: var(--gray-50);
            border-radius: var(--radius-lg);
        }

        .meal-card-detail-label {
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .meal-card-detail-value {
            color: var(--gray-800);
            font-weight: 700;
        }

        /* Enhanced Horizontal Cards */
        .horizontal-card {
            display: flex;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-lg);
            margin-bottom: 1.5rem;
            overflow: hidden;
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
            position: relative;
        }

        .horizontal-card::before {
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

        .horizontal-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-xl);
        }

        .horizontal-card:hover::before {
            opacity: 0.02;
        }

        .horizontal-card > * {
            position: relative;
            z-index: 2;
        }

        .horizontal-card-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100px;
            background: var(--primary-light);
            color: var(--primary);
            font-size: 2.5rem;
        }

        .horizontal-card-content {
            flex: 1;
            padding: 1.5rem;
        }

        .horizontal-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .horizontal-card-title {
            font-weight: 700;
            color: var(--gray-800);
            font-size: 1.1rem;
        }

        .horizontal-card-description {
            color: var(--gray-600);
            margin-bottom: 1rem;
            line-height: 1.6;
        }

        .horizontal-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
        }

        .horizontal-card-stats {
            display: flex;
            gap: 1.5rem;
        }

        .horizontal-card-stat {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0.5rem;
            background: var(--gray-50);
            border-radius: var(--radius-lg);
            min-width: 60px;
        }

        .horizontal-card-stat-value {
            font-weight: 700;
            color: var(--gray-800);
            font-size: 1.1rem;
        }

        .horizontal-card-stat-label {
            font-size: 0.8rem;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .tracked-meal-status {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-completed {
            background: var(--success-light);
            color: var(--success);
        }

        .status-pending {
            background: var(--warning-light);
            color: var(--warning);
        }

        /* Enhanced Context Menu */
        .context-menu {
            display: none;
            position: absolute;
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-2xl);
            z-index: 1000;
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }

        .context-menu-item {
            padding: 1rem 1.5rem;
            cursor: pointer;
            transition: var(--transition-normal);
            display: flex;
            align-items: center;
            font-weight: 500;
        }

        .context-menu-item:hover {
            background: var(--gray-50);
        }

        .context-menu-item i {
            margin-right: 0.75rem;
            width: 1rem;
        }

        /* No Plan Message */
        .no-plan-message {
            text-align: center;
            padding: 3rem 2rem;
        }

        .no-plan-message h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }

        .no-plan-message p {
            color: var(--gray-600);
            margin-bottom: 2rem;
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
            .meal-cards, .exercise-cards {
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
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
            
            .meal-cards, .exercise-cards {
                grid-template-columns: 1fr;
            }
            
            .horizontal-card {
                flex-direction: column;
            }
            
            .horizontal-card-icon {
                width: 100%;
                height: 80px;
            }
            
            .day-tabs {
                padding: 1rem;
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
                <li><a href="index.php">Home</a></li>
                <li><a href="diet-plan.php">Diet Plans</a></li>
                <li><a href="diet-tracking.php" class="active">Diet Tracking</a></li>
                <li><a href="diet-preferences.php">Diet Preferences</a></li>
                <li><a href="health-articles.php">Health Articles</a></li>
            </ul>
        </nav>

        <div class="user-menu">
            <span>Welcome, <?php echo htmlspecialchars($userName); ?></span>
            <a href="logout.php" class="btn btn-outline">Logout</a>
        </div>

        <button class="mobile-menu-btn">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</header>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <h1>Diet Tracking</h1>
        <p>Track your meals and monitor your progress on your active diet plan with our comprehensive tracking system.</p>
    </div>
</section>

<!-- Main Content -->
<section class="container" style="padding: 3rem 0;">
    <?php if ($startPlanSuccess): ?>
        <div class="alert alert-success">
            <strong>Success!</strong> <?php echo $startPlanSuccess; ?>
        </div>
    <?php endif; ?>

    <?php if ($startPlanError): ?>
        <div class="alert alert-danger">
            <strong>Error!</strong> <?php echo $startPlanError; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
        <div class="alert alert-success">
            <strong>Success!</strong> Your diet plan has been started successfully!
        </div>
    <?php endif; ?>

    <?php if ($userActivePlan): ?>
        <!-- Daily Meal & Exercise Plan -->
        <div class="daily-plan-container">
            <div class="daily-plan-header">
                <h2>Daily Meal & Exercise Plan</h2>
                <p>Right-click on any day to mark it as completed or skipped. Track your progress day by day.</p>
            </div>

            <!-- Day tabs -->
            <div class="day-tabs">
                <?php
                $duration = isset($dietPlan['duration']) && $dietPlan['duration'] ? intval($dietPlan['duration']) : 30;
                for ($day = 1; $day <= $duration; $day++):
                    $isActive = ($day == $currentDayNumber);
                    $dayStatus = isset($dayStatuses[$day]) ? $dayStatuses[$day] : null;
                ?>
                    <a href="?day=<?php echo $day; ?>"
                       class="day-tab <?php echo $isActive ? 'active' : ''; ?>"
                       data-day="<?php echo $day; ?>"
                       data-plan="<?php echo $userActivePlan['diet_plan_id']; ?>">
                        Day <?php echo $day; ?>
                        <?php if ($dayStatus === 'completed'): ?>
                            <span class="day-status completed">✓</span>
                        <?php elseif ($dayStatus === 'skipped'): ?>
                            <span class="day-status skipped">✗</span>
                        <?php endif; ?>
                    </a>
                <?php endfor; ?>
            </div>

            <!-- Meals Section -->
            <div class="meals-section">
                <h3>🍽️ Today's Meals</h3>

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
                                <div class="meal-card-time"><?php echo isset($meal['time']) ? htmlspecialchars($meal['time']) : ''; ?></div>
                            </div>
                            <div class="meal-card-body">
                                <div class="meal-card-description">
                                    <?php echo isset($meal['description']) ? htmlspecialchars($meal['description']) : ''; ?>
                                </div>
                                <div class="meal-card-details">
                                    <div class="meal-card-detail">
                                        <span class="meal-card-detail-label">Calories</span>
                                        <span class="meal-card-detail-value"><?php echo isset($meal['calories']) ? htmlspecialchars($meal['calories']) : '0'; ?> kcal</span>
                                    </div>
                                    <div class="meal-card-detail">
                                        <span class="meal-card-detail-label">Protein</span>
                                        <span class="meal-card-detail-value"><?php echo isset($meal['protein']) ? htmlspecialchars($meal['protein']) : '0'; ?> g</span>
                                    </div>
                                    <div class="meal-card-detail">
                                        <span class="meal-card-detail-label">Carbs</span>
                                        <span class="meal-card-detail-value"><?php echo isset($meal['carbs']) ? htmlspecialchars($meal['carbs']) : '0'; ?> g</span>
                                    </div>
                                    <div class="meal-card-detail">
                                        <span class="meal-card-detail-label">Fat</span>
                                        <span class="meal-card-detail-value"><?php echo isset($meal['fat']) ? htmlspecialchars($meal['fat']) : '0'; ?> g</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php
                        endforeach;
                    else:
                    ?>
                        <div class="alert alert-info" style="grid-column: 1 / -1;">
                            <strong>No meals scheduled</strong> for Day <?php echo $currentDayNumber; ?>.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Exercises Section -->
            <div class="exercises-section">
                <h3>💪 Today's Exercises</h3>

                <div class="exercise-cards">
                    <?php
                    if (isset($daySchedules[$currentDayNumber]) && !empty($daySchedules[$currentDayNumber]['exercises'])):
                        foreach ($daySchedules[$currentDayNumber]['exercises'] as $exercise):
                    ?>
                        <div class="exercise-card">
                            <div class="exercise-card-header">
                                <div class="exercise-card-title">
                                    <span class="exercise-card-icon"><?php echo getExerciseTypeIcon(isset($exercise['type']) ? $exercise['type'] : ''); ?></span>
                                    <?php echo isset($exercise['name']) ? htmlspecialchars($exercise['name']) : ''; ?>
                                </div>
                                <div class="exercise-card-duration"><?php echo isset($exercise['duration']) ? htmlspecialchars($exercise['duration']) : '0'; ?> min</div>
                            </div>
                            <div class="exercise-card-body">
                                <div class="exercise-card-description">
                                    <?php echo isset($exercise['description']) ? htmlspecialchars($exercise['description']) : ''; ?>
                                </div>
                                <div>
                                    <strong>Intensity:</strong> <?php echo isset($exercise['intensity']) ? htmlspecialchars($exercise['intensity']) : ''; ?>
                                </div>
                            </div>
                        </div>
                    <?php
                        endforeach;
                    else:
                    ?>
                        <div class="alert alert-info" style="grid-column: 1 / -1;">
                            <strong>No exercises scheduled</strong> for Day <?php echo $currentDayNumber; ?>.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Today's Meal Tracking -->
        <div class="card">
            <div class="card-header">
                <h2>Track Today's Meals</h2>
                <p>Record what you eat to stay on track with your diet plan and monitor your progress.</p>
            </div>
            <div class="card-body">
                <?php if ($trackingSuccess): ?>
                    <div class="alert alert-success">
                        <strong>Success!</strong> Meal tracking saved successfully!
                    </div>
                <?php endif; ?>

                <?php if ($trackingError): ?>
                    <div class="alert alert-danger">
                        <strong>Error!</strong> <?php echo $trackingError; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>?day=<?php echo $currentDayNumber; ?>" id="meal-tracking-form">
                    <div class="form-group">
                        <label for="meal_type" class="form-label">Meal Type</label>
                        <select id="meal_type" name="meal_type" class="form-select" required>
                            <option value="" selected disabled>Select meal type</option>
                            <option value="breakfast">Breakfast</option>
                            <option value="lunch">Lunch</option>
                            <option value="dinner">Dinner</option>
                            <option value="snack_morning">Morning Snack</option>
                            <option value="snack_afternoon">Afternoon Snack</option>
                            <option value="snack_evening">Evening Snack</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="meal_description" class="form-label">What did you eat?</label>
                        <textarea id="meal_description" name="meal_description" class="form-control" rows="3" required placeholder="Describe your meal in detail..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="calories" class="form-label">Calories (optional)</label>
                        <input type="number" id="calories" name="calories" class="form-control" min="0" placeholder="Enter calories consumed">
                    </div>

                    <div class="form-group">
                        <div class="form-check">
                            <input type="checkbox" id="completed" name="completed" class="form-check-input" checked>
                            <label for="completed" class="form-check-label">I followed my meal plan</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notes" class="form-label">Notes (optional)</label>
                        <textarea id="notes" name="notes" class="form-control" rows="2" placeholder="Any additional notes about this meal..."></textarea>
                    </div>

                    <div class="form-group">
                        <button type="submit" name="track_meal" class="btn btn-primary">Save Meal</button>
                    </div>
                </form>

                <div class="tracked-meals" style="margin-top: 2rem;">
                    <h3>Today's Tracked Meals</h3>

                    <?php if (empty($userMealTracking)): ?>
                        <div class="alert alert-info">
                            <strong>No meals tracked yet today.</strong> Start tracking your meals above to monitor your progress.
                        </div>
                    <?php else: ?>
                        <?php foreach ($userMealTracking as $meal): ?>
                            <div class="horizontal-card">
                                <div class="horizontal-card-icon">
                                    <?php echo getMealTypeIcon($meal['meal_type']); ?>
                                </div>
                                <div class="horizontal-card-content">
                                    <div class="horizontal-card-header">
                                        <span class="horizontal-card-title"><?php echo getMealTypeLabel($meal['meal_type']); ?></span>
                                        <span class="tracked-meal-status <?php echo $meal['completed'] ? 'status-completed' : 'status-pending'; ?>">
                                            <?php echo $meal['completed'] ? 'Followed Plan' : 'Deviated from Plan'; ?>
                                        </span>
                                    </div>
                                    <div class="horizontal-card-description">
                                        <?php echo htmlspecialchars($meal['meal_description']); ?>
                                    </div>
                                    <div class="horizontal-card-footer">
                                        <div class="horizontal-card-stats">
                                            <?php if (isset($meal['calories']) && $meal['calories']): ?>
                                            <div class="horizontal-card-stat">
                                                <div class="horizontal-card-stat-value"><?php echo $meal['calories']; ?></div>
                                                <div class="horizontal-card-stat-label">calories</div>
                                            </div>
                                            <?php endif; ?>
                                            <div class="horizontal-card-stat">
                                                <div class="horizontal-card-stat-value"><?php echo date('h:i A', strtotime($meal['created_at'])); ?></div>
                                                <div class="horizontal-card-stat-label">time</div>
                                            </div>
                                        </div>
                                        <?php if (isset($meal['notes']) && $meal['notes']): ?>
                                            <div class="horizontal-card-notes">
                                                <small><em>Note: <?php echo htmlspecialchars($meal['notes']); ?></em></small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Today's Exercise Tracking -->
        <div class="card">
            <div class="card-header">
                <h2>Track Today's Exercises</h2>
                <p>Record your physical activities to complement your diet plan and achieve your health goals.</p>
            </div>
            <div class="card-body">
                <?php if (isset($exerciseTrackingSuccess) && $exerciseTrackingSuccess): ?>
                    <div class="alert alert-success">
                        <strong>Success!</strong> Exercise tracking saved successfully!
                    </div>
                <?php endif; ?>

                <?php if (isset($exerciseTrackingError) && $exerciseTrackingError): ?>
                    <div class="alert alert-danger">
                        <strong>Error!</strong> <?php echo $exerciseTrackingError; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>?day=<?php echo $currentDayNumber; ?>" id="exercise-tracking-form">
                    <div class="form-group">
                        <label for="exercise_type" class="form-label">Exercise Type</label>
                        <select id="exercise_type" name="exercise_type" class="form-select" required>
                            <option value="" selected disabled>Select exercise type</option>
                            <option value="cardio">Cardio</option>
                            <option value="strength">Strength Training</option>
                            <option value="flexibility">Flexibility/Stretching</option>
                            <option value="balance">Balance</option>
                            <option value="yoga">Yoga</option>
                            <option value="hiit">HIIT</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="exercise_name" class="form-label">Exercise Name</label>
                        <input type="text" id="exercise_name" name="exercise_name" class="form-control" required placeholder="e.g., Running, Push-ups, Yoga session">
                    </div>

                    <div class="form-group">
                        <label for="exercise_duration" class="form-label">Duration (minutes)</label>
                        <input type="number" id="exercise_duration" name="exercise_duration" class="form-control" min="1" required placeholder="Enter duration in minutes">
                    </div>

                    <div class="form-group">
                        <label for="exercise_intensity" class="form-label">Intensity</label>
                        <select id="exercise_intensity" name="exercise_intensity" class="form-select" required>
                            <option value="low">Low</option>
                            <option value="moderate" selected>Moderate</option>
                            <option value="high">High</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="calories_burned" class="form-label">Calories Burned (optional)</label>
                        <input type="number" id="calories_burned" name="calories_burned" class="form-control" min="0" placeholder="Estimated calories burned">
                    </div>

                    <div class="form-group">
                        <div class="form-check">
                            <input type="checkbox" id="exercise_completed" name="exercise_completed" class="form-check-input" checked>
                            <label for="exercise_completed" class="form-check-label">I completed this exercise</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="exercise_notes" class="form-label">Notes (optional)</label>
                        <textarea id="exercise_notes" name="exercise_notes" class="form-control" rows="2" placeholder="Any additional notes about this exercise..."></textarea>
                    </div>

                    <div class="form-group">
                        <button type="submit" name="track_exercise" class="btn btn-secondary">Save Exercise</button>
                    </div>
                </form>

                <div class="tracked-exercises" style="margin-top: 2rem;">
                    <h3>Today's Tracked Exercises</h3>

                    <?php if (empty($userExerciseTracking)): ?>
                        <div class="alert alert-info">
                            <strong>No exercises tracked yet today.</strong> Start tracking your exercises above to monitor your fitness progress.
                        </div>
                    <?php else: ?>
                        <?php foreach ($userExerciseTracking as $exercise): ?>
                            <div class="horizontal-card">
                                <div class="horizontal-card-icon">
                                    <?php echo getExerciseTypeIcon($exercise['exercise_type']); ?>
                                </div>
                                <div class="horizontal-card-content">
                                    <div class="horizontal-card-header">
                                        <span class="horizontal-card-title"><?php echo htmlspecialchars($exercise['exercise_name']); ?></span>
                                        <span class="tracked-meal-status <?php echo $exercise['completed'] ? 'status-completed' : 'status-pending'; ?>">
                                            <?php echo $exercise['completed'] ? 'Completed' : 'Not Completed'; ?>
                                        </span>
                                    </div>
                                    <div class="horizontal-card-footer">
                                        <div class="horizontal-card-stats">
                                            <div class="horizontal-card-stat">
                                                <div class="horizontal-card-stat-value"><?php echo $exercise['duration']; ?></div>
                                                <div class="horizontal-card-stat-label">minutes</div>
                                            </div>
                                            <div class="horizontal-card-stat">
                                                <div class="horizontal-card-stat-value"><?php echo ucfirst($exercise['intensity']); ?></div>
                                                <div class="horizontal-card-stat-label">intensity</div>
                                            </div>
                                            <?php if ($exercise['calories_burned']): ?>
                                            <div class="horizontal-card-stat">
                                                <div class="horizontal-card-stat-value"><?php echo $exercise['calories_burned']; ?></div>
                                                <div class="horizontal-card-stat-label">calories</div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($exercise['notes']): ?>
                                            <div class="horizontal-card-notes">
                                                <small><em>Note: <?php echo htmlspecialchars($exercise['notes']); ?></em></small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Link to Diet Preferences -->
        <div class="card">
            <div class="card-header">
                <h2>Diet Preferences</h2>
                <p>Update your dietary preferences to get more personalized recommendations.</p>
            </div>
            <div class="card-body" style="text-align: center;">
                <p>You can update your diet preferences such as dietary restrictions, allergies, and health goals on the preferences page to get better personalized meal recommendations.</p>
                <a href="diet-preferences.php" class="btn btn-primary" style="margin-top: 1rem;">Go to Diet Preferences</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card" style="margin-top: 2rem;">
            <div class="card-body no-plan-message">
                <h3>No Active Diet Plan</h3>
                <p>You don't have an active diet plan yet. Browse our comprehensive diet plans and start one to begin tracking your meals and monitoring your progress towards your health goals.</p>
                <a href="diet-plan.php" class="btn btn-secondary">Browse Diet Plans</a>
            </div>
        </div>

        <!-- Link to Diet Preferences -->
        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">
                <h2>Diet Preferences</h2>
                <p>Set your dietary preferences to get personalized diet plan recommendations.</p>
            </div>
            <div class="card-body" style="text-align: center;">
                <p>You can set your diet preferences such as dietary restrictions, allergies, and health goals on the preferences page to receive personalized diet plan recommendations tailored to your needs.</p>
                <a href="diet-preferences.php" class="btn btn-primary" style="margin-top: 1rem;">Go to Diet Preferences</a>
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
        let selectedDay = null;
        let selectedPlan = null;

        // Add context menu event to each day tab
        document.querySelectorAll('.day-tab').forEach(tab => {
            tab.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                e.stopPropagation();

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

                        // Set icon content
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

        // Function to pre-fill meal tracking form
        window.trackMeal = function(mealType, description) {
            const form = document.getElementById('meal-tracking-form');
            const mealTypeSelect = document.getElementById('meal_type');
            const mealDescriptionInput = document.getElementById('meal_description');

            // Set values
            for (let i = 0; i < mealTypeSelect.options.length; i++) {
                if (mealTypeSelect.options[i].value === mealType) {
                    mealTypeSelect.selectedIndex = i;
                    break;
                }
            }

            mealDescriptionInput.value = description;

            // Scroll to form
            form.scrollIntoView({ behavior: 'smooth' });

            // Focus on calories field
            setTimeout(() => {
                document.getElementById('calories').focus();
            }, 500);
        };

        // Function to pre-fill exercise tracking form
        window.trackExercise = function(exerciseType, exerciseName, duration, intensity) {
            const form = document.getElementById('exercise-tracking-form');
            const exerciseTypeSelect = document.getElementById('exercise_type');
            const exerciseNameInput = document.getElementById('exercise_name');
            const durationInput = document.getElementById('exercise_duration');
            const intensitySelect = document.getElementById('exercise_intensity');

            // Set values
            for (let i = 0; i < exerciseTypeSelect.options.length; i++) {
                if (exerciseTypeSelect.options[i].value === exerciseType.toLowerCase()) {
                    exerciseTypeSelect.selectedIndex = i;
                    break;
                }
            }

            exerciseNameInput.value = exerciseName;
            durationInput.value = duration;

            for (let i = 0; i < intensitySelect.options.length; i++) {
                if (intensitySelect.options[i].value === intensity.toLowerCase()) {
                    intensitySelect.selectedIndex = i;
                    break;
                }
            }

            // Scroll to form
            form.scrollIntoView({ behavior: 'smooth' });

            // Focus on calories field
            setTimeout(() => {
                document.getElementById('calories_burned').focus();
            }, 500);
        };
    });
</script>
</body>
</html>