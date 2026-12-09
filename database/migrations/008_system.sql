-- Migration 008_system — extraite de docs/schema-propose.sql (validé en phase 0).
-- Exécutée par bin/migrate.php (ou importée dans phpMyAdmin via --export).

-- -----------------------------------------------------------------------------
-- Technique
-- -----------------------------------------------------------------------------
-- Limites de débit (connexion BO, formulaire de contact). key_hash = HMAC de
-- l'IP avec un secret serveur : l'IP elle-même n'est jamais écrite.
CREATE TABLE rate_limits (
  bucket       VARCHAR(32)       NOT NULL,      -- 'login', 'contact'
  key_hash     BINARY(32)        NOT NULL,
  window_start DATETIME          NOT NULL,
  hits         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (bucket, key_hash),
  KEY ix_rate_limits_window (window_start)      -- purge des fenêtres expirées
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- État interne non éditable (dernier passage du cron, etc.).
CREATE TABLE system_state (
  name       VARCHAR(64)  NOT NULL,
  value      VARCHAR(255) NOT NULL,
  updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
