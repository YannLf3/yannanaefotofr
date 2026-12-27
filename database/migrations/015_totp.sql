-- -----------------------------------------------------------------------------
-- Double authentification (TOTP) facultative. totp_secret est chiffré avec une clé
-- tirée d'APP_KEY ; totp_last_step empêche de rejouer un code ; totp_recovery
-- contient les empreintes (SHA-256) des codes de secours restants.
-- -----------------------------------------------------------------------------
ALTER TABLE users
  ADD COLUMN totp_secret    VARCHAR(255)    NULL,
  ADD COLUMN totp_last_step BIGINT UNSIGNED NULL,
  ADD COLUMN totp_recovery  TEXT            NULL;
