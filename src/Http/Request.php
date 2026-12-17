<?php
declare(strict_types=1);

namespace HorseLane\Http;

final readonly class Request
{
    public function __construct(
        public string $method,
        public string $host,
        public string $path,
        public bool $https,
        public string $peer,
        public array $input = [],
        public ?string $origin = null,
        public int $contentLength = 0,
        public array $query = [],
        public array $files = [],
    ) {}

    public static function fromGlobals(): self
    {
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = is_string($path) ? $path : '/invalid';
        if ($path === '/index.php' || str_starts_with($path, '/index.php/')) {
            $path = substr($path, strlen('/index.php')) ?: '/';
        }
        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            (string) ($_SERVER['HTTP_HOST'] ?? ''),
            $path,
            ($_SERVER['HTTPS'] ?? '') === 'on',
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $_POST,
            isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : null,
            (int) ($_SERVER['CONTENT_LENGTH'] ?? 0),
            $_GET,
            $_FILES,
        );
    }
}
