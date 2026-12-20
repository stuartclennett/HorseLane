<?php
declare(strict_types=1);
return [
    "CREATE TABLE hire_guest_preferences (guest_id BIGINT UNSIGNED PRIMARY KEY,email_enabled BOOLEAN NOT NULL DEFAULT 1,FOREIGN KEY(guest_id) REFERENCES hire_guests(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];
