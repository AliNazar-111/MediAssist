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
    <title>Careers - MediAssist</title>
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
        
        .btn-success {
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            color: var(--white);
        }
        
        .btn-secondary {
            background: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }
        
        .btn-secondary:hover {
            background: var(--gray-200);
            color: var(--gray-800);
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

        .jobs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }

        .job-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            padding: 2rem;
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
            position: relative;
            overflow: hidden;
        }

        .job-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }

        .job-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-2xl);
        }

        .job-title {
            color: var(--gray-900);
            font-weight: 700;
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .job-department {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .job-location {
            color: var(--gray-600);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .job-description {
            color: var(--gray-700);
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }

        .job-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .job-tag {
            background: var(--primary-light);
            color: var(--primary);
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.875rem;
            font-weight: 500;
        }

        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }

        .benefit-item {
            text-align: center;
            padding: 2rem;
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            transition: var(--transition-normal);
            border: 1px solid var(--gray-200);
        }

        .benefit-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-2xl);
        }

        .benefit-icon {
            width: 80px;
            height: 80px;
            background: var(--primary-gradient);
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: var(--white);
            font-size: 2rem;
        }

        .benefit-item h3 {
            color: var(--gray-900);
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .benefit-item p {
            color: var(--gray-600);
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

            .jobs-grid {
                grid-template-columns: 1fr;
            }

            .benefits-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>


    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Join Our Team</h1>
            <p>Help us revolutionize healthcare technology and make a difference in people's lives</p>
        </div>
    </section>

    <!-- Main Content -->
    <section class="main-content">
        <div class="container">
            <div class="card">
                <div class="card-body">
                    <h2>
                        <i class="fas fa-rocket" style="margin-right: 0.5rem; color: var(--primary);"></i>
                        Why Work at MediAssist?
                    </h2>
                    <p style="color: var(--gray-700); font-size: 1.1rem; line-height: 1.7; margin-bottom: 2rem;">
                        At MediAssist, we're building the future of healthcare technology. Join a passionate team of innovators, healthcare professionals, and technologists who are committed to making healthcare more accessible and effective for everyone.
                    </p>

                    <div class="benefits-grid">
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-heart"></i>
                            </div>
                            <h3>Health & Wellness</h3>
                            <p>Comprehensive health insurance, mental health support, and wellness programs</p>
                        </div>

                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <h3>Work-Life Balance</h3>
                            <p>Flexible working hours, remote work options, and unlimited PTO</p>
                        </div>

                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <h3>Learning & Growth</h3>
                            <p>Professional development budget, conference attendance, and skill training</p>
                        </div>

                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <h3>Great Team</h3>
                            <p>Collaborative culture, team events, and supportive work environment</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h2>
                        <i class="fas fa-briefcase" style="margin-right: 0.5rem; color: var(--primary);"></i>
                        Open Positions
                    </h2>

                    <div class="jobs-grid">
                        <div class="job-card">
                            <h3 class="job-title">Senior Frontend Developer</h3>
                            <div class="job-department">Engineering</div>
                            <div class="job-location">
                                <i class="fas fa-map-marker-alt"></i>
                                Remote / San Francisco, CA
                            </div>
                            <p class="job-description">
                                Join our frontend team to build intuitive and responsive user interfaces for our healthcare platform using React, TypeScript, and modern web technologies.
                            </p>
                            <div class="job-tags">
                                <span class="job-tag">React</span>
                                <span class="job-tag">TypeScript</span>
                                <span class="job-tag">Next.js</span>
                                <span class="job-tag">Full-time</span>
                            </div>
                            <a href="#" class="btn">Apply Now</a>
                        </div>

                        <div class="job-card">
                            <h3 class="job-title">Healthcare Data Scientist</h3>
                            <div class="job-department">Data Science</div>
                            <div class="job-location">
                                <i class="fas fa-map-marker-alt"></i>
                                Boston, MA / Remote
                            </div>
                            <p class="job-description">
                                Analyze healthcare data to improve our AI-powered symptom checker and develop insights that enhance patient outcomes and healthcare delivery.
                            </p>
                            <div class="job-tags">
                                <span class="job-tag">Python</span>
                                <span class="job-tag">Machine Learning</span>
                                <span class="job-tag">Healthcare</span>
                                <span class="job-tag">Full-time</span>
                            </div>
                            <a href="#" class="btn">Apply Now</a>
                        </div>

                        <div class="job-card">
                            <h3 class="job-title">Product Manager</h3>
                            <div class="job-department">Product</div>
                            <div class="job-location">
                                <i class="fas fa-map-marker-alt"></i>
                                New York, NY / Remote
                            </div>
                            <p class="job-description">
                                Lead product strategy and development for our healthcare platform, working closely with engineering, design, and clinical teams.
                            </p>
                            <div class="job-tags">
                                <span class="job-tag">Product Strategy</span>
                                <span class="job-tag">Healthcare</span>
                                <span class="job-tag">Agile</span>
                                <span class="job-tag">Full-time</span>
                            </div>
                            <a href="#" class="btn">Apply Now</a>
                        </div>

                        <div class="job-card">
                            <h3 class="job-title">Clinical Content Specialist</h3>
                            <div class="job-department">Clinical</div>
                            <div class="job-location">
                                <i class="fas fa-map-marker-alt"></i>
                                Remote
                            </div>
                            <p class="job-description">
                                Review and curate medical content, ensure clinical accuracy, and collaborate with our medical advisory board to maintain high-quality healthcare information.
                            </p>
                            <div class="job-tags">
                                <span class="job-tag">Medical Writing</span>
                                <span class="job-tag">Clinical Research</span>
                                <span class="job-tag">Healthcare</span>
                                <span class="job-tag">Full-time</span>
                            </div>
                            <a href="#" class="btn">Apply Now</a>
                        </div>

                        <div class="job-card">
                            <h3 class="job-title">DevOps Engineer</h3>
                            <div class="job-department">Engineering</div>
                            <div class="job-location">
                                <i class="fas fa-map-marker-alt"></i>
                                Seattle, WA / Remote
                            </div>
                            <p class="job-description">
                                Build and maintain our cloud infrastructure, implement CI/CD pipelines, and ensure the security and scalability of our healthcare platform.
                            </p>
                            <div class="job-tags">
                                <span class="job-tag">AWS</span>
                                <span class="job-tag">Docker</span>
                                <span class="job-tag">Kubernetes</span>
                                <span class="job-tag">Full-time</span>
                            </div>
                            <a href="#" class="btn">Apply Now</a>
                        </div>

                        <div class="job-card">
                            <h3 class="job-title">UX/UI Designer</h3>
                            <div class="job-department">Design</div>
                            <div class="job-location">
                                <i class="fas fa-map-marker-alt"></i>
                                Los Angeles, CA / Remote
                            </div>
                            <p class="job-description">
                                Design intuitive and accessible user experiences for our healthcare platform, focusing on user research, prototyping, and visual design.
                            </p>
                            <div class="job-tags">
                                <span class="job-tag">Figma</span>
                                <span class="job-tag">User Research</span>
                                <span class="job-tag">Prototyping</span>
                                <span class="job-tag">Full-time</span>
                            </div>
                            <a href="#" class="btn">Apply Now</a>
                        </div>
                    </div>

                    <div style="text-align: center; margin-top: 3rem;">
                        <p style="color: var(--gray-600); margin-bottom: 1.5rem;">
                            Don't see a position that fits? We're always looking for talented individuals.
                        </p>
                        <a href="contact.php" class="btn">
                            <i class="fas fa-envelope" style="margin-right: 0.5rem;"></i>
                            Send Us Your Resume
                        </a>
                    </div>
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
