<?php
// Medicine Tracker SPA Functions - Fixed Version
$time;
function getDashboardData($conn, $userId) {
    try {
        // Get stats
        $stats = getMedicationStats($conn, $userId);
        
        // Get medications
        $medications = getUserMedications($conn, $userId);
        
        // Get today's schedule
        $todaySchedule = getTodaySchedule($conn, $userId);
        
        // Get medications needing refill
        $refillNeeded = getMedicationsNeedingRefill($conn, $userId);
        
        // Get recent logs
        $recentLogs = getRecentLogs($conn, $userId, 30);
        
        return [
            'success' => true,
            'stats' => $stats,
            'medications' => $medications,
            'todaySchedule' => $todaySchedule,
            'refillNeeded' => $refillNeeded,
            'recentLogs' => $recentLogs
        ];
        
    } catch (Exception $e) {
        error_log("Error getting dashboard data: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error loading dashboard data'];
    }
}

function searchMedicineNames($conn, $query) {
    try {
        if (strlen($query) < 2) {
            return ['success' => true, 'medicines' => []];
        }
        
        $stmt = $conn->prepare("
            SELECT DISTINCT name, generic_name, brand_names, category, form, common_strengths, description
            FROM medicine_names 
            WHERE is_active = 1 
            AND (
                name LIKE ? OR 
                generic_name LIKE ? OR 
                brand_names LIKE ?
            )
            ORDER BY 
                CASE 
                    WHEN name LIKE ? THEN 1
                    WHEN generic_name LIKE ? THEN 2
                    WHEN brand_names LIKE ? THEN 3
                    ELSE 4
                END,
                name ASC
            LIMIT 10
        ");
        
        $searchTerm = "%{$query}%";
        $exactStart = "{$query}%";
        
        $stmt->execute([
            $searchTerm, $searchTerm, $searchTerm,
            $exactStart, $exactStart, $exactStart
        ]);
        
        $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'medicines' => $medicines];
        
    } catch (Exception $e) {
        error_log("Error searching medicines: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error searching medicines'];
    }
}

function addMedication($conn, $userId, $data) {
    try {
        $conn->beginTransaction();
        
        // Insert medication
        $stmt = $conn->prepare("
            INSERT INTO medications (
                user_id, name, generic_name, dosage, form, strength, 
                start_date, end_date, total_quantity, 
                remaining_quantity, instructions, notes, color, is_active, created_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW()
            )
        ");
        
        $stmt->execute([
            $userId,
            $data['name'],
            $data['generic_name'] ?? null,
            $data['dosage'],
            $data['form'],
            $data['strength'] ?? null,
            $data['start_date'],
            $data['end_date'] ?? null,
            $data['total_quantity'] ?? null,
            $data['remaining_quantity'] ?? null,
            $data['instructions'] ?? null,
            $data['notes'] ?? null,
            $data['color'] ?? '#6366F1'
        ]);
        
        $medicationId = $conn->lastInsertId();
        
        // Add schedules
        if (isset($data['schedule_times']) && is_array($data['schedule_times'])) {
            $scheduleStmt = $conn->prepare("
                INSERT INTO medication_schedules (
                    medication_id, time_of_day, dosage_amount, frequency, is_active, created_at
                ) VALUES (?, ?, ?, 'daily', 1, NOW())
            ");
            
            foreach ($data['schedule_times'] as $index => $time) {
                if (!empty($time) && isset($data['schedule_dosages'][$index]) && !empty($data['schedule_dosages'][$index])) {
                    $scheduleStmt->execute([
                        $medicationId,
                        $time,
                        $data['schedule_dosages'][$index]
                    ]);
                }
            }
        }
        $logStmt = $conn->prepare("
    INSERT INTO medication_logs (
        medication_id, schedule_id, user_id, scheduled_time, created_at, status
    ) VALUES (?, ?, ?, ?, NOW(),'pending')
");

// You’ll need to get the last inserted schedule ID per loop:
$scheduleId = $conn->lastInsertId(); // right after `$scheduleStmt->execute(...)`

$scheduledDateTime = $data['start_date'] . ' ' . $time; // Assumes time like "08:00:00"

$logStmt->execute([
    $medicationId,
    $scheduleId,
    $userId,
    $scheduledDateTime
]);

        $conn->commit();
        return ['success' => true, 'message' => 'Medication added successfully', 'medication_id' => $medicationId];
        
    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Error adding medication: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error adding medication'];
    }
}

function updateMedication($conn, $medicationId, $data) {
    try {
        $conn->beginTransaction();
        
        // Update medication
        $stmt = $conn->prepare("
            UPDATE medications SET 
                name = ?, generic_name = ?, dosage = ?, form = ?, strength = ?,
                start_date = ?, end_date = ?, total_quantity = ?,
                remaining_quantity = ?, instructions = ?, notes = ?, color = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['name'], 
            $data['generic_name'] ?? null, 
            $data['dosage'],
            $data['form'], 
            $data['strength'] ?? null,
            $data['start_date'], 
            $data['end_date'] ?? null,
            $data['total_quantity'] ?? null, 
            $data['remaining_quantity'] ?? null,
            $data['instructions'] ?? null, 
            $data['notes'] ?? null,
            $data['color'] ?? '#6366F1', 
            $medicationId
        ]);
        
        // Delete existing schedules
        $deleteStmt = $conn->prepare("DELETE FROM medication_schedules WHERE medication_id = ?");
        $deleteStmt->execute([$medicationId]);
        
        // Add new schedules
        if (isset($data['schedule_times']) && is_array($data['schedule_times'])) {
            $scheduleStmt = $conn->prepare("
                INSERT INTO medication_schedules (
                    medication_id, time_of_day, dosage_amount, frequency, is_active, created_at
                ) VALUES (?, ?, ?, 'daily', 1, NOW())
            ");
            
            foreach ($data['schedule_times'] as $index => $time) {
                if (!empty($time) && isset($data['schedule_dosages'][$index]) && !empty($data['schedule_dosages'][$index])) {
                    $scheduleStmt->execute([
                        $medicationId, $time, $data['schedule_dosages'][$index]
                    ]);
                }
            }
        }
        
        $conn->commit();
        return ['success' => true, 'message' => 'Medication updated successfully'];
        
    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Error updating medication: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error updating medication'];
    }
}

function deleteMedication($conn, $medicationId, $userId) {
    try {
        $conn->beginTransaction();
        
        // Delete medication completely
        $stmt = $conn->prepare("DELETE FROM medications WHERE id = ? AND user_id = ?");
        $stmt->execute([$medicationId, $userId]);
        
        // Delete schedules
        $scheduleStmt = $conn->prepare("DELETE FROM medication_schedules WHERE medication_id = ?");
        $scheduleStmt->execute([$medicationId]);
        
        // Delete logs
        $logStmt = $conn->prepare("DELETE FROM medication_logs WHERE medication_id = ?");
        $logStmt->execute([$medicationId]);
        
        $conn->commit();
        return ['success' => true, 'message' => 'Medication deleted successfully'];
        
    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Error deleting medication: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error deleting medication'];
    }
}

function getMedicationStats($conn, $userId) {
    $date = date("Y-m-d");
    try {
        // Active medications count (only those also marked for show)
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM medications 
            WHERE user_id = ? AND is_active = 1 AND is_active_for_show = 1
        ");
        $stmt->execute([$userId]);
        $activeMedications = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Today's total scheduled doses
       

$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM medication_logs ml
    JOIN medication_schedules ms ON ml.schedule_id = ms.id
    JOIN medications m ON ms.medication_id = m.id
    WHERE m.user_id = ? 
      AND m.is_active = 1 
      AND ms.is_active = 1 
      AND DATE(ml.scheduled_time) = ?
");
$stmt->execute([$userId, $date]);
$totalDosesToday = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        
        // Taken doses today
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM medication_logs ml
            JOIN medications m ON ml.medication_id = m.id
            WHERE m.user_id = ? AND DATE(ml.actual_time) = CURDATE() AND ml.status = 'taken'
        ");
        $stmt->execute([$userId]);
        $takenToday = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Calculate adherence rate (last 30 days)
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_scheduled,
                SUM(CASE WHEN ml.status = 'taken' THEN 1 ELSE 0 END) as total_taken
            FROM medication_logs ml
            JOIN medications m ON ml.medication_id = m.id
            WHERE m.user_id = ? AND ml.scheduled_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $stmt->execute([$userId]);
        $adherenceData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $adherenceRate = 100; // Default to 100% if no data
        if ($adherenceData['total_scheduled'] > 0) {
            $adherenceRate = round(($adherenceData['total_taken'] / $adherenceData['total_scheduled']) * 100);
        }
        
        return [
            'active_medications' => $activeMedications,
            'doses_today' => $totalDosesToday,
            'doses_taken_today' => $takenToday,
            'adherence_rate' => $adherenceRate
        ];
        
    } catch (Exception $e) {
        error_log("Error getting medication stats: " . $e->getMessage());
        return [
            'active_medications' => 0,
            'doses_today' => 0,
            'doses_taken_today' => 0,
            'adherence_rate' => 100
        ];
    }
}

function getUserMedications($conn, $userId) {
    try {
        $stmt = $conn->prepare("
            SELECT m.* 
            FROM medications m
            WHERE m.user_id = ? AND m.is_active = 1
            ORDER BY m.name ASC
        ");
        $stmt->execute([$userId]);
        $allMedications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $medications = [];

        foreach ($allMedications as $medication) {
            // Check if medication is taken AND dosage is 1
            $logCheckStmt = $conn->prepare("
                SELECT 1 
                FROM medication_logs 
                WHERE medication_id = ? AND user_id = ? AND status = 'taken' 
                LIMIT 1
                ");
            $logCheckStmt->execute([$medication['id'], $userId]);
            $isTaken = $logCheckStmt->fetchColumn();    

            if ($isTaken == 1) {
                if($medication['remaining_quantity'] == 0){
                // Skip this medication
                continue;
            } 
            }

            // Get schedules
            $scheduleStmt = $conn->prepare("
                SELECT id, time_of_day, dosage_amount 
                FROM medication_schedules 
                WHERE medication_id = ? AND is_active = 1 
                ORDER BY time_of_day ASC
            ");
            $scheduleStmt->execute([$medication['id']]);
            $medication['schedules'] = $scheduleStmt->fetchAll(PDO::FETCH_ASSOC);

            $medications[] = $medication;
        }

        return $medications;

    } catch (Exception $e) {
        error_log("Error getting user medications: " . $e->getMessage());
        return [];
    }
}


function getTodaySchedule($conn, $userId) {
    $today = date('Y-m-d');
    try {
        $stmt = $conn->prepare("
           SELECT 
        m.name AS medication_name, 
        m.color, 
        m.form, 
        ms.time_of_day, 
        ms.dosage_amount, 
        ms.id AS schedule_id,
        m.id AS medication_id,
        COALESCE(ml.status, 'pending') AS status,
        ml.actual_time
    FROM medications m
    JOIN medication_schedules ms ON m.id = ms.medication_id
    LEFT JOIN medication_logs ml ON (
        ms.id = ml.schedule_id 
        AND DATE(ml.scheduled_time) = ?
    )
    WHERE m.user_id = ? 
      AND m.is_active = 1 
      AND ms.is_active = 1
      AND EXISTS (
        SELECT 1 FROM medication_logs ml2
        WHERE ml2.schedule_id = ms.id 
          AND DATE(ml2.scheduled_time) = ?
      )
    ORDER BY ms.time_of_day ASC
        ");
        
        $stmt->execute([$today, $userId, $today]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error getting today's schedule: " . $e->getMessage());
        return [];
    }
}


function getMedicationsNeedingRefill($conn, $userId) {
    try {
        $stmt = $conn->prepare("
            SELECT * FROM medications 
            WHERE user_id = ? AND is_active = 1 AND is_active_for_show = 1
            AND remaining_quantity IS NOT NULL 
            AND remaining_quantity <= 5
            ORDER BY remaining_quantity ASC
        ");
        
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error getting medications needing refill: " . $e->getMessage());
        return [];
    }
}

function getRecentLogs($conn, $userId, $days = 30) {
    try {
        $stmt = $conn->prepare("
            SELECT 
                ml.*, 
                m.name as medication_name, 
                ms.time_of_day,
                ml.scheduled_time,
                ml.actual_time,
                ml.status
            FROM medication_logs ml
            JOIN medications m ON ml.medication_id = m.id
            LEFT JOIN medication_schedules ms ON ml.schedule_id = ms.id
            WHERE m.user_id = ? AND ml.scheduled_time >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ORDER BY ml.scheduled_time DESC
            LIMIT 50
        ");
        
        $stmt->execute([$userId, $days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error getting recent logs: " . $e->getMessage());
        return [];
    }
}

function logDose($conn, $data, $userId) {
    try {
        $conn->beginTransaction();
        
        $scheduleId = $data['schedule_id'];
        $medicationId = $data['medication_id'];
        $status = $data['status'];
        $actualTime = $data['actual_time'] ?? date('Y-m-d H:i:s');
        
        // Get scheduled time for today
        $scheduleStmt = $conn->prepare("
            SELECT time_of_day, dosage_amount 
            FROM medication_schedules 
            WHERE id = ?
        ");
        $scheduleStmt->execute([$scheduleId]);
        $schedule = $scheduleStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$schedule) {
            throw new Exception("Schedule not found");
        }
        
        $scheduledTime = date('Y-m-d') . ' ' . $schedule['time_of_day'];
        
        // Check if log already exists for today
        $checkStmt = $conn->prepare("
            SELECT id FROM medication_logs 
            WHERE schedule_id = ? AND DATE(scheduled_time) = CURDATE()
        ");
        $checkStmt->execute([$scheduleId]);
        $existingLog = $checkStmt->fetch();
        
        if ($existingLog) {
            // Update existing log
            $updateStmt = $conn->prepare("
                UPDATE medication_logs 
                SET status = ?, actual_time = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([$status, $actualTime, $existingLog['id']]);
        } else {
            // Create new log
            $insertStmt = $conn->prepare("
                INSERT INTO medication_logs (
                    medication_id, schedule_id, user_id, scheduled_time, 
                    actual_time, status, dosage_taken, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $insertStmt->execute([
                $medicationId, $scheduleId, $userId, $scheduledTime,
                $actualTime, $status, $schedule['dosage_amount']
            ]);
        }
        
        // Update remaining quantity if taken
        if ($status === 'taken') {
            $updateQtyStmt = $conn->prepare("
                UPDATE medications 
                SET remaining_quantity = GREATEST(0, COALESCE(remaining_quantity, 0) - 1),
                    updated_at = NOW(), is_active_for_show = 0
                WHERE id = ? AND remaining_quantity IS NOT NULL
            ");
            $updateQtyStmt->execute([$medicationId]);
        }
        
        $conn->commit();
        return ['success' => true, 'message' => 'Dose logged successfully'];
        
    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Error logging dose: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error logging dose: ' . $e->getMessage()];
    }
}

// function snoozeReminder($conn, $reminderId, $minutes) {
//     try {
//         $stmt = $conn->prepare("
//             UPDATE medication_logs 
//             SET status = 'snoozed', updated_at = NOW()
//             WHERE schedule_id = ? AND DATE(scheduled_time) = CURDATE()
//         ");
//         $stmt->execute([$reminderId]);
        
//         return ['success' => true, 'message' => "Reminder snoozed for {$minutes} minutes"];
        
//     } catch (Exception $e) {
//         error_log("Error snoozing reminder: " . $e->getMessage());
//         return ['success' => false, 'message' => 'Error snoozing reminder'];
//     }
// }
function snoozeReminder($conn,$data,$minutes,$userId) {
    try {
        $conn->beginTransaction();

        $reminderId = $data['reminder_id'];
        $medicationId  = $data['medication_id'];    // Medication ID;          // User ID
        $minutes       = $data['minutes'];          // Snooze duration
            
        // Fetch schedule details
        $scheduleStmt = $conn->prepare("
            SELECT time_of_day, dosage_amount 
            FROM medication_schedules 
            WHERE id = ?
        ");
        $scheduleStmt->execute([$reminderId]);
        $schedule = $scheduleStmt->fetch(PDO::FETCH_ASSOC);
            if (!$schedule) {
            throw new Exception("Schedule not found");
        }
        
       $Stmt = $conn->prepare("
            UPDATE medication_schedules 
            SET time_of_day = ADDTIME(time_of_day, SEC_TO_TIME(? * 60))
            WHERE id = ?
        ");
        $Stmt->execute([$minutes, $reminderId]);

        $dosageAmount = $schedule['dosage_amount'];
        $scheduledTime = date('Y-m-d') . ' ' . $schedule['time_of_day'];

        // 1. Mark the current log as snoozed
        $updateStmt = $conn->prepare("
            UPDATE medication_logs 
            SET status = 'snoozed', updated_at = NOW()
            WHERE schedule_id = ? AND DATE(scheduled_time) = CURDATE()
        ");
        $updateStmt->execute([$reminderId]);

        // 2. Insert a new pending log (snoozed to $minutes later)
        // $newTime = date('Y-m-d H:i:s', strtotime("+{$minutes} minutes"));

        // $insertStmt = $conn->prepare("
        //     INSERT INTO medication_logs (
        //         medication_id, schedule_id, user_id, scheduled_time, 
        //         actual_time, status, dosage_taken, created_at
        //     ) VALUES (?, ?, ?, ?, NULL, 'pending', ?, NOW())
        // ");
        // $insertStmt->execute([
        //     $medicationId,
        //     $reminderId,
        //     $userId,
        //     $newTime,
        //     $dosageAmount
        // ]);

         $conn->commit();
        return ['success' => true, 'message' => "Reminder snoozed for {$minutes} minutes"];

    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Error snoozing reminder: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error snoozing reminder: ' . $e->getMessage()];
    }
}

function getMedicationById($conn, $medicationId, $userId) {
    try {
        $stmt = $conn->prepare("
            SELECT * FROM medications 
            WHERE id = ? AND user_id = ? AND is_active = 1
        ");
        $stmt->execute([$medicationId, $userId]);
        $medication = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($medication) {
            // Get schedules
            $scheduleStmt = $conn->prepare("
                SELECT id, time_of_day, dosage_amount 
                FROM medication_schedules 
                WHERE medication_id = ? AND is_active = 1 
                ORDER BY time_of_day ASC
            ");
            $scheduleStmt->execute([$medicationId]);
            $schedules = $scheduleStmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true, 
                'medication' => $medication,
                'schedules' => $schedules
            ];
        }
        
        return ['success' => false, 'message' => 'Medication not found'];
        
    } catch (Exception $e) {
        error_log("Error getting medication: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error getting medication'];
    }
}

function updateUserPreferences($conn, $userId, $data) {
    try {
        $stmt = $conn->prepare("
            INSERT INTO user_medication_preferences (
                user_id, whatsapp_number, enable_whatsapp_reminders, updated_at
            ) VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                whatsapp_number = VALUES(whatsapp_number),
                enable_whatsapp_reminders = VALUES(enable_whatsapp_reminders),
                updated_at = NOW()
        ");
        
        $stmt->execute([
            $userId,
            $data['whatsapp_number'] ?? null,
            isset($data['enable_whatsapp_reminders']) ? 1 : 0
        ]);
        
        return ['success' => true, 'message' => 'Preferences updated successfully'];
        
    } catch (Exception $e) {
        error_log("Error updating preferences: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error updating preferences'];
    }
}

function getMedicationHistory($conn, $medicationId, $userId) {
    try {
        $stmt = $conn->prepare("
            SELECT ml.*, ms.time_of_day
            FROM medication_logs ml
            LEFT JOIN medication_schedules ms ON ml.schedule_id = ms.id
            JOIN medications m ON ml.medication_id = m.id
            WHERE ml.medication_id = ? AND m.user_id = ?
            ORDER BY ml.scheduled_time DESC
            LIMIT 100
        ");
        
        $stmt->execute([$medicationId, $userId]);
        return ['success' => true, 'history' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        
    } catch (Exception $e) {
        error_log("Error getting medication history: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error getting history'];
    }
}

function getRefillStatus($conn, $userId) {
    try {
        return getMedicationsNeedingRefill($conn, $userId);
        
    } catch (Exception $e) {
        error_log("Error getting refill status: " . $e->getMessage());
        return [];
    }
}

function updateRefillStatus($conn, $medicationId, $quantity, $userId) {
    try {
        $stmt = $conn->prepare("
            UPDATE medications 
            SET remaining_quantity = ?, updated_at = NOW()
            WHERE id = ? AND user_id = ?
        ");
        
        $stmt->execute([$quantity, $medicationId, $userId]);
        
        return ['success' => true, 'message' => 'Refill updated successfully'];
        
    } catch (Exception $e) {
        error_log("Error updating refill: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error updating refill'];
    }
}

function getAdherenceData($conn, $userId, $days = 30) {
    try {
        $stmt = $conn->prepare("
            SELECT 
                DATE(ml.scheduled_time) as date,
                COUNT(*) as total_doses,
                SUM(CASE WHEN ml.status = 'taken' THEN 1 ELSE 0 END) as taken_doses,
                ROUND((SUM(CASE WHEN ml.status = 'taken' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as adherence_rate
            FROM medication_logs ml
            JOIN medications m ON ml.medication_id = m.id
            WHERE m.user_id = ? AND ml.scheduled_time >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(ml.scheduled_time)
            ORDER BY date DESC
        ");
        
        $stmt->execute([$userId, $days]);
        return ['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
        
    } catch (Exception $e) {
        error_log("Error getting adherence data: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error getting adherence data'];
    }
}
?>
