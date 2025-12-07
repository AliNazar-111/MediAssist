<?php
// Start session
session_start();
require_once 'headers/header_for_health_article.php';
// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

// Include database connection
require_once 'config.php';
require_once 'article-functions.php';

// Get search query if any
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Get category filter if any
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : null;

// Get articles based on search, category, or get all
if (!empty($search)) {
    $articles = searchArticles($conn, $search);
    $pageTitle = "Search Results for: " . htmlspecialchars($search);
} else if ($categoryId !== null) {
    // Get articles with pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $articlesPerPage = 12;
    $offset = ($page - 1) * $articlesPerPage;
    
    $articles = getArticles($conn, $articlesPerPage, $offset, $categoryId);
    $totalArticles = countArticles($conn, $categoryId);
    $totalPages = ceil($totalArticles / $articlesPerPage);
    
    // Get category name for title
    $categoryName = getCategoryName($conn, $categoryId);
    $pageTitle = htmlspecialchars($categoryName) . " Articles";
} else {
    // Get articles with pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $articlesPerPage = 12;
    $offset = ($page - 1) * $articlesPerPage;
    
    $articles = getArticles($conn, $articlesPerPage, $offset);
    $totalArticles = countArticles($conn);
    $totalPages = ceil($totalArticles / $articlesPerPage);
    
    $pageTitle = "Health Articles";
}

function getCategoryName($conn, $categoryId) {
    $sql = "SELECT name FROM categories WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(1, $categoryId, PDO::PARAM_INT);
    $stmt->execute();
    
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['name'] : 'Unknown';
}

// Get categories
$categories = getCategories($conn);

