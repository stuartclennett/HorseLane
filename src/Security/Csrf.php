<?php
declare(strict_types=1);

namespace HorseLane\Security;

final class Csrf
{
    public function token(array &$session, int $now): string
    {
        if (!isset($session['csrf']) || $session['csrf']['expires'] <= $now) {
            $session['csrf'] = ['token' => bin2hex(random_bytes(32)), 'expires' => $now + 3600];
        }
        return $session['csrf']['token'];
    }

    public function valid(array $session, mixed $candidate, int $now, ?string $origin, string $host): bool
    {
        return is_string($candidate) && isset($session['csrf']['token'], $session['csrf']['expires'])
            && $session['csrf']['expires'] > $now
            && ($origin === null || in_array($origin, ['https://' . $host, 'https://' . $host . ':443'], true))
            && hash_equals($session['csrf']['token'], $candidate);
    }
}
