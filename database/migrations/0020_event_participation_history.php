<?php
declare(strict_types=1);
return [
"CREATE TABLE event_entry_access (organisation_id BIGINT UNSIGNED NOT NULL, entry_id BIGINT UNSIGNED NOT NULL, account_id BIGINT UNSIGNED NOT NULL, reason VARCHAR(16) NOT NULL, PRIMARY KEY(entry_id,account_id), FOREIGN KEY(organisation_id,entry_id) REFERENCES event_entries(organisation_id,id), FOREIGN KEY(account_id) REFERENCES accounts(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
"ALTER TABLE organised_events ADD hirer_contact_id BIGINT UNSIGNED NULL, ADD FOREIGN KEY(organisation_id,hirer_contact_id) REFERENCES contacts(organisation_id,id)",
];
