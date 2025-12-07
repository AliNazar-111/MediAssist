-- Create saved_assessments table
CREATE TABLE IF NOT EXISTS saved_assessments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    assessment_id INT NOT NULL,
    saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_assessment (user_id, assessment_id)
);

-- Add index for better performance
CREATE INDEX idx_saved_assessments_user_id ON saved_assessments(user_id);
CREATE INDEX idx_saved_assessments_saved_at ON saved_assessments(saved_at);

-- Create table to store complete AI analysis results
CREATE TABLE IF NOT EXISTS ai_analysis_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT NOT NULL,
    user_id INT NOT NULL,
    primary_diagnosis TEXT,
    secondary_diagnoses TEXT,
    confidence_level VARCHAR(20) DEFAULT 'medium',
    detailed_analysis TEXT,
    immediate_recommendations TEXT,
    red_flags TEXT,
    home_care TEXT,
    follow_up TEXT,
    prevention TEXT,
    raw_response LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_assessment_result (assessment_id)
);

-- Add index for better performance
CREATE INDEX idx_ai_results_assessment_id ON ai_analysis_results(assessment_id);
CREATE INDEX idx_ai_results_user_id ON ai_analysis_results(user_id);
CREATE INDEX idx_ai_results_created_at ON ai_analysis_results(created_at);