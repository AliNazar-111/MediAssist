-- Complete Medicine Tracker Database Schema
-- This creates all necessary tables and sample data

-- Create medications table
CREATE TABLE IF NOT EXISTS medications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    generic_name VARCHAR(255),
    dosage VARCHAR(100) NOT NULL,
    form ENUM('tablet', 'capsule', 'liquid', 'injection', 'cream', 'drops', 'inhaler', 'patch', 'suppository', 'spray', 'gel', 'powder', 'other') NOT NULL DEFAULT 'tablet',
    strength VARCHAR(50),
    manufacturer VARCHAR(255),
    prescription_number VARCHAR(100),
    prescribing_doctor VARCHAR(255),
    pharmacy VARCHAR(255),
    start_date DATE NOT NULL,
    end_date DATE,
    total_quantity INT,
    remaining_quantity INT,
    refills_remaining INT DEFAULT 0,
    instructions TEXT,
    side_effects TEXT,
    notes TEXT,
    color VARCHAR(7) DEFAULT '#6366F1',
    image_url VARCHAR(500),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_medications (user_id, is_active),
    INDEX idx_medication_dates (start_date, end_date),
    INDEX idx_medication_name (name),
    INDEX idx_medication_active (is_active, user_id)
);

-- Create medication schedules table
CREATE TABLE IF NOT EXISTS medication_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    time_of_day TIME NOT NULL,
    dosage_amount VARCHAR(50) NOT NULL,
    frequency ENUM('daily', 'weekly', 'monthly', 'as_needed', 'custom') NOT NULL DEFAULT 'daily',
    frequency_value INT DEFAULT 1,
    days_of_week SET('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'),
    interval_hours INT,
    special_instructions TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    INDEX idx_schedule_medication (medication_id, is_active),
    INDEX idx_schedule_time (time_of_day),
    INDEX idx_schedule_active (is_active, medication_id)
);

-- Create medication logs table (for tracking actual doses taken)
CREATE TABLE IF NOT EXISTS medication_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    schedule_id INT,
    user_id INT NOT NULL,
    scheduled_time DATETIME NOT NULL,
    actual_time DATETIME,
    dosage_taken VARCHAR(50),
    status ENUM('taken', 'missed', 'skipped', 'delayed', 'snoozed') NOT NULL,
    notes TEXT,
    side_effects_experienced TEXT,
    effectiveness_rating TINYINT CHECK (effectiveness_rating >= 1 AND effectiveness_rating <= 5),
    quantity_before INT,
    quantity_after INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES medication_schedules(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_logs_user_date (user_id, scheduled_time),
    INDEX idx_logs_medication (medication_id, scheduled_time),
    INDEX idx_logs_status (status, scheduled_time),
    INDEX idx_logs_recent (user_id, created_at DESC)
);

-- Create medication reminders table
CREATE TABLE IF NOT EXISTS medication_reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    schedule_id INT NOT NULL,
    user_id INT NOT NULL,
    reminder_time DATETIME NOT NULL,
    reminder_type ENUM('upcoming', 'due', 'overdue', 'refill') NOT NULL DEFAULT 'due',
    is_sent BOOLEAN DEFAULT FALSE,
    is_acknowledged BOOLEAN DEFAULT FALSE,
    snooze_until DATETIME NULL,
    snooze_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES medication_schedules(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_reminders_user_time (user_id, reminder_time),
    INDEX idx_reminders_pending (is_sent, reminder_time),
    INDEX idx_reminders_type (reminder_type, reminder_time),
    INDEX idx_reminders_snooze (snooze_until, user_id)
);

-- Create medication interactions table
CREATE TABLE IF NOT EXISTS medication_interactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication1_id INT NOT NULL,
    medication2_id INT NOT NULL,
    interaction_type ENUM('major', 'moderate', 'minor', 'unknown') NOT NULL,
    description TEXT,
    severity_level TINYINT CHECK (severity_level >= 1 AND severity_level <= 5),
    recommendation TEXT,
    source VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medication1_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (medication2_id) REFERENCES medications(id) ON DELETE CASCADE,
    UNIQUE KEY unique_interaction (medication1_id, medication2_id),
    INDEX idx_interactions_meds (medication1_id, medication2_id)
);

-- Create medication refill alerts table
CREATE TABLE IF NOT EXISTS medication_refill_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    user_id INT NOT NULL,
    alert_threshold INT NOT NULL DEFAULT 7,
    alert_date DATE NOT NULL,
    is_sent BOOLEAN DEFAULT FALSE,
    is_acknowledged BOOLEAN DEFAULT FALSE,
    pharmacy_contacted BOOLEAN DEFAULT FALSE,
    refill_ordered BOOLEAN DEFAULT FALSE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_refill_alerts_user (user_id, alert_date),
    INDEX idx_refill_alerts_pending (is_sent, alert_date)
);

