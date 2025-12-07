<?php
session_start();
require_once '../config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$adminId = $_SESSION['admin_id'];
$adminName = $_SESSION['admin_name'] ?? '';
$adminRole = $_SESSION['admin_role'] ?? '';

// Assuming $conn is a PDO connection
$query = "SELECT profile_image FROM admin_users WHERE id = :id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $adminId, PDO::PARAM_INT);
$stmt->execute();
$adminData = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'get_dashboard_stats':
            try {
                $stats = [];
                
                // User statistics
                $stmt = $conn->prepare("SELECT 
                    COUNT(*) as total_users,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as new_users_month,
                    COUNT(CASE WHEN status = 'active' THEN 1 END) as active_users,
                    COUNT(CASE WHEN is_verified = 1 THEN 1 END) as verified_users,
                    COUNT(CASE WHEN last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as active_week
                    FROM users");
                $stmt->execute();
                $stats['users'] = $stmt->fetch();
                
                // Doctor statistics
                $stmt = $conn->prepare("SELECT 
                    COUNT(*) as total_doctors,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as new_doctors_month,
                    COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_doctors,
                    COUNT(CASE WHEN approval_status = 'pending' THEN 1 END) as pending_approval
                    FROM doctors");
                $stmt->execute();
                $stats['doctors'] = $stmt->fetch();
                
                // Appointment statistics
                $stmt = $conn->prepare("SELECT 
                    COUNT(*) as total_appointments,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as appointments_month,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_appointments,
                    COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_appointments,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_appointments,
                    COUNT(CASE WHEN appointment_date = CURDATE() THEN 1 END) as today_appointments
                    FROM appointments");
                $stmt->execute();
                $stats['appointments'] = $stmt->fetch();
                
                // Health records statistics
                $stmt = $conn->prepare("SELECT 
                    COUNT(DISTINCT user_id) as users_with_records,
                    COUNT(*) as total_files,
                    COALESCE(SUM(file_size), 0) as total_storage,
                    COUNT(CASE WHEN upload_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as files_month
                    FROM health_files");
                $stmt->execute();
                $stats['health_records'] = $stmt->fetch();
                
                // Medication statistics
                $stmt = $conn->prepare("SELECT 
                    COUNT(*) as total_medications,
                    COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_medications,
                    COUNT(DISTINCT user_id) as users_with_medications,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as medications_month
                    FROM medications");
                $stmt->execute();
                $stats['medications'] = $stmt->fetch();
                
                // Assessment statistics
                $stmt = $conn->prepare("SELECT 
                    COUNT(*) as total_assessments,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as assessments_month,
                    COUNT(DISTINCT user_id) as users_assessed,
                    (SELECT COUNT(*) FROM ai_analysis_results) as ai_analyses
                    FROM assessments");
                $stmt->execute();
                $stats['assessments'] = $stmt->fetch();
                
                // Article statistics
                $stmt = $conn->prepare("SELECT 
                    COUNT(*) as total_articles,
                    COUNT(CASE WHEN status = 'published' THEN 1 END) as published_articles,
                    COALESCE(SUM(views), 0) as total_views,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as articles_month
                    FROM articles");
                $stmt->execute();
                $stats['articles'] = $stmt->fetch();
                
                // Diet plan statistics
                $stmt = $conn->prepare("SELECT 
                    COUNT(DISTINCT user_id) as users_with_plans,
                    COUNT(*) as total_user_plans,
                    COUNT(CASE WHEN status = 'Active' THEN 1 END) as active_plans,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as plans_month
                    FROM user_diet_plans");
                $stmt->execute();
                $stats['diet_plans'] = $stmt->fetch();
                
                // Get recent activities (limited to prevent performance issues)
                $stmt = $conn->prepare("
                    (SELECT 'user_registration' as type, CONCAT(name, ' registered') as description, created_at
                     FROM users 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    ORDER BY created_at DESC LIMIT 5)
                    UNION ALL
                    (SELECT 'doctor_registration' as type, CONCAT(name, ' joined as doctor') as description, created_at
                     FROM doctors 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    ORDER BY created_at DESC LIMIT 5)
                    UNION ALL
                    (SELECT 'appointment_created' as type, CONCAT('Appointment scheduled for ', appointment_date) as description, created_at
                     FROM appointments 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    ORDER BY created_at DESC LIMIT 5)
                    ORDER BY created_at DESC LIMIT 10
                ");
                $stmt->execute();
                $recentActivities = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'stats' => $stats,
                    'activities' => $recentActivities
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching dashboard data: ' . $e->getMessage()]);
            }
            exit();
            
        case 'get_chart_data':
            try {
                $type = $_POST['chart_type'] ?? 'users';
                $period = min((int)($_POST['period'] ?? 30), 90); // Limit to 90 days max
                
                $data = [];
                $labels = [];
                
                // Generate date range
                for ($i = $period - 1; $i >= 0; $i--) {
                    $date = date('Y-m-d', strtotime("-$i days"));
                    $labels[] = date('M j', strtotime($date));
                    $data[] = 0;
                }
                
                $table = '';
                switch ($type) {
                    case 'users':
                        $table = 'users';
                        break;
                    case 'appointments':
                        $table = 'appointments';
                        break;
                    case 'assessments':
                        $table = 'assessments';
                        break;
                    default:
                        $table = 'users';
                }
                
                $stmt = $conn->prepare("SELECT DATE(created_at) as date, COUNT(*) as count
                                        FROM {$table} 
                                        WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                                        GROUP BY DATE(created_at)
                                        ORDER BY date");
                $stmt->execute([$period]);
                $results = $stmt->fetchAll();
                
                // Fill in actual data
                foreach ($results as $row) {
                    $dayIndex = $period - 1 - (strtotime('today') - strtotime($row['date'])) / 86400;
                    if ($dayIndex >= 0 && $dayIndex < $period) {
                        $data[$dayIndex] = (int)$row['count'];
                    }
                }
                
                echo json_encode([
                    'success' => true,
                    'labels' => $labels,
                    'data' => $data
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching chart data: ' . $e->getMessage()]);
            }
            exit();

        case 'get_users':
            try {
                $page = max(1, (int)($_POST['page'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_POST['search'] ?? '';
                
                $whereClause = '';
                $params = [];
                
                if ($search) {
                    $whereClause = "WHERE name LIKE ? OR email LIKE ?";
                    $params = ["%$search%", "%$search%"];
                }
                
                // Get total count
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM users $whereClause");
                $countStmt->execute($params);
                $totalUsers = $countStmt->fetchColumn();
                
                // Get users
                $stmt = $conn->prepare("SELECT id, name, email, status, is_verified, created_at, last_login
                                        FROM users $whereClause 
                                        ORDER BY created_at DESC 
                                        LIMIT $limit OFFSET $offset");
                $stmt->execute($params);
                $users = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'users' => $users,
                    'total' => $totalUsers,
                    'page' => $page,
                    'totalPages' => ceil($totalUsers / $limit)
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching users: ' . $e->getMessage()]);
            }
            exit();

        case 'get_doctors':
            try {
                $page = max(1, (int)($_POST['page'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_POST['search'] ?? '';
                
                $whereClause = '';
                $params = [];
                
                if ($search) {
                    $whereClause = "WHERE name LIKE ? OR email LIKE ? OR specialty LIKE ?";
                    $params = ["%$search%", "%$search%", "%$search%"];
                }
                
                // Get total count
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM doctors $whereClause");
                $countStmt->execute($params);
                $totalDoctors = $countStmt->fetchColumn();
                
                // Get doctors
                $stmt = $conn->prepare("SELECT id, name, email, specialty, experience, is_active, approval_status, created_at
                                        FROM doctors $whereClause 
                                        ORDER BY created_at DESC 
                                        LIMIT $limit OFFSET $offset");
                $stmt->execute($params);
                $doctors = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'doctors' => $doctors,
                    'total' => $totalDoctors,
                    'page' => $page,
                    'totalPages' => ceil($totalDoctors / $limit)
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching doctors: ' . $e->getMessage()]);
            }
            exit();

        case 'get_appointments':
            try {
                $page = max(1, (int)($_POST['page'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_POST['search'] ?? '';
                
                $whereClause = '';
                $params = [];
                
                if ($search) {
                    $whereClause = "WHERE u.name LIKE ? OR d.name LIKE ? OR a.reason LIKE ?";
                    $params = ["%$search%", "%$search%", "%$search%"];
                }
                
                // Get total count
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM appointments a
                                            LEFT JOIN users u ON a.user_id = u.id
                                            LEFT JOIN doctors d ON a.doctor_id = d.id
                                            $whereClause");
                $countStmt->execute($params);
                $totalAppointments = $countStmt->fetchColumn();
                
                // Get appointments
                $stmt = $conn->prepare("SELECT a.id, u.name as user_name, d.name as doctor_name,
                                        a.appointment_date, a.appointment_time, a.reason, a.status, a.created_at
                                       FROM appointments a
                                        LEFT JOIN users u ON a.user_id = u.id
                                        LEFT JOIN doctors d ON a.doctor_id = d.id
                                        $whereClause
                                        ORDER BY a.created_at DESC
                                        LIMIT $limit OFFSET $offset");
                $stmt->execute($params);
                $appointments = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'appointments' => $appointments,
                    'total' => $totalAppointments,
                    'page' => $page,
                    'totalPages' => ceil($totalAppointments / $limit)
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching appointments: ' . $e->getMessage()]);
            }
            exit();

        case 'get_health_records':
            try {
                $page = max(1, (int)($_POST['page'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_POST['search'] ?? '';
                
                $whereClause = '';
                $params = [];
                
                if ($search) {
                    $whereClause = "WHERE u.name LIKE ? OR hf.file_name LIKE ? OR hf.file_type LIKE ?";
                    $params = ["%$search%", "%$search%", "%$search%"];
                }
                
                // Get total count
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM health_files hf
                                            LEFT JOIN users u ON hf.user_id = u.id
                                            $whereClause");
                $countStmt->execute($params);
                $totalRecords = $countStmt->fetchColumn();
                
                // Get health records
                $stmt = $conn->prepare("SELECT hf.id, u.name as user_name, hf.file_name, hf.file_type,
                                        hf.file_size, hf.upload_date, hf.description
                                       FROM health_files hf
                                        LEFT JOIN users u ON hf.user_id = u.id
                                        $whereClause
                                        ORDER BY hf.upload_date DESC
                                        LIMIT $limit OFFSET $offset");
                $stmt->execute($params);
                $records = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'records' => $records,
                    'total' => $totalRecords,
                    'page' => $page,
                    'totalPages' => ceil($totalRecords / $limit)
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching health records: ' . $e->getMessage()]);
            }
            exit();

        case 'get_medications':
            try {
                $page = max(1, (int)($_POST['page'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_POST['search'] ?? '';
                
                $whereClause = '';
                $params = [];
                
                if ($search) {
                    $whereClause = "WHERE u.name LIKE ? OR m.name LIKE ? OR m.dosage LIKE ?";
                    $params = ["%$search%", "%$search%", "%$search%"];
                }
                
                // Get total count
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM medications m
                                            LEFT JOIN users u ON m.user_id = u.id
                                            $whereClause");
                $countStmt->execute($params);
                $totalMedications = $countStmt->fetchColumn();
                
                // Get medications
                $stmt = $conn->prepare("SELECT m.id, u.name as user_name, m.name as medication_name, m.dosage,
                                        m.start_date, m.end_date, m.is_active, m.created_at
                                       FROM medications m
                                        LEFT JOIN users u ON m.user_id = u.id
                                        $whereClause
                                        ORDER BY m.created_at DESC
                                        LIMIT $limit OFFSET $offset");
                $stmt->execute($params);
                $medications = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'medications' => $medications,
                    'total' => $totalMedications,
                    'page' => $page,
                    'totalPages' => ceil($totalMedications / $limit)
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching medications: ' . $e->getMessage()]);
            }
            exit();

        case 'get_assessments':
            try {
                $page = max(1, (int)($_POST['page'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_POST['search'] ?? '';
                
                $whereClause = '';
                $params = [];
                
                if ($search) {
                    $whereClause = "WHERE u.name LIKE ?";
                    $params = ["%$search%"];
                }
                
                // Get total count
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM assessments a
                                            LEFT JOIN users u ON a.user_id = u.id
                                            $whereClause");
                $countStmt->execute($params);
                $totalAssessments = $countStmt->fetchColumn();
                
                // Get assessments with AI analysis
                $stmt = $conn->prepare("SELECT a.id, u.name as user_name, a.gender, a.age_range,
                                        a.created_at, aar.primary_diagnosis, aar.confidence_level
                                       FROM assessments a
                                        LEFT JOIN users u ON a.user_id = u.id
                                        LEFT JOIN ai_analysis_results aar ON a.id = aar.assessment_id
                                       $whereClause
                                        ORDER BY a.created_at DESC
                                        LIMIT $limit OFFSET $offset");
                $stmt->execute($params);
                $assessments = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'assessments' => $assessments,
                    'total' => $totalAssessments,
                    'page' => $page,
                    'totalPages' => ceil($totalAssessments / $limit)
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching assessments: ' . $e->getMessage()]);
            }
            exit();

        case 'get_articles':
            try {
                $page = max(1, (int)($_POST['page'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_POST['search'] ?? '';
                
                $whereClause = '';
                $params = [];
                
                if ($search) {
                    $whereClause = "WHERE a.title LIKE ? OR c.name LIKE ?";
                    $params = ["%$search%", "%$search%"];
                }
                
                // Get total count
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM articles a
                                            LEFT JOIN categories c ON a.category_id = c.id
                                            $whereClause");
                $countStmt->execute($params);
                $totalArticles = $countStmt->fetchColumn();
                
                // Get articles
                $stmt = $conn->prepare("SELECT a.id, a.title, c.name as category_name, a.status, a.views, a.created_at
                                       FROM articles a
                                        LEFT JOIN categories c ON a.category_id = c.id
                                        $whereClause
                                        ORDER BY a.created_at DESC
                                        LIMIT $limit OFFSET $offset");
                $stmt->execute($params);
                $articles = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'articles' => $articles,
                    'total' => $totalArticles,
                    'page' => $page,
                    'totalPages' => ceil($totalArticles / $limit)
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching articles: ' . $e->getMessage()]);
            }
            exit();

        case 'get_diet_plans':
            try {
                $page = max(1, (int)($_POST['page'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_POST['search'] ?? '';
                
                $whereClause = '';
                $params = [];
                
                if ($search) {
                    $whereClause = "WHERE dp.name LIKE ? OR dc.name LIKE ?";
                    $params = ["%$search%", "%$search%"];
                }
                
                // Get total count
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM diet_plans dp
                                            LEFT JOIN diet_categories dc ON dp.category_id = dc.id
                                            $whereClause");
                $countStmt->execute($params);
                $totalPlans = $countStmt->fetchColumn();
                
                // Get diet plans
                $stmt = $conn->prepare("SELECT dp.id, dp.name, dc.name as category_name, dp.difficulty, 
                                        dp.duration, dp.average_calories, dp.created_at
                                       FROM diet_plans dp
                                        LEFT JOIN diet_categories dc ON dp.category_id = dc.id
                                        $whereClause
                                        ORDER BY dp.created_at DESC
                                        LIMIT $limit OFFSET $offset");
                $stmt->execute($params);
                $plans = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'plans' => $plans,
                    'total' => $totalPlans,
                    'page' => $page,
                    'totalPages' => ceil($totalPlans / $limit)
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching diet plans: ' . $e->getMessage()]);
            }
            exit();

        case 'get_activity_logs':
            try {
                $page = max(1, (int)($_POST['page'] ?? 1));
                $limit = 50;
                $offset = ($page - 1) * $limit;
                
                // Get total count
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM admin_activity_logs");
                $countStmt->execute();
                $totalLogs = $countStmt->fetchColumn();
                
                // Get logs
                $stmt = $conn->prepare("SELECT aal.*, au.full_name as admin_name
                                       FROM admin_activity_logs aal
                                        LEFT JOIN admin_users au ON aal.admin_id = au.id
                                        ORDER BY aal.created_at DESC
                                        LIMIT $limit OFFSET $offset");
                $stmt->execute();
                $logs = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'logs' => $logs,
                    'total' => $totalLogs,
                    'page' => $page,
                    'totalPages' => ceil($totalLogs / $limit)
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error fetching activity logs: ' . $e->getMessage()]);
            }
            exit();

        case 'update_user_status':
            try {
                $userId = (int)$_POST['user_id'];
                $status = $_POST['status'];
                
                if (!in_array($status, ['active', 'inactive', 'suspended'])) {
                    throw new Exception('Invalid status');
                }
                
                $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->execute([$status, $userId]);
                
                // Log admin activity
                logAdminActivity($conn, $adminId, 'user_status_update', "Updated user status to $status", 'user', $userId);
                
                echo json_encode(['success' => true, 'message' => 'User status updated successfully']);
            } catch(Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error updating user status: ' . $e->getMessage()]);
            }
            exit();

        case 'update_doctor_status':
            try {
                $doctorId = (int)$_POST['doctor_id'];
                $status = $_POST['status'];
                
                if (!in_array($status, ['pending', 'approved', 'rejected'])) {
                    throw new Exception('Invalid status');
                }
                
                $stmt = $conn->prepare("UPDATE doctors SET approval_status = ?, approved_by = ?, approved_at = NOW() WHERE id = ?");
                $stmt->execute([$status, $adminId, $doctorId]);
                
                // Log admin activity
                logAdminActivity($conn, $adminId, 'doctor_status_update', "Updated doctor approval status to $status", 'doctor', $doctorId);
                
                echo json_encode(['success' => true, 'message' => 'Doctor status updated successfully']);
            } catch(Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error updating doctor status: ' . $e->getMessage()]);
            }
            exit();

        case 'delete_health_record':
            try {
                $recordId = (int)$_POST['record_id'];
                
                // Get file info before deletion
                $stmt = $conn->prepare("SELECT file_name, file_path FROM health_files WHERE id = ?");
                $stmt->execute([$recordId]);
                $record = $stmt->fetch();
                
                if ($record) {
                    // Delete file from filesystem if exists
                    if (file_exists($record['file_path'])) {
                        unlink($record['file_path']);
                    }
                    
                    // Delete from database
                    $stmt = $conn->prepare("DELETE FROM health_files WHERE id = ?");
                    $stmt->execute([$recordId]);
                    
                    logAdminActivity($conn, $adminId, 'health_record_delete', "Deleted health record: " . $record['file_name'], 'health_record', $recordId);
                    
                    echo json_encode(['success' => true, 'message' => 'Health record deleted successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Health record not found']);
                }
            } catch(Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error deleting health record: ' . $e->getMessage()]);
            }
            exit();

        case 'toggle_medication_status':
            try {
                $medicationId = (int)$_POST['medication_id'];
                
                $stmt = $conn->prepare("UPDATE medications SET is_active = NOT is_active WHERE id = ?");
                $stmt->execute([$medicationId]);
                
                logAdminActivity($conn, $adminId, 'medication_status_toggle', "Toggled medication status", 'medication', $medicationId);
                
                echo json_encode(['success' => true, 'message' => 'Medication status updated successfully']);
            } catch(Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error updating medication status: ' . $e->getMessage()]);
            }
            exit();
    }
}

// Log admin activity
function logAdminActivity($conn, $adminId, $action, $description, $targetType = null, $targetId = null) {
    try {
        $stmt = $conn->prepare("INSERT INTO admin_activity_logs (admin_id, action, description, target_type, target_id, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $adminId,
            $action,
            $description,
            $targetType,
            $targetId,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch(PDOException $e) {
        error_log("Failed to log admin activity: " . $e->getMessage());
    }
}

// Log dashboard access
logAdminActivity($conn, $adminId, 'dashboard_access', 'Accessed admin dashboard');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MediAssist</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            --info: #3b82f6;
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
            --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            --radius-2xl: 1.5rem;
            --transition: 300ms ease-in-out;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--gray-50);
            color: var(--gray-800);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: var(--white);
            box-shadow: var(--shadow-lg);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: var(--transition);
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid var(--gray-200);
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: var(--white);
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .sidebar-logo i {
            margin-right: 0.75rem;
            font-size: 2rem;
        }

        .sidebar-subtitle {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .sidebar-nav {
            padding: 1.5rem 0;
        }

        .nav-section {
            margin-bottom: 2rem;
        }

        .nav-section-title {
            padding: 0 1.5rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--gray-500);
        }

        .nav-item {
            margin-bottom: 0.25rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: var(--gray-700);
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
            position: relative;
            cursor: pointer;
        }

        .nav-link:hover {
            background: var(--primary-light);
            color: var(--primary);
        }

        .nav-link.active {
            background: var(--primary-light);
            color: var(--primary);
            border-right: 3px solid var(--primary);
        }

        .nav-link i {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }

        .nav-badge {
            margin-left: auto;
            background: var(--danger);
            color: var(--white);
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            font-weight: 600;
            min-width: 20px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            min-height: 100vh;
            background: var(--gray-50);
        }

        .main-header {
            background: var(--white);
            padding: 1rem 2rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .main-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--gray-900);
        }

        .main-subtitle {
            color: var(--gray-600);
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: var(--gray-100);
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: var(--transition);
        }

        .admin-profile:hover {
            background: var(--gray-200);
        }

        .admin-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-weight: 600;
        }

        .admin-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50px;
            object-fit: cover;
        }

        .admin-info h4 {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--gray-900);
        }

        .admin-info p {
            font-size: 0.8rem;
            color: var(--gray-600);
            text-transform: capitalize;
        }

        /* Content Area */
        .content-area {
            padding: 2rem;
        }

        .section {
            display: none;
        }

        .section.active {
            display: block;
        }

        /* Dashboard Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--white);
            padding: 2rem;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .stat-card.users::before { background: var(--primary); }
        .stat-card.doctors::before { background: var(--success); }
        .stat-card.appointments::before { background: var(--warning); }
        .stat-card.medications::before { background: var(--info); }
        .stat-card.assessments::before { background: var(--secondary); }
        .stat-card.articles::before { background: var(--accent); }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--gray-600);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--white);
        }

        .stat-icon.users { background: var(--primary); }
        .stat-icon.doctors { background: var(--success); }
        .stat-icon.appointments { background: var(--warning); }
        .stat-icon.medications { background: var(--info); }
        .stat-icon.assessments { background: var(--secondary); }
        .stat-icon.articles { background: var(--accent); }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .stat-change {
            display: flex;
            align-items: center;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--success);
        }

        .stat-change i {
            margin-right: 0.25rem;
        }

        .stat-details {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
        }

        .stat-detail {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
        }

        .stat-detail:last-child {
            margin-bottom: 0;
        }

        .stat-detail-label {
            color: var(--gray-600);
        }

        .stat-detail-value {
            font-weight: 600;
            color: var(--gray-900);
        }

        /* Charts */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: var(--white);
            padding: 2rem;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .chart-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-900);
        }

        .chart-controls {
            display: flex;
            gap: 0.5rem;
        }

        .chart-btn {
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray-300);
            background: var(--white);
            color: var(--gray-700);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.85rem;
        }

        .chart-btn:hover,
        .chart-btn.active {
            background: var(--primary);
            color: var(--white);
            border-color: var(--primary);
        }

        /* Recent Activities */
        .activity-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .activity-item {
            display: flex;
            align-items: flex-start;
            padding: 1rem 0;
            border-bottom: 1px solid var(--gray-200);
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 0.9rem;
            color: var(--white);
            flex-shrink: 0;
        }

        .activity-icon.user_registration { background: var(--primary); }
        .activity-icon.doctor_registration { background: var(--success); }
        .activity-icon.appointment_created { background: var(--warning); }
        .activity-icon.article_published { background: var(--accent); }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 500;
            color: var(--gray-900);
            margin-bottom: 0.25rem;
            font-size: 0.9rem;
        }

        .activity-time {
            font-size: 0.8rem;
            color: var(--gray-500);
        }

        /* Data Tables */
        .data-table-container {
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }

        .table-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-900);
        }

        .table-search {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .search-input {
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray-300);
            border-radius: var(--radius-md);
            font-size: 0.9rem;
            width: 250px;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th,
        .data-table td {
            padding: 1rem 2rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }

        .data-table th {
            background: var(--gray-50);
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .data-table td {
            font-size: 0.9rem;
            color: var(--gray-800);
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.active { background: #dcfce7; color: #166534; }
        .status-badge.inactive { background: #fef3c7; color: #92400e; }
        .status-badge.suspended { background: #fee2e2; color: #991b1b; }
        .status-badge.pending { background: #fef3c7; color: #92400e; }
        .status-badge.approved { background: #dcfce7; color: #166534; }
        .status-badge.rejected { background: #fee2e2; color: #991b1b; }
        .status-badge.confirmed { background: #dcfce7; color: #166534; }
        .status-badge.completed { background: #e0e7ff; color: #3730a3; }
        .status-badge.cancelled { background: #fee2e2; color: #991b1b; }
        .status-badge.published { background: #dcfce7; color: #166534; }
        .status-badge.draft { background: #fef3c7; color: #92400e; }

        .action-btn {
            padding: 0.25rem 0.75rem;
            border: none;
            border-radius: var(--radius-md);
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            margin-right: 0.5rem;
        }

        .action-btn.primary {
            background: var(--primary);
            color: var(--white);
        }

        .action-btn.success {
            background: var(--success);
            color: var(--white);
        }

        .action-btn.danger {
            background: var(--danger);
            color: var(--white);
        }

        .action-btn:hover {
            opacity: 0.8;
        }

        .pagination {
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid var(--gray-200);
        }

        .pagination-info {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .pagination-controls {
            display: flex;
            gap: 0.5rem;
        }

        .pagination-btn {
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray-300);
            background: var(--white);
            color: var(--gray-700);
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.85rem;
        }

        .pagination-btn:hover:not(:disabled) {
            background: var(--primary);
            color: var(--white);
            border-color: var(--primary);
        }

        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            font-size: 0.9rem;
            font-weight: 600;
            border-radius: var(--radius-lg);
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }

        .btn-primary {
            background: var(--primary);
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

        .btn i {
            margin-right: 0.5rem;
        }

        /* Loading */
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

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .main-header {
                padding: 1rem;
            }
            .content-area {
                padding: 1rem;
            }
            .data-table th,
            .data-table td {
                padding: 0.75rem 1rem;
            }
            .table-search {
                flex-direction: column;
                gap: 0.5rem;
            }
            .search-input {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="fas fa-shield-alt"></i>
                    MediAssist Admin
                </div>
                <div class="sidebar-subtitle">Management Dashboard</div>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main</div>
                    <div class="nav-item">
                        <div class="nav-link active" data-section="dashboard">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </div>
                    </div>
                    <div class="nav-item">
                        <div class="nav-link" data-section="analytics">
                            <i class="fas fa-chart-line"></i>
                            Analytics
                        </div>
                    </div>
                </div>
                <div class="nav-section">
                    <div class="nav-section-title">User Management</div>
                    <div class="nav-item">
                        <div class="nav-link" data-section="users">
                            <i class="fas fa-users"></i>
                            Users
                            <span class="nav-badge" id="users-count">0</span>
                        </div>
                    </div>
                    <div class="nav-item">
                        <div class="nav-link" data-section="doctors">
                            <i class="fas fa-user-md"></i>
                            Doctors
                            <span class="nav-badge" id="doctors-count">0</span>
                        </div>
                    </div>
                </div>
                <div class="nav-section">
                    <div class="nav-section-title">Healthcare</div>
                    <div class="nav-item">
                        <div class="nav-link" data-section="appointments">
                            <i class="fas fa-calendar-check"></i>
                            Appointments
                            <span class="nav-badge" id="appointments-count">0</span>
                        </div>
                    </div>
                    <div class="nav-item">
                        <div class="nav-link" data-section="health-records">
                            <i class="fas fa-file-medical"></i>
                            Health Records
                        </div>
                    </div>
                    <div class="nav-item">
                        <div class="nav-link" data-section="medications">
                            <i class="fas fa-pills"></i>
                            Medications
                        </div>
                    </div>
                    <div class="nav-item">
                        <div class="nav-link" data-section="assessments">
                            <i class="fas fa-stethoscope"></i>
                            AI Assessments
                        </div>
                    </div>
                </div>
                <div class="nav-section">
                    <div class="nav-section-title">Content</div>
                    <div class="nav-item">
                        <div class="nav-link" data-section="articles">
                            <i class="fas fa-newspaper"></i>
                            Health Articles
                        </div>
                    </div>
                    <div class="nav-item">
                        <div class="nav-link" data-section="diet-plans">
                            <i class="fas fa-apple-alt"></i>
                            Diet Plans
                        </div>
                    </div>
                </div>
                <div class="nav-section">
                    <div class="nav-section-title">System</div>
                    <div class="nav-item">
                        <div class="nav-link" data-section="logs">
                            <i class="fas fa-list-alt"></i>
                            Activity Logs
                        </div>
                    </div>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="main-header">
                <div>
                    <h1 class="main-title">Dashboard</h1>
                    <p class="main-subtitle">Welcome back, <?php echo htmlspecialchars($adminName); ?></p>
                </div>
                <div class="header-actions">
                    <button class="btn btn-outline" onclick="refreshDashboard()">
                        <i class="fas fa-sync-alt"></i>
                        Refresh
                    </button>
                    <div class="admin-profile" onclick="window.location.href='logout.php'">
                        <div class="admin-avatar">
                            <?php
                            $imagePath = "uploads/" . htmlspecialchars($adminData['profile_image']);
                            if (!empty($adminData['profile_image']) && file_exists($imagePath)) {
                                echo '<img src="' . $imagePath . '" alt="Admin Avatar">';
                            } else {
                                echo '<span>' . strtoupper(substr($adminName, 0, 1)) . '</span>';
                            }
                            ?>
                        </div>
                        <div class="admin-info">
                            <h4><?php echo htmlspecialchars($adminName); ?></h4>
                            <p><?php echo htmlspecialchars($adminRole); ?></p>
                        </div>
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                </div>
            </header>
            
            <!-- Content Area -->
            <div class="content-area">
                <!-- Dashboard Section -->
                <div id="dashboard" class="section active">
                    <!-- Stats Grid -->
                    <div class="stats-grid">
                        <div class="stat-card users">
                            <div class="stat-header">
                                <div class="stat-title">Users</div>
                                <div class="stat-icon users">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                            <div class="stat-value" id="total-users">0</div>
                            <div class="stat-change">
                                <i class="fas fa-arrow-up"></i>
                                <span id="users-change">0 this month</span>
                            </div>
                            <div class="stat-details">
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Active Users</span>
                                    <span class="stat-detail-value" id="active-users">0</span>
                                </div>
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Verified</span>
                                    <span class="stat-detail-value" id="verified-users">0</span>
                                </div>
                            </div>
                        </div>

                        <div class="stat-card doctors">
                            <div class="stat-header">
                                <div class="stat-title">Doctors</div>
                                <div class="stat-icon doctors">
                                    <i class="fas fa-user-md"></i>
                                </div>
                            </div>
                            <div class="stat-value" id="total-doctors">0</div>
                            <div class="stat-change">
                                <i class="fas fa-arrow-up"></i>
                                <span id="doctors-change">0 this month</span>
                            </div>
                            <div class="stat-details">
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Active</span>
                                    <span class="stat-detail-value" id="active-doctors">0</span>
                                </div>
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Pending Approval</span>
                                    <span class="stat-detail-value" id="pending-doctors">0</span>
                                </div>
                            </div>
                        </div>

                        <div class="stat-card appointments">
                            <div class="stat-header">
                                <div class="stat-title">Appointments</div>
                                <div class="stat-icon appointments">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                            </div>
                            <div class="stat-value" id="total-appointments">0</div>
                            <div class="stat-change">
                                <i class="fas fa-arrow-up"></i>
                                <span id="appointments-change">0 this month</span>
                            </div>
                            <div class="stat-details">
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Today</span>
                                    <span class="stat-detail-value" id="today-appointments">0</span>
                                </div>
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Pending</span>
                                    <span class="stat-detail-value" id="pending-appointments">0</span>
                                </div>
                            </div>
                        </div>

                        <div class="stat-card medications">
                            <div class="stat-header">
                                <div class="stat-title">Medications</div>
                                <div class="stat-icon medications">
                                    <i class="fas fa-pills"></i>
                                </div>
                            </div>
                            <div class="stat-value" id="total-medications">0</div>
                            <div class="stat-change">
                                <i class="fas fa-arrow-up"></i>
                                <span id="medications-change">0 this month</span>
                            </div>
                            <div class="stat-details">
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Active</span>
                                    <span class="stat-detail-value" id="active-medications">0</span>
                                </div>
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Users with Meds</span>
                                    <span class="stat-detail-value" id="users-with-medications">0</span>
                                </div>
                            </div>
                        </div>

                        <div class="stat-card assessments">
                            <div class="stat-header">
                                <div class="stat-title">AI Assessments</div>
                                <div class="stat-icon assessments">
                                    <i class="fas fa-brain"></i>
                                </div>
                            </div>
                            <div class="stat-value" id="total-assessments">0</div>
                            <div class="stat-change">
                                <i class="fas fa-arrow-up"></i>
                                <span id="assessments-change">0 this month</span>
                            </div>
                            <div class="stat-details">
                                <div class="stat-detail">
                                    <span class="stat-detail-label">AI Analyses</span>
                                    <span class="stat-detail-value" id="ai-analyses">0</span>
                                </div>
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Users Assessed</span>
                                    <span class="stat-detail-value" id="users-assessed">0</span>
                                </div>
                            </div>
                        </div>

                        <div class="stat-card articles">
                            <div class="stat-header">
                                <div class="stat-title">Content</div>
                                <div class="stat-icon articles">
                                    <i class="fas fa-newspaper"></i>
                                </div>
                            </div>
                            <div class="stat-value" id="total-articles">0</div>
                            <div class="stat-change">
                                <i class="fas fa-arrow-up"></i>
                                <span id="articles-change">0 this month</span>
                            </div>
                            <div class="stat-details">
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Published</span>
                                    <span class="stat-detail-value" id="published-articles">0</span>
                                </div>
                                <div class="stat-detail">
                                    <span class="stat-detail-label">Total Views</span>
                                    <span class="stat-detail-value" id="total-views">0</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Grid -->
                    <div class="charts-grid">
                        <div class="chart-card">
                            <div class="chart-header">
                                <h3 class="chart-title">System Activity Trends</h3>
                                <div class="chart-controls">
                                    <button class="chart-btn active" data-period="7" data-type="users">7 Days</button>
                                    <button class="chart-btn" data-period="30" data-type="users">30 Days</button>
                                    <button class="chart-btn" data-period="90" data-type="users">90 Days</button>
                                </div>
                            </div>
                            <div style="position: relative; height: 300px;">
                                <canvas id="activity-chart"></canvas>
                            </div>
                        </div>

                        <div class="chart-card">
                            <div class="chart-header">
                                <h3 class="chart-title">Recent System Activities</h3>
                            </div>
                            <div class="activity-list" id="recent-activities">
                                <div class="loading">
                                    <div class="spinner"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users Section -->
                <div id="users" class="section">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h2 class="table-title">User Management</h2>
                            <div class="table-search">
                                <input type="text" class="search-input" id="users-search" placeholder="Search users...">
                                <button class="btn btn-primary" onclick="searchUsers()">
                                    <i class="fas fa-search"></i>
                                    Search
                                </button>
                            </div>
                        </div>
                        <div id="users-table-content">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Doctors Section -->
                <div id="doctors" class="section">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h2 class="table-title">Doctor Management</h2>
                            <div class="table-search">
                                <input type="text" class="search-input" id="doctors-search" placeholder="Search doctors...">
                                <button class="btn btn-primary" onclick="searchDoctors()">
                                    <i class="fas fa-search"></i>
                                    Search
                                </button>
                            </div>
                        </div>
                        <div id="doctors-table-content">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Appointments Section -->
                <div id="appointments" class="section">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h2 class="table-title">Appointment Management</h2>
                            <div class="table-search">
                                <input type="text" class="search-input" id="appointments-search" placeholder="Search appointments...">
                                <button class="btn btn-primary" onclick="searchAppointments()">
                                    <i class="fas fa-search"></i>
                                    Search
                                </button>
                            </div>
                        </div>
                        <div id="appointments-table-content">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Health Records Section -->
                <div id="health-records" class="section">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h2 class="table-title">Health Records Management</h2>
                            <div class="table-search">
                                <input type="text" class="search-input" id="health-records-search" placeholder="Search health records...">
                                <button class="btn btn-primary" onclick="searchHealthRecords()">
                                    <i class="fas fa-search"></i>
                                    Search
                                </button>
                            </div>
                        </div>
                        <div id="health-records-table-content">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Medications Section -->
                <div id="medications" class="section">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h2 class="table-title">Medication Management</h2>
                            <div class="table-search">
                                <input type="text" class="search-input" id="medications-search" placeholder="Search medications...">
                                <button class="btn btn-primary" onclick="searchMedications()">
                                    <i class="fas fa-search"></i>
                                    Search
                                </button>
                            </div>
                        </div>
                        <div id="medications-table-content">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- AI Assessments Section -->
                <div id="assessments" class="section">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h2 class="table-title">AI Assessment Management</h2>
                            <div class="table-search">
                                <input type="text" class="search-input" id="assessments-search" placeholder="Search assessments...">
                                <button class="btn btn-primary" onclick="searchAssessments()">
                                    <i class="fas fa-search"></i>
                                    Search
                                </button>
                            </div>
                        </div>
                        <div id="assessments-table-content">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Articles Section -->
                <div id="articles" class="section">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h2 class="table-title">Health Articles Management</h2>
                            <div class="table-search">
                                <input type="text" class="search-input" id="articles-search" placeholder="Search articles...">
                                <button class="btn btn-primary" onclick="searchArticles()">
                                    <i class="fas fa-search"></i>
                                    Search
                                </button>
                                <button class="btn btn-primary" onclick="window.location.href='add-article.php';">
                                    <i class="fas fa-plus"></i>
                                    Add Articles
                                </button>
                                <button class="btn btn-primary" onclick="window.location.href='view-article-submissions.php';">
                                    <i class="fas fa-paper-plane"></i>
                                    Submissions
                                </button>
                            </div>
                        </div>
                        <div id="articles-table-content">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Diet Plans Section -->
                <div id="diet-plans" class="section">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h2 class="table-title">Diet Plans Management</h2>
                            <div class="table-search">
                                <input type="text" class="search-input" id="diet-plans-search" placeholder="Search diet plans...">
                                <button class="btn btn-primary" onclick="searchDietPlans()">
                                    <i class="fas fa-search"></i>
                                    Search
                                </button>
                            </div>
                        </div>
                        <div id="diet-plans-table-content">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Analytics Section -->
                <div id="analytics" class="section">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h2 class="table-title">Advanced Analytics</h2>
                        </div>
                        <div style="padding: 2rem;">
                            <div class="charts-grid">
                                <div class="chart-card">
                                    <div class="chart-header">
                                        <h3 class="chart-title">User Growth Analytics</h3>
                                        <div class="chart-controls">
                                            <button class="chart-btn active" data-period="30" data-type="users">Users</button>
                                            <button class="chart-btn" data-period="30" data-type="appointments">Appointments</button>
                                            <button class="chart-btn" data-period="30" data-type="assessments">Assessments</button>
                                        </div>
                                    </div>
                                    <div style="position: relative; height: 400px;">
                                        <canvas id="analytics-chart"></canvas>
                                    </div>
                                </div>
                                <div class="chart-card">
                                    <div class="chart-header">
                                        <h3 class="chart-title">System Performance</h3>
                                    </div>
                                    <div class="stat-details">
                                        <div class="stat-detail">
                                            <span class="stat-detail-label">Database Size</span>
                                            <span class="stat-detail-value">Loading...</span>
                                        </div>
                                        <div class="stat-detail">
                                            <span class="stat-detail-label">Active Sessions</span>
                                            <span class="stat-detail-value">Loading...</span>
                                        </div>
                                        <div class="stat-detail">
                                            <span class="stat-detail-label">Server Uptime</span>
                                            <span class="stat-detail-value">Loading...</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activity Logs Section -->
                <div id="logs" class="section">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h2 class="table-title">Activity Logs</h2>
                        </div>
                        <div id="logs-table-content">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Global variables
        let currentSection = 'dashboard';
        let activityChart = null;
        let analyticsChart = null;
        let currentUsersPage = 1;
        let currentDoctorsPage = 1;
        let currentAppointmentsPage = 1;
        let currentHealthRecordsPage = 1;
        let currentMedicationsPage = 1;
        let currentAssessmentsPage = 1;
        let currentArticlesPage = 1;
        let currentDietPlansPage = 1;
        let currentLogsPage = 1;

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            setupEventListeners();
            loadDashboardData();
            initializeCharts();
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

            // Chart controls
            document.querySelectorAll('.chart-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.chart-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    loadChartData(this.dataset.type || 'users', this.dataset.period);
                });
            });

            // Search inputs
            const searchInputs = [
                'users-search', 'doctors-search', 'appointments-search', 
                'health-records-search', 'medications-search', 'assessments-search', 
                'articles-search', 'diet-plans-search'
            ];
            searchInputs.forEach(inputId => {
                const input = document.getElementById(inputId);
                if (input) {
                    input.addEventListener('keypress', function(e) {
                        if (e.key === 'Enter') {
                            const section = inputId.split('-')[0];
                            if (section === 'diet') {
                                searchDietPlans();
                            } else {
                                window[`search${section.charAt(0).toUpperCase() + section.slice(1)}`]();
                            }
                        }
                    });
                }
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

            // Update header title
            const titles = {
                'dashboard': 'Dashboard',
                'analytics': 'Advanced Analytics',
                'users': 'User Management',
                'doctors': 'Doctor Management',
                'appointments': 'Appointment Management',
                'health-records': 'Health Records Management',
                'medications': 'Medication Management',
                'assessments': 'AI Assessment Management',
                'articles': 'Health Articles Management',
                'diet-plans': 'Diet Plans Management',
                'logs': 'Activity Logs'
            };
            document.querySelector('.main-title').textContent = titles[sectionId] || 'Dashboard';
            currentSection = sectionId;

            // Load section-specific data
            switch(sectionId) {
                case 'users':
                    loadUsers();
                    break;
                case 'doctors':
                    loadDoctors();
                    break;
                case 'appointments':
                    loadAppointments();
                    break;
                case 'health-records':
                    loadHealthRecords();
                    break;
                case 'medications':
                    loadMedications();
                    break;
                case 'assessments':
                    loadAssessments();
                    break;
                case 'articles':
                    loadArticles();
                    break;
                case 'diet-plans':
                    loadDietPlans();
                    break;
                case 'analytics':
                    initializeAnalyticsChart();
                    break;
                case 'logs':
                    loadActivityLogs();
                    break;
            }
        }

        // Load dashboard data
        function loadDashboardData() {
            const formData = new FormData();
            formData.append('action', 'get_dashboard_stats');

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateDashboardStats(data.stats);
                    updateRecentActivities(data.activities);
                    updateNavigationBadges(data.stats);
                } else {
                    console.error('Error loading dashboard data:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Update dashboard stats
        function updateDashboardStats(stats) {
            // Users stats
            if (stats.users) {
                document.getElementById('total-users').textContent = stats.users.total_users || 0;
                document.getElementById('users-change').textContent = `${stats.users.new_users_month || 0} this month`;
                document.getElementById('active-users').textContent = stats.users.active_users || 0;
                document.getElementById('verified-users').textContent = stats.users.verified_users || 0;
            }

            // Doctors stats
            if (stats.doctors) {
                document.getElementById('total-doctors').textContent = stats.doctors.total_doctors || 0;
                document.getElementById('doctors-change').textContent = `${stats.doctors.new_doctors_month || 0} this month`;
                document.getElementById('active-doctors').textContent = stats.doctors.active_doctors || 0;
                document.getElementById('pending-doctors').textContent = stats.doctors.pending_approval || 0;
            }

            // Appointments stats
            if (stats.appointments) {
                document.getElementById('total-appointments').textContent = stats.appointments.total_appointments || 0;
                document.getElementById('appointments-change').textContent = `${stats.appointments.appointments_month || 0} this month`;
                document.getElementById('today-appointments').textContent = stats.appointments.today_appointments || 0;
                document.getElementById('pending-appointments').textContent = stats.appointments.pending_appointments || 0;
            }

            // Medications stats
            if (stats.medications) {
                document.getElementById('total-medications').textContent = stats.medications.total_medications || 0;
                document.getElementById('medications-change').textContent = `${stats.medications.medications_month || 0} this month`;
                document.getElementById('active-medications').textContent = stats.medications.active_medications || 0;
                document.getElementById('users-with-medications').textContent = stats.medications.users_with_medications || 0;
            }

            // Assessments stats
            if (stats.assessments) {
                document.getElementById('total-assessments').textContent = stats.assessments.total_assessments || 0;
                document.getElementById('assessments-change').textContent = `${stats.assessments.assessments_month || 0} this month`;
                document.getElementById('ai-analyses').textContent = stats.assessments.ai_analyses || 0;
                document.getElementById('users-assessed').textContent = stats.assessments.users_assessed || 0;
            }

            // Articles stats
            if (stats.articles) {
                document.getElementById('total-articles').textContent = stats.articles.total_articles || 0;
                document.getElementById('articles-change').textContent = `${stats.articles.articles_month || 0} this month`;
                document.getElementById('published-articles').textContent = stats.articles.published_articles || 0;
                document.getElementById('total-views').textContent = formatNumber(stats.articles.total_views || 0);
            }
        }

        // Update recent activities
        function updateRecentActivities(activities) {
            const container = document.getElementById('recent-activities');
            
            if (!activities || activities.length === 0) {
                container.innerHTML = '<div style="padding: 2rem; text-align: center; color: var(--gray-500);">No recent activities</div>';
                return;
            }

            const html = activities.map(activity => `
                <div class="activity-item">
                    <div class="activity-icon ${activity.type}">
                        <i class="fas ${getActivityIcon(activity.type)}"></i>
                    </div>
                    <div class="activity-content">
                        <div class="activity-title">${activity.description}</div>
                        <div class="activity-time">${formatDate(activity.created_at)}</div>
                    </div>
                </div>
            `).join('');

            container.innerHTML = html;
        }

        // Update navigation badges
        function updateNavigationBadges(stats) {
            if (stats.users) {
                document.getElementById('users-count').textContent = stats.users.total_users || 0;
            }
            if (stats.doctors) {
                document.getElementById('doctors-count').textContent = stats.doctors.pending_approval || 0;
            }
            if (stats.appointments) {
                document.getElementById('appointments-count').textContent = stats.appointments.pending_appointments || 0;
            }
        }

        // Initialize charts
        function initializeCharts() {
            const ctx = document.getElementById('activity-chart').getContext('2d');
            activityChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Activity',
                        data: [],
                        borderColor: 'rgb(102, 126, 234)',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 0, 0, 0.1)'
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(0, 0, 0, 0.1)'
                            }
                        }
                    }
                }
            });

            // Load initial chart data
            loadChartData('users', 7);
        }

        // Initialize analytics chart
        function initializeAnalyticsChart() {
            const ctx = document.getElementById('analytics-chart');
            if (!ctx) return;

            if (analyticsChart) {
                analyticsChart.destroy();
            }

            analyticsChart = new Chart(ctx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Count',
                        data: [],
                        backgroundColor: 'rgba(102, 126, 234, 0.8)',
                        borderColor: 'rgb(102, 126, 234)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            loadChartData('users', 30);
        }

        // Load chart data
        function loadChartData(type, period) {
            const formData = new FormData();
            formData.append('action', 'get_chart_data');
            formData.append('chart_type', type);
            formData.append('period', period);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (activityChart && currentSection === 'dashboard') {
                        activityChart.data.labels = data.labels;
                        activityChart.data.datasets[0].data = data.data;
                        activityChart.update();
                    }
                    if (analyticsChart && currentSection === 'analytics') {
                        analyticsChart.data.labels = data.labels;
                        analyticsChart.data.datasets[0].data = data.data;
                        analyticsChart.update();
                    }
                }
            })
            .catch(error => {
                console.error('Error loading chart data:', error);
            });
        }

        // Load users
        function loadUsers(page = 1, search = '') {
            currentUsersPage = page;
            const formData = new FormData();
            formData.append('action', 'get_users');
            formData.append('page', page);
            formData.append('search', search);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderUsersTable(data);
                } else {
                    console.error('Error loading users:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Render users table
        function renderUsersTable(data) {
            const container = document.getElementById('users-table-content');
            
            let html = `
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Verified</th>
                            <th>Joined</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.users.forEach(user => {
                html += `
                    <tr>
                        <td>${user.name}</td>
                        <td>${user.email}</td>
                        <td><span class="status-badge ${user.status}">${user.status}</span></td>
                        <td>${user.is_verified ? 'Yes' : 'No'}</td>
                        <td>${formatDate(user.created_at)}</td>
                        <td>${user.last_login ? formatDate(user.last_login) : 'Never'}</td>
                        <td>
                            <button class="action-btn success" onclick="updateUserStatus(${user.id}, 'active')">Activate</button>
                            <button class="action-btn danger" onclick="updateUserStatus(${user.id}, 'suspended')">Suspend</button>
                        </td>
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
                <div class="pagination">
                    <div class="pagination-info">
                        Showing ${((data.page - 1) * 20) + 1} to ${Math.min(data.page * 20, data.total)} of ${data.total} users
                    </div>
                    <div class="pagination-controls">
                        <button class="pagination-btn" onclick="loadUsers(${data.page - 1})" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
                        <button class="pagination-btn" onclick="loadUsers(${data.page + 1})" ${data.page >= data.totalPages ? 'disabled' : ''}>Next</button>
                    </div>
                </div>
            `;

            container.innerHTML = html;
        }

        // Load doctors
        function loadDoctors(page = 1, search = '') {
            currentDoctorsPage = page;
            const formData = new FormData();
            formData.append('action', 'get_doctors');
            formData.append('page', page);
            formData.append('search', search);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderDoctorsTable(data);
                } else {
                    console.error('Error loading doctors:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Render doctors table
        function renderDoctorsTable(data) {
            const container = document.getElementById('doctors-table-content');
            
            let html = `
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Specialty</th>
                            <th>Experience</th>
                            <th>Status</th>
                            <th>Approval</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.doctors.forEach(doctor => {
                html += `
                    <tr>
                        <td>${doctor.name}</td>
                        <td>${doctor.email}</td>
                        <td>${doctor.specialty}</td>
                        <td>${doctor.experience} years</td>
                        <td><span class="status-badge ${doctor.is_active ? 'active' : 'inactive'}">${doctor.is_active ? 'Active' : 'Inactive'}</span></td>
                        <td><span class="status-badge ${doctor.approval_status}">${doctor.approval_status}</span></td>
                        <td>${formatDate(doctor.created_at)}</td>
                        <td>
                            <button class="action-btn success" onclick="updateDoctorStatus(${doctor.id}, 'approved')">Approve</button>
                            <button class="action-btn danger" onclick="updateDoctorStatus(${doctor.id}, 'rejected')">Reject</button>
                        </td>
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
                <div class="pagination">
                    <div class="pagination-info">
                        Showing ${((data.page - 1) * 20) + 1} to ${Math.min(data.page * 20, data.total)} of ${data.total} doctors
                    </div>
                    <div class="pagination-controls">
                        <button class="pagination-btn" onclick="loadDoctors(${data.page - 1})" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
                        <button class="pagination-btn" onclick="loadDoctors(${data.page + 1})" ${data.page >= data.totalPages ? 'disabled' : ''}>Next</button>
                    </div>
                </div>
            `;

            container.innerHTML = html;
        }

        // Load appointments
        function loadAppointments(page = 1, search = '') {
            currentAppointmentsPage = page;
            const formData = new FormData();
            formData.append('action', 'get_appointments');
            formData.append('page', page);
            formData.append('search', search);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderAppointmentsTable(data);
                } else {
                    console.error('Error loading appointments:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Render appointments table
        function renderAppointmentsTable(data) {
            const container = document.getElementById('appointments-table-content');
            
            let html = `
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.appointments.forEach(appointment => {
                html += `
                    <tr>
                        <td>${appointment.user_name || 'N/A'}</td>
                        <td>${appointment.doctor_name || 'N/A'}</td>
                        <td>${formatDate(appointment.appointment_date)}</td>
                        <td>${appointment.appointment_time}</td>
                        <td>${appointment.reason || 'N/A'}</td>
                        <td><span class="status-badge ${appointment.status}">${appointment.status}</span></td>
                        <td>${formatDate(appointment.created_at)}</td>
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
                <div class="pagination">
                    <div class="pagination-info">
                        Showing ${((data.page - 1) * 20) + 1} to ${Math.min(data.page * 20, data.total)} of ${data.total} appointments
                    </div>
                    <div class="pagination-controls">
                        <button class="pagination-btn" onclick="loadAppointments(${data.page - 1})" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
                        <button class="pagination-btn" onclick="loadAppointments(${data.page + 1})" ${data.page >= data.totalPages ? 'disabled' : ''}>Next</button>
                    </div>
                </div>
            `;

            container.innerHTML = html;
        }

        // Load health records
        function loadHealthRecords(page = 1, search = '') {
            currentHealthRecordsPage = page;
            const formData = new FormData();
            formData.append('action', 'get_health_records');
            formData.append('page', page);
            formData.append('search', search);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderHealthRecordsTable(data);
                } else {
                    console.error('Error loading health records:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Render health records table
        function renderHealthRecordsTable(data) {
            const container = document.getElementById('health-records-table-content');
            
            let html = `
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>File Name</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Description</th>
                            <th>Upload Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.records.forEach(record => {
                html += `
                    <tr>
                        <td>${record.user_name || 'N/A'}</td>
                        <td>${record.file_name}</td>
                        <td>${record.file_type}</td>
                        <td>${formatFileSize(record.file_size)}</td>
                        <td>${record.description || 'N/A'}</td>
                        <td>${formatDate(record.upload_date)}</td>
                        <td>
                            <button class="action-btn danger" onclick="deleteHealthRecord(${record.id})">Delete</button>
                        </td>
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
                <div class="pagination">
                    <div class="pagination-info">
                        Showing ${((data.page - 1) * 20) + 1} to ${Math.min(data.page * 20, data.total)} of ${data.total} records
                    </div>
                    <div class="pagination-controls">
                        <button class="pagination-btn" onclick="loadHealthRecords(${data.page - 1})" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
                        <button class="pagination-btn" onclick="loadHealthRecords(${data.page + 1})" ${data.page >= data.totalPages ? 'disabled' : ''}>Next</button>
                    </div>
                </div>
            `;

            container.innerHTML = html;
        }

        // Load medications
        function loadMedications(page = 1, search = '') {
            currentMedicationsPage = page;
            const formData = new FormData();
            formData.append('action', 'get_medications');
            formData.append('page', page);
            formData.append('search', search);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderMedicationsTable(data);
                } else {
                    console.error('Error loading medications:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Render medications table
        function renderMedicationsTable(data) {
            const container = document.getElementById('medications-table-content');
            
            let html = `
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Medication</th>
                            <th>Dosage</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.medications.forEach(medication => {
                html += `
                    <tr>
                        <td>${medication.user_name || 'N/A'}</td>
                        <td>${medication.medication_name}</td>
                        <td>${medication.dosage}</td>
                        <td>${formatDate(medication.start_date)}</td>
                        <td>${medication.end_date ? formatDate(medication.end_date) : 'Ongoing'}</td>
                        <td><span class="status-badge ${medication.is_active ? 'active' : 'inactive'}">${medication.is_active ? 'Active' : 'Inactive'}</span></td>
                        <td>
                            <button class="action-btn primary" onclick="toggleMedicationStatus(${medication.id})">Toggle Status</button>
                        </td>
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
                <div class="pagination">
                    <div class="pagination-info">
                        Showing ${((data.page - 1) * 20) + 1} to ${Math.min(data.page * 20, data.total)} of ${data.total} medications
                    </div>
                    <div class="pagination-controls">
                        <button class="pagination-btn" onclick="loadMedications(${data.page - 1})" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
                        <button class="pagination-btn" onclick="loadMedications(${data.page + 1})" ${data.page >= data.totalPages ? 'disabled' : ''}>Next</button>
                    </div>
                </div>
            `;

            container.innerHTML = html;
        }

        // Load assessments
        function loadAssessments(page = 1, search = '') {
            currentAssessmentsPage = page;
            const formData = new FormData();
            formData.append('action', 'get_assessments');
            formData.append('page', page);
            formData.append('search', search);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderAssessmentsTable(data);
                } else {
                    console.error('Error loading assessments:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Render assessments table
        function renderAssessmentsTable(data) {
            const container = document.getElementById('assessments-table-content');
            
            let html = `
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Gender</th>
                            <th>Age Range</th>
                            <th>AI Diagnosis</th>
                            <th>Confidence</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.assessments.forEach(assessment => {
                html += `
                    <tr>
                        <td>${assessment.user_name || 'Anonymous'}</td>
                        <td>${assessment.gender}</td>
                        <td>${assessment.age_range}</td>
                        <td>${assessment.primary_diagnosis || 'N/A'}</td>
                        <td><span class="status-badge ${assessment.confidence_level || 'medium'}">${assessment.confidence_level || 'N/A'}</span></td>
                        <td>${formatDate(assessment.created_at)}</td>
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
                <div class="pagination">
                    <div class="pagination-info">
                        Showing ${((data.page - 1) * 20) + 1} to ${Math.min(data.page * 20, data.total)} of ${data.total} assessments
                    </div>
                    <div class="pagination-controls">
                        <button class="pagination-btn" onclick="loadAssessments(${data.page - 1})" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
                        <button class="pagination-btn" onclick="loadAssessments(${data.page + 1})" ${data.page >= data.totalPages ? 'disabled' : ''}>Next</button>
                    </div>
                </div>
            `;

            container.innerHTML = html;
        }

        // Load articles
        function loadArticles(page = 1, search = '') {
            currentArticlesPage = page;
            const formData = new FormData();
            formData.append('action', 'get_articles');
            formData.append('page', page);
            formData.append('search', search);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderArticlesTable(data);
                } else {
                    console.error('Error loading articles:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Render articles table
        function renderArticlesTable(data) {
            const container = document.getElementById('articles-table-content');
            
            let html = `
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Views</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.articles.forEach(article => {
                html += `
                    <tr>
                        <td>${article.title}</td>
                        <td>${article.category_name || 'Uncategorized'}</td>
                        <td><span class="status-badge ${article.status}">${article.status}</span></td>
                        <td>${formatNumber(article.views)}</td>
                        <td>${formatDate(article.created_at)}</td>
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
                <div class="pagination">
                    <div class="pagination-info">
                        Showing ${((data.page - 1) * 20) + 1} to ${Math.min(data.page * 20, data.total)} of ${data.total} articles
                    </div>
                    <div class="pagination-controls">
                        <button class="pagination-btn" onclick="loadArticles(${data.page - 1})" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
                        <button class="pagination-btn" onclick="loadArticles(${data.page + 1})" ${data.page >= data.totalPages ? 'disabled' : ''}>Next</button>
                    </div>
                </div>
            `;

            container.innerHTML = html;
        }

        // Load diet plans
        function loadDietPlans(page = 1, search = '') {
            currentDietPlansPage = page;
            const formData = new FormData();
            formData.append('action', 'get_diet_plans');
            formData.append('page', page);
            formData.append('search', search);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderDietPlansTable(data);
                } else {
                    console.error('Error loading diet plans:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Render diet plans table
        function renderDietPlansTable(data) {
            const container = document.getElementById('diet-plans-table-content');
            
            let html = `
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Difficulty</th>
                            <th>Duration</th>
                            <th>Avg Calories</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.plans.forEach(plan => {
                html += `
                    <tr>
                        <td>${plan.name}</td>
                        <td>${plan.category_name || 'N/A'}</td>
                        <td><span class="status-badge ${plan.difficulty.toLowerCase()}">${plan.difficulty}</span></td>
                        <td>${plan.duration} days</td>
                        <td>${plan.average_calories} cal</td>
                        <td>${formatDate(plan.created_at)}</td>
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
                <div class="pagination">
                    <div class="pagination-info">
                        Showing ${((data.page - 1) * 20) + 1} to ${Math.min(data.page * 20, data.total)} of ${data.total} plans
                    </div>
                    <div class="pagination-controls">
                        <button class="pagination-btn" onclick="loadDietPlans(${data.page - 1})" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
                        <button class="pagination-btn" onclick="loadDietPlans(${data.page + 1})" ${data.page >= data.totalPages ? 'disabled' : ''}>Next</button>
                    </div>
                </div>
            `;

            container.innerHTML = html;
        }

        // Load activity logs
        function loadActivityLogs(page = 1) {
            currentLogsPage = page;
            const formData = new FormData();
            formData.append('action', 'get_activity_logs');
            formData.append('page', page);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderActivityLogsTable(data);
                } else {
                    console.error('Error loading activity logs:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        // Render activity logs table
        function renderActivityLogsTable(data) {
            const container = document.getElementById('logs-table-content');
            
            let html = `
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Admin</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>Target</th>
                            <th>IP Address</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            data.logs.forEach(log => {
                html += `
                    <tr>
                        <td>${log.admin_name || 'Unknown'}</td>
                        <td>${log.action}</td>
                        <td>${log.description}</td>
                        <td>${log.target_type ? `${log.target_type} #${log.target_id}` : '-'}</td>
                        <td>${log.ip_address || '-'}</td>
                        <td>${formatDate(log.created_at)}</td>
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
                <div class="pagination">
                    <div class="pagination-info">
                        Showing ${((data.page - 1) * 50) + 1} to ${Math.min(data.page * 50, data.total)} of ${data.total} logs
                    </div>
                    <div class="pagination-controls">
                        <button class="pagination-btn" onclick="loadActivityLogs(${data.page - 1})" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
                        <button class="pagination-btn" onclick="loadActivityLogs(${data.page + 1})" ${data.page >= data.totalPages ? 'disabled' : ''}>Next</button>
                    </div>
                </div>
            `;

            container.innerHTML = html;
        }

        // Search functions
        function searchUsers() {
            const search = document.getElementById('users-search').value;
            loadUsers(1, search);
        }

        function searchDoctors() {
            const search = document.getElementById('doctors-search').value;
            loadDoctors(1, search);
        }

        function searchAppointments() {
            const search = document.getElementById('appointments-search').value;
            loadAppointments(1, search);
        }

        function searchHealthRecords() {
            const search = document.getElementById('health-records-search').value;
            loadHealthRecords(1, search);
        }

        function searchMedications() {
            const search = document.getElementById('medications-search').value;
            loadMedications(1, search);
        }

        function searchAssessments() {
            const search = document.getElementById('assessments-search').value;
            loadAssessments(1, search);
        }

        function searchArticles() {
            const search = document.getElementById('articles-search').value;
            loadArticles(1, search);
        }

        function searchDietPlans() {
            const search = document.getElementById('diet-plans-search').value;
            loadDietPlans(1, search);
        }

        // Update user status
        function updateUserStatus(userId, status) {
            if (!confirm(`Are you sure you want to ${status} this user?`)) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'update_user_status');
            formData.append('user_id', userId);
            formData.append('status', status);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadUsers(currentUsersPage);
                    loadDashboardData(); // Refresh stats
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating user status');
            });
        }

        // Update doctor status
        function updateDoctorStatus(doctorId, status) {
            if (!confirm(`Are you sure you want to ${status} this doctor?`)) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'update_doctor_status');
            formData.append('doctor_id', doctorId);
            formData.append('status', status);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadDoctors(currentDoctorsPage);
                    loadDashboardData(); // Refresh stats
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating doctor status');
            });
        }

        // Delete health record
        function deleteHealthRecord(recordId) {
            if (!confirm('Are you sure you want to delete this health record?')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'delete_health_record');
            formData.append('record_id', recordId);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadHealthRecords(currentHealthRecordsPage);
                    loadDashboardData(); // Refresh stats
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while deleting health record');
            });
        }

        // Toggle medication status
        function toggleMedicationStatus(medicationId) {
            if (!confirm('Are you sure you want to toggle this medication status?')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'toggle_medication_status');
            formData.append('medication_id', medicationId);

            fetch('index.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadMedications(currentMedicationsPage);
                    loadDashboardData(); // Refresh stats
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating medication status');
            });
        }

        // Refresh dashboard
        function refreshDashboard() {
            loadDashboardData();
            if (activityChart) {
                loadChartData('users', 7);
            }
        }

        // Utility functions
        function formatDate(dateString) {
            if (!dateString) return 'N/A';
            const date = new Date(dateString);
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
        }

        function formatNumber(num) {
            if (num >= 1000000) {
                return (num / 1000000).toFixed(1) + 'M';
            } else if (num >= 1000) {
                return (num / 1000).toFixed(1) + 'K';
            }
            return num.toString();
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function getActivityIcon(type) {
            const icons = {
                'user_registration': 'fa-user-plus',
                'doctor_registration': 'fa-user-md',
                'appointment_created': 'fa-calendar-plus',
                'article_published': 'fa-newspaper'
            };
            return icons[type] || 'fa-info-circle';
        }
    </script>
</body>
</html>
