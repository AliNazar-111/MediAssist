-- Seed data for appointment system

-- Insert doctor specialties
INSERT INTO `doctor_specialties` (`name`, `description`, `icon`) VALUES
('Cardiology', 'Heart and cardiovascular system specialists', 'fas fa-heartbeat'),
('Dermatology', 'Skin, hair, and nail disorders', 'fas fa-hand-paper'),
('Endocrinology', 'Hormone and metabolic disorders', 'fas fa-dna'),
('Gastroenterology', 'Digestive system disorders', 'fas fa-stomach'),
('General Practice', 'Primary healthcare and general medicine', 'fas fa-user-md'),
('Neurology', 'Brain and nervous system disorders', 'fas fa-brain'),
('Oncology', 'Cancer diagnosis and treatment', 'fas fa-ribbon'),
('Orthopedics', 'Bone, joint, and muscle disorders', 'fas fa-bone'),
('Pediatrics', 'Medical care for infants, children, and adolescents', 'fas fa-baby'),
('Psychiatry', 'Mental health and behavioral disorders', 'fas fa-head-side-virus'),
('Pulmonology', 'Lung and respiratory system disorders', 'fas fa-lungs'),
('Radiology', 'Medical imaging and diagnostics', 'fas fa-x-ray'),
('Urology', 'Urinary tract and male reproductive system', 'fas fa-kidneys');

-- Insert sample doctors
INSERT INTO `doctors` (`name`, `email`, `phone`, `specialty`, `qualification`, `experience`, `bio`, `is_active`) VALUES
('Dr. Sarah Johnson', 'sarah.johnson@mediassist.com', '+1-555-0101', 'Cardiology', 'MD, FACC - Harvard Medical School', 15, 'Dr. Johnson is a board-certified cardiologist with over 15 years of experience in treating heart conditions. She specializes in preventive cardiology and cardiac imaging.', 1),
('Dr. Michael Chen', 'michael.chen@mediassist.com', '+1-555-0102', 'Dermatology', 'MD, FAAD - Johns Hopkins University', 12, 'Dr. Chen is a dermatologist specializing in medical and cosmetic dermatology. He has extensive experience in treating skin cancer and complex skin conditions.', 1),
('Dr. Emily Rodriguez', 'emily.rodriguez@mediassist.com', '+1-555-0103', 'General Practice', 'MD - University of California', 8, 'Dr. Rodriguez provides comprehensive primary care services with a focus on preventive medicine and patient education.', 1),
('Dr. David Thompson', 'david.thompson@mediassist.com', '+1-555-0104', 'Orthopedics', 'MD, MS - Mayo Clinic', 20, 'Dr. Thompson is an orthopedic surgeon specializing in joint replacement and sports medicine with over 20 years of experience.', 1),
('Dr. Lisa Wang', 'lisa.wang@mediassist.com', '+1-555-0105', 'Pediatrics', 'MD, FAAP - Stanford University', 10, 'Dr. Wang is a pediatrician dedicated to providing comprehensive healthcare for children from birth through adolescence.', 1),
('Dr. Robert Miller', 'robert.miller@mediassist.com', '+1-555-0106', 'Neurology', 'MD, PhD - Columbia University', 18, 'Dr. Miller specializes in neurological disorders including epilepsy, stroke, and neurodegenerative diseases.', 1),
('Dr. Jennifer Davis', 'jennifer.davis@mediassist.com', '+1-555-0107', 'Gastroenterology', 'MD, FACG - University of Pennsylvania', 14, 'Dr. Davis is a gastroenterologist with expertise in inflammatory bowel disease and advanced endoscopic procedures.', 1),
('Dr. James Wilson', 'james.wilson@mediassist.com', '+1-555-0108', 'Psychiatry', 'MD, MRCPsych - Yale University', 16, 'Dr. Wilson provides comprehensive mental health services including therapy and medication management for various psychiatric conditions.', 1);

