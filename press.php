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
    <title>Press & Media - MediAssist</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #667eea;
            --primary-dark: #5a67d8;
            --primary-light: #e6f3ff;
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary: #f093fb;
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --accent: #4facfe;
            --accent-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --success: #10b981;
            --success-light: #d1fae5;
            --warning: #f59e0b;
            --danger: #ef4444;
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
            --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-2xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            --radius-2xl: 1.5rem;
            --radius-full: 9999px;
            --transition-normal: 300ms ease-in-out;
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
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }


        .btn1 {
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

        .btn1:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn1 {
            background: var(--primary-gradient);
            color: var(--white);
        }

        .btn1-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }

        .btn1-outline:hover {
            background: var(--primary);
            color: var(--white);
        }

      
        /* Page Header */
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

        /* Main Content */
        .main-content {
            padding: 4rem 0;
        }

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

        .press-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }

        .press-item {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            padding: 2rem;
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
            position: relative;
            overflow: hidden;
        }

        .press-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }

        .press-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-2xl);
        }

        .press-date {
            color: var(--gray-500);
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }

        .press-title {
            color: var(--gray-900);
            font-weight: 700;
            font-size: 1.25rem;
            margin-bottom: 1rem;
            line-height: 1.4;
        }

        .press-excerpt {
            color: var(--gray-700);
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }

        .press-source {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .press-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition-normal);
        }

        .press-link:hover {
            color: var(--primary-dark);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }

        .stat-item {
            text-align: center;
            padding: 2rem;
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            transition: var(--transition-normal);
            border: 1px solid var(--gray-200);
        }

        .stat-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-2xl);
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--gray-600);
            font-weight: 500;
        }

        .contact-section {
            background: var(--gray-50);
            border-radius: var(--radius-xl);
            padding: 3rem;
            text-align: center;
            margin: 3rem 0;
        }

        .contact-section h3 {
            color: var(--gray-900);
            margin-bottom: 1rem;
            font-weight: 700;
            font-size: 1.5rem;
        }

        .contact-section p {
            color: var(--gray-600);
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        /* Footer */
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

        .footer-column h3 {
            margin-bottom: 1.5rem;
            color: var(--white);
            font-weight: 600;
            font-size: 1.2rem;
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
            border-top: 1px solid var(--gray-700);
            padding-top: 2rem;
            text-align: center;
            color: var(--gray-400);
            font-size: 0.9rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header-container {
                padding: 1rem;
            }

            nav {
                display: none;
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

            .card-body {
                padding: 2rem;
            }

            .press-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Press & Media</h1>
            <p>Latest news, updates, and media coverage about MediAssist</p>
        </div>
    </section>

    <!-- Main Content -->
    <section class="main-content">
        <div class="container">
            <div class="card">
                <div class="card-body">
                    <h2>
                        <i class="fas fa-chart-line" style="margin-right: 0.5rem; color: var(--primary);"></i>
                        Company Milestones
                    </h2>

                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-number">500K+</div>
                            <div class="stat-label">Active Users</div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-number">2M+</div>
                            <div class="stat-label">Symptom Checks</div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-number">50K+</div>
                            <div class="stat-label">Appointments Booked</div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-number">98%</div>
                            <div class="stat-label">User Satisfaction</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h2>
                        <i class="fas fa-newspaper" style="margin-right: 0.5rem; color: var(--primary);"></i>
                        Recent Press Coverage
                    </h2>

                    <div class="press-grid">
                        <div class="press-item">
                            <div class="press-date">December 15, 2024</div>
                            <h3 class="press-title">MediAssist Raises $50M Series B to Expand AI Healthcare Platform</h3>
                            <div class="press-source">TechCrunch</div>
                            <p class="press-excerpt">
                                Healthcare technology startup MediAssist announced today that it has raised $50 million in Series B funding to expand its AI-powered healthcare platform and reach more patients worldwide.
                            </p>
                            <a href="#" class="press-link">
                                Read Full Article <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>

                        <div class="press-item">
                            <div class="press-date">November 28, 2024</div>
                            <h3 class="press-title">How MediAssist is Revolutionizing Remote Healthcare</h3>
                            <div class="press-source">Forbes</div>
                            <p class="press-excerpt">
                                In an era where digital health solutions are becoming increasingly important, MediAssist stands out as a comprehensive platform that bridges the gap between patients and healthcare providers.
                            </p>
                            <a href="#" class="press-link">
                                Read Full Article <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>

                        <div class="press-item">
                            <div class="press-date">October 10, 2024</div>
                            <h3 class="press-title">MediAssist Named to Fast Company's Most Innovative Companies List</h3>
                            <div class="press-source">Fast Company</div>
                            <p class="press-excerpt">
                                MediAssist has been recognized for its innovative approach to healthcare technology, particularly its AI-powered symptom checker and comprehensive health management platform.
                            </p>
                            <a href="#" class="press-link">
                                Read Full Article <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>

                        <div class="press-item">
                            <div class="press-date">September 22, 2024</div>
                            <h3 class="press-title">The Future of Digital Health: An Interview with MediAssist's CEO</h3>
                            <div class="press-source">Healthcare IT News</div>
                            <p class="press-excerpt">
                                Our CEO discusses the vision behind MediAssist and how technology can make healthcare more accessible and effective for everyone.
                            </p>
                            <a href="#" class="press-link">
                                Read Full Article <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>

                        <div class="press-item">
                            <div class="press-date">August 15, 2024</div>
                            <h3 class="press-title">MediAssist Partners with Major Health Systems to Improve Patient Care</h3>
                            <div class="press-source">Modern Healthcare</div>
                            <p class="press-excerpt">
                                Strategic partnerships with leading health systems will help MediAssist expand its reach and provide better care coordination for patients across the country.
                            </p>
                            <a href="#" class="press-link">
                                Read Full Article <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>

                        <div class="press-item">
                            <div class="press-date">July 3, 2024</div>
                            <h3 class="press-title">AI in Healthcare: MediAssist's Breakthrough Technology</h3>
                            <div class="press-source">Wired</div>
                            <p class="press-excerpt">
                                An in-depth look at how MediAssist's artificial intelligence technology is helping patients better understand their symptoms and connect with appropriate care.
                            </p>
                            <a href="#" class="press-link">
                                Read Full Article <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h2>
                        <i class="fas fa-award" style="margin-right: 0.5rem; color: var(--primary);"></i>
                        Awards & Recognition
                    </h2>

                    <div style="display: grid; gap: 2rem; margin-top: 2rem;">
                        <div style="padding: 2rem; background: var(--gray-50); border-radius: var(--radius-lg); border-left: 4px solid var(--primary);">
                            <h3 style="color: var(--gray-900); margin-bottom: 0.5rem;">Healthcare Innovation Award 2024</h3>
                            <p style="color: var(--gray-600); margin-bottom: 0.5rem;">Digital Health Awards</p>
                            <p style="color: var(--gray-700);">Recognized for outstanding innovation in digital health technology and patient care improvement.</p>
                        </div>

                        <div style="padding: 2rem; background: var(--gray-50); border-radius: var(--radius-lg); border-left: 4px solid var(--secondary);">
                            <h3 style="color: var(--gray-900); margin-bottom: 0.5rem;">Best AI Healthcare Platform 2024</h3>
                            <p style="color: var(--gray-600); margin-bottom: 0.5rem;">AI Excellence Awards</p>
                            <p style="color: var(--gray-700);">Awarded for the most effective use of artificial intelligence in healthcare applications.</p>
                        </div>

                        <div style="padding: 2rem; background: var(--gray-50); border-radius: var(--radius-lg); border-left: 4px solid var(--accent);">
                            <h3 style="color: var(--gray-900); margin-bottom: 0.5rem;">Top 50 Startups to Watch 2024</h3>
                            <p style="color: var(--gray-600); margin-bottom: 0.5rem;">TechCrunch</p>
                            <p style="color: var(--gray-700);">Selected as one of the most promising healthcare technology startups of the year.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="contact-section">
                <h3>
                    <i class="fas fa-microphone" style="margin-right: 0.5rem; color: var(--primary);"></i>
                    Media Inquiries
                </h3>
                <p>
                    For press inquiries, interview requests, or media kit access, please contact our media relations team.
                </p>
                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <a href="mailto:press@mediassist.com" class="btn1">
                        <i class="fas fa-envelope" style="margin-right: 0.5rem;"></i>
                        press@mediassist.com
                    </a>

                </div>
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

    <script>
        // Mobile menu functionality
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
    </script>
</body>
</html>
