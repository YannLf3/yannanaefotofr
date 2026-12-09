-- Migration 007_stats — extraite de docs/schema-propose.sql (validé en phase 0).
-- Exécutée par bin/migrate.php (ou importée dans phpMyAdmin via --export).

-- -----------------------------------------------------------------------------
-- Statistiques maison (RGPD, sans cookie, sans IP).
-- visitor_hash = HMAC-SHA256(IP + '|' + User-Agent, sel du jour). Le sel est
-- supprimé le lendemain : le hash devient impossible à recalculer, donc à relier
-- à une personne, et deux jours différents ne peuvent pas être rapprochés.
-- -----------------------------------------------------------------------------
CREATE TABLE daily_salts (
  day  DATE       NOT NULL,
  salt BINARY(32) NOT NULL,                     -- random_bytes(32), créé par INSERT IGNORE
  PRIMARY KEY (day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE visits (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  day           DATE            NOT NULL,
  path          VARCHAR(255)    NOT NULL,       -- chemin sans query string
  lang          VARCHAR(5)      NOT NULL,
  referrer_host VARCHAR(190)    NULL,           -- domaine référent seul ; NULL = direct ou interne
  device        VARCHAR(8)      NOT NULL,
  visitor_hash  BINARY(32)      NOT NULL,
  PRIMARY KEY (id),
  KEY ix_visits_day (day),
  CONSTRAINT ck_visits_device CHECK (device IN ('desktop', 'mobile', 'tablet'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
  id   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  day  DATE            NOT NULL,
  name VARCHAR(32)     NOT NULL,                -- liste blanche ; aujourd'hui seulement 'donate_click'
  path VARCHAR(255)    NOT NULL,                -- page où le bouton a été cliqué
  lang VARCHAR(5)      NOT NULL,
  PRIMARY KEY (id),
  KEY ix_events_day (day, name),
  CONSTRAINT ck_events_name CHECK (name IN ('donate_click'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Agrégats quotidiens, conservés après la purge des données brutes (13 mois).
-- Recalcul idempotent : DELETE du jour puis INSERT … SELECT, dans une transaction.
CREATE TABLE stats_daily (
  day       DATE         NOT NULL,
  dimension VARCHAR(16)  NOT NULL,              -- 'total', 'path', 'referrer', 'lang', 'device', 'event'
  value     VARCHAR(255) NOT NULL DEFAULT '',   -- '' pour 'total'
  views     INT UNSIGNED NOT NULL,
  visitors  INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (day, dimension, value),
  CONSTRAINT ck_stats_dimension CHECK (dimension IN ('total', 'path', 'referrer', 'lang', 'device', 'event'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
