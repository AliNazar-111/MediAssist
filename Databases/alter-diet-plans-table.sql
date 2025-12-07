-- Add new columns to diet_plans table
ALTER TABLE `diet_plans` 
ADD COLUMN `meals_per_day` INT DEFAULT 3 AFTER `duration`,
ADD COLUMN `average_calories` INT DEFAULT 2000 AFTER `meals_per_day`,
ADD COLUMN `exercise_required` ENUM('Yes', 'No') DEFAULT 'No' AFTER `average_calories`;

-- Update the values for each diet plan
UPDATE `diet_plans` SET 
`meals_per_day` = 5, 
`average_calories` = 1800, 
`exercise_required` = 'Yes' 
WHERE `id` = 1; -- Mediterranean Basics

UPDATE `diet_plans` SET 
`meals_per_day` = 4, 
`average_calories` = 1600, 
`exercise_required` = 'Yes' 
WHERE `id` = 2; -- Low-Carb Essentials

UPDATE `diet_plans` SET 
`meals_per_day` = 4, 
`average_calories` = 1900, 
`exercise_required` = 'No' 
WHERE `id` = 3; -- Vegetarian Starter

UPDATE `diet_plans` SET 
`meals_per_day` = 5, 
`average_calories` = 1700, 
`exercise_required` = 'Yes' 
WHERE `id` = 4; -- Vegan Foundations

UPDATE `diet_plans` SET 
`meals_per_day` = 3, 
`average_calories` = 1800, 
`exercise_required` = 'Yes' 
WHERE `id` = 5; -- DASH for Beginners

UPDATE `diet_plans` SET 
`meals_per_day` = 5, 
`average_calories` = 1500, 
`exercise_required` = 'Yes' 
WHERE `id` = 6; -- Keto Kickstart

UPDATE `diet_plans` SET 
`meals_per_day` = 4, 
`average_calories` = 1900, 
`exercise_required` = 'No' 
WHERE `id` = 7; -- Gluten-Free Essentials

UPDATE `diet_plans` SET 
`meals_per_day` = 5, 
`average_calories` = 1700, 
`exercise_required` = 'Yes' 
WHERE `id` = 8; -- Heart-Healthy Mediterranean

UPDATE `diet_plans` SET 
`meals_per_day` = 6, 
`average_calories` = 1600, 
`exercise_required` = 'Yes' 
WHERE `id` = 9; -- Diabetic-Friendly Low-Carb
