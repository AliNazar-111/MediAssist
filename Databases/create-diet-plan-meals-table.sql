-- Create diet_plan_meals table with day_number column
CREATE TABLE IF NOT EXISTS `diet_plan_meals` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `diet_plan_id` INT NOT NULL,
  `day_number` INT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `meal_type` ENUM('Breakfast', 'Lunch', 'Dinner', 'Morning Snack', 'Afternoon Snack', 'Evening Snack') NOT NULL,
  `calories` INT,
  `protein` FLOAT,
  `carbs` FLOAT,
  `fat` FLOAT,
  `time` VARCHAR(20),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans`(`id`) ON DELETE CASCADE
);

-- Create index for faster queries
CREATE INDEX `idx_diet_plan_day` ON `diet_plan_meals` (`diet_plan_id`, `day_number`);
