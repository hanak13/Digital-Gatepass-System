-- Digital Gatepass System — Database Schema
-- Compatible with MySQL 5.7+ / MariaDB 10.4+
--
-- Import this file via phpMyAdmin or CLI:
--   mysql -u root -p db < db.sql

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user` varchar(100) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `class_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Sample data for table `classes`
-- Replace with your institution's actual classes/programmes
--

INSERT INTO `classes` (`id`, `class_name`) VALUES
(1, 'B.Sc Computer Science'),
(2, 'B.Sc Mathematics'),
(3, 'B.Sc Physics'),
(4, 'B.A English'),
(5, 'B.A History'),
(6, 'B.Com'),
(7, 'BBA'),
(8, 'BCA'),
(9, 'M.Sc Computer Science'),
(10, 'M.A English');

-- --------------------------------------------------------

--
-- Table structure for table `districts`
--

CREATE TABLE `districts` (
  `id` int(11) NOT NULL,
  `dist_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Sample data for table `districts`
-- Replace with districts/regions relevant to your area
--

INSERT INTO `districts` (`id`, `dist_name`) VALUES
(1, 'District A'),
(2, 'District B'),
(3, 'District C'),
(4, 'District D'),
(5, 'District E'),
(6, 'Local');

-- --------------------------------------------------------

--
-- Table structure for table `dynamic_tables`
--

CREATE TABLE `dynamic_tables` (
  `id` int(11) NOT NULL,
  `table_name` varchar(100) NOT NULL,
  `display_name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dynamic_table_audit_log`
--

CREATE TABLE `dynamic_table_audit_log` (
  `id` int(11) NOT NULL,
  `table_name` varchar(100) NOT NULL,
  `operation` enum('CREATE','UPDATE','DELETE','ALTER') NOT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_data`)),
  `performed_by` varchar(100) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dynamic_table_columns`
--

CREATE TABLE `dynamic_table_columns` (
  `id` int(11) NOT NULL,
  `table_id` int(11) NOT NULL,
  `column_name` varchar(100) NOT NULL,
  `display_name` varchar(200) NOT NULL,
  `data_type` varchar(50) NOT NULL,
  `max_length` int(11) DEFAULT NULL,
  `is_required` tinyint(1) DEFAULT 0,
  `is_unique` tinyint(1) DEFAULT 0,
  `default_value` varchar(255) DEFAULT NULL,
  `column_order` int(11) NOT NULL DEFAULT 0,
  `is_searchable` tinyint(1) DEFAULT 0,
  `is_filterable` tinyint(1) DEFAULT 0,
  `section_group` varchar(100) DEFAULT NULL,
  `allow_other` tinyint(1) DEFAULT 0,
  `help_text` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dynamic_table_relationships`
--

