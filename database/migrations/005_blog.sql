-- Migration 005_blog — extraite de docs/schema-propose.sql (validé en phase 0).
-- Exécutée par bin/migrate.php (ou importée dans phpMyAdmin via --export).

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
