<?php
declare(strict_types=1);

namespace HorseLane\Http;

use InvalidArgumentException;

final class HostResolver
{
    public function resolve(string $raw, array $hosts, string $entrySurface): string
    {
        if (!preg_match('/\A([a-z0-9.-]+)(?::443)?\z/Di', $raw, $match)) {
            throw new InvalidArgumentException('Untrusted host.');
        }
        $host = strtolower($match[1]);
        if (!isset($hosts[$host]) || $hosts[$host] !== $entrySurface) {
            throw new InvalidArgumentException('Untrusted host.');
        }
        return $host;
    }
}
