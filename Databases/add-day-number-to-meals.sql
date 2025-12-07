-- Add day_number column to diet_plan_meals table if it doesn't exist
ALTER TABLE diet_plan_meals 
ADD COLUMN IF NOT EXISTS day_number INT NOT NULL DEFAULT 1 AFTER diet_plan_id;

-- Update existing meals to have sequential day numbers
-- This assigns day 1 to the first 4 meals, day 2 to the next 4, etc.
SET @counter := 0;
SET @current_plan := 0;
SET @day := 0;

UPDATE diet_plan_meals m
JOIN (
    SELECT 
        id, 
        diet_plan_id,
        @day := IF(@current_plan = diet_plan_id, IF(@counter = 4, @day + 1, @day), 1) as day_num,
        @counter := IF(@current_plan = diet_plan_id, IF(@counter = 4, 1, @counter + 1), 1) as counter,
        @current_plan := diet_plan_id as plan_id
    FROM diet_plan_meals
    ORDER BY diet_plan_id, id
) AS subquery ON m.id = subquery.id
SET m.day_number = subquery.day_num;

-- Rename diet_plan_id column to plan_id to match the code
ALTER TABLE diet_plan_meals 
CHANGE COLUMN diet_plan_id plan_id INT NOT NULL;

-- Add time column if it doesn't exist
ALTER TABLE diet_plan_meals
ADD COLUMN IF NOT EXISTS time VARCHAR(50) DEFAULT NULL AFTER meal_type;

-- Update meals with default times based on meal type
UPDATE diet_plan_meals
SET time = CASE 
    WHEN meal_type = 'breakfast' THEN '8:00 AM'
    WHEN meal_type = 'lunch' THEN '12:30 PM'
    WHEN meal_type = 'dinner' THEN '7:00 PM'
    WHEN meal_type = 'snack_morning' THEN '10:30 AM'
    WHEN meal_type = 'snack_afternoon' THEN '4:00 PM'
    WHEN meal_type = 'snack_evening' THEN '9:00 PM'
    ELSE NULL
END
WHERE time IS NULL;
