CREATE DATABASE IF NOT EXISTS dasw CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dasw;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS match_notes;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS late_requests;
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS report_rows;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS holidays;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS departments;

CREATE TABLE departments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  username VARCHAR(80) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('manager', 'staff') NOT NULL DEFAULT 'staff',
  department_id INT UNSIGNED NULL,
  position VARCHAR(80) NOT NULL DEFAULT '',
  active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  joined_on DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE settings (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
  advance_deadline TIME NOT NULL DEFAULT '08:00:00',
  actual_deadline TIME NOT NULL DEFAULT '17:00:00',
  reminder_lead_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Manila',
  announcement TEXT NOT NULL,
  weekend_sat_off TINYINT(1) NOT NULL DEFAULT 1,
  weekend_sun_off TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE holidays (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  holiday_date DATE NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  report_date DATE NOT NULL,
  type ENUM('advance', 'actual') NOT NULL,
  submitted_at DATETIME NOT NULL,
  UNIQUE KEY uq_user_date_type (user_id, report_date, type),
  CONSTRAINT fk_reports_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE report_rows (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id INT UNSIGNED NOT NULL,
  time_slot VARCHAR(40) NOT NULL,
  scope_of_work TEXT NOT NULL,
  qty VARCHAR(40) NOT NULL DEFAULT '',
  percent VARCHAR(20) NOT NULL DEFAULT '',
  remarks TEXT NOT NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_rows_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE attendance (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  attendance_date DATE NOT NULL,
  status ENUM('present', 'absent', 'leave', 'sick', 'half_day') NOT NULL,
  report_id INT UNSIGNED NULL,
  marked_by INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  marked_at DATETIME NOT NULL,
  UNIQUE KEY uq_user_date (user_id, attendance_date),
  CONSTRAINT fk_att_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_att_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE late_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  request_date DATE NOT NULL,
  reason TEXT NOT NULL,
  status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  manager_note VARCHAR(255) NULL,
  reviewed_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  reviewed_at DATETIME NULL,
  UNIQUE KEY uq_late_user_date (user_id, request_date),
  CONSTRAINT fk_late_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_late_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE match_notes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  note_date DATE NOT NULL,
  time_slot VARCHAR(40) NOT NULL DEFAULT '',
  note TEXT NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_match_note (user_id, note_date, time_slot),
  CONSTRAINT fk_match_notes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_match_notes_manager FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) NOT NULL DEFAULT '',
  ip_address VARCHAR(45) NOT NULL DEFAULT '',
  attempted_at DATETIME NOT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  INDEX idx_login_user_time (username, attempted_at),
  INDEX idx_login_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE attendance_days (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  attendance_date DATE NOT NULL,
  overtime TINYINT(1) NOT NULL DEFAULT 0,
  undertime TINYINT(1) NOT NULL DEFAULT 0,
  note VARCHAR(255) NULL,
  marked_by INT UNSIGNED NULL,
  marked_at DATETIME NOT NULL,
  UNIQUE KEY uq_user_date (user_id, attendance_date),
  CONSTRAINT fk_ad_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO settings (id, advance_deadline, actual_deadline, timezone, announcement) VALUES (
  1,
  '08:00:00',
  '17:00:00',
  'Asia/Manila',
  'ANNOUNCEMENT: Mandatory Daily Advance Report Requirement\n\nTo: All Staff / Team Members\nSubject: Important Notice: Daily Advance Report & Attendance Deadline\n\nPlease be reminded that the Daily Advance Report must be submitted on time every working day.\n\nPolicy Update: Moving forward, submitting your Daily Advance Report before the designated deadline is required to mark your attendance for the day.\n\nImportant: Failure to submit your Daily Advance Report prior to the deadline will result in \"No Attendance\" / marked absent for that day, regardless of your physical or online presence.\n\nIf you encounter any technical issues or unforeseen circumstances, please notify HR before the deadline.\n\nThank you for your cooperation and prompt compliance.'
);

INSERT INTO users (name, username, password_hash, role, department_id, active, joined_on) VALUES (
  'System Manager',
  'manager',
  '$2y$10$prOtHG4Punu7xyy0VP4HwOXXG0x5EFhZvfWTWDvbGKKsGYK7eiaHy',
  'manager',
  NULL,
  1,
  CURDATE()
);
