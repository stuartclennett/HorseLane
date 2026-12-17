<?php
declare(strict_types=1);

namespace HorseLane\Identity;

use InvalidArgumentException;
use RuntimeException;

final class Passwords
{
    // Local CLI benchmark documented in M2_SCHEMA_REVIEW; web/load proof is separate.
    private const array OPTIONS = ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1];

    public static function hash(#[\SensitiveParameter] mixed $password): string
    {
        self::validate($password);
        if (!defined('PASSWORD_ARGON2ID')) {
            throw new RuntimeException('Approved password algorithm is unavailable.');
        }
        return password_hash($password, PASSWORD_ARGON2ID, self::OPTIONS);
    }

    public static function validate(#[\SensitiveParameter] mixed $password): void
    {
        if (!is_string($password) || strlen($password) > 512 || str_contains($password, "\0")
            || !mb_check_encoding($password, 'UTF-8')) {
            throw new \HorseLane\Http\FormError('password','Use a password of 15 to 128 characters.');
        }
        $length = mb_strlen($password, 'UTF-8');
        if ($length < 15 || $length > 128) {
            throw new \HorseLane\Http\FormError('password','Use a password of 15 to 128 characters.');
        }
        if (CommonPasswords::contains($password)) {
            throw new \HorseLane\Http\FormError('password','Choose a password that is not commonly used.');
        }
    }

    public static function verify(#[\SensitiveParameter] mixed $password, #[\SensitiveParameter] string $hash): bool
    {
        // Length/composition policy applies at setting, not as a future login lockout.
        return is_string($password) && strlen($password) <= 512
            && mb_check_encoding($password, 'UTF-8') && !str_contains($password, "\0")
            && password_verify($password, $hash);
    }

    public static function needsRehash(#[\SensitiveParameter] string $hash): bool
    {
        if (!defined('PASSWORD_ARGON2ID')) {
            throw new RuntimeException('Approved password algorithm is unavailable.');
        }
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, self::OPTIONS);
    }
}
