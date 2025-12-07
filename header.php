<?php



// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';


// Include database connection
require_once 'config.php';
require_once 'article-functions.php';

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
        
        .user-menu {
            display: flex;
            align-items: center;

        }
        
        .user-menu span {
            font-weight: 500;
            color: var(--gray-700);
            padding: 0.5rem 1rem;
            background: var(--gray-100);
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            margin-bottom:2px;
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
        
        .cta .btn1 {
            background: var(--white);
            color: var(--primary);
            font-weight: 700;
            padding: 1rem 2rem;
            font-size: 1.1rem;
            box-shadow: var(--shadow-lg);
        }
        
        .cta .btn1:hover {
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
            
            .mobile-menu-btn1 {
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
                <a href="login.php" class="btn1 btn1-outline-login">Login</a>
                <?php endif; ?>
                
                <button class="mobile-menu-btn">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </header>
