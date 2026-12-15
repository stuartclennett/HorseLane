<?php
declare(strict_types=1);

namespace HorseLane\Tests\Support;

use HorseLane\Database\{Credentials, TestTarget};
use PDO;
use PHPUnit\Framework\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    protected static PDO $pdo;
    protected static Credentials $credentials;

    public static function setUpBeforeClass(): void
    {
        $path = getenv('HORSELANE_TEST_CONFIG');
        if (!is_string($path) || $path === '') {
            $pointer = dirname(__DIR__, 2) . '/config/test.local.php';
            if (!is_file($pointer)) {
                throw new \RuntimeException('Configure a test-only database file. Integration tests never fall back to dev/demo/root or SQLite.');
            }
            $path = require $pointer;
        }
        self::$credentials = TestTarget::load($path);
        self::$pdo = self::$credentials->connect('test');
    }
}