-- Create user medication preferences table
CREATE TABLE IF NOT EXISTS user_medication_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    reminder_advance_minutes INT DEFAULT 15,
    snooze_duration_minutes INT DEFAULT 10,
    max_snooze_count INT DEFAULT 3,
    enable_email_reminders BOOLEAN DEFAULT TRUE,
    enable_sms_reminders BOOLEAN DEFAULT FALSE,
    enable_push_notifications BOOLEAN DEFAULT TRUE,
    enable_whatsapp_reminders BOOLEAN DEFAULT FALSE,
    whatsapp_number VARCHAR(20),
    reminder_sound VARCHAR(100) DEFAULT 'default',
    quiet_hours_start TIME DEFAULT '22:00:00',
    quiet_hours_end TIME DEFAULT '07:00:00',
    timezone VARCHAR(50) DEFAULT 'UTC',
    language VARCHAR(10) DEFAULT 'en',
    theme_color VARCHAR(7) DEFAULT '#6366F1',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create medicine names database for autocomplete
CREATE TABLE IF NOT EXISTS medicine_names (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    generic_name VARCHAR(255),
    brand_names TEXT,
    category VARCHAR(100),
    form ENUM('tablet', 'capsule', 'liquid', 'injection', 'cream', 'drops', 'inhaler', 'patch', 'suppository', 'spray', 'gel', 'powder', 'other') NOT NULL DEFAULT 'tablet',
    common_strengths TEXT,
    description TEXT,
    side_effects TEXT,
    interactions TEXT,
    contraindications TEXT,
    pregnancy_category VARCHAR(10),
    controlled_substance BOOLEAN DEFAULT FALSE,
    prescription_required BOOLEAN DEFAULT TRUE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_medicine_name (name),
    INDEX idx_medicine_generic (generic_name),
    INDEX idx_medicine_category (category),
    INDEX idx_medicine_active (is_active),
    FULLTEXT idx_medicine_search (name, generic_name, brand_names)
);

-- Create WhatsApp messages log table
CREATE TABLE IF NOT EXISTS whatsapp_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    message_type ENUM('reminder', 'test', 'refill', 'adherence') NOT NULL,
    message_content TEXT NOT NULL,
    medication_id INT,
    status ENUM('pending', 'sent', 'delivered', 'failed') DEFAULT 'pending',
    sent_at DATETIME,
    delivered_at DATETIME,
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE SET NULL,
    INDEX idx_whatsapp_user (user_id, created_at DESC),
    INDEX idx_whatsapp_status (status, created_at),
    INDEX idx_whatsapp_phone (phone_number)
);

-- Insert default preferences for existing users
INSERT IGNORE INTO user_medication_preferences (user_id)
SELECT id FROM users WHERE id NOT IN (SELECT user_id FROM user_medication_preferences);

-- Insert comprehensive medicine names data
INSERT INTO medicine_names (name, generic_name, brand_names, category, form, common_strengths, description, side_effects, prescription_required) VALUES
-- Pain Relief & Anti-inflammatory
('Acetaminophen', 'Acetaminophen', 'Tylenol, Panadol, Excedrin', 'Analgesic', 'tablet', '325mg, 500mg, 650mg', 'Pain reliever and fever reducer', 'Nausea, stomach pain, loss of appetite', FALSE),
('Ibuprofen', 'Ibuprofen', 'Advil, Motrin, Nurofen', 'NSAID', 'tablet', '200mg, 400mg, 600mg, 800mg', 'Anti-inflammatory pain reliever', 'Stomach upset, heartburn, dizziness', FALSE),
('Aspirin', 'Acetylsalicylic Acid', 'Bayer, Bufferin, Ecotrin', 'NSAID', 'tablet', '81mg, 325mg, 500mg', 'Pain reliever, anti-inflammatory, blood thinner', 'Stomach irritation, bleeding risk', FALSE),
('Naproxen', 'Naproxen', 'Aleve, Naprosyn', 'NSAID', 'tablet', '220mg, 375mg, 500mg', 'Long-acting anti-inflammatory', 'Stomach upset, headache, drowsiness', FALSE),
('Diclofenac', 'Diclofenac', 'Voltaren, Cataflam', 'NSAID', 'tablet', '25mg, 50mg, 75mg', 'Anti-inflammatory for arthritis', 'Stomach pain, nausea, headache', TRUE),

