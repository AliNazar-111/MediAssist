<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

require_once 'config.php';

// Gemini API configuration
define('GEMINI_API_KEY', 'AIzaSyDhLidcz8Yy4vAvh9zc4C_zn_G35P5Wli4');
define('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent');

$userId = $_SESSION['user_id'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

// Function to call Gemini API
function callGeminiAPI($messages)
{
    $systemPrompt = "You are a helpful medical assistant for MediAssist, a healthcare platform. You provide general health information, wellness tips, and guidance. Always remind users that your advice is for informational purposes only and they should consult healthcare professionals for medical decisions. Be empathetic, professional, and helpful. Keep responses concise but informative. If there is a question other that medical assistance say I can't assist you with this!";

    // Format messages for Gemini API
    $contents = [];

    // Add system message as first user message
    $contents[] = [
        'role' => 'user',
        'parts' => [['text' => $systemPrompt]]
    ];

    $contents[] = [
        'role' => 'model',
        'parts' => [['text' => 'I understand. I\'m your MediAssist health assistant, ready to provide helpful health information and guidance while emphasizing the importance of professional medical consultation for specific health concerns.']]
    ];

    // Add conversation messages
    foreach ($messages as $message) {
        $role = $message['role'] === 'user' ? 'user' : 'model';
        $contents[] = [
            'role' => $role,
            'parts' => [['text' => $message['content']]]
        ];
    }

    $data = [
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => 0.7,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 1024,
        ],
        'safetySettings' => [
            [
                'category' => 'HARM_CATEGORY_HARASSMENT',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ],
            [
                'category' => 'HARM_CATEGORY_HATE_SPEECH',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ],
            [
                'category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ],
            [
                'category' => 'HARM_CATEGORY_DANGEROUS_CONTENT',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ]
        ]
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, GEMINI_ENDPOINT . '?key=' . GEMINI_API_KEY);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        error_log("Gemini API Error: HTTP $httpCode - $response");
        return false;
    }

    $responseData = json_decode($response, true);

    if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
        return $responseData['candidates'][0]['content']['parts'][0]['text'];
    }

    return false;
}

// Function to generate conversation title using AI
function generateConversationTitle($userMessage)
{
    $prompt = "Based on this user's first message in a health consultation chat, generate a short, descriptive title (maximum 4-5 words) that summarizes the main health topic or concern. Be concise and professional. Only return the title, nothing else. User message: \"" . $userMessage . "\"";

    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $prompt]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.3,
            'topK' => 20,
            'topP' => 0.8,
            'maxOutputTokens' => 50
        ]
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, GEMINI_ENDPOINT . '?key=' . GEMINI_API_KEY);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $responseData = json_decode($response, true);
        if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
            $title = trim($responseData['candidates'][0]['content']['parts'][0]['text']);
            // Clean up the title - remove quotes and limit length
            $title = str_replace(['"', "'", "\n", "\r"], '', $title);
            $title = substr($title, 0, 50); // Limit to 50 characters
            return $title ?: 'Health Consultation';
        }
    }

    // Fallback title generation based on keywords
    $userMessage = strtolower($userMessage);
    if (strpos($userMessage, 'pain') !== false) return 'Pain Management';
    if (strpos($userMessage, 'fever') !== false) return 'Fever Symptoms';
    if (strpos($userMessage, 'headache') !== false) return 'Headache Relief';
    if (strpos($userMessage, 'diet') !== false || strpos($userMessage, 'nutrition') !== false) return 'Nutrition Advice';
    if (strpos($userMessage, 'exercise') !== false || strpos($userMessage, 'workout') !== false) return 'Exercise Guidance';
    if (strpos($userMessage, 'sleep') !== false) return 'Sleep Health';
    if (strpos($userMessage, 'stress') !== false || strpos($userMessage, 'anxiety') !== false) return 'Mental Health';

    return 'Health Consultation';
}

// Function to save conversation
function saveConversation($conn, $userId, $conversationId, $messages, $title)
{
    try {
        $conversationData = [
            'title' => $title,
            'messages' => $messages
        ];

        if ($conversationId) {
            // Update existing conversation
            $stmt = $conn->prepare("UPDATE conversations SET conversation_data = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?");
            $stmt->execute([json_encode($conversationData), $conversationId, $userId]);
            return $conversationId;
        } else {
            // Create new conversation
            $stmt = $conn->prepare("INSERT INTO conversations (user_id, conversation_data) VALUES (?, ?)");
            $stmt->execute([$userId, json_encode($conversationData)]);
            return $conn->lastInsertId();
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return false;
    }
}

// Function to load conversation
function loadConversation($conn, $conversationId, $userId)
{
    try {
        $stmt = $conn->prepare("SELECT conversation_data FROM conversations WHERE id = ? AND user_id = ?");
        $stmt->execute([$conversationId, $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            return json_decode($result['conversation_data'], true);
        }

        return null;
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return null;
    }
}

// Function to delete conversation
function deleteConversation($conn, $conversationId, $userId)
{
    try {
        $stmt = $conn->prepare("DELETE FROM conversations WHERE id = ? AND user_id = ?");
        $stmt->execute([$conversationId, $userId]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return false;
    }
}

// Handle different actions
switch ($action) {
    case 'send_message':
        $message = $input['message'] ?? '';
        $conversationId = $input['conversation_id'] ?? null;
        $messages = $input['messages'] ?? [];

        if (empty($message)) {
            echo json_encode(['success' => false, 'error' => 'Message is required']);
            exit();
        }

        // Call Gemini API
        $response = callGeminiAPI($messages);

        if ($response === false) {
            echo json_encode(['success' => false, 'error' => 'Failed to get response from AI']);
            exit();
        }

        // Add assistant response to messages
        $messages[] = ['role' => 'assistant', 'content' => $response];

        // Generate title for new conversation
        $isNewConversation = !$conversationId;
        $title = 'Health Assistant';

        if ($isNewConversation && count($messages) >= 2) {
            // Use the enhanced title generation
            $title = generateConversationTitle($messages[0]['content']);
        } else if ($conversationId) {
            // Get existing title
            $existingConv = loadConversation($conn, $conversationId, $userId);
            $title = $existingConv['title'] ?? 'Health Assistant';
        }

        // Save conversation
        $savedConversationId = saveConversation($conn, $userId, $conversationId, $messages, $title);

        if ($savedConversationId) {
            echo json_encode([
                'success' => true,
                'response' => $response,
                'conversation_id' => $savedConversationId,
                'title' => $title,
                'is_new_conversation' => $isNewConversation
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to save conversation']);
        }
        break;

    case 'load_conversation':
        $conversationId = $input['conversation_id'] ?? null;

        if (!$conversationId) {
            echo json_encode(['success' => false, 'error' => 'Conversation ID is required']);
            exit();
        }

        $conversation = loadConversation($conn, $conversationId, $userId);

        if ($conversation) {
            echo json_encode([
                'success' => true,
                'messages' => $conversation['messages'] ?? [],
                'title' => $conversation['title'] ?? 'Health Assistant'
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Conversation not found']);
        }
        break;

    case 'delete_conversation':
        $conversationId = $input['conversation_id'] ?? null;

        if (!$conversationId) {
            echo json_encode(['success' => false, 'error' => 'Conversation ID is required']);
            exit();
        }

        $deleted = deleteConversation($conn, $conversationId, $userId);

        if ($deleted) {
            echo json_encode(['success' => true, 'message' => 'Conversation deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to delete conversation']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
        break;
}
