<?php
declare(strict_types=1);
// Reviewed additive preference only: retain organisation selection and all existing rows.
// NULL/unknown values resolve to Oak & Gold in the application; no theme grants authority.
return [
    'ALTER TABLE account_workspace_preferences ADD COLUMN theme_key VARCHAR(20) NULL, ENGINE=InnoDB',
];
