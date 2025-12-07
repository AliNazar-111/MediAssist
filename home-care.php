<?php
// Start session
session_start();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';

// Include database connection
require_once 'config.php';

// Get home care tips from database
$homeCare = [];
try {
    $stmt = $conn->prepare("SELECT * FROM home_care_tips ORDER BY category");
    $stmt->execute();
    $homeCare = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Group home care tips by category
$homeCareTipsByCategory = [];
foreach ($homeCare as $tip) {
    $category = $tip['category'];
    if (!isset($homeCareTipsByCategory[$category])) {
        $homeCareTipsByCategory[$category] = [];
    }
    $homeCareTipsByCategory[$category][] = $tip;
}

// If no tips in database, use these default ones
if (empty($homeCareTipsByCategory)) {
    $homeCareTipsByCategory = [
        'Fever' => [
            ['title' => 'Stay Hydrated', 'description' => 'Drink plenty of fluids to prevent dehydration. Water, clear broths, and electrolyte drinks are good options.'],
            ['title' => 'Rest', 'description' => 'Get plenty of rest to help your body fight the infection.'],
            ['title' => 'Keep Cool', 'description' => 'Use a cool compress on your forehead and wear lightweight clothing.'],
            ['title' => 'Over-the-Counter Medications', 'description' => 'Acetaminophen or ibuprofen can help reduce fever. Follow package instructions for dosage.']
        ],
        'Cold & Flu' => [
            ['title' => 'Rest and Sleep', 'description' => 'Your body needs extra rest to fight the infection.'],
            ['title' => 'Stay Hydrated', 'description' => 'Drink plenty of fluids like water, tea with honey, and clear broths.'],
            ['title' => 'Humidify the Air', 'description' => 'Use a humidifier to add moisture to the air and help ease congestion.'],
            ['title' => 'Gargle with Salt Water', 'description' => 'Mix 1/4 to 1/2 teaspoon of salt in 8 ounces of warm water to relieve a sore throat.']
        ],
        'Digestive Issues' => [
            ['title' => 'Follow the BRAT Diet', 'description' => 'Bananas, rice, applesauce, and toast are gentle on the stomach.'],
            ['title' => 'Stay Hydrated', 'description' => 'Sip clear fluids like water, broth, or electrolyte solutions to prevent dehydration.'],
            ['title' => 'Avoid Trigger Foods', 'description' => 'Stay away from spicy, fatty, or dairy foods that can worsen symptoms.'],
            ['title' => 'Probiotics', 'description' => 'Consider taking probiotics to help restore healthy gut bacteria.']
        ],
        'Pain Management' => [
            ['title' => 'Rest the Affected Area', 'description' => 'Avoid activities that cause pain or discomfort.'],
            ['title' => 'Apply Ice or Heat', 'description' => 'Ice helps reduce inflammation, while heat can relax muscles and improve blood flow.'],
            ['title' => 'Over-the-Counter Pain Relievers', 'description' => 'Acetaminophen, ibuprofen, or naproxen can help manage pain. Follow package instructions.'],
            ['title' => 'Gentle Stretching', 'description' => 'For muscle pain, gentle stretching may help relieve tension.']
        ],
        'Respiratory Issues' => [
            ['title' => 'Elevate Your Head', 'description' => 'Sleep with your head elevated to help reduce congestion.'],
            ['title' => 'Steam Inhalation', 'description' => 'Breathe in steam from a bowl of hot water or a hot shower to help loosen mucus.'],
            ['title' => 'Stay Hydrated', 'description' => 'Drinking plenty of fluids helps thin mucus secretions.'],
            ['title' => 'Honey for Cough', 'description' => 'A teaspoon of honey (for adults and children over 1 year) can help soothe a cough.']
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home Care Tips - MediAssist</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        :root {
            --teal: #20c997;
            --teal-dark: #0ca678;
            --teal-light: #c3fae8;
            --teal-lighter: #e6fcf5;
            --purple: #7950f2;
            --purple-dark: #6741d9;
            --purple-light: #e5dbff;
            --pink: #e64980;
            --pink-dark: #d6336c;
            --pink-light: #ffdeeb;
            --red: #fa5252;
            --red-light: #ffe3e3;
            --yellow: #fcc419;
            --yellow-light: #fff3bf;
            --green: #40c057;
            --green-light: #d3f9d8;
            --dark: #212529;
            --gray-dark: #343a40;
            --gray: #495057;
            --gray-light: #adb5bd;
            --gray-lighter: #e9ecef;
            --light: #f8f9fa;
            --white: #ffffff;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.05);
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
            overflow-x: hidden;
        }
        
        /* Header styles */
        header {
            background-color: var(--white);
            box-shadow: var(--shadow-sm);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 100;
        }
        
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--teal);
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .logo-icon {
            margin-right: 0.5rem;
            font-size: 1.8rem;
        }
        
        .nav-links {
            display: flex;
            gap: 1.5rem;
        }
        
        .nav-link {
            text-decoration: none;
            color: var(--gray);
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .nav-link:hover {
            color: var(--teal);
        }
        
        .nav-link.active {
            color: var(--teal);
        }
        
        .auth-links {
            display: flex;
            gap: 1rem;
        }
        
        .auth-link {
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .login-link {
            color: var(--teal);
        }
        
        .login-link:hover {
            background-color: var(--teal-lighter);
        }
        
        .signup-link {
            background-color: var(--teal);
            color: var(--white);
        }
        
        .signup-link:hover {
            background-color: var(--teal-dark);
        }
        
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--gray);
            cursor: pointer;
        }
        
        /* Main content */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 7rem 2rem 4rem;
        }
        
        .page-title {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .page-title h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        
        .page-title p {
            color: var(--gray);
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto;
        }
        
        /* Home care styles */
        .disclaimer {
            background-color: var(--yellow-light);
            border-left: 4px solid var(--yellow);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .disclaimer h3 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        
        .disclaimer p {
            color: var(--gray-dark);
            font-size: 1rem;
        }
        
        .category-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid var(--gray-lighter);
            padding-bottom: 1rem;
        }
        
        .category-tab {
            padding: 0.75rem 1.5rem;
            background-color: var(--white);
            border: 2px solid var(--gray-lighter);
            border-radius: 50px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .category-tab:hover {
            background-color: var(--teal-lighter);
            border-color: var(--teal-light);
        }
        
        .category-tab.active {
            background-color: var(--teal);
            color: var(--white);
            border-color: var(--teal);
        }
        
        .category-content {
            display: none;
        }
        
        .category-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .category-header {
            margin-bottom: 1.5rem;
        }
        
        .category-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        
        .category-header p {
            color: var(--gray);
            font-size: 1.1rem;
        }
        
        .tips-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .tip-card {
            background-color: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            padding: 1.5rem;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .tip-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }
        
        .tip-card h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.75rem;
        }
        
        .tip-card p {
            color: var(--gray);
            font-size: 1rem;
            line-height: 1.6;
        }
        
        .tip-icon {
            width: 50px;
            height: 50px;
            background-color: var(--teal-lighter);
            color: var(--teal);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .emergency-box {
            background-color: var(--red-light);
            border-left: 4px solid var(--red);
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 2rem;
        }
        
        .emergency-box h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--red);
            margin-bottom: 0.75rem;
        }
        
        .emergency-box p {
            color: var(--gray-dark);
            margin-bottom: 1rem;
        }
        
        .emergency-box ul {
            list-style: none;
            margin-left: 1rem;
        }
        
        .emergency-box li {
            position: relative;
            padding-left: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--gray-dark);
        }
        
        .emergency-box li::before {
            content: "⚠️";
            position: absolute;
            left: 0;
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
        }
        
        .btn-primary {
            background-color: var(--teal);
            color: var(--white);
        }
        
        .btn-primary:hover {
            background-color: var(--teal-dark);
        }
        
        .btn-secondary {
            background-color: var(--white);
            color: var(--teal);
            border: 2px solid var(--teal);
        }
        
        .btn-secondary:hover {
            background-color: var(--teal-lighter);
        }
        
        .btn-danger {
            background-color: var(--red);
            color: var(--white);
        }
        
        .btn-danger:hover {
            background-color: var(--red-dark);
        }
        
        /* Responsive styles */
        @media (max-width: 992px) {
            .nav-links, .auth-links {
                display: none;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .category-tabs {
                overflow-x: auto;
                padding-bottom: 1rem;
                -webkit-overflow-scrolling: touch;
                scroll-snap-type: x mandatory;
            }
            
            .category-tab {
                scroll-snap-align: start;
                flex: 0 0 auto;
            }
        }
        
        @media (max-width: 768px) {
            .header-container {
                padding: 1rem;
            }
            
            .main-container {
                padding: 6rem 1rem 2rem;
            }
            
            .page-title h1 {
                font-size: 2rem;
            }
            
            .tips-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 576px) {
            .logo {
                font-size: 1.3rem;
            }
            
            .logo-icon {
                font-size: 1.5rem;
            }
            
            .page-title h1 {
                font-size: 1.8rem;
            }
            
            .page-title p {
                font-size: 1rem;
            }
            
            .category-header h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="header-container">
            <a href="index.php" class="logo">
                <span class="logo-icon">&#x1F48A;</span> MediAssist
            </a>
            
            <nav class="nav-links">
                <a href="index.php" class="nav-link">Home</a>
                <a href="symptom-checker.php" class="nav-link">Symptom Checker</a>
                <a href="book-appointment.php" class="nav-link">Appointments</a>
                <a href="health-records.php" class="nav-link">Health Records</a>
                <a href="contact.php" class="nav-link">Contact</a>
            </nav>
            
            <?php if ($isLoggedIn): ?>
            <div class="auth-links">
                <span>Welcome, <?php echo htmlspecialchars($userName); ?></span>
                <a href="logout.php" class="auth-link signup-link">Logout</a>
            </div>
            <?php else: ?>
            <div class="auth-links">
                <a href="login.php" class="auth-link login-link">Login</a>
                <a href="login.php?action=signup" class="auth-link signup-link">Sign Up</a>
            </div>
            <?php endif; ?>
            
            <button class="mobile-menu-btn">☰</button>
        </div>
    </header>
    
    <!-- Main Content -->
    <main class="main-container">
        <div class="page-title">
            <h1>Home Care Tips</h1>
            <p>Learn how to manage common symptoms and conditions at home with these helpful tips.</p>
        </div>
        
        <div class="disclaimer">
            <h3>Important Disclaimer</h3>
            <p>These home care tips are for informational purposes only and are not a substitute for professional medical advice, diagnosis, or treatment. Always seek the advice of your physician or other qualified health provider with any questions you may have regarding a medical condition.</p>
        </div>
        
        <div class="category-tabs">
            <?php $isFirst = true; ?>
            <?php foreach (array_keys($homeCareTipsByCategory) as $category): ?>
                <div class="category-tab <?php echo $isFirst ? 'active' : ''; ?>" data-category="<?php echo htmlspecialchars($category); ?>">
                    <?php echo htmlspecialchars($category); ?>
                </div>
                <?php $isFirst = false; ?>
            <?php endforeach; ?>
        </div>
        
        <?php $isFirst = true; ?>
        <?php foreach ($homeCareTipsByCategory as $category => $tips): ?>
            <div class="category-content <?php echo $isFirst ? 'active' : ''; ?>" id="category-<?php echo htmlspecialchars($category); ?>">
                <div class="category-header">
                    <h2><?php echo htmlspecialchars($category); ?> Home Care</h2>
                    <p>Follow these tips to help manage <?php echo htmlspecialchars(strtolower($category)); ?> symptoms at home.</p>
                </div>
                
                <div class="tips-grid">
                    <?php foreach ($tips as $tip): ?>
                        <div class="tip-card">
                            <div class="tip-icon">
                                <?php
                                // Assign an icon based on the tip title or category
                                $icon = '💊'; // Default icon
                                
                                if (stripos($tip['title'], 'hydrate') !== false || stripos($tip['title'], 'water') !== false) {
                                    $icon = '💧';
                                } elseif (stripos($tip['title'], 'rest') !== false || stripos($tip['title'], 'sleep') !== false) {
                                    $icon = '😴';
                                } elseif (stripos($tip['title'], 'food') !== false || stripos($tip['title'], 'diet') !== false || stripos($tip['title'], 'eat') !== false) {
                                    $icon = '🍎';
                                } elseif (stripos($tip['title'], 'ice') !== false || stripos($tip['title'], 'cool') !== false) {
                                    $icon = '❄️';
                                } elseif (stripos($tip['title'], 'heat') !== false || stripos($tip['title'], 'warm') !== false) {
                                    $icon = '🔥';
                                } elseif (stripos($category, 'respiratory') !== false) {
                                    $icon = '🫁';
                                } elseif (stripos($category, 'digestive') !== false) {
                                    $icon = '🍽️';
                                } elseif (stripos($category, 'pain') !== false) {
                                    $icon = '🤕';
                                } elseif (stripos($category, 'fever') !== false) {
                                    $icon = '🌡️';
                                }
                                
                                echo $icon;
                                ?>
                            </div>
                            <h3><?php echo htmlspecialchars($tip['title']); ?></h3>
                            <p><?php echo htmlspecialchars($tip['description']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($category === 'Fever' || $category === 'Respiratory Issues'): ?>
                <div class="emergency-box">
                    <h3>When to Seek Medical Attention</h3>
                    <p>While many symptoms can be managed at home, some require immediate medical attention. Contact a healthcare provider or seek emergency care if you experience:</p>
                    <ul>
                        <?php if ($category === 'Fever'): ?>
                        <li>Temperature above 103°F (39.4°C) in adults</li>
                        <li>Fever accompanied by severe headache, stiff neck, confusion, or rash</li>
                        <li>Fever lasting more than 3 days</li>
                        <li>Fever in an infant under 3 months of age</li>
                        <?php elseif ($category === 'Respiratory Issues'): ?>
                        <li>Severe shortness of breath or difficulty breathing</li>
                        <li>Bluish lips or face</li>
                        <li>Persistent chest pain or pressure</li>
                        <li>Coughing up blood</li>
                        <li>Sudden dizziness or confusion</li>
                        <?php endif; ?>
                    </ul>
                    <div style="margin-top: 1rem;">
                        <a href="emergency-info.php" class="btn btn-danger">Emergency Information</a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php $isFirst = false; ?>
        <?php endforeach; ?>
        
        <div style="text-align: center; margin-top: 3rem;">
            <a href="symptom-checker.php" class="btn btn-secondary" style="margin-right: 1rem;">Back to Symptom Checker</a>
            <a href="book-appointment.php" class="btn btn-primary">Book an Appointment</a>
        </div>
    </main>
    
    <script>
        // Category tabs functionality
        const categoryTabs = document.querySelectorAll('.category-tab');
        const categoryContents = document.querySelectorAll('.category-content');
        
        categoryTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                // Remove active class from all tabs and contents
                categoryTabs.forEach(t => t.classList.remove('active'));
                categoryContents.forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked tab
                tab.classList.add('active');
                
                // Show corresponding content
                const category = tab.dataset.category;
                document.getElementById(`category-${category}`).classList.add('active');
            });
        });
        
        // Mobile menu toggle
        document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
            const navLinks = document.querySelector('.nav-links');
            const authLinks = document.querySelector('.auth-links');
            
            if (navLinks.style.display === 'flex') {
                navLinks.style.display = 'none';
                authLinks.style.display = 'none';
            } else {
                navLinks.style.display = 'flex';
                navLinks.style.flexDirection = 'column';
                authLinks.style.display = 'flex';
                authLinks.style.flexDirection = 'column';
                authLinks.style.marginTop = '1rem';
            }
        });
    </script>
</body>
</html>
