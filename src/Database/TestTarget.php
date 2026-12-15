<?php
declare(strict_types=1);

namespace HorseLane\Database;

use InvalidArgumentException;

final class TestTarget
{
    public static function load(string $path): Credentials
    {
        $canonical = realpath($path);
        // Validate the canonical location BEFORE opening a credential file. No dev/demo/root fallback.
        if ($canonical === false || !preg_match('~/(?:secrets/test|horselane-test)/database\.json\z~D', str_replace('\\', '/', $canonical))) {
            throw new InvalidArgumentException('Use a dedicated test-only configuration location.');
        }
        $credentials = Credentials::fromFile($canonical);
        if (!$credentials->isTestTarget()) {
            throw new InvalidArgumentException('Tests refuse this database target.');
        }
        return $credentials;
    }
}
