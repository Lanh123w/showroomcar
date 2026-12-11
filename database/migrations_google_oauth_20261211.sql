-- Google OAuth identity mapping. Apply once to an existing installation.
ALTER TABLE users ADD COLUMN IF NOT EXISTS google_subject VARCHAR(255) NULL DEFAULT NULL;
CREATE UNIQUE INDEX uq_users_google_subject ON users (google_subject);
