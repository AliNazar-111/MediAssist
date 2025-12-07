<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? '';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'get_doctors':
            try {
                $specialty = $_POST['specialty'] ?? '';
                $search = $_POST['search'] ?? '';
                
                $sql = "SELECT d.*, 
                        COALESCE(AVG(ar.rating), 0) as avg_rating,
                        COUNT(ar.id) as review_count
                        FROM doctors d 
                        LEFT JOIN appointment_reviews ar ON d.id = ar.doctor_id 
                        WHERE d.is_active = 1";
                
                $params = [];
                
                if (!empty($specialty)) {
                    $sql .= " AND d.specialty = ?";
                    $params[] = $specialty;
                }
                
                if (!empty($search)) {
                    $sql .= " AND (d.name LIKE ? OR d.specialty LIKE ? OR d.qualification LIKE ?)";
                    $searchTerm = "%$search%";
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                }
                
                $sql .= " GROUP BY d.id ORDER BY d.name";
                
                $stmt = $conn->prepare($sql);
                $stmt->execute($params);
                $doctors = $stmt->fetchAll();
                
                echo json_encode(['success' => true, 'doctors' => $doctors]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching doctors: ' . $e->getMessage()]);
            }
            exit();
            
        case 'get_available_slots':
            try {
                $doctorId = $_POST['doctor_id'];
                $date = $_POST['date'];
                
                // Get doctor's availability for the day of week
                $dayOfWeek = strtolower(date('l', strtotime($date)));
                
                $stmt = $conn->prepare("SELECT * FROM doctor_availability WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1");
                $stmt->execute([$doctorId, $dayOfWeek]);
                $availability = $stmt->fetch();
                
                if (!$availability) {
                    echo json_encode(['success' => true, 'slots' => []]);
                    exit();
                }
                
                // Check if doctor is unavailable on this date
                $stmt = $conn->prepare("SELECT * FROM doctor_unavailable_dates WHERE doctor_id = ? AND unavailable_date = ? AND is_full_day = 1");
                $stmt->execute([$doctorId, $date]);
                $unavailable = $stmt->fetch();
                
                if ($unavailable) {
                    echo json_encode(['success' => true, 'slots' => []]);
                    exit();
                }
                
                // Get existing appointments for this date
                $stmt = $conn->prepare("SELECT appointment_time FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status IN ('pending', 'confirmed')");
                $stmt->execute([$doctorId, $date]);
                $bookedSlots = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Generate available time slots
                $slots = [];
                $startTime = new DateTime($availability['start_time']);
                $endTime = new DateTime($availability['end_time']);
                $slotDuration = $availability['slot_duration'];
                
                while ($startTime < $endTime) {
                    $timeSlot = $startTime->format('H:i:s');
                    $displayTime = $startTime->format('g:i A');
                    
                    if (!in_array($timeSlot, $bookedSlots)) {
                        $slots[] = [
                            'time' => $timeSlot,
                            'display' => $displayTime
                        ];
                    }
                    
                    $startTime->add(new DateInterval('PT' . $slotDuration . 'M'));
                }
                
                echo json_encode(['success' => true, 'slots' => $slots]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching available slots: ' . $e->getMessage()]);
            }
            exit();
            
        case 'book_appointment':
            try {
                $doctorId = $_POST['doctor_id'];
                $appointmentDate = $_POST['appointment_date'];
                $appointmentTime = $_POST['appointment_time'];
                $reason = $_POST['reason'];
                $notes = $_POST['notes'] ?? '';
                
                // Check if slot is still available
                $stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status IN ('pending', 'confirmed')");
                $stmt->execute([$doctorId, $appointmentDate, $appointmentTime]);
                $count = $stmt->fetchColumn();
                
                if ($count > 0) {
                    echo json_encode(['success' => false, 'message' => 'This time slot is no longer available']);
                    exit();
                }
                
                // Book the appointment
                $stmt = $conn->prepare("INSERT INTO appointments (user_id, doctor_id, appointment_date, appointment_time, reason, notes, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$userId, $doctorId, $appointmentDate, $appointmentTime, $reason, $notes]);
                
                $appointmentId = $conn->lastInsertId();
                
                // Create notification
                $message = "Your appointment has been booked for " . date('M j, Y', strtotime($appointmentDate)) . " at " . date('g:i A', strtotime($appointmentTime));
                $stmt = $conn->prepare("INSERT INTO appointment_notifications (appointment_id, user_id, notification_type, message) VALUES (?, ?, 'confirmation', ?)");
                $stmt->execute([$appointmentId, $userId, $message]);
                
                echo json_encode(['success' => true, 'message' => 'Appointment booked successfully!', 'appointment_id' => $appointmentId]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error booking appointment: ' . $e->getMessage()]);
            }
            exit();
            
        case 'get_user_appointments':
            try {
                $stmt = $conn->prepare("
                    SELECT a.*, d.name as doctor_name, d.specialty, d.phone as doctor_phone,
                           ar.rating, ar.review_text
                    FROM appointments a 
                    JOIN doctors d ON a.doctor_id = d.id 
                    LEFT JOIN appointment_reviews ar ON a.id = ar.appointment_id
                    WHERE a.user_id = ? 
                    ORDER BY a.appointment_date DESC, a.appointment_time DESC
                ");
                $stmt->execute([$userId]);
                $appointments = $stmt->fetchAll();
                
                echo json_encode(['success' => true, 'appointments' => $appointments]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching appointments: ' . $e->getMessage()]);
            }
            exit();
            
        case 'cancel_appointment':
            try {
                $appointmentId = $_POST['appointment_id'];
                
                // Verify appointment belongs to user
                $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ? AND user_id = ?");
                $stmt->execute([$appointmentId, $userId]);
                $appointment = $stmt->fetch();
                
                if (!$appointment) {
                    echo json_encode(['success' => false, 'message' => 'Appointment not found']);
                    exit();
                }
                
                // Update appointment status
                $stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
                $stmt->execute([$appointmentId]);
                
                // Create notification
                $message = "Your appointment on " . date('M j, Y', strtotime($appointment['appointment_date'])) . " has been cancelled";
                $stmt = $conn->prepare("INSERT INTO appointment_notifications (appointment_id, user_id, notification_type, message) VALUES (?, ?, 'cancellation', ?)");
                $stmt->execute([$appointmentId, $userId, $message]);
                
                echo json_encode(['success' => true, 'message' => 'Appointment cancelled successfully']);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error cancelling appointment: ' . $e->getMessage()]);
            }
            exit();
            
        case 'submit_review':
            try {
                $appointmentId = $_POST['appointment_id'];
                $rating = $_POST['rating'];
                $reviewText = $_POST['review_text'] ?? '';
                $isAnonymous = isset($_POST['is_anonymous']) ? 1 : 0;
                
                // Get appointment details
                $stmt = $conn->prepare("SELECT doctor_id FROM appointments WHERE id = ? AND user_id = ?");
                $stmt->execute([$appointmentId, $userId]);
                $appointment = $stmt->fetch();
                
                if (!$appointment) {
                    echo json_encode(['success' => false, 'message' => 'Appointment not found']);
                    exit();
                }
                
                // Insert review
                $stmt = $conn->prepare("INSERT INTO appointment_reviews (appointment_id, user_id, doctor_id, rating, review_text, is_anonymous) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE rating = VALUES(rating), review_text = VALUES(review_text), is_anonymous = VALUES(is_anonymous)");
                $stmt->execute([$appointmentId, $userId, $appointment['doctor_id'], $rating, $reviewText, $isAnonymous]);
                
                echo json_encode(['success' => true, 'message' => 'Review submitted successfully']);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error submitting review: ' . $e->getMessage()]);
            }
            exit();
    }
}

// Get specialties for filter
try {
    $stmt = $conn->prepare("SELECT DISTINCT specialty FROM doctors WHERE is_active = 1 ORDER BY specialty");
    $stmt->execute();
    $specialties = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    $specialties = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - MediAssist</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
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
            font-size: 0.92rem;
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
            gap: rem;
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
        .user-greeting {
            font-weight: 500;
            color: var(--gray-700);
            padding: 0.5rem 1rem;
            background: var(--gray-100);
            border-radius: var(--radius-full);
            font-size: 0.8rem;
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

        .btn-secondary {
            background: var(--gray-200);
            color: var(--gray-700);
        }

        .btn-secondary:hover {
            background: var(--gray-300);
            color: var(--gray-800);
        }

        .btn-success {
            background: var(--success);
            color: var(--white);
        }

        .btn-danger {
            background: var(--danger);
            color: var(--white);
        }

        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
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

        /* Enhanced Page Header */
        .page-header {
            background: var(--primary-gradient);
            color: var(--white);
            padding: 8rem 0 4rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            margin-top: 40px;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .page-header h1 {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            font-weight: 800;
            position: relative;
            z-index: 2;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .page-header p {
            font-size: 1.25rem;
            opacity: 0.9;
            position: relative;
            z-index: 2;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Main Content */
        .main-content {
            padding: 2rem 0;
        }

        .appointment-dashboard {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .sidebar {
            background: var(--white);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            height: fit-content;
            position: sticky;
            top: 120px;
        }

        .sidebar h3 {
            margin-bottom: 1.5rem;
            color: var(--gray-900);
            font-weight: 600;
        }

        .sidebar-nav {
            list-style: none;
        }

        .sidebar-nav li {
            margin-bottom: 0.5rem;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: var(--gray-600);
            text-decoration: none;
            border-radius: var(--radius-lg);
            transition: var(--transition-normal);
            font-weight: 500;
        }

        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: var(--primary-light);
            color: var(--primary);
        }

        .sidebar-nav i {
            margin-right: 0.75rem;
            width: 20px;
        }

        .content-area {
            background: var(--white);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            min-height: 600px;
        }

        .section {
            display: none;
        }

        .section.active {
            display: block;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .section-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .section-subtitle {
            color: var(--gray-600);
            font-size: 1rem;
        }

        /* Search and Filter */
        .search-filters {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--gray-50);
            border-radius: var(--radius-xl);
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-size: 1rem;
            transition: var(--transition-normal);
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
        }

        .filter-select {
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-size: 1rem;
            background: var(--white);
            cursor: pointer;
            transition: var(--transition-normal);
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        /* Doctor Cards */
        .doctors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .doctor-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
            cursor: pointer;
        }

        .doctor-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }

        .doctor-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .doctor-avatar {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-full);
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 1.5rem;
            font-weight: 600;
            margin-right: 1rem;
        }

        .doctor-info h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 0.25rem;
        }

        .doctor-specialty {
            color: var(--primary);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .doctor-rating {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stars {
            display: flex;
            margin-right: 0.5rem;
        }

        .star {
            color: var(--warning);
            font-size: 0.9rem;
        }

        .star.empty {
            color: var(--gray-300);
        }

        .rating-text {
            color: var(--gray-600);
            font-size: 0.85rem;
        }

        .doctor-details {
            margin-bottom: 1rem;
        }

        .doctor-details p {
            color: var(--gray-600);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .doctor-bio {
            color: var(--gray-600);
            font-size: 0.85rem;
            line-height: 1.5;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .doctor-actions {
            display: flex;
            gap: 0.5rem;
        }

        /* Appointment Form */
        .appointment-form {
            background: var(--gray-50);
            border-radius: var(--radius-xl);
            padding: 2rem;
            margin-top: 2rem;
            display: none;
        }

        .appointment-form.active {
            display: block;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--gray-700);
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            font-size: 1rem;
            transition: var(--transition-normal);
            background: var(--white);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        /* Time Slots */
        .time-slots {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 0.75rem;
            margin-top: 1rem;
        }

        .time-slot {
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-lg);
            text-align: center;
            cursor: pointer;
            transition: var(--transition-normal);
            background: var(--white);
            font-weight: 500;
        }

        .time-slot:hover {
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .time-slot.selected {
            border-color: var(--primary);
            background: var(--primary);
            color: var(--white);
        }

        .time-slot.disabled {
            background: var(--gray-100);
            color: var(--gray-400);
            cursor: not-allowed;
        }

        /* Appointments List */
        .appointments-list {
            display: grid;
            gap: 1rem;
        }

        .appointment-card {
            background: var(--white);
            border-radius: var(--radius-xl);
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--gray-200);
            transition: var(--transition-normal);
        }

        .appointment-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .appointment-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .appointment-date {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--gray-900);
        }

        .appointment-time {
            color: var(--primary);
            font-weight: 500;
        }

        .appointment-status {
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
        }

        .status-pending {
            background: var(--warning-light);
            color: var(--warning);
        }

        .status-confirmed {
            background: var(--success-light);
            color: var(--success);
        }

        .status-completed {
            background: var(--gray-200);
            color: var(--gray-700);
        }

        .status-cancelled {
            background: var(--danger-light);
            color: var(--danger);
        }

        .appointment-doctor {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .appointment-doctor-avatar {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-full);
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-weight: 600;
            margin-right: 1rem;
        }

        .appointment-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: var(--white);
            border-radius: var(--radius-2xl);
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            box-shadow: var(--shadow-2xl);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-200);
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--gray-900);
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--gray-500);
            cursor: pointer;
            transition: var(--transition-normal);
        }

        .close-btn:hover {
            color: var(--gray-900);
        }

        /* Rating Stars */
        .rating-input {
            display: flex;
            gap: 0.25rem;
            margin-bottom: 1rem;
        }

        .rating-star {
            font-size: 1.5rem;
            color: var(--gray-300);
            cursor: pointer;
            transition: var(--transition-fast);
        }

        .rating-star:hover,
        .rating-star.active {
            color: var(--warning);
        }

        /* Notification */
        .notification {
            position: fixed;
            top: 100px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-lg);
            color: var(--white);
            font-weight: 500;
            z-index: 1001;
            box-shadow: var(--shadow-xl);
            max-width: 300px;
            animation: slideIn 0.3s ease-out forwards;
        }

        .notification.success {
            background: var(--success);
        }

        .notification.error {
            background: var(--danger);
        }

        .notification.info {
            background: var(--accent);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Loading Spinner */
        .loading {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid var(--gray-200);
            border-top: 4px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Enhanced Footer Styles */
        footer {
            background: var(--gray-900);
            color: var(--white);
            padding: 3rem 0 1.5rem;
            margin-top: 4rem;
            position: relative;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3 {
            margin-bottom: 1.5rem;
            color: var(--white);
            font-weight: 600;
            font-size: 1.2rem;
        }

        .footer-section p {
            color: var(--gray-400);
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.75rem;
        }

        .footer-section ul li a {
            color: var(--gray-400);
            text-decoration: none;
            transition: var(--transition-normal);
            font-weight: 400;
        }

        .footer-section ul li a:hover {
            color: var(--white);
            transform: translateX(4px);
        }

        .footer-bottom {
            border-top: 1px solid var(--gray-700);
            padding-top: 2rem;
            text-align: center;
            color: var(--gray-400);
            font-size: 0.9rem;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .appointment-dashboard {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                padding: 1rem;
            }

            nav {
                display: none;
                width: 100%;
                order: 3;
            }

            .mobile-menu-btn {
                display: block;
            }

            .page-header h1 {
                font-size: 2.5rem;
            }

            .search-filters {
                grid-template-columns: 1fr;
            }

            .doctors-grid {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .time-slots {
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            }

            .modal-content {
                width: 95%;
                padding: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 1rem;
            }

            .page-header h1 {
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

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1>Book Appointment</h1>
            <p>Schedule your consultation with our expert healthcare professionals</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="main-content">
            <!-- Appointment Dashboard -->
            <div class="appointment-dashboard">
                <!-- Sidebar Navigation -->
                <div class="sidebar">
                    <h3>Appointment Center</h3>
                    <ul class="sidebar-nav">
                        <li><a href="#" class="nav-link active" data-section="book-appointment"><i class="fas fa-calendar-plus"></i> Book Appointment</a></li>
                        <li><a href="#" class="nav-link" data-section="my-appointments"><i class="fas fa-calendar-check"></i> My Appointments</a></li>
                        <li><a href="#" class="nav-link" data-section="appointment-history"><i class="fas fa-history"></i> History</a></li>
                       
                    </ul>
                </div>

                <!-- Content Area -->
                <div class="content-area">
                    <!-- Book Appointment Section -->
                    <div id="book-appointment" class="section active">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Book New Appointment</h2>
                                <p class="section-subtitle">Find and schedule appointments with our healthcare professionals</p>
                            </div>
                        </div>

                        <!-- Search and Filters -->
                        <div class="search-filters">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" id="doctor-search" placeholder="Search doctors by name, specialty, or qualification...">
                            </div>
                            <select id="specialty-filter" class="filter-select">
                                <option value="">All Specialties</option>
                                <?php foreach ($specialties as $specialty): ?>
                                    <option value="<?php echo htmlspecialchars($specialty); ?>"><?php echo htmlspecialchars($specialty); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-primary" id="search-doctors">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>

                        <!-- Doctors Grid -->
                        <div id="doctors-grid" class="doctors-grid">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>

                        <!-- Appointment Form -->
                        <div id="appointment-form" class="appointment-form">
                            <h3 style="margin-bottom: 1.5rem; color: var(--gray-900);">Book Appointment</h3>
                            <form id="booking-form">
                                <input type="hidden" id="selected-doctor-id" name="doctor_id">
                                
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label">Selected Doctor</label>
                                        <input type="text" id="selected-doctor-name" class="form-control" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Appointment Date</label>
                                        <input type="date" id="appointment-date" name="appointment_date" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Reason for Visit</label>
                                        <input type="text" id="appointment-reason" name="reason" class="form-control" placeholder="Brief description of your concern" required>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Available Time Slots</label>
                                    <div id="time-slots" class="time-slots">
                                        <p style="color: var(--gray-500); text-align: center; grid-column: 1 / -1;">Select a date to view available time slots</p>
                                    </div>
                                    <input type="hidden" id="selected-time" name="appointment_time">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Additional Notes (Optional)</label>
                                    <textarea id="appointment-notes" name="notes" class="form-control" rows="3" placeholder="Any additional information you'd like to share with the doctor"></textarea>
                                </div>
                                
                                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                                    <button type="button" class="btn btn-secondary" id="cancel-booking">Cancel</button>
                                    <button type="submit" class="btn btn-success" id="confirm-booking">
                                        <i class="fas fa-calendar-check"></i> Book Appointment
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- My Appointments Section -->
                    <div id="my-appointments" class="section">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">My Appointments</h2>
                                <p class="section-subtitle">View and manage your upcoming appointments</p>
                            </div>
                            <button class="btn btn-primary" id="refresh-appointments">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        </div>

                        <div id="appointments-list" class="appointments-list">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Appointment History Section -->
                    <div id="appointment-history" class="section">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Appointment History</h2>
                                <p class="section-subtitle">View your past appointments and medical consultations</p>
                            </div>
                        </div>

                        <div id="history-list" class="appointments-list">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Favorite Doctors Section -->
                    <div id="favorite-doctors" class="section">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Favorite Doctors</h2>
                                <p class="section-subtitle">Quick access to your preferred healthcare providers</p>
                            </div>
                        </div>

                        <div id="favorites-grid" class="doctors-grid">
                            <div style="text-align: center; padding: 3rem; color: var(--gray-500); grid-column: 1 / -1;">
                                <i class="fas fa-heart" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                                <h3>No Favorite Doctors Yet</h3>
                                <p>Mark doctors as favorites to quickly book appointments with them</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Doctor Details Modal -->
    <div id="doctor-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Doctor Details</h3>
                <button class="close-btn" id="close-doctor-modal">&times;</button>
            </div>
            <div id="doctor-details-content">
                <!-- Doctor details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Review Modal -->
    <div id="review-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Rate Your Experience</h3>
                <button class="close-btn" id="close-review-modal">&times;</button>
            </div>
            <form id="review-form">
                <input type="hidden" id="review-appointment-id" name="appointment_id">
                
                <div class="form-group">
                    <label class="form-label">Rating</label>
                    <div class="rating-input" id="rating-stars">
                        <i class="fas fa-star rating-star" data-rating="1"></i>
                        <i class="fas fa-star rating-star" data-rating="2"></i>
                        <i class="fas fa-star rating-star" data-rating="3"></i>
                        <i class="fas fa-star rating-star" data-rating="4"></i>
                        <i class="fas fa-star rating-star" data-rating="5"></i>
                    </div>
                    <input type="hidden" id="selected-rating" name="rating" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Review (Optional)</label>
                    <textarea id="review-text" name="review_text" class="form-control" rows="4" placeholder="Share your experience with other patients..."></textarea>
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" id="anonymous-review" name="is_anonymous">
                        <span>Submit as anonymous review</span>
                    </label>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                    <button type="button" class="btn btn-secondary" id="cancel-review">Cancel</button>
                    <button type="submit" class="btn btn-success">Submit Review</button>
                </div>
            </form>
        </div>
    </div>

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
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Global variables
        let currentSection = 'book-appointment';
        let selectedDoctor = null;
        let selectedRating = 0;
        let appointments = [];

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            setupEventListeners();
            setupDatePicker();
            loadDoctors();
            loadUserAppointments();
        });

        // Setup event listeners
        function setupEventListeners() {
            // Navigation
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    switchSection(this.dataset.section);
                });
            });

            // Search and filter
            document.getElementById('search-doctors').addEventListener('click', loadDoctors);
            document.getElementById('doctor-search').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    loadDoctors();
                }
            });
            document.getElementById('specialty-filter').addEventListener('change', loadDoctors);

            // Appointment form
            document.getElementById('appointment-date').addEventListener('change', loadTimeSlots);
            document.getElementById('booking-form').addEventListener('submit', bookAppointment);
            document.getElementById('cancel-booking').addEventListener('click', cancelBooking);

            // Modals
            document.getElementById('close-doctor-modal').addEventListener('click', closeDoctorModal);
            document.getElementById('close-review-modal').addEventListener('click', closeReviewModal);

            // Review form
            document.getElementById('review-form').addEventListener('submit', submitReview);
            document.getElementById('cancel-review').addEventListener('click', closeReviewModal);

            // Rating stars
            document.querySelectorAll('.rating-star').forEach(star => {
                star.addEventListener('click', function() {
                    selectRating(parseInt(this.dataset.rating));
                });
                star.addEventListener('mouseover', function() {
                    highlightStars(parseInt(this.dataset.rating));
                });
            });

            document.getElementById('rating-stars').addEventListener('mouseleave', function() {
                highlightStars(selectedRating);
            });

            // Refresh appointments
            document.getElementById('refresh-appointments').addEventListener('click', loadUserAppointments);

            // Mobile menu
            document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
                const nav = document.querySelector('nav');
                nav.style.display = nav.style.display === 'block' ? 'none' : 'block';
            });

            // Close modals when clicking outside
            window.addEventListener('click', function(e) {
                if (e.target.classList.contains('modal')) {
                    e.target.style.display = 'none';
                }
            });
        }

        // Setup date picker
        function setupDatePicker() {
            flatpickr("#appointment-date", {
                minDate: "today",
                maxDate: new Date().fp_incr(90), // 90 days from today
                disable: [
                    function(date) {
                        // Disable Sundays (0 = Sunday)
                        return date.getDay() === 0;
                    }
                ],
                dateFormat: "Y-m-d"
            });
        }

        // Switch section
        function switchSection(sectionId) {
            // Update navigation
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.toggle('active', link.dataset.section === sectionId);
            });

            // Update content
            document.querySelectorAll('.section').forEach(section => {
                section.classList.toggle('active', section.id === sectionId);
            });

            currentSection = sectionId;

            // Load section-specific data
            if (sectionId === 'my-appointments') {
                loadUserAppointments();
            } else if (sectionId === 'appointment-history') {
                loadAppointmentHistory();
            }
        }

        // Load doctors
        function loadDoctors() {
            const grid = document.getElementById('doctors-grid');
            grid.innerHTML = '<div class="loading"><div class="spinner"></div></div>';

            const formData = new FormData();
            formData.append('action', 'get_doctors');
            formData.append('specialty', document.getElementById('specialty-filter').value);
            formData.append('search', document.getElementById('doctor-search').value);

            fetch('book-appointment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayDoctors(data.doctors);
                } else {
                    showNotification('Error loading doctors', 'error');
                    grid.innerHTML = '<p style="text-align: center; color: var(--gray-500);">Error loading doctors</p>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error loading doctors', 'error');
                grid.innerHTML = '<p style="text-align: center; color: var(--gray-500);">Error loading doctors</p>';
            });
        }

        // Display doctors
        function displayDoctors(doctors) {
            const grid = document.getElementById('doctors-grid');
            
            if (doctors.length === 0) {
                grid.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: var(--gray-500); grid-column: 1 / -1;">
                        <i class="fas fa-user-md" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <h3>No doctors found</h3>
                        <p>Try adjusting your search criteria</p>
                    </div>
                `;
                return;
            }

            grid.innerHTML = '';
            doctors.forEach(doctor => {
                const card = createDoctorCard(doctor);
                grid.appendChild(card);
            });
        }

        // Create doctor card
        function createDoctorCard(doctor) {
            const card = document.createElement('div');
            card.className = 'doctor-card';
            
            const avgRating = parseFloat(doctor.avg_rating) || 0;
            const reviewCount = parseInt(doctor.review_count) || 0;
            
            card.innerHTML = `
                <div class="doctor-header">
                    <div class="doctor-avatar">
                        ${doctor.name.charAt(0).toUpperCase()}
                    </div>
                    <div class="doctor-info">
                        <h3>${doctor.name}</h3>
                        <div class="doctor-specialty">${doctor.specialty}</div>
                    </div>
                </div>
                
                <div class="doctor-rating">
                    <div class="stars">
                        ${generateStars(avgRating)}
                    </div>
                    <span class="rating-text">${avgRating.toFixed(1)} (${reviewCount} reviews)</span>
                </div>
                
                <div class="doctor-details">
                    <p><i class="fas fa-graduation-cap"></i> ${doctor.qualification}</p>
                    <p><i class="fas fa-clock"></i> ${doctor.experience} years experience</p>
                    <p><i class="fas fa-phone"></i> ${doctor.phone || 'Not available'}</p>
                </div>
                
                <div class="doctor-bio">
                    ${doctor.bio || 'No bio available'}
                </div>
                
                <div class="doctor-actions">
                    <button class="btn btn-outline btn-small" onclick="viewDoctorDetails(${doctor.id})">
                        <i class="fas fa-info-circle"></i> Details
                    </button>
                    <button class="btn btn-primary btn-small" onclick="selectDoctor(${doctor.id}, '${doctor.name}', '${doctor.specialty}')">
                        <i class="fas fa-calendar-plus"></i> Book Now
                    </button>
                </div>
            `;
            
            return card;
        }

        // Generate star rating HTML
        function generateStars(rating) {
            let stars = '';
            for (let i = 1; i <= 5; i++) {
                if (i <= rating) {
                    stars += '<i class="fas fa-star star"></i>';
                } else if (i - 0.5 <= rating) {
                    stars += '<i class="fas fa-star-half-alt star"></i>';
                } else {
                    stars += '<i class="fas fa-star star empty"></i>';
                }
            }
            return stars;
        }

        // View doctor details
      function viewDoctorDetails(doctorId) {
    if (!doctorId) {
        showNotification('Invalid doctor ID', 'error');
        return;
    }

    // Redirect to the doctor details page
    window.location.href = `doctor-details.php?id=${encodeURIComponent(doctorId)}`;
}

        // Select doctor for booking
        function selectDoctor(doctorId, doctorName, specialty) {
            selectedDoctor = { id: doctorId, name: doctorName, specialty: specialty };
            
            document.getElementById('selected-doctor-id').value = doctorId;
            document.getElementById('selected-doctor-name').value = `${doctorName} - ${specialty}`;
            
            document.getElementById('appointment-form').classList.add('active');
            document.getElementById('appointment-form').scrollIntoView({ behavior: 'smooth' });
        }

        // Cancel booking
        function cancelBooking() {
            document.getElementById('appointment-form').classList.remove('active');
            document.getElementById('booking-form').reset();
            selectedDoctor = null;
        }

        // Load time slots
        function loadTimeSlots() {
            const doctorId = document.getElementById('selected-doctor-id').value;
            const date = document.getElementById('appointment-date').value;
            
            if (!doctorId || !date) return;
            
            const slotsContainer = document.getElementById('time-slots');
            slotsContainer.innerHTML = '<div class="loading"><div class="spinner"></div></div>';
            
            const formData = new FormData();
            formData.append('action', 'get_available_slots');
            formData.append('doctor_id', doctorId);
            formData.append('date', date);
            
            fetch('book-appointment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayTimeSlots(data.slots);
                } else {
                    showNotification('Error loading time slots', 'error');
                    slotsContainer.innerHTML = '<p style="color: var(--gray-500); text-align: center;">Error loading time slots</p>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error loading time slots', 'error');
                slotsContainer.innerHTML = '<p style="color: var(--gray-500); text-align: center;">Error loading time slots</p>';
            });
        }

        // Display time slots
        function displayTimeSlots(slots) {
            const container = document.getElementById('time-slots');
            
            if (slots.length === 0) {
                container.innerHTML = '<p style="color: var(--gray-500); text-align: center; grid-column: 1 / -1;">No available time slots for this date</p>';
                return;
            }
            
            container.innerHTML = '';
            slots.forEach(slot => {
                const slotElement = document.createElement('div');
                slotElement.className = 'time-slot';
                slotElement.textContent = slot.display;
                slotElement.dataset.time = slot.time;
                
                slotElement.addEventListener('click', function() {
                    selectTimeSlot(this);
                });
                
                container.appendChild(slotElement);
            });
        }

        // Select time slot
        function selectTimeSlot(slotElement) {
            // Remove previous selection
            document.querySelectorAll('.time-slot').forEach(slot => {
                slot.classList.remove('selected');
            });
            
            // Select current slot
            slotElement.classList.add('selected');
            document.getElementById('selected-time').value = slotElement.dataset.time;
        }

        // Book appointment
        function bookAppointment(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'book_appointment');
            
            const submitBtn = document.getElementById('confirm-booking');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Booking...';
            submitBtn.disabled = true;
            
            fetch('book-appointment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    cancelBooking();
                    loadUserAppointments();
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error booking appointment', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = '<i class="fas fa-calendar-check"></i> Book Appointment';
                submitBtn.disabled = false;
            });
        }

        // Load user appointments
        function loadUserAppointments() {
            const formData = new FormData();
            formData.append('action', 'get_user_appointments');
            
            fetch('book-appointment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    appointments = data.appointments;
                    displayAppointments(appointments.filter(apt => ['pending', 'confirmed'].includes(apt.status)));
                } else {
                    showNotification('Error loading appointments', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error loading appointments', 'error');
            });
        }

        // Load appointment history
        function loadAppointmentHistory() {
            if (appointments.length === 0) {
                loadUserAppointments();
                return;
            }
            
            const historyList = document.getElementById('history-list');
            const completedAppointments = appointments.filter(apt => ['completed', 'cancelled'].includes(apt.status));
            
            if (completedAppointments.length === 0) {
                historyList.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: var(--gray-500);">
                        <i class="fas fa-history" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <h3>No appointment history</h3>
                        <p>Your completed and cancelled appointments will appear here</p>
                    </div>
                `;
                return;
            }
            
            historyList.innerHTML = '';
            completedAppointments.forEach(appointment => {
                const card = createAppointmentCard(appointment, true);
                historyList.appendChild(card);
            });
        }

        // Display appointments
        function displayAppointments(appointmentsList) {
            const container = document.getElementById('appointments-list');
            
            if (appointmentsList.length === 0) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: var(--gray-500);">
                        <i class="fas fa-calendar-times" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <h3>No upcoming appointments</h3>
                        <p>Book your first appointment to get started</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = '';
            appointmentsList.forEach(appointment => {
                const card = createAppointmentCard(appointment);
                container.appendChild(card);
            });
        }

        // Create appointment card
        function createAppointmentCard(appointment, isHistory = false) {
            const card = document.createElement('div');
            card.className = 'appointment-card';
            
            const appointmentDate = new Date(appointment.appointment_date).toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
            const appointmentTime = new Date(`2000-01-01 ${appointment.appointment_time}`).toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });
            
            let actions = '';
            if (!isHistory) {
                if (appointment.status === 'pending' || appointment.status === 'confirmed') {
                    actions = `
                        <div class="appointment-actions">
                            <button class="btn btn-danger btn-small" onclick="cancelAppointment(${appointment.id})">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    `;
                }
            } else {
                if (appointment.status === 'completed' && !appointment.rating) {
                    actions = `
                        <div class="appointment-actions">
                            <button class="btn btn-primary btn-small" onclick="openReviewModal(${appointment.id})">
                                <i class="fas fa-star"></i> Rate & Review
                            </button>
                        </div>
                    `;
                } else if (appointment.rating) {
                    actions = `
                        <div class="appointment-actions">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--gray-600);">Your rating:</span>
                                <div class="stars">
                                    ${generateStars(appointment.rating)}
                                </div>
                            </div>
                        </div>
                    `;
                }
            }
            
            card.innerHTML = `
                <div class="appointment-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div class="appointment-date">${appointmentDate}</div>
                        <div class="appointment-time">${appointmentTime}</div>
                    </div>
                    <span class="appointment-status status-${appointment.status}">${appointment.status}</span>
                </div>
                
                <div class="appointment-doctor">
                    <div class="appointment-doctor-avatar">
                        ${appointment.doctor_name.charAt(0).toUpperCase()}
                    </div>
                    <div>
                        <h4 style="margin-bottom: 0.25rem; color: var(--gray-900);">${appointment.doctor_name}</h4>
                        <p style="color: var(--gray-600); margin: 0; font-size: 0.9rem;">${appointment.specialty}</p>
                        <p style="color: var(--gray-500); margin: 0; font-size: 0.85rem;"><i class="fas fa-phone"></i> ${appointment.doctor_phone || 'Not available'}</p>
                    </div>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <p style="margin-bottom: 0.5rem;"><strong>Reason:</strong> ${appointment.reason}</p>
                    ${appointment.notes ? `<p style="margin: 0;"><strong>Notes:</strong> ${appointment.notes}</p>` : ''}
                </div>
                
                ${actions}
            `;
            
            return card;
        }

        // Cancel appointment
        function cancelAppointment(appointmentId) {
            if (!confirm('Are you sure you want to cancel this appointment?')) return;
            
            const formData = new FormData();
            formData.append('action', 'cancel_appointment');
            formData.append('appointment_id', appointmentId);
            
            fetch('book-appointment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    loadUserAppointments();
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error cancelling appointment', 'error');
            });
        }

        // Reschedule appointment
        function rescheduleAppointment(appointmentId) {
            showNotification('Reschedule feature coming soon', 'info');
        }

        // Open review modal
        function openReviewModal(appointmentId) {
            document.getElementById('review-appointment-id').value = appointmentId;
            document.getElementById('review-modal').style.display = 'block';
        }

        // Close review modal
        function closeReviewModal() {
            document.getElementById('review-modal').style.display = 'none';
            document.getElementById('review-form').reset();
            selectedRating = 0;
            highlightStars(0);
        }

        // Close doctor modal
        function closeDoctorModal() {
            document.getElementById('doctor-modal').style.display = 'none';
        }

        // Select rating
        function selectRating(rating) {
            selectedRating = rating;
            document.getElementById('selected-rating').value = rating;
            highlightStars(rating);
        }

        // Highlight stars
        function highlightStars(rating) {
            document.querySelectorAll('.rating-star').forEach((star, index) => {
                if (index < rating) {
                    star.classList.add('active');
                } else {
                    star.classList.remove('active');
                }
            });
        }

        // Submit review
        function submitReview(e) {
            e.preventDefault();
            
            if (selectedRating === 0) {
                showNotification('Please select a rating', 'error');
                return;
            }
            
            const formData = new FormData(this);
            formData.append('action', 'submit_review');
            
            fetch('book-appointment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    closeReviewModal();
                    loadUserAppointments();
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error submitting review', 'error');
            });
        }

        // Utility functions
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `<i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation-triangle' : 'info-circle'}"></i> ${message}`;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 3000);
        }
    </script>
</body>
</html>
