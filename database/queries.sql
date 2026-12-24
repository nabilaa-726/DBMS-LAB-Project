USE smart_campus_db;

-- 1. SELECT + GROUP BY: Role and anti-passback status headcount
SELECT user_role, current_status, COUNT(*) AS headcount
FROM users
GROUP BY user_role, current_status;

-- 2. JOIN: Access logs with user, identity code, card, and gate details
SELECT
  al.log_id,
  u.full_name,
  COALESCE(s.student_code, st.employee_code, 'N/A') AS identity_code,
  ac.card_uid,
  g.gate_code,
  al.direction,
  al.decision,
  COALESCE(al.deny_reason, '-') AS deny_reason,
  al.scanned_at
FROM access_logs al
JOIN users u ON al.user_id = u.user_id
JOIN access_cards ac ON al.card_id = ac.card_id
JOIN gates g ON al.gate_id = g.gate_id
LEFT JOIN students s ON u.user_id = s.user_id
LEFT JOIN staff st ON u.user_id = st.user_id
ORDER BY al.scanned_at DESC;

-- 3. JOIN: Active blacklisted cards & security alerts
SELECT
  bc.blacklist_id,
  ac.card_uid,
  u.full_name AS card_owner,
  bc.reason,
  sa.alert_type,
  sa.severity,
  i.status AS incident_status
FROM blacklisted_cards bc
JOIN access_cards ac ON bc.card_id = ac.card_id
JOIN users u ON ac.user_id = u.user_id
LEFT JOIN security_alerts sa ON sa.card_id = ac.card_id AND sa.resolved = 0
LEFT JOIN incidents i ON i.alert_id = sa.alert_id
WHERE bc.is_active = 1;

-- 4. JOIN: Unread notifications per user
SELECT
  n.notification_id,
  u.full_name,
  u.user_role,
  n.title,
  n.message,
  n.created_at
FROM notifications n
JOIN users u ON n.user_id = u.user_id
WHERE n.is_read = 0;

-- 5. VIEW: Current inside headcount
CREATE OR REPLACE VIEW v_inside_headcount AS
SELECT
  u.user_id,
  u.full_name,
  u.user_role,
  COALESCE(s.student_code, st.employee_code) AS code_no,
  u.current_status
FROM users u
LEFT JOIN students s ON u.user_id = s.user_id
LEFT JOIN staff st ON u.user_id = st.user_id
WHERE u.current_status = 'INSIDE';

-- 6. UPDATE examples
UPDATE notifications
SET is_read = 1
WHERE notification_id = 1;

UPDATE missed_exit_requests
SET status = 'APPROVED', reviewed_by_user_id = 5, reviewed_at = NOW()
WHERE request_id = 1;

-- 7. DELETE example (safe test cleanup)
DELETE FROM notifications
WHERE notification_id = 999999;