CREATE TABLE `dynamic_table_relationships` (
  `id` int(11) NOT NULL,
  `source_table_id` int(11) NOT NULL,
  `source_column_id` int(11) NOT NULL,
  `target_table_id` int(11) NOT NULL,
  `target_column_id` int(11) NOT NULL,
  `relationship_type` enum('one_to_one','one_to_many','many_to_many') NOT NULL,
  `on_delete_action` enum('CASCADE','SET_NULL','RESTRICT','NO_ACTION') DEFAULT 'RESTRICT',
  `on_update_action` enum('CASCADE','SET_NULL','RESTRICT','NO_ACTION') DEFAULT 'CASCADE',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `extended_logs`
--

CREATE TABLE `extended_logs` (
  `id` int(11) NOT NULL,
  `serial_no` varchar(20) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `roll_no` varchar(50) NOT NULL,
  `room_no` varchar(20) DEFAULT NULL,
  `class_name` varchar(100) NOT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `block_name` enum('Block A','Block B') NOT NULL,
  `hostel_type` enum('Boys Hostel','Girls Hostel') NOT NULL,
  `out_date` date NOT NULL,
  `out_time` time NOT NULL,
  `district` varchar(50) NOT NULL,
  `phone_no` varchar(15) NOT NULL,
  `parent_name` varchar(100) DEFAULT NULL COMMENT 'Parent or Guardian name',
  `parent_phone` varchar(15) DEFAULT NULL COMMENT 'Parent contact number',
  `in_time` time DEFAULT NULL,
  `in_date` date DEFAULT NULL COMMENT 'Date when returned',
  `expected_return_date` date DEFAULT NULL COMMENT 'Expected return date for Extended (EX) passes',
  `reason` text NOT NULL,
  `teacher_name` varchar(100) NOT NULL,
  `application_file` varchar(255) DEFAULT NULL,
  `supervisor_name` varchar(100) NOT NULL,
  `pass_type` enum('EX','DP','FV') NOT NULL,
  `pass_type_new` varchar(10) NOT NULL DEFAULT '',
  `status` enum('Out','Returned') DEFAULT 'Out',
  `auto_return` tinyint(1) DEFAULT 0 COMMENT '1 = auto-marked, 0 = manual',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gate_pass_requests`
--

CREATE TABLE `gate_pass_requests` (
  `id` int(11) NOT NULL,
  `request_serial` varchar(20) NOT NULL COMMENT 'Format: YYMMDDXXXX',
  `student_name` varchar(100) NOT NULL,
  `roll_no` varchar(50) NOT NULL,
  `room_no` varchar(20) DEFAULT NULL,
  `class_name` varchar(100) NOT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `block_name` enum('Block A','Block B') NOT NULL,
  `hostel_type` enum('Boys Hostel','Girls Hostel') NOT NULL,
  `phone_no` varchar(15) NOT NULL,
  `parent_contact` varchar(15) DEFAULT NULL,
  `parent_name` varchar(100) DEFAULT NULL COMMENT 'Parent/Guardian name',
  `parent_incharge_name` varchar(100) DEFAULT NULL COMMENT 'Parent or In-charge name (required for Girls Hostel)',
  `pass_type` varchar(10) NOT NULL COMMENT 'EX, DP, FV',
  `out_date` date DEFAULT NULL COMMENT 'Set by staff on approval',
  `out_time` time DEFAULT NULL COMMENT 'Set by staff on approval',
  `expected_return_date` date DEFAULT NULL COMMENT 'Set by staff on approval (EX only)',
  `expected_return_time` time DEFAULT NULL COMMENT 'Set by staff on approval',
  `district` varchar(50) NOT NULL,
  `reason` text NOT NULL,
  `dp_name` varchar(100) DEFAULT NULL COMMENT 'Deputy Principal name for approval (Girls Hostel)',
  `application_file` varchar(255) DEFAULT NULL,
  `student_photo` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Cancelled','Expired') NOT NULL DEFAULT 'Pending',
  `approved_by` varchar(100) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `return_time` time DEFAULT NULL COMMENT 'Day Pass expected return time',
  `approved_teacher` varchar(100) NOT NULL DEFAULT '' COMMENT 'Teacher who approved the pass'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hostel_blocks`
--

CREATE TABLE `hostel_blocks` (
  `id` int(11) NOT NULL,
  `hostel_type` varchar(50) NOT NULL COMMENT 'Boys Hostel or Girls Hostel',
  `block_code` varchar(10) NOT NULL COMMENT 'Short code like A, B, C',
  `block_name` varchar(100) NOT NULL COMMENT 'Display name like Block A',
  `capacity` int(11) DEFAULT NULL COMMENT 'Total bed capacity',
  `current_occupancy` int(11) DEFAULT 0 COMMENT 'Current students',
  `floor_count` int(11) DEFAULT NULL COMMENT 'Number of floors',
  `room_count` int(11) DEFAULT NULL COMMENT 'Total rooms',
  `warden_name` varchar(100) DEFAULT NULL,
  `warden_phone` varchar(15) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1 COMMENT '1=Active, 0=Inactive',
  `display_order` int(11) DEFAULT 0,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Default hostel blocks
--

INSERT INTO `hostel_blocks` (`id`, `hostel_type`, `block_code`, `block_name`, `capacity`, `current_occupancy`, `floor_count`, `room_count`, `warden_name`, `warden_phone`, `is_active`, `display_order`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Boys Hostel', 'A', 'Block A', NULL, 0, NULL, NULL, NULL, NULL, 1, 1, 'System', NOW(), NOW()),
(2, 'Boys Hostel', 'B', 'Block B', NULL, 0, NULL, NULL, NULL, NULL, 1, 2, 'System', NOW(), NOW()),
(3, 'Girls Hostel', 'A', 'Block A', NULL, 0, NULL, NULL, NULL, NULL, 1, 1, 'System', NOW(), NOW()),
(4, 'Girls Hostel', 'B', 'Block B', NULL, 0, NULL, NULL, NULL, NULL, 1, 2, 'System', NOW(), NOW());

-- --------------------------------------------------------

--
-- Table structure for table `pass_types`
--

CREATE TABLE `pass_types` (
  `id` int(11) NOT NULL,
  `pass_code` varchar(10) NOT NULL COMMENT 'Short code like EX, DP, FV, ML',
  `pass_name` varchar(100) NOT NULL COMMENT 'Full name like Extended Leave',
  `description` text DEFAULT NULL COMMENT 'Description of pass type',
  `is_active` tinyint(1) DEFAULT 1 COMMENT '1=Active, 0=Inactive',
  `requires_approval` tinyint(1) DEFAULT 1 COMMENT '1=Needs approval, 0=Auto approved',
  `max_duration_days` int(11) DEFAULT NULL COMMENT 'Maximum days allowed',
  `display_order` int(11) DEFAULT 0 COMMENT 'Order in dropdown',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Default pass types
--

INSERT INTO `pass_types` (`id`, `pass_code`, `pass_name`, `description`, `is_active`, `requires_approval`, `max_duration_days`, `display_order`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'EX', 'Extended Leave', 'Extended leave for multiple days', 1, 1, 30, 1, 'System', NOW(), NOW()),
(2, 'DP', 'Day Pass', 'Single day pass for local visits', 1, 1, 1, 2, 'System', NOW(), NOW()),
(3, 'FV', 'Faculty Visit', 'Visit with faculty member', 1, 1, 1, 3, 'System', NOW(), NOW());

-- --------------------------------------------------------

--
-- Table structure for table `programmes`
--

CREATE TABLE `programmes` (
  `id` int(11) NOT NULL,
  `prog_name` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Sample programmes — replace with your institution's actual programmes
--

INSERT INTO `programmes` (`id`, `prog_name`, `category`) VALUES
(1, 'B.Sc Computer Science', 'UG-Science'),
(2, 'B.Sc Mathematics', 'UG-Science'),
(3, 'B.Sc Physics', 'UG-Science'),
(4, 'B.A English', 'UG-Arts'),
(5, 'B.A History', 'UG-Arts'),
(6, 'B.Com', 'UG-Commerce'),
(7, 'BBA', 'UG-Commerce'),
(8, 'BCA', 'UG-Commerce'),
(9, 'M.Sc Computer Science', 'PG-Science'),
(10, 'M.A English', 'PG-Arts');

-- --------------------------------------------------------

--
-- Table structure for table `security_users`
--

CREATE TABLE `security_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `gate_location` varchar(100) DEFAULT 'Main Gate',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Default security user (password: security123 — CHANGE THIS after first login!)
--

INSERT INTO `security_users` (`id`, `username`, `password`, `full_name`, `gate_location`, `is_active`, `created_at`, `last_login`) VALUES
(1, 'security', '$2y$10$RD8ANwQw/Hu0xl2gFaRVm.VmaFYGvfwinnw25uCfdn4NxD1iNtG4i', 'Gate Security', 'Main Gate', 1, NOW(), NULL);

-- --------------------------------------------------------

--
-- Table structure for table `staff_users`
--

CREATE TABLE `staff_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','Staff') DEFAULT 'Staff',
  `hostel_type` enum('Boys Hostel','Girls Hostel') DEFAULT NULL,
  `block_name` enum('Block A','Block B') DEFAULT NULL,
  `one_device_mode` enum('enabled','disabled') DEFAULT 'enabled' COMMENT 'If enabled, user can only be logged in on one device',
  `session_token` varchar(64) DEFAULT NULL COMMENT 'Current active session token',
  `force_relogin` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Set to 1 by admin after assignment change — forces staff to re-login so session refreshes',
  `device_info` varchar(500) DEFAULT NULL COMMENT 'Last login device info',
  `last_login_ip` varchar(45) DEFAULT NULL COMMENT 'Last login IP address',
  `last_login_time` datetime DEFAULT NULL COMMENT 'Last login timestamp'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Default admin account (password: admin123 — CHANGE THIS after first login!)
-- Create additional staff via the Admin Dashboard after setup.
--

INSERT INTO `staff_users` (`id`, `username`, `password`, `role`, `hostel_type`, `block_name`, `one_device_mode`, `session_token`, `force_relogin`, `device_info`, `last_login_ip`, `last_login_time`) VALUES
(1, 'admin', '$2y$12$M4aYtFxLTG9BsDmfuthGMunn2.Yi1PzmHNyUq3/AY5322JscYAsfy', 'Admin', NULL, NULL, 'enabled', NULL, 0, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Default settings
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`) VALUES
(1, 'transparency', '0'),
(2, 'bg_login', 'default.jpg'),
(3, 'bg_dashboard', 'default.jpg');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `class_name` (`class_name`);

--
-- Indexes for table `districts`
--
ALTER TABLE `districts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_dist_name` (`dist_name`);

--
-- Indexes for table `dynamic_tables`
--
ALTER TABLE `dynamic_tables`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `table_name` (`table_name`),
  ADD KEY `idx_table_name` (`table_name`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- Indexes for table `dynamic_table_audit_log`
--
ALTER TABLE `dynamic_table_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_table_name` (`table_name`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `dynamic_table_columns`
--
ALTER TABLE `dynamic_table_columns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_table_id` (`table_id`),
  ADD KEY `idx_column_order` (`column_order`);

--
-- Indexes for table `dynamic_table_relationships`
--
ALTER TABLE `dynamic_table_relationships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_source_table` (`source_table_id`),
  ADD KEY `idx_target_table` (`target_table_id`),
  ADD KEY `dynamic_table_relationships_ibfk_2` (`source_column_id`),
  ADD KEY `dynamic_table_relationships_ibfk_4` (`target_column_id`);

--
-- Indexes for table `extended_logs`
--
ALTER TABLE `extended_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `serial_no` (`serial_no`),
  ADD KEY `idx_room_no` (`room_no`),
  ADD KEY `idx_expected_return` (`expected_return_date`,`status`,`pass_type`),
  ADD KEY `idx_out_date` (`out_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_pass_type` (`pass_type`),
  ADD KEY `idx_hostel_block` (`hostel_type`,`block_name`),
  ADD KEY `idx_student_search` (`student_name`(50),`roll_no`(20)),
  ADD KEY `idx_date_status` (`out_date`,`status`),
  ADD KEY `idx_staff_filter` (`hostel_type`,`block_name`,`out_date`),
  ADD KEY `idx_serial_no` (`serial_no`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_analytics_combo` (`out_date`,`hostel_type`,`block_name`,`status`),
  ADD KEY `idx_out_time` (`out_time`),
  ADD KEY `idx_overdue` (`pass_type`,`status`,`expected_return_date`),
  ADD KEY `idx_overdue_fast` (`pass_type`,`status`,`expected_return_date`,`hostel_type`,`block_name`);

--
-- Indexes for table `gate_pass_requests`
--
ALTER TABLE `gate_pass_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_serial` (`request_serial`),
  ADD KEY `status` (`status`),
  ADD KEY `roll_no` (`roll_no`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `idx_parent_incharge` (`parent_incharge_name`),
  ADD KEY `idx_dp_name` (`dp_name`),
  ADD KEY `fk_gate_pass_class` (`class_name`),
  ADD KEY `fk_gate_pass_district` (`district`),
  ADD KEY `fk_gate_pass_pass_type` (`pass_type`),
  ADD KEY `fk_gate_pass_approved_by` (`approved_by`);

--
-- Indexes for table `hostel_blocks`
--
ALTER TABLE `hostel_blocks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_hostel_block` (`hostel_type`,`block_code`),
  ADD KEY `idx_hostel_type` (`hostel_type`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_display_order` (`display_order`);

--
-- Indexes for table `pass_types`
--
ALTER TABLE `pass_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_pass_code` (`pass_code`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_display_order` (`display_order`);

--
-- Indexes for table `programmes`
--
ALTER TABLE `programmes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `security_users`
--
ALTER TABLE `security_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `staff_users`
--
ALTER TABLE `staff_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_session_token` (`session_token`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- AUTO_INCREMENT for dumped tables
--

ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

ALTER TABLE `districts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

ALTER TABLE `dynamic_tables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dynamic_table_audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dynamic_table_columns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dynamic_table_relationships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `extended_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `gate_pass_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `hostel_blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `pass_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `programmes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

ALTER TABLE `security_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `staff_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

ALTER TABLE `dynamic_table_columns`
  ADD CONSTRAINT `fk_dynamic_table_columns_table` FOREIGN KEY (`table_id`) REFERENCES `dynamic_tables` (`id`) ON DELETE CASCADE;

ALTER TABLE `dynamic_table_relationships`
  ADD CONSTRAINT `dynamic_table_relationships_ibfk_1` FOREIGN KEY (`source_table_id`) REFERENCES `dynamic_tables` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `dynamic_table_relationships_ibfk_2` FOREIGN KEY (`source_column_id`) REFERENCES `dynamic_table_columns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `dynamic_table_relationships_ibfk_3` FOREIGN KEY (`target_table_id`) REFERENCES `dynamic_tables` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `dynamic_table_relationships_ibfk_4` FOREIGN KEY (`target_column_id`) REFERENCES `dynamic_table_columns` (`id`) ON DELETE CASCADE;

ALTER TABLE `gate_pass_requests`
  ADD CONSTRAINT `fk_gate_pass_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `staff_users` (`username`) ON DELETE SET NULL ON UPDATE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
