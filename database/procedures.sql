USE smart_campus_db;

DELIMITER $$


DROP PROCEDURE IF EXISTS sp_process_card_access $$
CREATE PROCEDURE sp_process_card_access (
    IN p_card_uid VARCHAR(100),
    IN p_gate_code VARCHAR(50),
    IN p_direction VARCHAR(10)
)
BEGIN
    DECLARE v_card_id INT DEFAULT NULL;
    DECLARE v_user_id INT DEFAULT NULL;
    DECLARE v_card_status VARCHAR(30) DEFAULT NULL;
    DECLARE v_current_status VARCHAR(30) DEFAULT NULL;
    DECLARE v_gate_id INT DEFAULT NULL;
    DECLARE v_decision VARCHAR(20) DEFAULT 'DENY';
    DECLARE v_deny_reason VARCHAR(100) DEFAULT NULL;

    SELECT card_id, user_id, status
INTO v_card_id, v_user_id, v_card_status
FROM access_cards
WHERE card_uid = p_card_uid
LIMIT 1;

IF v_user_id IS NOT NULL THEN
    SELECT current_status
    INTO v_current_status
    FROM users
    WHERE user_id = v_user_id
    LIMIT 1;
END IF;
   

    SELECT gate_id
    INTO v_gate_id
    FROM gates
    WHERE gate_code = p_gate_code
    LIMIT 1;

    IF v_card_id IS NULL THEN
        SET v_decision = 'DENY';
        SET v_deny_reason = 'INVALID_CARD';
    ELSEIF v_gate_id IS NULL THEN
        SET v_decision = 'DENY';
        SET v_deny_reason = 'INVALID_GATE';
    ELSEIF v_card_status <> 'ACTIVE' THEN
        SET v_decision = 'DENY';
        SET v_deny_reason = CONCAT('CARD_', v_card_status);
    ELSEIF p_direction = 'ENTRY' AND v_current_status = 'INSIDE' THEN
        SET v_decision = 'DENY';
        SET v_deny_reason = 'ANTI_PASSBACK';
    ELSEIF p_direction = 'EXIT' AND v_current_status = 'OUTSIDE' THEN
        SET v_decision = 'DENY';
        SET v_deny_reason = 'INVALID_EXIT';
    ELSE
        SET v_decision = 'ALLOW';
        SET v_deny_reason = NULL;
    END IF;

    INSERT INTO access_logs (
        user_id,
        card_id,
        gate_id,
        direction,
        decision,
        deny_reason,
        scanned_at
    )
    VALUES (
        v_user_id,
        v_card_id,
        v_gate_id,
        p_direction,
        v_decision,
        v_deny_reason,
        NOW()
    );

    SELECT v_decision AS decision, v_deny_reason AS deny_reason;
END $$


DROP PROCEDURE IF EXISTS sp_review_visitor_request $$
CREATE PROCEDURE sp_review_visitor_request (
    IN p_request_id INT,
    IN p_reviewer_user_id INT,
    IN p_new_status VARCHAR(20),
    IN p_pass_hours INT
)
BEGIN
    DECLARE v_visitor_id INT DEFAULT NULL;
    DECLARE v_pass_code VARCHAR(100);

    SELECT visitor_id INTO v_visitor_id
    FROM visitor_requests
    WHERE request_id = p_request_id
    LIMIT 1;

    UPDATE visitor_requests
    SET status = p_new_status,
        reviewed_by = p_reviewer_user_id,
        reviewed_at = NOW()
    WHERE request_id = p_request_id;

    IF p_new_status = 'APPROVED' AND v_visitor_id IS NOT NULL THEN
        SET v_pass_code = CONCAT('QR-', p_request_id, '-', UNIX_TIMESTAMP());
        INSERT INTO temporary_passes (
            request_id,
            visitor_id,
            pass_code,
            valid_from,
            valid_until,
            is_used,
            status
        )
        VALUES (
            p_request_id,
            v_visitor_id,
            v_pass_code,
            NOW(),
            DATE_ADD(NOW(), INTERVAL p_pass_hours HOUR),
            0,
            'ACTIVE'
        );
    END IF;
END $$


DROP PROCEDURE IF EXISTS sp_approve_missed_exit $$
CREATE PROCEDURE sp_approve_missed_exit (
    IN p_request_id INT,
    IN p_officer_user_id INT
)
BEGIN
    DECLARE v_user_id INT DEFAULT NULL;
    DECLARE v_card_id INT DEFAULT NULL;
    DECLARE v_gate_id INT DEFAULT NULL;

    SELECT user_id, card_id, gate_id
    INTO v_user_id, v_card_id, v_gate_id
    FROM missed_exit_requests
    WHERE request_id = p_request_id
    LIMIT 1;

    UPDATE missed_exit_requests
    SET status = 'APPROVED',
        reviewed_by = p_officer_user_id,
        reviewed_at = NOW()
    WHERE request_id = p_request_id;

    IF v_card_id IS NOT NULL THEN
        UPDATE access_cards
        SET current_status = 'OUTSIDE',
            last_used_at = NOW()
        WHERE card_id = v_card_id;
    END IF;

    INSERT INTO audit_logs (
        user_id,
        action,
        table_name,
        record_id,
        details,
        created_at
    )
    VALUES (
        p_officer_user_id,
        'APPROVE_MISSED_EXIT',
        'missed_exit_requests',
        p_request_id,
        CONCAT('Missed-exit approved for user_id=', COALESCE(v_user_id, 0), '; card set to OUTSIDE without deleting logs'),
        NOW()
    );
END $$

DELIMITER ;