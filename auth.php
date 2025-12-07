<?php
/**
 * User authentication functions
 */

/**
 * Register a new user
 * 
 * @param PDO $conn Database connection
 * @param string $name User's full name
 * @param string $email User's email
 * @param string $password User's password
 * @return array Result with success status and message
 */
function registerUser($conn, $name, $email, $password) {
    try {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return [
                'success' => false,
                'message' => 'Email already exists. Please use a different email or login.'
            ];
        }
        
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, created_at) VALUES (:name, :email, :password, NOW())");
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->execute();
        
        return [
            'success' => true,
            'message' => 'Registration successful!'
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Registration failed: ' . $e->getMessage()
        ];
    }
}

/**
 * Login a user
 * 
 * @param PDO $conn Database connection
 * @param string $email User's email
 * @param string $password User's password
 * @param bool $remember Remember login
 * @return array Result with success status and message
 */
function loginUser($conn, $email, $password, $remember = false) {
    try {
        // Get user by email
        $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }
        
        $user = $stmt->fetch();
        
        // Verify password
        if (!password_verify($password, $user['password'])) {
            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }
        
        // Start session if not already started
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['logged_in'] = true;
        
        // Set remember me cookie if requested
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $expires = time() + (86400 * 30); // 30 days
            
            // Store token in database
            $stmt = $conn->prepare("INSERT INTO user_tokens (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)");
            $stmt->bindParam(':user_id', $user['id']);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':expires_at', date('Y-m-d H:i:s', $expires));
            $stmt->execute();
            
            // Set cookie
            setcookie('remember_token', $token, $expires, '/', '', false, true);
        }
        
        // Update last login time
        $stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
        $stmt->bindParam(':id', $user['id']);
        $stmt->execute();
        
        return [
            'success' => true,
            'message' => 'Login successful!'
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Login failed: ' . $e->getMessage()
        ];
    }
}

/**
 * Check if user is logged in
 * 
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Log out a user
 * 
 * @return void
 */
function logoutUser() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    // Remove remember me cookie if exists
    if (isset($_COOKIE['remember_token'])) {
        // Delete token from database
        global $conn;
        $stmt = $conn->prepare("DELETE FROM user_tokens WHERE token = :token");
        $stmt->bindParam(':token', $_COOKIE['remember_token']);
        $stmt->execute();
        
        // Delete cookie
        setcookie('remember_token', '', time() - 3600, '/', '', false, true);
    }
    
    // Unset all session variables
    $_SESSION = [];
    
    // Destroy the session
    session_destroy();
}

/**
 * Check remember me token and auto-login
 * 
 * @param PDO $conn Database connection
 * @return bool True if auto-login successful, false otherwise
 */
function checkRememberMe($conn) {
    if (isLoggedIn() || !isset($_COOKIE['remember_token'])) {
        return false;
    }
    
    $token = $_COOKIE['remember_token'];
    
    try {
        $stmt = $conn->prepare("
            SELECT u.id, u.name, u.email 
            FROM users u 
            JOIN user_tokens t ON u.id = t.user_id 
            WHERE t.token = :token AND t.expires_at > NOW()
        ");
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            // Invalid or expired token
            setcookie('remember_token', '', time() - 3600, '/', '', false, true);
            return false;
        }
        
        $user = $stmt->fetch();
        
        // Start session if not already started
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['logged_in'] = true;
        
        // Update last login time
        $stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
        $stmt->bindParam(':id', $user['id']);
        $stmt->execute();
        
        return true;
    } catch (PDOException $e) {
        return false;
    }
}
?>