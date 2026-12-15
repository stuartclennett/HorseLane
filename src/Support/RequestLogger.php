<?php
declare(strict_types=1);

namespace HorseLane\Support;

use RuntimeException;

final readonly class RequestLogger
{
    public function __construct(private string $directory) {}

    public function record(string $id, string $method, string $surface, string $route, int $status, float $elapsed, ?string $exceptionClass = null): void
    {
        // No raw URLs, query strings, headers, IP addresses, form bodies or exception messages.
        $entry = ['time' => gmdate('c'), 'request_id' => $id, 'method' => $method, 'surface' => $surface,
            'route' => $route, 'status' => $status, 'elapsed_ms' => round($elapsed * 1000, 2)];
        if ($exceptionClass !== null) {
            $entry['exception_class'] = $exceptionClass;
        }
        if (!is_dir($this->directory) || file_put_contents($this->directory . '/requests-' . gmdate('Y-m-d') . '.jsonl',
            json_encode($entry, JSON_THROW_ON_ERROR) . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Request logging unavailable.');
        }
    }
}
