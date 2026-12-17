<?php
declare(strict_types=1);

namespace HorseLane\Identity;

use InvalidArgumentException;

/** Login comparison only: never use email equality to link a tenant contact. */
final readonly class LoginEmail
{
    public string $address;
    public string $key;

    public function __construct(#[\SensitiveParameter] mixed $input)
    {
        if (!is_string($input) || strlen($input) > 320) {
            throw new \HorseLane\Http\FormError('email','Enter a valid email address.');
        }
        // Trim boundary spaces, never controls or characters within an address.
        $address = trim($input, ' ');
        if (strlen($address) > 254 || preg_match('/[^\x21-\x7e]/', $address)
            || filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            throw new \HorseLane\Http\FormError('email','Enter a valid email address.');
        }
        $this->address = $address;
        $this->key = strtolower($address);
    }
}
