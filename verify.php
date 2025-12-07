<?php
// Start session
session_start();

// Include database connection
require_once 'config.php';

// Initialize variables
$verification_status = '';
$is_verified = false;

// Check if token is provided
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    
    try {
        // Check if token exists and is valid
        $stmt = $conn->prepare("SELECT user_id, expires FROM verification_tokens WHERE token = ? AND expires > NOW()");
        $stmt->bindValue(1, $token, PDO::PARAM_STR);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $user_id = $result['user_id'];
            
            // Begin transaction
            $conn->beginTransaction();
            
            // Update user as verified
            $stmt = $conn->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
            $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
            $stmt->execute();
            
            // Delete the used token
            $stmt = $conn->prepare("DELETE FROM verification_tokens WHERE token = ?");
            $stmt->bindValue(1, $token, PDO::PARAM_STR);
            $stmt->execute();
            
            // Commit transaction
            $conn->commit();
            
            $is_verified = true;
            $verification_status = 'Your email has been successfully verified! You can now log in to your account.';
            
            // Get user info for welcome message
            $stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
            $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $user_name = $user['name'];
            
        } else {
            // Check if token exists but expired
            $stmt = $conn->prepare("SELECT expires FROM verification_tokens WHERE token = ?");
            $stmt->bindValue(1, $token, PDO::PARAM_STR);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $verification_status = 'This verification link has expired. Please request a new verification email.';
            } else {
                $verification_status = 'Invalid verification link. Please check your email or contact support.';
            }
        }
    } catch (PDOException $e) {
        $verification_status = 'An error occurred during verification. Please try again or contact support.';
        error_log("Verification error: " . $e->getMessage());
    }
} else {
    $verification_status = 'No verification token provided. Please check your email for the verification link.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - MediAssist</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <style>
        :root {
            --teal: #20c997;
            --teal-dark: #0ca678;
            --red: #e03131;
            --dark: #212529;
            --gray: #495057;
            --light: #f8f9fa;
            --white: #ffffff;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light);
            color: var(--dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .verification-container {
            max-width: 600px;
            width: 100%;
            background-color: var(--white);
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 3rem;
            text-align: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2rem;
            text-decoration: none;
            color: var(--teal);
            font-weight: 700;
            font-size: 1.8rem;
        }
        
        .logo-icon {
            margin-right: 0.5rem;
            font-size: 2rem;
        }
        
        .verification-icon {
            font-size: 5rem;
            margin-bottom: 1.5rem;
            display: block;
        }
        
        .success-icon {
            color: var(--teal);
        }
        
        .error-icon {
            color: var(--red);
        }
        
        h1 {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--dark);
        }
        
        p {
            color: var(--gray);
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            background-color: var(--teal);
            color: var(--white);
        }
        
        .btn:hover {
            background-color: var(--teal-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(32, 201, 151, 0.2);
        }
        
        .btn-outline {
            background-color: transparent;
            border: 2px solid var(--teal);
            color: var(--teal);
        }
        
        .btn-outline:hover {
            background-color: var(--teal);
            color: var(--white);
        }
        
        .btn-group {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        @media (max-width: 576px) {
            .verification-container {
                padding: 2rem;
            }
            
            h1 {
                font-size: 1.5rem;
            }
            
            .verification-icon {
                font-size: 4rem;
            }
        }
    </style>
</head>
<body>
    <div class="verification-container">
        <a href="index.php" class="logo">
            <span class="logo-icon">&#x1F48A;</span> MediAssist
        </a>
        
        <?php if ($is_verified): ?>
            <span class="verification-icon success-icon">✓</span>
            <h1>Email Verified Successfully!</h1>
            <p>Thank you, <?php echo isset($user_name) ? htmlspecialchars($user_name) : 'User'; ?>! Your email has been verified and your account is now active. You can now log in and access all features of MediAssist.</p>
            <div class="btn-group">
                <a href="login.php" class="btn">Log In Now</a>
                <a href="index.php" class="btn btn-outline">Go to Homepage</a>
            </div>
        <?php else: ?>
            <span class="verification-icon error-icon">!</span>
            <h1>Verification Failed</h1>
            <p><?php echo $verification_status; ?></p>
            <div class="btn-group">
                <a href="login.php" class="btn">Back to Login</a>
                <a href="resend-verification.php" class="btn btn-outline">Resend Verification</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
