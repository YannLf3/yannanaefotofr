-- Migration 011_post_photos — petite galerie d'un article (15 photos maximum,
-- limite vérifiée par PostController), en plus de la photo de couverture.

CREATE TABLE post_photos (
  post_id  INT UNSIGNED      NOT NULL,
  photo_id INT UNSIGNED      NOT NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (post_id, photo_id),
  KEY ix_post_photos_order (post_id, position),
  KEY ix_post_photos_photo (photo_id),
  CONSTRAINT fk_postph_post  FOREIGN KEY (post_id)  REFERENCES posts (id)  ON DELETE CASCADE,
  CONSTRAINT fk_postph_photo FOREIGN KEY (photo_id) REFERENCES photos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
