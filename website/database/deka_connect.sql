-- DekaConnect MySQL schema for XAMPP / phpMyAdmin
-- Local import: http://localhost/phpmyadmin → Import this file
-- Or: C:\xampp\mysql\bin\mysql.exe -u root < database/deka_connect.sql
-- Online (ByetHost): select b17_42852923_deka_connect, then skip the CREATE DATABASE and USE lines below.

CREATE DATABASE IF NOT EXISTS `deka_connect`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `deka_connect`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `activity_log`;
DROP TABLE IF EXISTS `payroll_entries`;
DROP TABLE IF EXISTS `leave_requests`;
DROP TABLE IF EXISTS `employees`;
DROP TABLE IF EXISTS `work_orders`;
DROP TABLE IF EXISTS `purchase_orders`;
DROP TABLE IF EXISTS `sales_orders`;
DROP TABLE IF EXISTS `vendors`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `accounting_entries`;
DROP TABLE IF EXISTS `disbursements`;
DROP TABLE IF EXISTS `material_requests`;
DROP TABLE IF EXISTS `logistics`;
DROP TABLE IF EXISTS `warehouse`;
DROP TABLE IF EXISTS `projects`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `branches`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `branches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `city` VARCHAR(120) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(40) DEFAULT NULL,
  `job_title` VARCHAR(120) DEFAULT NULL,
  `role` ENUM('admin','accounting','employee') NOT NULL DEFAULT 'employee',
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_branch` (`branch_id`),
  CONSTRAINT `fk_users_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `projects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(190) NOT NULL,
  `client` VARCHAR(190) NOT NULL,
  `location` VARCHAR(190) DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'ongoing',
  `start_date` DATE DEFAULT NULL,
  `budget` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `material_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref` VARCHAR(40) NOT NULL,
  `request_type` VARCHAR(32) NOT NULL DEFAULT 'stock',
  `requested_by` INT UNSIGNED NOT NULL,
  `dept` VARCHAR(120) NOT NULL,
  `items` TEXT NOT NULL,
  `est_cost` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `priority` VARCHAR(32) NOT NULL DEFAULT 'medium',
  `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mr_ref` (`ref`),
  KEY `idx_mr_status` (`status`),
  CONSTRAINT `fk_mr_user` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_mr_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `logistics` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `direction` VARCHAR(16) NOT NULL,
  `ref` VARCHAR(40) NOT NULL,
  `vendor` VARCHAR(190) DEFAULT NULL,
  `destination` VARCHAR(190) DEFAULT NULL,
  `items` TEXT NOT NULL,
  `qty` DECIMAL(12,2) NOT NULL DEFAULT 1.00,
  `total_cost` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `order_date` DATE DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_logistics_ref` (`ref`),
  KEY `idx_logistics_dir` (`direction`,`status`),
  CONSTRAINT `fk_logistics_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_logistics_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `disbursements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref` VARCHAR(40) NOT NULL,
  `payee` VARCHAR(190) NOT NULL,
  `purpose` TEXT NOT NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `account_name` VARCHAR(190) DEFAULT NULL,
  `account_number` VARCHAR(64) DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `requested_by` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `date_disbursed` DATE DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_df_ref` (`ref`),
  CONSTRAINT `fk_df_user` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_df_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_no` VARCHAR(40) NOT NULL,
  `client` VARCHAR(190) NOT NULL,
  `project_id` INT UNSIGNED DEFAULT NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'unpaid',
  `due_date` DATE DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoice_no` (`invoice_no`),
  CONSTRAINT `fk_inv_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_inv_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `accounting_entries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entry_date` DATE NOT NULL,
  `account` VARCHAR(120) NOT NULL,
  `type` VARCHAR(16) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `ref` VARCHAR(40) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_acct_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `warehouse` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku` VARCHAR(64) NOT NULL,
  `item_name` VARCHAR(190) NOT NULL,
  `qty` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `unit` VARCHAR(24) NOT NULL DEFAULT 'pc',
  `location` VARCHAR(190) DEFAULT NULL,
  `branch_id` INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_warehouse_sku` (`sku`),
  CONSTRAINT `fk_wh_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_msg_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(190) NOT NULL,
  `details` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_created` (`created_at`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `branches` (`id`, `name`, `city`) VALUES
  (1, 'Bacolod HQ', 'Bacolod'),
  (2, 'Iloilo', 'Iloilo'),
  (3, 'Palawan', 'Puerto Princesa'),
  (4, 'Makati', 'Makati');

-- Demo passwords: dekaadmin / dekaaccount / deka123
INSERT INTO `users` (`id`, `email`, `password_hash`, `name`, `role`, `branch_id`, `is_active`) VALUES
  (1, 'admin@dekasales.com', '$2y$10$trG.YW3cv.BoLtg97thEI.VQfxEErTgAbNer7ibSziUmqeCDU5dfe', 'Maria Santos', 'admin', 1, 1),
  (2, 'accounting@dekasales.com', '$2y$10$zSNLRFj.C3WxUVVaUianAeSklLgD4epUkGuyFifwOEMLz/3j2ViDS', 'Rico Villanueva', 'accounting', 1, 1),
  (3, 'juan.delacruz@dekasales.com', '$2y$10$rWb3W.B5/siFIMtLENzxv.8/dAvRYrp0Y4IdwYKu9Kzb04PxYtfma', 'Juan Dela Cruz', 'employee', 1, 1),
  (4, 'ana.reyes@dekasales.com', '$2y$10$rWb3W.B5/siFIMtLENzxv.8/dAvRYrp0Y4IdwYKu9Kzb04PxYtfma', 'Ana Reyes', 'employee', 2, 1);

INSERT INTO `projects` (`id`, `name`, `client`, `location`, `status`, `start_date`, `budget`) VALUES
  (1, 'Wilcon Depot — Pila, Laguna', 'Wilcon Depot', 'Pila, Laguna', 'completed', '2025-06-12', 4200000.00),
  (2, 'Wilcon Depot Mayamot', 'Wilcon Depot', 'Antipolo', 'ongoing', '2026-01-18', 3800000.00),
  (3, 'Cadiz City Public Market', 'LGU Cadiz', 'Cadiz City', 'ongoing', '2026-03-02', 2500000.00),
  (4, 'Riverside Medical Center HVAC', 'Riverside Medical Center', 'Bacolod', 'planning', '2026-09-01', 6100000.00);

INSERT INTO `warehouse` (`sku`, `item_name`, `qty`, `unit`, `location`, `branch_id`) VALUES
  ('AC-VRF-01', 'VRF Outdoor Unit 10HP', 6, 'unit', 'Bacolod warehouse', 1),
  ('FP-SPR-20', 'Sprinkler Head 1/2"', 240, 'pc', 'Bacolod warehouse', 1),
  ('SS-HOOD-03', 'Stainless Exhaust Hood 8ft', 4, 'unit', 'Iloilo warehouse', 2),
  ('EL-CB-60', '60A Circuit Breaker', 38, 'pc', 'Makati warehouse', 4),
  ('DU-GI-12', 'GI Duct 12"', 80, 'm', 'Bacolod warehouse', 1);

INSERT INTO `material_requests` (`ref`, `request_type`, `requested_by`, `dept`, `items`, `est_cost`, `priority`, `status`, `branch_id`) VALUES
  ('MR-2026-014', 'purchase', 3, 'MEP / Site', '2x VRF 10HP, copper pipes, insulation', 185000.00, 'high', 'pending', 1),
  ('MR-2026-013', 'stock', 4, 'Warehouse', 'Sprinkler heads, jockey pump gasket', 24000.00, 'medium', 'approved', 2),
  ('MR-2026-012', 'purchase', 3, 'Kitchen fab', 'Stainless sheets 304, 4x8, 1.5mm', 67000.00, 'urgent', 'pending', 1);

INSERT INTO `logistics` (`direction`, `ref`, `vendor`, `destination`, `items`, `qty`, `total_cost`, `order_date`, `status`, `branch_id`, `created_by`) VALUES
  ('incoming', 'IN-088', 'Koppel PH', NULL, 'VRF outdoor units', 2, 162000.00, '2026-09-02', 'in-transit', 1, 3),
  ('incoming', 'IN-087', 'Local steel', NULL, 'GI sheets for ducting', 40, 28000.00, '2026-08-28', 'delivered', 1, 3),
  ('outgoing', 'OUT-054', NULL, 'Wilcon Mayamot', 'Exhaust hood + fire hose cabinets', 1, 0.00, '2026-09-04', 'scheduled', 1, 3),
  ('outgoing', 'OUT-053', NULL, 'Cadiz Public Market', 'Panel boards and breakers', 1, 0.00, '2026-08-30', 'delivered', 1, 3);

INSERT INTO `disbursements` (`ref`, `payee`, `purpose`, `amount`, `account_name`, `account_number`, `status`, `requested_by`, `branch_id`, `date_disbursed`) VALUES
  ('DF-041', 'Metro Steel Trading', 'GI sheets for Cadiz ducts', 28000.00, 'Metro Steel Trading', '0012-3344-89', 'pending', 3, 1, NULL),
  ('DF-040', 'Juan Dela Cruz', 'Site petty cash — Mayamot', 8000.00, 'Juan Dela Cruz', '0919-991-0946', 'released', 3, 1, '2026-09-01');

INSERT INTO `invoices` (`invoice_no`, `client`, `project_id`, `amount`, `status`, `due_date`, `created_by`) VALUES
  ('INV-2026-018', 'Wilcon Depot', 2, 950000.00, 'unpaid', '2026-09-30', 2),
  ('INV-2026-017', 'LGU Cadiz', 3, 420000.00, 'partial', '2026-09-15', 2),
  ('INV-2026-016', 'Wilcon Depot', 1, 1100000.00, 'paid', '2026-08-20', 2);

INSERT INTO `accounting_entries` (`entry_date`, `account`, `type`, `description`, `amount`, `ref`, `created_by`) VALUES
  ('2026-09-01', 'Accounts Receivable', 'debit', 'Progress billing Mayamot', 950000.00, 'INV-2026-018', 2),
  ('2026-08-20', 'Cash', 'debit', 'Collection Wilcon Laguna', 1100000.00, 'INV-2026-016', 2),
  ('2026-08-20', 'Accounts Receivable', 'credit', 'Collection Wilcon Laguna', 1100000.00, 'INV-2026-016', 2),
  ('2026-09-01', 'Petty Cash', 'credit', 'Site petty cash release', 8000.00, 'DF-040', 2);

INSERT INTO `messages` (`user_id`, `body`) VALUES
  (1, 'Reminder: submit material requests before Thursday for weekend deliveries.'),
  (2, 'INV-2026-018 is waiting for client confirmation.'),
  (3, 'Mayamot site needs the VRF units by Friday.');

INSERT INTO `activity_log` (`user_id`, `action`, `details`) VALUES
  (1, 'System seeded', 'MySQL DekaConnect database initialized'),
  (3, 'Created material request', 'MR-2026-014'),
  (2, 'Created invoice', 'INV-2026-018');

CREATE TABLE `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(190) NOT NULL,
  `contact` VARCHAR(120) DEFAULT NULL,
  `email` VARCHAR(190) DEFAULT NULL,
  `phone` VARCHAR(40) DEFAULT NULL,
  `city` VARCHAR(120) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vendors` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(190) NOT NULL,
  `contact` VARCHAR(120) DEFAULT NULL,
  `phone` VARCHAR(40) DEFAULT NULL,
  `category` VARCHAR(120) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sales_orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref` VARCHAR(40) NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `project_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(190) NOT NULL,
  `amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(32) NOT NULL DEFAULT 'quotation',
  `order_date` DATE DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_so_ref` (`ref`),
  CONSTRAINT `fk_so_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_so_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_so_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase_orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref` VARCHAR(40) NOT NULL,
  `vendor_id` INT UNSIGNED NOT NULL,
  `items` TEXT NOT NULL,
  `amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
  `order_date` DATE DEFAULT NULL,
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_po_ref` (`ref`),
  CONSTRAINT `fk_po_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`),
  CONSTRAINT `fk_po_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_po_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `work_orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref` VARCHAR(40) NOT NULL,
  `project_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(190) NOT NULL,
  `crew` VARCHAR(190) DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
  `due_date` DATE DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wo_ref` (`ref`),
  CONSTRAINT `fk_wo_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_wo_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employees` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) DEFAULT NULL,
  `phone` VARCHAR(40) DEFAULT NULL,
  `job_title` VARCHAR(120) DEFAULT NULL,
  `department` VARCHAR(120) DEFAULT NULL,
  `salary` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `hire_date` DATE DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'active',
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_emp_user` (`user_id`),
  CONSTRAINT `fk_emp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_emp_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `leave_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `type` VARCHAR(32) NOT NULL DEFAULT 'vacation',
  `reason` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_leave_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payroll_entries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `period` VARCHAR(32) NOT NULL,
  `basic_pay` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `deductions` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `net_pay` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
  `paid_at` DATE DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_pay_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customers` (`name`, `contact`, `email`, `phone`, `city`) VALUES
  ('Wilcon Depot', 'Procurement Desk', 'orders@wilcon.example', '0288631111', 'Antipolo'),
  ('LGU Cadiz', 'City Engineer', 'engineering@cadiz.example', '0344882211', 'Cadiz City'),
  ('Riverside Medical Center', 'Facilities', 'facilities@riverside.example', '0344339900', 'Bacolod');

INSERT INTO `vendors` (`name`, `contact`, `phone`, `category`) VALUES
  ('Koppel PH', 'Sales desk', '0288123344', 'HVAC'),
  ('Metro Steel Trading', 'Warehouse', '0344332211', 'Fabrication'),
  ('Tyco Fire Supply', 'Counter', '0287991100', 'Fire protection');

INSERT INTO `sales_orders` (`ref`, `customer_id`, `project_id`, `title`, `amount`, `status`, `order_date`, `created_by`) VALUES
  ('SO-2026-021', 1, 2, 'Mayamot HVAC package', 950000.00, 'invoiced', '2026-08-28', 2),
  ('SO-2026-022', 2, 3, 'Cadiz market electrical', 420000.00, 'confirmed', '2026-09-01', 2),
  ('SO-2026-023', 3, 4, 'Riverside chiller proposal', 1850000.00, 'quotation', '2026-09-05', 1);

INSERT INTO `purchase_orders` (`ref`, `vendor_id`, `items`, `amount`, `status`, `order_date`, `branch_id`, `created_by`) VALUES
  ('PO-2026-011', 1, '2x VRF 10HP outdoor units', 162000.00, 'ordered', '2026-09-02', 1, 3),
  ('PO-2026-012', 2, 'GI sheets and angle bars', 28000.00, 'received', '2026-08-28', 1, 3),
  ('PO-2026-013', 3, 'Sprinkler heads and alarm valves', 54000.00, 'draft', '2026-09-06', 1, 1);

INSERT INTO `work_orders` (`ref`, `project_id`, `title`, `crew`, `status`, `due_date`, `created_by`) VALUES
  ('WO-2026-008', 2, 'Install VRF branch boxes — Mayamot', 'Juan / MEP', 'in-progress', '2026-09-12', 3),
  ('WO-2026-009', 3, 'Fabricate kitchen hoods — Cadiz', 'Fab shop', 'queued', '2026-09-18', 3),
  ('WO-2026-007', 1, 'Punchlist Laguna store', 'Iloilo crew', 'completed', '2026-08-15', 4);

INSERT INTO `employees` (`user_id`, `name`, `email`, `phone`, `job_title`, `department`, `salary`, `hire_date`, `status`, `branch_id`) VALUES
  (1, 'Maria Santos', 'admin@dekasales.com', '09179110001', 'Administrator', 'Management', 45000.00, '2018-03-01', 'active', 1),
  (2, 'Rico Villanueva', 'accounting@dekasales.com', '09179110002', 'Accountant', 'Finance', 32000.00, '2020-06-15', 'active', 1),
  (3, 'Juan Dela Cruz', 'juan.delacruz@dekasales.com', '09179110003', 'Field technician', 'Operations', 22000.00, '2022-01-10', 'active', 1),
  (4, 'Ana Reyes', 'ana.reyes@dekasales.com', '09179110004', 'Site coordinator', 'Operations', 24000.00, '2023-04-02', 'active', 2);

INSERT INTO `leave_requests` (`employee_id`, `start_date`, `end_date`, `type`, `reason`, `status`) VALUES
  (3, '2026-09-18', '2026-09-19', 'vacation', 'Family event', 'pending'),
  (4, '2026-08-12', '2026-08-13', 'sick', 'Clinic visit', 'approved');

INSERT INTO `payroll_entries` (`employee_id`, `period`, `basic_pay`, `deductions`, `net_pay`, `status`, `paid_at`, `created_by`) VALUES
  (3, '2026-08', 22000.00, 1800.00, 20200.00, 'paid', '2026-08-30', 2),
  (4, '2026-08', 24000.00, 1950.00, 22050.00, 'paid', '2026-08-30', 2),
  (3, '2026-09', 22000.00, 1800.00, 20200.00, 'draft', NULL, 2);
