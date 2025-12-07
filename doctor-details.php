<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? '';

// Get doctor ID from query string
$doctorId = $_GET['id'] ?? 0;
$doctorId = intval($doctorId);

if ($doctorId <= 0) {
    echo "Invalid doctor ID.";
    exit;
}

// Fetch doctor details
// Fetch extended details
try {
    $stmt = $conn->prepare("SELECT d.*, dd.clinic_name, dd.address, dd.city, dd.timings, dd.experience_years, dd.services, dd.social_links
                            FROM doctors d
                            LEFT JOIN doctor_details dd ON d.id = dd.doctor_id
                            WHERE d.id = ? AND d.is_active = 1");
    $stmt->execute([$doctorId]);
    $doctor = $stmt->fetch();

    if (!$doctor) {
        echo "Doctor not found.";
        exit;
    }

    $socialLinks = json_decode($doctor['social_links'], true);
} catch(PDOException $e) {
    echo "Error fetching doctor details: " . $e->getMessage();
    exit;
}


// Basic HTML structure (you can expand this)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Details - MediAssist</title>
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
            box-shadow:  0 1px 3px 0 rgba(44, 41, 41, 0.4), 0 1px 2px 0 rgba(53, 52, 52, 0.06);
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
            padding: 10px 0;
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
            margin-left: <?= $marginLeft ?>;

        }
        
        nav ul li a {
            
            text-decoration: none;
            color: var(--gray-700);
            font-weight: 500;
            font-size: 0.95rem;
            padding: 0.5rem 0.8rem;
            border-radius: var(--radius-lg);
            transition: var(--transition-normal);
            position: relative;
        }
        
        nav ul li a:hover {
            color: var(--primary);
            background: var(--primary-light);
            transform: translateY(-1px);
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
        
        .btn1::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: var(--transition-normal);
        }
        
        .btn1:hover::before {
            left: 100%;
        }
        
        .btn1:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .btn1-primary {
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
        .btn1-outline-login {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            margin-right: 20px;
        }
        
        .btn1-outline-login:hover {
            background: var(--primary);
            color: var(--white);
        }
        
       
        
        .mobile-menu-btn1 {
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
        
        .mobile-menu-btn1:hover {
            background: var(--gray-100);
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

        .btn-secondary {
            background: var(--gray-200);
            color: var(--gray-700);
        }

        .btn-secondary:hover {
            background: var(--gray-300);
            color: var(--gray-800);
        }

        .btn-success {
            background: var(--success);
            color: var(--white);
        }

        .btn-danger {
            background: var(--danger);
            color: var(--white);
        }

        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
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
            margin-top: 30px;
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

         footer {
                background: var(--gray-900);
                color: var(--white);
                padding: 4rem 0 2rem;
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
            
            padding: 2rem 0;
        }

        /* Responsive Design */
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

            .page-header h1 {
                font-size: 2.5rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 1rem;
            }

            .page-header h1 {
                font-size: 2rem;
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
                    <li><a href="symptom-checker.php">Symptom Checker</a></li>
                    <li><a href="book-appointment.php">Appointments</a></li>
                    <li><a href="health-articles.php">Health Articles</a></li>
                    <li><a href="chatbot.php">Chat</a></li>
                    <li><a href="diet-plan.php">Diet Plan</a></li>
                </ul>
            </nav>
            
            <?php if ($isLoggedIn): ?>
            <div class="user-menu">
                <span>Welcome, <?php echo htmlspecialchars($userName); ?></span>
                <a href="logout.php" class="btn1 btn1-outline-login">Logout</a>
            </div>
            <?php else: ?>
            <a href="login.php" class="btn1 btn-outline-login">Login</a>
            <?php endif; ?>
            
            <button class="mobile-menu-btn1">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>


    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1>Doctor Details</h1>
            <p>View detailed information about our healthcare professionals</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="main-content">
           <h2> <?= htmlspecialchars($doctor['name']) ?></h2>
    <p><strong>Specialty:</strong> <?= htmlspecialchars($doctor['specialty']) ?></p>
    <p><strong>Qualification:</strong> <?= htmlspecialchars($doctor['qualification']) ?></p>
    <p><strong>Experience:</strong> <?= intval($doctor['experience_years']) ?> years</p>
    <p><strong>Bio:</strong> <?= htmlspecialchars($doctor['bio']) ?></p>
    
    <hr>

    <h4>Clinic Information</h4>
    <p><strong>Clinic Name:</strong> <?= htmlspecialchars($doctor['clinic_name']) ?></p>
    <p><strong>City:</strong> <?= htmlspecialchars($doctor['city']) ?></p>
    <p><strong>Address:</strong> <?= htmlspecialchars($doctor['address']) ?></p>
    <p><strong>Timings:</strong> <?= htmlspecialchars($doctor['timings']) ?></p>

    <h4>Services</h4>
    <p><?= nl2br(htmlspecialchars($doctor['services'])) ?></p>

    <h4>Contact</h4>
    <p><strong>Phone:</strong> <?= htmlspecialchars($doctor['phone']) ?></p>
    <?php if (!empty($socialLinks['whatsapp'])): ?>
       <p><strong>WhatsApp:</strong> 
    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $socialLinks['whatsapp']) ?>" 
       target="_blank" 
       style="color: inherit; text-decoration: none;">
       <?= $socialLinks['whatsapp'] ?>
    </a>
</p>

    <?php endif; ?>

        </div>
    </div>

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

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Global variables
        let currentSection = 'book-appointment';
        let selectedDoctor = null;
        let selectedRating = 0;
        let appointments = [];

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            setupEventListeners();
            setupDatePicker();
            loadDoctors();
            loadUserAppointments();
        });

        // Setup event listeners
        function setupEventListeners() {
            // Navigation
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    switchSection(this.dataset.section);
                });
            });

            // Search and filter
            document.getElementById('search-doctors').addEventListener('click', loadDoctors);
            document.getElementById('doctor-search').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    loadDoctors();
                }
            });
            document.getElementById('specialty-filter').addEventListener('change', loadDoctors);

            // Appointment form
            document.getElementById('appointment-date').addEventListener('change', loadTimeSlots);
            document.getElementById('booking-form').addEventListener('submit', bookAppointment);
            document.getElementById('cancel-booking').addEventListener('click', cancelBooking);

            // Modals
            document.getElementById('close-doctor-modal').addEventListener('click', closeDoctorModal);
            document.getElementById('close-review-modal').addEventListener('click', closeReviewModal);

            // Review form
            document.getElementById('review-form').addEventListener('submit', submitReview);
            document.getElementById('cancel-review').addEventListener('click', closeReviewModal);

            // Rating stars
            document.querySelectorAll('.rating-star').forEach(star => {
                star.addEventListener('click', function() {
                    selectRating(parseInt(this.dataset.rating));
                });
                star.addEventListener('mouseover', function() {
                    highlightStars(parseInt(this.dataset.rating));
                });
            });
            document.getElementById('rating-stars').addEventListener('mouseleave', function() {
                highlightStars(selectedRating);
            });

            // Refresh appointments
            document.getElementById('refresh-appointments').addEventListener('click', loadUserAppointments);

            // Mobile menu
            document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
                const nav = document.querySelector('nav');
                nav.style.display = nav.style.display === 'block' ? 'none' : 'block';
            });

            // Close modals when clicking outside
            window.addEventListener('click', function(e) {
                if (e.target.classList.contains('modal')) {
                    e.target.style.display = 'none';
                }
            });
        }

        // Setup date picker
        function setupDatePicker() {
            flatpickr("#appointment-date", {
                minDate: "today",
                maxDate: new Date().fp_incr(90), // 90 days from today
                disable: [
                    function(date) {
                        // Disable Sundays (0 = Sunday)
                        return date.getDay() === 0;
                    }
                ],
                dateFormat: "Y-m-d"
            });
        }

        // Switch section
        function switchSection(sectionId) {
            // Update navigation
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.toggle('active', link.dataset.section === sectionId);
            });

            // Update content
            document.querySelectorAll('.section').forEach(section => {
                section.classList.toggle('active', section.id === sectionId);
            });

            currentSection = sectionId;

            // Load section-specific data
            if (sectionId === 'my-appointments') {
                loadUserAppointments();
            } else if (sectionId === 'appointment-history') {
                loadAppointmentHistory();
            }
        }

        // Load doctors
        function loadDoctors() {
            const grid = document.getElementById('doctors-grid');
            grid.innerHTML = '<div class="loading"><div class="spinner"></div></div>';

            const formData = new FormData();
            formData.append('action', 'get_doctors');
            formData.append('specialty', document.getElementById('specialty-filter').value);
            formData.append('search', document.getElementById('doctor-search').value);

            fetch('book-appointment.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayDoctors(data.doctors);
                    } else {
                        showNotification('Error loading doctors', 'error');
                        grid.innerHTML =
                            '<p style="text-align: center; color: var(--gray-500);">Error loading doctors</p>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error loading doctors', 'error');
                    grid.innerHTML =
                        '<p style="text-align: center; color: var(--gray-500);">Error loading doctors</p>';
                });
        }

        // Display doctors
        function displayDoctors(doctors) {
            const grid = document.getElementById('doctors-grid');

            if (doctors.length === 0) {
                grid.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: var(--gray-500); grid-column: 1 / -1;">
                        <i class="fas fa-user-md" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <h3>No doctors found</h3>
                        <p>Try adjusting your search criteria</p>
                    </div>
                `;
                return;
            }

            grid.innerHTML = '';
            doctors.forEach(doctor => {
                const card = createDoctorCard(doctor);
                grid.appendChild(card);
            });
        }

        // Create doctor card
        function createDoctorCard(doctor) {
            const card = document.createElement('div');
            card.className = 'doctor-card';

            const avgRating = parseFloat(doctor.avg_rating) || 0;
            const reviewCount = parseInt(doctor.review_count) || 0;

            card.innerHTML = `
                <div class="doctor-header">
                    <div class="doctor-avatar">
                        ${doctor.name.charAt(0).toUpperCase()}
                    </div>
                    <div class="doctor-info">
                        <h3>${doctor.name}</h3>
                        <div class="doctor-specialty">${doctor.specialty}</div>
                    </div>
                </div>

                <div class="doctor-rating">
                    <div class="stars">
                        ${generateStars(avgRating)}
                    </div>
                    <span class="rating-text">${avgRating.toFixed(1)} (${reviewCount} reviews)</span>
                </div>

                <div class="doctor-details">
                    <p><i class="fas fa-graduation-cap"></i> ${doctor.qualification}</p>
                    <p><i class="fas fa-clock"></i> ${doctor.experience} years experience</p>
                    <p><i class="fas fa-phone"></i> ${doctor.phone || 'Not available'}</p>
                </div>

                <div class="doctor-bio">
                    ${doctor.bio || 'No bio available'}
                </div>

                <div class="doctor-actions">
                    <button class="btn btn-outline btn-small" onclick="viewDoctorDetails(${doctor.id})">
                        <i class="fas fa-info-circle"></i> Details
                    </button>
                    <button class="btn btn-primary btn-small" onclick="selectDoctor(${doctor.id}, '${doctor.name}', '${doctor.specialty}')">
                        <i class="fas fa-calendar-plus"></i> Book Now
                    </button>
                </div>
            `;

            return card;
        }

        // Generate star rating HTML
        function generateStars(rating) {
            let stars = '';
            for (let i = 1; i <= 5; i++) {
                if (i <= rating) {
                    stars += '<i class="fas fa-star star"></i>';
                } else if (i - 0.5 <= rating) {
                    stars += '<i class="fas fa-star-half-alt star"></i>';
                } else {
                    stars += '<i class="fas fa-star star empty"></i>';
                }
            }
            return stars;
        }

        // View doctor details
        function viewDoctorDetails(doctorId) {
            // Implementation for viewing doctor details
            showDoctorDetails(doctorId);
        }

        // Select doctor for booking
        function selectDoctor(doctorId, doctorName, specialty) {
            selectedDoctor = {
                id: doctorId,
                name: doctorName,
                specialty: specialty
            };

            document.getElementById('selected-doctor-id').value = doctorId;
            document.getElementById('selected-doctor-name').value = `${doctorName} - ${specialty}`;

            document.getElementById('appointment-form').classList.add('active');
            document.getElementById('appointment-form').scrollIntoView({
                behavior: 'smooth'
            });
        }

        // Cancel booking
        function cancelBooking() {
            document.getElementById('appointment-form').classList.remove('active');
            document.getElementById('booking-form').reset();
            selectedDoctor = null;
        }

        // Load time slots
        function loadTimeSlots() {
            const doctorId = document.getElementById('selected-doctor-id').value;
            const date = document.getElementById('appointment-date').value;

            if (!doctorId || !date) return;

            const slotsContainer = document.getElementById('time-slots');
            slotsContainer.innerHTML = '<div class="loading"><div class="spinner"></div></div>';

            const formData = new FormData();
            formData.append('action', 'get_available_slots');
            formData.append('doctor_id', doctorId);
            formData.append('date', date);

            fetch('book-appointment.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayTimeSlots(data.slots);
                    } else {
                        showNotification('Error loading time slots', 'error');
                        slotsContainer.innerHTML =
                            '<p style="color: var(--gray-500); text-align: center;">Error loading time slots</p>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error loading time slots', 'error');
                    slotsContainer.innerHTML =
                        '<p style="color: var(--gray-500); text-align: center;">Error loading time slots</p>';
                });
        }

        // Display time slots
        function displayTimeSlots(slots) {
            const container = document.getElementById('time-slots');

            if (slots.length === 0) {
                container.innerHTML =
                    '<p style="color: var(--gray-500); text-align: center; grid-column: 1 / -1;">No available time slots for this date</p>';
                return;
            }

            container.innerHTML = '';
            slots.forEach(slot => {
                const slotElement = document.createElement('div');
                slotElement.className = 'time-slot';
                slotElement.textContent = slot.display;
                slotElement.dataset.time = slot.time;

                slotElement.addEventListener('click', function() {
                    selectTimeSlot(this);
                });

                container.appendChild(slotElement);
            });
        }

        // Select time slot
        function selectTimeSlot(slotElement) {
            // Remove previous selection
            document.querySelectorAll('.time-slot').forEach(slot => {
                slot.classList.remove('selected');
            });

            // Select current slot
            slotElement.classList.add('selected');
            document.getElementById('selected-time').value = slotElement.dataset.time;
        }

        // Book appointment
        function bookAppointment(e) {
            e.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'book_appointment');

            const submitBtn = document.getElementById('confirm-booking');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Booking...';
            submitBtn.disabled = true;

            fetch('book-appointment.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        cancelBooking();
                        loadUserAppointments();
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error booking appointment', 'error');
                })
                .finally(() => {
                    submitBtn.innerHTML = '<i class="fas fa-calendar-check"></i> Book Appointment';
                    submitBtn.disabled = false;
                });
        }

        // Load user appointments
        function loadUserAppointments() {
            const formData = new FormData();
            formData.append('action', 'get_user_appointments');

            fetch('book-appointment.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        appointments = data.appointments;
                        displayAppointments(appointments.filter(apt => ['pending', 'confirmed'].includes(apt
                            .status)));
                    } else {
                        showNotification('Error loading appointments', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error loading appointments', 'error');
                });
        }

        // Load appointment history
        function loadAppointmentHistory() {
            if (appointments.length === 0) {
                loadUserAppointments();
                return;
            }

            const historyList = document.getElementById('history-list');
            const completedAppointments = appointments.filter(apt => ['completed', 'cancelled'].includes(apt.status));

            if (completedAppointments.length === 0) {
                historyList.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: var(--gray-500);">
                        <i class="fas fa-history" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <h3>No appointment history</h3>
                        <p>Your completed and cancelled appointments will appear here</p>
                    </div>
                `;
                return;
            }

            historyList.innerHTML = '';
            completedAppointments.forEach(appointment => {
                const card = createAppointmentCard(appointment, true);
                historyList.appendChild(card);
            });
        }

        // Display appointments
        function displayAppointments(appointmentsList) {
            const container = document.getElementById('appointments-list');

            if (appointmentsList.length === 0) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: var(--gray-500);">
                        <i class="fas fa-calendar-times" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <h3>No upcoming appointments</h3>
                        <p>Book your first appointment to get started</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = '';
            appointmentsList.forEach(appointment => {
                const card = createAppointmentCard(appointment);
                container.appendChild(card);
            });
        }

        // Create appointment card
        function createAppointmentCard(appointment, isHistory = false) {
            const card = document.createElement('div');
            card.className = 'appointment-card';

            const appointmentDate = new Date(appointment.appointment_date).toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });

            const appointmentTime = new Date(`2000-01-01 ${appointment.appointment_time}`).toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });

            let actions = '';
            if (!isHistory) {
                if (appointment.status === 'pending' || appointment.status === 'confirmed') {
                    actions = `
                        <div class="appointment-actions">
                            <button class="btn btn-outline btn-small" onclick="rescheduleAppointment(${appointment.id})">
                                <i class="fas fa-calendar-alt"></i> Reschedule
                            </button>
                            <button class="btn btn-danger btn-small" onclick="cancelAppointment(${appointment.id})">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    `;
                }
            } else {
                if (appointment.status === 'completed' && !appointment.rating) {
                    actions = `
                        <div class="appointment-actions">
                            <button class="btn btn-primary btn-small" onclick="openReviewModal(${appointment.id})">
                                <i class="fas fa-star"></i> Rate & Review
                            </button>
                        </div>
                    `;
                } else if (appointment.rating) {
                    actions = `
                        <div class="appointment-actions">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--gray-600);">Your rating:</span>
                                <div class="stars">
                                    ${generateStars(appointment.rating)}
                                </div>
                            </div>
                        </div>
                    `;
                }
            }

            card.innerHTML = `
                <div class="appointment-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div class="appointment-date">${appointmentDate}</div>
                        <div class="appointment-time">${appointmentTime}</div>
                    </div>
                    <span class="appointment-status status-${appointment.status}">${appointment.status}</span>
                </div>

                <div class="appointment-doctor">
                    <div class="appointment-doctor-avatar">
                        ${appointment.doctor_name.charAt(0).toUpperCase()}
                    </div>
                    <div>
                        <h4 style="margin-bottom: 0.25rem; color: var(--gray-900);">${appointment.doctor_name}</h4>
                        <p style="color: var(--gray-600); margin: 0; font-size: 0.9rem;">${appointment.specialty}</p>
                        <p style="color: var(--gray-500); margin: 0; font-size: 0.85rem;"><i class="fas fa-phone"></i> ${appointment.doctor_phone || 'Not available'}</p>
                    </div>
                </div>

                <div style="margin-bottom: 1rem;">
                    <p style="margin-bottom: 0.5rem;"><strong>Reason:</strong> ${appointment.reason}</p>
                    ${appointment.notes ? `<p style="margin: 0;"><strong>Notes:</strong> ${appointment.notes}</p>` : ''}
                </div>

                ${actions}
            `;

            return card;
        }

        // Cancel appointment
        function cancelAppointment(appointmentId) {
            if (!confirm('Are you sure you want to cancel this appointment?')) return;

            const formData = new FormData();
            formData.append('action', 'cancel_appointment');
            formData.append('appointment_id', appointmentId);

            fetch('book-appointment.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        loadUserAppointments();
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error cancelling appointment', 'error');
                });
        }

        // Reschedule appointment
        function rescheduleAppointment(appointmentId) {
            window.location.href = `reschedule-appointment.php?appointment_id=${appointmentId}`;
        }

        // Show doctor details
        function showDoctorDetails(doctorId) {
            fetch(`doctor-details.php?id=${doctorId}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('doctor-details-content').innerHTML = data;
                    document.getElementById('doctor-modal').style.display = 'block';
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error loading doctor details', 'error');
                });
        }

        // Open review modal
        function openReviewModal(appointmentId) {
            document.getElementById('review-appointment-id').value = appointmentId;
            document.getElementById('review-modal').style.display = 'block';
        }

        // Close review modal
        function closeReviewModal() {
            document.getElementById('review-modal').style.display = 'none';
            document.getElementById('review-form').reset();
            selectedRating = 0;
            highlightStars(0);
        }

        // Close doctor modal
        function closeDoctorModal() {
            document.getElementById('doctor-modal').style.display = 'none';
        }

        // Select rating
        function selectRating(rating) {
            selectedRating = rating;
            document.getElementById('selected-rating').value = rating;
            highlightStars(rating);
        }

        // Highlight stars
        function highlightStars(rating) {
            document.querySelectorAll('.rating-star').forEach((star, index) => {
                if (index < rating) {
                    star.classList.add('active');
                } else {
                    star.classList.remove('active');
                }
            });
        }

        // Submit review
        function submitReview(e) {
            e.preventDefault();

            if (selectedRating === 0) {
                showNotification('Please select a rating', 'error');
                return;
            }

            const formData = new FormData(this);
            formData.append('action', 'submit_review');

            fetch('book-appointment.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        closeReviewModal();
                        loadUserAppointments();
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error submitting review', 'error');
                });
        }

        // Utility functions
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML =
                `<i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation-triangle' : 'info-circle'}"></i> ${message}`;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 3000);
        }
    </script>
</body>

</html>
