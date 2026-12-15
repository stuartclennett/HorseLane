<?php
declare(strict_types=1);

use HorseLane\Database\{Credentials, Migration, Migrator, TestTarget};

require dirname(__DIR__) . '/vendor/autoload.php';
$options = getopt('', ['config:', 'environment:', 'status']);
try {
    $environment = $options['environment'] ?? '';
    $path = $options['config'] ?? '';
    if (!is_string($path) || !is_string($environment) || !in_array($environment, ['dev', 'test', 'demo'], true)) {
        throw new InvalidArgumentException('Specify --environment=dev|test|demo and --config=/private/scoped/config.json.');
    }
    $credentials = $environment === 'test' ? TestTarget::load($path) : Credentials::fromFile($path);
    if ($credentials->environment !== $environment) {
        throw new InvalidArgumentException('Environment does not match scoped credentials.');
    }
    $pdo = $credentials->connect($environment === 'test' ? 'test' : 'migration');
    $migrator = new Migrator($pdo);
    $result = isset($options['status']) ? $migrator->status() : $migrator->run(Migration::catalogue(dirname(__DIR__) . '/database/migrations'));
    echo json_encode(['environment' => $environment, 'database' => $credentials->database, 'result' => $result], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (Throwable $e) {
    // Do not print driver exception details, SQL, DSNs or credential contents.
    fwrite(STDERR, $e instanceof PDOException ? "Database connection/operation failed. Check private configuration and server logs.\n" : $e->getMessage() . "\n");
    exit(1);
}
