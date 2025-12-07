-- Add notification_sent column to article_submissions table
ALTER TABLE article_submissions 
ADD COLUMN notification_sent TINYINT(1) DEFAULT 0 AFTER notes;
