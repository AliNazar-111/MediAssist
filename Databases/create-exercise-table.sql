-- Create diet_plan_exercises table if it doesn't exist
CREATE TABLE IF NOT EXISTS diet_plan_exercises (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_id INT NOT NULL,
    day_number INT NOT NULL DEFAULT 1,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    type VARCHAR(50) DEFAULT 'cardio',
    duration INT DEFAULT 30,
    intensity VARCHAR(50) DEFAULT 'moderate',
    calories_burned INT,
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert sample exercises
INSERT INTO diet_plan_exercises (plan_id, day_number, name, description, type, duration, intensity, calories_burned, instructions) VALUES
-- Day 1 exercises for plan 1
(1, 1, 'Morning Walk', 'Brisk walking at a moderate pace', 'cardio', 30, 'moderate', 150, 'Walk at a pace where you can still hold a conversation but feel slightly breathless'),
(1, 1, 'Basic Stretching', 'Full body stretching routine', 'flexibility', 15, 'light', 60, 'Hold each stretch for 20-30 seconds, focus on major muscle groups'),

-- Day 2 exercises for plan 1
(1, 2, 'Bodyweight Exercises', 'Circuit of squats, push-ups, and lunges', 'strength', 25, 'moderate', 180, '3 sets of 10 reps for each exercise, rest 60 seconds between sets'),

-- Day 3 exercises for plan 1
(1, 3, 'Rest Day', 'Active recovery with light walking', 'recovery', 20, 'light', 80, 'Focus on relaxation and recovery'),

-- Day 1 exercises for plan 2
(2, 1, 'HIIT Workout', 'High-intensity interval training', 'hiit', 25, 'high', 300, '30 seconds of intense exercise followed by 30 seconds of rest, repeat for 25 minutes'),
(2, 1, 'Core Strengthening', 'Focused core exercises', 'strength', 15, 'moderate', 120, '3 sets of planks, crunches, and leg raises'),

-- Day 1 exercises for plan 5 (DASH diet)
(5, 1, 'Morning Walk', 'Brisk walking at a moderate pace', 'cardio', 30, 'moderate', 150, 'Walk at a pace where you can still hold a conversation but feel slightly breathless'),
(5, 1, 'Basic Stretching', 'Full body stretching routine', 'flexibility', 15, 'light', 60, 'Hold each stretch for 20-30 seconds, focus on major muscle groups'),

-- Day 2 exercises for plan 5
(5, 2, 'Bodyweight Exercises', 'Circuit of squats, push-ups, and lunges', 'strength', 25, 'moderate', 180, '3 sets of 10 reps for each exercise, rest 60 seconds between sets');
