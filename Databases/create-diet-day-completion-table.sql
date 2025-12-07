-- Create table to track day completion status
CREATE TABLE IF NOT EXISTS diet_day_completion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_diet_id INT NOT NULL,
    day_number INT NOT NULL,
    completed TINYINT(1) DEFAULT 0,
    completion_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_diet_id) REFERENCES user_diet_plans(id) ON DELETE CASCADE,
    UNIQUE KEY unique_day_completion (user_diet_id, day_number)
);
