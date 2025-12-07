<?php
session_start();
require_once 'header.php';
// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - MediAssist</title>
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

      

        /* Enhanced Page Header */
        .page-header {
            background: var(--primary-gradient);
            color: var(--white);
            padding: 8rem 0 4rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            margin-top: 40px;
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

        /* Enhanced Card Styles */
        .card {
            background: var(--white);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-2xl);
            margin-bottom: 2rem;
            overflow: hidden;
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-2xl);
        }

        .card-header {
            padding: 2rem;
            border-bottom: 1px solid var(--gray-200);
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
        }

        .card-header h2 {
            color: var(--gray-900);
            margin-bottom: 0.5rem;
            font-weight: 700;
            font-size: 1.75rem;
        }

        .card-body {
            padding: 3rem;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
        }

        .card-body h2 {
            color: var(--gray-900);
            margin-bottom: 1.5rem;
            font-weight: 700;
            font-size: 2rem;
            position: relative;
        }

        .card-body h2::after {
            content: '';
            position: absolute;
            bottom: -0.5rem;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--primary-gradient);
            border-radius: var(--radius-full);
        }

        .card-body h3 {
            color: var(--gray-800);
            margin: 2rem 0 1rem;
            font-weight: 600;
            font-size: 1.25rem;
        }

        .card-body p {
            margin-bottom: 1rem;
            line-height: 1.7;
            color: var(--gray-700);
            font-size: 1.05rem;
        }

        .card-body ul {
            margin: 1rem 0;
            padding-left: 0;
            list-style: none;
        }

        .card-body li {
            margin-bottom: 0.75rem;
            padding-left: 2rem;
            position: relative;
            color: var(--gray-700);
            line-height: 1.6;
        }

        .card-body li::before {
            content: '✓';
            position: absolute;
            left: 0;
            top: 0;
            color: var(--success);
            font-weight: bold;
            font-size: 1.1rem;
        }

        .card-body a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition-normal);
        }

        .card-body a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* Enhanced Values Grid */
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .value-item {
            text-align: center;
            padding: 2.5rem 2rem;
            border-radius: var(--radius-2xl);
            background: var(--white);
            box-shadow: var(--shadow-lg);
            transition: var(--transition-normal);
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }

        .value-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }
        
        .value-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-2xl);
        }
        
        .value-item h3 {
            color: var(--gray-900);
            margin-bottom: 1rem;
            font-weight: 700;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .value-item i {
            font-size: 2rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 2px 4px rgba(102, 126, 234, 0.3));
        }

        .value-item p {
            color: var(--gray-600);
            line-height: 1.6;
            font-size: 1rem;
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
            
            .card-body {
                padding: 2rem;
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

            .card-body {
                padding: 1.5rem;
            }

            .values-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .value-item {
                padding: 2rem 1.5rem;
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
        }

        /* Enhanced Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card {
            animation: fadeInUp 0.6s ease-out;
        }

        .value-item {
            animation: fadeInUp 0.6s ease-out;
        }

        .value-item:nth-child(1) { animation-delay: 0.1s; }
        .value-item:nth-child(2) { animation-delay: 0.2s; }
        .value-item:nth-child(3) { animation-delay: 0.3s; }
        .value-item:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <!-- Enhanced Header -->


    <!-- Enhanced Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>About MediAssist</h1>
            <p>Empowering healthier lives through innovative healthcare technology</p>
        </div>
    </section>

    <!-- Enhanced Main Content -->
    <section class="container">
        <div class="card">
            <div class="card-body">
                <h2>
                    <i class="fas fa-bullseye" style="margin-right: 0.5rem; color: var(--primary);"></i>
                    Our Mission
                </h2>
                <p>At MediAssist, we believe that everyone deserves access to quality healthcare information and tools. Our mission is to bridge the gap between patients and healthcare providers by offering innovative digital solutions that make health management easier, more accessible, and more effective.</p>
                
                <h2>
                    <i class="fas fa-cogs" style="margin-right: 0.5rem; color: var(--primary);"></i>
                    What We Do
                </h2>
                <p>MediAssist is a comprehensive healthcare platform that provides:</p>
                <ul>
                    <li><strong>Symptom Checking:</strong> AI-powered symptom analysis to help you understand your health concerns</li>
                    <li><strong>Appointment Booking:</strong> Easy scheduling with healthcare providers in your area</li>
                    <li><strong>Diet Planning:</strong> Personalized nutrition plans tailored to your health goals</li>
                    <li><strong>Diet Tracking:</strong> Tools to monitor your meals and track your progress</li>
                    <li><strong>Health Articles:</strong> Evidence-based health information and wellness tips</li>
                    <li><strong>Medicine Tracking:</strong> Medication reminders and management tools</li>
                </ul>
                
                <h2>
                    <i class="fas fa-book-open" style="margin-right: 0.5rem; color: var(--primary);"></i>
                    Our Story
                </h2>
                <p>Founded in 2023, MediAssist was born from the vision of making healthcare more accessible and user-friendly. Our team of healthcare professionals, software engineers, and designers came together with a shared goal: to create a platform that empowers individuals to take control of their health journey.</p>
                
                <h2>
                    <i class="fas fa-gem" style="margin-right: 0.5rem; color: var(--primary);"></i>
                    Our Values
                </h2>
                <div class="values-grid">
                    <div class="value-item">
                        <h3><i class="fas fa-heart"></i> Patient-Centered</h3>
                        <p>We put patients first in everything we do, ensuring our solutions meet real healthcare needs and improve patient outcomes.</p>
                    </div>
                    <div class="value-item">
                        <h3><i class="fas fa-shield-alt"></i> Privacy & Security</h3>
                        <p>Your health data is protected with the highest standards of security and privacy, ensuring complete confidentiality.</p>
                    </div>
                    <div class="value-item">
                        <h3><i class="fas fa-lightbulb"></i> Innovation</h3>
                        <p>We continuously innovate to bring you the latest in healthcare technology and evidence-based solutions.</p>
                    </div>
                    <div class="value-item">
                        <h3><i class="fas fa-users"></i> Accessibility</h3>
                        <p>Healthcare should be accessible to everyone, regardless of location, background, or technical expertise.</p>
                    </div>
                </div>
                
                <h2>
                    <i class="fas fa-user-md" style="margin-right: 0.5rem; color: var(--primary);"></i>
                    Our Team
                </h2>
                <p>Our diverse team includes licensed healthcare professionals, certified nutritionists, experienced software developers, and user experience designers. Together, we work to ensure that MediAssist provides accurate, reliable, and user-friendly healthcare solutions that make a real difference in people's lives.</p>
                
                <h2>
                    <i class="fas fa-envelope" style="margin-right: 0.5rem; color: var(--primary);"></i>
                    Contact Us
                </h2>
                <p>Have questions or feedback? We'd love to hear from you. Visit our <a href="contact.php">Contact page</a> to get in touch with our team, or reach out to us directly for support and inquiries.</p>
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
        document.querySelector('.mobile-menu-btn1').addEventListener('click', function() {
             const nav = document.querySelector('header nav');

    if (menuBtn && nav) {
        menuBtn.addEventListener('click', function () {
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
                nav.style.boxShadow = '0 4px 10px rgba(0, 0, 0, 0.1)';
                nav.style.zIndex = '999';
                nav.style.borderRadius = '0 0 10px 10px';
            }
        });
    }
        });

        // Add smooth scrolling for better UX
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add intersection observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all cards and value items
        document.querySelectorAll('.card, .value-item').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>