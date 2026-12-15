<?php
declare(strict_types=1);

namespace HorseLane\Security;

use RuntimeException;

final readonly class RateLimiter
{
    public function __construct(private string $directory) {}

    public function allow(string $scope, int $now, int $limit = 30, int $window = 60): bool
    {
        $file = fopen($this->directory . '/reference-rate-' . hash('sha256', $scope) . '.json', 'c+');
        if ($file === false || !flock($file, LOCK_EX)) {
            throw new RuntimeException('Rate-limit storage unavailable.');
        }
        try {
            $record = json_decode(stream_get_contents($file), true);
            if (!is_array($record) || ($record['until'] ?? 0) <= $now) {
                $record = ['until' => $now + $window, 'count' => 0];
            }
            if ($record['count'] >= $limit) {
                return false;
            }
            $record['count']++;
            rewind($file);
            ftruncate($file, 0);
            fwrite($file, json_encode($record, JSON_THROW_ON_ERROR));
            fflush($file);
            return true;
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }
    }
}