// Debug: Check if articles are being fetched
if (empty($articles)) {
    error_log("No articles found. Check database connection and article-functions.php");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - MediAssist</title>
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
        

        /* Enhanced Header styles */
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
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 0rem;
        }
        
        .user-menu span {
            font-weight: 500;
            color: var(--gray-700);
            padding: 0.5rem 1rem;
            background: var(--gray-100);
            border-radius: var(--radius-full);
            font-size: 0.9rem;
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
        
      
        /* Enhanced Admin bar */
        .admin-bar {
            background: var(--success);
            color: var(--white);
            padding: 0.75rem 0;
            text-align: center;
            font-weight: 600;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 101;
            box-shadow: var(--shadow-sm);
        }
        
        .admin-bar a {
            color: var(--white);
            text-decoration: underline;
            font-weight: 600;
        }
        
        .admin-bar + header {
            margin-top: 3rem;
        }
        
        /* Enhanced Page header */
        .page-header {
            background: linear-gradient(135deg, var(--primary-gradient), var(--accent-gradient));
            padding: 6rem 0 3rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .admin-bar + header + .page-header {
            padding-top: 9rem;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 8s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(180deg); }
        }
        
        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--primary-gradient);
            font-weight: 800;
            position: relative;
            z-index: 2;
        }
        
        .page-header p {
            font-size: 1.1rem;
            color: var(--primary-gradient);
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
            position: relative;
            z-index: 2;
        }
        .page-header h1{
        background:  var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        }

        /* Enhanced Search bar */
        .search-bar {
            margin: -1.5rem auto 2rem;
            max-width: 500px;
            position: relative;
            z-index: 10;
        }
        
        .search-form {
            display: flex;
            background: var(--white);
            box-shadow: var(--shadow-xl);
            border-radius: var(--radius-xl);
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }
        
        .search-input {
            flex: 1;
            padding: 1rem 1.25rem;
            border: none;
            font-size: 0.95rem;
            outline: none;
            font-family: 'Inter', sans-serif;
            background: var(--white);
        }
        
        .search-input::placeholder {
            color: var(--gray-400);
        }
        
        .search-button {
            background: var(--primary-gradient);
            color: var(--white);
            border: none;
            padding: 0 1.5rem;
            cursor: pointer;
            transition: var(--transition-normal);
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        
        .search-button:hover {
            background: var(--primary-dark);
            transform: scale(1.02);
        }
        
        /* Enhanced Filter bar */
        .filter-bar {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            margin-bottom: 2rem;
            justify-content: center;
        }
        
        .filter-button {
            background: var(--white);
            border: 2px solid var(--gray-200);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            cursor: pointer;
            font-size: 0.85rem;
            transition: var(--transition-normal);
            color: var(--gray-700);
            text-decoration: none;
            font-weight: 500;
            box-shadow: var(--shadow-sm);
        }
        
        .filter-button:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }
        
        .filter-button.active {
            background: var(--primary-gradient);
            color: var(--white);
            border-color: var(--primary);
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }
        
        /* Enhanced Articles container */
        .articles-container {
            padding: 3rem 0;
            background: transparent;
        }
        
        .articles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .article-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: all var(--transition-normal);
            opacity: 1 !important; /* Force visibility */
            border: 1px solid var(--gray-200);
            position: relative;
            height: fit-content;
            animation: fadeInUp 0.6s ease forwards;
        }
        
        .article-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }
        
        .article-card img {
            width: 100%;
            height: 160px;
            object-fit: cover;
            transition: var(--transition-normal);
            display: block;
        }
        
        .article-card:hover img {
            transform: scale(1.03);
        }
        
        .article-content {
            padding: 1.25rem;
            background: var(--white);
        }
        
        .article-category {
            display: inline-block;
            background: var(--primary-light);
            color: var(--primary-dark);
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.7rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .article-content h3 {
            font-size: 1.1rem;
            margin-bottom: 0.75rem;
            color: var(--gray-900) !important; /* Force color */
            font-weight: 700;
            line-height: 1.4;
            display: block; /* Ensure it's visible */
        }
        
        .article-content p {
            color: var(--gray-600) !important; /* Force color */
            margin-bottom: 1rem;
            line-height: 1.6;
            font-size: 0.9rem;
            display: block; /* Ensure it's visible */
        }
        
        .article-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: var(--gray-500);
            font-size: 0.8rem;
        }
        
        .article-meta-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .article-meta-left span {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .article-meta a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition-normal);
            display: flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.8rem;
        }
        
        .article-meta a:hover {
            color: var(--primary-dark);
            transform: translateX(2px);
        }
        
        /* Section title for articles */
        .section-title {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .section-title h2 {
            font-size: 2rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .section-title p {
            color: var(--gray-600);
            font-size: 1rem;
        }
        
        /* Debug styles for troubleshooting */
        .debug-info {
            background: var(--warning-light);
            border: 2px solid var(--warning);
            border-radius: var(--radius-lg);
            padding: 1rem;
            margin: 2rem 0;
            color: var(--dark);
        }
        
        /* Enhanced Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 2.5rem;
            gap: 0.5rem;
        }
        
        .pagination-item {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: var(--radius-md);
            background: var(--white);
            color: var(--gray-700);
            text-decoration: none;
            transition: var(--transition-normal);
            font-weight: 600;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-200);
            font-size: 0.9rem;
        }
        
        .pagination-item:hover {
            background: var(--primary);
            color: var(--white);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }
        
        .pagination-item.active {
            background: var(--primary-gradient);
            color: var(--white);
            box-shadow: var(--shadow-lg);
        }
        
        /* Enhanced No results */
        .no-results {
            text-align: center;
            padding: 3rem 2rem;
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--gray-200);
        }
        
        .no-results h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--gray-900);
            font-weight: 700;
        }
        
        .no-results p {
            color: var(--gray-600);
            font-size: 1rem;
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .no-results a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        
        .no-results a:hover {
            text-decoration: underline;
        }
        
        /* Enhanced Submit article */
        .submit-article {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            padding: 2.5rem;
            margin-top: 2.5rem;
            border-radius: var(--radius-xl);
            text-align: center;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .submit-article::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--primary-gradient);
            opacity: 0.05;
            z-index: 1;
        }
        
        .submit-article > * {
            position: relative;
            z-index: 2;
        }
        
        .submit-article h3 {
            font-size: 1.5rem;
            margin-bottom: 0.75rem;
            color: var(--gray-900);
            font-weight: 700;
        }
        
        .submit-article p {
            color: var(--gray-600);
            font-size: 1rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        @keyframes fadeInUp {
            0% {
                opacity: 0;
                transform: translateY(20px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Enhanced animation delays */
        .article-card:nth-child(1) { animation-delay: 0.1s; }
        .article-card:nth-child(2) { animation-delay: 0.15s; }
        .article-card:nth-child(3) { animation-delay: 0.2s; }
        .article-card:nth-child(4) { animation-delay: 0.25s; }
        .article-card:nth-child(5) { animation-delay: 0.3s; }
        .article-card:nth-child(6) { animation-delay: 0.35s; }
        .article-card:nth-child(7) { animation-delay: 0.4s; }
        .article-card:nth-child(8) { animation-delay: 0.45s; }
        .article-card:nth-child(9) { animation-delay: 0.5s; }
        .article-card:nth-child(10) { animation-delay: 0.55s; }
        .article-card:nth-child(11) { animation-delay: 0.6s; }
        .article-card:nth-child(12) { animation-delay: 0.65s; }
        
        /* Enhanced Footer */
        footer {
            background: var(--gray-900);
            color: var(--white);
            padding: 4rem 0 2rem;
            margin-top: 3rem;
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
        
        /* Enhanced Responsive styles */
        @media (max-width: 1024px) {
            .articles-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            }
            
            .page-header h1 {
                font-size: 2.5rem;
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
            
            .articles-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 1rem;
            }
            
            .page-header {
                padding: 5rem 0 2.5rem;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .search-bar {
                margin: -1rem auto 1.5rem;
            }
            
            .filter-bar {
                gap: 0.5rem;
            }
            
            .filter-button {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
            }
            
            .article-content {
                padding: 1rem;
            }
            
            .submit-article {
                padding: 2rem;
            }
        }
        
        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 1.75rem;
            }
            
            .logo {
                font-size: 1.25rem;
            }
            
            .logo-icon {
                font-size: 1.5rem;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .search-button {
                padding: 0.75rem;
                justify-content: center;
            }
            
            .articles-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php if ($isAdmin): ?>
    <div class="admin-bar">
        <i class="fas fa-crown" style="margin-right: 0.5rem;"></i>
        Admin Mode - <a href="admin/add-article.php">Add New Article</a>
    </div>
    <?php endif; ?>

    <!-- Enhanced Header -->
   

    <!-- Enhanced Page Header -->
    <section class="page-header">
        <div class="container">
            <h1><?php echo $pageTitle; ?></h1>
            <p>Stay informed with the latest health news, tips, and research findings from medical professionals.</p>
        </div>
    </section>

    <!-- Enhanced Search Bar -->
    <div class="container">
        <div class="search-bar">
            <form action="health-articles.php" method="GET" class="search-form">
                <input 
                    type="text" 
                    name="search" 
                    class="search-input" 
                    placeholder="Search articles..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                >
                <button type="submit" class="search-button">
                    <i class="fas fa-search"></i>
                    Search
                </button>
            </form>
        </div>
    </div>

    <!-- Enhanced Filter Bar -->
    <div class="container">
        <div class="filter-bar">
            <a href="health-articles.php" class="filter-button <?php echo empty($_GET['category']) ? 'active' : ''; ?>">
                <i class="fas fa-th-large" style="margin-right: 0.5rem;"></i>
                All
            </a>
            <?php foreach ($categories as $category): ?>
                <a 
                    href="health-articles.php?category=<?php echo urlencode($category['id']); ?>" 
                    class="filter-button <?php echo (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'active' : ''; ?>"
                >
                    <?php echo htmlspecialchars($category['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Enhanced Articles Section -->
    <section class="articles-container">
        <div class="container">
            <?php if (!empty($articles)): ?>
                <!-- Section Title -->
                <div class="section-title">
                    <h2>Latest Health Articles</h2>
                    <p>Discover expert insights and evidence-based information</p>
                </div>
                
                <div class="articles-grid">
                    <?php foreach ($articles as $index => $article): ?>
                        <div class="article-card">
                            <?php 
                            $imagePath = "uploads/articles/" . htmlspecialchars($article['image']);
                            $imageUrl = file_exists($imagePath) ? $imagePath : "https://via.placeholder.com/300x160/667eea/ffffff?text=Health+Article";
                            ?>
                            <img src="<?php echo $imageUrl; ?>" alt="<?php echo htmlspecialchars($article['title']); ?>" 
                                 onerror="this.src='https://via.placeholder.com/300x160/667eea/ffffff?text=Health+Article';">
                            <div class="article-content">
                                <span class="article-category"><?php echo htmlspecialchars($article['category_name'] ?? 'Health'); ?></span>
                                <h3><?php echo htmlspecialchars($article['title'] ?? 'Article Title'); ?></h3>
                                <p><?php echo htmlspecialchars(substr($article['excerpt'] ?? 'Article excerpt...', 0, 120)) . '...'; ?></p>
                                <div class="article-meta">
                                    <div class="article-meta-left">
                                        <span>
                                            <i class="fas fa-calendar-alt"></i>
                                            <?php echo date('M d', strtotime($article['created_at'] ?? 'now')); ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-clock"></i>
                                            <?php echo htmlspecialchars($article['read_time'] ?? '5'); ?>m
                                        </span>
                                    </div>
                                    <a href="article.php?id=<?php echo $article['id'] ?? '#'; ?>">
                                        Read
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Enhanced Pagination -->
                <?php if (empty($search) && isset($totalPages) && $totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo ($page - 1); ?><?php echo $categoryId !== null ? '&category=' . $categoryId : ''; ?>" class="pagination-item">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?><?php echo $categoryId !== null ? '&category=' . $categoryId : ''; ?>" class="pagination-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo ($page + 1); ?><?php echo $categoryId !== null ? '&category=' . $categoryId : ''; ?>" class="pagination-item">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
              
                
                <div class="no-results">
                    <h3>
                        <i class="fas fa-search" style="margin-right: 0.5rem; color: var(--gray-400);"></i>
                        No articles found
                    </h3>
                    <?php if (!empty($search)): ?>
                        <p>We couldn't find any articles matching your search: "<strong><?php echo htmlspecialchars($search); ?></strong>"</p>
                        <p>Try using different keywords or <a href="health-articles.php">view all articles</a>.</p>
                    <?php else: ?>
                        <p>There are no articles available at the moment. Please check back later.</p>
                        <p>Make sure your database has articles and the article-functions.php file is working correctly.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Enhanced Submit Article Section -->
            <div class="submit-article">
                <?php if ($isAdmin): ?>
                    <h3>
                        <i class="fas fa-file-medical" style="margin-right: 0.5rem; color: var(--primary);"></i>
                        Article Submissions
                    </h3>
                    <?php
                    // Get count of pending article submissions
                    try {
                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM article_submissions WHERE status = 'pending'");
                        $stmt->execute();
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                        $pendingCount = $result['count'];
                    } catch (Exception $e) {
                        $pendingCount = 0;
                    }
                    ?>
                    <p>There <?php echo $pendingCount == 1 ? 'is' : 'are'; ?> currently <strong><?php echo $pendingCount; ?></strong> pending article <?php echo $pendingCount == 1 ? 'submission' : 'submissions'; ?> waiting for review.</p>
                    <a href="admin/view-article-submissions.php" class="btn btn-primary" style="margin-top: 1.5rem;">
                        <i class="fas fa-tasks" style="margin-right: 0.5rem;"></i>
                        Manage Submissions
                    </a>
                <?php else: ?>
                    <h3>
                        <i class="fas fa-lightbulb" style="margin-right: 0.5rem; color: var(--warning);"></i>
                        Have a health article idea?
                    </h3>
                    <p>We welcome contributions from our users. If you have knowledge or experience you'd like to share, we'd love to hear from you!</p>
                    <a href="submit-article.php" class="btn btn-primary" style="margin-top: 1.5rem;">
                        <i class="fas fa-pen-fancy" style="margin-right: 0.5rem;"></i>
                        Submit Article Idea
                    </a>
                <?php endif; ?>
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
        document.addEventListener('DOMContentLoaded', function() {
            // Enhanced mobile menu toggle
            document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
                const navLinks = document.querySelector('nav ul');
                
                if (navLinks.style.display === 'flex') {
                    navLinks.style.display = 'none';
                } else {
                    navLinks.style.display = 'flex';
                    navLinks.style.flexDirection = 'column';
                    navLinks.style.position = 'absolute';
                    navLinks.style.top = '100%';
                    navLinks.style.left = '0';
                    navLinks.style.width = '100%';
                    navLinks.style.backgroundColor = 'rgba(255, 255, 255, 0.95)';
                    navLinks.style.backdropFilter = 'blur(20px)';
                    navLinks.style.padding = '1rem';
                    navLinks.style.boxShadow = 'var(--shadow-lg)';
                    navLinks.style.zIndex = '50';
                    navLinks.style.borderRadius = '0 0 var(--radius-lg) var(--radius-lg)';
                    navLinks.style.gap = '0.5rem';
                }
            });
        });
    </script>
</body>
</html>