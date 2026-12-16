<?php
declare(strict_types=1);

namespace HorseLane\Identity;

/** Local fake transport only; never a raw-secret HTTP/log fallback. */
interface SyntheticDelivery
{
    public function send(string $purpose, #[\SensitiveParameter] string $email, #[\SensitiveParameter] string $code): void;
}
