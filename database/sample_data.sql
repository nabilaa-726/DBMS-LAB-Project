USE smart_campus_db;

INSERT INTO users (full_name, email, password_hash, user_role, current_status) VALUES
  ('Mst Israt Jahan Nabila', 'nabila@uiu.ac.bd', NULL, 'Student', 'INSIDE'),
  ('Maliha Tabassum', 'maliha@uiu.ac.bd', NULL, 'Student', 'OUTSIDE'),
  ('Rezwan Islam Malek', 'rezwan@uiu.ac.bd', NULL, 'Student', 'OUTSIDE'),
  ('Dr. Tariq Mahmud', 'tariq@uiu.ac.bd', NULL, 'Staff', 'INSIDE'),
  ('Security Officer Karim', 'security@uiu.ac.bd', NULL, 'Security', 'OUTSIDE')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

INSERT INTO students (user_id, student_code, department, batch) VALUES
  (1, '0112430726', 'CSE', '243'),
  (2, '0112430057', 'CSE', '243'),
  (3, '0112430345', 'CSE', '243')
ON DUPLICATE KEY UPDATE department = VALUES(department);

INSERT INTO staff (user_id, employee_code, department, designation) VALUES
  (4, 'EMP-101', 'CSE', 'Associate Professor'),
  (5, 'SEC-204', 'Campus Security', 'Access Control Officer')
ON DUPLICATE KEY UPDATE designation = VALUES(designation);

INSERT INTO gates (gate_code, gate_name, building, is_active) VALUES
  ('GATE-MAIN', 'Main Entrance Gate', 'Admin Block', 1),
  ('GATE-LAB', 'DBMS Lab Gate', 'Academic Building', 1),
  ('GATE-LIB', 'Library Turnstile', 'Central Library', 1)
ON DUPLICATE KEY UPDATE gate_name = VALUES(gate_name);

INSERT INTO access_cards (card_uid, user_id, status, expires_at) VALUES
  ('RFID-0112430726', 1, 'ACTIVE', '2028-12-31 23:59:59'),
  ('RFID-0112430057', 2, 'ACTIVE', '2028-12-31 23:59:59'),
  ('RFID-0112430345', 3, 'BLOCKED', '2028-12-31 23:59:59'),
  ('RFID-EMP101', 4, 'ACTIVE', '2029-12-31 23:59:59')
ON DUPLICATE KEY UPDATE status = VALUES(status);

INSERT INTO blacklisted_cards (card_id, reason, blacklisted_by_user_id, is_active) VALUES
  (3, 'Reported lost / unauthorized scan attempt', 5, 1)
ON DUPLICATE KEY UPDATE reason = VALUES(reason);

INSERT INTO access_logs (card_id, user_id, gate_id, direction, decision, deny_reason) VALUES
  (1, 1, 1, 'ENTRY', 'ALLOW', NULL),
  (2, 2, 1, 'ENTRY', 'ALLOW', NULL),
  (2, 2, 1, 'EXIT', 'ALLOW', NULL),
  (3, 3, 2, 'ENTRY', 'DENY', 'Card is BLOCKED and blacklisted'),
  (4, 4, 2, 'ENTRY', 'ALLOW', NULL);

INSERT INTO visitors (full_name, phone, national_id_or_passport) VALUES
  ('Arif Hossain', '01711000111', 'NID-99887766')
ON DUPLICATE KEY UPDATE phone = VALUES(phone);

INSERT INTO visitor_requests (visitor_id, host_user_id, gate_id, purpose, visit_date, approval_status, reviewed_by_user_id, reviewed_at) VALUES
  (1, 1, 1, 'Lab project equipment demo', '2026-12-25', 'APPROVED', 5, '2026-12-25 09:00:00');

INSERT INTO temporary_passes (request_id, pass_code, valid_from, valid_until, status) VALUES
  (1, 'QR-PASS-20261225-01', '2026-12-25 09:00:00', '2026-12-25 17:00:00', 'ACTIVE')
ON DUPLICATE KEY UPDATE status = VALUES(status);

INSERT INTO security_alerts (user_id, card_id, gate_id, alert_type, severity, details, resolved) VALUES
  (3, 3, 2, 'BLOCKED_CARD', 'HIGH', 'Attempted ENTRY at DBMS Lab Gate with blacklisted card', 0);
SET @alert_id = LAST_INSERT_ID();

INSERT INTO incidents (gate_id, alert_id, reported_by_user_id, title, description, status) VALUES
  (2, @alert_id, 5, 'Blocked Card Entry Attempt', 'Card RFID-0112430345 was denied at GATE-LAB.', 'OPEN');

INSERT INTO missed_exit_requests (user_id, gate_id, estimated_exit_time, reason, status) VALUES
  (1, 3, '2026-12-24 18:15:00', 'Forgot to tap card while exiting library', 'PENDING');

INSERT INTO audit_logs (actor_user_id, action_type, target_table, target_id, notes) VALUES
  (5, 'APPROVE_VISITOR_PASS', 'visitor_requests', '1', 'Issued temporary QR pass for 2026-12-25');

INSERT INTO notifications (user_id, title, message, is_read) VALUES
  (5, 'High Severity Card Alert', 'Blacklisted card RFID-0112430345 attempted ENTRY at GATE-LAB.', 0),
  (1, 'Visitor Pass Approved', 'Your visitor request for Arif Hossain has been approved.', 0);