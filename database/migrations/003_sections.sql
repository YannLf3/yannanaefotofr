-- Migration 003_sections — extraite de docs/schema-propose.sql (validé en phase 0).
-- Exécutée par bin/migrate.php (ou importée dans phpMyAdmin via --export).

-- -----------------------------------------------------------------------------
-- Sections éditables (accueil, page Nous, éléments globaux).
-- Le FOND est en base, la FORME dans le code : config/sections.php déclare pour
-- chaque `code` la liste de ses champs (titre, paragraphe, citation, auteur…),
-- leur type et leur longueur max. Le BO génère ses formulaires à partir de cette
-- déclaration ; `content` ne peut contenir que ces clés (validé en PHP).
-- Exemples de codes : global.brand, home.hero, home.name_grid, home.about,
-- home.gallery, home.quote, home.projects, home.donate, about.intro,
-- about.yann, about.anae.
-- -----------------------------------------------------------------------------
CREATE TABLE sections (
  id         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code       VARCHAR(64)       NOT NULL,
  page       VARCHAR(32)       NOT NULL,        -- 'global', 'home', 'about' (regroupement dans le BO)
  photo_id   INT UNSIGNED      NULL,            -- image du bloc (photo encadrée, fond N&B, portrait…)
  version    INT UNSIGNED      NOT NULL DEFAULT 1,  -- verrou optimiste : pas d'écrasement silencieux
  updated_at DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  updated_by INT UNSIGNED      NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sections_code (code),
  CONSTRAINT fk_sections_photo FOREIGN KEY (photo_id)   REFERENCES photos (id) ON DELETE SET NULL,
  CONSTRAINT fk_sections_user  FOREIGN KEY (updated_by) REFERENCES users (id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE section_translations (
  section_id SMALLINT UNSIGNED NOT NULL,
  lang       VARCHAR(5)        NOT NULL,
  content    JSON              NOT NULL,        -- ex. home.quote : {"text": "…", "author": "Peter Adams"}
  updated_at DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (section_id, lang),
  CONSTRAINT ck_section_lang CHECK (lang REGEXP '^[a-z]{2}(-[A-Z]{2})?$'),
  CONSTRAINT ck_section_json CHECK (JSON_VALID(content)),
  CONSTRAINT fk_section_tr FOREIGN KEY (section_id) REFERENCES sections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
