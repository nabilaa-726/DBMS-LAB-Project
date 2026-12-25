USE smart_campus_db;

DELIMITER $$

DROP TRIGGER IF EXISTS trg_after_access_log_alert $$
CREATE TRIGGER trg_after_access_log_alert
AFTER INSERT ON access_logs
FOR EACH ROW
BEGIN
    DECLARE v_card_status VARCHAR(30) DEFAULT NULL;

    SELECT status INTO v_card_status
    FROM access_cards
    WHERE card_id = NEW.card_id
    LIMIT 1;

    IF NEW.decision <> 'ALLOW' OR v_card_status IN ('BLOCKED', 'LOST', 'INACTIVE') THEN
        INSERT INTO security_alerts (
            user_id,
            card_id,
            gate_id,
            alert_type,
            severity,
            message,
            status
        )
        VALUES (
            NEW.user_id,
            NEW.card_id,
            NEW.gate_id,
            IF(NEW.deny_reason = 'ANTI_PASSBACK', 'ANTI_PASSBACK', 'SUSPICIOUS_ACCESS'),
            IF(v_card_status = 'BLOCKED', 'HIGH', 'MEDIUM'),
            CONCAT(
                'Access ', NEW.decision,
                ' at gate_id=', NEW.gate_id,
                ' (reason: ', COALESCE(NEW.deny_reason, 'N/A'), ')'
            ),
            'OPEN'
        );
    END IF;
END $$


DROP TRIGGER IF EXISTS trg_after_access_log_status $$
CREATE TRIGGER trg_after_access_log_status
AFTER INSERT ON access_logs
FOR EACH ROW
BEGIN
    IF NEW.decision = 'ALLOW' AND NEW.card_id IS NOT NULL THEN
        IF NEW.direction = 'ENTRY' THEN
            UPDATE access_cards
            SET current_status = 'INSIDE',
                last_used_at = NEW.scanned_at
            WHERE card_id = NEW.card_id;
        ELSEIF NEW.direction = 'EXIT' THEN
            UPDATE access_cards
            SET current_status = 'OUTSIDE',
                last_used_at = NEW.scanned_at
            WHERE card_id = NEW.card_id;
        END IF;
    END IF;
END $$

-
DROP TRIGGER IF EXISTS trg_after_card_blocked $$
CREATE TRIGGER trg_after_card_blocked
AFTER UPDATE ON access_cards
FOR EACH ROW
BEGIN
    IF NEW.status = 'BLOCKED' AND (OLD.status IS NULL OR OLD.status <> 'BLOCKED') THEN
        INSERT IGNORE INTO blacklisted_cards (card_id, reason, is_active)
        VALUES (NEW.card_id, 'Card marked BLOCKED via trigger', 1);
    END IF;
END $$

DELIMITER ;