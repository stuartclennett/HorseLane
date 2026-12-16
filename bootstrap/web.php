<?php
declare(strict_types=1);

use HorseLane\Core\Application;
use HorseLane\Core\Config;
use HorseLane\Http\Request;

ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if ((error_reporting() & $severity) === 0) {
        return false;
    }
    throw new ErrorException('Application runtime error.', 0, $severity);
});
$projectRoot = dirname(__DIR__);
try {
    require $projectRoot . '/vendor/autoload.php';
    $config = Config::load($projectRoot);
    $requestId=bin2hex(random_bytes(16));
    $reporter = new \HorseLane\Support\ErrorReporter($config->privateRoot . '/logs', $requestId);
    $reporter->installFatalHandler();
    $application = new Application($config, $projectRoot,$requestId);
    $application->handle(Request::fromGlobals(), $surface)->send(($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD');
} catch (Throwable $exception) {
    if (isset($reporter)) {
        try { $reporter->record('bootstrap', $exception::class); } catch (Throwable) { /* No raw fallback. */ }
    }
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'");
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
        echo '<!doctype html><html lang="en-GB"><meta charset="utf-8"><title>HorseLane unavailable</title><h1>Temporarily unavailable</h1><p>Please try again later.</p></html>';
    }
}
