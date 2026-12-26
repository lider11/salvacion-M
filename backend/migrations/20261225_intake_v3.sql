-- MariaDB (Hostinger). Aplicar primero en QA; después en producción aprobada.
-- Adición no destructiva: los registros de V2 conservan su consentimiento original y valores NULL.
ALTER TABLE requests_v2
  ADD COLUMN IF NOT EXISTS email VARCHAR(254) NULL AFTER nombre,
  ADD COLUMN IF NOT EXISTS ciudad VARCHAR(100) NULL AFTER telefono,
  ADD COLUMN IF NOT EXISTS servicio VARCHAR(40) NULL AFTER ciudad,
  ADD COLUMN IF NOT EXISTS descripcion VARCHAR(500) NULL AFTER servicio,
  ADD COLUMN IF NOT EXISTS detalle_consented_at DATETIME NULL AFTER consented_at,
  MODIFY telefono VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL;
ALTER TABLE request_limits_v2
  MODIFY kind ENUM('phone','network','email') NOT NULL;
