USE smart_campus_db;


CREATE OR REPLACE VIEW vw_student_access_history AS
SELECT
    al.log_id,
    u.user_id,
    u.full_name,
    s.student_code,
    ac.card_uid,
    g.gate_code,
    g.gate_name,
    al.direction,
    al.decision,
    al.deny_reason,
    al.scanned_at
FROM access_logs al
JOIN users u ON al.user_id = u.user_id
LEFT JOIN students s ON u.user_id = s.user_id
LEFT JOIN access_cards ac ON al.card_id = ac.card_id
LEFT JOIN gates g ON al.gate_id = g.gate_id
WHERE u.user_role = 'Student';


CREATE OR REPLACE VIEW vw_daily_access_report AS
SELECT
    DATE(al.scanned_at) AS access_date,
    g.gate_code,
    SUM(CASE WHEN al.direction = 'ENTRY' AND al.decision = 'ALLOW' THEN 1 ELSE 0 END) AS allowed_entries,
    SUM(CASE WHEN al.direction = 'EXIT' AND al.decision = 'ALLOW' THEN 1 ELSE 0 END) AS allowed_exits,
    SUM(CASE WHEN al.decision <> 'ALLOW' THEN 1 ELSE 0 END) AS denied_attempts
FROM access_logs al
LEFT JOIN gates g ON al.gate_id = g.gate_id
GROUP BY DATE(al.scanned_at), g.gate_code;


CREATE OR REPLACE VIEW vw_occupancy_summary AS
SELECT
    COUNT(*) AS total_users,
    SUM(CASE WHEN current_status = 'INSIDE' THEN 1 ELSE 0 END) AS estimated_inside_count,
    SUM(CASE WHEN current_status = 'OUTSIDE' THEN 1 ELSE 0 END) AS estimated_outside_count
FROM users;


CREATE OR REPLACE VIEW vw_security_alerts_summary AS
SELECT
    alert_type,
    severity,
    resolved,
    COUNT(*) AS total_alerts
FROM security_alerts
GROUP BY alert_type, severity, resolved;