-- Cardiovascular
('Lisinopril', 'Lisinopril', 'Prinivil, Zestril', 'ACE Inhibitor', 'tablet', '2.5mg, 5mg, 10mg, 20mg, 40mg', 'Blood pressure medication', 'Dry cough, dizziness, fatigue', TRUE),
('Amlodipine', 'Amlodipine', 'Norvasc', 'Calcium Channel Blocker', 'tablet', '2.5mg, 5mg, 10mg', 'Blood pressure and chest pain medication', 'Swelling, dizziness, flushing', TRUE),
('Metoprolol', 'Metoprolol', 'Lopressor, Toprol-XL', 'Beta Blocker', 'tablet', '25mg, 50mg, 100mg, 200mg', 'Heart and blood pressure medication', 'Fatigue, dizziness, depression', TRUE),
('Atorvastatin', 'Atorvastatin', 'Lipitor', 'Statin', 'tablet', '10mg, 20mg, 40mg, 80mg', 'Cholesterol-lowering medication', 'Muscle pain, liver problems', TRUE),
('Warfarin', 'Warfarin', 'Coumadin, Jantoven', 'Anticoagulant', 'tablet', '1mg, 2mg, 2.5mg, 3mg, 4mg, 5mg, 6mg, 7.5mg, 10mg', 'Blood thinner', 'Bleeding, bruising', TRUE),

-- Diabetes
('Metformin', 'Metformin', 'Glucophage, Fortamet', 'Antidiabetic', 'tablet', '500mg, 850mg, 1000mg', 'Type 2 diabetes medication', 'Nausea, diarrhea, stomach upset', TRUE),
('Glipizide', 'Glipizide', 'Glucotrol', 'Sulfonylurea', 'tablet', '2.5mg, 5mg, 10mg', 'Blood sugar lowering medication', 'Low blood sugar, weight gain', TRUE),
('Insulin Glargine', 'Insulin Glargine', 'Lantus, Basaglar', 'Long-acting Insulin', 'injection', '100 units/mL', 'Long-acting insulin for diabetes', 'Low blood sugar, injection site reactions', TRUE),

-- Antibiotics
('Amoxicillin', 'Amoxicillin', 'Amoxil, Trimox', 'Penicillin Antibiotic', 'capsule', '250mg, 500mg, 875mg', 'Bacterial infection treatment', 'Nausea, diarrhea, rash', TRUE),
('Azithromycin', 'Azithromycin', 'Zithromax, Z-Pak', 'Macrolide Antibiotic', 'tablet', '250mg, 500mg', 'Bacterial infection treatment', 'Nausea, diarrhea, stomach pain', TRUE),
('Ciprofloxacin', 'Ciprofloxacin', 'Cipro', 'Fluoroquinolone', 'tablet', '250mg, 500mg, 750mg', 'Broad-spectrum antibiotic', 'Nausea, diarrhea, tendon problems', TRUE),
('Doxycycline', 'Doxycycline', 'Vibramycin, Doryx', 'Tetracycline', 'capsule', '50mg, 100mg', 'Antibiotic for various infections', 'Nausea, sun sensitivity', TRUE),

-- Mental Health
('Sertraline', 'Sertraline', 'Zoloft', 'SSRI Antidepressant', 'tablet', '25mg, 50mg, 100mg', 'Depression and anxiety medication', 'Nausea, insomnia, sexual side effects', TRUE),
('Fluoxetine', 'Fluoxetine', 'Prozac', 'SSRI Antidepressant', 'capsule', '10mg, 20mg, 40mg', 'Depression and anxiety medication', 'Nausea, headache, insomnia', TRUE),
('Lorazepam', 'Lorazepam', 'Ativan', 'Benzodiazepine', 'tablet', '0.5mg, 1mg, 2mg', 'Anxiety medication', 'Drowsiness, dizziness, dependence risk', TRUE),
('Alprazolam', 'Alprazolam', 'Xanax', 'Benzodiazepine', 'tablet', '0.25mg, 0.5mg, 1mg, 2mg', 'Anxiety and panic disorder medication', 'Drowsiness, dependence risk', TRUE),

-- Respiratory
('Albuterol', 'Albuterol', 'ProAir, Ventolin', 'Bronchodilator', 'inhaler', '90mcg/spray', 'Asthma and COPD rescue inhaler', 'Tremor, nervousness, headache', TRUE),
('Montelukast', 'Montelukast', 'Singulair', 'Leukotriene Modifier', 'tablet', '4mg, 5mg, 10mg', 'Asthma and allergy medication', 'Headache, stomach pain, mood changes', TRUE),
('Fluticasone', 'Fluticasone', 'Flonase, Flovent', 'Corticosteroid', 'spray', '50mcg/spray', 'Nasal allergy medication', 'Nasal irritation, headache', FALSE),

