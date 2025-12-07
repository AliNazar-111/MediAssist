-- Create diet_plan_exercises table
CREATE TABLE IF NOT EXISTS `diet_plan_exercises` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `diet_plan_id` INT NOT NULL,
  `day_number` INT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `duration` INT COMMENT 'Duration in minutes',
  `intensity` ENUM('Low', 'Moderate', 'High') DEFAULT 'Moderate',
  `calories_burned` INT,
  `exercise_type` ENUM('Cardio', 'Strength', 'Flexibility', 'Balance', 'HIIT') NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans`(`id`) ON DELETE CASCADE
);

-- Create index for faster queries
CREATE INDEX `idx_diet_plan_exercise_day` ON `diet_plan_exercises` (`diet_plan_id`, `day_number`);
