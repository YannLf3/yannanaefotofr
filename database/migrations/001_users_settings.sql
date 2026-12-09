-- Migration 001_users_settings — extraite de docs/schema-propose.sql (validé en phase 0).
-- Exécutée par bin/migrate.php (ou importée dans phpMyAdmin via --export).

-- -----------------------------------------------------------------------------
-- Comptes du back office (Yann, Anaé). Créés par bin/create-user.php,
-- jamais par un seed : aucun mot de passe dans le dépôt.
-- -----------------------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  email         VARCHAR(190)     NOT NULL,
  display_name  VARCHAR(80)      NOT NULL,
  password_hash VARCHAR(255)     NOT NULL,      -- password_hash($mdp, PASSWORD_ARGON2ID)
  failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until  DATETIME         NULL,          -- verrou temporaire (15 min) après 5 échecs
  last_login_at DATETIME         NULL,
  created_at    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Réglages clé/valeur. Les clés autorisées et leur règle de validation sont
-- déclarées dans config/settings.php (liste blanche) :
--   donation_url (https:// obligatoire), contact_email,
--   social_facebook, social_x, social_instagram (URL https ou vide).
-- -----------------------------------------------------------------------------
CREATE TABLE settings (
  name       VARCHAR(64)  NOT NULL,
  value      TEXT         NOT NULL,
  updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  updated_by INT UNSIGNED NULL,
  PRIMARY KEY (name),
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
