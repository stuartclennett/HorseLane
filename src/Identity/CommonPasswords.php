<?php
declare(strict_types=1);

namespace HorseLane\Identity;

use RuntimeException;

/** Offline public denylist, not a database of user password hashes. */
final class CommonPasswords
{
    private const string SHA256 = 'c6588765ed9e4d42b1bed74006e06a5e00fb371b39b9068b65df6bed782aacf5';
    private static ?array $hashes = null;

    public static function contains(#[\SensitiveParameter] string $password): bool
    {
        if (self::$hashes === null) {
            $bytes = file_get_contents(dirname(__DIR__, 2) . '/resources/security/common-passwords.sha256');
            if (!is_string($bytes) || !hash_equals(self::SHA256, hash('sha256', $bytes))) {
                throw new RuntimeException('Local password screening unavailable.');
            }
            self::$hashes = array_fill_keys(explode("\n", trim($bytes)), true);
        }
        return isset(self::$hashes[hash('sha256', mb_strtolower($password, 'UTF-8'))]);
    }
}
