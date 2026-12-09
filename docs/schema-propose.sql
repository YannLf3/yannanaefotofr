-- =============================================================================
-- « À Travers Nos Yeux » — PROPOSITION de schéma (phase 0)
-- =============================================================================
-- Ce fichier sert à valider le modèle. En phase 1/2 il sera découpé en
-- migrations numérotées dans database/migrations/ (001_users.sql, 002_…).
--
-- Cible : MySQL 8.0 ET MariaDB 10.11+ (Hostinger mutualisé sert en général
-- MariaDB, à vérifier en phase 1). D'où :
--   - collation utf8mb4_unicode_ci (utf8mb4_0900_ai_ci n'existe pas sous MariaDB) ;
--   - colonnes JSON + CHECK (JSON_VALID(...)) : JSON natif sous MySQL,
--     LONGTEXT validé sous MariaDB, même comportement côté PHP ;
--   - contraintes CHECK (appliquées par MySQL ≥ 8.0.16 et MariaDB ≥ 10.2).
--
-- Langues : colonne `lang` VARCHAR(5). La LISTE des langues autorisées vit
-- uniquement dans config/config.php ; la base ne vérifie que le FORMAT
-- ('fr', 'en', 'es', 'pt-BR'…). Aucun ENUM : ajouter une langue = 1 ligne de config.
--
-- Conventions : InnoDB partout, clés étrangères explicites, dates en DATETIME
-- (fuseau Europe/Paris fixé à la connexion PDO).
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- Suivi des migrations (utilisé par bin/migrate.php)
-- -----------------------------------------------------------------------------
CREATE TABLE schema_migrations (
  version    VARCHAR(64) NOT NULL,              -- nom du fichier, ex. '001_users'
  applied_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- -----------------------------------------------------------------------------
-- Blog. Un article est visible si status = 'published' ET published_at <= maintenant
-- (une date future = publication programmée, sans tâche planifiée).
-- -----------------------------------------------------------------------------
CREATE TABLE posts (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  status         VARCHAR(16)  NOT NULL DEFAULT 'draft',
  published_at   DATETIME     NULL,
  author_id      INT UNSIGNED NULL,
  cover_photo_id INT UNSIGNED NULL,
  version        INT UNSIGNED NOT NULL DEFAULT 1,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_posts_public (status, published_at),
  CONSTRAINT ck_posts_status    CHECK (status IN ('draft', 'published')),
  CONSTRAINT ck_posts_published CHECK (status = 'draft' OR published_at IS NOT NULL),
  CONSTRAINT fk_posts_author FOREIGN KEY (author_id)      REFERENCES users (id)  ON DELETE SET NULL,
  CONSTRAINT fk_posts_cover  FOREIGN KEY (cover_photo_id) REFERENCES photos (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE post_translations (
  post_id          INT UNSIGNED NOT NULL,
  lang             VARCHAR(5)   NOT NULL,
  slug             VARCHAR(160) NOT NULL,
  title            VARCHAR(200) NOT NULL,
  excerpt          VARCHAR(400) NULL,
  body             MEDIUMTEXT   NOT NULL,       -- format selon décision Q7
  meta_description VARCHAR(160) NULL,
  PRIMARY KEY (post_id, lang),
  UNIQUE KEY uq_post_slug (lang, slug),
  CONSTRAINT ck_post_lang CHECK (lang REGEXP '^[a-z]{2}(-[A-Z]{2})?$'),
  CONSTRAINT fk_post_tr FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tags (
  id         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  created_at DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tag_translations (
  tag_id SMALLINT UNSIGNED NOT NULL,
  lang   VARCHAR(5)        NOT NULL,
  name   VARCHAR(60)       NOT NULL,
  slug   VARCHAR(80)       NOT NULL,
  PRIMARY KEY (tag_id, lang),
  UNIQUE KEY uq_tag_slug (lang, slug),
  CONSTRAINT ck_tag_lang CHECK (lang REGEXP '^[a-z]{2}(-[A-Z]{2})?$'),
  CONSTRAINT fk_tag_tr FOREIGN KEY (tag_id) REFERENCES tags (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE post_tags (
  post_id INT UNSIGNED      NOT NULL,
  tag_id  SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, tag_id),
  KEY ix_post_tags_tag (tag_id, post_id),       -- filtre « articles du tag X »
  CONSTRAINT fk_pt_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_tag  FOREIGN KEY (tag_id)  REFERENCES tags (id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Messages du formulaire de contact. Aucune IP stockée.
-- read_at NULL = non lu. notified_at NULL = notification e-mail pas encore
-- partie (le cron retente : un SMTP en panne ne fait perdre aucun message).
-- -----------------------------------------------------------------------------
CREATE TABLE messages (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(120) NOT NULL,
  email       VARCHAR(190) NOT NULL,
  body        TEXT         NOT NULL,
  lang        VARCHAR(5)   NOT NULL,
  read_at     DATETIME     NULL,
  notified_at DATETIME     NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_messages_inbox (read_at, created_at),
  KEY ix_messages_notify (notified_at),
  CONSTRAINT ck_message_lang CHECK (lang REGEXP '^[a-z]{2}(-[A-Z]{2})?$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
