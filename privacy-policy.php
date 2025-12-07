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
    <title>Privacy Policy - MediAssist</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --primary-light: #3b82f6;
            --primary-lighter: #dbeafe;
            --secondary: #10b981;
            --success: #059669;
            --success-light: #d1fae5;
            --warning: #f59e0b;
            --danger: #dc2626;
            --dark: #1f2937;
            --gray: #6b7280;
            --gray-light: #9ca3af;
            --gray-lighter: #e5e7eb;
            --light: #f9fafb;
            --white: #ffffff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: var(--dark);
            background-color: var(--light);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header Styles */
        header {
            background-color: var(--white);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .logo-icon {
            margin-right: 0.5rem;
            font-size: 1.8rem;
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 2rem;
        }

        nav a {
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
            transition: color 0.3s;
        }

        nav a:hover,
        nav a.active {
            color: var(--primary);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .btn {
            background-color: var(--primary);
            color: var(--white);
            padding: 0.5rem 1.5rem;
            border: none;
            border-radius: 0.5rem;
            text-decoration: none;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s;
            display: inline-block;
        }

        .btn:hover {
            background-color: var(--primary-dark);
        }

        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-outline:hover {
            background-color: var(--primary);
            color: var(--white);
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: var(--white);
            padding: 4rem 0;
            text-align: center;
        }

        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .page-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        /* Card Styles */
        .card {
            background-color: var(--white);
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
        }

        .card-body {
            padding: 2rem;
        }

        .card-body h2 {
            color: var(--dark);
            margin-bottom: 1.5rem;
            border-bottom: 2px solid var(--primary);
            padding-bottom: 0.5rem;
        }

        .card-body h3 {
            color: var(--dark);
            margin: 2rem 0 1rem;
        }

        .card-body p {
            margin-bottom: 1rem;
            line-height: 1.7;
        }

        .card-body ul {
            margin: 1rem 0;
            padding-left: 2rem;
        }

        .card-body li {
            margin-bottom: 0.5rem;
        }

        .last-updated {
            background-color: var(--primary-lighter);
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 2rem;
            text-align: center;
            color: var(--primary);
            font-weight: 500;
        }

        /* Footer Styles */
        footer {
            background-color: var(--dark);
            color: var(--white);
            padding: 3rem 0 1rem;
            margin-top: 4rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3 {
            margin-bottom: 1rem;
            color: var(--primary-light);
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.5rem;
        }

        .footer-section ul li a {
            color: var(--gray-light);
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-section ul li a:hover {
            color: var(--white);
        }

        .footer-bottom {
            border-top: 1px solid var(--gray);
            padding-top: 1rem;
            text-align: center;
            color: var(--gray-light);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header-container {
                flex-wrap: wrap;
            }

            nav {
                display: none;
                width: 100%;
                order: 3;
            }

            .mobile-menu-btn {
                display: block;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .page-header p {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <a href="index.php" class="logo">
                <span class="logo-icon">&#x1F48A;</span> MediAssist
            </a>
            
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="symptom-checker.php">Symptom Checker</a></li>
                    <li><a href="appointments.php">Appointments</a></li>
                    <li><a href="diet-plan.php">Diet Plans</a></li>
                    <li><a href="diet-tracking.php">Diet Tracking</a></li>
                    <li><a href="health-articles.php">Health Articles</a></li>
                </ul>
            </nav>
            
            <?php if ($isLoggedIn): ?>
                <div class="user-menu">
                    <span>Welcome, <?php echo htmlspecialchars($userName); ?></span>
                    <a href="logout.php" class="btn btn-outline">Logout</a>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn">Login</a>
            <?php endif; ?>
            
            <button class="mobile-menu-btn">☰</button>
        </div>
    </header>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Privacy Policy</h1>
            <p>How we collect, use, and protect your personal information</p>
        </div>
    </section>

    <!-- Main Content -->
    <section class="container">
        <div class="last-updated">
            Last updated: January 1, 2024
        </div>
        
        <div class="card">
            <div class="card-body">
                <h2>Introduction</h2>
                <p>At MediAssist, we are committed to protecting your privacy and ensuring the security of your personal information. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our healthcare platform and services.</p>
                
                <h2>Information We Collect</h2>
                
                <h3>Personal Information</h3>
                <p>We may collect the following types of personal information:</p>
                <ul>
                    <li>Name, email address, and contact information</li>
                    <li>Date of birth and demographic information</li>
                    <li>Health information and medical history</li>
                    <li>Symptom data and health assessments</li>
                    <li>Appointment and consultation records</li>
                    <li>Payment and billing information</li>
                </ul>
                
                <h3>Technical Information</h3>
                <p>We automatically collect certain technical information, including:</p>
                <ul>
                    <li>IP address and device information</li>
                    <li>Browser type and version</li>
                    <li>Usage patterns and preferences</li>
                    <li>Cookies and similar tracking technologies</li>
                </ul>
                
                <h2>How We Use Your Information</h2>
                <p>We use your information for the following purposes:</p>
                <ul>
                    <li>Providing healthcare services and support</li>
                    <li>Processing appointments and consultations</li>
                    <li>Personalizing your healthcare experience</li>
                    <li>Improving our services and platform</li>
                    <li>Communicating with you about your health</li>
                    <li>Ensuring platform security and preventing fraud</li>
                    <li>Complying with legal and regulatory requirements</li>
                </ul>
                
                <h2>Information Sharing and Disclosure</h2>
                <p>We may share your information in the following circumstances:</p>
                <ul>
                    <li><strong>Healthcare Providers:</strong> With your consent, we share relevant health information with your chosen healthcare providers</li>
                    <li><strong>Service Providers:</strong> With trusted third-party service providers who assist in operating our platform</li>
                    <li><strong>Legal Requirements:</strong> When required by law or to protect our rights and safety</li>
                    <li><strong>Emergency Situations:</strong> To prevent serious harm to your health or safety</li>
                </ul>
                
                <h2>Data Security</h2>
                <p>We implement robust security measures to protect your information:</p>
                <ul>
                    <li>End-to-end encryption for sensitive health data</li>
                    <li>Secure data storage and transmission protocols</li>
                    <li>Regular security audits and assessments</li>
                    <li>Access controls and authentication measures</li>
                    <li>Employee training on data protection</li>
                </ul>
                
                <h2>Your Rights and Choices</h2>
                <p>You have the following rights regarding your personal information:</p>
                <ul>
                    <li>Access and review your personal information</li>
                    <li>Request corrections to inaccurate information</li>
                    <li>Delete your account and associated data</li>
                    <li>Opt-out of marketing communications</li>
                    <li>Request data portability</li>
                    <li>Withdraw consent for data processing</li>
                </ul>
                
                <h2>Cookies and Tracking</h2>
                <p>We use cookies and similar technologies to:</p>
                <ul>
                    <li>Remember your preferences and settings</li>
                    <li>Analyze platform usage and performance</li>
                    <li>Provide personalized content and recommendations</li>
                    <li>Ensure platform security and functionality</li>
                </ul>
                <p>You can control cookie settings through your browser preferences.</p>
                
                <h2>Children's Privacy</h2>
                <p>Our services are not intended for children under 13 years of age. We do not knowingly collect personal information from children under 13. If you believe we have collected information from a child under 13, please contact us immediately.</p>
                
                <h2>International Data Transfers</h2>
                <p>Your information may be transferred to and processed in countries other than your own. We ensure appropriate safeguards are in place to protect your information during international transfers.</p>
                
                <h2>Changes to This Policy</h2>
                <p>We may update this Privacy Policy from time to time. We will notify you of any material changes by posting the updated policy on our platform and updating the "Last updated" date.</p>
                
                <h2>Contact Us</h2>
                <p>If you have questions about this Privacy Policy or our data practices, please contact us:</p>
                <ul>
                    <li>Email: privacy@mediassist.com</li>
                    <li>Phone: +1 (555) 123-4567</li>
                    <li>Address: 123 Healthcare Ave, Medical District, New York, NY 10001</li>
                </ul>
            </div>
        </div>
    </section>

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
</body>
</html>
