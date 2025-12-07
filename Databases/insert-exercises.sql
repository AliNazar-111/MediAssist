-- Mediterranean Basics (id = 1) - Exercise plan
INSERT INTO `diet_plan_exercises` 
(`plan_id`, `day_number`, `name`, `type`, `duration`, `intensity`, `description`, `instructions`, `calories_burned`, `time`) 
VALUES
(1, 1, 'Morning Walk', 'Cardio', 30, 'Moderate', 'Brisk walking in the neighborhood or park', 'Maintain a brisk pace where you can still hold a conversation but feel slightly winded.', 150, '08:00:00'),
(1, 2, 'Swimming', 'Cardio', 45, 'Moderate', 'Leisurely swimming laps', 'Alternate between different strokes to work different muscle groups. Take short breaks as needed.', 300, '17:00:00'),
(1, 3, 'Yoga', 'Flexibility', 30, 'Low', 'Gentle yoga focusing on flexibility and balance', 'Focus on deep breathing and holding each pose for 30 seconds. Don\'t push beyond comfort.', 120, '07:30:00'),
(1, 4, 'Bodyweight Exercises', 'Strength', 20, 'Moderate', 'Push-ups, squats, and lunges circuit', 'Perform 3 sets of 10 reps for each exercise with 1-minute rest between sets.', 180, '18:00:00'),
(1, 5, 'Rest Day', 'Flexibility', 15, 'Low', 'Active recovery with light stretching', 'Gentle full-body stretching, holding each stretch for 30 seconds.', 50, '09:00:00'),
(1, 6, 'Cycling', 'Cardio', 40, 'Moderate', 'Moderate pace cycling on flat terrain', 'Maintain a steady pace around 12-15 mph on flat ground. Stay hydrated.', 250, '16:30:00'),
(1, 7, 'Pilates', 'Strength', 30, 'Moderate', 'Core-focused pilates routine', 'Focus on controlled movements and proper breathing. Quality over quantity.', 150, '08:00:00');

-- Low-Carb Essentials (id = 2) - Exercise plan
INSERT INTO `diet_plan_exercises` 
(`plan_id`, `day_number`, `name`, `type`, `duration`, `intensity`, `description`, `instructions`, `calories_burned`, `time`) 
VALUES
(2, 1, 'HIIT Workout', 'HIIT', 20, 'High', 'High-intensity interval training', 'Alternate 30 seconds of maximum effort with 30 seconds of rest for 20 minutes total.', 250, '07:00:00'),
(2, 2, 'Weight Training - Upper Body', 'Strength', 45, 'Moderate', 'Dumbbell exercises focusing on chest, back, and arms', 'Perform 3 sets of 12 reps for each exercise. Choose weights that challenge you by the last few reps.', 280, '18:00:00'),
(2, 3, 'Rest Day', 'Flexibility', 15, 'Low', 'Light stretching and mobility work', 'Focus on problem areas and hold each stretch for 45-60 seconds.', 50, '09:00:00'),
(2, 4, 'Weight Training - Lower Body', 'Strength', 45, 'Moderate', 'Squats, lunges, and leg press', 'Perform 3 sets of 12 reps for each exercise. Focus on proper form over heavy weights.', 300, '18:00:00'),
(2, 5, 'Cardio - Running', 'Cardio', 30, 'Moderate', 'Steady-state running at moderate pace', 'Maintain a pace where you can speak in short sentences but not sing.', 300, '07:30:00'),
(2, 6, 'Rest Day', 'Flexibility', 20, 'Low', 'Light walking and stretching', 'Walk for 10 minutes followed by 10 minutes of full-body stretching.', 80, '09:00:00'),
(2, 7, 'Full Body Circuit', 'HIIT', 40, 'High', 'Circuit training combining strength and cardio elements', 'Complete each exercise for 45 seconds with 15 seconds rest between exercises. Repeat circuit 3 times.', 350, '17:00:00');

