<?php
declare(strict_types=1);
return [
// An explicit booking-purpose contact reference, not a verified customer/profile link.
"CREATE TABLE participation_contacts (organisation_id BIGINT UNSIGNED NOT NULL, account_id BIGINT UNSIGNED NOT NULL, contact_id BIGINT UNSIGNED NOT NULL, PRIMARY KEY(organisation_id,account_id), FOREIGN KEY(organisation_id,contact_id) REFERENCES contacts(organisation_id,id), FOREIGN KEY(account_id) REFERENCES accounts(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];
