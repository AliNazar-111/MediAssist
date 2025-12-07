-- Add sample meals with day numbers
INSERT INTO diet_plan_meals (plan_id, day_number, name, description, meal_type, time, calories, protein, carbs, fat) VALUES
-- Day 1 meals for DASH diet (plan_id = 5)
(5, 1, 'Oatmeal with Berries', 'Whole grain oatmeal topped with fresh berries and a drizzle of honey', 'breakfast', '7:30 AM', 320, 12, 45, 8),
(5, 1, 'Grilled Chicken Salad', 'Mixed greens with grilled chicken, cherry tomatoes, cucumber, and olive oil dressing', 'lunch', '12:30 PM', 380, 35, 15, 18),
(5, 1, 'Baked Salmon with Vegetables', 'Oven-baked salmon fillet with steamed broccoli and sweet potato', 'dinner', '7:00 PM', 420, 30, 25, 22),
(5, 1, 'Greek Yogurt with Nuts', 'Plain Greek yogurt with a handful of mixed nuts', 'snack_afternoon', '4:00 PM', 180, 15, 8, 10),

-- Day 2 meals for DASH diet
(5, 2, 'Vegetable Omelette', 'Two-egg omelette with spinach, bell peppers, and a sprinkle of cheese', 'breakfast', '7:30 AM', 300, 20, 8, 22),
(5, 2, 'Quinoa Bowl', 'Quinoa with roasted vegetables, chickpeas, and tahini dressing', 'lunch', '12:30 PM', 410, 18, 50, 15),
(5, 2, 'Turkey Stir-Fry', 'Lean ground turkey stir-fried with mixed vegetables and brown rice', 'dinner', '7:00 PM', 390, 28, 35, 16),
(5, 2, 'Apple with Peanut Butter', 'Apple slices with a tablespoon of natural peanut butter', 'snack_morning', '10:30 AM', 200, 5, 25, 10),

-- Day 1 meals for Mediterranean diet (plan_id = 1)
(1, 1, 'Greek Yogurt with Honey', 'Greek yogurt topped with honey, walnuts, and fresh berries', 'breakfast', '7:30 AM', 320, 15, 30, 16),
(1, 1, 'Mediterranean Salad', 'Fresh salad with tomatoes, cucumbers, olives, feta cheese, and olive oil dressing', 'lunch', '12:30 PM', 350, 12, 15, 28),
(1, 1, 'Grilled Fish with Vegetables', 'Grilled white fish with roasted vegetables and a side of quinoa', 'dinner', '7:00 PM', 420, 35, 25, 18),
(1, 1, 'Hummus with Vegetable Sticks', 'Homemade hummus with carrot and cucumber sticks', 'snack_afternoon', '4:00 PM', 180, 6, 15, 10);
