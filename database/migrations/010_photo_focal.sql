-- Migration 010_photo_focal — point focal des photos (demande de Yann, 10/12/2026).
-- Quand une photo est recadrée (hero, couvertures, bandes de la galerie, vignettes),
-- le recadrage garde ce point visible. En pourcentage de la largeur et de la hauteur ;
-- 50/50 = le centre, comme avant.
ALTER TABLE photos
  ADD COLUMN focal_x TINYINT UNSIGNED NOT NULL DEFAULT 50 AFTER taken_on,
  ADD COLUMN focal_y TINYINT UNSIGNED NOT NULL DEFAULT 50 AFTER focal_x,
  ADD CONSTRAINT ck_photos_focal CHECK (focal_x <= 100 AND focal_y <= 100);
