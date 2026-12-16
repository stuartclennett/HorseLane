<?php
declare(strict_types=1);

return [
    <<<'SQL'
    CREATE TABLE horse_identities (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, public_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
      canonical_id BIGINT UNSIGNED NULL, created_at DATETIME(6) NOT NULL,
      FOREIGN KEY(canonical_id) REFERENCES horse_identities(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE personal_horses (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, person_id BIGINT UNSIGNED NOT NULL, identity_id BIGINT UNSIGNED NOT NULL,
      name VARCHAR(120) NOT NULL, breed VARCHAR(120) NOT NULL DEFAULT '', sex VARCHAR(12) NOT NULL DEFAULT 'unknown', birth_year SMALLINT UNSIGNED NULL,
      version INT UNSIGNED NOT NULL DEFAULT 1, created_at DATETIME(6) NOT NULL,
      UNIQUE(person_id,id), UNIQUE(person_id,identity_id), FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT,
      FOREIGN KEY(identity_id) REFERENCES horse_identities(id) ON DELETE RESTRICT,
      CHECK(sex IN ('unknown','mare','gelding','stallion')), CHECK(birth_year IS NULL OR birth_year BETWEEN 1800 AND 9999)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE personal_horse_locations (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, person_id BIGINT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL,
      kind VARCHAR(12) NOT NULL, UNIQUE(person_id,id), FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT,
      CHECK(kind IN ('private','external'))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE personal_horse_stays (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, person_id BIGINT UNSIGNED NOT NULL, horse_id BIGINT UNSIGNED NOT NULL,
      location_id BIGINT UNSIGNED NOT NULL, starts_at DATETIME(6) NOT NULL, ends_at DATETIME(6) NULL,
      active_horse BIGINT UNSIGNED AS (CASE WHEN ends_at IS NULL THEN horse_id ELSE NULL END) PERSISTENT,
      UNIQUE(active_horse), FOREIGN KEY(person_id,horse_id) REFERENCES personal_horses(person_id,id) ON DELETE RESTRICT,
      FOREIGN KEY(person_id,location_id) REFERENCES personal_horse_locations(person_id,id) ON DELETE RESTRICT, CHECK(ends_at IS NULL OR ends_at>=starts_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE organisation_horses (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL, identity_id BIGINT UNSIGNED NOT NULL,
      location_id BIGINT UNSIGNED NOT NULL, contact_id BIGINT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL,
      version INT UNSIGNED NOT NULL DEFAULT 1, created_at DATETIME(6) NOT NULL,
      UNIQUE(organisation_id,id), UNIQUE(organisation_id,identity_id), FOREIGN KEY(identity_id) REFERENCES horse_identities(id) ON DELETE RESTRICT,
      FOREIGN KEY(organisation_id,location_id) REFERENCES locations(organisation_id,id) ON DELETE RESTRICT,
      FOREIGN KEY(organisation_id,contact_id) REFERENCES contacts(organisation_id,id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE livery_packages (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL, location_id BIGINT UNSIGNED NOT NULL,
      capacity INT UNSIGNED NOT NULL, current_version_id BIGINT UNSIGNED NULL,
      UNIQUE(organisation_id,id), UNIQUE(organisation_id,location_id,id),
      FOREIGN KEY(organisation_id,location_id) REFERENCES locations(organisation_id,id) ON DELETE RESTRICT, CHECK(capacity<=10000)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE livery_package_versions (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL, package_id BIGINT UNSIGNED NOT NULL,
      version INT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL, price_pence BIGINT UNSIGNED NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'GBP',
      frequency VARCHAR(8) NOT NULL, included_services TEXT NOT NULL, created_at DATETIME(6) NOT NULL,
      UNIQUE(organisation_id,package_id,id), UNIQUE(package_id,version),
      FOREIGN KEY(organisation_id,package_id) REFERENCES livery_packages(organisation_id,id) ON DELETE RESTRICT,
      CHECK(currency='GBP'), CHECK(frequency IN ('weekly','monthly')), CHECK(price_pence<=9999999999)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    'ALTER TABLE livery_packages ADD FOREIGN KEY(organisation_id,id,current_version_id) REFERENCES livery_package_versions(organisation_id,package_id,id) ON DELETE RESTRICT',
    <<<'SQL'
    CREATE TABLE horse_residencies (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL, horse_id BIGINT UNSIGNED NOT NULL,
      identity_id BIGINT UNSIGNED NOT NULL, location_id BIGINT UNSIGNED NOT NULL, package_id BIGINT UNSIGNED NOT NULL, package_version_id BIGINT UNSIGNED NOT NULL,
      horse_name VARCHAR(120) NOT NULL, starts_at DATETIME(6) NOT NULL, ends_at DATETIME(6) NULL,
      active_horse BIGINT UNSIGNED AS (CASE WHEN ends_at IS NULL THEN horse_id ELSE NULL END) PERSISTENT,
      UNIQUE(active_horse), UNIQUE(organisation_id,id), KEY ix_residency_quota(package_id,ends_at),
      FOREIGN KEY(organisation_id,horse_id) REFERENCES organisation_horses(organisation_id,id) ON DELETE RESTRICT,
      FOREIGN KEY(identity_id) REFERENCES horse_identities(id) ON DELETE RESTRICT,
      FOREIGN KEY(organisation_id,location_id,package_id) REFERENCES livery_packages(organisation_id,location_id,id) ON DELETE RESTRICT,
      FOREIGN KEY(organisation_id,package_id,package_version_id) REFERENCES livery_package_versions(organisation_id,package_id,id) ON DELETE RESTRICT,
      CHECK(ends_at IS NULL OR ends_at>=starts_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE horse_primary_residencies (
      identity_id BIGINT UNSIGNED PRIMARY KEY, personal_stay_id BIGINT UNSIGNED NULL UNIQUE, organisation_residency_id BIGINT UNSIGNED NULL UNIQUE,
      FOREIGN KEY(identity_id) REFERENCES horse_identities(id) ON DELETE RESTRICT,
      FOREIGN KEY(personal_stay_id) REFERENCES personal_horse_stays(id) ON DELETE RESTRICT,
      FOREIGN KEY(organisation_residency_id) REFERENCES horse_residencies(id) ON DELETE RESTRICT,
      CHECK((personal_stay_id IS NULL)<>(organisation_residency_id IS NULL))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE horse_shares (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, person_id BIGINT UNSIGNED NOT NULL, horse_id BIGINT UNSIGNED NOT NULL,
      kind VARCHAR(12) NOT NULL, party_name VARCHAR(120) NOT NULL, recipient_email_key VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NULL,
      recipient_account_id BIGINT UNSIGNED NULL, can_edit TINYINT NOT NULL DEFAULT 0, starts_on DATE NOT NULL, ends_on DATE NULL,
      responsibilities TEXT NOT NULL, state VARCHAR(12) NOT NULL, code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
      expires_at DATETIME(6) NULL, created_at DATETIME(6) NOT NULL,
      FOREIGN KEY(person_id,horse_id) REFERENCES personal_horses(person_id,id) ON DELETE RESTRICT,
      FOREIGN KEY(recipient_account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
      CHECK(kind IN ('co_owner','loan')), CHECK(can_edit IN (0,1)), CHECK(state IN ('recorded','issued','accepted','ended')),
      CHECK(ends_on IS NULL OR ends_on>=starts_on), CHECK((recipient_email_key IS NULL AND state IN ('recorded','ended')) OR recipient_email_key IS NOT NULL)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE horse_links (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL, organisation_horse_id BIGINT UNSIGNED NOT NULL,
      issuer_account_id BIGINT UNSIGNED NOT NULL, recipient_email_key VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
      personal_horse_id BIGINT UNSIGNED NULL, controller_account_id BIGINT UNSIGNED NULL,
      code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE, state VARCHAR(12) NOT NULL DEFAULT 'issued',
      expires_at DATETIME(6) NOT NULL, created_at DATETIME(6) NOT NULL,
      FOREIGN KEY(organisation_id,organisation_horse_id) REFERENCES organisation_horses(organisation_id,id) ON DELETE RESTRICT,
      FOREIGN KEY(personal_horse_id) REFERENCES personal_horses(id) ON DELETE RESTRICT,
      FOREIGN KEY(issuer_account_id) REFERENCES accounts(id) ON DELETE RESTRICT, FOREIGN KEY(controller_account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
      CHECK(state IN ('issued','consented','confirmed','revoked'))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE horse_operations (
      actor_id BIGINT UNSIGNED NOT NULL, operation_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
      payload_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, result_json TEXT NOT NULL,
      PRIMARY KEY(actor_id,operation_key), FOREIGN KEY(actor_id) REFERENCES accounts(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    <<<'SQL'
    CREATE TABLE horse_events (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT UNSIGNED NOT NULL, person_id BIGINT UNSIGNED NULL,
      organisation_id BIGINT UNSIGNED NULL, event_key VARCHAR(40) NOT NULL, record_id BIGINT UNSIGNED NOT NULL, created_at DATETIME(6) NOT NULL,
      FOREIGN KEY(actor_id) REFERENCES accounts(id) ON DELETE RESTRICT, FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT,
      FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT, CHECK((person_id IS NULL)<>(organisation_id IS NULL))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL,
    "INSERT INTO role_templates(code,version,label) SELECT code,2,label FROM role_templates WHERE version=1 AND code IN ('owner','location_manager')",
    "INSERT INTO role_template_capabilities SELECT role_code,2,capability FROM role_template_capabilities WHERE role_version=1 AND role_code IN ('owner','location_manager')",
    "INSERT INTO role_template_capabilities VALUES ('owner',2,'horse.read'),('owner',2,'horse.manage'),('owner',2,'horse.associate'),('owner',2,'livery.read'),('owner',2,'livery.manage'),('location_manager',2,'horse.read'),('location_manager',2,'horse.manage'),('location_manager',2,'livery.read'),('location_manager',2,'livery.manage')",
    "UPDATE organisation_access_assignments SET role_version=2 WHERE role_code IN ('owner','location_manager') AND revoked_at IS NULL",
    'INSERT IGNORE INTO assignment_capabilities SELECT g.organisation_id,g.id,c.capability FROM organisation_access_assignments g JOIN role_template_capabilities c ON c.role_code=g.role_code AND c.role_version=g.role_version WHERE g.role_version=2 AND g.revoked_at IS NULL',
];
