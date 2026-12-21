<?php
declare(strict_types=1);

// Additive shell metadata only. No commercial plan, billing or existing data rewrite.
return [
    "CREATE TABLE account_workspace_preferences (account_id BIGINT UNSIGNED PRIMARY KEY,last_organisation_id BIGINT UNSIGNED NULL,FOREIGN KEY(account_id) REFERENCES accounts(id) ON DELETE CASCADE,FOREIGN KEY(last_organisation_id) REFERENCES organisations(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE account_creation_entitlements (account_id BIGINT UNSIGNED PRIMARY KEY,organisation_limit INT UNSIGNED NOT NULL,source VARCHAR(20) NOT NULL DEFAULT 'development',FOREIGN KEY(account_id) REFERENCES accounts(id) ON DELETE CASCADE,CONSTRAINT ck_creation_source CHECK(source='development')) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];
