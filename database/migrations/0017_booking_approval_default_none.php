<?php
declare(strict_types=1);
// Change only the default for future policies; preserve every existing approval choice.
return ["ALTER TABLE hire_policies ALTER COLUMN approval SET DEFAULT 'none'"];
