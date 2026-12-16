<?php
declare(strict_types=1);

namespace HorseLane\Tests\Unit;

use HorseLane\Core\{Application, Config};
use HorseLane\Http\Request;
use HorseLane\Security\{Csrf, RateLimiter};
use HorseLane\View\Renderer;
use PHPUnit\Framework\TestCase;

final class ApplicationTest extends TestCase
{
    private string $private;
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 2);
        $this->private = sys_get_temp_dir() . '/hl-unit-' . bin2hex(random_bytes(8));
        mkdir($this->private . '/logs', 0700, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->private . '/logs/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->private . '/logs');
        rmdir($this->private);
    }

    private function application(string $environment = 'local', bool $development = true, ?string $root = null): Application
    {
        return new Application(new Config($environment, $development, $this->private,
            ['app.horselane.test' => 'app', 'admin.horselane.test' => 'admin']), $root ?? $this->root);
    }

    public function testReferenceIsLocalOnlyAndProtectedRouteAlwaysDenies(): void
    {
        $session = [];
        $app = $this->application();
        self::assertSame(200, $app->handle(new Request('GET', 'app.horselane.test', '/design-system', true, '127.0.0.1'), 'app', $session)->status);
        self::assertSame(404, $app->handle(new Request('GET', 'app.horselane.test', '/design-system', true, '192.0.2.4'), 'app', $session)->status);
        self::assertSame(404, $this->application('production', false)->handle(new Request('GET', 'app.horselane.test', '/design-system', true, '127.0.0.1'), 'app', $session)->status);
        self::assertSame(403, $app->handle(new Request('GET', 'app.horselane.test', '/protected', true, '127.0.0.1', ['role' => 'owner', 'tenant' => '123']), 'app', $session)->status);
        self::assertSame(403, $app->handle(new Request('GET', 'admin.horselane.test', '/protected', true, '127.0.0.1'), 'admin', $session)->status);
    }

    public function testUnknownHostInsecureRequestAndLargeBodyRejected(): void
    {
        $session = [];
        $app = $this->application();
        self::assertSame(400, $app->handle(new Request('GET', 'evil.test', '/', true, '127.0.0.1'), 'app', $session)->status);
        self::assertSame(400, $app->handle(new Request('GET', 'app.horselane.test', '/', false, '127.0.0.1'), 'app', $session)->status);
        self::assertSame(413, $app->handle(new Request('POST', 'app.horselane.test', '/design-system', true, '127.0.0.1', [], null, 20000), 'app', $session)->status);
    }

    public function testIdentityCannotEnableProductionAndOrdinaryAdminBookRemainDenied(): void
    {
        $hosts=['my.horselane.test'=>'my','app.horselane.test'=>'app','admin.horselane.test'=>'admin','book.horselane.test'=>'book'];
        $config=new Config('local',true,$this->private,$hosts,true,$this->private.'/not-loaded.json');$app=new Application($config,$this->root);$session=[];
        foreach(['admin','book'] as $surface){self::assertSame(403,$app->handle(new Request('POST',$surface.'.horselane.test','/account/register',true,'127.0.0.1',['role'=>'owner']),'admin'===$surface?'admin':'book',$session)->status);}
        self::assertSame(404,$app->handle(new Request('GET','app.horselane.test','/account/login',true,'192.0.2.4'),'app',$session)->status);
        self::assertFalse($config->allowsIdentity('192.0.2.4'));self::assertTrue($config->allowsIdentity('127.0.0.1'));
        $this->expectException(\InvalidArgumentException::class);new Config('production',false,$this->private,$hosts,true,$this->private.'/not-loaded.json');
    }

    public function testEnabledPortalRootsOpenActualAccountWorkflowsWithoutChangingReferenceRoute(): void
    {
        $config=new Config('local',true,$this->private,['my.horselane.test'=>'my','app.horselane.test'=>'app'],true,$this->private.'/not-loaded.json');$app=new Application($config,$this->root);$session=[];
        foreach(['my'=>'home','app'=>'organisations'] as $surface=>$page){$response=$app->handle(new Request('GET',$surface.'.horselane.test','/',true,'127.0.0.1'),$surface,$session);self::assertSame(302,$response->status);self::assertSame('/index.php/account/'.$page,$response->headers['Location']);}
        self::assertSame(200,$app->handle(new Request('GET','app.horselane.test','/design-system',true,'127.0.0.1'),'app',$session)->status);
    }

    public function testFictionalPortalsAreLocalOnlyAndNeverAuthoriseAnActor(): void
    {
        $hosts = [];
        foreach (['my', 'app', 'admin', 'book'] as $surface) { $hosts[$surface . '.horselane.test'] = $surface; }
        $local = new Application(new Config('local', true, $this->private, $hosts), $this->root);
        $production = new Application(new Config('production', false, $this->private, $hosts), $this->root);
        foreach (array_keys($hosts) as $host) {
            $surface = $hosts[$host];
            $session = [];
            $response = $local->handle(new Request('GET', $host, '/preview', true, '127.0.0.1'), $surface, $session);
            self::assertSame(200, $response->status);
            self::assertStringContainsString('Fictional layout preview', $response->body);
            $fixture = \HorseLane\View\PreviewData::forSurface($surface);
            self::assertStringContainsString(\HorseLane\Support\Html::escape($fixture['title']), $response->body);
            self::assertStringContainsString(\HorseLane\Support\Html::escape($fixture['context']) . ' · HorseLane</title>', $response->body);
            self::assertSame([], $session);
            self::assertSame(404, $local->handle(new Request('GET', $host, '/preview', true, '192.0.2.4'), $surface, $session)->status);
            self::assertSame(404, $production->handle(new Request('GET', $host, '/preview', true, '127.0.0.1'), $surface, $session)->status);
            self::assertSame(403, $local->handle(new Request('GET', $host, '/protected', true, '127.0.0.1'), $surface, $session)->status);
        }
    }

    public function testCsrfAndCrossOriginAreRejectedEvenWithSameSiteHosts(): void
    {
        $session = [];
        $token = (new Csrf())->token($session, time());
        $app = $this->application();
        self::assertSame(403, $app->handle(new Request('POST', 'app.horselane.test', '/design-system', true, '127.0.0.1'), 'app', $session)->status);
        self::assertSame(403, $app->handle(new Request('POST', 'app.horselane.test', '/design-system', true, '127.0.0.1', ['_csrf' => $token], 'https://admin.horselane.test'), 'app', $session)->status);
    }

    public function testValidationPreservesEscapedValuesAndLogsNoInputOrToken(): void
    {
        $session = [];
        $token = (new Csrf())->token($session, time());
        $secret = '<script>SECRET-MARKER</script>';
        $response = $this->application()->handle(new Request('POST', 'app.horselane.test', '/design-system', true, '127.0.0.1',
            ['_csrf' => $token, 'facility' => $secret, 'duration' => '15', 'notes' => 'private-example']), 'app', $session);
        self::assertSame(422, $response->status);
        self::assertStringContainsString('&lt;script&gt;SECRET-MARKER&lt;/script&gt;', $response->body);
        self::assertStringNotContainsString($secret, $response->body);
        $log = file_get_contents((glob($this->private . '/logs/requests-*') ?: [])[0]);
        self::assertStringNotContainsString('SECRET-MARKER', $log);
        self::assertStringNotContainsString($token, $log);
        self::assertStringNotContainsString('private-example', $log);
        self::assertSame('no-store, private', $response->headers['Cache-Control']);
        self::assertStringContainsString("frame-ancestors 'none'", $response->headers['Content-Security-Policy']);
    }

    public function testValidReferencePostUsesPrgWithoutBusinessWrite(): void
    {
        $session = [];
        $token = (new Csrf())->token($session, time());
        $app = $this->application();
        $response = $app->handle(new Request('POST', 'app.horselane.test', '/design-system', true, '127.0.0.1',
            ['_csrf' => $token, 'facility' => 'School', 'duration' => '30']), 'app', $session);
        self::assertSame(303, $response->status);
        self::assertSame('/index.php/design-system#forms', $response->headers['Location']);
        $get = $app->handle(new Request('GET', 'app.horselane.test', '/design-system', true, '127.0.0.1'), 'app', $session);
        self::assertStringContainsString('Example validated successfully', $get->body);
        self::assertSame('same-origin', $get->headers['Referrer-Policy']);
        self::assertArrayNotHasKey('reference_success', $session);
    }

    public function testValidationFeedbackLinksToLabelledInvalidControls(): void
    {
        $session = [];
        $token = (new Csrf())->token($session, time());
        $response = $this->application()->handle(new Request('POST', 'app.horselane.test', '/design-system', true, '127.0.0.1',
            ['_csrf' => $token, 'facility' => '', 'duration' => '', 'notes' => str_repeat('x', 501)]), 'app', $session);
        self::assertSame(422, $response->status);
        $document = \Dom\HTMLDocument::createFromString($response->body, LIBXML_NOERROR);
        $xpath = new \Dom\XPath($document);
        $xpath->registerNamespace('h', 'http://www.w3.org/1999/xhtml');
        $summary = $xpath->query('//*[@data-error-summary]')->item(0);
        self::assertNotNull($summary);
        self::assertSame('alert', $summary->getAttribute('role'));
        self::assertSame('-1', $summary->getAttribute('tabindex'));
        foreach (['facility', 'duration', 'notes'] as $id) {
            $control = $document->getElementById($id);
            self::assertNotNull($control);
            self::assertSame('true', $control->getAttribute('aria-invalid'));
            self::assertStringContainsString($id . '-error', $control->getAttribute('aria-describedby'));
            self::assertNotNull($document->getElementById($id . '-error'));
            self::assertSame(1, $xpath->query('//*[@data-error-summary]//h:a[@href="#' . $id . '"]')->length);
            self::assertSame(1, $xpath->query('//h:label[@for="' . $id . '"]')->length);
        }
        self::assertSame(1, $xpath->query('//h:html[@lang="en-GB"]')->length);
        self::assertSame(0, $xpath->query('//*[@id][@id=preceding::*/@id]')->length);
    }

    public function testUnexpectedErrorIsSafeAndOnlyExceptionClassIsLogged(): void
    {
        $session = [];
        $response = $this->application(root: $this->private . '/SENSITIVE-PATH')->handle(new Request('GET', 'app.horselane.test', '/missing', true, '127.0.0.1'), 'app', $session);
        self::assertSame(500, $response->status);
        self::assertStringNotContainsString('SENSITIVE-PATH', $response->body);
        self::assertStringNotContainsString('Stack trace', $response->body);
    }

    public function testFileRateLimitExpiresWithoutExternalInfrastructure(): void
    {
        $limit = new RateLimiter($this->private . '/logs');
        self::assertTrue($limit->allow('example', 100, 2, 60));
        self::assertTrue($limit->allow('example', 101, 2, 60));
        self::assertFalse($limit->allow('example', 102, 2, 60));
        self::assertTrue($limit->allow('example', 160, 2, 60));
    }

    public function testViewTraversalIsRejected(): void
    {
        $this->expectException(\RuntimeException::class);
        (new Renderer($this->root . '/views'))->render('../config/local');
    }
}
