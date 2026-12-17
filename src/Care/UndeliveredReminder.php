<?php
declare(strict_types=1);
namespace HorseLane\Care;
/** Only an adapter that knows delivery was never attempted may signal a safe retry. */
final class UndeliveredReminder extends \RuntimeException {}
