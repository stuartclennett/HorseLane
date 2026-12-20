<?php
declare(strict_types=1);
return [
    // Receipts retain only bookings already authorised through a confirmed person/contact link.
    "CREATE TABLE hire_person_access (booking_id BIGINT UNSIGNED NOT NULL,person_id BIGINT UNSIGNED NOT NULL,granted_at DATETIME NOT NULL,PRIMARY KEY(booking_id,person_id),FOREIGN KEY(booking_id) REFERENCES hire_bookings(id) ON DELETE RESTRICT,FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];
