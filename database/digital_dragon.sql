-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 30, 2026 at 10:41 AM
-- Server version: 10.11.20-MariaDB
-- PHP Version: 8.6.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `digital_dragon`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(120) NOT NULL,
  `description` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `created_at`) VALUES
(1, 1, 'Login', 'User logged in as admin', '2026-12-28 16:49:43'),
(2, 1, 'Login', 'User logged in as admin', '2026-12-29 06:34:33'),
(3, 1, 'Logout', 'User signed out.', '2026-12-29 06:56:41'),
(4, 1, 'Login', 'User logged in as admin', '2026-12-29 06:57:16'),
(5, 1, 'Logout', 'User signed out.', '2026-12-29 06:58:00'),
(6, 2, 'Login', 'User logged in as manager', '2026-12-29 06:58:14'),
(7, 2, 'Logout', 'User signed out.', '2026-12-29 07:02:38'),
(8, 1, 'Login', 'User logged in as admin', '2026-12-29 07:39:20'),
(9, 1, 'Logout', 'User signed out.', '2026-12-29 09:14:30'),
(10, 3, 'Login', 'User logged in as employee', '2026-12-29 09:15:05'),
(11, 3, 'Logout', 'User signed out.', '2026-12-29 10:08:15'),
(12, 2, 'Login', 'User logged in as manager', '2026-12-29 10:08:38'),
(13, 2, 'Logout', 'User signed out.', '2026-12-29 10:09:42'),
(14, 3, 'Login', 'User logged in as employee', '2026-12-29 10:10:05'),
(15, 3, 'Logout', 'User signed out.', '2026-12-29 10:11:15'),
(16, 1, 'Login', 'User logged in as admin', '2026-12-29 13:28:01'),
(17, 1, 'Payroll Export', 'Exported CSV: digital_dragon_payroll_2026-12-29.csv', '2026-12-29 13:34:22'),
(18, 1, 'Employee Added', 'Added Riya', '2026-12-29 13:45:18'),
(19, 1, 'Employee Added', 'Added Shreya', '2026-12-29 13:47:44'),
(20, 1, 'Logout', 'User signed out.', '2026-12-29 14:32:40'),
(21, 1, 'Login', 'User logged in as admin', '2026-12-29 14:33:06'),
(22, 1, 'Employee Updated', 'Updated Riya', '2026-12-29 14:34:53'),
(23, 1, 'Task Created', 'Allocated DD-2612-0E93: Skill dragon Logo Design', '2026-12-29 14:38:02'),
(24, 1, 'Task Created', 'Allocated DD-2612-283D: Project', '2026-12-29 14:44:28'),
(25, 1, 'Task Created', 'Allocated DD-2612-366E: game', '2026-12-29 14:49:08'),
(26, 1, 'Logout', 'User signed out.', '2026-12-29 14:52:43'),
(27, 1, 'Login', 'User logged in as admin', '2026-12-29 15:18:55'),
(28, 1, 'Logout', 'User signed out.', '2026-12-29 15:20:38'),
(29, 2, 'Login', 'User logged in as manager', '2026-12-29 15:21:06'),
(30, 2, 'Logout', 'User signed out.', '2026-12-29 15:29:11'),
(31, 2, 'Login', 'User logged in as manager', '2026-12-29 15:35:28'),
(32, 2, 'Logout', 'User signed out.', '2026-12-29 16:01:42'),
(33, 3, 'Login', 'User logged in as employee', '2026-12-29 16:02:05'),
(34, 3, 'Logout', 'User signed out.', '2026-12-29 16:49:50'),
(35, 2, 'Login', 'User logged in as manager', '2026-12-29 16:50:11'),
(36, 2, 'Logout', 'User signed out.', '2026-12-29 17:49:59'),
(37, 2, 'Login', 'User logged in as manager', '2026-12-29 17:50:19'),
(38, 2, 'Logout', 'User signed out.', '2026-12-29 18:08:22'),
(39, 2, 'Login', 'User logged in as manager', '2026-12-29 18:08:46'),
(40, 3, 'Login', 'User logged in as employee', '2026-12-30 06:16:26'),
(41, 3, 'Logout', 'User signed out.', '2026-12-30 06:35:56'),
(42, 3, 'Login', 'User logged in as employee', '2026-12-30 06:36:47'),
(43, 3, 'Logout', 'User signed out.', '2026-12-30 06:37:42'),
(44, 1, 'Login', 'User logged in as admin', '2026-12-30 06:39:05'),
(45, 1, 'Logout', 'User signed out.', '2026-12-30 06:39:36'),
(46, 6, 'Login', 'User logged in as employee', '2026-12-30 06:39:54'),
(47, 6, 'Task Postponed', 'Shreya postponed \'game\' (1 deliverables) from 2026-12-29 to 2027-01-01. Reason: Delay', '2026-12-30 06:42:42'),
(48, 6, 'Logout', 'User signed out.', '2026-12-30 06:52:53'),
(49, 6, 'Login', 'User logged in as employee', '2026-12-30 06:53:16'),
(50, 6, 'Logout', 'User signed out.', '2026-12-30 06:55:08'),
(51, 3, 'Login', 'User logged in as employee', '2026-12-30 06:55:27'),
(52, 1, 'Login', 'User logged in as admin', '2026-12-30 09:18:32');

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `contact_name` varchar(120) DEFAULT NULL,
  `contact_email` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `earnings`
