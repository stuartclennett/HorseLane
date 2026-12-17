<?php
declare(strict_types=1);
// Original clinical/document metadata retained privately, separate from value-free diagnostic/audit logs.
return [<<<'SQL'
CREATE TABLE care_revisions (
 kind VARCHAR(16) NOT NULL, record_id BIGINT UNSIGNED NOT NULL, revision INT UNSIGNED NOT NULL,
 snapshot_json JSON NOT NULL, amended_by BIGINT UNSIGNED NOT NULL, amended_at DATETIME NOT NULL,
 PRIMARY KEY(kind,record_id,revision),
 FOREIGN KEY(amended_by) REFERENCES accounts(id) ON DELETE RESTRICT,
 CHECK(kind IN ('record','case','due','document','appointment','shift'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL];
