<?php
declare(strict_types=1);
// Consent snapshots prevent later personal-name edits leaking through withdrawn arrival requests.
return [
    'ALTER TABLE horse_admission_requests ADD COLUMN horse_name VARCHAR(120) NULL, ADD COLUMN registered_name VARCHAR(120) NULL, ENGINE=InnoDB',
    "UPDATE horse_admission_requests r JOIN personal_horses h ON h.id=r.personal_horse_id AND h.person_id=r.person_id SET r.horse_name=h.name,r.registered_name=h.registered_name WHERE r.state IN ('consented','confirmed')",
];
