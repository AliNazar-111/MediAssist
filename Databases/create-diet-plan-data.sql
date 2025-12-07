-- Create diet_plan_meals table if it doesn't exist
CREATE TABLE IF NOT EXISTS diet_plan_meals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_id INT NOT NULL,
    day_number INT NOT NULL,
    meal_type VARCHAR(50) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    time VARCHAR(50),
    calories INT,
    protein FLOAT,
    carbs FLOAT,
    fat FLOAT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES diet_plans(id) ON DELETE CASCADE
);

-- Create diet_plan_exercises table if it doesn't exist
CREATE TABLE IF NOT EXISTS diet_plan_exercises (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_id INT NOT NULL,
    day_number INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    type VARCHAR(50),
    duration INT,
    intensity VARCHAR(50),
    calories_burned INT,
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES diet_plans(id) ON DELETE CASCADE
);

-- Clear existing data (optional - comment out if you want to keep existing data)
DELETE FROM diet_plan_meals;
DELETE FROM diet_plan_exercises;

-- Insert sample meals for Mediterranean Basics (plan_id = 1)
INSERT INTO diet_plan_meals (diet_plan_id, day_number, meal_type, name, description, time, calories, protein, carbs, fat) VALUES
-- Day 1
(1, 1, 'breakfast', 'Greek Yogurt with Honey', 'Greek yogurt topped with honey, walnuts, and fresh berries', '7:30 AM', 320, 15, 30, 16),
(1, 1, 'lunch', 'Mediterranean Salad', 'Fresh salad with tomatoes, cucumbers, olives, feta cheese, and olive oil dressing', '12:30 PM', 350, 12, 15, 28),
(1, 1, 'dinner', 'Grilled Fish with Vegetables', 'Grilled white fish with roasted vegetables and a side of quinoa', '7:00 PM', 420, 35, 25, 18),
(1, 1, 'snack_afternoon', 'Hummus with Vegetable Sticks', 'Homemade hummus with carrot and cucumber sticks', '4:00 PM', 180, 6, 15, 10),

-- Day 2
(1, 2, 'breakfast', 'Whole Grain Toast with Avocado', 'Whole grain toast topped with mashed avocado, olive oil, and cherry tomatoes', '7:30 AM', 280, 8, 30, 15),
(1, 2, 'lunch', 'Lentil Soup', 'Hearty lentil soup with vegetables and herbs', '12:30 PM', 300, 18, 40, 5),
(1, 2, 'dinner', 'Chicken Souvlaki', 'Grilled chicken skewers with tzatziki sauce and a Greek salad', '7:00 PM', 450, 40, 20, 22),
(1, 2, 'snack_morning', 'Mixed Nuts and Olives', 'A small portion of mixed nuts and olives', '10:30 AM', 200, 6, 5, 18),

-- Day 3
(1, 3, 'breakfast', 'Mediterranean Omelette', 'Egg omelette with spinach, tomatoes, olives, and feta cheese', '7:30 AM', 350, 20, 5, 28),
(1, 3, 'lunch', 'Tuna and White Bean Salad', 'Tuna mixed with white beans, red onion, and olive oil on a bed of greens', '12:30 PM', 380, 30, 25, 18),
(1, 3, 'dinner', 'Eggplant Moussaka', 'Traditional Greek moussaka with layers of eggplant, potatoes, and ground lamb', '7:00 PM', 480, 25, 30, 30),
(1, 3, 'snack_evening', 'Greek Yogurt with Honey', 'Plain Greek yogurt with a drizzle of honey', '9:00 PM', 150, 12, 15, 5);

-- Insert sample meals for Low-Carb Essentials (plan_id = 2)
INSERT INTO diet_plan_meals (diet_plan_id, day_number, meal_type, name, description, time, calories, protein, carbs, fat) VALUES
-- Day 1
(2, 1, 'breakfast', 'Scrambled Eggs with Avocado', 'Fluffy scrambled eggs with diced avocado and cherry tomatoes', '7:30 AM', 350, 18, 5, 28),
(2, 1, 'lunch', 'Chicken Caesar Salad', 'Grilled chicken breast on romaine lettuce with Caesar dressing (no croutons)', '12:30 PM', 380, 30, 5, 25),
(2, 1, 'dinner', 'Steak with Buttered Vegetables', 'Grilled steak with butter-sautéed green vegetables', '7:00 PM', 450, 35, 8, 30),
(2, 1, 'snack_afternoon', 'Cheese and Nuts', 'A small portion of cheese with mixed nuts', '4:00 PM', 220, 10, 3, 20),

-- Day 2
(2, 2, 'breakfast', 'Chia Seed Pudding', 'Chia seeds soaked in almond milk with vanilla and cinnamon', '7:30 AM', 280, 10, 15, 20),
(2, 2, 'lunch', 'Tuna Salad Lettuce Wraps', 'Tuna salad wrapped in large lettuce leaves', '12:30 PM', 320, 28, 3, 22),
(2, 2, 'dinner', 'Baked Salmon with Asparagus', 'Oven-baked salmon fillet with roasted asparagus', '7:00 PM', 400, 32, 5, 28),
(2, 2, 'snack_morning', 'Celery with Almond Butter', 'Celery sticks with almond butter', '10:30 AM', 160, 6, 6, 14);

