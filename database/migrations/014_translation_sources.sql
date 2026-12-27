-- -----------------------------------------------------------------------------
-- Traductions à revoir : pour chaque traduction, l'empreinte du texte français
-- qu'elle traduit (source_hash). Si le français change et pas la traduction, les
-- empreintes diffèrent et le BO le signale. `entity` = table de traductions.
-- Aucune ligne = traduction considérée à jour (contenus antérieurs à cette migration).
-- -----------------------------------------------------------------------------
CREATE TABLE translation_sources (
  entity           VARCHAR(32)  NOT NULL,
  entity_id        INT UNSIGNED NOT NULL,
  lang             VARCHAR(5)   NOT NULL,
  source_hash      CHAR(64)     NOT NULL,
  translation_hash CHAR(64)     NOT NULL,
  PRIMARY KEY (entity, entity_id, lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
