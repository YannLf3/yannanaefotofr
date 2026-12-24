-- Septième catégorie de la galerie : Portraits (réimportable sans doublon).
SET NAMES utf8mb4;
INSERT IGNORE INTO categories (code, position) VALUES ('portraits', 7);
INSERT IGNORE INTO category_translations (category_id, lang, name, slug)
  SELECT id, 'fr', 'Portraits', 'portraits' FROM categories WHERE code = 'portraits';
INSERT IGNORE INTO category_translations (category_id, lang, name, slug)
  SELECT id, 'en', 'Portraits', 'portraits' FROM categories WHERE code = 'portraits';
INSERT IGNORE INTO category_translations (category_id, lang, name, slug)
  SELECT id, 'es', 'Retratos', 'retratos' FROM categories WHERE code = 'portraits';
