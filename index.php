    <?php
    // Start session
    session_start();
require_once 'headers/header_for_index.php';
    // Check if user is logged in
    $isLoggedIn = isset($_SESSION['user_id']);
    $userName = $isLoggedIn ? $_SESSION['user_name'] : '';
    $isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

    // Include database connection
    require_once 'config.php';
    require_once 'article-functions.php';

    // Get latest articles from database
    $latestArticles = [];
    if ($conn) {
        try {
            $stmt = $conn->prepare("SELECT a.*, c.name as category_name 
                                FROM articles a 
                                LEFT JOIN categories c ON a.category_id = c.id 
                                WHERE a.status = 'published' 
                                ORDER BY a.created_at DESC LIMIT 3");
            $stmt->execute();
            $latestArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Silently handle error
            error_log("Database error: " . $e->getMessage());
        }
    }



    // FAQ items
    $faqItems = [
    [
        'question' => 'Is MediAssist a replacement for seeing a doctor?',
        'answer' => 'No, MediAssist is not a replacement for professional medical care. Our symptom checker and health assistant provide preliminary information and guidance, but they should not be used for diagnosis or treatment decisions. Always consult with a healthcare professional for medical advice.'
    ],
    [
        'question' => 'How does MediAssist protect my personal health data?',
        'answer' => 'We take data security very seriously. MediAssist uses industry-standard encryption and security protocols to protect your personal health information. We are fully HIPAA compliant and never share your data with third parties without your explicit consent.'
    ],
    [
        'question' => 'Can I manage health information for multiple people?',
        'answer' => 'Yes, MediAssist offers accounts that allow you to manage the health information of your family members. Each family member gets their own profile, and you can easily switch between profiles to manage appointments, medications, and other health information.'
    ],
    [
        'question' => 'What can the MediAssist chatbot help me with?',
        'answer' => 'The MediAssist chatbot provides instant responses to your health-related queries, helps you check symptoms, book appointments, manage medications, and offers general wellness advice. It’s available 24/7 to support your healthcare journey with quick, reliable information.'
    ],
    [
        'question' => 'What features are included in MediAssist?',
        'answer' => 'MediAssist offers a free basic plan that includes essential features like symptom checking and appointment booking. It aslo includes additional features such as unlimited consultations, priority support, and advanced health analytics.'
    ]
];


    // Define features for the feature card
    $features = [
        [
            'id' => 'symptom-checker',
            'title' => 'Symptom Checker',
            'description' => 'Check your symptoms with our AI-powered tool to get preliminary insights about your health condition.',
            'icon' => '🔍',
            'url' => 'symptom-checker.php',
            'color' => 'bg-blue-50 border-blue-200'
        ],
        [
            'id' => 'appointment',
            'title' => 'Appointment Booking',
            'description' => 'Schedule appointments with healthcare providers quickly and easily, with reminders and follow-ups.',
            'icon' => '📅',
            'url' => 'book-appointment.php',
            'color' => 'bg-green-50 border-green-200'
        ],
        [
            'id' => 'medicine',
            'title' => 'Medicine Tracker',
            'description' => 'Never miss a dose with our medication tracking system that sends timely reminders.',
            'icon' => '💊',
            'url' => 'medicine-tracker-spa.php',
            'color' => 'bg-purple-50 border-purple-200'
        ],
        [
            'id' => 'chat',
            'title' => 'Health Assistant',
            'description' => 'Chat with our AI health assistant for quick answers to your health-related questions.',
            'icon' => '💬',
            'url' => 'chatbot.php',
            'color' => 'bg-yellow-50 border-yellow-200'
        ],
        [
            'id' => 'records',
            'title' => 'Health Records',
            'description' => 'Store and access your medical records securely in one place for better healthcare continuity.',
            'icon' => '📊',
            'url' => 'health-records.php',
            'color' => 'bg-red-50 border-red-200'
        ],
        [
            'id' => 'diet',
            'title' => 'Diet Planning',
            'description' => 'Get personalized diet recommendations based on your health profile and goals.',
            'icon' => '🍎',
            'url' => 'diet-plan.php',
            'color' => 'bg-teal-50 border-teal-200'
        ]
    ];
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>MediAssist - Your Personal Healthcare Companion</title>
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
                
                /* Feature card colors */
                --blue-50: #e3f2fd;
                --blue-200: #90caf9;
                --green-50: #e8f5e9;
                --green-200: #a5d6a7;
                --purple-50: #f3e5f5;
                --purple-200: #ce93d8;
                --yellow-50: #fffde7;
                --yellow-200: #fff59d;
                --red-50: #ffebee;
                --red-200: #ef9a9a;
                --teal-50: #e0f2f1;
                --teal-200: #80cbc4;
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
                background: var(--white);
                font-feature-settings: 'kern' 1, 'liga' 1;
                -webkit-font-smoothing: antialiased;
                -moz-osx-font-smoothing: grayscale;
                overflow-x: hidden;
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
            .btn-outline-login {
                background: transparent;
                border: 2px solid var(--primary);
                color: var(--primary);
                margin-right: 20px;
            }
            
            .btn-outline-login:hover {
                background: var(--primary);
                color: var(--white);
            }
            
           
            /* Enhanced Hero section */
            .hero {
                padding: 8rem 0 4rem;
                background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
                position: relative;
                overflow: hidden;
            }
            
            .hero::before {
                content: '';
                position: absolute;
                top: -50%;
                right: -50%;
                width: 100%;
                height: 100%;
                background: radial-gradient(circle, rgba(102, 126, 234, 0.1) 0%, transparent 70%);
                animation: float 8s ease-in-out infinite;
            }
            
            @keyframes float {
                0%, 100% { transform: translateY(0px) rotate(0deg); }
                50% { transform: translateY(-30px) rotate(180deg); }
            }
            
            .hero-content {
                display: flex;
                align-items: center;
                justify-content: space-between;
                position: relative;
                z-index: 2;
            }
            
            .hero-text {
                flex: 1;
                padding-right: 3rem;
                opacity: 0;
                transform: translateY(30px);
                transition: opacity 0.8s ease, transform 0.8s ease;
            }
            
            .hero-text.visible {
                opacity: 1;
                transform: translateY(0);
            }
            
            .hero-text h1 {
                font-size: 3.5rem;
                line-height: 1.2;
                margin-bottom: 1.5rem;
                font-weight: 800;
                background: var(--primary-gradient);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
            }
            
            .hero-text p {
                font-size: 1.25rem;
                color: var(--gray-600);
                margin-bottom: 2rem;
                line-height: 1.7;
            }
            
            .hero-image {
                flex: 1;
                text-align: center;
                opacity: 0;
                transform: translateX(30px);
                transition: opacity 0.8s ease, transform 0.8s ease;
            }
            
            .hero-image.visible {
                opacity: 1;
                transform: translateX(0);
            }
            
            .hero-image img {
                max-width: 100%;
                height: auto;
                border-radius: var(--radius-2xl);
                box-shadow: var(--shadow-2xl);
            }
            
            /* Enhanced Features section */
            .features {
                padding: 6rem 0;
                background: var(--white);
            }
            
            .section-header {
                text-align: center;
                margin-bottom: 4rem;
                opacity: 0;
                transform: translateY(30px);
                transition: opacity 0.8s ease, transform 0.8s ease;
            }
            
            .section-header.visible {
                opacity: 1;
                transform: translateY(0);
            }
            
            .section-header h2 {
                font-size: 2.5rem;
                font-weight: 800;
                background: var(--primary-gradient);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                margin-bottom: 1rem;
            }
            
            .section-header p {
                font-size: 1.2rem;
                color: var(--gray-600);
                max-width: 700px;
                margin: 0 auto;
                line-height: 1.7;
            }
            
            .features-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
                gap: 2rem;
            }
            
            .feature-card {
                background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
                border-radius: var(--radius-2xl);
                padding: 2.5rem;
                box-shadow: var(--shadow-lg);
                transition: all var(--transition-normal);
                opacity: 0;
                transform: translateY(30px);
                border: 1px solid var(--gray-200);
                position: relative;
                overflow: hidden;
            }
            
            .feature-card::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: var(--primary-gradient);
                opacity: 0;
                transition: var(--transition-normal);
                z-index: 1;
            }
            
            .feature-card > * {
                position: relative;
                z-index: 2;
            }
            
            .feature-card.visible {
                opacity: 1;
                transform: translateY(0);
            }
            
            .feature-card:hover {
                transform: translateY(-8px);
                box-shadow: var(--shadow-2xl);
            }
            
            .feature-card:hover::before {
                opacity: 0.05;
            }
            
            .feature-icon {
                font-size: 3rem;
                margin-bottom: 1.5rem;
                display: block;
            }
            
            .feature-card h3 {
                font-size: 1.5rem;
                margin-bottom: 1rem;
                color: var(--gray-900);
                font-weight: 700;
            }
            
            .feature-card p {
                color: var(--gray-600);
                line-height: 1.7;
                font-size: 1rem;
            }
            
            /* Enhanced How it works section */
            .how-it-works {
                padding: 6rem 0;
                background: linear-gradient(135deg, var(--gray-50) 0%, #f8f9ff 100%);
            }
            
            .steps {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 3rem;
                margin-top: 4rem;
            }
            
            .step {
                text-align: center;
                padding: 2rem;
                position: relative;
                opacity: 0;
                transform: translateY(30px);
                transition: opacity 0.8s ease, transform 0.8s ease;
            }
            
            .step.visible {
                opacity: 1;
                transform: translateY(0);
            }
            
            .step-number {
                width: 80px;
                height: 80px;
                background: var(--primary-gradient);
                color: var(--white);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 2rem;
                font-weight: 800;
                margin: 0 auto 1.5rem;
                box-shadow: var(--shadow-lg);
                position: relative;
            }
            
            .step-number::after {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                border-radius: 50%;
                background: linear-gradient(45deg, transparent, rgba(255,255,255,0.3), transparent);
                animation: shimmer 3s infinite;
            }
            
            @keyframes shimmer {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            .step h3 {
                font-size: 1.5rem;
                margin-bottom: 1rem;
                color: var(--gray-900);
                font-weight: 700;
            }
            
            .step p {
                color: var(--gray-600);
                line-height: 1.7;
                font-size: 1rem;
            }
            
            /* Enhanced FAQ section */
            .faq {
                padding: 6rem 0;
                background: var(--white);
            }
            
            .accordion {
                margin-top: 3rem;
                max-width: 800px;
                margin-left: auto;
                margin-right: auto;
            }
            
            .accordion-item {
                margin-bottom: 1rem;
                border-radius: var(--radius-lg);
                overflow: hidden;
                box-shadow: var(--shadow-sm);
                opacity: 0;
                transform: translateY(20px);
                transition: opacity 0.6s ease, transform 0.6s ease;
                border: 1px solid var(--gray-200);
            }
            
            .accordion-item.visible {
                opacity: 1;
                transform: translateY(0);
            }
            
            .accordion-header {
                background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
                padding: 1.5rem;
                cursor: pointer;
                display: flex;
                justify-content: space-between;
                align-items: center;
                font-weight: 600;
                transition: var(--transition-normal);
                color: var(--gray-900);
            }
            
            .accordion-header:hover {
                background: var(--primary-light);
                color: var(--primary-dark);
            }
            
            .accordion-header span {
                font-size: 1.5rem;
                font-weight: 300;
                transition: var(--transition-normal);
            }
            
            .accordion-content {
                padding: 0 1.5rem;
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.3s ease-out, padding 0.3s ease;
                background: var(--white);
            }
            
            .accordion-content.active {
                padding: 1.5rem;
                max-height: 300px;
            }
            
            .accordion-content p {
                color: var(--gray-600);
                line-height: 1.7;
            }
            
            /* Enhanced Blog preview section */
            .blog-preview {
                padding: 6rem 0;
                background: linear-gradient(135deg, var(--gray-50) 0%, #f8f9ff 100%);
            }
            
            .blog-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
                gap: 2rem;
                margin-top: 3rem;
            }
            
            .blog-card {
                background: var(--white);
                border-radius: var(--radius-2xl);
                overflow: hidden;
                box-shadow: var(--shadow-lg);
                transition: all var(--transition-normal);
                opacity: 0;
                transform: translateY(30px);
                border: 1px solid var(--gray-200);
            }
            
            .blog-card.visible {
                opacity: 1;
                transform: translateY(0);
            }
            
            .blog-card:hover {
                transform: translateY(-8px);
                box-shadow: var(--shadow-2xl);
            }
            
            .blog-card img {
                width: 100%;
                height: 200px;
                object-fit: cover;
            }
            
            .blog-content {
                padding: 1.5rem;
            }
            
            .blog-category {
                display: inline-block;
                background: var(--primary-light);
                color: var(--primary-dark);
                padding: 0.25rem 0.75rem;
                border-radius: var(--radius-full);
                font-size: 0.8rem;
                font-weight: 600;
                margin-bottom: 1rem;
            }
            
            .blog-content h3 {
                font-size: 1.3rem;
                margin-bottom: 0.75rem;
                color: var(--gray-900);
                font-weight: 700;
                line-height: 1.4;
            }
            
            .blog-content p {
                color: var(--gray-600);
                margin-bottom: 1rem;
                line-height: 1.6;
            }
            
            .blog-meta {
                display: flex;
                align-items: center;
                color: var(--gray-500);
                font-size: 0.9rem;
                gap: 1rem;
            }
            
            .blog-meta span {
                display: flex;
                align-items: center;
            }
            
            /* Enhanced CTA section */
            .cta {
                padding: 6rem 0;
                background: var(--primary-gradient);
                color: var(--white);
                text-align: center;
                position: relative;
                overflow: hidden;
            }
            
            .cta::before {
                content: '';
                position: absolute;
                top: -50%;
                left: -50%;
                width: 200%;
                height: 200%;
                background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
                animation: float 10s ease-in-out infinite reverse;
            }
            
            .cta-content {
                position: relative;
                z-index: 2;
                opacity: 0;
                transform: translateY(30px);
                transition: opacity 0.8s ease, transform 0.8s ease;
            }
            
            .cta-content.visible {
                opacity: 1;
                transform: translateY(0);
            }
            
            .cta h2 {
                font-size: 2.5rem;
                margin-bottom: 1.5rem;
                font-weight: 800;
            }
            
            .cta p {
                font-size: 1.2rem;
                margin-bottom: 2rem;
                max-width: 700px;
                margin-left: auto;
                margin-right: auto;
                line-height: 1.7;
                opacity: 0.9;
            }
            
            .cta .btn {
                background: var(--white);
                color: var(--primary);
                font-weight: 700;
                padding: 1rem 2rem;
                font-size: 1.1rem;
                box-shadow: var(--shadow-lg);
            }
            
            .cta .btn:hover {
                background: var(--gray-100);
                transform: translateY(-3px);
                box-shadow: var(--shadow-xl);
            }
            
            /* Enhanced Footer */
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
            
            /* Enhanced Modal styles */
            .modal {
                display: none;
                position: fixed;
                z-index: 1000;
                left: 0;
                top: 0;
                width: 100%;
                height: 100%;
                overflow: auto;
                background-color: rgba(0, 0, 0, 0.6);
                opacity: 0;
                transition: opacity 0.3s ease;
                backdrop-filter: blur(5px);
            }

            .modal.show {
                opacity: 1;
            }

            .modal-content {
                background: var(--white);
                margin: 10% auto;
                padding: 0;
                width: 90%;
                max-width: 500px;
                border-radius: var(--radius-2xl);
                box-shadow: var(--shadow-2xl);
                transform: translateY(-50px);
                transition: transform 0.3s ease;
                border: 1px solid var(--gray-200);
            }

            .modal.show .modal-content {
                transform: translateY(0);
            }

            .modal-header {
                padding: 2rem 2rem 1rem;
                border-bottom: 1px solid var(--gray-200);
            }

            .modal-header h2 {
                margin: 0;
                color: var(--gray-900);
                font-size: 1.5rem;
                font-weight: 700;
            }

            .modal-body {
                padding: 2rem;
            }

            .close-modal {
                color: var(--gray-400);
                float: right;
                font-size: 28px;
                font-weight: bold;
                cursor: pointer;
                position: absolute;
                right: 1.5rem;
                top: 1.5rem;
                transition: var(--transition-normal);
            }

            .close-modal:hover {
                color: var(--gray-700);
            }

            .modal-actions {
                margin-top: 2rem;
                display: flex;
                gap: 1rem;
                justify-content: center;
            }

            .feature-preview {
                background: var(--gray-50);
                padding: 1.5rem;
                border-radius: var(--radius-lg);
                margin: 1rem 0;
                border-left: 4px solid var(--primary);
            }

            .feature-preview h3 {
                margin-top: 0;
                color: var(--primary);
                font-weight: 700;
            }

            .feature-preview p {
                margin-bottom: 0;
                color: var(--gray-600);
                line-height: 1.6;
            }
            
            /* Enhanced Feature Card Modal */
            .feature-card-modal {
                display: none;
                position: fixed;
                z-index: 1000;
                left: 0;
                top: 0;
                width: 100%;
                height: 100%;
                overflow: auto;
                background-color: rgba(0, 0, 0, 0.6);
                opacity: 0;
                transition: opacity 0.3s ease;
                backdrop-filter: blur(5px);
            }
            
            .feature-card-modal.show {
                display: block;
                opacity: 1;
            }
            
            .feature-card-container {
                background: var(--white);
                margin: 5% auto;
                padding: 3rem;
                width: 90%;
                max-width: 1000px;
                border-radius: var(--radius-2xl);
                box-shadow: var(--shadow-2xl);
                position: relative;
                transform: translateY(-30px);
                transition: transform 0.3s ease;
                border: 1px solid var(--gray-200);
            }
            
            .feature-card-modal.show .feature-card-container {
                transform: translateY(0);
            }
            
            .feature-card-header {
                margin-bottom: 3rem;
                text-align: center;
            }
            
            .feature-card-header h2 {
                font-size: 2.5rem;
                font-weight: 800;
                background: var(--primary-gradient);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                margin-bottom: 1rem;
            }
            
            .feature-card-header p {
                color: var(--gray-600);
                font-size: 1.2rem;
                line-height: 1.6;
            }
            
            .feature-card-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 1.5rem;
            }
            
            .feature-item {
                background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
                border-radius: var(--radius-xl);
                padding: 2rem;
                box-shadow: var(--shadow-md);
                transition: all var(--transition-normal);
                cursor: pointer;
                border: 2px solid var(--gray-200);
                position: relative;
                overflow: hidden;
            }
            
            .feature-item::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: var(--primary-gradient);
                opacity: 0;
                transition: var(--transition-normal);
                z-index: 1;
            }
            
            .feature-item > * {
                position: relative;
                z-index: 2;
            }
            
            .feature-item:hover {
                transform: translateY(-5px);
                box-shadow: var(--shadow-xl);
                border-color: var(--primary);
            }
            
            .feature-item:hover::before {
                opacity: 0.05;
            }
            
            .feature-item-icon {
                font-size: 3rem;
                margin-bottom: 1rem;
                display: block;
            }
            
            .feature-item h3 {
                font-size: 1.3rem;
                margin-bottom: 0.75rem;
                color: var(--gray-900);
                font-weight: 700;
            }
            
            .feature-item p {
                color: var(--gray-600);
                font-size: 0.95rem;
                line-height: 1.6;
            }
            
            .close-feature-card {
                position: absolute;
                top: 1.5rem;
                right: 2rem;
                font-size: 28px;
                font-weight: bold;
                color: var(--gray-400);
                cursor: pointer;
                transition: var(--transition-normal);
            }
            
            .close-feature-card:hover {
                color: var(--gray-700);
            }
            
            /* Feature item colors */
            .bg-blue-50 {
                background: linear-gradient(135deg, var(--blue-50) 0%, #e3f2fd 100%);
                border-color: var(--blue-200);
            }
                    
            .bg-green-50 {
                background: linear-gradient(135deg, var(--green-50) 0%, #e8f5e9 100%);
                border-color: var(--green-200);
            }
            
            .bg-purple-50 {
                background: linear-gradient(135deg, var(--purple-50) 0%, #f3e5f5 100%);
                border-color: var(--purple-200);
            }
            
            .bg-yellow-50 {
                background: linear-gradient(135deg, var(--yellow-50) 0%, #fffde7 100%);
                border-color: var(--yellow-200);
            }
            
            .bg-red-50 {
                background: linear-gradient(135deg, var(--red-50) 0%, #ffebee 100%);
                border-color: var(--red-200);
            }
            
            .bg-teal-50 {
                background: linear-gradient(135deg, var(--teal-50) 0%, #e0f2f1 100%);
                border-color: var(--teal-200);
            }
            
            /* Enhanced Responsive styles */
            @media (max-width: 1024px) {
                .hero-content {
                    flex-direction: column;
                    text-align: center;
                }
                
                .hero-text {
                    padding-right: 0;
                    margin-bottom: 3rem;
                }
                
                .hero-text h1 {
                    font-size: 3rem;
                }
                
                .features-grid {
                    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                }
            }
            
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
                
                .hero {
                    padding: 6rem 0 3rem;
                }
                
                .hero-text h1 {
                    font-size: 2.5rem;
                }
                
                .section-header h2 {
                    font-size: 2rem;
                }
                
                .features,
                .how-it-works,
                .faq,
                .blog-preview,
                .cta {
                    padding: 4rem 0;
                }
                
                .feature-card-container {
                    margin: 10% auto;
                    padding: 2rem;
                }
                
                .feature-card-header h2 {
                    font-size: 2rem;
                }
                
                .feature-card-grid {
                    grid-template-columns: 1fr;
                }
                
                .steps {
                    grid-template-columns: 1fr;
                    gap: 2rem;
                }
            }
            
            @media (max-width: 480px) {
                .hero-text h1 {
                    font-size: 2rem;
                }
                
                .logo {
                    font-size: 1.25rem;
                }
                
                .logo-icon {
                    font-size: 1.5rem;
                }
                
                .section-header h2 {
                    font-size: 1.75rem;
                }
                
                .cta h2 {
                    font-size: 2rem;
                }
            }
        </style>
    </head>
    <body>
        

        <!-- Enhanced Hero Section -->
        <section class="hero parallax">
            <div class="container hero-content">
                <div class="hero-text scroll-element">
                    <h1>Your Personal Healthcare Companion</h1>
                    <p>MediAssist helps you manage your health with AI-powered symptom checking, appointment booking, medication tracking, and personalized health advice - all in one place.</p>
                    <button id="get-started-btn" class="btn btn-primary" style="margin-right: 1rem;">
                        <i class="fas fa-rocket" style="margin-right: 0.5rem;"></i>
                        Get Started
                    </button>
                    <a href="#features" class="btn btn-outline">
                        <i class="fas fa-info-circle" style="margin-right: 0.5rem;"></i>
                        Learn More
                    </a>
                </div>
                <div class="hero-image scroll-element">
                    <img src="image.png" alt="Medical professional with patient">
                </div>
            </div>
        </section>

        <!-- Enhanced Features Section -->
        <section class="features" id="features">
            <div class="container">
                <div class="section-header scroll-element">
                    <h2>Comprehensive Healthcare Solutions</h2>
                    <p>MediAssist offers a range of features designed to make healthcare management simple and effective.</p>
                </div>
                
                <div class="features-grid">
                    <div class="feature-card scroll-element" data-delay="0">
                        <div class="feature-icon">🔍</div>
                        <h3>Symptom Checker</h3>
                        <p>Check your symptoms with our AI-powered tool to get preliminary insights about your health condition.</p>
                    </div>
                    
                    <div class="feature-card scroll-element" data-delay="100">
                        <div class="feature-icon">📅</div>
                        <h3>Appointment Booking</h3>
                        <p>Schedule appointments with healthcare providers quickly and easily, with reminders and follow-ups.</p>
                    </div>
                    
                    <div class="feature-card scroll-element" data-delay="200">
                        <div class="feature-icon">💊</div>
                        <h3>Medicine Tracker</h3>
                        <p>Never miss a dose with our medication tracking system that sends timely reminders.</p>
                    </div>
                    
                    <div class="feature-card scroll-element" data-delay="300">
                        <div class="feature-icon">💬</div>
                        <h3>Health Assistant</h3>
                        <p>Chat with our AI health assistant for quick answers to your health-related questions.</p>
                    </div>
                    
                    <div class="feature-card scroll-element" data-delay="400">
                        <div class="feature-icon">📊</div>
                        <h3>Health Records</h3>
                        <p>Store and access your medical records securely in one place for better healthcare continuity.</p>
                    </div>
                    
                    <div class="feature-card scroll-element" data-delay="500">
                        <div class="feature-icon">🍎</div>
                        <h3>Diet Planning</h3>
                        <p>Get personalized diet recommendations based on your health profile and goals.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Enhanced How It Works Section -->
        <section class="how-it-works">
            <div class="container">
                <div class="section-header scroll-element">
                    <h2>How MediAssist Works</h2>
                    <p>Getting started with MediAssist is simple and straightforward. Follow these steps to take control of your health.</p>
                </div>
                
                <div class="steps">
                    <div class="step scroll-element" data-delay="0">
                        <div class="step-number">1</div>
                        <h3>Create Your Account</h3>
                        <p>Sign up for free and create your personal health profile with basic information about your health history.</p>
                    </div>
                    
                    <div class="step scroll-element" data-delay="200">
                        <div class="step-number">2</div>
                        <h3>Explore Features</h3>
                        <p>Use our symptom checker, book appointments, set medication reminders, or chat with our health assistant.</p>
                    </div>
                    
                    <div class="step scroll-element" data-delay="400">
                        <div class="step-number">3</div>
                        <h3>Manage Your Health</h3>
                        <p>Track your progress, receive personalized recommendations, and take control of your healthcare journey.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Enhanced FAQ Section -->
        <section class="faq">
            <div class="container">
                <div class="section-header scroll-element">
                    <h2>Frequently Asked Questions</h2>
                    <p>Find answers to common questions about MediAssist and how it can help you.</p>
                </div>
                
                <div class="accordion">
                    <?php foreach ($faqItems as $index => $faq): ?>
                    <div class="accordion-item scroll-element" data-delay="<?php echo $index * 100; ?>">
                        <div class="accordion-header">
                            <span style="font-weight: 600;"><?php echo htmlspecialchars($faq['question']); ?></span>
                            <span>+</span>
                        </div>
                        <div class="accordion-content">
                            <p><?php echo htmlspecialchars($faq['answer']); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Enhanced Blog Preview Section -->
        <section class="blog-preview">
            <div class="container">
                <div class="section-header scroll-element">
                    <h2>Latest Health Articles</h2>
                    <p>Stay informed with the latest health news, tips, and research findings.</p>
                </div>
                
                <div class="blog-grid">
                    <?php if (!empty($latestArticles)): ?>
                        <?php foreach ($latestArticles as $index => $article): ?>
                        <div class="blog-card scroll-element" data-delay="<?php echo $index * 150; ?>">
                            <?php 
                            $imagePath = "uploads/articles/" . htmlspecialchars($article['image']);
                            $imageUrl = file_exists($imagePath) ? $imagePath : "placeholder.png?height=200&width=350";
                            ?>
                            <img src="<?php echo $imageUrl; ?>" alt="<?php echo htmlspecialchars($article['title']); ?>"
                                onerror="this.src='placeholder.png?height=200&width=350'; this.onerror=null;">
                            <div class="blog-content">
                                <span class="blog-category"><?php echo htmlspecialchars($article['category_name']); ?></span>
                                <h3><?php echo htmlspecialchars($article['title']); ?></h3>
                                <p><?php echo htmlspecialchars(substr($article['excerpt'], 0, 150)) . '...'; ?></p>
                                <div class="blog-meta">
                                    <span><i class="fas fa-calendar" style="margin-right: 0.5rem;"></i><?php echo date('M d, Y', strtotime($article['created_at'])); ?></span>
                                    <span><i class="fas fa-clock" style="margin-right: 0.5rem;"></i><?php echo $article['read_time']; ?> min read</span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Fallback content if no articles are found -->
                        <div class="blog-card scroll-element">
                            <img src="placeholder.png?height=200&width=350" alt="Placeholder">
                            <div class="blog-content">
                                <span class="blog-category">Health</span>
                                <h3>No articles available</h3>
                                <p>Check back soon for new health articles and updates.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div style="text-align: center; margin-top: 3rem;" class="scroll-element">
                    <a href="health-articles.php" class="btn btn-primary">
                        <i class="fas fa-newspaper" style="margin-right: 0.5rem;"></i>
                        View All Articles
                    </a>
                </div>
            </div>
        </section>

        <!-- Enhanced CTA Section -->
        <?php if (!$isLoggedIn): ?>
        <section class="cta parallax">
            <div class="container">
                <div class="cta-content scroll-element">
                    <h2>Take Control of Your Health Today</h2>
                    <p>Join thousands of users who are managing their health more effectively with MediAssist. Our platform is secure, easy to use, and designed with your health in mind.</p>
                    <a href="login.php" class="btn">
                        <i class="fas fa-user-plus" style="margin-right: 0.5rem;"></i>
                        Create Free Account
                    </a>
                </div>
            </div>
        </section>
        <?php endif; ?>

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

        <!-- Enhanced Login Required Modal -->
        <div id="loginRequiredModal" class="modal">
            <div class="modal-content">
                <span class="close-modal">&times;</span>
                <div class="modal-header">
                    <h2><i class="fas fa-lock" style="margin-right: 0.5rem; color: var(--primary);"></i>Login Required</h2>
                </div>
                <div class="modal-body">
                    <p>You need to login or create an account to access this feature.</p>
                    <div id="featureInfo" class="feature-preview">
                        <!-- Feature info will be inserted here -->
                    </div>
                    <div class="modal-actions">
                        <a href="login.php" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt" style="margin-right: 0.5rem;"></i>
                            Login
                        </a>
                        <a href="login.php?action=signup" class="btn btn-outline">
                            <i class="fas fa-user-plus" style="margin-right: 0.5rem;"></i>
                            Sign Up
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Enhanced Feature Card Modal -->
        <div id="featureCardModal" class="feature-card-modal">
            <div class="feature-card-container">
                <span class="close-feature-card">&times;</span>
                <div class="feature-card-header">
                    <h2>Choose a Feature to Get Started</h2>
                    <p>Select one of our healthcare tools to begin your health journey</p>
                </div>
                <div class="feature-card-grid">
                    <?php foreach ($features as $feature): ?>
                    <div class="feature-item <?php echo $feature['color']; ?>" data-url="<?php echo $feature['url']; ?>">
                        <div class="feature-item-icon"><?php echo $feature['icon']; ?></div>
                        <h3><?php echo htmlspecialchars($feature['title']); ?></h3>
                        <p><?php echo htmlspecialchars($feature['description']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <script>
            // Enhanced scroll animation functionality
            document.addEventListener('DOMContentLoaded', function() {
                // Make hero elements visible immediately
                document.querySelector('.hero-text').classList.add('visible');
                document.querySelector('.hero-image').classList.add('visible');
                
                // Function to check if element is in viewport
                function isInViewport(element) {
                    const rect = element.getBoundingClientRect();
                    return (
                        rect.top <= (window.innerHeight || document.documentElement.clientHeight) * 0.85 &&
                        rect.bottom >= 0
                    );
                }
                
                // Function to handle scroll animations
                function handleScrollAnimations() {
                    const scrollElements = document.querySelectorAll('.scroll-element');
                    
                    scrollElements.forEach(element => {
                        if (isInViewport(element) && !element.classList.contains('visible')) {
                            // Get delay if specified
                            const delay = element.getAttribute('data-delay') || 0;
                            
                            // Add visible class after delay
                            setTimeout(() => {
                                element.classList.add('visible');
                            }, delay);
                        }
                    });
                    
                    // Enhanced parallax effect for backgrounds
                    document.querySelectorAll('.parallax').forEach(parallax => {
                        const scrollPosition = window.pageYOffset;
                        const parallaxSpeed = 0.3;
                        
                        // Move the section based on scroll position
                        if (parallax.classList.contains('cta')) {
                            parallax.style.backgroundPositionY = (scrollPosition - parallax.offsetTop) * parallaxSpeed + 'px';
                        }
                    });
                }
                
                // Initial check for elements in viewport
                handleScrollAnimations();
                
                // Listen for scroll events with throttling
                let ticking = false;
                window.addEventListener('scroll', function() {
                    if (!ticking) {
                        requestAnimationFrame(function() {
                            handleScrollAnimations();
                            ticking = false;
                        });
                        ticking = true;
                    }
                });
                
                // Enhanced accordion functionality
                document.querySelectorAll('.accordion-header').forEach(button => {
                    button.addEventListener('click', () => {
                        const content = button.nextElementSibling;
                        const isActive = content.classList.contains('active');
                        
                        // Close all other accordion items
                        document.querySelectorAll('.accordion-content').forEach(item => {
                            item.classList.remove('active');
                        });
                        document.querySelectorAll('.accordion-header span:last-child').forEach(icon => {
                            icon.textContent = '+';
                        });
                        
                        // Toggle current item
                        if (!isActive) {
                            content.classList.add('active');
                            button.querySelector('span:last-child').textContent = '-';
                        }
                    });
                });
                
                // Enhanced mobile menu toggle
                document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
                    const nav = document.querySelector('nav ul');
                    const isVisible = nav.style.display === 'flex';
                    
                    if (isVisible) {
                        nav.style.display = 'none';
                    } else {
                        nav.style.display = 'flex';
                        nav.style.flexDirection = 'column';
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
                        nav.style.gap = '0.5rem';
                    }
                });

                // Feature access restriction for non-logged-in users
                const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
                const featureLinks = document.querySelectorAll('a[href$=".php"]:not([href="index.php"]):not([href="login.php"]):not([href="logout.php"])');
                const loginModal = document.getElementById('loginRequiredModal');
                const closeLoginModal = document.querySelector('.close-modal');
                const featureInfo = document.getElementById('featureInfo');

                // Enhanced Feature Card Modal
                const featureCardModal = document.getElementById('featureCardModal');
                const getStartedBtn = document.getElementById('get-started-btn');
                const closeFeatureCard = document.querySelector('.close-feature-card');
                const featureItems = document.querySelectorAll('.feature-item');

                // Feature information
                const featureDetails = {
                    'symptom-checker.php': {
                        title: 'Symptom Checker',
                        description: 'Check your symptoms with our AI-powered tool to get preliminary insights about your health condition.',
                        icon: '🔍'
                    },
                    'book-appointment.php': {
                        title: 'Appointment Booking',
                        description: 'Schedule appointments with healthcare providers quickly and easily, with reminders and follow-ups.',
                        icon: '📅'
                    },
                    'health-articles.php': {
                        title: 'Health Articles',
                        description: 'Stay informed with the latest health news, tips, and research findings.',
                        icon: '📚'
                    },
                    'chatbot.php': {
                        title: 'Health Assistant',
                        description: 'Chat with our AI health assistant for quick answers to your health-related questions.',
                        icon: '💬'
                    },
                    'medicine-tracker-spa.php': {
                        title: 'Medicine Tracker',
                        description: 'Never miss a dose with our medication tracking system that sends timely reminders.',
                        icon: '💊'
                    },
                    'diet-plan.php': {
                        title: 'Diet Planning',
                        description: 'Get personalized diet recommendations based on your health profile and goals.',
                        icon: '🍎'
                    }
                };

                // Open Feature Card Modal when Get Started button is clicked
                getStartedBtn.addEventListener('click', function() {
                    if (!isLoggedIn) {
                        // Hide modal before redirect
                        featureCardModal.classList.remove('show');
                        featureCardModal.style.display = 'none';

                        // Optional: Wait a tiny delay to apply hiding before redirect
                        setTimeout(() => {
                            window.location.href = 'login.php';
                        }, 10);

                        return; // Stop further execution
                    }

                    featureCardModal.style.display = 'block';
                    setTimeout(() => {
                        featureCardModal.classList.add('show');
                    }, 10);
                });

                // Close Feature Card Modal
                closeFeatureCard.addEventListener('click', function() {
                    featureCardModal.classList.remove('show');
                    setTimeout(() => {
                        featureCardModal.style.display = 'none';
                    }, 300);
                });

                // Handle feature item clicks
                featureItems.forEach(item => {
                    item.addEventListener('click', function() {
                        const url = this.getAttribute('data-url');
                        window.location.href = url;
                    });
                });

                // Add event listeners to feature links
                featureLinks.forEach(link => {
                    link.addEventListener('click', function(e) {
                        if (!isLoggedIn) {
                            e.preventDefault();
                            const href = this.getAttribute('href');
                            
                            // Find feature details
                            let feature = featureDetails[href] || {
                                title: 'MediAssist Feature',
                                description: 'Access this feature by logging in to your account.',
                                icon: '🏥'
                            };
                            
                            // Update modal content
                            featureInfo.innerHTML = `
                                <div style="display: flex; align-items: center; margin-bottom: 10px;">
                                    <span style="font-size: 2rem; margin-right: 15px;">${feature.icon}</span>
                                    <h3>${feature.title}</h3>
                                </div>
                                <p>${feature.description}</p>
                            `;
                            
                            // Show modal
                            loginModal.style.display = 'block';
                            setTimeout(() => {
                                loginModal.classList.add('show');
                            }, 10);
                        }
                    });
                });

                // Close login modal
                closeLoginModal.addEventListener('click', function() {
                    loginModal.classList.remove('show');
                    setTimeout(() => {
                        loginModal.style.display = 'none';
                    }, 300);
                });

                // Close modals when clicking outside
                window.addEventListener('click', function(e) {
                    if (e.target === loginModal) {
                        loginModal.classList.remove('show');
                        setTimeout(() => {
                            loginModal.style.display = 'none';
                        }, 300);
                    }
                    
                    if (e.target === featureCardModal) {
                        featureCardModal.classList.remove('show');
                        setTimeout(() => {
                            featureCardModal.style.display = 'none';
                        }, 300);
                    }
                });

                // Enhanced smooth scrolling for anchor links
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
            });
        </script>
    </body>
    </html>