<?php
declare(strict_types=1);

// Release-time file copy, not a frontend build or a production runtime dependency.
$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/assets', FilesystemIterator::SKIP_DOTS));
$failed = false;
foreach ($files as $file) {
    if (!$file->isFile() || $file->isLink()) {
        continue;
    }
    $relative = substr(str_replace('\\', '/', $file->getPathname()), strlen(str_replace('\\', '/', $root . '/assets')) + 1);
    foreach (['my', 'app', 'admin', 'book'] as $surface) {
        $target = $root . '/public/' . $surface . '/assets/' . $relative;
        if ($check) {
            if (!is_file($target) || hash_file('sha256', $file->getPathname()) !== hash_file('sha256', $target)) {
                fwrite(STDERR, "Asset mismatch: $surface/$relative\n");
                $failed = true;
            }
        } else {
            if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0755, true) && !is_dir(dirname($target))) {
                throw new RuntimeException('Cannot create public asset directory.');
            }
            if (!copy($file->getPathname(), $target)) {
                throw new RuntimeException('Cannot publish asset.');
            }
        }
    }
}
echo $check ? "Application asset copies checked; independently maintained marketing excluded.\n" : "Shared assets published to the four application public roots; marketing excluded.\n";
exit($failed ? 1 : 0);
