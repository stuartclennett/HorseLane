<?php
declare(strict_types=1);
// Explicit two-party existing-horse requests. No new identity is created by admission.
return [<<<'SQL'
CREATE TABLE horse_admission_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organisation_id BIGINT UNSIGNED NOT NULL, contact_id BIGINT UNSIGNED NOT NULL,
 person_id BIGINT UNSIGNED NOT NULL, personal_horse_id BIGINT UNSIGNED NULL,
 organisation_horse_id BIGINT UNSIGNED NULL, location_id BIGINT UNSIGNED NULL,
 state VARCHAR(16) NOT NULL, initiated_by VARCHAR(8) NOT NULL,
 created_at DATETIME(6) NOT NULL, updated_at DATETIME(6) NOT NULL,
 FOREIGN KEY(organisation_id,contact_id) REFERENCES contacts(organisation_id,id) ON DELETE RESTRICT,
 FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT,
 FOREIGN KEY(person_id,personal_horse_id) REFERENCES personal_horses(person_id,id) ON DELETE RESTRICT,
 FOREIGN KEY(organisation_id,organisation_horse_id) REFERENCES organisation_horses(organisation_id,id) ON DELETE RESTRICT,
 FOREIGN KEY(organisation_id,location_id) REFERENCES locations(organisation_id,id) ON DELETE RESTRICT,
 CHECK(state IN ('pending','consented','confirmed','withdrawn')),
 CHECK(initiated_by IN ('owner','yard')),
 CHECK(state NOT IN ('consented','confirmed') OR personal_horse_id IS NOT NULL),
 KEY ix_admission_person(person_id,state),KEY ix_admission_org(organisation_id,state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL];
