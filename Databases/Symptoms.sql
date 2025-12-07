-- Create database
CREATE DATABASE IF NOT EXISTS mediassist;
USE mediassist;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    address TEXT,
    is_admin BOOLEAN DEFAULT FALSE,
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_token_expires DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Doctors table
CREATE TABLE IF NOT EXISTS doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    specialty VARCHAR(100),
    qualification VARCHAR(255),
    experience INT,
    bio TEXT,
    profile_image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Appointments table
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    doctor_id INT,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason VARCHAR(255),
    notes TEXT,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    assessment_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL
);

-- Symptoms table
CREATE TABLE IF NOT EXISTS symptoms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Conditions table
CREATE TABLE IF NOT EXISTS conditions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    causes TEXT,
    symptoms TEXT,
    treatments TEXT,
    prevention TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Condition symptoms relationship
CREATE TABLE IF NOT EXISTS condition_symptoms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    condition_id INT NOT NULL,
    symptom_id INT NOT NULL,
    relevance FLOAT DEFAULT 1.0,
    FOREIGN KEY (condition_id) REFERENCES conditions(id) ON DELETE CASCADE,
    FOREIGN KEY (symptom_id) REFERENCES symptoms(id) ON DELETE CASCADE,
    UNIQUE KEY (condition_id, symptom_id)
);

-- Condition treatments
CREATE TABLE IF NOT EXISTS condition_treatments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    condition_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    treatment_type ENUM('medication', 'lifestyle', 'procedure', 'other'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (condition_id) REFERENCES conditions(id) ON DELETE CASCADE
);

-- Assessments table
CREATE TABLE IF NOT EXISTS assessments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    gender ENUM('male', 'female', 'other') NOT NULL,
    age_range VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Assessment conditions
CREATE TABLE IF NOT EXISTS assessment_conditions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT NOT NULL,
    condition_name VARCHAR(100) NOT NULL,
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE
);

-- Assessment symptoms
CREATE TABLE IF NOT EXISTS assessment_symptoms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT NOT NULL,
    symptom_id INT NOT NULL,
    severity INT DEFAULT 5,
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    FOREIGN KEY (symptom_id) REFERENCES symptoms(id) ON DELETE CASCADE
);

-- Assessment details
CREATE TABLE IF NOT EXISTS assessment_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT NOT NULL,
    duration VARCHAR(50) NOT NULL,
    severity INT DEFAULT 5,
    description TEXT,
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE
);

-- Assessment risk factors
CREATE TABLE IF NOT EXISTS assessment_risk_factors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT NOT NULL,
    travel ENUM('yes', 'no') NOT NULL,
    sick_contact ENUM('yes', 'no', 'unsure') NOT NULL,
    medications VARCHAR(255),
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE
);

-- Home care tips
CREATE TABLE IF NOT EXISTS home_care_tips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(100) NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Articles table
CREATE TABLE IF NOT EXISTS articles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    excerpt TEXT,
    content TEXT NOT NULL,
    author_id INT,
    category_id INT,
    image VARCHAR(255),
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    read_time INT DEFAULT 5,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Article submissions
CREATE TABLE IF NOT EXISTS article_submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category_id INT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Insert sample data for symptoms
INSERT INTO symptoms (name, description) VALUES
('Headache', 'Pain in the head or upper neck'),
('Fever', 'Elevated body temperature above the normal range'),
('Cough', 'Sudden expulsion of air from the lungs'),
('Sore Throat', 'Pain or irritation in the throat'),
('Fatigue', 'Extreme tiredness resulting from mental or physical exertion'),
('Nausea', 'Feeling of sickness with an inclination to vomit'),
('Vomiting', 'Forceful expulsion of stomach contents through the mouth'),
('Diarrhea', 'Loose, watery stools occurring more frequently than usual'),
('Shortness of Breath', 'Difficulty breathing or feeling like you can\'t get enough air'),
('Chest Pain', 'Discomfort or pain in the chest area'),
('Abdominal Pain', 'Pain felt between the chest and pelvic regions'),
('Back Pain', 'Pain affecting the back, often in the lower region'),
('Joint Pain', 'Discomfort, aches, or soreness in any of the body\'s joints'),
('Muscle Pain', 'Pain affecting the muscles'),
('Rash', 'Area of irritated or swollen skin'),
('Dizziness', 'Feeling faint, lightheaded, or unsteady');

