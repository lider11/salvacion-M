-- CANDIDATO: ejecutar primero en una base QA separada. No cambia tablas H03.
CREATE TABLE IF NOT EXISTS requests_v2 (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  created_at DATETIME NOT NULL, nombre VARCHAR(100) NOT NULL,
  telefono VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  privacy_version VARCHAR(80) NOT NULL, consented_at DATETIME NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'nueva',
  INDEX idx_requests_v2_created (created_at), INDEX idx_requests_v2_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS request_limits_v2 (
  kind ENUM('phone','network') NOT NULL,
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  window_start DATETIME NOT NULL, request_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (kind, token_hash, window_start), INDEX idx_limits_v2_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