-- Gastrointestinal
('Omeprazole', 'Omeprazole', 'Prilosec', 'Proton Pump Inhibitor', 'capsule', '10mg, 20mg, 40mg', 'Acid reflux and ulcer medication', 'Headache, nausea, diarrhea', FALSE),
('Ranitidine', 'Ranitidine', 'Zantac', 'H2 Blocker', 'tablet', '75mg, 150mg, 300mg', 'Heartburn and acid reducer', 'Headache, constipation', FALSE),
('Simethicone', 'Simethicone', 'Gas-X, Mylicon', 'Anti-foaming Agent', 'tablet', '40mg, 80mg, 125mg', 'Gas and bloating relief', 'Generally well tolerated', FALSE),

-- Allergy & Cold
('Loratadine', 'Loratadine', 'Claritin', 'Antihistamine', 'tablet', '10mg', 'Allergy medication', 'Headache, drowsiness, dry mouth', FALSE),
('Cetirizine', 'Cetirizine', 'Zyrtec', 'Antihistamine', 'tablet', '5mg, 10mg', 'Allergy medication', 'Drowsiness, dry mouth', FALSE),
('Diphenhydramine', 'Diphenhydramine', 'Benadryl', 'Antihistamine', 'capsule', '25mg, 50mg', 'Allergy and sleep aid', 'Drowsiness, dry mouth, blurred vision', FALSE),
('Pseudoephedrine', 'Pseudoephedrine', 'Sudafed', 'Decongestant', 'tablet', '30mg, 60mg', 'Nasal congestion relief', 'Nervousness, insomnia, increased heart rate', FALSE),

-- Vitamins & Supplements
('Vitamin D3', 'Cholecalciferol', 'Various brands', 'Vitamin', 'tablet', '400IU, 1000IU, 2000IU, 5000IU', 'Bone health and immune support', 'Generally well tolerated', FALSE),
('Vitamin B12', 'Cyanocobalamin', 'Various brands', 'Vitamin', 'tablet', '100mcg, 500mcg, 1000mcg', 'Energy and nerve function', 'Generally well tolerated', FALSE),
('Calcium Carbonate', 'Calcium Carbonate', 'Tums, Caltrate', 'Mineral Supplement', 'tablet', '200mg, 500mg, 600mg', 'Bone health and antacid', 'Constipation, gas', FALSE),
('Iron Sulfate', 'Ferrous Sulfate', 'Various brands', 'Iron Supplement', 'tablet', '18mg, 25mg, 65mg', 'Iron deficiency treatment', 'Constipation, stomach upset, dark stools', FALSE),

-- Thyroid
('Levothyroxine', 'Levothyroxine', 'Synthroid, Levoxyl', 'Thyroid Hormone', 'tablet', '25mcg, 50mcg, 75mcg, 100mcg, 125mcg, 150mcg', 'Hypothyroidism treatment', 'Heart palpitations, nervousness, insomnia', TRUE),

-- Sleep
('Melatonin', 'Melatonin', 'Various brands', 'Sleep Aid', 'tablet', '1mg, 3mg, 5mg, 10mg', 'Natural sleep aid', 'Drowsiness, headache, dizziness', FALSE),
('Zolpidem', 'Zolpidem', 'Ambien', 'Sleep Aid', 'tablet', '5mg, 10mg', 'Prescription sleep medication', 'Drowsiness, dizziness, memory problems', TRUE);

-- Create additional indexes for better performance
CREATE INDEX idx_medications_user_active ON medications(user_id, is_active, created_at DESC);
CREATE INDEX idx_schedules_medication_active ON medication_schedules(medication_id, is_active, time_of_day);
CREATE INDEX idx_logs_user_recent ON medication_logs(user_id, created_at DESC, status);
CREATE INDEX idx_reminders_user_pending ON medication_reminders(user_id, is_sent, reminder_time);
CREATE INDEX idx_medicine_names_search ON medicine_names(name, generic_name, is_active);

-- Create views for common queries
CREATE OR REPLACE VIEW v_user_medications_with_schedules AS
SELECT 
    m.*,
    GROUP_CONCAT(
        CONCAT(ms.time_of_day, '|', ms.dosage_amount, '|', ms.id) 
        ORDER BY ms.time_of_day SEPARATOR ','
    ) as schedules
