<?php
declare(strict_types=1);

// Local acceptance probe only. Never sends requests to hosted or arbitrary destinations.
$options = getopt('', ['ca:']);
$ca = $options['ca'] ?? '';
if (!is_string($ca) || !is_file($ca)) {
    fwrite(STDERR, "Usage: php bin/verify-http.php --ca=<local public CA PEM>\n");
    exit(1);
}
$passed = 0;
$failed = [];
function check(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) { $passed++; } else { $failed[] = $label; }
}
function request(string $surface, string $path, string $method = 'GET', array $fields = [], array $extra = [], bool $cookies = false): array
{
    global $ca;
    static $client;
    if (!in_array($surface, ['marketing', 'my', 'app', 'admin', 'book'], true) || !str_starts_with($path, '/')) {
        throw new RuntimeException('Only fixed local targets are allowed.');
    }
    $client ??= curl_init();
    curl_reset($client);
    $host = ($surface === 'marketing' ? '' : $surface . '.') . 'horselane.test';
    $headers = [];
    curl_setopt_array($client, [CURLOPT_URL => 'https://' . $host . $path,
        CURLOPT_RESOLVE => [$host . ':443:127.0.0.1'], CURLOPT_PROXY => '',
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CAINFO => $ca, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => $extra,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headers): int {
            if (str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $headers[strtolower(trim($key))][] = trim($value);
            }
            return strlen($line);
        }]);
    // An in-memory curl cookie engine, never a persisted cookie jar/session ID.
    if ($cookies) { curl_setopt($client, CURLOPT_COOKIEFILE, ''); }
    else { curl_setopt($client, CURLOPT_COOKIE, ''); }
    if ($method === 'POST') {
        curl_setopt($client, CURLOPT_POST, true);
        curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($fields));
    } elseif ($method === 'HEAD') {
        curl_setopt($client, CURLOPT_NOBODY, true);
    } elseif ($method !== 'GET') {
        curl_setopt($client, CURLOPT_CUSTOMREQUEST, $method);
    }
    $body = curl_exec($client);
    if (!is_string($body)) { throw new RuntimeException('Verified local HTTPS request failed: ' . curl_errno($client)); }
    return ['status' => curl_getinfo($client, CURLINFO_RESPONSE_CODE), 'body' => $body, 'headers' => $headers];
}
try {
    $previewTitles = ['my' => 'Good morning, Alex.', 'app' => 'A clear view of the day.',
        'admin' => 'Quietly keeping things running.', 'book' => 'A little space to ride.'];
    foreach (['my', 'app', 'admin', 'book'] as $surface) {
        $page = request($surface, '/index.php/preview');
        check($page['status'] === 200 && str_contains($page['body'], 'fictional'), "$surface preview");
        check(str_contains($page['body'], '<h1') && str_contains($page['body'], $previewTitles[$surface]), "$surface preview content");
        check(str_contains($page['body'], '/assets/branding/wordmark-white.svg')
            && str_contains($page['body'], '/assets/branding/monogram-white.svg'), "$surface approved responsive identity");
        check(str_contains($page['body'], 'alt="HorseLane"') && str_contains($page['body'], '/assets/branding/favicon.svg')
            && str_contains($page['body'], '/assets/branding/favicon.ico') && str_contains($page['body'], '/assets/branding/touch-icon-180.png'), "$surface accessible identity and icons");
        check(!isset($page['headers']['set-cookie']), "$surface preview has no identity session");
        $csp = $page['headers']['content-security-policy'][0] ?? '';
        check(str_contains($csp, "default-src 'none'") && str_contains($csp, "script-src 'self'")
            && !str_contains($csp, 'unsafe-inline'), "$surface CSP");
        check(($page['headers']['x-content-type-options'][0] ?? '') === 'nosniff', "$surface nosniff");
        check(($page['headers']['referrer-policy'][0] ?? '') === 'same-origin', "$surface browser form Origin policy");
        check(preg_match('/\A[0-9a-f]{32}\z/', $page['headers']['x-request-id'][0] ?? '') === 1, "$surface request ID");
        check(request($surface, '/index.php/protected?tenant=123&role=owner')['status'] === 403, "$surface protected boundary");
        check(request($surface, '/index.php/not-a-route')['status'] === 404, "$surface missing route");
        check(request($surface, '/index.php/preview', 'DELETE')['status'] === 405, "$surface method boundary");
        if ($surface !== 'app') {
            check(request($surface, '/index.php/design-system')['status'] === 404, "$surface no reference route");
        }
    }
    foreach (['marketing', 'my', 'app', 'admin', 'book'] as $surface) {
        foreach (['/.env', '/.git/config', '/config/local.php', '/src/Core/Application.php', '/vendor/autoload.php',
            '/bin/migrate.php', '/database/migrations/0001_create_migration_history.php', '/tests/bootstrap.php',
            '/docs/M0_ENVIRONMENT.md', '/storage/private.txt', '/phpmyadmin/', '/adminer/', '/HorseLane-brand.zip'] as $path) {
            $denied = request($surface, $path);
            check(in_array($denied['status'], [403, 404], true), "$surface denies $path");
        }
        foreach (['/assets/css/horselane.css', '/assets/fonts/Inter-latin.woff2', '/assets/fonts/Lora-latin.woff2',
            '/assets/vendor/bootstrap/bootstrap.min.css', '/assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2'] as $path) {
            check(request($surface, $path)['status'] === 200, "$surface local asset $path");
        }
        foreach (['wordmark.svg', 'wordmark-white.svg', 'monogram.svg', 'monogram-white.svg', 'favicon.svg', 'favicon.ico', 'touch-icon-180.png'] as $file) {
            $asset = request($surface, '/assets/branding/' . $file);
            check($asset['status'] === 200 && hash('sha256', $asset['body']) === hash_file('sha256', dirname(__DIR__) . '/assets/branding/' . $file), "$surface exact approved asset $file");
            $type = strtolower(trim(explode(';', $asset['headers']['content-type'][0] ?? '')[0]));
            $expected = str_ends_with($file, '.svg') ? ['image/svg+xml']
                : (str_ends_with($file, '.png') ? ['image/png'] : ['image/x-icon', 'image/vnd.microsoft.icon']);
            check(in_array($type, $expected, true), "$surface branding MIME type $file");
        }
        check(request($surface, '/', extra: ['Host: untrusted.invalid'])['status'] === 403, "$surface unknown Apache Host");
    }
    $marketing = request('marketing', '/');
    check($marketing['status'] === 200 && str_contains($marketing['body'], 'HorseLane'), 'static marketing');
    check(!isset($marketing['headers']['set-cookie']), 'marketing has no session');
    check(str_contains($marketing['body'], '/assets/branding/wordmark.svg')
        && str_contains($marketing['body'], '/assets/branding/monogram.svg') && str_contains($marketing['body'], 'alt="HorseLane"'), 'independent marketing approved identity');
    check(str_contains($marketing['body'], '/assets/branding/favicon.svg') && str_contains($marketing['body'], '/assets/branding/touch-icon-180.png'), 'independent marketing icons');
    check(request('marketing', '/index.php')['status'] === 403, 'marketing PHP denied');
    $page = request('app', '/index.php/design-system?secret=M1-PRIVATE-QUERY', cookies: true);
    check($page['status'] === 200, 'reference GET');
    $cookie = implode(';', $page['headers']['set-cookie'] ?? []);
    check(str_contains($cookie, '__Host-hl-app=') && str_contains(strtolower($cookie), 'secure')
        && str_contains(strtolower($cookie), 'httponly') && str_contains(strtolower($cookie), 'samesite=lax')
        && !str_contains(strtolower($cookie), 'domain='), 'secure host-only reference cookie');
    preg_match('/name="_csrf" value="([a-f0-9]{64})"/', $page['body'], $match);
    $token = $match[1] ?? '';
    check($token !== '', 'reference scoped CSRF token');
    check(request('app', '/index.php/design-system', 'POST', [], cookies: true)['status'] === 403, 'missing CSRF');
    check(request('app', '/index.php/design-system', 'POST', ['_csrf' => $token], ['Origin: https://my.horselane.test'], true)['status'] === 403, 'sibling origin denied');
    check(request('app', '/index.php/design-system', 'POST', ['_csrf' => $token], ['Origin: null'], true)['status'] === 403, 'opaque origin remains denied');
    $invalid = request('app', '/index.php/design-system', 'POST', ['_csrf' => $token,
        'facility' => '<script>M1-PRIVATE-INPUT</script>', 'duration' => '15'], cookies: true);
    check($invalid['status'] === 422, 'server validation');
    check(str_contains($invalid['body'], '&lt;script&gt;M1-PRIVATE-INPUT&lt;/script&gt;')
        && !str_contains($invalid['body'], '<script>M1-PRIVATE-INPUT'), 'escaped preserved input');
    $valid = request('app', '/index.php/design-system', 'POST', ['_csrf' => $token, 'facility' => 'Fictional school', 'duration' => '60'], ['Origin: https://app.horselane.test'], true);
    check($valid['status'] === 303 && ($valid['headers']['location'][0] ?? '') === '/index.php/design-system#forms', 'reference PRG');
    check(str_contains(request('app', '/index.php/design-system', cookies: true)['body'], 'Example validated successfully'), 'reference success flash');
    check(!str_contains(request('app', '/index.php/design-system', cookies: true)['body'], 'Example validated successfully'), 'flash consumed');
    $head = request('app', '/index.php/design-system', 'HEAD', cookies: true);
    check($head['status'] === 200 && $head['body'] === '', 'HEAD body suppressed');
    check(request('app', '/index.php/design-system', 'POST', ['notes' => str_repeat('x', 17000)], cookies: true)['status'] === 413, 'oversized body denied');
    $bad = request('app', '/index.php/not-a-route?secret=M1-PRIVATE-QUERY');
    check(!preg_match('/(?:Stack trace|PDOException|[A-Z]:\\\\|password=)/', $bad['body']), 'safe HTTP errors');
} catch (Throwable $e) {
    $failed[] = $e->getMessage();
}
echo json_encode(['passed' => $passed, 'failed' => $failed, 'success' => $failed === []], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
exit($failed === [] ? 0 : 1);
