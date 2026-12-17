<?php
declare(strict_types=1);

// Additive M4 profile extensions. Existing names, scopes, identities and history remain canonical.
$statements=[];
foreach(['persons','contacts','personal_horses','organisation_horses','personal_horse_locations','organisations','organisation_activities','locations','facilities'] as $table){
    $statements[]="ALTER TABLE $table ADD COLUMN profile_json JSON NULL, ADD COLUMN profile_revision INT UNSIGNED NOT NULL DEFAULT 1, ENGINE=InnoDB";
}
$statements[]= <<<'SQL'
CREATE TABLE record_providers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organisation_id BIGINT UNSIGNED NULL, person_id BIGINT UNSIGNED NULL,
 name VARCHAR(120) NOT NULL, profile_json JSON NULL, profile_revision INT UNSIGNED NOT NULL DEFAULT 1,
 FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
 FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT,
 CHECK((organisation_id IS NULL) <> (person_id IS NULL)),
 KEY ix_provider_org(organisation_id,id), KEY ix_provider_person(person_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL;
$statements[]= <<<'SQL'
CREATE TABLE external_venues (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organisation_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL, profile_json JSON NULL, profile_revision INT UNSIGNED NOT NULL DEFAULT 1,
 FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
 KEY ix_external_venue_org(organisation_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL;
$statements[]= <<<'SQL'
CREATE TABLE record_media (
 id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 organisation_id BIGINT UNSIGNED NULL, person_id BIGINT UNSIGNED NULL,
 record_kind VARCHAR(24) NOT NULL, record_id BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL, created_at DATETIME(6) NOT NULL,
 UNIQUE KEY uq_record_media(record_kind,record_id),
 FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
 FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT,
 FOREIGN KEY(created_by) REFERENCES accounts(id) ON DELETE RESTRICT,
 CHECK((organisation_id IS NULL) <> (person_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL;
$statements[]= <<<'SQL'
CREATE TABLE core_record_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT UNSIGNED NOT NULL,
 organisation_id BIGINT UNSIGNED NULL, person_id BIGINT UNSIGNED NULL,
 record_kind VARCHAR(24) NOT NULL, record_id BIGINT UNSIGNED NOT NULL,
 event_key VARCHAR(40) NOT NULL, created_at DATETIME(6) NOT NULL,
 FOREIGN KEY(actor_id) REFERENCES accounts(id) ON DELETE RESTRICT,
 FOREIGN KEY(organisation_id) REFERENCES organisations(id) ON DELETE RESTRICT,
 FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT,
 CHECK((organisation_id IS NULL) <> (person_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL;
$types=['dressage_arena'=>'Dressage arena','jumping_arena'=>'Jumping arena','lunge_pen'=>'Lunge pen','horse_walker'=>'Horse walker','cross_country'=>'Cross-country course','stable'=>'Stable','paddock'=>'Paddock','field'=>'Field','isolation'=>'Isolation','shelter'=>'Shelter','tack_room'=>'Tack room','feed_store'=>'Feed store','hay_store'=>'Hay store','parking'=>'Parking','toilets'=>'Toilets','clubhouse'=>'Clubhouse','viewing'=>'Viewing area','other'=>'Other'];
foreach($types as $code=>$label){$statements[]="INSERT INTO facility_types(code,label) VALUES ('$code','$label')";}
return $statements;
