-- CRM V3: únicamente tablas nuevas. No se altera ni borra requests_v2.
CREATE TABLE IF NOT EXISTS crm_audit_v3 (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
 actor VARCHAR(64) NOT NULL,
 action VARCHAR(40) NOT NULL,
 previous_value VARCHAR(40) NULL,
 new_value VARCHAR(40) NULL,
 created_at DATETIME NOT NULL,
 INDEX idx_crm_v3_audit_request (request_id,created_at),
 INDEX idx_crm_v3_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS crm_login_limits_v3 (
 kind ENUM('network','user') NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 window_start DATETIME NOT NULL,
 attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (kind,token_hash,window_start),
 INDEX idx_crm_v3_login_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
