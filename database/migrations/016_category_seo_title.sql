-- -----------------------------------------------------------------------------
-- Titre d'une catégorie dans les résultats de recherche (balise <title>).
-- Vide : le nom de la catégorie est utilisé.
-- -----------------------------------------------------------------------------
ALTER TABLE category_translations
  ADD COLUMN seo_title VARCHAR(70) NULL AFTER intro;
