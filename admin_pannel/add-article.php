<?php
// Start session
session_start();

// Check if user is logged in and is admin
// if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
//     header("Location: login.php");
//     exit;
// }

// Include database connection and functions
require_once 'config.php';
require_once 'article-functions.php';

// Initialize variables
$title = $excerpt = $content = $category_id = $read_time = $status = '';
$errors = [];
$success = false;

// Get categories for dropdown
$categories = getCategories($conn);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate form data
    if (empty($_POST['title'])) {
        $errors[] = "Title is required";
    } else {
        $title = $_POST['title'];
    }
    
    if (empty($_POST['excerpt'])) {
        $errors[] = "Excerpt is required";
    } else {
        $excerpt = $_POST['excerpt'];
    }
    
    if (empty($_POST['content'])) {
        $errors[] = "Content is required";
    } else {
        $content = $_POST['content'];
    }
    
    if (empty($_POST['category_id'])) {
        $errors[] = "Category is required";
    } else {
        $category_id = (int)$_POST['category_id'];
    }
    
    if (empty($_POST['read_time'])) {
        $errors[] = "Read time is required";
    } else {
        $read_time = (int)$_POST['read_time'];
    }
    
    $status = isset($_POST['status']) ? $_POST['status'] : 'draft';
    
    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = $_FILES['image']['type'];
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Invalid file type. Only JPG, PNG, GIF and WEBP are allowed.";
        } else {
            // Generate unique filename
            $file_name = time() . '_' . $_FILES['image']['name'];
            $target_dir = '../uploads/articles/';
            
            // Create directory if it doesn't exist
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $target_file = $target_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image = $file_name;
            
                // Debug information
                error_log("Image uploaded successfully: " . $target_file);
            } else {
                $errors[] = "Failed to upload image. Error: " . error_get_last()['message'];
                error_log("Failed to upload image: " . error_get_last()['message']);
            }
        }
    } else {
        $error_code = $_FILES['image']['error'] ?? 'No file uploaded';
        $errors[] = "Featured image is required. Error code: " . $error_code;
        error_log("Image upload error: " . $error_code);
    }
    
    // If no errors, insert article into database
    if (empty($errors)) {
        $article_data = [
            'title' => $title,
            'excerpt' => $excerpt,
            'content' => $content,
            'image' => $image,
            'category_id' => $category_id,
            'author_id' => $_SESSION['user_id'],
            'read_time' => $read_time,
            'status' => $status
        ];
        
        if (createArticle($conn, $article_data)) {
            $success = true;
            $title = $excerpt = $content = $category_id = $read_time = '';
        } else {
            $errors[] = "Failed to create article. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Article - MediAssist Admin</title>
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

        /* Enhanced Admin Header */
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #4facfe 100%);
            color: var(--white);
            padding: 1.5rem 0;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-xl);
        }

        .admin-header::before {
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
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .admin-header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 2;
        }

        .admin-title {
            font-size: 1.75rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .admin-title::before {
            content: "\f3ed"; /* Unicode for fa-shield-alt */
            font-family: "Font Awesome 5 Free";
            font-weight: 900; /* Required for solid icons (fas) */
            font-size: 2rem;
            filter: drop-shadow(0 2px 4px rgba(255, 255, 255, 0.3));
            margin-right: 8px;
        }

        .admin-actions {
            display: flex;
            gap: 1rem;
        }

        .admin-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.15);
            color: var(--white);
            border-radius: var(--radius-lg);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: var(--transition-normal);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .admin-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Enhanced Admin Content */
        .admin-content {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-2xl);
            padding: 3rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }

        .admin-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--primary-gradient);
            opacity: 0.02;
            z-index: 1;
        }

        .admin-content > * {
            position: relative;
            z-index: 2;
        }

        .admin-section-title {
            font-size: 2.25rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gray-200);
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
        }

        /* Enhanced Form Styles */
        .admin-form .form-group {
            margin-bottom: 2rem;
        }

        .admin-form label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: var(--gray-700);
            font-size: 1rem;
        }

        .admin-form input[type="text"],
        .admin-form input[type="number"],
        .admin-form input[type="file"],
        .admin-form select,
        .admin-form textarea {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-xl);
            font-size: 1rem;
            font-family: inherit;
            color: var(--gray-800);
            background: var(--white);
            transition: var(--transition-normal);
        }

        .admin-form input:focus,
        .admin-form select:focus,
        .admin-form textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-1px);
        }

        .admin-form select {
            height: 3.5rem;
            cursor: pointer;
        }

        .admin-form textarea {
            min-height: 150px;
            resize: vertical;
        }

        /* Enhanced Rich Text Editor */
        .editor-container {
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            border: 2px solid var(--gray-200);
            transition: var(--transition-normal);
        }

        .editor-container:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .editor-toolbar {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            padding: 1rem;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .editor-toolbar button {
            background: var(--white);
            border: 1px solid var(--gray-300);
            border-radius: var(--radius-md);
            padding: 0.5rem 0.75rem;
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--gray-700);
            transition: var(--transition-normal);
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .editor-toolbar button:hover {
            background: var(--primary-light);
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        .editor-toolbar button:active {
            transform: translateY(0);
        }

        #content-editor {
            background: var(--white);
            padding: 1.5rem;
            min-height: 400px;
            outline: none;
            font-size: 1rem;
            line-height: 1.7;
            color: var(--gray-800);
        }

        #content-editor:empty::before {
            content: 'Start writing your article content here...';
            color: var(--gray-400);
            font-style: italic;
        }

        /* Enhanced Image Preview */
        .image-preview {
            margin-top: 1rem;
            max-width: 400px;
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            border: 2px solid var(--gray-200);
            transition: var(--transition-normal);
        }

        .image-preview:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }

        .image-preview img {
            width: 100%;
            height: auto;
            display: block;
        }

        /* Enhanced Radio Button Group */
        .checkbox-group {
            margin-top: 0.75rem;
            display: flex;
            gap: 2rem;
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            background: var(--white);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: var(--transition-normal);
        }

        .radio-option:hover {
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .radio-option input[type="radio"] {
            width: 1.25rem;
            height: 1.25rem;
            accent-color: var(--primary);
        }

        .radio-option label {
            margin: 0;
            cursor: pointer;
            font-weight: 500;
        }

        /* Enhanced Button Group */
        .btn-group {
            margin-top: 3rem;
            display: flex;
            gap: 1rem;
            justify-content: flex-start;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem 2rem;
            border: none;
            border-radius: var(--radius-xl);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-normal);
            text-decoration: none;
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

        .btn-secondary {
            background: linear-gradient(135deg, var(--gray-100) 0%, var(--gray-200) 100%);
            color: var(--gray-700);
            border: 2px solid var(--gray-300);
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, var(--gray-200) 0%, var(--gray-300) 100%);
        }

        /* Enhanced Alert Messages */
        .error-message, .success-message {
            padding: 1.5rem;
            border-radius: var(--radius-xl);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        .error-message::before, .success-message::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            opacity: 0.05;
            z-index: 1;
        }

        .error-message > *, .success-message > * {
            position: relative;
            z-index: 2;
        }

        .error-message {
            background: linear-gradient(135deg, var(--danger-light) 0%, rgba(239, 68, 68, 0.1) 100%);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }

        .error-message::before {
            background: var(--danger);
        }

        .success-message {
            background: linear-gradient(135deg, var(--success-light) 0%, rgba(16, 185, 129, 0.1) 100%);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: var(--success);
        }

        .success-message::before {
            background: var(--success);
        }

        .error-message ul {
            list-style: none;
            margin: 0;
        }

        .error-message li {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .error-message li::before {
            content: '⚠️';
            font-size: 1rem;
        }

        .success-message p {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
        }

        .success-message p::before {
            content: '✅';
            font-size: 1.25rem;
        }

        /* File Input Enhancement */
        .file-input-wrapper {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .file-input-wrapper input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-input-display {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.25rem;
            border: 2px dashed var(--gray-300);
            border-radius: var(--radius-xl);
            background: var(--gray-50);
            transition: var(--transition-normal);
            cursor: pointer;
        }

        .file-input-display:hover {
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .file-input-display i {
            font-size: 1.5rem;
            color: var(--primary);
        }

        .file-input-text {
            color: var(--gray-600);
            font-weight: 500;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }

            .admin-content {
                padding: 2rem;
            }

            .admin-header-container {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .admin-actions {
                flex-wrap: wrap;
                justify-content: center;
            }

            .btn-group {
                flex-direction: column;
            }

            .checkbox-group {
                flex-direction: column;
                gap: 1rem;
            }

            .editor-toolbar {
                gap: 0.25rem;
            }

            .editor-toolbar button {
                padding: 0.375rem 0.5rem;
                font-size: 0.8rem;
            }
        }

        @media (max-width: 480px) {
            .admin-section-title {
                font-size: 1.75rem;
            }

            .admin-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="container admin-header-container">
            <div class="admin-title">MediAssist Admin</div>
            <div class="admin-actions">
                <a href="index.php" class="admin-btn">
                    <i class="fas fa-home"></i> Back to Site
                </a>
                <a href="logout.php" class="admin-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </header>
    
    <div class="container">
        <div class="admin-content">
            <h1 class="admin-section-title">Add New Article</h1>
            
            <?php if (!empty($errors)): ?>
                <div class="error-message">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message">
                    <p>Article created successfully!</p>
                </div>
            <?php endif; ?>
            
            <form action="" method="POST" enctype="multipart/form-data" class="admin-form">
                <div class="form-group">
                    <label for="title">
                        <i class="fas fa-heading"></i> Article Title
                    </label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>" required placeholder="Enter a compelling article title...">
                </div>
                
                <div class="form-group">
                    <label for="excerpt">
                        <i class="fas fa-quote-left"></i> Excerpt (Short description)
                    </label>
                    <textarea id="excerpt" name="excerpt" rows="3" required placeholder="Write a brief summary of your article..."><?php echo htmlspecialchars($excerpt); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="content">
                        <i class="fas fa-edit"></i> Article Content
                    </label>
                    <div class="editor-container">
                        <div class="editor-toolbar">
                            <button type="button" onclick="formatText('bold')" title="Bold">
                                <i class="fas fa-bold"></i>
                            </button>
                            <button type="button" onclick="formatText('italic')" title="Italic">
                                <i class="fas fa-italic"></i>
                            </button>
                            <button type="button" onclick="formatText('underline')" title="Underline">
                                <i class="fas fa-underline"></i>
                            </button>
                            <button type="button" onclick="formatText('formatBlock', 'h2')" title="Heading 2">
                                <i class="fas fa-heading"></i> H2
                            </button>
                            <button type="button" onclick="formatText('formatBlock', 'h3')" title="Heading 3">
                                <i class="fas fa-heading"></i> H3
                            </button>
                            <button type="button" onclick="formatText('insertUnorderedList')" title="Bullet List">
                                <i class="fas fa-list-ul"></i>
                            </button>
                            <button type="button" onclick="formatText('insertOrderedList')" title="Numbered List">
                                <i class="fas fa-list-ol"></i>
                            </button>
                            <button type="button" onclick="formatText('createLink')" title="Insert Link">
                                <i class="fas fa-link"></i>
                            </button>
                            <button type="button" onclick="insertImage()" title="Insert Image">
                                <i class="fas fa-image"></i>
                            </button>
                        </div>
                        <div id="content-editor" contenteditable="true"><?php echo $content; ?></div>
                    </div>
                    <textarea name="content" id="content-hidden" style="display:none;"><?php echo htmlspecialchars($content); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="category_id">
                        <i class="fas fa-folder"></i> Category
                    </label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" <?php echo ($category_id == $category['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="read_time">
                        <i class="fas fa-clock"></i> Read Time (minutes)
                    </label>
                    <input type="number" id="read_time" name="read_time" value="<?php echo htmlspecialchars($read_time); ?>" min="1" max="60" required placeholder="Estimated reading time">
                </div>
                
                <div class="form-group">
                    <label for="image">
                        <i class="fas fa-camera"></i> Featured Image
                    </label>
                    <div class="file-input-wrapper">
                        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp" required>
                        <div class="file-input-display">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span class="file-input-text">Click to upload featured image or drag and drop</span>
                        </div>
                    </div>
                    <div class="image-preview" id="imagePreview" style="display: none;">
                        <img id="previewImg" src="#" alt="Image Preview">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <i class="fas fa-toggle-on"></i> Publication Status
                    </label>
                    <div class="checkbox-group">
                        <div class="radio-option">
                            <input type="radio" id="status_draft" name="status" value="draft" <?php echo ($status !== 'published') ? 'checked' : ''; ?>>
                            <label for="status_draft">
                                <i class="fas fa-edit"></i> Draft
                            </label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" id="status_published" name="status" value="published" <?php echo ($status === 'published') ? 'checked' : ''; ?>>
                            <label for="status_published">
                                <i class="fas fa-globe"></i> Published
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Article
                    </button>
                    <a href="../health-articles.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Rich text editor functionality
        function formatText(command, value = null) {
            if (value) {
                document.execCommand(command, false, value);
            } else {
                document.execCommand(command, false, null);
            }
            
            // Update hidden textarea with HTML content
            document.getElementById('content-hidden').value = document.getElementById('content-editor').innerHTML;
        }
        
        function insertImage() {
            const url = prompt('Enter image URL:');
            if (url) {
                document.execCommand('insertHTML', false, '<img src="' + url + '" alt="Article image" style="max-width: 100%; height: auto; border-radius: 0.75rem; margin: 1rem 0;">');
                document.getElementById('content-hidden').value = document.getElementById('content-editor').innerHTML;
            }
        }
        
        // Enhanced image preview with drag and drop
        const fileInput = document.getElementById('image');
        const fileInputDisplay = document.querySelector('.file-input-display');
        const fileInputText = document.querySelector('.file-input-text');
        
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                displayImagePreview(file);
                fileInputText.textContent = file.name;
            }
        });
        
        // Drag and drop functionality
        fileInputDisplay.addEventListener('dragover', function(e) {
            e.preventDefault();
            fileInputDisplay.style.borderColor = 'var(--primary)';
            fileInputDisplay.style.background = 'var(--primary-light)';
        });
        
        fileInputDisplay.addEventListener('dragleave', function(e) {
            e.preventDefault();
            fileInputDisplay.style.borderColor = 'var(--gray-300)';
            fileInputDisplay.style.background = 'var(--gray-50)';
        });
        
        fileInputDisplay.addEventListener('drop', function(e) {
            e.preventDefault();
            fileInputDisplay.style.borderColor = 'var(--gray-300)';
            fileInputDisplay.style.background = 'var(--gray-50)';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                displayImagePreview(files[0]);
                fileInputText.textContent = files[0].name;
            }
        });
        
        function displayImagePreview(file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('previewImg').src = e.target.result;
                document.getElementById('imagePreview').style.display = 'block';
            }
            reader.readAsDataURL(file);
        }
        
        // Update hidden textarea with editor content before form submission
        document.querySelector('.admin-form').addEventListener('submit', function() {
            document.getElementById('content-hidden').value = document.getElementById('content-editor').innerHTML;
        });
        
        // Initialize editor with existing content
        document.addEventListener('DOMContentLoaded', function() {
            const editorContent = document.getElementById('content-hidden').value;
            if (editorContent) {
                document.getElementById('content-editor').innerHTML = editorContent;
            }
            
            // Update content on editor changes
            document.getElementById('content-editor').addEventListener('input', function() {
                document.getElementById('content-hidden').value = this.innerHTML;
            });
        });
        
        // Auto-save functionality (optional)
        let autoSaveTimer;
        document.getElementById('content-editor').addEventListener('input', function() {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(function() {
                // Auto-save logic can be implemented here
                console.log('Auto-saving...');
            }, 2000);
        });
        
        // Enhanced form validation
        document.querySelector('.admin-form').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const excerpt = document.getElementById('excerpt').value.trim();
            const content = document.getElementById('content-editor').innerHTML.trim();
            const category = document.getElementById('category_id').value;
            const readTime = document.getElementById('read_time').value;
            
            if (!title || !excerpt || !content || !category || !readTime) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return false;
            }
            
            if (content === '' || content === '<br>' || content === '<div><br></div>') {
                e.preventDefault();
                alert('Please add some content to your article.');
                return false;
            }
        });
    </script>
</body>
</html>