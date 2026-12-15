<?php
declare(strict_types=1);

// Explicit maintenance command. Not run by requests, install scripts or production.
if (!in_array('--download', $argv, true)) {
    fwrite(STDERR, "Use --download to refresh the pinned public asset snapshots, then review hashes and licences.\n");
    exit(1);
}
$root = dirname(__DIR__);
$manifest = [];
function download(string $url): string
{
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_PROTOCOLS_STR => 'https', CURLOPT_REDIR_PROTOCOLS_STR => 'https',
            CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 25, CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36',
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
        $body = curl_exec($curl);
        if (is_string($body) && curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 200 && $body !== '') {
            return $body;
        }
    }
    throw new RuntimeException('Download failed: ' . $url);
}
function saveAsset(string $relative, string $url, ?string $body = null): void
{
    global $root, $manifest;
    $path = $root . '/' . $relative;
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }
    $body ??= is_file($path) && filesize($path) > 0 ? (string) file_get_contents($path) : download($url);
    file_put_contents($path, $body, LOCK_EX);
    $manifest[] = ['file' => $relative, 'source' => $url, 'sha256' => hash('sha256', $body)];
}
$sources = [
    'assets/vendor/bootstrap/bootstrap.min.css' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css',
    'assets/vendor/bootstrap/bootstrap.bundle.min.js' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js',
    'assets/vendor/bootstrap/LICENSE' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/LICENSE',
    'assets/vendor/bootstrap-icons/bootstrap-icons.min.css' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css',
    'assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/fonts/bootstrap-icons.woff2',
    'assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/fonts/bootstrap-icons.woff',
    'assets/vendor/bootstrap-icons/LICENSE' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/LICENSE',
    'assets/fonts/Inter-OFL.txt' => 'https://cdn.jsdelivr.net/gh/google/fonts@main/ofl/inter/OFL.txt',
    'assets/fonts/Lora-OFL.txt' => 'https://cdn.jsdelivr.net/gh/google/fonts@main/ofl/lora/OFL.txt',
];
foreach ($sources as $file => $url) {
    saveAsset($file, $url);
    echo $file . " ready.\n";
}
$fontCss = download('https://fonts.googleapis.com/css2?family=Inter:wght@400..700&family=Lora:wght@400..700&display=swap');
preg_match_all('~/\* latin \*/\s*(@font-face\s*\{.*?\})~s', $fontCss, $blocks);
foreach (['Inter', 'Lora'] as $font) {
    $found = false;
    foreach ($blocks[0] as $block) {
        if (str_contains($block, "font-family: '$font'")) {
            preg_match('~src: url\((https://[^)]+)\)~', $block, $match);
            saveAsset('assets/fonts/' . $font . '-latin.woff2', $match[1]);
            $found = true;
            break;
        }
    }
    if (!$found) {
        throw new RuntimeException('Missing Latin variable font: ' . $font);
    }
}
file_put_contents($root . '/assets/vendor-manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
echo "Pinned asset snapshots and SHA-256 manifest ready.\n";
