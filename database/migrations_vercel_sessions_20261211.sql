-- Shared PHP session storage for horizontally scaled/ephemeral app instances.
CREATE TABLE IF NOT EXISTS app_sessions(
    session_id VARCHAR(128) PRIMARY KEY,
    session_data MEDIUMBLOB NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX idx_app_sessions_expiry(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
