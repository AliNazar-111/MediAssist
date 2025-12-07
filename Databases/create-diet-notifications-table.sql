-- Create diet plan exercises table
CREATE TABLE IF NOT EXISTS `diet_plan_exercises` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plan_id` int(11) NOT NULL,
  `day_number` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL,
  `duration` int(11) NOT NULL,
  `intensity` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `instructions` text,
  `calories_burned` int(11) DEFAULT NULL,
  `time` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `plan_id` (`plan_id`),
  CONSTRAINT `diet_plan_exercises_ibfk_1` FOREIGN KEY (`plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create user exercise tracking table
CREATE TABLE IF NOT EXISTS `user_exercise_tracking` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `user_diet_plan_id` int(11) NOT NULL,
  `exercise_id` int(11) NOT NULL,
  `day_number` int(11) NOT NULL,
  `completed_date` date NOT NULL,
  `completed_time` time NOT NULL,
  `duration` int(11) NOT NULL,
  `notes` text,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `user_diet_plan_id` (`user_diet_plan_id`),
  KEY `exercise_id` (`exercise_id`),
  CONSTRAINT `user_exercise_tracking_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_exercise_tracking_ibfk_2` FOREIGN KEY (`user_diet_plan_id`) REFERENCES `user_diet_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_exercise_tracking_ibfk_3` FOREIGN KEY (`exercise_id`) REFERENCES `diet_plan_exercises` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create user exercise notifications table
CREATE TABLE IF NOT EXISTS `user_exercise_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `exercise_id` int(11) NOT NULL,
  `notification_time` time NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `email_notification` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `exercise_id` (`exercise_id`),
  CONSTRAINT `user_exercise_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_exercise_notifications_ibfk_2` FOREIGN KEY (`exercise_id`) REFERENCES `diet_plan_exercises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample exercise data
INSERT INTO `diet_plan_exercises` (`plan_id`, `day_number`, `name`, `type`, `duration`, `intensity`, `description`, `instructions`, `calories_burned`, `time`) VALUES
(1, 1, 'Morning Walk', 'Cardio', 30, 'Low', 'A gentle morning walk to boost metabolism', 'Walk at a comfortable pace, preferably outdoors. Focus on deep breathing.', 150, '07:00 AM'),
(1, 2, 'Yoga Session', 'Flexibility', 20, 'Low', 'Gentle yoga poses to improve flexibility', 'Focus on stretching and breathing. Hold each pose for 30 seconds.', 100, '08:00 AM'),
(1, 3, 'Strength Training', 'Strength', 25, 'Moderate', 'Basic strength exercises using body weight', 'Perform 3 sets of 10 reps each: push-ups, squats, lunges, and planks.', 200, '06:00 PM'),
(2, 1, 'HIIT Workout', 'HIIT', 20, 'High', 'High-intensity interval training to burn fat', '30 seconds of intense exercise followed by 30 seconds of rest. Repeat 10 times.', 300, '06:30 AM'),
(2, 2, 'Swimming', 'Cardio', 45, 'Moderate', 'Swimming laps for full-body workout', 'Alternate between freestyle and breaststroke. Rest for 1 minute after every 5 laps.', 400, '05:00 PM'),
(2, 3, 'Pilates', 'Core', 30, 'Moderate', 'Core-strengthening Pilates exercises', 'Focus on controlled movements and proper form. Breathe deeply throughout.', 180, '07:00 AM'),
(3, 1, 'Cycling', 'Cardio', 40, 'Moderate', 'Stationary bike or outdoor cycling', 'Maintain a steady pace with occasional 2-minute sprints every 10 minutes.', 350, '06:00 PM'),
(3, 2, 'Weight Training', 'Strength', 50, 'High', 'Full body weight training session', 'Focus on major muscle groups. Use moderate weights with 12-15 reps per set.', 400, '04:00 PM'),
(3, 3, 'Stretching Routine', 'Flexibility', 15, 'Low', 'Full body stretching to improve recovery', 'Hold each stretch for 30-60 seconds. Focus on breathing and relaxation.', 80, '08:00 PM');
