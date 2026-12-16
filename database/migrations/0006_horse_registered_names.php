<?php
declare(strict_types=1);
// Additive: the existing name column remains the stable name; no identities/history are rewritten.
return [
    'ALTER TABLE personal_horses ADD COLUMN registered_name VARCHAR(120) NULL AFTER name',
    'ALTER TABLE organisation_horses ADD COLUMN registered_name VARCHAR(120) NULL AFTER name',
];
