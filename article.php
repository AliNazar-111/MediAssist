<?php
// Start session
session_start();
require_once 'headers/header_for_health_article.php';
// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

// Include database connection and functions
require_once 'config.php';
require_once 'article-functions.php';

// Get article ID from URL
$articleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($articleId <= 0) {
    header("Location: health-articles.php");
    exit;
}

// Get article details
$article = getArticleById($conn, $articleId);

// If article doesn't exist, redirect to articles page
if (!$article) {
    header("Location: health-articles.php");
    exit;
}

// Increment view count
incrementArticleViews($conn, $articleId);

// Get related articles
$relatedArticles = getRelatedArticles($conn, $article['category_id'], $articleId, 3);

// Get popular articles
$popularArticles = getPopularArticles($conn, 4);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($article['title']); ?> - MediAssist</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root {
        --primary: #667eea;
        --primary-dark: #5a67d8;
        --primary-light: #e6f3ff;
        --secondary: #f093fb;
        --accent: #4facfe;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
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
    }
    
    
    
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.75rem 1.5rem;
        font-size: 0.95rem;
        font-weight: 600;
        border-radius: 0.75rem;
        text-decoration: none;
        transition: all 0.3s ease;
        cursor: pointer;
        border: none;
    }
    
    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
    
    .btn-primary {
        background: linear-gradient(135deg, var(--primary) 0%, #764ba2 100%);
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
    
    
    /* Admin bar */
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
    }
    
    .admin-bar a {
        color: var(--white);
        text-decoration: underline;
        font-weight: 600;
    }
    
    .admin-bar + header {
        margin-top: 3rem;
    }
    
    /* CRITICAL: Article Header - This was missing! */
    .article-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #4facfe 100%);
        padding: 8rem 0 4rem;
        position: relative;
        overflow: hidden;
        margin-top: 1rem; /* Space for fixed header */
    }
    
    .admin-bar ~ .article-header {
        margin-top: 8rem; /* Extra space when admin bar is present */
    }
    
    .article-header::before {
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
    
    .article-header-content {
        max-width: 900px;
        margin: 0 auto;
        position: relative;
        z-index: 2;
    }
    
    .article-meta-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .article-category {
        display: inline-flex;
        align-items: center;
        background: rgba(255, 255, 255, 0.2);
        color: var(--white);
        padding: 0.5rem 1rem;
        border-radius: 9999px;
        font-size: 0.875rem;
        font-weight: 600;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }
    
    .article-date {
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.95rem;
        font-weight: 500;
    }
    
    .article-title {
        font-size: 3rem;
        line-height: 1.2;
        margin-bottom: 1.5rem;
        color: var(--white);
        font-weight: 800;
    }
    
    .article-excerpt {
        font-size: 1.25rem;
        color: rgba(255, 255, 255, 0.9);
        margin-bottom: 2rem;
        font-weight: 400;
        line-height: 1.6;
    }
    
    .article-meta-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 1.5rem;
        border-top: 1px solid rgba(255, 255, 255, 0.2);
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.95rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .article-author {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .article-author img {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid rgba(255, 255, 255, 0.3);
    }
    
    .article-read-time {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: rgba(255, 255, 255, 0.1);
        padding: 0.5rem 1rem;
        border-radius: 9999px;
        backdrop-filter: blur(10px);
    }
    
    /* Featured Image */
    .article-featured-image {
        margin: -2rem auto 0;
        text-align: center;
        max-height: 600px;
        overflow: hidden;
        border-radius: 1.5rem;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        position: relative;
        z-index: 10;
    }
    
    .article-featured-image img {
        width: 100%;
        height: auto;
        object-fit: cover;
        transition: all 0.5s ease;
    }
    
    .article-featured-image:hover img {
        transform: scale(1.02);
    }
    
    /* Content Container */
    .article-content-container {
        padding: 4rem 0;
        background: var(--white);
        margin-top: 2rem;
        border-radius: 1.5rem 1.5rem 0 0;
        position: relative;
        z-index: 5;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .article-content-wrapper {
        display: grid;
        grid-template-columns: 1fr 350px;
        gap: 4rem;
        max-width: 1200px;
        margin: 0 auto;
    }
    
    /* Article Content */
    .article-content {
        font-size: 1.125rem;
        line-height: 1.8;
        color: var(--gray-800);
        background: var(--white);
        padding: 2rem;
        border-radius: 1rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        border: 1px solid var(--gray-200);
    }
    
    .article-content h2 {
        font-size: 2rem;
        margin: 3rem 0 1.5rem;
        color: var(--primary);
        font-weight: 700;
    }
    
    .article-content h3 {
        font-size: 1.5rem;
        margin: 2rem 0 1rem;
        color: var(--gray-900);
        font-weight: 600;
    }
    
    .article-content p {
        margin-bottom: 1.5rem;
    }
    
    .article-content ul, .article-content ol {
        margin-bottom: 1.5rem;
        padding-left: 2rem;
    }
    
    .article-content li {
        margin-bottom: 0.75rem;
    }
    
    .article-content img {
        max-width: 100%;
        border-radius: 0.75rem;
        margin: 2rem 0;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
    
    .article-content blockquote {
        padding: 2rem;
        background: linear-gradient(135deg, var(--primary-light) 0%, #e0f7ff 100%);
        border-left: 4px solid var(--primary);
        margin: 2rem 0;
        font-style: italic;
        border-radius: 0.75rem;
        position: relative;
    }
    
    .article-content blockquote::before {
        content: '"';
        font-size: 4rem;
        color: var(--primary);
        position: absolute;
        top: -0.5rem;
        left: 1rem;
        font-family: serif;
    }
    
    /* Print Button */
    .print-button {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: linear-gradient(135deg, var(--primary) 0%, #764ba2 100%);
        color: var(--white);
        padding: 0.75rem 1.5rem;
        border-radius: 0.75rem;
        text-decoration: none;
        font-size: 0.95rem;
        margin-top: 2rem;
        transition: all 0.3s ease;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .print-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    /* Sidebar */
    .article-sidebar {
        position: sticky;
        top: 6rem;
        height: fit-content;
    }
    
    .sidebar-section {
        background: var(--white);
        border-radius: 1rem;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        padding: 2rem;
        margin-bottom: 2rem;
        border: 1px solid var(--gray-200);
        transition: all 0.3s ease;
    }
    
    .sidebar-section:hover {
        transform: translateY(-2px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .sidebar-section h3 {
        font-size: 1.25rem;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--gray-100);
        color: var(--primary);
        font-weight: 700;
    }
    
    /* Share Buttons */
    .share-buttons {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    
    .share-button {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 50px;
        height: 50px;
        border-radius: 0.75rem;
        background: var(--gray-100);
        color: var(--gray-600);
        text-decoration: none;
        transition: all 0.3s ease;
        border: 1px solid var(--gray-200);
    }
    
    /* .share-button:hover {
        background: var(--primary);
        color: var(--white);
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    } */
    
.share-button.facebook:hover {
  background: #3b5998; /* Facebook blue */
  color : var(--white);
  transform: translateY(-2px);
  box-shadow: 0 10px 15px -3px rgba(59, 89, 152, 0.4);
}

.share-button.twitter:hover {
  background: #1da1f2; /* Twitter blue */
  color : var(--white);
  transform: translateY(-2px);
  box-shadow: 0 10px 15px -3px rgba(29, 161, 242, 0.4);
}

.share-button.linkedin:hover {
  background: #0077b5; /* LinkedIn blue */
  color : var(--white);
  transform: translateY(-2px);
  box-shadow: 0 10px 15px -3px rgba(0, 119, 181, 0.4);
}

.share-button.email:hover {
  background: #dd4b39; /* Gmail red */
  color : var(--white);
  transform: translateY(-2px);
  box-shadow: 0 10px 15px -3px rgba(221, 75, 57, 0.4);
}
    /* Popular Articles */
    .popular-articles-list {
        list-style: none;
    }
    
    .popular-article-item {
        display: flex;
        margin-bottom: 1.5rem;
        padding: 1rem;
        border-radius: 0.75rem;
        transition: all 0.3s ease;
        border: 1px solid var(--gray-200);
        background: var(--gray-50);
    }
    
    .popular-article-item:last-child {
        margin-bottom: 0;
    }
    
    .popular-article-item:hover {
        transform: translateX(4px);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        background: var(--primary-light);
    }
    
    .popular-article-image {
        width: 80px;
        height: 80px;
        border-radius: 0.75rem;
        overflow: hidden;
        margin-right: 1rem;
        flex-shrink: 0;
    }
    
    .popular-article-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: all 0.3s ease;
    }
    
    .popular-article-item:hover .popular-article-image img {
        transform: scale(1.1);
    }
    
    .popular-article-content h4 {
        font-size: 1rem;
        margin-bottom: 0.5rem;
        line-height: 1.4;
    }
    
    .popular-article-content a {
        text-decoration: none;
        color: var(--gray-800);
        transition: all 0.3s ease;
        font-weight: 600;
    }
    
    .popular-article-content a:hover {
        color: var(--primary);
    }
    
    .popular-article-meta {
        font-size: 0.875rem;
        color: var(--gray-500);
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }
    
    /* Related Articles */
    .related-articles {
        margin-top: 4rem;
        padding: 4rem 0;
        background: var(--white);
        border-radius: 1.5rem;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        border: 1px solid var(--gray-200);
    }
    
    .related-articles-title {
        font-size: 2.5rem;
        margin-bottom: 3rem;
        text-align: center;
        font-weight: 800;
        color: var(--primary);
    }
    
    .related-articles-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
    }
    
    .related-article-card {
        background: var(--white);
        border-radius: 1rem;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        border: 1px solid var(--gray-200);
    }
    
    .related-article-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .related-article-image {
        height: 200px;
        overflow: hidden;
        position: relative;
    }
    
    .related-article-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: all 0.3s ease;
    }
    
    .related-article-card:hover .related-article-image img {
        transform: scale(1.05);
    }
    
    .related-article-content {
        padding: 1.5rem;
    }
    
    .related-article-content h3 {
        font-size: 1.25rem;
        margin-bottom: 1rem;
        line-height: 1.4;
    }
    
    .related-article-content a {
        text-decoration: none;
        color: var(--gray-900);
        transition: all 0.3s ease;
        font-weight: 600;
    }
    
    .related-article-content a:hover {
        color: var(--primary);
    }
    
    .related-article-meta {
        font-size: 0.875rem;
        color: var(--gray-500);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    /* Footer */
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
        transition: all 0.3s ease;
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
    @media print {
            header, footer, .article-sidebar, .related-articles, .share-buttons, .print-button {
                display: none !important;
            }
            .article-header {
                padding: 0;
                text-decoration: none;
                color: rgb(1,1,1);
            }
            .article-content-wrapper {
                display: block;

            }
            .article-featured-image {
                margin: 20px 0;
                box-shadow: none;
            }
            body {
                font-size: 12pt;
                 text-decoration: none;
                color: rgb(1,1,1);
            }
            .article-title {
                font-size: 18pt;
            }
            .article-excerpt {
                font-size: 14pt;
            }
            a {
                text-decoration: none;
                color: black;
                
            }
            p {
                text-decoration: none;
                color: black;
            }
            h1 {
                text-decoration: none;
                color: black;
            }
            .article-read-time,.article-category,.article-title,.article-date,.article-excerpt,.article-author {
            text-decoration: none;
            color: rgb(1, 1, 1);
            }

        }

    /* Responsive styles */
    @media (max-width: 1024px) {
        .article-content-wrapper {
            grid-template-columns: 1fr;
            gap: 2rem;
        }
        
        .article-sidebar {
            position: static;
            margin-top: 2rem;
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
        
        .article-header {
            padding: 6rem 0 3rem;
            margin-top: 4rem;
        }
        
        .article-title {
            font-size: 2rem;
        }
        
        .article-excerpt {
            font-size: 1.125rem;
        }
        
        .article-meta-top,
        .article-meta-bottom {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.75rem;
        }
        
        .article-content {
            padding: 1.5rem;
        }
    }
    
    @media (max-width: 480px) {
        .article-title {
            font-size: 1.75rem;
        }
        
        .logo {
            font-size: 1.25rem;
        }
        
        .logo-icon {
            font-size: 1.5rem;
        }
        
        .article-content {
            font-size: 1rem;
            padding: 1rem;
        }
    }
</style>
</head>
<body>
    <?php if ($isAdmin): ?>
    <div class="admin-bar">
        <i class="fas fa-crown" style="margin-right: 0.5rem;"></i>
        Admin Mode - <a href="admin/edit-article.php?id=<?php echo $articleId; ?>">Edit This Article</a>
    </div>
    <?php endif; ?>



    <!-- CRITICAL: Article Header Section - This was missing! -->
    <section class="article-header">
        <div class="container">
            <div class="article-header-content">
                <div class="article-meta-top">
                    <span class="article-category">
                        <i class="fas fa-tag" style="margin-right: 0.5rem;"></i>
                        <?php echo htmlspecialchars($article['category_name']); ?>
                    </span>
                    <span class="article-date">
                        <i class="fas fa-calendar-alt" style="margin-right: 0.5rem;"></i>
                        <?php echo date('F d, Y', strtotime($article['created_at'])); ?>
                    </span>
                </div>
                <h1 class="article-title"><?php echo htmlspecialchars($article['title']); ?></h1>
                <p class="article-excerpt"><?php echo htmlspecialchars($article['excerpt']); ?></p>
                <div class="article-meta-bottom">
                    <div class="article-author">
                        <img src="uploads/avatars/default.jpeg" alt="Author avatar">
                        <div>
                            <div style="font-weight: 600;">By <?php echo htmlspecialchars($article['author_name']); ?></div>
                            <div style="font-size: 0.875rem; opacity: 0.8;">Medical Writer</div>
                        </div>
                    </div>
                    <div class="article-read-time">
                        <i class="fas fa-clock"></i>
                        <?php echo $article['read_time']; ?> min read
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Image -->
    <div class="container" style="max-width: 1000px;">
        <div class="article-featured-image">
            <?php 
            $imagePath = "uploads/articles/" . htmlspecialchars($article['image']);
            $imageUrl = file_exists($imagePath) ? $imagePath : "https://via.placeholder.com/900x500/667eea/ffffff?text=Health+Article";
            ?>
            <img src="<?php echo $imageUrl; ?>" alt="<?php echo htmlspecialchars($article['title']); ?>" 
                 onerror="this.src='https://via.placeholder.com/900x500/667eea/ffffff?text=Health+Article';">
        </div>
    </div>

    <!-- Article Content -->
    <section class="article-content-container">
        <div class="container">
            <div class="article-content-wrapper">
                <div class="article-content">
                    <?php echo $article['content']; ?>
                    
                    <a href="javascript:window.print()" class="print-button">
  <svg
    xmlns="http://www.w3.org/2000/svg"
    width="16"
    height="16"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="2"
    stroke-linecap="round"
    stroke-linejoin="round"
  >
    <polyline points="6 9 6 2 18 2 18 9"></polyline>
    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
    <rect x="6" y="14" width="12" height="8"></rect>
  </svg>
  Print Article
</a>

                </div>
                <aside class="article-sidebar">
                    <div class="sidebar-section">
                        <h3>
                            <i class="fas fa-share-alt" style="margin-right: 0.5rem;"></i>
                            Share This Article
                        </h3>
                       <div class="share-buttons">
  <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode("https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" target="_blank" class="share-button facebook" title="Share on Facebook">
    <i class="fab fa-facebook-f"></i>
  </a>


    <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($article['title']); ?>&url=<?php echo urlencode("https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" target="_blank" class="share-button twitter" title="Share on Twitter">
      <i class="fab fa-twitter"></i>
    </a>

    <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode("https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>&title=<?php echo urlencode($article['title']); ?>" target="_blank" class="share-button linkedin" title="Share on LinkedIn">
      <i class="fab fa-linkedin-in"></i>
    </a>

    <a href="mailto:?subject=<?php echo urlencode($article['title']); ?>&body=<?php echo urlencode("Check out this article: https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"); ?>" class="share-button email" title="Share via Email">
      <i class="fas fa-envelope"></i>
    </a>

</div>

                    <div class="sidebar-section">
                        <h3>
                            <i class="fas fa-fire" style="margin-right: 0.5rem;"></i>
                            Popular Articles
                        </h3>
                        <ul class="popular-articles-list">
                            <?php foreach ($popularArticles as $popularArticle): ?>
                                <?php if ($popularArticle['id'] != $articleId): ?>
                                <li class="popular-article-item">
                                    <div class="popular-article-image">
                                        <?php 
                                        $popImagePath = "uploads/articles/" . htmlspecialchars($popularArticle['image']);
                                        $popImageUrl = file_exists($popImagePath) ? $popImagePath : "https://via.placeholder.com/80x80/667eea/ffffff?text=Article";
                                        ?>
                                        <img src="<?php echo $popImageUrl; ?>" alt="<?php echo htmlspecialchars($popularArticle['title']); ?>"
                                             onerror="this.src='https://via.placeholder.com/80x80/667eea/ffffff?text=Article';">
                                    </div>
                                    <div class="popular-article-content">
                                        <h4><a href="article.php?id=<?php echo $popularArticle['id']; ?>"><?php echo htmlspecialchars($popularArticle['title']); ?></a></h4>
                                        <div class="popular-article-meta">
                                            <i class="fas fa-calendar-alt"></i>
                                            <span><?php echo date('M d, Y', strtotime($popularArticle['created_at'])); ?></span>
                                        </div>
                                    </div>
                                </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <!-- Related Articles -->
    <?php if (!empty($relatedArticles)): ?>
    <section class="related-articles">
        <div class="container">
            <h2 class="related-articles-title">Related Articles</h2>
            <div class="related-articles-grid">
                <?php foreach ($relatedArticles as $relatedArticle): ?>
                <div class="related-article-card">
                    <div class="related-article-image">
                        <?php 
                        $relImagePath = "uploads/articles/" . htmlspecialchars($relatedArticle['image']);
                        $relImageUrl = file_exists($relImagePath) ? $relImagePath : "https://via.placeholder.com/350x200/667eea/ffffff?text=Health+Article";
                        ?>
                        <img src="<?php echo $relImageUrl; ?>" alt="<?php echo htmlspecialchars($relatedArticle['title']); ?>"
                             onerror="this.src='https://via.placeholder.com/350x200/667eea/ffffff?text=Health+Article';">
                    </div>
                    <div class="related-article-content">
                        <h3><a href="article.php?id=<?php echo $relatedArticle['id']; ?>"><?php echo htmlspecialchars($relatedArticle['title']); ?></a></h3>
                        <div class="related-article-meta">
                            <span>
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo date('M d, Y', strtotime($relatedArticle['created_at'])); ?>
                            </span>
                            <span>
                                <i class="fas fa-clock"></i>
                                <?php echo $relatedArticle['read_time']; ?> min read
                            </span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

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
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile menu toggle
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
                    navLinks.style.boxShadow = '0 10px 15px -3px rgba(0, 0, 0, 0.1)';
                    navLinks.style.zIndex = '50';
                    navLinks.style.borderRadius = '0 0 0.75rem 0.75rem';
                    navLinks.style.gap = '0.5rem';
                }
            });
        });
    </script>
</body>
</html>