<?php
// Start session
session_start();
require_once 'header.php';
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$isLoggedIn = true;
$userName = $_SESSION['user_name'];
$userId = $_SESSION['user_id'];
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

// Include database connection
require_once 'config.php';

// Gemini API configuration
define('GEMINI_API_KEY', 'AIzaSyDhLidcz8Yy4vAvh9zc4C_zn_G35P5Wli4');
define('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent');

// Function to get user conversations
function getUserConversations($conn, $userId) {
    try {
        $stmt = $conn->prepare("SELECT id, conversation_data, created_at, updated_at FROM conversations WHERE user_id = ? ORDER BY updated_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return [];
    }
}

// Function to get conversation by ID
function getConversationById($conn, $conversationId, $userId) {
    try {
        $stmt = $conn->prepare("SELECT conversation_data FROM conversations WHERE id = ? AND user_id = ?");
        $stmt->execute([$conversationId, $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? json_decode($result['conversation_data'], true) : null;
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return null;
    }
}

// Get user conversations for sidebar
$conversations = getUserConversations($conn, $userId);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Assistant - MediAssist</title>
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
            overflow-x: hidden;
        }
        
        
        
        /* Main content */
        .main-content {
            margin-top: 80px;
            height: calc(100vh - 80px);
            display: flex;
        }
        
        /* Enhanced Sidebar */
        .sidebar {
            width: 300px;
            background: var(--white);
            box-shadow: var(--shadow-lg);
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease;
            border-right: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .sidebar::before {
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
        
        .sidebar > * {
            position: relative;
            z-index: 2;
        }
        
        .sidebar-header {
            background: var(--primary-gradient);
            color: var(--white);
            padding: 2rem;
            border-bottom: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .sidebar-header::before {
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
        
        .new-chat-btn {
            width: 100%;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: var(--white);
            font-weight: 600;
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: var(--transition-normal);
            backdrop-filter: blur(10px);
            position: relative;
            z-index: 2;
        }
        
        .new-chat-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }
        
        .conversations-list {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
        }
        
        .conversation-item {
            padding: 1rem;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border: 1px solid var(--gray-200);
            box-shadow: var(--shadow-sm);
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: var(--transition-normal);
            position: relative;
            overflow: hidden;
        }
        
        .conversation-item::before {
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
        
        .conversation-item > * {
            position: relative;
            z-index: 2;
        }
        
        .conversation-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .conversation-item:hover::before {
            opacity: 0.05;
        }
        
        .conversation-item.active {
            background: var(--primary-gradient);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .conversation-item.active::before {
            opacity: 0;
        }
        
        .conversation-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            padding-right: 2rem;
        }
        
        .conversation-date {
            font-size: 0.8rem;
            opacity: 0.7;
        }
        
        .delete-btn {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            width: 1.5rem;
            height: 1.5rem;
            border-radius: var(--radius-full);
            background-color: var(--danger);
            color: var(--white);
            border: none;
            cursor: pointer;
            font-size: 0.75rem;
            display: none;
            align-items: center;
            justify-content: center;
            transition: var(--transition-normal);
        }
        
        .conversation-item:hover .delete-btn {
            display: flex;
        }
        
        .conversation-item.active .delete-btn {
            background-color: rgba(255, 255, 255, 0.3);
            color: var(--white);
        }
        
        .delete-btn:hover {
            background-color: #c62828;
            transform: scale(1.1);
        }
        
        /* Enhanced Chat area */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: var(--white);
            position: relative;
            overflow: hidden;
        }
        
        .chat-area::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--primary-gradient);
            opacity: 0.01;
            z-index: 1;
        }
        
        .chat-area > * {
            position: relative;
            z-index: 2;
        }
        
        .chat-header {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            box-shadow: var(--shadow-sm);
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .chat-title {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
            font-size: 1.2rem;
        }
        
        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            color: var(--gray-500);
            padding: 0.5rem;
            border-radius: var(--radius-md);
            transition: var(--transition-normal);
        }
        
        .sidebar-toggle:hover {
            background: var(--gray-100);
            color: var(--primary);
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 2rem;
            background: linear-gradient(135deg, #fafafa 0%, #f5f7fa 100%);
        }
        
        .message {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            animation: messageSlideIn 0.3s ease-out;
        }
        
        .message.user {
            justify-content: flex-end;
        }
        
        .message-content {
            max-width: 70%;
            padding: 1rem 1.25rem;
            border-radius: var(--radius-xl);
            position: relative;
            box-shadow: var(--shadow-md);
            transition: var(--transition-normal);
        }
        
        .message-content:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-1px);
        }
        
        .message.user .message-content {
            background: var(--primary-gradient);
            color: var(--white);
            border-bottom-right-radius: var(--radius-sm);
        }
        
        .message.assistant .message-content {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            color: var(--gray-800);
            border: 1px solid var(--gray-200);
            border-bottom-left-radius: var(--radius-sm);
        }
        
        .message-avatar {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin: 0 0.75rem;
            box-shadow: var(--shadow-md);
            transition: var(--transition-normal);
        }
        
        .message-avatar:hover {
            transform: scale(1.1);
        }
        
        .message.user .message-avatar {
            background: var(--primary-gradient);
            color: var(--white);
            order: 2;
        }
        
        .message.assistant .message-avatar {
            background: var(--accent-gradient);
            color: var(--white);
        }
        
        .message-text {
            line-height: 1.6;
        }
        
        /* Enhanced Markdown formatting styles */
        .message-text h1 {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0.75rem 0 0.5rem 0;
            color: var(--primary);
            border-bottom: 2px solid var(--primary);
            padding-bottom: 0.25rem;
        }

        .message-text h2 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0.5rem 0 0.375rem 0;
            color: var(--primary-dark);
        }

        .message-text h3 {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0.375rem 0 0.25rem 0;
            color: var(--accent);
        }

        .message.user .message-text h1,
        .message.user .message-text h2,
        .message.user .message-text h3 {
            color: rgba(255, 255, 255, 0.95);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .message-text strong {
            font-weight: 600;
            color: var(--primary);
        }

        .message.user .message-text strong {
            color: rgba(255, 255, 255, 0.95);
        }

        .message-text em {
            font-style: italic;
            color: var(--accent);
        }

        .message.user .message-text em {
            color: rgba(255, 255, 255, 0.9);
        }

        .message-text ul {
            margin: 0.75rem 0;
            padding-left: 0;
            list-style: none;
        }

        .message-text li {
            margin: 0.5rem 0;
            padding: 0.75rem 1rem;
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--accent-light) 100%);
            border-left: 3px solid var(--primary);
            border-radius: var(--radius-lg);
            position: relative;
            transition: var(--transition-normal);
        }

        .message-text li:hover {
            transform: translateX(2px);
            box-shadow: var(--shadow-sm);
        }

        .message-text li:before {
            content: "•";
            color: var(--primary);
            font-weight: bold;
            position: absolute;
            left: -0.5rem;
            background: var(--white);
            padding: 0 0.25rem;
            border-radius: var(--radius-full);
        }

        .message.user .message-text li {
            background: rgba(255, 255, 255, 0.2);
            border-left-color: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(10px);
        }

        .message.user .message-text li:before {
            color: rgba(255, 255, 255, 0.9);
            background: var(--primary);
        }
        
        .message-time {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-top: 0.5rem;
            text-align: right;
        }
        
        .message.assistant .message-time {
            text-align: left;
        }
        
        .typing-indicator {
            display: none;
            margin: 0 1.25rem 1.25rem 3.25rem;
        }
        
        .typing-dots {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border: 1px solid var(--gray-200);
            box-shadow: var(--shadow-md);
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            border-radius: var(--radius-xl);
        }
        
        .typing-dots span {
            width: 0.5rem;
            height: 0.5rem;
            border-radius: var(--radius-full);
            background: var(--primary-gradient);
            margin: 0 0.125rem;
            animation: typing 1.4s infinite ease-in-out;
        }
        
        .typing-dots span:nth-child(1) { animation-delay: -0.32s; }
        .typing-dots span:nth-child(2) { animation-delay: -0.16s; }
        
        @keyframes typing {
            0%, 80%, 100% { transform: scale(0.8); opacity: 0.5; }
            40% { transform: scale(1); opacity: 1; }
        }
        
        @keyframes messageSlideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Enhanced Chat input */
        .chat-input-area {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.1);
            padding: 1.5rem 2rem;
            border-top: 1px solid var(--gray-200);
        }
        
        .chat-input-container {
            display: flex;
            align-items: flex-end;
            gap: 1rem;
            max-width: 100%;
        }
        
        .chat-input {
            flex: 1;
            min-height: 2.75rem;
            max-height: 7.5rem;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-xl);
            resize: none;
            font-family: inherit;
            font-size: 0.95rem;
            line-height: 1.4;
            outline: none;
            transition: var(--transition-normal);
            background: var(--white);
        }
        
        .chat-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .send-btn {
            width: 2.75rem;
            height: 2.75rem;
            border-radius: var(--radius-full);
            background: var(--primary-gradient);
            box-shadow: var(--shadow-md);
            color: var(--white);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition-normal);
            flex-shrink: 0;
        }
        
        .send-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .send-btn:disabled {
            background: var(--gray-400);
            cursor: not-allowed;
            transform: none;
            box-shadow: var(--shadow-sm);
        }
        
        /* Enhanced Welcome message */
        .welcome-message {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            margin: 2rem;
            box-shadow: var(--shadow-xl);
            text-align: center;
            padding: 3rem 2rem;
            color: var(--gray-600);
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .welcome-message::before {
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
        
        .welcome-message > * {
            position: relative;
            z-index: 2;
        }
        
        .welcome-message h3 {
            margin-bottom: 1rem;
            color: var(--gray-800);
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .welcome-suggestions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .suggestion-card {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border: 2px solid var(--gray-200);
            box-shadow: var(--shadow-sm);
            padding: 1rem;
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: var(--transition-normal);
            text-align: left;
            position: relative;
            overflow: hidden;
        }
        
        .suggestion-card::before {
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
        
        .suggestion-card > * {
            position: relative;
            z-index: 2;
        }
        
        .suggestion-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .suggestion-card:hover::before {
            opacity: 0.05;
        }
        
        .suggestion-card h4 {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .suggestion-card p {
            font-size: 0.8rem;
            color: var(--gray-500);
        }
        
        /* Enhanced Footer */
        footer {
            background: var(--gray-900);
            color: var(--white);
            padding: 4rem 0 2rem;
            position: relative;
            overflow: hidden;
        }
        
        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, var(--gray-900) 0%, var(--gray-800) 100%);
            z-index: 1;
        }
        
        footer > * {
            position: relative;
            z-index: 2;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 3rem;
            margin-bottom: 3rem;
        }
        
        .footer-column h3 {
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            color: var(--white);
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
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
            padding: 0.25rem 0;
            display: inline-block;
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
        
        /* Enhanced Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            backdrop-filter: blur(5px);
        }

        .modal-overlay.show {
            display: flex;
        }

        .modal-content {
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            box-shadow: var(--shadow-2xl);
            max-width: 400px;
            width: 90%;
            text-align: center;
            transform: scale(0.7);
            opacity: 0;
            transition: var(--transition-normal);
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .modal-content::before {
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
        
        .modal-content > * {
            position: relative;
            z-index: 2;
        }

        .modal-overlay.show .modal-content {
            transform: scale(1);
            opacity: 1;
        }

        .modal-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 1rem;
        }

        .modal-message {
            font-size: 1rem;
            color: var(--gray-600);
            margin-bottom: 2rem;
            line-height: 1.5;
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .modal-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius-lg);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-normal);
            min-width: 80px;
        }

        .modal-btn-yes {
            background: linear-gradient(135deg, var(--danger) 0%, #c62828 100%);
            color: var(--white);
        }

        .modal-btn-yes:hover {
            background: linear-gradient(135deg, #c62828 0%, #b71c1c 100%);
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }

        .modal-btn-no {
            background: linear-gradient(135deg, var(--gray-500) 0%, var(--gray-600) 100%);
            color: var(--white);
        }

        .modal-btn-no:hover {
            background: linear-gradient(135deg, var(--gray-600) 0%, var(--gray-700) 100%);
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }
        
        /* Enhanced Responsive styles */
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
            
            .sidebar {
                position: fixed;
                left: 0;
                top: 80px;
                height: calc(100vh - 80px);
                z-index: 50;
                transform: translateX(-100%);
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .sidebar-toggle {
                display: block;
            }
            
            .chat-area {
                width: 100%;
            }
            
            .message-content {
                max-width: 85%;
            }
            
            .welcome-suggestions {
                grid-template-columns: 1fr;
            }
            
            .chat-messages {
                padding: 1rem;
            }
            
            .chat-input-area {
                padding: 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .logo {
                font-size: 1.25rem;
            }
            
            .logo-icon {
                font-size: 1.5rem;
            }
            
            .sidebar-header {
                padding: 1.5rem;
            }
            
            .welcome-message {
                margin: 1rem;
                padding: 2rem 1rem;
            }
        }
        
        /* Enhanced scrollbar */
        .conversations-list::-webkit-scrollbar,
        .chat-messages::-webkit-scrollbar {
            width: 8px;
        }
        
        .conversations-list::-webkit-scrollbar-track,
        .chat-messages::-webkit-scrollbar-track {
            background: linear-gradient(180deg, var(--gray-100) 0%, var(--gray-200) 100%);
            border-radius: var(--radius-sm);
        }
        
        .conversations-list::-webkit-scrollbar-thumb,
        .chat-messages::-webkit-scrollbar-thumb {
            background: var(--primary-gradient);
            border-radius: var(--radius-sm);
        }
        
        .conversations-list::-webkit-scrollbar-thumb:hover,
        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, var(--primary-dark) 0%, #4c63d2 100%);
        }
    </style>
</head>
<body>



    <!-- Main Content -->
    <div class="main-content">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <button class="new-chat-btn" onclick="startNewConversation()">
                    <i class="fas fa-plus" style="margin-right: 0.5rem;"></i> New Conversation
                </button>
            </div>
            
            <div class="conversations-list" id="conversationsList">
                <?php if (empty($conversations)): ?>
                    <div style="text-align: center; padding: 20px; color: var(--gray-500);">
                        <p>No conversations yet</p>
                        <p style="font-size: 0.8rem;">Start a new chat to begin!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $conv): ?>
                        <?php 
                        $convData = json_decode($conv['conversation_data'], true);
                        $title = $convData['title'] ?? 'New Conversation';
                        $date = date('M j, Y', strtotime($conv['updated_at']));
                        ?>
                        <div class="conversation-item" onclick="loadConversation(<?php echo $conv['id']; ?>)" data-id="<?php echo $conv['id']; ?>">
                            <div class="conversation-title"><?php echo htmlspecialchars($title); ?></div>
                            <div class="conversation-date"><?php echo $date; ?></div>
                            <button class="delete-btn" onclick="deleteConversation(event, <?php echo $conv['id']; ?>)" title="Delete conversation">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Chat Area -->
        <div class="chat-area">
            <div class="chat-header">
                <button class="sidebar-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="chat-title" id="chatTitle">Health Assistant</div>
            </div>
            
            <div class="chat-messages" id="chatMessages">
                <div class="welcome-message" id="welcomeMessage">
                    <h3>👋 Hello! I'm your MediAssist Health Assistant</h3>
                    <p>I'm here to help you with health-related questions, provide general medical information, and guide you through your wellness journey. How can I assist you today?</p>
                    
                    <div class="welcome-suggestions">
                        <div class="suggestion-card" onclick="sendSuggestion('What are the symptoms of common cold?')">
                            <h4>🤧 Symptom Information</h4>
                            <p>Learn about common symptoms and conditions</p>
                        </div>
                        <div class="suggestion-card" onclick="sendSuggestion('How can I maintain a healthy diet?')">
                            <h4>🥗 Nutrition Advice</h4>
                            <p>Get tips for healthy eating and nutrition</p>
                        </div>
                        <div class="suggestion-card" onclick="sendSuggestion('What exercises are good for beginners?')">
                            <h4>🏃‍♂️ Exercise Tips</h4>
                            <p>Discover suitable exercises for your fitness level</p>
                        </div>
                        <div class="suggestion-card" onclick="sendSuggestion('How much sleep do I need?')">
                            <h4>😴 Sleep Health</h4>
                            <p>Learn about healthy sleep patterns</p>
                        </div>
                    </div>
                </div>
                
                <div class="typing-indicator" id="typingIndicator">
                    <div class="typing-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            </div>
            
            <div class="chat-input-area">
                <div class="chat-input-container">
                    <textarea 
                        class="chat-input" 
                        id="chatInput" 
                        placeholder="Ask me anything about your health..."
                        rows="1"
                    ></textarea>
                    <button class="send-btn" id="sendBtn" onclick="sendMessage()">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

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
    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal-content">
            <div class="modal-title">🗑️ Delete Conversation</div>
            <div class="modal-message">Are you sure you want to delete this conversation? This action cannot be undone.</div>
            <div class="modal-buttons">
                <button class="modal-btn modal-btn-no" onclick="hideDeleteModal()">No</button>
                <button class="modal-btn modal-btn-yes" onclick="handleYesClick()">Yes</button>
            </div>
        </div>
    </div>

    <script>
        let currentConversationId = null;
        let currentMessages = [];
        let isTyping = false;

        // Initialize chat
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-resize textarea
            const chatInput = document.getElementById('chatInput');
            chatInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 120) + 'px';
            });

            // Send message on Enter (but not Shift+Enter)
            chatInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });

            // Mobile menu toggle
            document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
                const nav = document.querySelector('nav ul');
                nav.style.display = nav.style.display === 'flex' ? 'none' : 'flex';
            });
        });

        // Toggle sidebar on mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
        }

        let conversationToDelete = null;

        // Show delete confirmation modal
        function deleteConversation(event, conversationId) {
            event.stopPropagation(); // Prevent triggering the conversation load
            conversationToDelete = conversationId;
            showDeleteModal();
        }

        // Show the custom delete modal
        function showDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.add('show');
            document.body.style.overflow = 'hidden'; // Prevent background scrolling
        }

        // Hide the custom delete modal
        function hideDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.remove('show');
            document.body.style.overflow = 'auto'; // Restore scrolling
            conversationToDelete = null;
        }

        // Confirm and execute deletion
        function confirmDelete() {
            if (!conversationToDelete) return;
            
            fetch('chat-api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'delete_conversation',
                    conversation_id: conversationToDelete
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remove conversation from sidebar
                    const conversationElement = document.querySelector(`[data-id="${conversationToDelete}"]`);
                    if (conversationElement) {
                        conversationElement.remove();
                    }
                    
                    // Check if no conversations left
                    const conversationsList = document.getElementById('conversationsList');
                    if (conversationsList.children.length === 0) {
                        conversationsList.innerHTML = `
                            <div style="text-align: center; padding: 20px; color: var(--gray-500);">
                                <p>No conversations yet</p>
                                <p style="font-size: 0.8rem;">Start a new chat to begin!</p>
                            </div>
                        `;
                    }
                    
                    hideDeleteModal();
                } else {
                    alert('Failed to delete conversation. Please try again.');
                    hideDeleteModal();
                }
            })
            .catch(error => {
                console.error('Error deleting conversation:', error);
                alert('An error occurred while deleting the conversation.');
                hideDeleteModal();
            });
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target === modal) {
                hideDeleteModal();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                hideDeleteModal();
            }
        });

        // Start new conversation
        function startNewConversation() {
            currentConversationId = null;
            currentMessages = [];
            
            // Clear chat messages
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.innerHTML = `
                <div class="welcome-message" id="welcomeMessage">
                    <h3>👋 Hello! I'm your MediAssist Health Assistant</h3>
                    <p>I'm here to help you with health-related questions, provide general medical information, and guide you through your wellness journey. How can I assist you today?</p>
                    
                    <div class="welcome-suggestions">
                        <div class="suggestion-card" onclick="sendSuggestion('What are the symptoms of common cold?')">
                            <h4>🤧 Symptom Information</h4>
                            <p>Learn about common symptoms and conditions</p>
                        </div>
                        <div class="suggestion-card" onclick="sendSuggestion('How can I maintain a healthy diet?')">
                            <h4>🥗 Nutrition Advice</h4>
                            <p>Get tips for healthy eating and nutrition</p>
                        </div>
                        <div class="suggestion-card" onclick="sendSuggestion('What exercises are good for beginners?')">
                            <h4>🏃‍♂️ Exercise Tips</h4>
                            <p>Discover suitable exercises for your fitness level</p>
                        </div>
                        <div class="suggestion-card" onclick="sendSuggestion('How much sleep do I need?')">
                            <h4>😴 Sleep Health</h4>
                            <p>Learn about healthy sleep patterns</p>
                        </div>
                    </div>
                </div>
                
                <div class="typing-indicator" id="typingIndicator">
                    <div class="typing-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            `;
            
            // Update chat title
            document.getElementById('chatTitle').textContent = 'Health Assistant';
            
            // Remove active class from all conversations
            document.querySelectorAll('.conversation-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Close sidebar on mobile
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.remove('open');
            }
        }

        // Load existing conversation
        function loadConversation(conversationId) {
            fetch('chat-api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'load_conversation',
                    conversation_id: conversationId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentConversationId = conversationId;
                    currentMessages = data.messages || [];
                    
                    // Update chat title
                    document.getElementById('chatTitle').textContent = data.title || 'Health Assistant';
                    
                    // Clear and populate messages
                    const chatMessages = document.getElementById('chatMessages');
                    chatMessages.innerHTML = '<div class="typing-indicator" id="typingIndicator"><div class="typing-dots"><span></span><span></span><span></span></div></div>';
                    
                    // Add messages
                    currentMessages.forEach(message => {
                        addMessageToChat(message.role, message.content, false);
                    });
                    
                    // Update active conversation
                    document.querySelectorAll('.conversation-item').forEach(item => {
                        item.classList.remove('active');
                    });
                    document.querySelector(`[data-id="${conversationId}"]`).classList.add('active');
                    
                    // Close sidebar on mobile
                    if (window.innerWidth <= 768) {
                        document.getElementById('sidebar').classList.remove('open');
                    }
                }
            })
            .catch(error => {
                console.error('Error loading conversation:', error);
            });
        }

        // Send suggestion
        function sendSuggestion(text) {
            document.getElementById('chatInput').value = text;
            sendMessage();
        }

        // Send message
        function sendMessage() {
            const input = document.getElementById('chatInput');
            const message = input.value.trim();
            
            if (!message || isTyping) return;
            
            // Clear input
            input.value = '';
            input.style.height = 'auto';
            
            // Hide welcome message
            const welcomeMessage = document.getElementById('welcomeMessage');
            if (welcomeMessage) {
                welcomeMessage.style.display = 'none';
            }
            
            // Add user message to chat
            addMessageToChat('user', message);
            currentMessages.push({ role: 'user', content: message });
            
            // Show typing indicator
            showTypingIndicator();
            
            // Send to API
            fetch('chat-api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'send_message',
                    message: message,
                    conversation_id: currentConversationId,
                    messages: currentMessages
                })
            })
            .then(response => response.json())
            .then(data => {
                hideTypingIndicator();
                
                if (data.success) {
                    // Add assistant response
                    addMessageToChat('assistant', data.response);
                    currentMessages.push({ role: 'assistant', content: data.response });
                    
                    // Update conversation ID if new
                    if (data.conversation_id) {
                        currentConversationId = data.conversation_id;
                        
                        // Update sidebar if new conversation
                        if (data.is_new_conversation) {
                            updateSidebar(data.conversation_id, data.title);
                            document.getElementById('chatTitle').textContent = data.title;
                        }
                    }
                } else {
                    addMessageToChat('assistant', 'Sorry, I encountered an error. Please try again.');
                }
            })
            .catch(error => {
                hideTypingIndicator();
                console.error('Error:', error);
                addMessageToChat('assistant', 'Sorry, I encountered an error. Please try again.');
            });
        }

        // Enhanced markdown parsing function
        function parseMarkdown(text) {
            // Convert **text** to bold
            text = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
            
            // Convert *text* to italic
            text = text.replace(/\*(.*?)\*/g, '<em>$1</em>');
            
            // Convert ### Heading to h3
            text = text.replace(/^### (.*$)/gm, '<h3>$1</h3>');
            
            // Convert ## Heading to h2
            text = text.replace(/^## (.*$)/gm, '<h2>$1</h2>');
            
            // Convert # Heading to h1
            text = text.replace(/^# (.*$)/gm, '<h1>$1</h1>');
            
            // Convert bullet points (- item or * item)
            text = text.replace(/^[\*\-] (.*$)/gm, '<li>$1</li>');
            
            // Wrap consecutive <li> elements in <ul>
            text = text.replace(/(<li>.*<\/li>)/gs, function(match) {
                return '<ul>' + match + '</ul>';
            });
            
            // Convert numbered lists (1. item)
            text = text.replace(/^\d+\. (.*$)/gm, '<li>$1</li>');
            
            // Convert line breaks
            text = text.replace(/\n/g, '<br>');
            
            return text;
        }

        // Enhanced add message to chat function
        function addMessageToChat(role, content, scroll = true) {
            const chatMessages = document.getElementById('chatMessages');
            const typingIndicator = document.getElementById('typingIndicator');
            
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${role}`;
            
            const avatar = role === 'user' ? '👨🏻‍💼' : '🤖';
            const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            
            // Parse markdown for assistant messages
            const formattedContent = role === 'assistant' ? parseMarkdown(content) : content.replace(/\n/g, '<br>');
            
            messageDiv.innerHTML = `
                <div class="message-avatar">${avatar}</div>
                <div class="message-content">
                    <div class="message-text">${formattedContent}</div>
                    <div class="message-time">${time}</div>
                </div>
            `;
            
            chatMessages.insertBefore(messageDiv, typingIndicator);
            
            if (scroll) {
                setTimeout(() => {
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                }, 100);
            }
        }

        // Show typing indicator
        function showTypingIndicator() {
            isTyping = true;
            document.getElementById('typingIndicator').style.display = 'flex';
            document.getElementById('sendBtn').disabled = true;
            
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function handleYesClick() {
            
            const activeConversation = document.querySelector('.conversation-item.active');
                if (activeConversation) {              
                    confirmDelete();
                    startNewConversation();
                    window.location.href = "http://localhost/FYP/chatbot.php";
                }
                confirmDelete();

                
  
            }
        // Hide typing indicator
        function hideTypingIndicator() {
            isTyping = false;
            document.getElementById('typingIndicator').style.display = 'none';
            document.getElementById('sendBtn').disabled = false;
        }

        // Update sidebar with new conversation
        function updateSidebar(conversationId, title) {
            const conversationsList = document.getElementById('conversationsList');
            
            // Remove "no conversations" message if exists
            const noConvMessage = conversationsList.querySelector('div[style*="text-align: center"]');
            if (noConvMessage) {
                noConvMessage.remove();
            }
            
            // Create new conversation item
            const conversationItem = document.createElement('div');
            conversationItem.className = 'conversation-item active';
            conversationItem.setAttribute('data-id', conversationId);
            conversationItem.onclick = () => loadConversation(conversationId);
            
            const now = new Date();
            const date = now.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            
            conversationItem.innerHTML = `
                <div class="conversation-title">${title}</div>
                <div class="conversation-date">${date}</div>
                <button class="delete-btn" onclick="deleteConversation(event, ${conversationId})" title="Delete conversation">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            // Remove active class from other conversations
            document.querySelectorAll('.conversation-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Add to top of list
            conversationsList.insertBefore(conversationItem, conversationsList.firstChild);
        }
    </script>
</body>
</html>