-- Insert doctor availability (Monday to Friday, 9 AM to 5 PM for most doctors)
INSERT INTO `doctor_availability` (`doctor_id`, `day_of_week`, `start_time`, `end_time`, `slot_duration`) VALUES
-- Dr. Sarah Johnson (Cardiology)
(1, 'monday', '09:00:00', '17:00:00', 30),
(1, 'tuesday', '09:00:00', '17:00:00', 30),
(1, 'wednesday', '09:00:00', '17:00:00', 30),
(1, 'thursday', '09:00:00', '17:00:00', 30),
(1, 'friday', '09:00:00', '15:00:00', 30),

-- Dr. Michael Chen (Dermatology)
(2, 'monday', '08:00:00', '16:00:00', 20),
(2, 'tuesday', '08:00:00', '16:00:00', 20),
(2, 'wednesday', '08:00:00', '16:00:00', 20),
(2, 'thursday', '08:00:00', '16:00:00', 20),
(2, 'friday', '08:00:00', '14:00:00', 20),

-- Dr. Emily Rodriguez (General Practice)
(3, 'monday', '08:00:00', '18:00:00', 15),
(3, 'tuesday', '08:00:00', '18:00:00', 15),
(3, 'wednesday', '08:00:00', '18:00:00', 15),
(3, 'thursday', '08:00:00', '18:00:00', 15),
(3, 'friday', '08:00:00', '16:00:00', 15),
(3, 'saturday', '09:00:00', '13:00:00', 15),

-- Dr. David Thompson (Orthopedics)
(4, 'monday', '07:00:00', '15:00:00', 45),
(4, 'tuesday', '07:00:00', '15:00:00', 45),
(4, 'wednesday', '07:00:00', '15:00:00', 45),
(4, 'thursday', '07:00:00', '15:00:00', 45),
(4, 'friday', '07:00:00', '13:00:00', 45),

-- Dr. Lisa Wang (Pediatrics)
(5, 'monday', '09:00:00', '17:00:00', 20),
(5, 'tuesday', '09:00:00', '17:00:00', 20),
(5, 'wednesday', '09:00:00', '17:00:00', 20),
(5, 'thursday', '09:00:00', '17:00:00', 20),
(5, 'friday', '09:00:00', '15:00:00', 20),
(5, 'saturday', '10:00:00', '14:00:00', 20),

-- Dr. Robert Miller (Neurology)
(6, 'monday', '08:00:00', '16:00:00', 60),
(6, 'tuesday', '08:00:00', '16:00:00', 60),
(6, 'wednesday', '08:00:00', '16:00:00', 60),
(6, 'thursday', '08:00:00', '16:00:00', 60),
(6, 'friday', '08:00:00', '14:00:00', 60),

-- Dr. Jennifer Davis (Gastroenterology)
(7, 'monday', '09:00:00', '17:00:00', 30),
(7, 'tuesday', '09:00:00', '17:00:00', 30),
(7, 'wednesday', '09:00:00', '17:00:00', 30),
(7, 'thursday', '09:00:00', '17:00:00', 30),
(7, 'friday', '09:00:00', '15:00:00', 30),

-- Dr. James Wilson (Psychiatry)
(8, 'monday', '10:00:00', '18:00:00', 50),
(8, 'tuesday', '10:00:00', '18:00:00', 50),
(8, 'wednesday', '10:00:00', '18:00:00', 50),
(8, 'thursday', '10:00:00', '18:00:00', 50),
(8, 'friday', '10:00:00', '16:00:00', 50);

-- Insert some sample unavailable dates
INSERT INTO `doctor_unavailable_dates` (`doctor_id`, `unavailable_date`, `reason`, `is_full_day`) VALUES
(1, '2025-01-15', 'Medical Conference', 1),
(2, '2025-01-20', 'Personal Leave', 1),
(3, '2025-01-25', 'Training Workshop', 1),
(4, '2025-02-01', 'Surgery Schedule', 1),
(5, '2025-02-10', 'Vacation', 1);
