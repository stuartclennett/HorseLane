<?php
declare(strict_types=1);

namespace HorseLane\Database;

use RuntimeException;

final readonly class Migration
{
    public function __construct(public string $version, public string $checksum, public array $statements)
    {
        if (!preg_match('/\A[0-9]{4}_[a-z0-9_]+\z/D', $version) || !preg_match('/\A[a-f0-9]{64}\z/D', $checksum) || $statements === []) {
            throw new RuntimeException('Invalid migration definition.');
        }
        foreach ($statements as $sql) {
            if (!is_string($sql)) {
                throw new RuntimeException('Migration statement must be SQL text.');
            }
            $plain = preg_replace('~/\*.*?\*/|--[^\r\n]*~s', '', $sql);
            if (preg_match('/\bCREATE\s+(?:TEMPORARY\s+)?TABLE\b/i', $plain)
                && !preg_match('/\bENGINE\s*=\s*InnoDB\b/i', $plain)) {
                throw new RuntimeException('Every table migration must explicitly specify ENGINE=InnoDB.');
            }
            if (preg_match('/\bENGINE\s*=\s*(?!InnoDB\b)[a-z0-9_]+/i', $plain)) {
                throw new RuntimeException('Non-InnoDB migration rejected.');
            }
        }
    }

    public static function catalogue(string $directory): array
    {
        $files = glob($directory . '/*.php') ?: [];
        sort($files, SORT_STRING);
        $migrations = [];
        foreach ($files as $file) {
            $version = basename($file, '.php');
            $statements = require $file;
            $migrations[] = new self($version, hash_file('sha256', $file), $statements);
        }
        return $migrations;
    }
}
