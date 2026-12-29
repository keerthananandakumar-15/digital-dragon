CREATE DATABASE IF NOT EXISTS `digital_dragon`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `digital_dragon`;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(30) NOT NULL,
  `slug` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `name`, `slug`) VALUES
  (1, 'Founder / Admin', 'admin'),
  (2, 'Manager', 'manager'),
  (3, 'Employee / Intern', 'employee');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` TINYINT UNSIGNED NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `designation` VARCHAR(100) DEFAULT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `employment_type` ENUM('Full-Time', 'Part-Time', 'Intern', 'Freelancer') DEFAULT 'Full-Time',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `avatar_initials` VARCHAR(5) DEFAULT NULL,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_status` (`status`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `manager_employees`;
CREATE TABLE `manager_employees` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `manager_id` INT UNSIGNED NOT NULL,
  `employee_id` INT UNSIGNED NOT NULL,
  `assigned_by` INT UNSIGNED DEFAULT NULL,
  `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_single_manager` (`employee_id`),
  KEY `idx_me_manager` (`manager_id`),
  CONSTRAINT `fk_me_manager` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_me_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_me_admin` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `tasks`;
CREATE TABLE `tasks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_code` VARCHAR(30) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `client_name` VARCHAR(150) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `instructions` TEXT NOT NULL,
  `assigned_employee_id` INT UNSIGNED NOT NULL,
  `assigned_manager_id` INT UNSIGNED NOT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `deliverables_count` INT UNSIGNED NOT NULL DEFAULT 1,
  `estimated_hours` DECIMAL(5,2) NOT NULL DEFAULT 2.00,
  `difficulty` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `allocation_date` DATE NOT NULL,
  `deadline` DATE NOT NULL,
  `time_slot` VARCHAR(60) DEFAULT '09:00 AM - 06:00 PM',
  `priority` ENUM('Low', 'Normal', 'High', 'Urgent') NOT NULL DEFAULT 'Normal',
  `risk_level` ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Low',
  `rate_per_deliverable` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `supporting_link` VARCHAR(500) DEFAULT NULL,
  `drive_link` VARCHAR(500) DEFAULT NULL,
  `status` ENUM('Yet to Start', 'Acknowledged', 'Going to Start', 'In Progress', 'Completed', 'Postponed') NOT NULL DEFAULT 'Yet to Start',
  `acknowledged_at` DATETIME DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tasks_code` (`task_code`),
  KEY `idx_tasks_employee` (`assigned_employee_id`),
  KEY `idx_tasks_manager` (`assigned_manager_id`),
  KEY `idx_tasks_status` (`status`),
  KEY `idx_tasks_risk` (`risk_level`),
  KEY `idx_tasks_deadline` (`deadline`),
  CONSTRAINT `fk_tasks_employee` FOREIGN KEY (`assigned_employee_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_tasks_manager` FOREIGN KEY (`assigned_manager_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_tasks_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `submissions`;
CREATE TABLE `submissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id` INT UNSIGNED NOT NULL,
  `employee_id` INT UNSIGNED NOT NULL,
  `deliverables_submitted` INT UNSIGNED NOT NULL DEFAULT 1,
  `drive_link` VARCHAR(500) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `version_no` INT UNSIGNED NOT NULL DEFAULT 1,
  `review_status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sub_task` (`task_id`),
  KEY `idx_sub_employee` (`employee_id`),
  KEY `idx_sub_status` (`review_status`),
  CONSTRAINT `fk_sub_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sub_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `submission_reviews`;
CREATE TABLE `submission_reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` INT UNSIGNED NOT NULL,
  `manager_id` INT UNSIGNED NOT NULL,
  `decision` ENUM('Approved', 'Rejected') NOT NULL,
  `approved_deliverables` INT UNSIGNED NOT NULL DEFAULT 0,
  `feedback` TEXT DEFAULT NULL,
  `reviewed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review_submission` (`submission_id`),
  KEY `idx_rev_manager` (`manager_id`),
  CONSTRAINT `fk_rev_submission` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_manager` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `earnings`;
CREATE TABLE `earnings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` INT UNSIGNED NOT NULL,
  `task_id` INT UNSIGNED NOT NULL,
  `employee_id` INT UNSIGNED NOT NULL,
  `approved_deliverables` INT UNSIGNED NOT NULL,
  `rate_per_deliverable` DECIMAL(10,2) NOT NULL,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `recorded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_earnings_submission` (`submission_id`),
  KEY `idx_earnings_employee` (`employee_id`),
  KEY `idx_earnings_task` (`task_id`),
  CONSTRAINT `fk_earn_submission` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_earn_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_earn_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('task', 'submission', 'review', 'system') NOT NULL DEFAULT 'system',
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(120) NOT NULL,
  `description` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_user` (`user_id`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default password for all 3 accounts below is: password
INSERT INTO `users` (`id`, `role_id`, `full_name`, `email`, `password_hash`, `phone`, `designation`, `department`, `employment_type`, `status`, `avatar_initials`) VALUES
  (1, 1, 'Founder Admin', 'admin@digitaldragon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543210', 'Founder & CEO', 'Executive', 'Full-Time', 'active', 'FA'),
  (2, 2, 'Vaishnavi Rao', 'manager@digitaldragon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543211', 'Operations Manager', 'Delivery', 'Full-Time', 'active', 'VR'),
  (3, 3, 'Akshaya Kumar', 'employee@digitaldragon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543212', 'UI/UX Intern', 'Design', 'Intern', 'active', 'AK');

INSERT INTO `manager_employees` (`manager_id`, `employee_id`, `assigned_by`) VALUES
  (2, 3, 1);

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('company_name', 'DIGITAL DRAGON'),
  ('currency_symbol', '₹'),
  ('show_earnings_to_employees', '1');
CREATE TABLE IF NOT EXISTS `clients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `contact_name` VARCHAR(120) DEFAULT NULL,
  `contact_email` VARCHAR(150) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `portfolios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `task_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `work_url` VARCHAR(500) NOT NULL,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_port_emp` (`employee_id`),
  CONSTRAINT `fk_port_emp` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_port_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `user_code` VARCHAR(30) DEFAULT NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `joining_date` DATE DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `daily_target` INT NOT NULL DEFAULT 2,
  ADD COLUMN IF NOT EXISTS `default_rate` DECIMAL(10,2) NOT NULL DEFAULT 500.00;

ALTER TABLE `tasks`
  ADD COLUMN IF NOT EXISTS `postponed_from_date` DATE DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `postponed_to_date` DATE DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `postponed_reason` TEXT DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `delivered_count` INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `notes` TEXT DEFAULT NULL;

ALTER TABLE `earnings`
  ADD COLUMN IF NOT EXISTS `payment_status` ENUM('Pending','Paid') NOT NULL DEFAULT 'Pending',
  ADD COLUMN IF NOT EXISTS `paid_at` DATETIME DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `billing_month` VARCHAR(7) DEFAULT NULL;

ALTER TABLE `portfolios`
  ADD COLUMN IF NOT EXISTS `client_name` VARCHAR(150) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `completion_date` DATE DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `preview_image_url` VARCHAR(500) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `review_status` ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  ADD COLUMN IF NOT EXISTS `review_feedback` TEXT DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `reviewed_by` INT UNSIGNED DEFAULT NULL;

-- Backfill user_code for existing users so EMP001 / INT001 / MAN001 / ADM001 appear
UPDATE `users` SET `user_code` = CONCAT('ADM', LPAD(id, 3, '0')) WHERE role_id = 1 AND (`user_code` IS NULL OR `user_code` = '');
UPDATE `users` SET `user_code` = CONCAT('MAN', LPAD(id, 3, '0')) WHERE role_id = 2 AND (`user_code` IS NULL OR `user_code` = '');
UPDATE `users` SET `user_code` = CONCAT(IF(employment_type = 'Intern', 'INT', 'EMP'), LPAD(id, 3, '0')) WHERE role_id = 3 AND (`user_code` IS NULL OR `user_code` = '');
UPDATE `earnings` SET `billing_month` = DATE_FORMAT(recorded_at, '%Y-%m') WHERE `billing_month` IS NULL;
SET FOREIGN_KEY_CHECKS = 1;