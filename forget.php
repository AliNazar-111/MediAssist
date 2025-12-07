<?php
// Start session
session_start();

// Include database connection
require_once 'config/database.php';

// Initialize variables
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    
    // Validate email
    if (empty($email)) {
        $error = 'Please enter your email address';
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            // Generate token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour
            
            // Delete any existing tokens for this email
            $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = :email");
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            // Store token in database
            $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (:email, :token, :expires_at)");
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':expires_at', $expires);
            $stmt->execute();
            
            // In a real application, you would send an email with the reset link
            // For this example, we'll just show the success message
            
            $success = 'Password reset instructions have been sent to your email address';
        } else {
            $error = 'No account found with that email address';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - MediAssist</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
<style>
    :root {
        --teal: #20c997;
        --teal-dark: #0ca678;
        --purple: #7950f2;
        --purple-dark: #6741d9;
        --pink: #e64980;
        --pink-dark: #d6336c;
        --dark: #212529;
        --gray-dark: #343a40;
        --gray: #495057;
        --gray-light: #adb5bd;
        --light: #f8f9fa;
        --white: #ffffff;
        --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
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
        align-items: center;
        justify-content: center;
        padding: 2rem;
    }
    
    .container {
        width: 100%;
        max-width: 450px;
        background-color: var(--white);
        border-radius: 16px;
        box-shadow: var(--shadow);
        padding: 2.5rem;
    }
    
    .logo {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 2rem;
        text-decoration: none;
        color: var(--teal);
        font-weight: 700;
        font-size: 1.5rem;
    }
    
    .logo-icon {
        margin-right: 0.5rem;
        font-size: 1.8rem;
    }
    
    .header {
        text-align: center;
        margin-bottom: 2rem;
    }
    
    .title {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 0.5rem;
    }
    
    .subtitle {
        color: var(--gray);
        font-size: 1rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: var(--gray-dark);
    }
    
    .form-control {
        width: 100%;
        padding: 0.75rem 1rem;
        font-size: 1rem;
        border: 2px solid var(--gray-light);
        border-radius: 8px;
        transition: all 0.3s;
        font-family: 'Poppins', sans-serif;
    }
    
    .form-control:focus {
        outline: none;
        border-color: var(--teal);
        box-shadow: 0 0 0 3px rgba(32, 201, 151, 0.2);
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
        font-family: 'Poppins', sans-serif;
        width: 100%;
    }
    
    .btn-primary {
        background-color: var(--teal);
        color: var(--white);
    }
    
    .btn-primary:hover {
        background-color: var(--teal-dark);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(32, 201, 151, 0.2);
    }
    
    .btn-primary:active {
        transform: translateY(0);
    }
    
    .footer {
        text-align: center;
        margin-top: 1.5rem;
        font-size: 0.9rem;
        color: var(--gray);
    }
    
    .footer a {
        color: var(--teal);
        text-decoration: none;
        font-weight: 500;
    }
    
    .footer a:hover {
        text-decoration: underline;
    }
    
    .alert {
        padding: 0.75rem 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        font-size: 0.9rem;
    }
    
    .alert-error {
        background-color: #ffe3e3;
        color: #e03131;
        border-left: 4px solid #e03131;
    }
    
    .alert-success {
        background-color: #d3f9d8;
        color: #2b8a3e;
        border-left: 4px solid #2b8a3e;
    }
</style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="logo">
            <span class="logo-icon">&#x1F48A;</span> MediAssist
        </a>
        
        <div class="header">
            <h1 class="title">Forgot Password</h1>
            <p class="subtitle">Enter your email to reset your password</p>
        </div>
        
        <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <div class="form-group">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Reset Password</button>
        </form>
        
        <div class="footer">
            <p>Remember your password? <a href="login.php">Back to Login</a></p>
        </div>
    </div>
</body>
</html>