-- Insert sample data for conditions
INSERT INTO conditions (name, description, causes, symptoms, treatments, prevention) VALUES
('Common Cold', 'A viral infection of the upper respiratory tract that affects the nose, throat, and sinuses. It\'s usually harmless and most people recover within 7-10 days.', 
'The common cold is caused by viruses, most commonly rhinoviruses. These viruses spread through the air when someone with a cold coughs or sneezes, or through direct contact with a sick person or contaminated surfaces.',
'Symptoms include runny or stuffy nose, sore throat, cough, mild headache, sneezing, low-grade fever, and general malaise.',
'Treatment focuses on relieving symptoms: rest, staying hydrated, over-the-counter pain relievers, decongestants, and throat lozenges. Antibiotics are not effective against colds.',
'Wash hands frequently, avoid close contact with sick people, don\'t touch your face with unwashed hands, and maintain a healthy lifestyle to support your immune system.'),

('Seasonal Allergies', 'An immune system response to allergens like pollen, dust, or pet dander. Symptoms often include sneezing, congestion, and itchy eyes.',
'Seasonal allergies occur when the immune system overreacts to certain substances in the environment, such as pollen from trees, grasses, or weeds, as well as mold spores.',
'Symptoms include sneezing, runny or stuffy nose, watery and itchy eyes, itchy throat or ears, and postnasal drip. Unlike colds, allergies don\'t cause fever.',
'Treatments include over-the-counter antihistamines, decongestants, nasal corticosteroids, and eye drops. For severe allergies, prescription medications or immunotherapy may be recommended.',
'Monitor pollen counts and stay indoors when they\'re high, keep windows closed during allergy season, use air purifiers, shower after being outdoors, and consider wearing a mask when doing yard work.'),

('Sinusitis', 'Inflammation of the sinuses, often caused by infection. Symptoms include facial pain, pressure, and nasal congestion.',
'Sinusitis is usually caused by a viral infection, but can also be caused by bacteria, fungi, allergies, or structural issues in the nasal passages.',
'Symptoms include facial pain or pressure, nasal congestion, thick nasal discharge, reduced sense of smell, cough, fatigue, and sometimes fever.',
'Treatment depends on the cause. Viral sinusitis typically resolves on its own. Bacterial sinusitis may require antibiotics. Other treatments include nasal corticosteroids, decongestants, and saline nasal irrigation.',
'Practice good hand hygiene, avoid close contact with people who have colds, manage allergies, avoid smoking and secondhand smoke, and use a humidifier to keep your sinuses moist.');

-- Insert sample data for condition symptoms
INSERT INTO condition_symptoms (condition_id, symptom_id, relevance) VALUES
(1, 3, 0.9), -- Common Cold - Cough
(1, 4, 0.8), -- Common Cold - Sore Throat
(1, 5, 0.7), -- Common Cold - Fatigue
(1, 1, 0.5), -- Common Cold - Headache
(1, 2, 0.4), -- Common Cold - Fever
(2, 1, 0.7), -- Seasonal Allergies - Headache
(2, 3, 0.6), -- Seasonal Allergies - Cough
(2, 4, 0.5), -- Seasonal Allergies - Sore Throat
(3, 1, 0.9), -- Sinusitis - Headache
(3, 5, 0.7); -- Sinusitis - Fatigue

