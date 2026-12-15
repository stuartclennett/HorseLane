<?php
declare(strict_types=1);

namespace HorseLane\Tests\Unit;

use HorseLane\Core\Config;
use HorseLane\Database\{Credentials, Migration, TestTarget};
use HorseLane\Http\{HostResolver, Request, Router};
use HorseLane\Security\Csrf;
use HorseLane\Support\{Html, Validator};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SecurityTest extends TestCase
{
    public function testTrustedHostNormalisesOnlyAllowedHttpsPort(): void
    {
        self::assertSame('app.horselane.test', (new HostResolver())->resolve('APP.HORSELANE.TEST:443', ['app.horselane.test' => 'app'], 'app'));
    }

    public static function badHosts(): array
    {
        return array_map(static fn ($host) => [$host], ['evil.test', 'app.horselane.test.evil', 'app.horselane.test:80', 'app.horselane.test.', 'user@app.horselane.test', "app.horselane.test\r\nX-Foo: secret", 'app.horselane.test/path']);
    }

    #[DataProvider('badHosts')]
    public function testUntrustedHostRejected(string $host): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new HostResolver())->resolve($host, ['app.horselane.test' => 'app'], 'app');
    }

    public function testHostCannotSelectDifferentEntrySurface(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new HostResolver())->resolve('admin.horselane.test', ['admin.horselane.test' => 'admin'], 'app');
    }

    public function testCsrfExpiryOriginAndInputType(): void
    {
        $session = [];
        $csrf = new Csrf();
        $token = $csrf->token($session, 100);
        self::assertSame(64, strlen($token));
        self::assertTrue($csrf->valid($session, $token, 101, 'https://app.horselane.test', 'app.horselane.test'));
        self::assertFalse($csrf->valid($session, $token, 101, 'https://my.horselane.test', 'app.horselane.test'));
        self::assertFalse($csrf->valid($session, $token, 101, 'null', 'app.horselane.test'));
        self::assertFalse($csrf->valid($session, [$token], 101, null, 'app.horselane.test'));
        self::assertFalse($csrf->valid($session, 'wrong', 101, null, 'app.horselane.test'));
        self::assertFalse($csrf->valid($session, $token, 3700, null, 'app.horselane.test'));
        self::assertNotSame($token, $csrf->token($session, 3700));
    }

    public function testOutputEscapingAndInvalidUtf8Substitution(): void
    {
        self::assertSame('&lt;script&gt;&quot;&#039;&amp;', Html::escape('<script>"\'&'));
        self::assertStringContainsString('�', Html::escape("invalid\xFF"));
    }

    public function testValidationRejectsArraysUnapprovedPeriodsAndLongValues(): void
    {
        $validation = (new Validator())->referenceForm(['facility' => ['malicious'], 'duration' => '15', 'notes' => str_repeat('é', 501)]);
        self::assertSame(['facility', 'duration', 'notes'], array_keys($validation['errors']));
        $valid = (new Validator())->referenceForm(['facility' => ' School ', 'duration' => '60', 'notes' => '<b>example</b>']);
        self::assertSame([], $valid['errors']);
        self::assertSame('School', $valid['values']['facility']);
    }

    public function testProductionCannotEnableDevelopmentPages(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Config('production', true, sys_get_temp_dir(), ['app.test' => 'app']);
    }

    public function testPrivateRuntimeCannotBeInsideCheckout(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Config('local', true, dirname(__DIR__, 2) . '/public/app', ['app.test' => 'app']);
    }

    public function testRouterDistinguishesMissingAndDisallowedMethods(): void
    {
        $router = new Router();
        $router->add('GET', '/reference', 'reference');
        self::assertSame(405, $router->match(new Request('POST', 'app.test', '/reference', true, '127.0.0.1'))['status']);
        self::assertSame(404, $router->match(new Request('GET', 'app.test', '/missing', true, '127.0.0.1'))['status']);
        self::assertSame('reference', $router->match(new Request('HEAD', 'app.test', '/reference', true, '127.0.0.1'))['name']);
    }

    public function testTestTargetRefusesDevFileBeforeOpeningIt(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TestTarget::load(dirname(__DIR__, 2) . '/config/local.php');
    }

    public function testTestCredentialsCannotPointAtDevelopmentOrAlternateServer(): void
    {
        $dev = Credentials::fromArray(['host' => '127.0.0.1', 'port' => 3307, 'database' => 'horselane_dev', 'username' => 'hl_dev_app', 'password' => 'not-used', 'environment' => 'dev']);
        self::assertFalse($dev->isTestTarget());
        $test = Credentials::fromArray(['host' => '127.0.0.1', 'port' => 3306, 'database' => 'horselane_test', 'username' => 'hl_test', 'password' => 'not-used', 'environment' => 'test']);
        self::assertFalse($test->isTestTarget());
        $this->expectException(\InvalidArgumentException::class);
        $dev->connect('test'); // Refused before any network connection.
    }

    public function testMigrationsRequireExplicitInnoDbNotAnEngineInAComment(): void
    {
        $this->expectException(\RuntimeException::class);
        new Migration('0002_bad_engine', str_repeat('a', 64), ['CREATE TABLE wrong (id INT) /* ENGINE=InnoDB */']);
    }
}
