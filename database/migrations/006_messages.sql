-- Migration 006_messages — extraite de docs/schema-propose.sql (validé en phase 0).
-- Exécutée par bin/migrate.php (ou importée dans phpMyAdmin via --export).

-- -----------------------------------------------------------------------------
-- Messages du formulaire de contact. Aucune IP stockée.
-- read_at NULL = non lu. Pas de notification e-mail (décision Q8) : les messages
-- se lisent uniquement dans le back office. Conservation : 12 mois (Q11).
-- -----------------------------------------------------------------------------
CREATE TABLE messages (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(120) NOT NULL,
  email       VARCHAR(190) NOT NULL,
  body        TEXT         NOT NULL,
  lang        VARCHAR(5)   NOT NULL,
  read_at     DATETIME     NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_messages_inbox (read_at, created_at),
  CONSTRAINT ck_message_lang CHECK (lang REGEXP '^[a-z]{2}(-[A-Z]{2})?$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
