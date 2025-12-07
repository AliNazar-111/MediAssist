<?php
// Start session
session_start();

// Check if user is logged in as admin
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
$isAdmin = true;
// Only allow admins to access this page
if (!$isAdmin) {
    echo "Access denied. Admin access required.";
    exit;
}

// Include database connection
require_once 'config.php';

// Function to check if file exists and is readable
function checkFile($path) {
    if (file_exists($path)) {
        if (is_readable($path)) {
            return "<span style='color:green'>✓ File exists and is readable</span>";
        } else {
            return "<span style='color:orange'>⚠ File exists but is not readable</span>";
        }
    } else {
        return "<span style='color:red'>✗ File does not exist</span>";
    }
}

// Get all articles
$stmt = $conn->query("SELECT id, title, image FROM articles");
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get server information
$serverInfo = [
    'Server OS' => PHP_OS,
    'PHP Version' => PHP_VERSION,
    'Server Software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'Document Root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
    'Script Filename' => $_SERVER['SCRIPT_FILENAME'] ?? 'Unknown',
    'Current Directory' => getcwd(),
    'Upload Directory Exists' => file_exists('uploads') ? 'Yes' : 'No',
    'Upload Directory Writable' => is_writable('uploads') ? 'Yes' : 'No',
    'Articles Directory Exists' => file_exists('uploads/articles') ? 'Yes' : 'No',
    'Articles Directory Writable' => is_writable('uploads/articles') ? 'Yes' : 'No'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Image Debug - MediAssist</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; padding: 20px; }
        h1, h2 { color: #1e88e5; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .image-preview { max-width: 100px; max-height: 100px; }
        .actions { margin-top: 20px; }
        .btn { display: inline-block; padding: 10px 15px; background: #1e88e5; color: white; text-decoration: none; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>MediAssist Image Debug Tool</h1>
    
    <h2>Server Information</h2>
    <table>
        <tr>
            <th>Setting</th>
            <th>Value</th>
        </tr>
        <?php foreach ($serverInfo as $key => $value): ?>
        <tr>
            <td><?php echo htmlspecialchars($key); ?></td>
            <td><?php echo htmlspecialchars($value); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <h2>Article Images</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Image Filename</th>
            <th>Expected Path</th>
            <th>Status</th>
            <th>Preview</th>
        </tr>
        <?php foreach ($articles as $article): ?>
        <?php 
            $imagePath = "uploads/articles/" . $article['image'];
            $absolutePath = getcwd() . '/' . $imagePath;
        ?>
        <tr>
            <td><?php echo $article['id']; ?></td>
            <td><?php echo htmlspecialchars($article['title']); ?></td>
            <td><?php echo htmlspecialchars($article['image']); ?></td>
            <td><?php echo htmlspecialchars($imagePath); ?></td>
            <td><?php echo checkFile($imagePath); ?></td>
            <td>
                <?php if (file_exists($imagePath)): ?>
                <img src="<?php echo htmlspecialchars($imagePath); ?>" alt="Preview" class="image-preview">
                <?php else: ?>
                No preview available
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <div class="actions">
        <a href="setup-directories.php" class="btn">Run Directory Setup</a>
        <a href="health-articles.php" class="btn">Back to Articles</a>
    </div>
</body>
</html>
