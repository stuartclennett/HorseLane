<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
date_default_timezone_set('UTC');
// Deliberately never load config/local.php, application configuration, dev/demo or root credentials.
