<?php
// Database configuration
$host = 'localhost';
$dbname = 'mediassist';
$username = 'root'; // Change to your database username
$password = ''; // Change to your database password

// Create PDO connection
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Set the PDO error mode to exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode to associative array
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Log error but don't display it
    error_log("Connection failed: " . $e->getMessage());
    $conn = null;
}
?>