-- DASH for Beginners (id = 5) - Exercise plan
INSERT INTO `diet_plan_exercises` 
(`plan_id`, `day_number`, `name`, `type`, `duration`, `intensity`, `description`, `instructions`, `calories_burned`, `time`) 
VALUES
(5, 1, 'Walking', 'Cardio', 30, 'Moderate', 'Brisk walking outdoors or on treadmill', 'Walk at a pace of about 3-3.5 mph. Swing arms naturally and maintain good posture.', 150, '08:00:00'),
(5, 2, 'Strength Training', 'Strength', 25, 'Moderate', 'Basic strength exercises with light weights', 'Use light dumbbells (2-5 lbs) for beginners. Perform 2 sets of 10 reps with 1-minute rest between sets.', 180, '17:00:00'),
(5, 3, 'Yoga', 'Flexibility', 30, 'Low', 'Gentle yoga focusing on breathing and stress reduction', 'Focus on deep breathing and relaxation. Hold each pose for 30-60 seconds.', 120, '07:30:00'),
(5, 4, 'Rest Day', 'Flexibility', 15, 'Low', 'Light stretching and relaxation', 'Gentle stretching focusing on major muscle groups. Practice deep breathing.', 50, '09:00:00'),
(5, 5, 'Swimming or Water Aerobics', 'Cardio', 40, 'Moderate', 'Low-impact water exercises', 'Move continuously in the water. Use water resistance to increase intensity if desired.', 250, '16:00:00'),
(5, 6, 'Cycling', 'Cardio', 30, 'Moderate', 'Stationary bike or outdoor cycling', 'Maintain a steady pace that elevates heart rate but still allows conversation.', 200, '17:30:00'),
(5, 7, 'Rest Day', 'Flexibility', 20, 'Low', 'Light walking and stretching', 'Walk for 10 minutes at an easy pace, then stretch major muscle groups for 10 minutes.', 80, '09:00:00');

-- Vegetarian Starter (id = 3) - Exercise plan
INSERT INTO `diet_plan_exercises` 
(`plan_id`, `day_number`, `name`, `type`, `duration`, `intensity`, `description`, `instructions`, `calories_burned`, `time`) 
VALUES
(3, 1, 'Yoga Flow', 'Flexibility', 40, 'Moderate', 'Flowing yoga sequence with sun salutations', 'Move through poses with your breath. Hold each pose for 3-5 breaths.', 180, '07:00:00'),
(3, 2, 'Walking', 'Cardio', 35, 'Moderate', 'Brisk walking in nature', 'Find a park or trail and maintain a steady, brisk pace.', 160, '18:00:00'),
(3, 3, 'Bodyweight Circuit', 'Strength', 25, 'Moderate', 'Circuit of squats, push-ups, and planks', 'Perform each exercise for 45 seconds with 15 seconds rest. Complete 3 rounds.', 200, '07:30:00'),
(3, 4, 'Rest Day', 'Flexibility', 15, 'Low', 'Gentle stretching', 'Focus on full-body flexibility with emphasis on hamstrings and back.', 50, '09:00:00'),
(3, 5, 'Cycling', 'Cardio', 30, 'Moderate', 'Leisurely bike ride', 'Enjoy a relaxed ride at a comfortable pace that slightly elevates heart rate.', 180, '17:00:00'),
(3, 6, 'Pilates', 'Strength', 30, 'Moderate', 'Mat pilates focusing on core strength', 'Focus on controlled movements and proper form. Engage your core throughout.', 150, '08:00:00'),
(3, 7, 'Hiking', 'Cardio', 60, 'Moderate', 'Nature hike on gentle terrain', 'Choose an easy to moderate trail and maintain a steady pace. Bring water.', 300, '10:00:00');

