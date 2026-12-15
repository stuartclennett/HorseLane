<?php
declare(strict_types=1);

return [
    <<<'SQL'
    CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(120) NOT NULL PRIMARY KEY,
        checksum CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        status VARCHAR(12) NOT NULL,
        started_at DATETIME(6) NOT NULL,
        applied_at DATETIME(6) NULL,
        CONSTRAINT ck_schema_migration_status CHECK (status IN ('applying','applied','failed'))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
];
