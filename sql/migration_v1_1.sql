-- DASW v1.1 migration (safe to re-run where possible)
USE dasw;

-- Working days / holidays
ALTER TABLE settings
  ADD COLUMN IF NOT EXISTS weekend_sat_off TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS weekend_sun_off TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS holidays (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  holiday_date DATE NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Attendance note (e.g. late request approval)
ALTER TABLE attendance
  ADD COLUMN IF NOT EXISTS note VARCHAR(255) NULL AFTER report_id;

-- Late Advance requests
CREATE TABLE IF NOT EXISTS late_requests (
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
