-- Migration 002_gallery — extraite de docs/schema-propose.sql (validé en phase 0).
-- Exécutée par bin/migrate.php (ou importée dans phpMyAdmin via --export).

-- -----------------------------------------------------------------------------
-- Catégories de la galerie : 6 catégories FIXES (le BO modifie leurs textes et
-- leur image, pas leur nombre : la galerie en bandes est dessinée pour 6).
-- `code` est l'identifiant stable utilisé par le code (couleur de l'onglet,
-- choisie parmi les tokens du design system selon la position).
-- -----------------------------------------------------------------------------
CREATE TABLE categories (
  id             TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code           VARCHAR(32)      NOT NULL,     -- 'montagne', 'nature', 'ville', 'monuments', 'animaux', 'littoral'
  position       TINYINT UNSIGNED NOT NULL,
  cover_photo_id INT UNSIGNED     NULL,         -- image de la bande N&B (FK ajoutée après `photos`)
  created_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_code (code),
  KEY ix_categories_position (position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE category_translations (
  category_id      TINYINT UNSIGNED NOT NULL,
  lang             VARCHAR(5)       NOT NULL,
  name             VARCHAR(80)      NOT NULL,
  slug             VARCHAR(100)     NOT NULL,
  intro            TEXT             NULL,       -- chapô de la page catégorie
  meta_description VARCHAR(160)     NULL,
  PRIMARY KEY (category_id, lang),
  UNIQUE KEY uq_category_slug (lang, slug),
  CONSTRAINT ck_category_lang CHECK (lang REGEXP '^[a-z]{2}(-[A-Z]{2})?$'),
  CONSTRAINT fk_category_tr FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Photos. Une ligne n'est insérée qu'APRÈS la génération réussie de toutes les
-- variantes (640/1280/2400 en WebP, + AVIF si dispo) : pas de photo « à moitié ».
-- Aucune métadonnée EXIF n'est stockée (vie privée : GPS des lieux de prise de vue).
-- category_id NULL = image hors galerie (photo d'une section, couverture d'article…).
-- -----------------------------------------------------------------------------
CREATE TABLE photos (
  id             INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  category_id    TINYINT UNSIGNED  NULL,
  file_key       CHAR(32)          NOT NULL,    -- bin2hex(random_bytes(16)) : nom des fichiers
  source_sha256  BINARY(32)        NOT NULL,    -- empreinte du fichier importé : détecte les doublons
  width          SMALLINT UNSIGNED NOT NULL,    -- dimensions du master ré-encodé
  height         SMALLINT UNSIGNED NOT NULL,
  dominant_color CHAR(7)           NOT NULL,    -- '#rrggbb', placeholder pendant le chargement
  has_avif       TINYINT(1)        NOT NULL DEFAULT 0,
  position       INT UNSIGNED      NOT NULL DEFAULT 0,  -- ordre dans la catégorie (tri glisser-déposer)
  is_visible     TINYINT(1)        NOT NULL DEFAULT 1,
  uploaded_by    INT UNSIGNED      NULL,
  created_at     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_photos_file_key (file_key),
  UNIQUE KEY uq_photos_source (source_sha256),
  KEY ix_photos_gallery (category_id, is_visible, position),   -- requête de la page catégorie
  CONSTRAINT ck_photos_color CHECK (dominant_color REGEXP '^#[0-9a-f]{6}$'),
  CONSTRAINT fk_photos_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT,
  CONSTRAINT fk_photos_user     FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE categories
  ADD CONSTRAINT fk_categories_cover FOREIGN KEY (cover_photo_id) REFERENCES photos (id) ON DELETE SET NULL;

CREATE TABLE photo_translations (
  photo_id INT UNSIGNED NOT NULL,
  lang     VARCHAR(5)   NOT NULL,
  alt      VARCHAR(250) NOT NULL,               -- texte alternatif (obligatoire en FR pour être visible)
  caption  VARCHAR(500) NULL,                   -- légende affichée dans la lightbox
  PRIMARY KEY (photo_id, lang),
  CONSTRAINT ck_photo_lang CHECK (lang REGEXP '^[a-z]{2}(-[A-Z]{2})?$'),
  CONSTRAINT fk_photo_tr FOREIGN KEY (photo_id) REFERENCES photos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
