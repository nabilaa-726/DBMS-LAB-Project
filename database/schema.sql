CREATE DATABASE IF NOT EXISTS smart_campus_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE smart_campus_db;

CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NULL,
  user_role ENUM('Admin', 'Student', 'Faculty', 'Staff', 'Security') NOT NULL DEFAULT 'Student',
  current_status ENUM('OUTSIDE', 'INSIDE') NOT NULL DEFAULT 'OUTSIDE',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS students (
  student_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  student_code VARCHAR(30) NOT NULL UNIQUE,
  department VARCHAR(80) NOT NULL,
  batch VARCHAR(20),
  CONSTRAINT fk_students_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS staff (
  staff_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  employee_code VARCHAR(30) NOT NULL UNIQUE,
  department VARCHAR(80) NOT NULL,
  designation VARCHAR(80) NOT NULL,
  CONSTRAINT fk_staff_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS faculty (
  faculty_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  faculty_code VARCHAR(30) NOT NULL UNIQUE,
  department VARCHAR(80) NOT NULL,
  designation VARCHAR(80) NOT NULL,
  CONSTRAINT fk_faculty_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS gates (
  gate_id INT AUTO_INCREMENT PRIMARY KEY,
  gate_code VARCHAR(25) NOT NULL UNIQUE,
  gate_name VARCHAR(100) NOT NULL,
  building VARCHAR(80) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS access_cards (
  card_id INT AUTO_INCREMENT PRIMARY KEY,
  card_uid VARCHAR(64) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  status ENUM('ACTIVE', 'BLOCKED', 'LOST', 'EXPIRED') NOT NULL DEFAULT 'ACTIVE',
  issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NULL,
  CONSTRAINT fk_cards_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS blacklisted_cards (
  blacklist_id INT AUTO_INCREMENT PRIMARY KEY,
  card_id INT NOT NULL UNIQUE,
  reason VARCHAR(255) NOT NULL,
  blacklisted_by_user_id INT NULL,
  blacklisted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_blacklist_card
    FOREIGN KEY (card_id) REFERENCES access_cards(card_id)
    ON DELETE CASCADE,
  CONSTRAINT fk_blacklist_actor
    FOREIGN KEY (blacklisted_by_user_id) REFERENCES users(user_id)
    ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS access_logs (
  log_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  card_id INT NOT NULL,
  user_id INT NOT NULL,
  gate_id INT NOT NULL,
  direction ENUM('ENTRY', 'EXIT') NOT NULL,
  decision ENUM('ALLOW', 'DENY') NOT NULL,
  deny_reason VARCHAR(160) NULL,
  scanned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logs_card
    FOREIGN KEY (card_id) REFERENCES access_cards(card_id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_logs_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_logs_gate
    FOREIGN KEY (gate_id) REFERENCES gates(gate_id)
    ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS visitors (
  visitor_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(25) NOT NULL,
  national_id_or_passport VARCHAR(50) UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS visitor_requests (
  request_id INT AUTO_INCREMENT PRIMARY KEY,
  visitor_id INT NOT NULL,
  host_user_id INT NOT NULL,
  gate_id INT NOT NULL,
  purpose VARCHAR(200) NOT NULL,
  visit_date DATE NOT NULL,
  approval_status ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
  reviewed_by_user_id INT NULL,
  reviewed_at DATETIME NULL,
  CONSTRAINT fk_vr_visitor
    FOREIGN KEY (visitor_id) REFERENCES visitors(visitor_id)
    ON DELETE CASCADE,
  CONSTRAINT fk_vr_host
    FOREIGN KEY (host_user_id) REFERENCES users(user_id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_vr_gate
    FOREIGN KEY (gate_id) REFERENCES gates(gate_id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_vr_reviewer
    FOREIGN KEY (reviewed_by_user_id) REFERENCES users(user_id)
    ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS temporary_passes (
  pass_id INT AUTO_INCREMENT PRIMARY KEY,
  request_id INT NOT NULL UNIQUE,
  pass_code VARCHAR(64) NOT NULL UNIQUE,
  valid_from DATETIME NOT NULL,
  valid_until DATETIME NOT NULL,
  status ENUM('ACTIVE', 'USED', 'EXPIRED', 'REVOKED') NOT NULL DEFAULT 'ACTIVE',
  CONSTRAINT fk_pass_request
    FOREIGN KEY (request_id) REFERENCES visitor_requests(request_id)
    ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS security_alerts (
  alert_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  card_id INT NULL,
  gate_id INT NOT NULL,
  alert_type ENUM('DUPLICATE_ENTRY', 'INVALID_EXIT', 'BLOCKED_CARD', 'REPEATED_DENY') NOT NULL,
  severity ENUM('LOW', 'MEDIUM', 'HIGH') NOT NULL DEFAULT 'MEDIUM',
  details VARCHAR(255) NOT NULL,
  resolved TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_alerts_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE SET NULL,
  CONSTRAINT fk_alerts_card
    FOREIGN KEY (card_id) REFERENCES access_cards(card_id)
    ON DELETE SET NULL,
  CONSTRAINT fk_alerts_gate
    FOREIGN KEY (gate_id) REFERENCES gates(gate_id)
    ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS incidents (
  incident_id INT AUTO_INCREMENT PRIMARY KEY,
  gate_id INT NOT NULL,
  alert_id BIGINT NULL,
  reported_by_user_id INT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('OPEN', 'INVESTIGATING', 'CLOSED') NOT NULL DEFAULT 'OPEN',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_incidents_gate
    FOREIGN KEY (gate_id) REFERENCES gates(gate_id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_incidents_alert
    FOREIGN KEY (alert_id) REFERENCES security_alerts(alert_id)
    ON DELETE SET NULL,
  CONSTRAINT fk_incidents_reporter
    FOREIGN KEY (reported_by_user_id) REFERENCES users(user_id)
    ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS missed_exit_requests (
  request_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  gate_id INT NOT NULL,
  estimated_exit_time DATETIME NOT NULL,
  reason VARCHAR(255) NOT NULL,
  status ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
  reviewed_by_user_id INT NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mer_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE,
  CONSTRAINT fk_mer_gate
    FOREIGN KEY (gate_id) REFERENCES gates(gate_id)
    ON DELETE RESTRICT,
  CONSTRAINT fk_mer_reviewer
    FOREIGN KEY (reviewed_by_user_id) REFERENCES users(user_id)
    ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS audit_logs (
  audit_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  actor_user_id INT NULL,
  action_type VARCHAR(80) NOT NULL,
  target_table VARCHAR(60) NOT NULL,
  target_id VARCHAR(60) NOT NULL,
  notes VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_actor
    FOREIGN KEY (actor_user_id) REFERENCES users(user_id)
    ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS notifications (
  notification_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  message VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE CASCADE
);


DROP INDEX IF EXISTS idx_access_logs_user_time ON access_logs;
CREATE INDEX idx_access_logs_user_time ON access_logs(user_id, scanned_at);

DROP INDEX IF EXISTS idx_access_logs_gate_decision ON access_logs;
CREATE INDEX idx_access_logs_gate_decision ON access_logs(gate_id, decision);

DROP INDEX IF EXISTS idx_alerts_resolved_time ON security_alerts;
CREATE INDEX idx_alerts_resolved_time ON security_alerts(resolved, created_at);

DROP INDEX IF EXISTS idx_notifications_user_read ON notifications;
CREATE INDEX idx_notifications_user_read ON notifications(user_id, is_read);