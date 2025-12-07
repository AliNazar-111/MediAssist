ALTER TABLE `symptoms`
ADD COLUMN `category` VARCHAR(100) DEFAULT NULL;
-- Pain-related
UPDATE `symptoms` SET `category` = 'Pain' WHERE `name` IN (
  'Headache', 'Chest Pain', 'Abdominal Pain', 'Back Pain', 'Joint Pain', 
  'Muscle Pain', 'Facial Pain', 'Neck Pain', 'Shoulder Pain', 'Knee Pain', 
  'Hip Pain', 'Chronic Pain', 'Sharp Pain', 'Dull Ache', 
  'Burning Pain', 'Throbbing Pain'
);

-- Respiratory
UPDATE `symptoms` SET `category` = 'Respiratory' WHERE `name` IN (
  'Cough', 'Shortness of Breath', 'Sore Throat', 'Nasal Congestion'
);

-- Gastrointestinal
UPDATE `symptoms` SET `category` = 'Gastrointestinal' WHERE `name` IN (
  'Nausea', 'Vomiting', 'Diarrhea', 'Stomach Cramps'
);

-- General/Constitutional
UPDATE `symptoms` SET `category` = 'General' WHERE `name` IN (
  'Fever', 'Fatigue', 'Dizziness', 'Muscle Stiffness', 'Muscle Weakness'
);

-- Skin-related
UPDATE `symptoms` SET `category` = 'Dermatological' WHERE `name` IN (
  'Rash', 'Skin Rash', 'Itching', 'Red Patches', 'Hives', 'Swelling'
);
