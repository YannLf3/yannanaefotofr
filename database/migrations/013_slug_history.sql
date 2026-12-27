-- -----------------------------------------------------------------------------
-- Anciennes adresses (slugs) des pages : quand un slug change dans le BO, l'ancien
-- est gardé ici pour rediriger (301) vers l'adresse actuelle. `entity` est le nom
-- de la table de traductions (category_translations, post_translations…).
-- -----------------------------------------------------------------------------
CREATE TABLE slug_history (
  entity     VARCHAR(32)  NOT NULL,
  lang       VARCHAR(5)   NOT NULL,
  slug       VARCHAR(160) NOT NULL,
  entity_id  INT UNSIGNED NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (entity, lang, slug),
  KEY ix_slug_history_lookup (entity, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
