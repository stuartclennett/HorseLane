<?php
declare(strict_types=1);

return [
    <<<'SQL'
    CREATE TABLE account_challenges (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        account_id BIGINT UNSIGNED NOT NULL,
        purpose VARCHAR(20) NOT NULL,
        code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        auth_version BIGINT UNSIGNED NOT NULL,
        candidate_email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NULL,
        candidate_email_key VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NULL,
        state VARCHAR(12) NOT NULL,
        attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        expires_at DATETIME(6) NOT NULL,
        created_at DATETIME(6) NOT NULL,
        UNIQUE KEY uq_account_challenge(account_id,purpose),
        KEY ix_challenge_expiry(expires_at),
        CONSTRAINT fk_challenge_account FOREIGN KEY(account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
        CONSTRAINT ck_challenge_purpose CHECK(purpose IN ('recovery','email-change')),
        CONSTRAINT ck_challenge_state CHECK(state IN ('issued','consumed','revoked')),
        CONSTRAINT ck_challenge_attempts CHECK(attempts <= 5),
        CONSTRAINT ck_challenge_candidate CHECK((purpose='recovery' AND candidate_email IS NULL AND candidate_email_key IS NULL) OR (purpose='email-change' AND candidate_email IS NOT NULL AND candidate_email_key IS NOT NULL))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
];
