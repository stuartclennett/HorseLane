<?php
declare(strict_types=1);

namespace HorseLane\Security;

use RuntimeException;

final class Session
{
    public static function start(string $privateRoot, string $surface): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            throw new RuntimeException('Unexpected session state.');
        }
        $path = $privateRoot . '/sessions/' . $surface;
        if (!is_dir($path) || !is_writable($path)) {
            throw new RuntimeException('Private session storage unavailable.');
        }
        session_name('__Host-hl-' . $surface);
        session_save_path($path);
        if (ini_get('session.use_strict_mode') !== '1') {
            ini_set('session.use_strict_mode', '1');
        }
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', '43200');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'domain' => '', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
        if (ini_get('session.use_strict_mode') !== '1' || ini_get('session.use_only_cookies') !== '1'
            || ini_get('session.use_trans_sid') !== '0' || !session_start()) {
            throw new RuntimeException('Secure session unavailable.');
        }
    }

    public static function rotate(array &$session): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !session_regenerate_id(true)) {
            throw new RuntimeException('Session rotation failed.');
        }
        unset($session['csrf']);
    }
}
