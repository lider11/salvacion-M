-- Numeral 4. Migración aditiva, primero QA. No modifica requests_v2 ni su estado legal.
CREATE TABLE IF NOT EXISTS crm_commercial_v1 (
 request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
 stage VARCHAR(32) NOT NULL DEFAULT 'nuevo',
 source VARCHAR(24) NOT NULL DEFAULT 'desconocido',
 campaign_code VARCHAR(48) NULL,
 first_contact_at DATETIME NULL,
 next_followup DATE NULL,
 fee_proposed DECIMAL(14,0) NULL,
 fee_contracted DECIMAL(14,0) NULL,
 collected DECIMAL(14,0) NULL,
 loss_reason VARCHAR(32) NULL,
 updated_at DATETIME NOT NULL,
 INDEX idx_crm_commercial_stage (stage),
 INDEX idx_crm_commercial_followup (next_followup),
 CONSTRAINT fk_crm_commercial_request FOREIGN KEY (request_id)
 REFERENCES requests_v2(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
