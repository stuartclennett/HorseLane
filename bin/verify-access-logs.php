<?php
declare(strict_types=1);

// Read-only log verification plus synthetic requests to fixed local HTTPS hosts.
$options = getopt('', ['ca:', 'logs:']);
$ca = $options['ca'] ?? '';
$directory = realpath($options['logs'] ?? '');
if (!is_string($ca) || !is_file($ca) || $directory === false || !is_dir($directory)) {
    fwrite(STDERR, "Specify --ca=<public local CA> and --logs=<private Apache log directory>.\n");
    exit(1);
}
$results = [];
foreach (['marketing', 'my', 'app', 'admin', 'book'] as $surface) {
    $path = $directory . '/' . $surface . '-apache-access.log';
    $offset = is_file($path) ? filesize($path) : 0;
    $marker = 'M1SYNTHETIC' . bin2hex(random_bytes(12));
    $host = ($surface === 'marketing' ? '' : $surface . '.') . 'horselane.test';
    $curl = curl_init('https://' . $host . ($surface === 'marketing' ? '/' : '/index.php/') . $marker . '?token=' . $marker);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_PROXY => '',
        CURLOPT_RESOLVE => [$host . ':443:127.0.0.1'], CURLOPT_CAINFO => $ca,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $marker, 'Cookie: m1_synthetic=' . $marker,
            'Referer: https://' . $host . '/' . $marker, 'User-Agent: ' . $marker, 'X-M1-Synthetic: ' . $marker]]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $tail = '';
    for ($attempt = 0; $attempt < 20; $attempt++) {
        clearstatcache(true, $path);
        if (is_file($path) && filesize($path) > $offset) {
            $file = fopen($path, 'rb');
            fseek($file, $offset);
            $tail = stream_get_contents($file);
            fclose($file);
            break;
        }
        usleep(100000);
    }
    $lines = array_values(array_filter(explode("\n", trim($tail))));
    $shape = $lines !== [];
    foreach ($lines as $line) {
        $shape = $shape && preg_match('/\A\[[^\]\r\n]+\] (?:GET|HEAD|POST|PUT|PATCH|DELETE|OPTIONS) [1-5][0-9]{2} (?:[0-9]+|-)\r?\z/D', $line) === 1;
    }
    $results[$surface] = ['https_response' => is_string($body) && in_array($status, [403, 404], true),
        'new_records_present' => $tail !== '', 'safe_record_shape' => $shape,
        'path_query_headers_absent' => $tail !== '' && !str_contains($tail, $marker)
            && !str_contains($tail, '?') && !str_contains($tail, 'https://')];
}
$success = true;
foreach ($results as $result) { $success = $success && !in_array(false, $result, true); }
echo json_encode(['success' => $success, 'checks' => $results], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
exit($success ? 0 : 1);