-- Insert sample data for condition treatments
INSERT INTO condition_treatments (condition_id, title, description, treatment_type) VALUES
(1, 'Rest and Hydration', 'Get plenty of rest and drink fluids to help your body fight the infection.', 'lifestyle'),
(1, 'Over-the-Counter Pain Relievers', 'Acetaminophen or ibuprofen can help reduce fever and relieve pain.', 'medication'),
(1, 'Decongestants', 'Can help relieve nasal congestion, but should not be used for more than a few days.', 'medication'),
(2, 'Antihistamines', 'Help reduce sneezing, itching, and runny nose by blocking histamine.', 'medication'),
(2, 'Nasal Corticosteroids', 'Reduce inflammation in the nasal passages to relieve symptoms.', 'medication'),
(2, 'Allergen Avoidance', 'Identify and avoid allergens that trigger your symptoms.', 'lifestyle'),
(3, 'Antibiotics', 'May be prescribed if the sinusitis is caused by a bacterial infection.', 'medication'),
(3, 'Nasal Irrigation', 'Using a saline solution to flush out the nasal passages can help relieve congestion.', 'procedure'),
(3, 'Warm Compresses', 'Applying warm compresses to the face can help relieve facial pain and pressure.', 'lifestyle');

-- Insert sample data for home care tips
INSERT INTO home_care_tips (category, title, description) VALUES
('Fever', 'Stay Hydrated', 'Drink plenty of fluids to prevent dehydration. Water, clear broths, and electrolyte drinks are good options.'),
('Fever', 'Rest', 'Get plenty of rest to help your body fight the infection.'),
('Fever', 'Keep Cool', 'Use a cool compress on your forehead and wear lightweight clothing.'),
('Fever', 'Over-the-Counter Medications', 'Acetaminophen or ibuprofen can help reduce fever. Follow package instructions for dosage.'),
('Cold & Flu', 'Rest and Sleep', 'Your body needs extra rest to fight the infection.'),
('Cold & Flu', 'Stay Hydrated', 'Drink plenty of fluids like water, tea with honey, and clear broths.'),
('Cold & Flu', 'Humidify the Air', 'Use a humidifier to add moisture to the air and help ease congestion.'),
('Cold & Flu', 'Gargle with Salt Water', 'Mix 1/4 to 1/2 teaspoon of salt in 8 ounces of warm water to relieve a sore throat.'),
('Digestive Issues', 'Follow the BRAT Diet', 'Bananas, rice, applesauce, and toast are gentle on the stomach.'),
('Digestive Issues', 'Stay Hydrated', 'Sip clear fluids like water, broth, or electrolyte solutions to prevent dehydration.'),
('Digestive Issues', 'Avoid Trigger Foods', 'Stay away from spicy, fatty, or dairy foods that can worsen symptoms.'),
('Digestive Issues', 'Probiotics', 'Consider taking probiotics to help restore healthy gut bacteria.'),
('Pain Management', 'Rest the Affected Area', 'Avoid activities that cause pain or discomfort.'),
('Pain Management', 'Apply Ice or Heat', 'Ice helps reduce inflammation, while heat can relax muscles and improve blood flow.'),
('Pain Management', 'Over-the-Counter Pain Relievers', 'Acetaminophen, ibuprofen, or naproxen can help manage pain. Follow package instructions.'),
('Pain Management', 'Gentle Stretching', 'For muscle pain, gentle stretching may help relieve tension.'),
('Respiratory Issues', 'Elevate Your Head', 'Sleep with your head elevated to help reduce congestion.'),
('Respiratory Issues', 'Steam Inhalation', 'Breathe in steam from a bowl of hot water or a hot shower to help loosen mucus.'),
('Respiratory Issues', 'Stay Hydrated', 'Drinking plenty of fluids helps thin mucus secretions.'),
('Respiratory Issues', 'Honey for Cough', 'A teaspoon of honey (for adults and children over 1 year) can help soothe a cough.');

-- Insert sample data for doctors
INSERT INTO doctors (name, email, phone, specialty, qualification, experience, bio, is_active) VALUES
('John Smith', 'john.smith@mediassist.com', '555-123-4567', 'General Medicine', 'MD, Internal Medicine', 15, 'Dr. Smith is a board-certified internist with 15 years of experience in general medicine. He specializes in preventive care and chronic disease management.', TRUE),
('Sarah Johnson', 'sarah.johnson@mediassist.com', '555-234-5678', 'Pediatrics', 'MD, Pediatrics', 10, 'Dr. Johnson is a pediatrician who is passionate about child health and development. She has 10 years of experience working with children of all ages.', TRUE),
('Michael Chen', 'michael.chen@mediassist.com', '555-345-6789', 'Cardiology', 'MD, Cardiology', 12, 'Dr. Chen is a cardiologist specializing in heart disease prevention and treatment. He has performed over 1,000 cardiac procedures.', TRUE),
('Emily Rodriguez', 'emily.rodriguez@mediassist.com', '555-456-7890', 'Dermatology', 'MD, Dermatology', 8, 'Dr. Rodriguez is a dermatologist who treats a wide range of skin conditions. She has a special interest in skin cancer prevention and treatment.', TRUE);

