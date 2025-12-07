<?php
// Start session
session_start();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';

// Include database connection
require_once 'config.php';

// Check if condition ID is provided
if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$conditionId = $_GET['id'];
$condition = null;
$symptoms = [];
$treatments = [];

try {
    // Get condition data
    $stmt = $conn->prepare("SELECT * FROM conditions WHERE id = :id");
    $stmt->bindParam(':id', $conditionId);
    $stmt->execute();
    $condition = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$condition) {
        header('Location: index.php');
        exit;
    }
    
    // Get condition symptoms
    $stmt = $conn->prepare("SELECT s.* FROM condition_symptoms cs 
                           JOIN symptoms s ON cs.symptom_id = s.id 
                           WHERE cs.condition_id = :id");
    $stmt->bindParam(':id', $conditionId);
    $stmt->execute();
    $symptoms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get condition treatments
    $stmt = $conn->prepare("SELECT * FROM condition_treatments WHERE condition_id = :id");
    $stmt->bindParam(':id', $conditionId);
    $stmt->execute();
    $treatments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($condition['name']); ?> - MediAssist</title>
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
        
        /* Condition info styles */
        .condition-container {
            background-color: var(--white);
            border-radius: 16px;
            box-shadow: var(--shadow);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .condition-header {
            margin-bottom: 2rem;
        }
        
        .condition-header h2 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1rem;
        }
        
        .condition-header p {
            color: var(--gray);
            font-size: 1.1rem;
            line-height: 1.6;
        }
        
        .condition-section {
            margin-bottom: 2rem;
        }
        
        .condition-section h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--teal-light);
        }
        
        .condition-section p {
            color: var(--gray-dark);
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .symptom-list {
            list-style: none;
            margin-left: 1rem;
        }
        
        .symptom-list li {
            position: relative;
            padding-left: 1.5rem;
            margin-bottom: 0.75rem;
            color: var(--gray-dark);
        }
        
        .symptom-list li::before {
            content: "•";
            position: absolute;
            left: 0;
            color: var(--teal);
            font-weight: bold;
        }
        
        .treatment-card {
            background-color: var(--teal-lighter);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .treatment-card h4 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--teal-dark);
            margin-bottom: 0.5rem;
        }
        
        .treatment-card p {
            color: var(--gray-dark);
            margin-bottom: 0;
        }
        
        .info-box {
            background-color: var(--light);
            border-left: 4px solid var(--teal);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .info-box h4 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        
        .info-box p {
            color: var(--gray-dark);
            margin-bottom: 0;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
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
        
        .related-conditions {
            margin-top: 3rem;
        }
        
        .related-conditions h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .related-card {
            background-color: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            padding: 1.5rem;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .related-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }
        
        .related-card h4 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.75rem;
        }
        
        .related-card p {
            color: var(--gray);
            margin-bottom: 1rem;
        }
        
        /* Responsive styles */
        @media (max-width: 992px) {
            .nav-links, .auth-links {
                display: none;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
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
            
            .condition-header h2 {
                font-size: 1.8rem;
            }
            
            .condition-section h3 {
                font-size: 1.3rem;
            }
            
            .related-grid {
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
                <a href="symptom-checker.php" class="nav-link active">Symptom Checker</a>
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
            <h1><?php echo htmlspecialchars($condition['name']); ?></h1>
            <p>Learn about causes, symptoms, treatments, and prevention.</p>
        </div>
        
        <div class="condition-container">
            <div class="condition-header">
                <h2><?php echo htmlspecialchars($condition['name']); ?></h2>
                <p><?php echo htmlspecialchars($condition['description']); ?></p>
            </div>
            
            <div class="condition-section">
                <h3>Causes</h3>
                <p><?php echo htmlspecialchars($condition['causes']); ?></p>
            </div>
            
            <div class="condition-section">
                <h3>Symptoms</h3>
                <p><?php echo htmlspecialchars($condition['symptoms']); ?></p>
                
                <?php if (!empty($symptoms)): ?>
                <h4 style="margin-top: 1rem; font-size: 1.1rem;">Common symptoms include:</h4>
                <ul class="symptom-list">
                    <?php foreach ($symptoms as $symptom): ?>
                    <li><?php echo htmlspecialchars($symptom['name']); ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
            
            <div class="condition-section">
                <h3>Treatments</h3>
                <p><?php echo htmlspecialchars($condition['treatments']); ?></p>
                
                <?php if (!empty($treatments)): ?>
                <div style="margin-top: 1.5rem;">
                    <?php foreach ($treatments as $treatment): ?>
                    <div class="treatment-card">
                        <h4><?php echo htmlspecialchars($treatment['title']); ?></h4>
                        <p><?php echo htmlspecialchars($treatment['description']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="condition-section">
                <h3>Prevention</h3>
                <p><?php echo htmlspecialchars($condition['prevention']); ?></p>
            </div>
            
            <div class="info-box">
                <h4>When to See a Doctor</h4>
                <p>If you experience severe symptoms or your symptoms persist for more than a few days, it's important to consult with a healthcare professional for proper diagnosis and treatment.</p>
            </div>
            
            <div class="action-buttons">
                <a href="book-appointment.php" class="btn btn-primary">Book an Appointment</a>
                <a href="home-care.php" class="btn btn-secondary">Home Care Tips</a>
                <a href="symptom-checker.php" class="btn btn-secondary">Back to Symptom Checker</a>
            </div>
        </div>
        
        <div class="related-conditions">
            <h3>Related Conditions</h3>
            
            <div class="related-grid">
                <!-- In a real application, these would be dynamically generated based on related conditions -->
                <div class="related-card">
                    <h4>Sinusitis</h4>
                    <p>Inflammation of the sinuses, often caused by infection. Symptoms include facial pain, pressure, and nasal congestion.</p>
                    <a href="condition-info.php?id=3" class="btn btn-secondary">Learn More</a>
                </div>
                
                <div class="related-card">
                    <h4>Seasonal Allergies</h4>
                    <p>An immune system response to allergens like pollen, dust, or pet dander. Symptoms often include sneezing, congestion, and itchy eyes.</p>
                    <a href="condition-info.php?id=2" class="btn btn-secondary">Learn More</a>
                </div>
                
                <div class="related-card">
                    <h4>Bronchitis</h4>
                    <p>Inflammation of the bronchial tubes that carry air to and from the lungs. Symptoms include coughing, mucus production, and fatigue.</p>
                    <a href="#" class="btn btn-secondary">Learn More</a>
                </div>
            </div>
        </div>
    </main>
    
    <script>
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
