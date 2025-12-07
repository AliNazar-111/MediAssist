<?php
// Start session
session_start();

// Check if user is logged in and is admin
// if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
//     header('Content-Type: application/json');
//     echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
//     exit;
// }

// Include database connection
require_once 'config.php';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid submission ID']);
    exit;
}

$id = (int)$_GET['id'];

try {
    // Get submission details
    $stmt = $conn->prepare("SELECT s.*, c.name as category_name 
                           FROM article_submissions s 
                           LEFT JOIN categories c ON s.category_id = c.id 
                           WHERE s.id = ?");
    $stmt->bindValue(1, $id, PDO::PARAM_INT);
    $stmt->execute();
    
    $submission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$submission) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Submission not found']);
        exit;
    }
    
    // Return submission details
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'submission' => $submission]);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log("Error fetching submission: " . $e->getMessage());
    exit;
}
?>
