<?php
declare(strict_types=1);

namespace HorseLane\Support;

use RuntimeException;

/** Structured application events supplement, never disable, native diagnostics. */
final readonly class ErrorReporter
{
    public function __construct(private string $directory, private string $requestId) {}

    public function record(string $category, ?string $exceptionClass = null): void
    {
        if (!in_array($category, ['exception', 'fatal', 'bootstrap', 'logging'], true)
            || !preg_match('/\A[0-9a-f]{32}\z/D', $this->requestId)
            || ($exceptionClass !== null && !preg_match('/\A[A-Za-z_\\\\][A-Za-z0-9_\\\\]*\z/D', $exceptionClass))) {
            throw new RuntimeException('Invalid structured error event.');
        }
        $entry = ['time' => gmdate('c'), 'request_id' => $this->requestId, 'category' => $category];
        if ($exceptionClass !== null) { $entry['exception_class'] = $exceptionClass; }
        if (!is_dir($this->directory) || file_put_contents($this->directory . '/errors-' . gmdate('Y-m-d') . '.jsonl',
            json_encode($entry, JSON_THROW_ON_ERROR) . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Structured error logging unavailable.');
        }
    }

    public function installFatalHandler(): void
    {
        $reserve = str_repeat('R', 65536);
        register_shutdown_function(function () use (&$reserve): void {
            $reserve = '';
            $last = error_get_last();
            if ($last === null || !in_array($last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) { return; }
            try { $this->record('fatal'); } catch (\Throwable) { /* No raw fallback or recursion. */ }
            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                http_response_code(503);
                header('Content-Type: text/html; charset=UTF-8');
                header('Cache-Control: no-store');
                header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
                echo '<!doctype html><html lang="en-GB"><title>HorseLane unavailable</title><h1>Temporarily unavailable</h1></html>';
            }
        });
    }
}