-- Vegan Foundations (id = 4) - Exercise plan
INSERT INTO `diet_plan_exercises` 
(`plan_id`, `day_number`, `name`, `type`, `duration`, `intensity`, `description`, `instructions`, `calories_burned`, `time`) 
VALUES
(4, 1, 'Morning Yoga', 'Flexibility', 30, 'Low', 'Gentle morning yoga routine', 'Focus on waking up the body with gentle stretches and deep breathing.', 120, '07:00:00'),
(4, 2, 'Strength Training', 'Strength', 40, 'Moderate', 'Full body strength workout with resistance bands', 'Perform 3 sets of 12 reps for each exercise. Rest 60 seconds between sets.', 220, '18:00:00'),
(4, 3, 'Swimming', 'Cardio', 45, 'Moderate', 'Lap swimming at moderate pace', 'Alternate between different strokes. Take short breaks as needed.', 300, '16:30:00'),
(4, 4, 'Rest Day', 'Flexibility', 20, 'Low', 'Stretching and meditation', 'Combine gentle stretching with 10 minutes of mindfulness meditation.', 60, '09:00:00'),
(4, 5, 'HIIT Workout', 'HIIT', 25, 'High', 'High-intensity bodyweight intervals', 'Work hard for 40 seconds, rest for 20 seconds. Complete 10 rounds.', 280, '07:30:00'),
(4, 6, 'Walking', 'Cardio', 50, 'Moderate', 'Long walk in nature', 'Maintain a moderate pace and focus on enjoying nature.', 250, '17:00:00'),
(4, 7, 'Yoga Flow', 'Flexibility', 45, 'Moderate', 'Flowing yoga sequence', 'Focus on linking breath with movement. Hold challenging poses for 3-5 breaths.', 200, '09:00:00');

-- Keto Kickstart (id = 6) - Exercise plan
INSERT INTO `diet_plan_exercises` 
(`plan_id`, `day_number`, `name`, `type`, `duration`, `intensity`, `description`, `instructions`, `calories_burned`, `time`) 
VALUES
(6, 1, 'Weight Training', 'Strength', 45, 'High', 'Heavy weight training focusing on major muscle groups', 'Perform 4 sets of 8 reps with heavy weights. Rest 90 seconds between sets.', 350, '07:00:00'),
(6, 2, 'HIIT Cardio', 'HIIT', 20, 'High', 'Sprint intervals', 'Sprint for 30 seconds, walk for 90 seconds. Repeat 8 times.', 300, '18:00:00'),
(6, 3, 'Rest Day', 'Flexibility', 20, 'Low', 'Light stretching and foam rolling', 'Focus on recovery and mobility. Use foam roller on tight muscles.', 60, '09:00:00'),
(6, 4, 'Weight Training', 'Strength', 45, 'High', 'Upper body focus with heavy weights', 'Focus on chest, back, and arms. Perform 4 sets of 8 reps with heavy weights.', 350, '07:30:00'),
(6, 5, 'Steady State Cardio', 'Cardio', 30, 'Moderate', 'Moderate intensity cardio', 'Choose any cardio machine and maintain a steady, moderate pace.', 250, '18:00:00'),
(6, 6, 'Weight Training', 'Strength', 45, 'High', 'Lower body focus with heavy weights', 'Focus on legs and glutes. Perform 4 sets of 8 reps with heavy weights.', 350, '07:00:00'),
(6, 7, 'Active Recovery', 'Flexibility', 40, 'Low', 'Light walking and extensive stretching', 'Walk for 20 minutes followed by 20 minutes of thorough stretching.', 150, '10:00:00');

-- Gluten-Free Essentials (id = 7) - Exercise plan
INSERT INTO `diet_plan_exercises` 
(`plan_id`, `day_number`, `name`, `type`, `duration`, `intensity`, `description`, `instructions`, `calories_burned`, `time`) 
VALUES
(7, 1, 'Walking', 'Cardio', 40, 'Moderate', 'Brisk walking outdoors', 'Maintain a pace that slightly elevates your heart rate and breathing.', 180, '07:30:00'),
(7, 2, 'Bodyweight Exercises', 'Strength', 30, 'Moderate', 'Circuit of squats, lunges, push-ups, and planks', 'Perform each exercise for 45 seconds with 15 seconds rest. Complete 3 rounds.', 200, '18:00:00'),
(7, 3, 'Yoga', 'Flexibility', 45, 'Moderate', 'Vinyasa flow yoga', 'Focus on flowing movements linked with breath. Hold challenging poses for 3-5 breaths.', 200, '07:00:00'),
(7, 4, 'Rest Day', 'Flexibility', 15, 'Low', 'Light stretching', 'Gentle full-body stretching focusing on problem areas.', 50, '09:00:00'),
(7, 5, 'Swimming', 'Cardio', 40, 'Moderate', 'Lap swimming', 'Swim at a comfortable pace that elevates heart rate but allows you to continue for the full duration.', 300, '17:00:00'),
(7, 6, 'Resistance Band Workout', 'Strength', 35, 'Moderate', 'Full body resistance band training', 'Perform 3 sets of 12 reps for each exercise. Choose appropriate resistance level.', 220, '18:00:00'),
(7, 7, 'Hiking or Walking', 'Cardio', 60, 'Moderate', 'Longer duration low-impact cardio', 'Maintain a steady pace on varied terrain. Stay hydrated.', 300, '10:00:00');

