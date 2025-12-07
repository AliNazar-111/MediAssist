<?php
session_start();
require_once '../config.php';

// Log logout activity if admin is logged in
if (isset($_SESSION['admin_id'])) {
    try {
        $stmt = $conn->prepare("INSERT INTO admin_activity_logs (admin_id, action, description, ip_address, user_agent) VALUES (?, 'logout', 'Admin logged out', ?, ?)");
        $stmt->execute([
            $_SESSION['admin_id'],
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch(PDOException $e) {
        // Log error but continue with logout
        error_log("Error logging admin logout: " . $e->getMessage());
    }
}

// Destroy session
session_destroy();

// Redirect to login page
header('Location: http://localhost/FYP/login.php');
exit;
exit();
?>
