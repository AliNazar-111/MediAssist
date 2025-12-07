<?php
// Start session
session_start();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

// Set default response
$response = [
    'success' => false,
    'message' => 'Invalid request'
];

// Check if it's a POST request and user is logged in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isLoggedIn) {
    // Include database connection
    require_once 'config.php';
    
    // Check if required parameters are provided
    if (isset($_POST['update_day_status'], $_POST['day_number'], $_POST['plan_id'], $_POST['status'])) {
        $dayNumber = intval($_POST['day_number']);
        $planId = intval($_POST['plan_id']);
        $status = $_POST['status'];
        
        try {
            // Check if user has this plan active
            $stmt = $conn->prepare("SELECT * FROM user_diet_plans 
                                   WHERE user_id = :user_id AND diet_plan_id = :plan_id AND status = 'active'");
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':plan_id', $planId);
            $stmt->execute();
            $userPlan = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($userPlan) {
                // Check if status already exists for this day
                $stmt = $conn->prepare("SELECT id FROM user_diet_day_status 
                                       WHERE user_id = :user_id AND day_number = :day_number AND plan_id = :plan_id");
                $stmt->bindParam(':user_id', $userId);
                $stmt->bindParam(':day_number', $dayNumber);
                $stmt->bindParam(':plan_id', $planId);
                $stmt->execute();
                $existingStatus = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($status === 'clear') {
                    // Delete existing status if clear is requested
                    if ($existingStatus) {
                        $stmt = $conn->prepare("DELETE FROM user_diet_day_status WHERE id = :id");
                        $stmt->bindParam(':id', $existingStatus['id']);
                        $stmt->execute();
                    }
                    
                    $response = [
                        'success' => true,
                        'message' => 'Day status cleared successfully'
                    ];
                } else {
                    // Update or insert status
                    if ($existingStatus) {
                        // Update existing status
                        $stmt = $conn->prepare("UPDATE user_diet_day_status 
                                               SET status = :status, updated_at = NOW() 
                                               WHERE id = :id");
                        $stmt->bindParam(':status', $status);
                        $stmt->bindParam(':id', $existingStatus['id']);
                        $stmt->execute();
                    } else {
                        // Insert new status
                        $stmt = $conn->prepare("INSERT INTO user_diet_day_status 
                                               (user_id, plan_id, day_number, status) 
                                               VALUES (:user_id, :plan_id, :day_number, :status)");
                        $stmt->bindParam(':user_id', $userId);
                        $stmt->bindParam(':plan_id', $planId);
                        $stmt->bindParam(':day_number', $dayNumber);
                        $stmt->bindParam(':status', $status);
                        $stmt->execute();
                    }
                    
                    $response = [
                        'success' => true,
                        'message' => 'Day status updated successfully'
                    ];
                }
            } else {
                $response = [
                    'success' => false,
                    'message' => 'You do not have this diet plan active'
                ];
            }
        } catch (PDOException $e) {
            error_log("Day status update error: " . $e->getMessage());
            $response = [
                'success' => false,
                'message' => 'Database error occurred'
            ];
        }
    }
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);