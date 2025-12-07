-- Drop existing tables if they exist
DROP TABLE IF EXISTS medication_skips;
DROP TABLE IF EXISTS medication_logs;
DROP TABLE IF EXISTS medication_times;
DROP TABLE IF EXISTS medications;

-- Create enhanced medications table
CREATE TABLE medications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    dosage VARCHAR(100) NOT NULL,
    frequency VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    notes TEXT NULL,
    color VARCHAR(7) DEFAULT '#667eea',
    reminder_enabled BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create medication times table (for multiple doses per day)
CREATE TABLE medication_times (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    time TIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE
);

-- Create enhanced medication logs table
CREATE TABLE medication_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    time_id INT NOT NULL,
    user_id INT NOT NULL,
    taken_date DATE NOT NULL,
    taken_time TIME NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (time_id) REFERENCES medication_times(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_dose_log (medication_id, time_id, taken_date)
);

-- Create medication skips table
CREATE TABLE medication_skips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    time_id INT NOT NULL,
    user_id INT NOT NULL,
    skip_date DATE NOT NULL,
    reason VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (time_id) REFERENCES medication_times(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_dose_skip (medication_id, time_id, skip_date)
);

-- Create indexes for better performance
CREATE INDEX idx_medication_user ON medications(user_id);
CREATE INDEX idx_medication_times_med ON medication_times(medication_id);
CREATE INDEX idx_medication_logs_user_date ON medication_logs(user_id, taken_date);
CREATE INDEX idx_medication_skips_user_date ON medication_skips(user_id, skip_date);
