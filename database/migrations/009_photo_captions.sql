-- Migration 009_photo_captions — lieu et date de prise de vue, affichés dans la
-- visionneuse sous la légende (demande de Yann, 10/12/2026).
-- Exécutée par bin/migrate.php (ou importée dans phpMyAdmin via --export).

-- Le lieu se traduit (« Venise », « Venice », « Venecia ») : il va avec la légende.
ALTER TABLE photo_translations
  ADD COLUMN place VARCHAR(120) NULL AFTER caption;

-- Date de prise de vue, précision au choix : « 2025 », « 2025-08 » ou « 2025-08-14 ».
-- Les métadonnées EXIF sont supprimées à l'import (vie privée) : la date se saisit à la main.
ALTER TABLE photos
  ADD COLUMN taken_on VARCHAR(10) NULL AFTER has_avif,
  ADD CONSTRAINT ck_photos_taken_on CHECK (taken_on IS NULL OR taken_on REGEXP '^[0-9]{4}(-(0[1-9]|1[0-2])(-(0[1-9]|[12][0-9]|3[01]))?)?$');
