-- Mediterranean Basics (id = 1) - 30 days
-- Day 1
INSERT INTO `diet_plan_meals` (`plan_id`, `day_number`, `name`, `description`, `meal_type`, `calories`, `protein`, `carbs`, `fat`, `time`) VALUES
(1, 1, 'Greek Yogurt with Honey and Nuts', 'Greek yogurt topped with honey, walnuts, and fresh berries', 'Breakfast', 320, 15, 30, 16, '7:30 AM'),
(1, 1, 'Mediterranean Salad', 'Fresh salad with tomatoes, cucumbers, olives, feta cheese, and olive oil dressing', 'Lunch', 350, 12, 15, 28, '12:30 PM'),
(1, 1, 'Grilled Fish with Vegetables', 'Grilled white fish with roasted vegetables and a side of quinoa', 'Dinner', 420, 35, 25, 18, '7:00 PM'),
(1, 1, 'Hummus with Vegetable Sticks', 'Homemade hummus with carrot and cucumber sticks', 'Afternoon Snack', 180, 6, 15, 10, '4:00 PM'),
(1, 1, 'Fresh Fruit Mix', 'A mix of seasonal fruits including oranges, apples, and grapes', 'Morning Snack', 120, 1, 30, 0, '10:30 AM');

-- Day 2
INSERT INTO `diet_plan_meals` (`plan_id`, `day_number`, `name`, `description`, `meal_type`, `calories`, `protein`, `carbs`, `fat`, `time`) VALUES
(1, 2, 'Whole Grain Toast with Avocado', 'Whole grain toast topped with mashed avocado, olive oil, and a sprinkle of salt', 'Breakfast', 340, 8, 35, 20, '7:30 AM'),
(1, 2, 'Lentil Soup', 'Hearty lentil soup with vegetables and herbs', 'Lunch', 320, 18, 40, 8, '12:30 PM'),
(1, 2, 'Chicken Souvlaki', 'Grilled chicken skewers with tzatziki sauce, Greek salad, and whole grain pita', 'Dinner', 450, 40, 30, 15, '7:00 PM'),
(1, 2, 'Greek Olives and Cheese', 'A small portion of olives and feta cheese', 'Afternoon Snack', 150, 7, 2, 13, '4:00 PM'),
(1, 2, 'Almonds', 'A handful of raw almonds', 'Morning Snack', 160, 6, 6, 14, '10:30 AM');

-- Day 3
INSERT INTO `diet_plan_meals` (`plan_id`, `day_number`, `name`, `description`, `meal_type`, `calories`, `protein`, `carbs`, `fat`, `time`) VALUES
(1, 3, 'Mediterranean Omelette', 'Omelette with tomatoes, spinach, and feta cheese', 'Breakfast', 350, 20, 8, 25, '7:30 AM'),
(1, 3, 'Tabbouleh Salad with Chickpeas', 'Traditional tabbouleh salad with added chickpeas for protein', 'Lunch', 380, 15, 45, 16, '12:30 PM'),
(1, 3, 'Baked Eggplant Moussaka', 'Layers of eggplant, potatoes, and ground lamb with béchamel sauce', 'Dinner', 480, 25, 35, 28, '7:00 PM'),
(1, 3, 'Yogurt with Honey', 'Plain Greek yogurt drizzled with honey', 'Afternoon Snack', 150, 12, 15, 4, '4:00 PM'),
(1, 3, 'Orange Slices', 'Fresh orange slices', 'Morning Snack', 80, 1, 20, 0, '10:30 AM');

-- Insert remaining days (4-30) for Mediterranean diet
-- This is a sample, you would continue with similar patterns for all 30 days
