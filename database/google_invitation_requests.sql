CREATE TABLE IF NOT EXISTS google_invitation_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(160) NOT NULL,
    email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL UNIQUE,
    citizenship_declared TINYINT UNSIGNED NOT NULL,
    declaration_version VARCHAR(24) NOT NULL,
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    batch_id CHAR(32) DEFAULT NULL,
    INDEX google_batch (batch_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS google_request_limits (
    window_id BIGINT UNSIGNED NOT NULL,
    client_hash CHAR(64) NOT NULL,
    attempts INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (window_id, client_hash)
) ENGINE=InnoDB;