-- Heart-Healthy Mediterranean (id = 8) - Exercise plan
INSERT INTO `diet_plan_exercises` 
(`plan_id`, `day_number`, `name`, `type`, `duration`, `intensity`, `description`, `instructions`, `calories_burned`, `time`) 
VALUES
(8, 1, 'Brisk Walking', 'Cardio', 45, 'Moderate', 'Faster-paced walking', 'Walk at a pace of about 3.5-4 mph. Swing arms naturally and maintain good posture.', 200, '07:00:00'),
(8, 2, 'Strength Training', 'Strength', 40, 'Moderate', 'Full body strength workout with moderate weights', 'Perform 3 sets of 10-12 reps for each exercise. Choose weights that challenge you by the last few reps.', 250, '18:00:00'),
(8, 3, 'Swimming', 'Cardio', 40, 'Moderate', 'Lap swimming focusing on continuous movement', 'Swim at a steady pace, focusing on technique and breathing.', 300, '17:00:00'),
(8, 4, 'Yoga', 'Flexibility', 45, 'Moderate', 'Heart-opening yoga poses', 'Focus on chest-opening poses and deep breathing to improve circulation.', 180, '07:30:00'),
(8, 5, 'Cycling', 'Cardio', 45, 'Moderate', 'Steady cycling on varied terrain', 'Maintain a consistent effort level, increasing intensity slightly on hills.', 350, '18:00:00'),
(8, 6, 'Rest Day', 'Flexibility', 20, 'Low', 'Light walking and stretching', 'Walk for 10 minutes followed by 10 minutes of gentle stretching.', 80, '09:00:00'),
(8, 7, 'Interval Walking', 'Cardio', 40, 'Moderate', 'Alternating between brisk and moderate walking', 'Walk briskly for 3 minutes, then at a moderate pace for 2 minutes. Repeat for the duration.', 220, '07:00:00');

-- Diabetic-Friendly Low-Carb (id = 9) - Exercise plan
INSERT INTO `diet_plan_exercises` 
(`plan_id`, `day_number`, `name`, `type`, `duration`, `intensity`, `description`, `instructions`, `calories_burned`, `time`) 
VALUES
(9, 1, 'Walking', 'Cardio', 30, 'Moderate', 'Steady-paced walking', 'Walk at a consistent pace that elevates heart rate slightly but is comfortable to maintain.', 150, '07:30:00'),
(9, 2, 'Resistance Training', 'Strength', 35, 'Moderate', 'Full body strength workout with light weights', 'Perform 2-3 sets of 12-15 reps. Focus on controlled movements and proper form.', 200, '18:00:00'),
(9, 3, 'Gentle Yoga', 'Flexibility', 30, 'Low', 'Gentle stretching and balance poses', 'Focus on gentle movements and deep breathing. Avoid poses that cause dizziness.', 120, '07:00:00'),
(9, 4, 'Walking', 'Cardio', 35, 'Moderate', 'Walking with short faster intervals', 'Walk at a comfortable pace for 4 minutes, then slightly faster for 1 minute. Repeat.', 180, '17:30:00'),
(9, 5, 'Rest Day', 'Flexibility', 15, 'Low', 'Light stretching', 'Gentle full-body stretching focusing on major muscle groups.', 50, '09:00:00'),
(9, 6, 'Swimming or Water Walking', 'Cardio', 40, 'Moderate', 'Low-impact water exercise', 'Use water resistance for a gentle but effective workout. Monitor blood sugar before and after.', 250, '16:00:00'),
(9, 7, 'Light Circuit Training', 'Strength', 30, 'Moderate', 'Circuit of bodyweight and light resistance exercises', 'Perform each exercise for 45 seconds with 30 seconds rest. Complete 2 rounds.', 180, '09:00:00');
