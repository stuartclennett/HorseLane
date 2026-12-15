<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = [__FILE__];
foreach (['src', 'bootstrap', 'config', 'views', 'public', 'database', 'tests', 'bin'] as $directory) {
    if (!is_dir($root . '/' . $directory)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile() && !$file->isLink() && $file->getExtension() === 'php'
            && !str_ends_with($file->getFilename(), '.local.php') && $file->getFilename() !== 'local.php') {
            $files[] = $file->getPathname();
        }
    }
}
$files = array_unique(array_map(static fn (string $file): string => realpath($file) ?: $file, $files));
foreach ($files as $file) {
    $command = escapeshellarg(PHP_BINARY) . ' -d xdebug.mode=off -d xdebug.log= -l ' . escapeshellarg($file);
    exec($command, $output, $result);
    if ($result !== 0) {
        fwrite(STDERR, implode(PHP_EOL, $output) . PHP_EOL);
        exit(1);
    }
    $output = [];
}
echo 'PHP lint passed: ' . count($files) . ' files.' . PHP_EOL;
