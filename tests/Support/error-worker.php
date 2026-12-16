<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
$directory=realpath($argv[1]??'');
if(PHP_SAPI!=='cli'||$directory===false||!str_starts_with(basename($directory),'hl-errors-')){exit(1);}
(new \HorseLane\Support\ErrorReporter($directory,str_repeat('a',32)))->installFatalHandler();
M2_SYNTHETIC_NATIVE_DIAGNOSTIC();
