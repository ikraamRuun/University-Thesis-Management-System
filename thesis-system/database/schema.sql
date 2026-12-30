-- Thesis Management System: 12 tables. Import this file first, then seed.sql.
CREATE DATABASE thesis_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE thesis_db;

CREATE TABLE users (
  user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  sex ENUM('male','female') NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  profile_picture VARCHAR(255) NULL,
  user_type ENUM('admin','supervisor','student') NOT NULL DEFAULT 'student',
  user_status ENUM('active','inactive') NOT NULL DEFAULT 'inactive',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (user_type, user_status)
) ENGINE=InnoDB;

CREATE TABLE remember_tokens (
  token_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  selector CHAR(24) NOT NULL UNIQUE,
  validator_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  last_used_at DATETIME NULL,
  revoked_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (expires_at),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  reset_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NULL UNIQUE,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  issued_by INT UNSIGNED NULL,
  expires_at DATETIME NULL,
  used_at DATETIME NULL,
  revoked_at DATETIME NULL,
  open_flag TINYINT AS (IF(used_at IS NULL AND revoked_at IS NULL, 1, NULL)) STORED,
  UNIQUE (user_id, open_flag),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (issued_by) REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE theses (
  thesis_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_name VARCHAR(100) NOT NULL UNIQUE,
  research_area VARCHAR(100) NULL,
  keywords VARCHAR(255) NULL,
  supervisor_id INT UNSIGNED NULL,
  thesis_status ENUM('not_started','in_progress','ready_for_defense','completed') NOT NULL DEFAULT 'not_started',
  academic_year VARCHAR(9) NOT NULL,
  semester TINYINT UNSIGNED NOT NULL,
  ready_confirmed_by INT UNSIGNED NULL,
  ready_confirmed_at DATETIME NULL,
  defense_date DATE NULL,
  defense_outcome ENUM('passed','failed') NULL,
  defense_remarks TEXT NULL,
  completed_by INT UNSIGNED NULL,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (thesis_status),
  INDEX (academic_year, semester),
  CHECK ((thesis_status = 'completed') = (completed_at IS NOT NULL)),
  CHECK (completed_at IS NULL OR IFNULL(defense_outcome, '') = 'passed'),
  CHECK (defense_outcome IS NULL OR ready_confirmed_at IS NOT NULL),
  CHECK (thesis_status <> 'ready_for_defense' OR ready_confirmed_at IS NOT NULL),
  FOREIGN KEY (supervisor_id) REFERENCES users(user_id) ON UPDATE CASCADE,
  FOREIGN KEY (ready_confirmed_by) REFERENCES users(user_id) ON UPDATE CASCADE,
  FOREIGN KEY (completed_by) REFERENCES users(user_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE thesis_students (
  thesis_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL UNIQUE,
  member_no TINYINT UNSIGNED NOT NULL,
  is_leader TINYINT(1) NOT NULL DEFAULT 0,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  leader_flag TINYINT AS (IF(is_leader = 1, 1, NULL)) STORED,
  PRIMARY KEY (thesis_id, student_id),
  UNIQUE (thesis_id, member_no),
  UNIQUE (thesis_id, leader_flag),
  CHECK (member_no BETWEEN 1 AND 4),
  CHECK (is_leader IN (0, 1)),
  FOREIGN KEY (thesis_id) REFERENCES theses(thesis_id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(user_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE topic_proposals (
  proposal_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thesis_id INT UNSIGNED NOT NULL,
  revision_no SMALLINT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  abstract TEXT NOT NULL,
  submitted_by INT UNSIGNED NOT NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  proposal_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  feedback TEXT NULL,
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  pending_flag TINYINT AS (IF(proposal_status = 'pending', 1, NULL)) STORED,
  approved_flag TINYINT AS (IF(proposal_status = 'approved', 1, NULL)) STORED,
  UNIQUE (thesis_id, revision_no),
  UNIQUE (thesis_id, pending_flag),
  UNIQUE (thesis_id, approved_flag),
  INDEX (proposal_status, submitted_at),
  CHECK ((proposal_status = 'pending') = (reviewed_at IS NULL)),
  CHECK (proposal_status <> 'rejected' OR feedback IS NOT NULL),
  FOREIGN KEY (thesis_id) REFERENCES theses(thesis_id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (submitted_by) REFERENCES users(user_id) ON UPDATE CASCADE,
  FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE submissions (
  submission_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thesis_id INT UNSIGNED NOT NULL,
  version_number INT UNSIGNED NOT NULL,
  uploaded_by INT UNSIGNED NOT NULL,
  stored_path VARCHAR(255) NOT NULL UNIQUE,
  original_filename VARCHAR(255) NOT NULL,
  file_size INT UNSIGNED NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (thesis_id, version_number),
  INDEX (thesis_id, uploaded_by),
  CHECK (version_number >= 1),
  CHECK (file_size > 0),
  FOREIGN KEY (thesis_id) REFERENCES theses(thesis_id) ON UPDATE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(user_id) ON UPDATE CASCADE,
  FOREIGN KEY (thesis_id, uploaded_by) REFERENCES thesis_students(thesis_id, student_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  review_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  submission_id INT UNSIGNED NOT NULL UNIQUE,
  reviewer_id INT UNSIGNED NOT NULL,
  decision ENUM('revision_required','approved','rejected') NOT NULL,
  comments TEXT NOT NULL,
  reviewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (submission_id) REFERENCES submissions(submission_id) ON UPDATE CASCADE,
  FOREIGN KEY (reviewer_id) REFERENCES users(user_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pages (
  page_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  slug VARCHAR(160) NOT NULL UNIQUE,
  content TEXT NOT NULL,
  menu_position ENUM('none','nav','sidebar','both') NOT NULL DEFAULT 'none',
  sort_order SMALLINT NOT NULL DEFAULT 0,
  page_status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (page_status, menu_position, sort_order),
  FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE announcements (
  announcement_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  target_role ENUM('all','admin','supervisor','student') NOT NULL DEFAULT 'all',
  announcement_status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (announcement_status, target_role, created_at),
  FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE settings (
  setting_key VARCHAR(50) PRIMARY KEY,
  setting_value VARCHAR(500) NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (updated_by) REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(50) NOT NULL,
  entity_type VARCHAR(30) NULL,
  entity_id INT UNSIGNED NULL,
  old_value VARCHAR(255) NULL,
  new_value VARCHAR(255) NULL,
  details TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (created_at),
  INDEX (user_id, created_at),
  INDEX (entity_type, entity_id, action),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;