-- Insert sample meals for DASH for Beginners (plan_id = 5)
INSERT INTO diet_plan_meals (diet_plan_id, day_number, meal_type, name, description, time, calories, protein, carbs, fat) VALUES
-- Day 1
(5, 1, 'breakfast', 'Oatmeal with Berries', 'Whole grain oatmeal topped with fresh berries and a drizzle of honey', '7:30 AM', 320, 12, 45, 8),
(5, 1, 'lunch', 'Grilled Chicken Salad', 'Mixed greens with grilled chicken, cherry tomatoes, cucumber, and olive oil dressing', '12:30 PM', 380, 35, 15, 18),
(5, 1, 'dinner', 'Baked Salmon with Vegetables', 'Oven-baked salmon fillet with steamed broccoli and sweet potato', '7:00 PM', 420, 30, 25, 22),
(5, 1, 'snack_afternoon', 'Greek Yogurt with Nuts', 'Plain Greek yogurt with a handful of mixed nuts', '4:00 PM', 180, 15, 8, 10),

-- Day 2
(5, 2, 'breakfast', 'Vegetable Omelette', 'Two-egg omelette with spinach, bell peppers, and a sprinkle of cheese', '7:30 AM', 300, 20, 8, 22),
(5, 2, 'lunch', 'Quinoa Bowl', 'Quinoa with roasted vegetables, chickpeas, and tahini dressing', '12:30 PM', 410, 18, 50, 15),
(5, 2, 'dinner', 'Turkey Stir-Fry', 'Lean ground turkey stir-fried with mixed vegetables and brown rice', '7:00 PM', 390, 28, 35, 16),
(5, 2, 'snack_morning', 'Apple with Peanut Butter', 'Apple slices with a tablespoon of natural peanut butter', '10:30 AM', 200, 5, 25, 10),

-- Day 3
(5, 3, 'breakfast', 'Whole Grain Toast with Avocado', 'Whole grain toast topped with mashed avocado and a poached egg', '7:30 AM', 340, 15, 30, 18),
(5, 3, 'lunch', 'Lentil Soup with Salad', 'Hearty lentil soup with a side salad dressed with olive oil and vinegar', '12:30 PM', 350, 20, 45, 10),
(5, 3, 'dinner', 'Grilled Fish Tacos', 'Grilled white fish in corn tortillas with cabbage slaw and lime', '7:00 PM', 400, 30, 40, 15),
(5, 3, 'snack_evening', 'Mixed Berries with Yogurt', 'Assorted berries with a dollop of Greek yogurt', '9:00 PM', 120, 8, 15, 3);

-- Insert sample exercises for Mediterranean Basics (plan_id = 1)
INSERT INTO diet_plan_exercises (plan_id, day_number, name, description, type, duration, intensity, calories_burned, instructions) VALUES
-- Day 1
(1, 1, 'Morning Walk', 'Brisk walking at a moderate pace', 'cardio', 30, 'moderate', 150, 'Walk at a pace where you can still hold a conversation but feel slightly breathless'),
(1, 1, 'Evening Stretching', 'Full body stretching routine', 'flexibility', 15, 'light', 60, 'Hold each stretch for 20-30 seconds, focus on major muscle groups'),

-- Day 2
(1, 2, 'Swimming', 'Leisurely swimming', 'cardio', 40, 'moderate', 250, 'Swim at a comfortable pace, alternating between strokes'),
(1, 2, 'Yoga', 'Basic yoga flow', 'flexibility', 20, 'light', 100, 'Focus on breathing and holding poses for 5-10 breaths each'),

-- Day 3
(1, 3, 'Rest Day', 'Active recovery with light walking', 'recovery', 20, 'light', 80, 'Focus on relaxation and recovery');

-- Insert sample exercises for Low-Carb Essentials (plan_id = 2)
INSERT INTO diet_plan_exercises (plan_id, day_number, name, description, type, duration, intensity, calories_burned, instructions) VALUES
-- Day 1
(2, 1, 'HIIT Workout', 'High-intensity interval training', 'hiit', 25, 'high', 300, '30 seconds of intense exercise followed by 30 seconds of rest, repeat for 25 minutes'),
(2, 1, 'Core Strengthening', 'Focused core exercises', 'strength', 15, 'moderate', 120, '3 sets of planks, crunches, and leg raises'),

-- Day 2
(2, 2, 'Weight Training', 'Upper body resistance training', 'strength', 45, 'high', 350, 'Focus on chest, back, shoulders, and arms with 3 sets of 10-12 reps'),
(2, 2, 'Stretching', 'Upper body stretching routine', 'flexibility', 15, 'light', 60, 'Hold each stretch for 30 seconds, focusing on worked muscle groups');

-- Insert sample exercises for DASH for Beginners (plan_id = 5)
INSERT INTO diet_plan_exercises (plan_id, day_number, name, description, type, duration, intensity, calories_burned, instructions) VALUES
-- Day 1
(5, 1, 'Morning Walk', 'Brisk walking at a moderate pace', 'cardio', 30, 'moderate', 150, 'Walk at a pace where you can still hold a conversation but feel slightly breathless'),
(5, 1, 'Basic Stretching', 'Full body stretching routine', 'flexibility', 15, 'light', 60, 'Hold each stretch for 20-30 seconds, focus on major muscle groups'),

-- Day 2
(5, 2, 'Bodyweight Exercises', 'Circuit of squats, push-ups, and lunges', 'strength', 25, 'moderate', 180, '3 sets of 10 reps for each exercise, rest 60 seconds between sets'),

-- Day 3
(5, 3, 'Cycling', 'Stationary bike or outdoor cycling', 'cardio', 30, 'moderate', 200, 'Maintain a steady pace with occasional increases in resistance or speed'),
(5, 3, 'Yoga', 'Basic yoga flow focusing on balance and flexibility', 'flexibility', 20, 'light', 100, 'Move through poses slowly, holding each for 5-10 breaths');