--

CREATE TABLE `earnings` (
  `id` int(10) UNSIGNED NOT NULL,
  `submission_id` int(10) UNSIGNED NOT NULL,
  `task_id` int(10) UNSIGNED NOT NULL,
  `month_label` varchar(30) DEFAULT NULL,
  `employee_id` int(10) UNSIGNED NOT NULL,
  `approved_deliverables` int(10) UNSIGNED NOT NULL,
  `rate_per_deliverable` decimal(10,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_status` enum('Pending','Paid') NOT NULL DEFAULT 'Pending',
  `paid_at` datetime DEFAULT NULL,
  `billing_month` varchar(7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `manager_employees`
--

CREATE TABLE `manager_employees` (
  `id` int(10) UNSIGNED NOT NULL,
  `manager_id` int(10) UNSIGNED NOT NULL,
  `employee_id` int(10) UNSIGNED NOT NULL,
  `assigned_by` int(10) UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `manager_employees`
--

INSERT INTO `manager_employees` (`id`, `manager_id`, `employee_id`, `assigned_by`, `assigned_at`) VALUES
(1, 2, 3, 1, '2026-12-28 14:52:13'),
(2, 7, 4, 1, '2026-12-29 13:45:18'),
(3, 7, 6, 1, '2026-12-29 13:47:44');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `type` enum('task','submission','review','system') NOT NULL DEFAULT 'system',
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `link`, `is_read`, `created_at`) VALUES
(1, 3, 'New Task Assigned', 'You have been assigned: Skill dragon Logo Design (DD-2612-0E93). Deadline: 2026-12-31.', 'task', '/employee/tasks.php', 0, '2026-12-29 14:38:02'),
(2, 7, 'New Task to Monitor', 'Task DD-2612-0E93 (Skill dragon Logo Design) was allocated under your supervision.', 'task', '/manager/tasks.php', 0, '2026-12-29 14:38:02'),
(3, 6, 'New Task Assigned', 'You have been assigned: Project (DD-2612-283D). Deadline: 2026-12-30.', 'task', '/employee/tasks.php', 0, '2026-12-29 14:44:28'),
(4, 2, 'New Task to Monitor', 'Task DD-2612-283D (Project) was allocated under your supervision.', 'task', '/manager/tasks.php', 0, '2026-12-29 14:44:28'),
(5, 6, 'New Task Assigned', 'You have been assigned: game (DD-2612-366E). Deadline: 2026-12-29.', 'task', '/employee/tasks.php', 0, '2026-12-29 14:49:08'),
(6, 2, 'New Task to Monitor', 'Task DD-2612-366E (game) was allocated under your supervision.', 'task', '/manager/tasks.php', 1, '2026-12-29 14:49:08'),
(7, 6, 'Drive Link Shared', 'Manager shared/updated the Google Drive link for \'game\'.', 'task', '/employee/tasks.php', 0, '2026-12-29 16:54:13'),
(8, 2, 'Task Postponed', 'Shreya postponed \'game\' (1 deliverables) from 2026-12-29 to 2027-01-01. Reason: Delay', 'task', '/manager/tasks.php', 0, '2026-12-30 06:42:42'),
(9, 1, 'Task Postponed', 'Shreya postponed \'game\' (1 deliverables) from 2026-12-29 to 2027-01-01. Reason: Delay', 'task', '/admin/tasks.php', 0, '2026-12-30 06:42:42');

-- --------------------------------------------------------

--
-- Table structure for table `portfolios`
--

CREATE TABLE `portfolios` (
  `id` int(10) UNSIGNED NOT NULL,
  `employee_id` int(10) UNSIGNED NOT NULL,
  `task_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `work_url` varchar(500) NOT NULL,
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `client_name` varchar(150) DEFAULT NULL,
  `completion_date` date DEFAULT NULL,
  `preview_image_url` varchar(500) DEFAULT NULL,
  `review_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `review_feedback` text DEFAULT NULL,
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `portfolio_samples`
--

CREATE TABLE `portfolio_samples` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `client_name` varchar(255) DEFAULT NULL,
  `work_category` varchar(100) DEFAULT NULL,
  `completion_date` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `preview_image_url` varchar(500) DEFAULT NULL,
  `work_link` varchar(500) DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `name` varchar(30) NOT NULL,
  `slug` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `slug`) VALUES
(1, 'Founder / Admin', 'admin'),
(2, 'Manager', 'manager'),
(3, 'Employee / Intern', 'employee');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'company_name', 'DIGITAL DRAGON', '2026-12-28 14:52:13'),
(2, 'currency_symbol', '₹', '2026-12-28 14:52:13'),
(3, 'show_earnings_to_employees', '1', '2026-12-28 14:52:13');

-- --------------------------------------------------------

--
-- Table structure for table `submissions`
--

CREATE TABLE `submissions` (
  `id` int(10) UNSIGNED NOT NULL,
  `task_id` int(10) UNSIGNED NOT NULL,
  `employee_id` int(10) UNSIGNED NOT NULL,
  `deliverables_submitted` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `drive_link` varchar(500) NOT NULL,
  `notes` text DEFAULT NULL,
  `version_no` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `review_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `submission_reviews`
--

CREATE TABLE `submission_reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `submission_id` int(10) UNSIGNED NOT NULL,
  `manager_id` int(10) UNSIGNED NOT NULL,
  `decision` enum('Approved','Rejected') NOT NULL,
  `approved_deliverables` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `feedback` text DEFAULT NULL,
  `reviewed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(10) UNSIGNED NOT NULL,
  `task_code` varchar(30) NOT NULL,
  `title` varchar(200) NOT NULL,
  `client_name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `instructions` text NOT NULL,
  `assigned_employee_id` int(10) UNSIGNED NOT NULL,
  `assigned_manager_id` int(10) UNSIGNED NOT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `deliverables_count` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `estimated_hours` decimal(5,2) NOT NULL DEFAULT 2.00,
  `difficulty` tinyint(3) UNSIGNED NOT NULL DEFAULT 3,
  `allocation_date` date NOT NULL,
  `deadline` date NOT NULL,
  `time_slot` varchar(60) DEFAULT '09:00 AM - 06:00 PM',
  `priority` enum('Low','Normal','High','Urgent') NOT NULL DEFAULT 'Normal',
  `risk_level` enum('Low','Medium','High') NOT NULL DEFAULT 'Low',
  `rate_per_deliverable` decimal(10,2) NOT NULL DEFAULT 0.00,
  `supporting_link` varchar(500) DEFAULT NULL,
  `reference_link` varchar(500) DEFAULT NULL,
  `drive_link` varchar(500) DEFAULT NULL,
  `status` enum('Yet to Start','Acknowledged','Going to Start','In Progress','Completed','Postponed') NOT NULL DEFAULT 'Yet to Start',
  `acknowledged_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `postponed_from_date` date DEFAULT NULL,
  `postponed_to_date` date DEFAULT NULL,
  `postponed_reason` text DEFAULT NULL,
  `delivered_count` int(11) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `task_code`, `title`, `client_name`, `category`, `instructions`, `assigned_employee_id`, `assigned_manager_id`, `created_by`, `deliverables_count`, `estimated_hours`, `difficulty`, `allocation_date`, `deadline`, `time_slot`, `priority`, `risk_level`, `rate_per_deliverable`, `supporting_link`, `reference_link`, `drive_link`, `status`, `acknowledged_at`, `completed_at`, `created_at`, `updated_at`, `postponed_from_date`, `postponed_to_date`, `postponed_reason`, `delivered_count`, `notes`) VALUES
(1, 'DD-2612-0E93', 'Skill dragon Logo Design', 'Skill Dragon', 'editing', 'Complete soon', 3, 7, 1, 1, 2.00, 3, '2026-12-29', '2026-12-31', '09:00 AM - 06:00 PM', 'Low', 'Low', 500.00, NULL, NULL, NULL, 'Yet to Start', NULL, NULL, '2026-12-29 14:38:02', '2026-12-29 14:38:02', NULL, NULL, NULL, 0, NULL),
(2, 'DD-2612-283D', 'Project', 'Skill Dragon', 'editing', 'Soon', 6, 2, 1, 1, 2.00, 3, '2026-12-29', '2026-12-30', '09:00 AM - 06:00 PM', 'Urgent', 'Low', 500.00, NULL, NULL, NULL, 'Yet to Start', NULL, NULL, '2026-12-29 14:44:28', '2026-12-29 14:44:28', NULL, NULL, NULL, 0, NULL),
(3, 'DD-2612-366E', 'game', 'Skill Dragon', 'editing', 'yes', 6, 2, 1, 1, 2.00, 3, '2026-12-29', '2027-01-01', '09:00 AM - 06:00 PM', 'Low', 'Low', 500.00, NULL, NULL, NULL, 'Postponed', NULL, NULL, '2026-12-29 14:49:08', '2026-12-30 06:42:42', '2026-12-29', '2027-01-01', 'Delay', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_code` varchar(30) DEFAULT NULL,
  `role_id` tinyint(3) UNSIGNED NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `employment_type` enum('Full-Time','Part-Time','Intern','Freelancer') DEFAULT 'Full-Time',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `avatar_initials` varchar(5) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `joining_date` date DEFAULT NULL,
  `daily_target` int(11) NOT NULL DEFAULT 2,
  `default_rate` decimal(10,2) NOT NULL DEFAULT 500.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_code`, `role_id`, `full_name`, `email`, `password_hash`, `phone`, `designation`, `department`, `employment_type`, `status`, `avatar_initials`, `last_login_at`, `created_at`, `updated_at`, `joining_date`, `daily_target`, `default_rate`) VALUES
(1, 'ADM001', 1, 'Founder Admin', 'admin@digitaldragon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543210', 'Founder & CEO', 'Executive', 'Full-Time', 'active', 'FA', '2026-12-30 14:48:32', '2026-12-28 14:52:13', '2026-12-30 09:18:32', NULL, 2, 500.00),
(2, 'MAN002', 2, 'Vaishnavi Rao', 'manager@digitaldragon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543211', 'Operations Manager', 'Delivery', 'Full-Time', 'active', 'VR', '2026-12-29 23:38:46', '2026-12-28 14:52:13', '2026-12-29 18:08:46', NULL, 2, 500.00),
(3, 'INT003', 3, 'Akshaya Kumar', 'employee@digitaldragon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+91 9876543212', 'UI/UX Intern', 'Design', 'Intern', 'active', 'AK', '2026-12-30 12:25:27', '2026-12-28 14:52:13', '2026-12-30 06:55:27', NULL, 2, 500.00),
(4, NULL, 3, 'Riya', 'employee2@digitaldragon.com', '$2y$12$v/H3mFZo3XDeGsagYWqONeSu9K483zv5eI2STWdCBtSne7GpqGADO', '125465798', 'video editor', 'editing', 'Intern', 'inactive', 'R', NULL, '2026-12-29 13:45:18', '2026-12-29 13:48:50', NULL, 2, 500.00),
(6, NULL, 3, 'Shreya', 'employee3@digitaldragon.com', '$2y$12$HHWPDK/GN6Lnrwp5k/PdPu0unWSKKVeJBkbLO7CaES7LsProXcqVW', '4557897652', '', '', 'Full-Time', 'active', 'S', '2026-12-30 12:23:16', '2026-12-29 13:47:44', '2026-12-30 06:53:16', NULL, 2, 500.00),
(7, NULL, 2, 'Priya', 'manager1@digitaldragon.com', '$2y$12$j13YhlnHwZZWzKfe/QaNB.Z0o9A3X3CMSOpyaM7KvoKUgFzZreFDa', '1468962456', 'Manager', 'Delivery', 'Full-Time', 'active', 'P', NULL, '2026-12-29 13:49:54', '2026-12-29 14:35:46', NULL, 2, 400.00);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log_user` (`user_id`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `earnings`
--
ALTER TABLE `earnings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_earnings_submission` (`submission_id`),
  ADD KEY `idx_earnings_employee` (`employee_id`),
  ADD KEY `idx_earnings_task` (`task_id`);

--
-- Indexes for table `manager_employees`
--
ALTER TABLE `manager_employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_employee_single_manager` (`employee_id`),
  ADD KEY `idx_me_manager` (`manager_id`),
  ADD KEY `fk_me_admin` (`assigned_by`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_user_read` (`user_id`,`is_read`);

--
-- Indexes for table `portfolios`
--
ALTER TABLE `portfolios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_port_emp` (`employee_id`),
  ADD KEY `fk_port_task` (`task_id`);

--
-- Indexes for table `portfolio_samples`
--
ALTER TABLE `portfolio_samples`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_roles_slug` (`slug`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_settings_key` (`setting_key`);

--
-- Indexes for table `submissions`
--
ALTER TABLE `submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sub_task` (`task_id`),
  ADD KEY `idx_sub_employee` (`employee_id`),
  ADD KEY `idx_sub_status` (`review_status`);

--
-- Indexes for table `submission_reviews`
--
ALTER TABLE `submission_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_review_submission` (`submission_id`),
  ADD KEY `idx_rev_manager` (`manager_id`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tasks_code` (`task_code`),
  ADD KEY `idx_tasks_employee` (`assigned_employee_id`),
  ADD KEY `idx_tasks_manager` (`assigned_manager_id`),
  ADD KEY `idx_tasks_status` (`status`),
  ADD KEY `idx_tasks_risk` (`risk_level`),
  ADD KEY `idx_tasks_deadline` (`deadline`),
  ADD KEY `fk_tasks_creator` (`created_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role` (`role_id`),
  ADD KEY `idx_users_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `earnings`
--
ALTER TABLE `earnings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `manager_employees`
--
ALTER TABLE `manager_employees`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `portfolios`
--
ALTER TABLE `portfolios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `portfolio_samples`
--
ALTER TABLE `portfolio_samples`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `submission_reviews`
--
ALTER TABLE `submission_reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `earnings`
--
ALTER TABLE `earnings`
  ADD CONSTRAINT `fk_earn_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_earn_submission` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_earn_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `manager_employees`
--
ALTER TABLE `manager_employees`
  ADD CONSTRAINT `fk_me_admin` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_me_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_me_manager` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `portfolios`
--
ALTER TABLE `portfolios`
  ADD CONSTRAINT `fk_port_emp` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_port_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `submissions`
--
ALTER TABLE `submissions`
  ADD CONSTRAINT `fk_sub_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_sub_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `submission_reviews`
--
ALTER TABLE `submission_reviews`
  ADD CONSTRAINT `fk_rev_manager` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_rev_submission` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `fk_tasks_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_tasks_employee` FOREIGN KEY (`assigned_employee_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_tasks_manager` FOREIGN KEY (`assigned_manager_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