FROM medications m
LEFT JOIN medication_schedules ms ON m.id = ms.medication_id AND ms.is_active = 1
WHERE m.is_active = 1
GROUP BY m.id;

CREATE OR REPLACE VIEW v_today_medication_schedule AS
SELECT 
    m.id as medication_id,
    m.user_id,
    m.name as medication_name,
    m.color,
    ms.id as schedule_id,
    ms.time_of_day,
    ms.dosage_amount,
    CASE 
        WHEN ml.id IS NOT NULL THEN ml.status
        ELSE 'pending'
    END as status,
    ml.actual_time,
    ml.notes
FROM medications m
JOIN medication_schedules ms ON m.id = ms.medication_id
LEFT JOIN medication_logs ml ON ms.id = ml.schedule_id 
    AND DATE(ml.scheduled_time) = CURDATE()
WHERE m.is_active = 1 AND ms.is_active = 1
ORDER BY ms.time_of_day;

-- Create stored procedures for common operations
DELIMITER //

CREATE PROCEDURE GetUserMedicationStats(IN p_user_id INT)
BEGIN
    SELECT 
        (SELECT COUNT(*) FROM medications WHERE user_id = p_user_id AND is_active = 1) as active_medications,
        (SELECT COUNT(*) FROM medication_logs WHERE user_id = p_user_id AND DATE(scheduled_time) = CURDATE()) as doses_today,
        (SELECT COUNT(*) FROM medication_logs WHERE user_id = p_user_id AND DATE(scheduled_time) = CURDATE() AND status = 'taken') as doses_taken_today,
        (SELECT 
            CASE 
                WHEN COUNT(*) = 0 THEN 100
                ELSE ROUND((SUM(CASE WHEN status = 'taken' THEN 1 ELSE 0 END) * 100.0) / COUNT(*), 1)
            END
         FROM medication_logs 
         WHERE user_id = p_user_id 
         AND scheduled_time >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ) as adherence_rate_30_days;
END //

CREATE PROCEDURE MarkDoseAsTaken(
    IN p_medication_id INT,
    IN p_schedule_id INT,
    IN p_user_id INT,
    IN p_scheduled_time DATETIME,
    IN p_dosage_taken VARCHAR(50),
    IN p_notes TEXT
)
BEGIN
    DECLARE v_remaining_quantity INT;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    
    -- Get current remaining quantity
    SELECT remaining_quantity INTO v_remaining_quantity
    FROM medications 
    WHERE id = p_medication_id;
    
    -- Insert log entry
    INSERT INTO medication_logs (
        medication_id, schedule_id, user_id, scheduled_time, 
        actual_time, dosage_taken, status, notes, 
        quantity_before, quantity_after
    ) VALUES (
        p_medication_id, p_schedule_id, p_user_id, p_scheduled_time,
        NOW(), p_dosage_taken, 'taken', p_notes,
        v_remaining_quantity, GREATEST(0, v_remaining_quantity - 1)
    );
    
    -- Update medication quantity
    UPDATE medications 
    SET remaining_quantity = GREATEST(0, remaining_quantity - 1),
        updated_at = NOW()
    WHERE id = p_medication_id;
    
    COMMIT;
END //

DELIMITER ;

-- Insert sample data for testing (optional)
-- You can uncomment this section if you want sample data

/*
-- Sample user (assuming user ID 1 exists)
INSERT IGNORE INTO medications (user_id, name, generic_name, dosage, form, strength, start_date, total_quantity, remaining_quantity, instructions, color) VALUES
(1, 'Lisinopril', 'Lisinopril', '10mg', 'tablet', '10mg', CURDATE(), 30, 25, 'Take once daily in the morning', '#6366F1'),
(1, 'Metformin', 'Metformin', '500mg', 'tablet', '500mg', CURDATE(), 60, 45, 'Take twice daily with meals', '#10B981'),
(1, 'Vitamin D3', 'Cholecalciferol', '1000IU', 'tablet', '1000IU', CURDATE(), 90, 80, 'Take once daily', '#F59E0B');

-- Sample schedules
INSERT IGNORE INTO medication_schedules (medication_id, time_of_day, dosage_amount, frequency) VALUES
(1, '08:00:00', '1 tablet', 'daily'),
(2, '08:00:00', '1 tablet', 'daily'),
(2, '18:00:00', '1 tablet', 'daily'),
(3, '08:00:00', '1 tablet', 'daily');
*/

-- Final optimization
ANALYZE TABLE medications, medication_schedules, medication_logs, medication_reminders, medicine_names;
