-- GHL Lead Capture — schema
-- Run this once against a fresh database before first use.

CREATE TABLE IF NOT EXISTS leads (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(191)    NOT NULL,
    email           VARCHAR(191)    NOT NULL,
    phone           VARCHAR(32)     NOT NULL,
    source          VARCHAR(64)     NOT NULL DEFAULT 'website',
    form_name       VARCHAR(64)     NOT NULL DEFAULT 'default',
    custom_fields   JSON            NULL,
    ghl_contact_id  VARCHAR(64)     NULL,
    ghl_synced      TINYINT(1)      NOT NULL DEFAULT 0,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_source (source),
    INDEX idx_created_at (created_at),
    INDEX idx_ghl_synced (ghl_synced)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(64)     NOT NULL UNIQUE,
    password_hash   VARCHAR(255)    NOT NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demo admin login: username "demo", password "demo1234"
-- Generate your own with: php -r "echo password_hash('yourpassword', PASSWORD_DEFAULT);"
INSERT INTO admin_users (username, password_hash) VALUES
('demo', '$2b$10$hT1N5MDcTDupXyBout8NWuv0xl1aQa1IeY5d.JWsL3udERayOD..K')
ON DUPLICATE KEY UPDATE username = username;
