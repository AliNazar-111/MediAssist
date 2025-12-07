-- Table for diet plan restrictions
CREATE TABLE `diet_plan_restrictions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `diet_plan_id` int(11) NOT NULL,
  `restriction_name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `diet_plan_id` (`diet_plan_id`),
  CONSTRAINT `diet_plan_restrictions_ibfk_1` FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for diet plan goals
CREATE TABLE `diet_plan_goals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `diet_plan_id` int(11) NOT NULL,
  `goal_name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `diet_plan_id` (`diet_plan_id`),
  CONSTRAINT `diet_plan_goals_ibfk_1` FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for diet plan cuisines
CREATE TABLE `diet_plan_cuisines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `diet_plan_id` int(11) NOT NULL,
  `cuisine_name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `diet_plan_id` (`diet_plan_id`),
  CONSTRAINT `diet_plan_cuisines_ibfk_1` FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;