-- Insert sample data for categories
INSERT INTO categories (name, description) VALUES
('Nutrition', 'Articles about healthy eating, diets, and nutritional information'),
('Mental Health', 'Articles about mental wellbeing, stress management, and psychological health'),
('Fitness', 'Articles about exercise, physical activity, and staying fit'),
('Chronic Diseases', 'Articles about managing and understanding chronic health conditions'),
('Preventive Care', 'Articles about preventing illness and maintaining good health');

-- Insert sample data for users
INSERT INTO users (name, email, password, gender, is_admin, email_verified) VALUES
('Admin User', 'admin@mediassist.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'other', TRUE, TRUE),
('Test User', 'user@mediassist.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'male', FALSE, TRUE);
-- Note: The password hash above is for 'password'
INSERT IGNORE INTO conditions (name, description, causes, symptoms, treatments, prevention) VALUES
('Muscle Strain', 'A muscle strain occurs when muscle fibers are overstretched or torn, commonly affecting the back, neck, or limbs.', 'Muscle strains are typically caused by overuse, sudden movements, lifting heavy objects improperly, or inadequate warm-up before exercise.', 'Symptoms include sudden pain, muscle spasms, stiffness, swelling, and limited range of motion in the affected area.', 'Treatment includes rest, ice application, compression, elevation (RICE), over-the-counter pain relievers, and gentle stretching as healing progresses.', 'Prevent muscle strains by warming up before exercise, maintaining good posture, using proper lifting techniques, and staying physically fit.'),

('Back Pain (General)', 'Non-specific back pain affecting the lower, middle, or upper back, often related to muscle strain, poor posture, or mechanical issues.', 'Common causes include poor posture, muscle strain, herniated discs, arthritis, stress, and sedentary lifestyle.', 'Symptoms include aching, stiffness, muscle spasms, pain that may radiate to legs, and difficulty with movement or standing.', 'Treatment includes rest, heat/cold therapy, over-the-counter pain medications, physical therapy, and gradual return to activity.', 'Maintain good posture, exercise regularly, use proper lifting techniques, maintain a healthy weight, and use ergonomic furniture.'),

('Arthritis (General)', 'Inflammation of one or more joints causing pain, stiffness, and reduced mobility, commonly affecting hands, knees, hips, and spine.', 'Arthritis can be caused by wear and tear (osteoarthritis), autoimmune conditions (rheumatoid arthritis), infections, or genetic factors.', 'Symptoms include joint pain, stiffness (especially in the morning), swelling, reduced range of motion, and sometimes joint deformity.', 'Treatment includes anti-inflammatory medications, physical therapy, exercise, weight management, and in severe cases, joint replacement surgery.', 'Maintain a healthy weight, exercise regularly, protect joints from injury, and eat an anti-inflammatory diet.'),

('Fibromyalgia', 'A chronic condition characterized by widespread musculoskeletal pain, fatigue, and tenderness in specific areas of the body.', 'The exact cause is unknown, but it may involve genetics, infections, physical or emotional trauma, and abnormal pain processing.', 'Symptoms include widespread pain, fatigue, sleep disturbances, cognitive difficulties (fibro fog), and tender points throughout the body.', 'Treatment includes medications for pain and sleep, exercise, stress management, cognitive behavioral therapy, and lifestyle modifications.', 'While fibromyalgia cannot be prevented, symptoms can be managed through stress reduction, regular exercise, and maintaining good sleep habits.'),

('Tension Headache', 'The most common type of headache, characterized by a dull, aching sensation across the head, often described as a tight band around the head.', 'Tension headaches are often triggered by stress, anxiety, poor posture, eye strain, dehydration, or lack of sleep.', 'Symptoms include dull, aching head pain, sensation of tightness across the forehead, tenderness in scalp and neck muscles.', 'Treatment includes over-the-counter pain relievers, stress management, relaxation techniques, adequate sleep, and staying hydrated.', 'Manage stress, maintain regular sleep schedule, stay hydrated, take breaks from computer work, and practice good posture.');

-- Now let's create proper symptom-condition relationships for pain-related symptoms

-- Get the IDs of pain-related symptoms (you may need to adjust these based on your actual symptom IDs)
-- Back Pain relationships
INSERT IGNORE INTO condition_symptoms (condition_id, symptom_id, relevance) 
SELECT c.id, s.id, 0.95
FROM conditions c, symptoms s 
WHERE c.name = 'Back Pain (General)' AND s.name = 'Back Pain';

INSERT IGNORE INTO condition_symptoms (condition_id, symptom_id, relevance) 
SELECT c.id, s.id, 0.9
FROM conditions c, symptoms s 
WHERE c.name = 'Muscle Strain' AND s.name = 'Back Pain';

INSERT IGNORE INTO condition_symptoms (condition_id, symptom_id, relevance) 
SELECT c.id, s.id, 0.8
FROM conditions c, symptoms s 
WHERE c.name = 'Muscle Strain' AND s.name = 'Muscle Pain';

-- Muscle Pain relationships
INSERT IGNORE INTO condition_symptoms (condition_id, symptom_id, relevance) 
SELECT c.id, s.id, 0.95
FROM conditions c, symptoms s 
WHERE c.name = 'Muscle Strain' AND s.name = 'Muscle Pain';

INSERT IGNORE INTO condition_symptoms (condition_id, symptom_id, relevance) 
SELECT c.id, s.id, 0.9
FROM conditions c, symptoms s 
WHERE c.name = 'Fibromyalgia' AND s.name = 'Muscle Pain';

-- Joint Pain relationships
INSERT IGNORE INTO condition_symptoms (condition_id, symptom_id, relevance) 
SELECT c.id, s.id, 0.95
FROM conditions c, symptoms s 
WHERE c.name = 'Arthritis (General)' AND s.name = 'Joint Pain';

-- Headache relationships
INSERT IGNORE INTO condition_symptoms (condition_id, symptom_id, relevance) 
SELECT c.id, s.id, 0.95
FROM conditions c, symptoms s 
WHERE c.name = 'Tension Headache' AND s.name IN ('Headache', 'Head Pain');

-- Add more specific pain relationships
INSERT IGNORE INTO condition_symptoms (condition_id, symptom_id, relevance) 
SELECT c.id, s.id, 0.8
FROM conditions c, symptoms s 
WHERE c.name = 'Back Pain (General)' AND s.name = 'Muscle Stiffness';

INSERT IGNORE INTO condition_symptoms (condition_id, symptom_id, relevance) 
SELECT c.id, s.id, 0.7
FROM conditions c, symptoms s 
WHERE c.name = 'Muscle Strain' AND s.name = 'Muscle Stiffness';

INSERT IGNORE INTO condition_symptoms (condition_id, symptom_id, relevance) 
SELECT c.id, s.id, 0.9
FROM conditions c, symptoms s 
WHERE c.name = 'Fibromyalgia' AND s.name = 'Chronic Pain';

-- Update existing symptom categories to be more specific
UPDATE symptoms SET category = 'pain' WHERE name LIKE '%pain%' OR name LIKE '%ache%';
UPDATE symptoms SET category = 'respiratory' WHERE name IN ('Cough', 'Shortness of Breath', 'Runny Nose', 'Sore Throat', 'Congestion');
UPDATE symptoms SET category = 'digestive' WHERE name IN ('Nausea', 'Vomiting', 'Diarrhea', 'Constipation', 'Abdominal Pain');
UPDATE symptoms SET category = 'neurological' WHERE name IN ('Headache', 'Dizziness', 'Confusion', 'Memory Problems');
UPDATE symptoms SET category = 'skin' WHERE name IN ('Rash', 'Itching', 'Hives', 'Dry Skin', 'Swelling');