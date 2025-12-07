<?php
// Start session
session_start();

$emailfor = ''; 
// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userId = $_SESSION['user_id'];

// Include database connection
require_once 'config.php';
require_once 'article-functions.php';

// Initialize variables
$name = $email = $title = $description = '';
$errors = [];
$success = false;

// Get categories for dropdown
$categories = getCategories($conn);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate form data
    if (empty($_POST['name'])) {
        $errors[] = "Name is required";
    } else {
        $name = $_POST['name'];
    }
    
    if (empty($_POST['email'])) {
        $errors[] = "Email is required";
    } else if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    } else {
        $email = $_POST['email'];
    }
    
    if (empty($_POST['title'])) {
        $errors[] = "Article title is required";
    } else {
        $title = $_POST['title'];
    }
    
    if (empty($_POST['description'])) {
        $errors[] = "Article description is required";
    } else {
        $description = $_POST['description'];
    }
    
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    
    // If no errors, process the submission
    if (empty($errors)) {
        try {
            // Option 1: Store in database instead of sending email
            $stmt = $conn->prepare("INSERT INTO article_submissions (name, email, title, category_id, description, submission_date) 
                                  VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->bindValue(1, $name, PDO::PARAM_STR);
            $stmt->bindValue(2, $email, PDO::PARAM_STR);
            $stmt->bindValue(3, $title, PDO::PARAM_STR);
            $stmt->bindValue(4, $category_id > 0 ? $category_id : null, $category_id > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(5, $description, PDO::PARAM_STR);
            $stmt->execute();
            
            // Set success flag
            $success = true;
            $name = $email = $title = $description = '';
          
        } catch (PDOException $e) {
            $errors[] = "Failed to submit your article idea. Please try again later.";
            error_log("Article submission error: " . $e->getMessage());
        }
    }
}

function getEmailById($conn, $userId) {
    $sql = "SELECT email FROM users WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
    $stmt->execute();
    
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['email'] : '';
}

$emailfor = getEmailById($conn, $userId);

// Helper function to get category name
function getCategoryName($conn, $categoryId) {
    $sql = "SELECT name FROM categories WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $categoryId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row['name'];
    }
    
    return 'Unknown';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Article Idea - MediAssist</title>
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
            box-shadow: var(--shadow-sm);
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
            padding: 1rem 0;
        }
        .page-header h1{
        background:  var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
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
        
        /* Enhanced Page header */
        .page-header {
            background: linear-gradient(135deg, var(--primary-gradient), var(--accent-gradient));
            padding: 8rem 0 4rem;
            text-align: center;
            position: relative;
            overflow: hidden;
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
            color: var(--gray-700);
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.6;
            position: relative;
            z-index: 2;
        }
        
        /* Enhanced Form Container */
        .submit-form-container {
            padding: 4rem 0;
            position: relative;
        }
        
        .submit-form-wrapper {
            max-width: 800px;
            margin: 0 auto;
            background: var(--white);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-2xl);
            padding: 3rem;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }
        
        .submit-form-wrapper::before {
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
        
        .submit-form-wrapper > * {
            position: relative;
            z-index: 2;
        }
        
        /* Enhanced Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--gray-800);
            font-size: 0.95rem;
        }
        
        .form-control {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-size: 1rem;
            font-family: 'Inter', sans-serif;
            transition: var(--transition-normal);
            background: var(--white);
            color: var(--gray-800);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-1px);
        }
        
        .form-control:hover {
            border-color: var(--gray-300);
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
            line-height: 1.6;
        }
        
        select.form-control {
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.75rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 3rem;
            appearance: none;
        }
        
        .form-text {
            font-size: 0.875rem;
            color: var(--gray-500);
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        /* Enhanced Messages */
        .error-message {
            background: linear-gradient(135deg, var(--danger-light) 0%, #fef2f2 100%);
            color: var(--danger);
            padding: 1.25rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            border: 1px solid rgba(239, 68, 68, 0.2);
            box-shadow: var(--shadow-sm);
        }
        
        .error-message ul {
            list-style: none;
            margin: 0;
        }
        
        .error-message li {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .error-message li:last-child {
            margin-bottom: 0;
        }
        
        .error-message li::before {
            content: '⚠️';
            font-size: 1rem;
        }
        
        .success-message {
            background: linear-gradient(135deg, var(--success-light) 0%, #f0fdf4 100%);
            color: var(--success);
            padding: 2rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            border: 1px solid rgba(16, 185, 129, 0.2);
            box-shadow: var(--shadow-sm);
            text-align: center;
        }
        
        .success-message h3 {
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .success-message h3::before {
            content: '✅';
            font-size: 1.5rem;
        }
        
        .success-message p {
            font-size: 1rem;
            line-height: 1.6;
            margin: 0;
        }
        
        /* Enhanced Submit Button */
        .btn-submit {
            background: var(--primary-gradient);
            color: var(--white);
            border: none;
            padding: 1rem 2rem;
            border-radius: var(--radius-lg);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-normal);
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-md);
        }
        
        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: var(--transition-normal);
        }
        
        .btn-submit:hover::before {
            left: 100%;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }
        
        .btn-submit:active {
            transform: translateY(0);
        }
        
        /* Form Section Styling */
        .form-section {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .form-section h2 {
            font-size: 1.75rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .form-section p {
            color: var(--gray-600);
            font-size: 1rem;
            line-height: 1.6;
        }
        
        /* Enhanced Footer */
        footer {
            background: var(--gray-900);
            color: var(--white);
            padding: 4rem 0 2rem;
            margin-top: 3rem;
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
                padding: 6rem 0 3rem;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .submit-form-wrapper {
                padding: 2rem;
                margin: 0 1rem;
            }
            
            .form-control {
                padding: 0.875rem 1rem;
            }
            
            .btn-submit {
                width: 100%;
                justify-content: center;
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
            
            .submit-form-wrapper {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Enhanced Header -->
    <header>
        <div class="container header-container">
            <a href="index.php" class="logo">
                <span class="logo-icon">💊</span> MediAssist
            </a>
            
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="symptom-checker.php">Symptom Checker</a></li>
                    <li><a href="book-appointment.php">Appointments</a></li>
                    <li><a href="health-articles.php">Health Articles</a></li>
                    <li><a href="chatbot.php">Chat</a></li>
                </ul>
            </nav>
            
            <?php if ($isLoggedIn): ?>
                <div class="user-menu">
                    <span>Welcome, <?php echo htmlspecialchars($userName); ?></span>
                    <a href="logout.php" class="btn btn-outline">Logout</a>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary">Login</a>
            <?php endif; ?>
            
            <button class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <!-- Enhanced Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Submit an Article Idea</h1>
            <p>Have a health topic you'd like to see covered? Let us know about it! We welcome article ideas from our community and value your input in creating valuable health content.</p>
        </div>
    </section>

    <!-- Enhanced Submit Form Section -->
    <section class="submit-form-container">
        <div class="container">
            <div class="submit-form-wrapper">
                <?php if (!$success): ?>
                    <div class="form-section">
                        <h2>Share Your Idea</h2>
                        <p>Help us create content that matters to you and our community</p>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="error-message">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="success-message">
                        <h3>Thank you for your submission!</h3>
                        <p>We've received your article idea and will review it soon. If we decide to publish an article on this topic, we'll reach out to you. Your contribution helps us create better content for our community!</p>
                    </div>
                    <div style="text-align: center; margin-top: 2rem;">
                        <a href="health-articles.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left" style="margin-right: 0.5rem;"></i>
                            Back to Articles
                        </a>
                    </div>
                <?php else: ?>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label for="name">
                                <i class="fas fa-user" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Your Name
                            </label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required placeholder="Enter your full name">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">
                                <i class="fas fa-envelope" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Your Email
                            </label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($emailfor); ?>" required placeholder="Enter your email address">
                            <div class="form-text">
                                <i class="fas fa-info-circle"></i>
                                We'll use this to contact you if we need more information
                            </div>
                        </div>
  
                        <div class="form-group">
                            <label for="title">
                                <i class="fas fa-lightbulb" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Article Title/Topic
                            </label>
                            <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required placeholder="What would you like us to write about?">
                        </div>
                        
                        <div class="form-group">
                            <label for="category_id">
                                <i class="fas fa-tags" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Suggested Category
                            </label>
                            <select class="form-control" id="category_id" name="category_id">
                                <option value="">Select a category (optional)</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">
                                <i class="fas fa-info-circle"></i>
                                Help us categorize your article idea
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">
                                <i class="fas fa-file-alt" style="margin-right: 0.5rem; color: var(--primary);"></i>
                                Article Description
                            </label>
                            <textarea class="form-control" id="description" name="description" rows="6" required placeholder="Please provide a detailed description of what you'd like the article to cover..."><?php echo htmlspecialchars($description); ?></textarea>
                            <div class="form-text">
                                <i class="fas fa-info-circle"></i>
                                The more details you provide, the better we can understand your idea
                            </div>
                        </div>
                        
                        <div style="text-align: center; margin-top: 2.5rem;">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-paper-plane"></i>
                                Submit Article Idea
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>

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
            // Enhanced mobile menu toggle
            document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
                const navLinks = document.querySelector('nav ul');
                
                if (navLinks.style.display === 'flex') {
                    navLinks.style.display = 'none';
                } else {
                    navLinks.style.display = 'flex';
                    navLinks.style.flexDirection = 'column';
                    navLinks.style.position = 'absolute';
                    navLinks.style.top = '100%';
                    navLinks.style.left = '0';
                    navLinks.style.width = '100%';
                    navLinks.style.backgroundColor = 'rgba(255, 255, 255, 0.95)';
                    navLinks.style.backdropFilter = 'blur(20px)';
                    navLinks.style.padding = '1rem';
                    navLinks.style.boxShadow = 'var(--shadow-lg)';
                    navLinks.style.zIndex = '50';
                    navLinks.style.borderRadius = '0 0 var(--radius-lg) var(--radius-lg)';
                    navLinks.style.gap = '0.5rem';
                }
            });
            
            // Form validation enhancements
            const form = document.querySelector('form');
            const inputs = form?.querySelectorAll('.form-control');
            
            inputs?.forEach(input => {
                input.addEventListener('blur', function() {
                    if (this.hasAttribute('required') && !this.value.trim()) {
                        this.style.borderColor = 'var(--danger)';
                    } else {
                        this.style.borderColor = 'var(--gray-200)';
                    }
                });
                
                input.addEventListener('input', function() {
                    if (this.style.borderColor === 'var(--danger)' && this.value.trim()) {
                        this.style.borderColor = 'var(--success)';
                    }
                });
            });
        });
    </script>
</body>
</html>