<?php
declare(strict_types=1);

// Ephemeral GitHub-hosted CI service provisioning only; never a local/root fallback.
if (getenv('GITHUB_ACTIONS') !== 'true' || getenv('CI') !== 'true') {
    fwrite(STDERR, "This command is restricted to the ephemeral GitHub Actions database service.\n");
    exit(1);
}
$container = getenv('HORSELANE_CI_CONTAINER');
$temporary = getenv('RUNNER_TEMP');
if (!is_string($container) || !preg_match('/\A[a-f0-9]{12,64}\z/D', $container)
    || !is_string($temporary) || !is_dir($temporary)) {
    throw new RuntimeException('CI service configuration unavailable.');
}
$password = bin2hex(random_bytes(32));
// Root secret stays inside the disposable service. No root credential reaches PHPUnit.
$process = proc_open(['docker', 'exec', '-i', $container, 'sh', '-c',
    'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" exec mariadb --user=root --protocol=socket'],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
if (!is_resource($process)) { throw new RuntimeException('Cannot provision the CI service.'); }
$sql = "CREATE DATABASE horselane_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n"
    . "CREATE DATABASE horselane_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n"
    . "CREATE DATABASE horselane_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n"
    . "CREATE USER 'hl_test'@'%' IDENTIFIED BY '$password';\n"
    . "GRANT SELECT,INSERT,UPDATE,DELETE,CREATE,ALTER,DROP,INDEX,REFERENCES ON `horselane\\_test`.* TO 'hl_test'@'%';\n";
fwrite($pipes[0], $sql);
fclose($pipes[0]);
stream_get_contents($pipes[1]); fclose($pipes[1]);
stream_get_contents($pipes[2]); fclose($pipes[2]);
if (proc_close($process) !== 0) {
    throw new RuntimeException('CI database provisioning failed; credential-bearing diagnostics suppressed.');
}
$directory = $temporary . '/horselane-test';
if (!mkdir($directory, 0700) && !is_dir($directory)) { throw new RuntimeException('Private CI configuration unavailable.'); }
$file = $directory . '/database.json';
file_put_contents($file, json_encode(['host' => '127.0.0.1', 'port' => 3307,
    'database' => 'horselane_test', 'username' => 'hl_test', 'password' => $password, 'environment' => 'test'], JSON_THROW_ON_ERROR), LOCK_EX);
chmod($file, 0600);
$githubEnvironment = getenv('GITHUB_ENV');
if (!is_string($githubEnvironment) || $githubEnvironment === '') { throw new RuntimeException('CI environment output unavailable.'); }
file_put_contents($githubEnvironment, 'HORSELANE_TEST_CONFIG=' . $file . PHP_EOL, FILE_APPEND | LOCK_EX);
echo "Ephemeral test-only MariaDB credential configured.\n";
