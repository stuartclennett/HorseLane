<?php
declare(strict_types=1);
// Existing InnoDB rows keep their original values; new source pointers start NULL.
return [
"ALTER TABLE hire_blocks MODIFY created_by BIGINT UNSIGNED NULL, ADD participation_order_id BIGINT UNSIGNED NULL, ADD FOREIGN KEY(organisation_id,participation_order_id) REFERENCES event_orders(organisation_id,id), ADD CONSTRAINT ck_hire_block_origin CHECK(created_by IS NOT NULL OR participation_order_id IS NOT NULL)",
"ALTER TABLE event_items ADD reservation_block_id BIGINT UNSIGNED NULL, ADD FOREIGN KEY(reservation_block_id) REFERENCES hire_blocks(id)",
];
