<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['user_name'] : '';
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

// Include database connection
require_once 'config.php';

// Gemini API configuration
define('GEMINI_API_KEY', 'AIzaSyDhLidcz8Yy4vAvh9zc4C_zn_G35P5Wli4');
define('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent');

$assessmentId = $_GET['id'] ?? null;
$assessment = null;
$symptoms = [];
$details = null;
$riskFactors = null;
$assessmentError = '';
$aiAnalysis = null;
$isLoading = false;
$saveSuccess = false;
$saveError = '';

// Handle save complete assessment with AI results
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_complete_assessment'])) {
    if ($isLoggedIn && $assessmentId && isset($_POST['ai_results'])) {
        try {
            $aiResults = json_decode($_POST['ai_results'], true);
            
            // Check if already saved
            $stmt = $conn->prepare("SELECT id FROM ai_analysis_results WHERE assessment_id = ?");
            $stmt->execute([$assessmentId]);
            
            if (!$stmt->fetch()) {
                // Save the complete AI analysis
                $stmt = $conn->prepare("
                    INSERT INTO ai_analysis_results 
                    (assessment_id, user_id, primary_diagnosis, secondary_diagnoses, confidence_level, 
                     detailed_analysis, immediate_recommendations, red_flags, home_care, follow_up, 
                     prevention, raw_response, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $secondaryDiagnoses = is_array($aiResults['secondary_diagnoses']) ? 
                    implode(';', $aiResults['secondary_diagnoses']) : $aiResults['secondary_diagnoses'];
                
                $stmt->execute([
                    $assessmentId,
                    $userId,
                    $aiResults['primary_diagnosis'],
                    $secondaryDiagnoses,
                    $aiResults['confidence_level'],
                    $aiResults['detailed_analysis'],
                    $aiResults['immediate_recommendations'],
                    $aiResults['red_flags'],
                    $aiResults['home_care'],
                    $aiResults['follow_up'],
                    $aiResults['prevention'],
                    $aiResults['raw_response']
                ]);
                
                // Also save to saved_assessments if not already there
                $stmt = $conn->prepare("SELECT id FROM saved_assessments WHERE user_id = ? AND assessment_id = ?");
                $stmt->execute([$userId, $assessmentId]);
                
                if (!$stmt->fetch()) {
                    $stmt = $conn->prepare("INSERT INTO saved_assessments (user_id, assessment_id, saved_at) VALUES (?, ?, NOW())");
                    $stmt->execute([$userId, $assessmentId]);
                }
                
                $saveSuccess = true;
            } else {
                $saveError = "Assessment results already saved to your records.";
            }
        } catch (PDOException $e) {
            $saveError = "Failed to save assessment results. Please try again.";
            error_log("Save complete assessment error: " . $e->getMessage());
        }
    } else {
        $saveError = "Please log in to save assessment results.";
    }
}

if ($assessmentId) {
    try {
        // Get assessment data
        $stmt = $conn->prepare("SELECT a.*, u.name as user_name 
                               FROM assessments a 
                               LEFT JOIN users u ON a.user_id = u.id 
                               WHERE a.id = :id");
        $stmt->bindParam(':id', $assessmentId);
        $stmt->execute();
        $assessment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$assessment) {
            $assessmentError = "Assessment not found. Please try again.";
        } else {
            // Get assessment symptoms with names
            $stmt = $conn->prepare("SELECT as_symp.*, s.name as symptom_name, s.category
                                   FROM assessment_symptoms as_symp
                                   JOIN symptoms s ON as_symp.symptom_id = s.id 
                                   WHERE as_symp.assessment_id = :id");
            $stmt->bindParam(':id', $assessmentId);
            $stmt->execute();
            $symptoms = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get assessment details
            $stmt = $conn->prepare("SELECT * FROM assessment_details WHERE assessment_id = :id");
            $stmt->bindParam(':id', $assessmentId);
            $stmt->execute();
            $details = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Get risk factors
            $stmt = $conn->prepare("SELECT * FROM assessment_risk_factors WHERE assessment_id = :id");
            $stmt->bindParam(':id', $assessmentId);
            $stmt->execute();
            $riskFactors = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Get AI analysis
            $aiAnalysis = getAIAnalysis($assessment, $symptoms, $details, $riskFactors);
        }
        
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $assessmentError = "Database error occurred. Please try again.";
    }
} else {
    $assessmentError = "No assessment ID provided. Please complete a symptom assessment first.";
}

// Function to get AI analysis using Gemini API
function getAIAnalysis($assessment, $symptoms, $details, $riskFactors) {
    if (empty($symptoms)) {
        return null;
    }
    
    // Prepare patient data for AI analysis
    $patientData = [
        'gender' => $assessment['gender'],
        'age_range' => $assessment['age_range'],
        'duration' => $details['duration'] ?? 'not specified',
        'severity' => $details['severity'] ?? 'not specified',
        'symptoms' => array_map(function($symptom) {
            return [
                'name' => $symptom['symptom_name'],
                'severity' => $symptom['severity'],
                'category' => $symptom['category']
            ];
        }, $symptoms)
    ];
    
    // Add risk factors if available
    if ($riskFactors) {
        $patientData['risk_factors'] = [
            'chronic_conditions' => $riskFactors['chronic_conditions'] ?? 'none',
            'medications' => $riskFactors['medications'] ?? 'none',
            'allergies' => $riskFactors['allergies'] ?? 'none',
            'family_history' => $riskFactors['family_history'] ?? 'none'
        ];
    }
    
    // Create comprehensive prompt for medical analysis
    $prompt = createMedicalAnalysisPrompt($patientData);
    
    // Call Gemini API
    $response = callGeminiForMedicalAnalysis($prompt);
    
    if ($response) {
        return parseAIResponse($response);
    }
    
    return null;
}

// Function to create a comprehensive medical analysis prompt
function createMedicalAnalysisPrompt($patientData) {
    $symptomsText = '';
    foreach ($patientData['symptoms'] as $symptom) {
        $symptomsText .= "- {$symptom['name']} (Severity: {$symptom['severity']}/10, Category: {$symptom['category']})\n";
    }
    
    $riskFactorsText = '';
    if (isset($patientData['risk_factors'])) {
        $rf = $patientData['risk_factors'];
        $riskFactorsText = "
**Risk Factors:**
- Chronic Conditions: {$rf['chronic_conditions']}
- Current Medications: {$rf['medications']}
- Known Allergies: {$rf['allergies']}
- Family History: {$rf['family_history']}";
    }
    
    $prompt = "You are an experienced medical AI assistant. Analyze these symptoms and provide a structured medical assessment.

**Patient Information:**
- Gender: {$patientData['gender']}
- Age Range: {$patientData['age_range']}
- Symptom Duration: {$patientData['duration']}
- Overall Severity: {$patientData['severity']}/10

**Reported Symptoms:**
{$symptomsText}
{$riskFactorsText}

Please provide your analysis using EXACTLY this format (include the headers exactly as shown):

**PRIMARY_DIAGNOSIS:**
[Most likely condition - be specific]

**SECONDARY_DIAGNOSES:**
[2-3 other possible conditions separated by semicolons]

**CONFIDENCE_LEVEL:**
[High/Medium/Low]

**DETAILED_ANALYSIS:**
[Explain why these conditions are likely based on the symptoms, age, and other factors. Include reasoning about symptom patterns.]

**IMMEDIATE_RECOMMENDATIONS:**
[Specific actionable steps the patient should take right now]

**RED_FLAGS:**
[Warning signs that require immediate medical attention - be specific about when to seek emergency care]

**HOME_CARE:**
[Safe self-care measures for symptom management]

**FOLLOW_UP:**
[When and why to seek medical care - be specific about timeframes]

**PREVENTION:**
[Specific preventive measures for the future]

Important: Provide detailed, actionable advice. This is for informational purposes only - always recommend consulting healthcare professionals.";

    return $prompt;
}

// Function to call Gemini API for medical analysis
function callGeminiForMedicalAnalysis($prompt) {
    $data = [
        'contents' => [
            [
                'role' => 'user',
                'parts' => [['text' => $prompt]]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.3,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 2048,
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

// Function to parse AI response into structured data
function parseAIResponse($response) {
    $analysis = [
        'primary_diagnosis' => '',
        'secondary_diagnoses' => [],
        'confidence_level' => 'medium',
        'detailed_analysis' => '',
        'immediate_recommendations' => '',
        'red_flags' => '',
        'home_care' => '',
        'follow_up' => '',
        'prevention' => '',
        'raw_response' => $response
    ];
    
    // More flexible parsing patterns
    $patterns = [
        'primary_diagnosis' => '/(?:\*\*PRIMARY[_\s]DIAGNOSIS:?\*\*|PRIMARY[_\s]DIAGNOSIS:?)\s*\n?(.*?)(?=\n\*\*|\n[A-Z_\s]+:|$)/si',
        'secondary_diagnoses' => '/(?:\*\*SECONDARY[_\s]DIAGNOSES:?\*\*|SECONDARY[_\s]DIAGNOSES:?)\s*\n?(.*?)(?=\n\*\*|\n[A-Z_\s]+:|$)/si',
        'confidence_level' => '/(?:\*\*CONFIDENCE[_\s]LEVEL:?\*\*|CONFIDENCE[_\s]LEVEL:?)\s*\n?(.*?)(?=\n\*\*|\n[A-Z_\s]+:|$)/si',
        'detailed_analysis' => '/(?:\*\*DETAILED[_\s]ANALYSIS:?\*\*|DETAILED[_\s]ANALYSIS:?)\s*\n?(.*?)(?=\n\*\*|\n[A-Z_\s]+:|$)/si',
        'immediate_recommendations' => '/(?:\*\*IMMEDIATE[_\s]RECOMMENDATIONS:?\*\*|IMMEDIATE[_\s]RECOMMENDATIONS:?)\s*\n?(.*?)(?=\n\*\*|\n[A-Z_\s]+:|$)/si',
        'red_flags' => '/(?:\*\*RED[_\s]FLAGS:?\*\*|RED[_\s]FLAGS:?)\s*\n?(.*?)(?=\n\*\*|\n[A-Z_\s]+:|$)/si',
        'home_care' => '/(?:\*\*HOME[_\s]CARE:?\*\*|HOME[_\s]CARE:?)\s*\n?(.*?)(?=\n\*\*|\n[A-Z_\s]+:|$)/si',
        'follow_up' => '/(?:\*\*FOLLOW[_\s]UP:?\*\*|FOLLOW[_\s]UP:?)\s*\n?(.*?)(?=\n\*\*|\n[A-Z_\s]+:|$)/si',
        'prevention' => '/(?:\*\*PREVENTION:?\*\*|PREVENTION:?)\s*\n?(.*?)(?=\n\*\*|\n[A-Z_\s]+:|$)/si'
    ];
    
    foreach ($patterns as $key => $pattern) {
        if (preg_match($pattern, $response, $matches)) {
            $content = trim($matches[1]);
            
            // Clean up content
            $content = preg_replace('/^\s*[-*•]\s*/', '', $content);
            $content = preg_replace('/^\s*\d+\.\s*/', '', $content);
            $content = trim($content);
            
            if ($key === 'secondary_diagnoses' && !empty($content)) {
                $diagnoses = preg_split('/[;\n,]/', $content);
                $analysis[$key] = array_filter(array_map('trim', $diagnoses));
            } elseif ($key === 'confidence_level') {
                $analysis[$key] = strtolower(trim($content));
                if (!in_array($analysis[$key], ['high', 'medium', 'low'])) {
                    $analysis[$key] = 'medium';
                }
            } else {
                $analysis[$key] = $content;
            }
        }
    }
    
    // Add default recommendations if none found
    if (empty($analysis['immediate_recommendations'])) {
        $analysis['immediate_recommendations'] = 'Monitor your symptoms closely and consider consulting a healthcare provider if symptoms persist or worsen.';
    }
    
    if (empty($analysis['follow_up'])) {
        $analysis['follow_up'] = 'Schedule a follow-up appointment with your healthcare provider within 1-2 weeks if symptoms continue.';
    }
    
    if (empty($analysis['home_care'])) {
        $analysis['home_care'] = 'Rest, stay hydrated, and maintain good hygiene. Take over-the-counter medications as needed for symptom relief.';
    }
    
    return $analysis;
}

// Get available doctors
$doctors = [];
try {
    $stmt = $conn->prepare("SELECT * FROM doctors WHERE is_active = 1");
    $stmt->execute();
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Assessment Results - MediAssist</title>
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
        
        .mobile-menu-btn1 {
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
        
        .mobile-menu-btn1:hover {
            background: var(--gray-100);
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
        
        .btn-success {
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            color: var(--white);
        }
        
        .btn-secondary {
            background: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }
        
        .btn-secondary:hover {
            background: var(--gray-200);
            color: var(--gray-800);
        }
        
    
        /* FIXED: Main content with proper spacing */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
            padding-top: 100px; /* FIXED: Proper spacing from fixed header */
        }
        
        /* FIXED: Page header - now properly visible */
        .page-header {
            background: linear-gradient(135deg, var(--primary-gradient), var(--accent-gradient));
            padding: 4rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            border-radius: var(--radius-2xl);
            margin-bottom: 3rem;
            box-shadow: var(--shadow-xl);
            /* FIXED: Ensure it's always visible */
            display: block;
            width: 100%;
        }
         .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #4facfe 100%);
            padding: 4rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            border-radius: var(--radius-2xl);
            margin-bottom: 3rem;
            box-shadow: var(--shadow-xl);
            /* FIXED: Ensure it's always visible */
            display: block;
            width: 100%;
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
            color: var(--white);
            font-weight: 800;
            position: relative;
            z-index: 2;
        }
        
        .ai-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            color: var(--white);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            font-weight: 600;
            margin-left: 0.5rem;
            margin-top: 40px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .page-header p {
            font-size: 1.1rem;
            color: var(--white);
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
            position: relative;
            z-index: 2;
        }
        
        /* Enhanced Assessment summary */
        .assessment-summary {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .assessment-summary::before {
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
        
        .assessment-summary > * {
            position: relative;
            z-index: 2;
        }
        
        .summary-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .summary-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .summary-item {
            text-align: center;
            padding: 1rem;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--white) 100%);
            border-radius: var(--radius-lg);
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
        }
        
        .summary-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .summary-label {
            font-size: 0.9rem;
            color: var(--gray-500);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .summary-value {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--gray-800);
        }
        
        .reported-symptoms {
            margin-top: 2rem;
        }
        
        .reported-symptoms h4 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--gray-800);
        }
        
        .symptoms-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        
        .symptom-tag {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--accent-light) 100%);
            color: var(--primary-dark);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            font-weight: 600;
            border: 1px solid rgba(102, 126, 234, 0.2);
            transition: var(--transition-normal);
        }
        
        .symptom-tag:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }
        
        /* Enhanced AI Analysis Section */
        .ai-analysis {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            padding: 2.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .ai-analysis::before {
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
        
        .ai-analysis > * {
            position: relative;
            z-index: 2;
        }
        
        .ai-analysis-header {
            display: flex;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .ai-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-gradient);
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.5rem;
            box-shadow: var(--shadow-md);
        }
        
        .ai-analysis-title {
            font-size: 1.8rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .confidence-badge {
            margin-left: auto;
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius-full);
            font-weight: 700;
            font-size: 0.9rem;
            box-shadow: var(--shadow-sm);
        }
        
        .confidence-high {
            background: linear-gradient(135deg, var(--success-light) 0%, #d1fae5 100%);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        
        .confidence-medium {
            background: linear-gradient(135deg, var(--warning-light) 0%, #fef3c7 100%);
            color: #d69e2e;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        
        .confidence-low {
            background: linear-gradient(135deg, var(--danger-light) 0%, #fee2e2 100%);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .diagnosis-section {
            margin-bottom: 2rem;
        }
        
        .primary-diagnosis {
            background: linear-gradient(135deg, var(--success-light) 0%, #f0fdf4 100%);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(16, 185, 129, 0.2);
            box-shadow: var(--shadow-sm);
        }
        
        .primary-diagnosis h3 {
            color: var(--success);
            font-size: 1.4rem;
            margin-bottom: 1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .secondary-diagnoses {
            background: linear-gradient(135deg, var(--warning-light) 0%, #fffbeb 100%);
            border-radius: var(--radius-lg);
            padding: 2rem;
            border: 1px solid rgba(245, 158, 11, 0.2);
            box-shadow: var(--shadow-sm);
        }
        
        .secondary-diagnoses h4 {
            color: #d69e2e;
            font-size: 1.2rem;
            margin-bottom: 1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .secondary-list {
            list-style: none;
            padding: 0;
        }
        
        .secondary-list li {
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(245, 158, 11, 0.1);
            font-weight: 500;
        }
        
        .secondary-list li:last-child {
            border-bottom: none;
        }
        
        .analysis-content {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--white) 100%);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-bottom: 1.5rem;
            line-height: 1.7;
            border: 1px solid var(--gray-200);
            box-shadow: var(--shadow-sm);
        }
        
        .analysis-content h4 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--gray-800);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .recommendations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .recommendation-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            transition: var(--transition-normal);
            border: 1px solid var(--gray-200);
            position: relative;
            overflow: hidden;
        }
        
        .recommendation-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            opacity: 0.03;
            z-index: 1;
        }
        
        .recommendation-card > * {
            position: relative;
            z-index: 2;
        }
        
        .recommendation-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }
        
        .recommendation-card.urgent {
            border-left: 4px solid var(--danger);
        }
        
        .recommendation-card.urgent::before {
            background: linear-gradient(135deg, var(--danger-light) 0%, #fef2f2 100%);
        }
        
        .recommendation-card.care {
            border-left: 4px solid var(--primary);
        }
        
        .recommendation-card.care::before {
            background: linear-gradient(135deg, var(--primary-light) 0%, #f0f9ff 100%);
        }
        
        .recommendation-card.followup {
            border-left: 4px solid var(--warning);
        }
        
        .recommendation-card.followup::before {
            background: linear-gradient(135deg, var(--warning-light) 0%, #fffbeb 100%);
        }
        
        .recommendation-card.prevention {
            border-left: 4px solid var(--success);
        }
        
        .recommendation-card.prevention::before {
            background: linear-gradient(135deg, var(--success-light) 0%, #f0fdf4 100%);
        }
        
        .recommendation-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-full);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
        }
        
        .urgent .recommendation-icon {
            background: linear-gradient(135deg, var(--danger-light) 0%, #fee2e2 100%);
            color: var(--danger);
        }
        
        .care .recommendation-icon {
            background: linear-gradient(135deg, var(--primary-light) 0%, #e0f7ff 100%);
            color: var(--primary);
        }
        
        .followup .recommendation-icon {
            background: linear-gradient(135deg, var(--warning-light) 0%, #fef3c7 100%);
            color: #d69e2e;
        }
        
        .prevention .recommendation-icon {
            background: linear-gradient(135deg, var(--success-light) 0%, #d3f9d8 100%);
            color: var(--success);
        }
        
        .recommendation-card h4 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--gray-800);
        }
        
        .recommendation-card p {
            color: var(--gray-600);
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        
        /* Enhanced Loading and Error states */
        .loading-spinner {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 4rem;
            flex-direction: column;
            gap: 1rem;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid var(--gray-200);
            border-top: 4px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .error-message {
            background: linear-gradient(135deg, var(--danger-light) 0%, #fef2f2 100%);
            color: var(--danger);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 2rem;
            font-weight: 600;
            border: 1px solid rgba(239, 68, 68, 0.2);
            box-shadow: var(--shadow-sm);
        }
        
        .success-message {
            background: linear-gradient(135deg, var(--success-light) 0%, #f0fdf4 100%);
            color: var(--success);
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 2rem;
            font-weight: 600;
            border: 1px solid rgba(16, 185, 129, 0.2);
            box-shadow: var(--shadow-sm);
        }
        
        .disclaimer {
            background: linear-gradient(135deg, var(--warning-light) 0%, #fffbeb 100%);
            border: 1px solid rgba(245, 158, 11, 0.2);
            padding: 2rem;
            border-radius: var(--radius-lg);
            margin-top: 3rem;
            box-shadow: var(--shadow-sm);
        }
        
        .disclaimer h4 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--gray-800);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .disclaimer p {
            color: var(--gray-700);
            font-size: 0.95rem;
            line-height: 1.6;
        }
        
        /* Enhanced Actions section */
        .actions {
            margin-top: 3rem;
            text-align: center;
            padding: 2rem 0;
        }
        
        .actions .btn {
            margin: 0 0.75rem 1rem;
            min-width: 180px;
            padding: 1rem 2rem;
            font-size: 1rem;
        }
        
        /* Save Assessment Section */
        .save-assessment-section {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid var(--gray-200);
            text-align: center;
        }
        
        .save-assessment-section h3 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--gray-800);
        }
        
        .save-assessment-section p {
            color: var(--gray-600);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }
        
        /* Enhanced Footer */
        footer {
            background: var(--gray-900);
            color: var(--white);
            padding: 4rem 0 2rem;
            margin-top: 4rem;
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
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
            margin-bottom: 3rem;
        }
        
        .footer-column h3 {
            font-size: 1.3rem;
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
        
        /* Enhanced Responsive styles */
        @media (max-width: 1024px) {
            .recommendations-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            }
            
            .summary-content {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
            
            .main-container {
                padding: 1rem;
                padding-top: 90px; /* Adjusted for mobile */
            }
            
            .page-header {
                padding: 3rem 1.5rem;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .ai-analysis-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .confidence-badge {
                margin-left: 0;
            }
            
            .recommendations-grid {
                grid-template-columns: 1fr;
            }
            
            .summary-content {
                grid-template-columns: 1fr;
            }
            
            .actions .btn {
                display: block;
                width: 100%;
                margin: 0 0 1rem;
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
            
            .ai-analysis,
            .assessment-summary,
            .save-assessment-section {
                padding: 1.5rem;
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
            <a href="login.php" class="btn1 btn-outline-login">Login</a>
            <?php endif; ?>
            
            <button class="mobile-menu-btn1">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    
    <!-- Enhanced Main Content -->
    <main class="main-container">
        <?php if ($assessmentError): ?>
            <!-- Error state page header -->
            <div class="page-header">
                <h1>Assessment Error</h1>
                <p><?php echo htmlspecialchars($assessmentError); ?></p>
            </div>
            
            <div class="actions">
                <a href="symptom-checker.php" class="btn btn-primary">Start New Assessment</a>
                <a href="index.php" class="btn btn-secondary">Back to Home</a>
            </div>
        <?php else: ?>
        <!-- FIXED: Proper page header that's always visible -->
        <div class="page-header">
            <div class="page-header1">
            <h1>AI Assessment Results <span class="ai-badge">🤖 AI Powered</span></h1>
            <p>Advanced AI analysis of your symptoms using medical knowledge and pattern recognition.</p>
            </div>
        </div>
        <!-- Enhanced Assessment Summary -->
        <div class="assessment-summary">
            <h3 class="summary-title">
                <i class="fas fa-clipboard-list" style="margin-right: 0.5rem;"></i>
                Assessment Summary
            </h3>
            <div class="summary-content">
                <div class="summary-item">
                    <div class="summary-label">Gender</div>
                    <div class="summary-value"><?php echo ucfirst($assessment['gender']); ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Age Range</div>
                    <div class="summary-value"><?php echo htmlspecialchars($assessment['age_range']); ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Duration</div>
                    <div class="summary-value"><?php echo ucfirst(str_replace('-', ' ', $details['duration'] ?? 'Not specified')); ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Severity</div>
                    <div class="summary-value"><?php echo ($details['severity'] ?? 5) . '/10'; ?></div>
                </div>
            </div>
            
            <?php if (!empty($symptoms)): ?>
            <div class="reported-symptoms">
                <h4>
                    <i class="fas fa-stethoscope" style="margin-right: 0.5rem;"></i>
                    Reported Symptoms:
                </h4>
                <div class="symptoms-grid">
                    <?php foreach ($symptoms as $symptom): ?>
                        <span class="symptom-tag"><?php echo htmlspecialchars($symptom['symptom_name']); ?> (<?php echo $symptom['severity']; ?>/10)</span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Save Complete Assessment Section -->
        <?php if ($isLoggedIn && $aiAnalysis): ?>
        <div class="save-assessment-section">
            <?php if ($saveSuccess): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle" style="margin-right: 0.5rem;"></i>
                    Complete assessment with AI analysis saved successfully! You can view it in your <a href="my-assessments.php" style="color: var(--success); text-decoration: underline;">My Assessments</a> page.
                </div>
            <?php elseif ($saveError): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle" style="margin-right: 0.5rem;"></i>
                    <?php echo $saveError; ?>
                </div>
            <?php else: ?>
                <h3>
                    <i class="fas fa-save" style="margin-right: 0.5rem;"></i>
                    Save Complete Assessment
                </h3>
                <p>Save this complete assessment with AI analysis to your personal health records for future reference and tracking.</p>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="ai_results" value="<?php echo htmlspecialchars(json_encode($aiAnalysis)); ?>">
                    <button type="submit" name="save_complete_assessment" class="btn btn-success">
                        <i class="fas fa-bookmark" style="margin-right: 0.5rem;"></i>
                        Save Complete Results
                    </button>
                </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Enhanced AI Analysis Section -->
        <?php if ($aiAnalysis): ?>
        <div class="ai-analysis">
            <div class="ai-analysis-header">
                <div class="ai-icon">🤖</div>
                <h2 class="ai-analysis-title">AI Medical Analysis</h2>
                <div class="confidence-badge confidence-<?php echo $aiAnalysis['confidence_level']; ?>">
                    <i class="fas fa-chart-line" style="margin-right: 0.5rem;"></i>
                    <?php echo ucfirst($aiAnalysis['confidence_level']); ?> Confidence
                </div>
            </div>
            
            <div class="diagnosis-section">
                <?php if ($aiAnalysis['primary_diagnosis']): ?>
                <div class="primary-diagnosis">
                    <h3>
                        🎯 Primary Diagnosis
                    </h3>
                    <p><?php echo htmlspecialchars($aiAnalysis['primary_diagnosis']); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($aiAnalysis['secondary_diagnoses'])): ?>
                <div class="secondary-diagnoses">
                    <h4>
                        🔍 Other Possible Conditions
                    </h4>
                    <ul class="secondary-list">
                        <?php foreach ($aiAnalysis['secondary_diagnoses'] as $diagnosis): ?>
                            <li><?php echo htmlspecialchars($diagnosis); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if ($aiAnalysis['detailed_analysis']): ?>
            <div class="analysis-content">
                <h4>
                    📋 Detailed Analysis
                </h4>
                <p><?php echo nl2br(htmlspecialchars($aiAnalysis['detailed_analysis'])); ?></p>
            </div>
            <?php endif; ?>
            
            <div class="recommendations-grid">
                <?php if ($aiAnalysis['red_flags'] && trim($aiAnalysis['red_flags'], "* ") !== ''): ?>
                <div class="recommendation-card urgent">
                    <div class="recommendation-icon">⚠️</div>
                    <h4>Urgent Attention</h4>
                    <p><?php echo nl2br(htmlspecialchars($aiAnalysis['red_flags'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($aiAnalysis['immediate_recommendations'] && trim($aiAnalysis['immediate_recommendations'], "* ") !== ''): ?>
                <div class="recommendation-card care">
                    <div class="recommendation-icon">💊</div>
                    <h4>Immediate Recommendations</h4>
                    <p><?php echo nl2br(htmlspecialchars($aiAnalysis['immediate_recommendations'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($aiAnalysis['home_care'] && trim($aiAnalysis['home_care'], "* ") !== ''): ?>
                <div class="recommendation-card care">
                    <div class="recommendation-icon">🏠</div>
                    <h4>Home Care</h4>
                    <p><?php echo nl2br(htmlspecialchars($aiAnalysis['home_care'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($aiAnalysis['follow_up'] && trim($aiAnalysis['follow_up'], "* ") !== ''): ?>
                <div class="recommendation-card followup">
                    <div class="recommendation-icon">📅</div>
                    <h4>Follow-up Care</h4>
                    <p><?php echo nl2br(htmlspecialchars($aiAnalysis['follow_up'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($aiAnalysis['prevention'] && trim($aiAnalysis['prevention'], "* ") !== ''): ?>
                <div class="recommendation-card prevention">
                    <div class="recommendation-icon">🛡️</div>
                    <h4>Prevention</h4>
                    <p><?php echo nl2br(htmlspecialchars($aiAnalysis['prevention'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="ai-analysis">
            <div class="loading-spinner">
                <div class="spinner"></div>
                <p style="margin-left: 1rem; color: var(--gray-600);">AI is analyzing your symptoms...</p>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="disclaimer">
            <h4>
                ⚠️ Important Medical Disclaimer
            </h4>
            <p>This AI analysis is for informational purposes only and is not a substitute for professional medical advice, diagnosis, or treatment. The AI system provides suggestions based on patterns in medical data but cannot replace the expertise of qualified healthcare professionals. Always consult with a healthcare provider for medical concerns. If you're experiencing severe symptoms or a medical emergency, seek immediate medical attention or call emergency services.</p>
        </div>
        
        <div class="actions">
            <a href="symptom-checker.php" class="btn btn-secondary">
                <i class="fas fa-plus" style="margin-right: 0.5rem;"></i>
                New Assessment
            </a>
            <a href="my-assessments.php" class="btn btn-primary">
                <i class="fas fa-history" style="margin-right: 0.5rem;"></i>
                My Assessments
            </a>
            <a href="index.php" class="btn btn-outline">
                <i class="fas fa-home" style="margin-right: 0.5rem;"></i>
                Back to Home
            </a>
        </div>
        <?php endif; ?>
    </main>
    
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
        
        // Auto-refresh for AI analysis if not loaded
        <?php if (!$aiAnalysis && !$assessmentError): ?>
        setTimeout(function() {
            location.reload();
        }, 3000);
        <?php endif; ?>
    </script>
</body>
</html>