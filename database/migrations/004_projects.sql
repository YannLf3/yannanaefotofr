-- Migration 004_projects — extraite de docs/schema-propose.sql (validé en phase 0).
-- Exécutée par bin/migrate.php (ou importée dans phpMyAdmin via --export).

-- -----------------------------------------------------------------------------
-- Projets (récits photo). L'accueil affiche les 4 premiers projets publiés par
-- `position`. `category_label` est un libellé libre (« Reportage », « Faune »…),
-- distinct des 6 catégories de la galerie.
-- -----------------------------------------------------------------------------
CREATE TABLE projects (
  id             INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  status         VARCHAR(16)       NOT NULL DEFAULT 'draft',
  position       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  cover_photo_id INT UNSIGNED      NULL,
  version        INT UNSIGNED      NOT NULL DEFAULT 1,
  created_at     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_projects_listing (status, position),
  CONSTRAINT ck_projects_status CHECK (status IN ('draft', 'published')),
  CONSTRAINT fk_projects_cover FOREIGN KEY (cover_photo_id) REFERENCES photos (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE project_translations (
  project_id       INT UNSIGNED NOT NULL,
  lang             VARCHAR(5)   NOT NULL,
  slug             VARCHAR(120) NOT NULL,
  category_label   VARCHAR(40)  NOT NULL,       -- affiché en capitales sur la carte
  title            VARCHAR(160) NOT NULL,
  summary          VARCHAR(400) NOT NULL,       -- résumé de la carte
  story            MEDIUMTEXT   NULL,           -- récit ; format selon décision Q7 (blocs JSON ou Markdown)
  meta_description VARCHAR(160) NULL,
  PRIMARY KEY (project_id, lang),
  UNIQUE KEY uq_project_slug (lang, slug),
  CONSTRAINT ck_project_lang CHECK (lang REGEXP '^[a-z]{2}(-[A-Z]{2})?$'),
  CONSTRAINT fk_project_tr FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE project_photos (
  project_id INT UNSIGNED      NOT NULL,
  photo_id   INT UNSIGNED      NOT NULL,
  position   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (project_id, photo_id),
  KEY ix_project_photos_order (project_id, position),
  KEY ix_project_photos_photo (photo_id),       -- « cette photo est utilisée dans N projets » avant suppression
  CONSTRAINT fk_pp_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE,
  CONSTRAINT fk_pp_photo   FOREIGN KEY (photo_id)   REFERENCES photos (id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
