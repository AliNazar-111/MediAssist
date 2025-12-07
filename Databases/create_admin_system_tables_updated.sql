-- Updated Admin system tables that integrate with existing MediAssist database

-- Admin users table (separate from regular users)
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('super_admin','admin','moderator','support') DEFAULT 'admin',
  `permissions` JSON DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Admin activity logs
CREATE TABLE IF NOT EXISTS `admin_activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `target_type` varchar(50) DEFAULT NULL,
  `target_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  KEY `action` (`action`),
  KEY `created_at` (`created_at`),
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- System settings (enhanced version)
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('string','number','boolean','json','text') DEFAULT 'string',
  `category` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Enhanced health articles management (extends existing articles table)
CREATE TABLE IF NOT EXISTS `admin_article_management` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `article_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `action` enum('created','updated','published','unpublished','deleted') NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `article_id` (`article_id`),
  KEY `admin_id` (`admin_id`),
  FOREIGN KEY (`article_id`) REFERENCES `articles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- System notifications (enhanced)
CREATE TABLE IF NOT EXISTS `admin_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','error','maintenance') DEFAULT 'info',
  `target_type` enum('all','users','doctors','admins','specific') DEFAULT 'all',
  `target_ids` JSON DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `start_date` timestamp NULL DEFAULT NULL,
  `end_date` timestamp NULL DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `target_type` (`target_type`),
  KEY `is_active` (`is_active`),
  KEY `created_by` (`created_by`),
  FOREIGN KEY (`created_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- User management tracking
CREATE TABLE IF NOT EXISTS `admin_user_actions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` enum('activated','deactivated','suspended','verified','password_reset','profile_updated') NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  KEY `user_id` (`user_id`),
  KEY `action` (`action`),
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Doctor management tracking
CREATE TABLE IF NOT EXISTS `admin_doctor_actions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `action` enum('approved','rejected','activated','deactivated','profile_updated','schedule_updated') NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  KEY `doctor_id` (`doctor_id`),
  KEY `action` (`action`),
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`doctor_id`) REFERENCES `doctors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- System backup logs
CREATE TABLE IF NOT EXISTS `admin_backup_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `backup_type` enum('full','incremental','manual','scheduled') DEFAULT 'manual',
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_size` bigint(20) DEFAULT NULL,
  `status` enum('pending','in_progress','completed','failed') DEFAULT 'pending',
  `error_message` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `backup_type` (`backup_type`),
  KEY `status` (`status`),
  KEY `created_by` (`created_by`),
  FOREIGN KEY (`created_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- System analytics tracking
CREATE TABLE IF NOT EXISTS `admin_analytics` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `metric_name` varchar(100) NOT NULL,
  `metric_value` decimal(15,2) NOT NULL,
  `metric_type` enum('count','percentage','average','sum') DEFAULT 'count',
  `category` varchar(50) DEFAULT 'general',
  `date_recorded` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_metric_date` (`metric_name`,`date_recorded`),
  KEY `metric_name` (`metric_name`),
  KEY `date_recorded` (`date_recorded`),
  KEY `category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Content moderation queue
CREATE TABLE IF NOT EXISTS `admin_moderation_queue` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `content_type` enum('article','user_profile','doctor_profile','appointment','health_record') NOT NULL,
  `content_id` int(11) NOT NULL,
  `reported_by` int(11) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','escalated') DEFAULT 'pending',
  `assigned_to` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `content_type` (`content_type`,`content_id`),
  KEY `status` (`status`),
  KEY `assigned_to` (`assigned_to`),
  KEY `reported_by` (`reported_by`),
  FOREIGN KEY (`assigned_to`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`reported_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add admin flag to existing users table if not exists
ALTER TABLE `users` 
ADD COLUMN IF NOT EXISTS `admin_notes` text DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `last_activity` timestamp NULL DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `login_attempts` int(11) DEFAULT 0,
ADD COLUMN IF NOT EXISTS `locked_until` timestamp NULL DEFAULT NULL;

-- Add admin tracking to doctors table if not exists
ALTER TABLE `doctors` 
ADD COLUMN IF NOT EXISTS `admin_notes` text DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `approval_status` enum('pending','approved','rejected') DEFAULT 'pending',
ADD COLUMN IF NOT EXISTS `approved_by` int(11) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `approved_at` timestamp NULL DEFAULT NULL;

-- Add admin tracking to appointments table if not exists
ALTER TABLE `appointments` 
ADD COLUMN IF NOT EXISTS `admin_notes` text DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `flagged_for_review` tinyint(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS `reviewed_by` int(11) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `reviewed_at` timestamp NULL DEFAULT NULL;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS `idx_users_status_activity` ON `users` (`status`, `last_activity`);
CREATE INDEX IF NOT EXISTS `idx_doctors_approval` ON `doctors` (`approval_status`, `created_at`);
CREATE INDEX IF NOT EXISTS `idx_appointments_flagged` ON `appointments` (`flagged_for_review`, `created_at`);
CREATE INDEX IF NOT EXISTS `idx_admin_logs_date` ON `admin_activity_logs` (`created_at`, `admin_id`);
CREATE INDEX IF NOT EXISTS `idx_analytics_category_date` ON `admin_analytics` (`category`, `date_recorded`);
