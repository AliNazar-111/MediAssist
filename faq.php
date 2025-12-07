<?php
session_start();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Frequently Asked Questions - MediAssist</title>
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
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 2rem;
    }

    /* Enhanced Header Styles */
    header {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        box-shadow: var(--shadow-sm);
        position: fixed;
        width: 100%;
        top: 0;
        z-index: 1000;
        border-bottom: 1px solid var(--gray-200);
    }

    .header-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 2rem;
        max-width: 1400px;
        margin: 0 auto;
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

    .user-menu {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .user-greeting {
        font-weight: 500;
        color: var(--gray-700);
        padding: 0.5rem 1rem;
        background: var(--gray-100);
        border-radius: var(--radius-full);
        font-size: 0.9rem;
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

    .btn {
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
        background: var(--primary-gradient);
        color: var(--white);
        padding: 8rem 0 4rem;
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
        animation: float 6s ease-in-out infinite;
    }

    @keyframes float {
        0%, 100% { transform: translateY(0px) rotate(0deg); }
        50% { transform: translateY(-20px) rotate(180deg); }
    }

    .page-header h1 {
        font-size: 3.5rem;
        margin-bottom: 1rem;
        font-weight: 800;
        position: relative;
        z-index: 2;
        text-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .page-header p {
        font-size: 1.25rem;
        opacity: 0.9;
        position: relative;
        z-index: 2;
        max-width: 600px;
        margin: 0 auto;
    }

    /* FAQ Specific Styles */
    .faq-container {
        max-width: 900px;
        margin: 0 auto;
        padding: 4rem 0;
    }

    .faq-search {
        margin-bottom: 3rem;
        position: relative;
    }

    .faq-search input {
        width: 100%;
        padding: 1.25rem 1.5rem 1.25rem 3.5rem;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-xl);
        font-size: 1.1rem;
        transition: var(--transition-normal);
        background: var(--white);
        box-shadow: var(--shadow-lg);
    }

    .faq-search input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1), var(--shadow-lg);
    }

    .faq-search i {
        position: absolute;
        left: 1.25rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--gray-400);
        font-size: 1.25rem;
    }

    .faq-categories {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 3rem;
        justify-content: center;
    }

    .faq-category {
        padding: 0.75rem 1.5rem;
        background: var(--white);
        border-radius: var(--radius-full);
        font-weight: 500;
        cursor: pointer;
        transition: var(--transition-normal);
        border: 2px solid var(--gray-200);
        color: var(--gray-700);
    }

    .faq-category:hover {
        background: var(--primary-light);
        color: var(--primary);
        border-color: var(--primary-light);
        transform: translateY(-2px);
    }

    .faq-category.active {
        background: var(--primary-gradient);
        color: var(--white);
        border-color: transparent;
    }

    .faq-item {
        background: var(--white);
        border-radius: var(--radius-xl);
        margin-bottom: 1.5rem;
        box-shadow: var(--shadow-md);
        overflow: hidden;
        transition: var(--transition-normal);
        border: 1px solid var(--gray-200);
    }

    .faq-item:hover {
        box-shadow: var(--shadow-lg);
        transform: translateY(-2px);
    }

    .faq-question {
        padding: 1.5rem 2rem;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-weight: 600;
        color: var(--gray-800);
        transition: var(--transition-normal);
    }

    .faq-question:hover {
        color: var(--primary);
    }

    .faq-question i {
        transition: var(--transition-normal);
        font-size: 1.25rem;
        color: var(--gray-500);
    }

    .faq-answer {
        padding: 0 2rem;
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.5s ease, padding 0.5s ease;
    }

    .faq-answer-content {
        padding-bottom: 1.5rem;
        color: var(--gray-600);
        line-height: 1.7;
        border-top: 1px solid var(--gray-200);
        padding-top: 1.5rem;
    }

    .faq-item.active .faq-question {
        color: var(--primary);
    }

    .faq-item.active .faq-question i {
        transform: rotate(180deg);
        color: var(--primary);
    }

    .faq-item.active .faq-answer {
        max-height: 1000px;
    }

    .faq-contact {
        background: linear-gradient(135deg, var(--accent-light) 0%, var(--primary-light) 100%);
        padding: 2.5rem;
        border-radius: var(--radius-xl);
        text-align: center;
        margin-top: 4rem;
        box-shadow: var(--shadow-lg);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .faq-contact h3 {
        color: var(--gray-900);
        margin-bottom: 1rem;
        font-size: 1.5rem;
    }

    .faq-contact p {
        color: var(--gray-700);
        margin-bottom: 1.5rem;
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
    }

    /* Enhanced Footer Styles */
    footer {
        background: var(--gray-900);
        color: var(--white);
        padding: 3rem 0 1.5rem;
        margin-top: 4rem;
        position: relative;
    }

    footer::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--primary-gradient);
    }

    .footer-content {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .footer-section h3 {
        margin-bottom: 1.5rem;
        color: var(--white);
        font-weight: 600;
        font-size: 1.2rem;
    }

    .footer-section p {
        color: var(--gray-400);
        line-height: 1.6;
        margin-bottom: 1rem;
    }

    .footer-section ul {
        list-style: none;
    }

    .footer-section ul li {
        margin-bottom: 0.75rem;
    }

    .footer-section ul li a {
        color: var(--gray-400);
        text-decoration: none;
        transition: var(--transition-normal);
        font-weight: 400;
    }

    .footer-section ul li a:hover {
        color: var(--white);
        transform: translateX(4px);
    }

    .footer-bottom {
        border-top: 1px solid var(--gray-700);
        padding-top: 2rem;
        text-align: center;
        color: var(--gray-400);
        font-size: 0.9rem;
    }

    /* Enhanced Responsive Design */
    @media (max-width: 1024px) {
        .container {
            padding: 0 1.5rem;
        }
        
        .page-header h1 {
            font-size: 3rem;
        }
    }

    @media (max-width: 768px) {
        .header-container {
            padding: 1rem;
        }

        nav {
            display: none;
            width: 100%;
            order: 3;
        }

        .mobile-menu-btn {
            display: block;
        }

        .page-header {
            padding: 6rem 0 3rem;
        }

        .page-header h1 {
            font-size: 2.5rem;
        }

        .page-header p {
            font-size: 1.1rem;
        }

        .faq-question {
            padding: 1.25rem 1.5rem;
        }

        .faq-answer {
            padding: 0 1.5rem;
        }
    }

    @media (max-width: 480px) {
        .page-header h1 {
            font-size: 2rem;
        }
        
        .logo {
            font-size: 1.25rem;
        }
        
        .logo-icon {
            font-size: 1.5rem;
        }

        .faq-category {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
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
                <li><a href="diet-plan.php">Diet Plans</a></li>
                <li><a href="health-articles.php">Health Articles</a></li>
            </ul>
        </nav>
        
        <?php if ($isLoggedIn): ?>
            <div class="user-menu">
                <span class="user-greeting">Welcome, <?php echo htmlspecialchars($userName); ?></span>
                <a href="logout.php" class="btn btn-outline">Logout</a>
            </div>
        <?php else: ?>
            <a href="login.php" class="btn">Login</a>
        <?php endif; ?>
        
        <button class="mobile-menu-btn">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</header>

<!-- Enhanced Page Header -->
<section class="page-header">
    <div class="container">
        <h1>Frequently Asked Questions</h1>
        <p>Find answers to common questions about MediAssist and our services</p>
    </div>
</section>

<!-- FAQ Content -->
<section class="container">
    <div class="faq-container">
        <div class="faq-search">
            <i class="fas fa-search"></i>
            <input type="text" id="faq-search-input" placeholder="Search for questions...">
        </div>

        <div class="faq-categories">
            <div class="faq-category active" data-category="all">All Questions</div>
            <div class="faq-category" data-category="account">Account</div>
            <div class="faq-category" data-category="symptom">Symptom Checker</div>
            <div class="faq-category" data-category="appointments">Appointments</div>
            <div class="faq-category" data-category="diet">Diet Plans</div>
            <div class="faq-category" data-category="privacy">Privacy & Security</div>
        </div>

        <div class="faq-list">
            <!-- Account FAQs -->
            <div class="faq-item" data-category="account">
                <div class="faq-question">
                    <span>How do I create an account?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <p>Creating an account with MediAssist is simple:</p>
                        <ol>
                            <li>Click on the "Login" button in the top right corner</li>
                            <li>Select "Create Account" or "Register"</li>
                            <li>Fill in your personal details including name, email, and password</li>
                            <li>Verify your email address through the confirmation link we send you</li>
                            <li>Complete your health profile for personalized recommendations</li>
                        </ol>
                        <p>Once registered, you'll have access to all MediAssist features and can save your health information securely.</p>
                    </div>
                </div>
            </div>

            <div class="faq-item" data-category="account">
                <div class="faq-question">
                    <span>How do I reset my password?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <p>If you've forgotten your password, follow these steps to reset it:</p>
                        <ol>
                            <li>Click on the "Login" button</li>
                            <li>Select "Forgot Password" or "Reset Password"</li>
                            <li>Enter the email address associated with your account</li>
                            <li>Check your email for a password reset link</li>
                            <li>Click the link and follow the instructions to create a new password</li>
                        </ol>
                        <p>For security reasons, password reset links expire after 24 hours. If you don't receive an email within a few minutes, please check your spam folder.</p>
                    </div>
                </div>
            </div>

            <!-- Symptom Checker FAQs -->
            <div class="faq-item" data-category="symptom">
                <div class="faq-question">
                    <span>How accurate is the Symptom Checker?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <p>Our Symptom Checker uses advanced algorithms and medical databases to provide possible explanations for your symptoms. While it's designed to be as accurate as possible, it's important to understand:</p>
                        <ul>
                            <li>The tool provides possible causes, not definitive diagnoses</li>
                            <li>Results are based on the information you provide</li>
                            <li>The Symptom Checker is regularly updated with the latest medical information</li>
                            <li>It should not replace professional medical advice</li>
                        </ul>
                        <p>Always consult with a healthcare professional for proper diagnosis and treatment. Our tool is meant to be informative and guide you in seeking appropriate medical care.</p>
                    </div>
                </div>
            </div>

            <div class="faq-item" data-category="symptom">
                <div class="faq-question">
                    <span>Is my health data secure when using the Symptom Checker?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <p>Yes, we take data security very seriously. All information you enter into the Symptom Checker is:</p>
                        <ul>
                            <li>Encrypted using industry-standard protocols</li>
                            <li>Stored securely in compliance with healthcare privacy regulations</li>
                            <li>Never shared with third parties without your explicit consent</li>
                            <li>Accessible only to you and authorized healthcare providers you approve</li>
                        </ul>
                        <p>You can learn more about our data protection practices in our <a href="privacy.php">Privacy Policy</a>.</p>
                    </div>
                </div>
            </div>

            <!-- Appointments FAQs -->
            <div class="faq-item" data-category="appointments">
                <div class="faq-question">
                    <span>How do I book an appointment with a doctor?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <p>Booking an appointment through MediAssist is straightforward:</p>
                        <ol>
                            <li>Navigate to the "Appointments" section</li>
                            <li>Select your preferred healthcare specialty</li>
                            <li>Choose a healthcare provider from the available options</li>
                            <li>Select an available date and time slot</li>
                            <li>Confirm your appointment details</li>
                            <li>You'll receive a confirmation email with appointment details</li>
                        </ol>
                        <p>You can manage all your appointments, including rescheduling or cancellation, from your account dashboard.</p>
                    </div>
                </div>
            </div>

            <div class="faq-item" data-category="appointments">
                <div class="faq-question">
                    <span>Can I cancel or reschedule my appointment?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <p>Yes, you can cancel or reschedule appointments through your MediAssist account:</p>
                        <ol>
                            <li>Log in to your account</li>
                            <li>Go to "My Appointments" in your dashboard</li>
                            <li>Find the appointment you wish to modify</li>
                            <li>Click "Reschedule" or "Cancel"</li>
                            <li>Follow the prompts to complete your request</li>
                        </ol>
                        <p>Please note that some healthcare providers have specific cancellation policies. We recommend rescheduling or canceling at least 24 hours in advance to avoid any potential cancellation fees.</p>
                    </div>
                </div>
            </div>

            <!-- Diet Plans FAQs -->
            <div class="faq-item" data-category="diet">
                <div class="faq-question">
                    <span>How are diet plans personalized?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <p>Our diet plans are personalized based on several factors:</p>
                        <ul>
                            <li>Your health profile information (age, gender, weight, height)</li>
                            <li>Health goals (weight loss, muscle gain, maintenance, etc.)</li>
                            <li>Dietary preferences and restrictions</li>
                            <li>Medical conditions and allergies</li>
                            <li>Activity level and lifestyle</li>
                        </ul>
                        <p>Our nutrition algorithm creates a balanced meal plan that meets your caloric and nutritional needs while considering your preferences. You can further customize your plan by swapping meals or adjusting portion sizes.</p>
                    </div>
                </div>
            </div>

            <div class="faq-item" data-category="diet">
                <div class="faq-question">
                    <span>Can I track my progress with the diet plans?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <p>Yes, MediAssist provides comprehensive progress tracking for your diet plans:</p>
                        <ul>
                            <li>Daily food logging with nutritional breakdown</li>
                            <li>Weight and measurement tracking</li>
                            <li>Visual progress charts and graphs</li>
                            <li>Weekly and monthly progress reports</li>
                            <li>Achievement badges for reaching milestones</li>
                        </ul>
                        <p>You can access your progress data anytime from your dashboard, and the system will provide insights and recommendations based on your results.</p>
                    </div>
                </div>
            </div>

            <!-- Privacy & Security FAQs -->
            <div class="faq-item" data-category="privacy">
                <div class="faq-question">
                    <span>How is my personal health information protected?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <p>We implement multiple layers of security to protect your personal health information:</p>
                        <ul>
                            <li>End-to-end encryption for all data transmission</li>
                            <li>Secure, encrypted database storage</li>
                            <li>Regular security audits and penetration testing</li>
                            <li>Strict access controls and authentication protocols</li>
                            <li>Compliance with healthcare data protection regulations</li>
                        </ul>
                        <p>We never share your personal health information with third parties without your explicit consent, except as required by law. For more details, please review our <a href="privacy.php">Privacy Policy</a>.</p>
                    </div>
                </div>
            </div>

            <div class="faq-item" data-category="privacy">
                <div class="faq-question">
                    <span>Can I delete my account and all my data?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <div class="faq-answer-content">
                        <p>Yes, you have complete control over your account and data:</p>
                        <ol>
                            <li>Log in to your account</li>
                            <li>Go to "Account Settings"</li>
                            <li>Select "Privacy & Data"</li>
                            <li>Choose "Delete My Account"</li>
                            <li>Follow the verification steps to confirm deletion</li>
                        </ol>
                        <p>When you delete your account, all your personal information and health data will be permanently removed from our systems within 30 days, in accordance with data protection regulations. Some anonymized statistical data may be retained for research purposes, but this cannot be traced back to you.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="faq-contact">
            <h3>Still have questions?</h3>
            <p>If you couldn't find the answer you were looking for, our support team is here to help. Contact us directly and we'll get back to you as soon as possible.</p>
            <a href="contact.php" class="btn">Contact Support</a>
        </div>
    </div>
</section>

<!-- Enhanced Footer -->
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
    // Enhanced mobile menu functionality
    document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
        const nav = document.querySelector('nav');
        
        if (nav.style.display === 'block') {
            nav.style.display = 'none';
        } else {
            nav.style.display = 'block';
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
        }
    });

    // FAQ functionality
    document.querySelectorAll('.faq-question').forEach(question => {
        question.addEventListener('click', () => {
            const faqItem = question.parentElement;
            const isActive = faqItem.classList.contains('active');
            
            // Close all FAQ items
            document.querySelectorAll('.faq-item').forEach(item => {
                item.classList.remove('active');
                const answer = item.querySelector('.faq-answer');
                answer.style.maxHeight = '0';
            });
            
            // If the clicked item wasn't active, open it
            if (!isActive) {
                faqItem.classList.add('active');
                const answer = faqItem.querySelector('.faq-answer');
                answer.style.maxHeight = answer.scrollHeight + 'px';
            }
        });
    });

    // Category filtering
    document.querySelectorAll('.faq-category').forEach(category => {
        category.addEventListener('click', () => {
            const selectedCategory = category.dataset.category;
            
            // Update active category
            document.querySelectorAll('.faq-category').forEach(cat => {
                cat.classList.remove('active');
            });
            category.classList.add('active');
            
            // Filter FAQ items
            document.querySelectorAll('.faq-item').forEach(item => {
                if (selectedCategory === 'all' || item.dataset.category === selectedCategory) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    });

    // Search functionality
    document.getElementById('faq-search-input').addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        
        document.querySelectorAll('.faq-item').forEach(item => {
            const question = item.querySelector('.faq-question').textContent.toLowerCase();
            const answer = item.querySelector('.faq-answer-content').textContent.toLowerCase();
            
            if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    });
</script>
</body>
</html>
