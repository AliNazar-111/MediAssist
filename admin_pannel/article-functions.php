<?php
/**
 * Get all articles with pagination
 */
function getArticles($conn, $limit = 10, $offset = 0, $categoryId = null) {
    if (!$conn) return [];
    
    $sql = "SELECT a.*, c.name as category_name 
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            WHERE a.status = 'published'";
    
    if ($categoryId !== null) {
        $sql .= " AND a.category_id = ?";
    }
    
    $sql .= " ORDER BY a.created_at DESC LIMIT ? OFFSET ?";
    
    try {
        $stmt = $conn->prepare($sql);
        
        if ($categoryId !== null) {
            $stmt->bindValue(1, $categoryId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get latest articles
 */
function getLatestArticles($conn, $limit = 3) {
    if (!$conn) return [];
    
    try {
        $stmt = $conn->prepare("SELECT a.*, c.name as category_name 
                               FROM articles a 
                               LEFT JOIN categories c ON a.category_id = c.id 
                               WHERE a.status = 'published' 
                               ORDER BY a.created_at DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return [];
    }
}

/**
 * Count total articles
 */
function countArticles($conn, $categoryId = null) {
    $sql = "SELECT COUNT(*) as total FROM articles WHERE status = 'published'";
    
    if ($categoryId !== null) {
        $sql .= " AND category_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bindValue(1, $categoryId, PDO::PARAM_INT);
    } else {
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $row['total'];
}

/**
 * Get article by ID
 */
function getArticleById($conn, $id) {
    $sql = "SELECT a.*, c.name as category_name, u.name as author_name 
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            LEFT JOIN users u ON a.author_id = u.id 
            WHERE a.id = ? AND a.status = 'published'";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(1, $id, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get related articles
 */
function getRelatedArticles($conn, $categoryId, $currentArticleId, $limit = 3) {
    $sql = "SELECT a.*, c.name as category_name 
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            WHERE a.category_id = ? AND a.id != ? AND a.status = 'published' 
            ORDER BY a.created_at DESC LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(1, $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(2, $currentArticleId, PDO::PARAM_INT);
    $stmt->bindValue(3, $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Search articles
 */
function searchArticles($conn, $query) {
    $searchTerm = "%{$query}%";
    
    $sql = "SELECT a.*, c.name as category_name 
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            WHERE (a.title LIKE ? OR a.content LIKE ? OR a.excerpt LIKE ? OR c.name LIKE ?) 
            AND a.status = 'published' 
            ORDER BY a.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(1, $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(2, $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(3, $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(4, $searchTerm, PDO::PARAM_STR);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get all categories
 */
function getCategories($conn) {
    $sql = "SELECT * FROM categories ORDER BY name ASC";
    $stmt = $conn->query($sql);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Create a new article
 */
function createArticle($conn, $data) {
    $sql = "INSERT INTO articles (title, excerpt, content, image, category_id, author_id, read_time, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(1, $data['title'], PDO::PARAM_STR);
    $stmt->bindValue(2, $data['excerpt'], PDO::PARAM_STR);
    $stmt->bindValue(3, $data['content'], PDO::PARAM_STR);
    $stmt->bindValue(4, $data['image'], PDO::PARAM_STR);
    $stmt->bindValue(5, $data['category_id'], PDO::PARAM_INT);
    $stmt->bindValue(6, $data['author_id'], PDO::PARAM_INT);
    $stmt->bindValue(7, $data['read_time'], PDO::PARAM_INT);
    $stmt->bindValue(8, $data['status'], PDO::PARAM_STR);
    
    return $stmt->execute();
}

/**
 * Update article view count
 */
function incrementArticleViews($conn, $articleId) {
    $sql = "UPDATE articles SET views = views + 1 WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(1, $articleId, PDO::PARAM_INT);
    return $stmt->execute();
}

/**
 * Get popular articles
 */
function getPopularArticles($conn, $limit = 5) {
    $sql = "SELECT a.*, c.name as category_name 
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            WHERE a.status = 'published' 
            ORDER BY a.views DESC, a.created_at DESC 
            LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get category name by ID
 */
// function getCategoryName($conn, $categoryId) {
//     $sql = "SELECT name FROM categories WHERE id = ?";
//     $stmt = $conn->prepare($sql);
//     $stmt->bindValue(1, $categoryId, PDO::PARAM_INT);
//     $stmt->execute();
    
//     $row = $stmt->fetch(PDO::FETCH_ASSOC);
//     return $row ? $row['name'] : 'Unknown';
// }
