<?php
declare(strict_types=1);

namespace HorseLane\Identity;

use PDO;
use RuntimeException;

final readonly class Throttle
{
    public function __construct(private PDO $pdo, #[\SensitiveParameter] private string $key)
    {
        if (strlen($key) < 32) {
            throw new RuntimeException('Private rate-limit key unavailable.');
        }
    }

    public function allow(string $scope, #[\SensitiveParameter] string $subject, int $limit, int $window, int $now, bool $increment = true): bool
    {
        if (!$this->pdo->inTransaction() || $limit < 1 || $window < 1 || $now < 0) {
            throw new RuntimeException('Invalid transactional throttle context.');
        }
        $start = intdiv($now, $window) * $window;
        $digest = hash_hmac('sha256', $scope . "\0" . $subject . "\0" . $start, $this->key);
        $insert = $this->pdo->prepare('INSERT INTO authentication_rate_buckets(bucket_key,hits,expires_at) VALUES (?,0,?) ON DUPLICATE KEY UPDATE bucket_key=bucket_key');
        $insert->execute([$digest, gmdate('Y-m-d H:i:s', $start + $window)]);
        $read = $this->pdo->prepare('SELECT hits FROM authentication_rate_buckets WHERE bucket_key=? FOR UPDATE');
        $read->execute([$digest]);
        if ((int) $read->fetchColumn() >= $limit) {
            return false;
        }
        if ($increment) {
            $update = $this->pdo->prepare('UPDATE authentication_rate_buckets SET hits=hits+1 WHERE bucket_key=?');
            $update->execute([$digest]);
        }
        return true;
    }
}
