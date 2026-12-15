<?php
declare(strict_types=1);

namespace HorseLane\Database;

use InvalidArgumentException;

final readonly class Credentials
{
    public function __construct(
        public string $host,
        public int $port,
        public string $database,
        public string $username,
        #[\SensitiveParameter] private string $password,
        public string $environment,
    ) {
        if (!in_array($environment, ['dev', 'test', 'demo'], true)
            || $database !== 'horselane_' . $environment || $host === '' || $port < 1 || $port > 65535
            || str_contains($host, ';') || !preg_match('/\Ahl_(dev_app|dev_migrate|test|demo_app|demo_migrate)\z/D', $username)) {
            throw new InvalidArgumentException('Database target is not an approved M1 environment.');
        }
    }

    public static function fromFile(string $path): self
    {
        if (str_contains($path, '://') || !is_file($path)) {
            throw new InvalidArgumentException('Private database configuration unavailable.');
        }
        $values = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        return self::fromArray($values);
    }

    public static function fromArray(#[\SensitiveParameter] array $values): self
    {
        return new self((string) ($values['host'] ?? ''), (int) ($values['port'] ?? 0),
            (string) ($values['database'] ?? ''), (string) ($values['username'] ?? ''),
            (string) ($values['password'] ?? ''), (string) ($values['environment'] ?? ''));
    }

    public function connect(string $purpose): \PDO
    {
        $expectedUser = $this->environment === 'test' ? 'hl_test'
            : 'hl_' . $this->environment . ($purpose === 'migration' ? '_migrate' : '_app');
        if (!in_array($purpose, ['runtime', 'migration', 'test'], true) || $this->username !== $expectedUser
            || ($purpose === 'test' && !$this->isTestTarget())) {
            throw new InvalidArgumentException('Credential purpose or target rejected.');
        }
        $pdo = new \PDO('mysql:host=' . $this->host . ';port=' . $this->port . ';dbname=' . $this->database . ';charset=utf8mb4',
            $this->username, $this->password, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_EMULATE_PREPARES => false, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \Pdo\Mysql::ATTR_MULTI_STATEMENTS => false]);
        $version = $pdo->query('SELECT VERSION()')->fetchColumn();
        if (!is_string($version) || !str_contains($version, 'MariaDB')) {
            throw new InvalidArgumentException('HorseLane requires a verified MariaDB server.');
        }
        $pdo->exec("SET time_zone = '+00:00'");
        return $pdo;
    }

    public function isTestTarget(): bool
    {
        return $this->environment === 'test' && $this->database === 'horselane_test'
            && $this->username === 'hl_test' && $this->host === '127.0.0.1' && $this->port === 3307;
    }
}
