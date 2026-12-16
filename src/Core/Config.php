<?php
declare(strict_types=1);

namespace HorseLane\Core;

use InvalidArgumentException;

final readonly class Config
{
    public function __construct(
        public string $environment,
        public bool $developmentPages,
        public string $privateRoot,
        public array $hosts,
        public bool $identityEnabled = false,
        public ?string $identityConfig = null,
    ) {
        if (!in_array($environment, ['local', 'test', 'production'], true)) {
            throw new InvalidArgumentException('Invalid environment.');
        }
        if ($developmentPages && !in_array($environment, ['local', 'test'], true)) {
            throw new InvalidArgumentException('Development pages cannot run in production.');
        }
        if ($identityEnabled && (!in_array($environment, ['local', 'test'], true) || $identityConfig === null)) {
            throw new InvalidArgumentException('Local identity configuration unavailable.');
        }
        if ($privateRoot === '' || str_contains($privateRoot, '://')
            || !preg_match('~\A(?:[A-Za-z]:[/\\\\]|/)~D', $privateRoot)) {
            throw new InvalidArgumentException('Private runtime storage must be configured.');
        }
        $canonical = realpath($privateRoot);
        $repository = str_replace('\\', '/', (string) realpath(dirname(__DIR__, 2)));
        if ($canonical !== false) {
            $canonical = str_replace('\\', '/', $canonical);
            if (strtolower($canonical) === strtolower($repository)
                || str_starts_with(strtolower($canonical), strtolower($repository) . '/')) {
                throw new InvalidArgumentException('Runtime storage must be outside the checkout.');
            }
        }
        foreach ($hosts as $host => $surface) {
            if (!is_string($host) || !preg_match('/\A[a-z0-9.-]+\z/D', $host)
                || !in_array($surface, ['my', 'app', 'admin', 'book'], true)) {
                throw new InvalidArgumentException('Invalid trusted host configuration.');
            }
        }
    }

    public static function load(string $root): self
    {
        $values = require $root . '/config/app.php';
        $external = getenv('HORSELANE_CONFIG');
        $file = is_string($external) && $external !== '' ? $external : $root . '/config/local.php';
        if (is_file($file)) {
            $override = require $file;
            if (!is_array($override)) {
                throw new InvalidArgumentException('Invalid private configuration.');
            }
            $values = array_replace($values, $override);
        }
        return self::fromArray($values);
    }

    public static function fromArray(array $values): self
    {
        return new self(
            (string) ($values['environment'] ?? 'production'),
            ($values['development_pages'] ?? false) === true,
            rtrim((string) ($values['private_root'] ?? ''), '/\\'),
            (array) ($values['hosts'] ?? []),
            ($values['identity_enabled'] ?? false) === true,
            isset($values['identity_config']) ? (string) $values['identity_config'] : null,
        );
    }

    public function allowsDevelopment(string $peer): bool
    {
        return $this->developmentPages && in_array($this->environment, ['local', 'test'], true)
            && in_array($peer, ['127.0.0.1', '::1'], true);
    }

    public function allowsIdentity(string $peer): bool
    { return $this->identityEnabled && in_array($this->environment, ['local','test'], true) && in_array($peer,['127.0.0.1','::1'],true); }
}
