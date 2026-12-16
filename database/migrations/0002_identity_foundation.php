<?php
declare(strict_types=1);

// Reviewed R01 increment. No organisation, horse or subscription dependency.
return [
    <<<'SQL'
    CREATE TABLE persons (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
        display_name VARCHAR(120) NOT NULL,
        created_at DATETIME(6) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE accounts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        person_id BIGINT UNSIGNED NOT NULL UNIQUE,
        login_email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        login_email_key VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
        password_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        status VARCHAR(12) NOT NULL,
        verified_at DATETIME(6) NULL,
        auth_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
        age_declared_at DATETIME(6) NOT NULL,
        age_policy_version VARCHAR(32) NOT NULL,
        created_at DATETIME(6) NOT NULL,
        CONSTRAINT fk_account_person FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT,
        CONSTRAINT ck_account_status CHECK(status IN ('pending','active','suspended','closed')),
        CONSTRAINT ck_account_verified CHECK(status <> 'active' OR verified_at IS NOT NULL)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE registration_requests (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        email_key VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
        display_name VARCHAR(120) NOT NULL,
        password_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        flow_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        expires_at DATETIME(6) NOT NULL,
        state VARCHAR(12) NOT NULL,
        attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        age_declared_at DATETIME(6) NOT NULL,
        created_at DATETIME(6) NOT NULL,
        CONSTRAINT ck_registration_state CHECK(state IN ('issued','consumed','revoked')),
        CONSTRAINT ck_registration_attempts CHECK(attempts <= 5),
        KEY ix_registration_expiry(expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE authentication_sessions (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        account_id BIGINT UNSIGNED NOT NULL,
        reference_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
        surface VARCHAR(8) NOT NULL,
        auth_version BIGINT UNSIGNED NOT NULL,
        created_at DATETIME(6) NOT NULL,
        last_seen_at DATETIME(6) NOT NULL,
        authenticated_at DATETIME(6) NOT NULL,
        revoked_at DATETIME(6) NULL,
        CONSTRAINT fk_session_account FOREIGN KEY(account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
        CONSTRAINT ck_session_surface CHECK(surface IN ('my','app')),
        CONSTRAINT ck_session_times CHECK(last_seen_at >= created_at AND authenticated_at >= created_at),
        KEY ix_session_account(account_id,revoked_at),
        KEY ix_session_activity(last_seen_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE identity_audit_events (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        account_id BIGINT UNSIGNED NULL,
        event_key VARCHAR(40) NOT NULL,
        outcome VARCHAR(12) NOT NULL,
        created_at DATETIME(6) NOT NULL,
        CONSTRAINT fk_identity_audit_account FOREIGN KEY(account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
        CONSTRAINT ck_identity_audit_outcome CHECK(outcome IN ('success','denied')),
        KEY ix_identity_audit_account(account_id,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE authentication_rate_buckets (
        bucket_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
        hits INT UNSIGNED NOT NULL,
        expires_at DATETIME(6) NOT NULL,
        KEY ix_auth_rate_expiry(expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
];
