<?php
declare(strict_types=1);

namespace HorseLane\Core;

use HorseLane\Http\{HostResolver, Request, Response, Router};
use HorseLane\Security\{Csrf, RateLimiter, Session};
use HorseLane\Support\{ErrorReporter, Html, RequestLogger, Validator};
use HorseLane\View\{Components, PreviewData, Renderer};
use Throwable;

final readonly class Application
{
    public function __construct(private Config $config, private string $root,private ?string $requestId=null) {}

    public function handle(Request $request, string $surface, ?array &$session = null): Response
    {
        $started = microtime(true);
        $id = $this->requestId ?? bin2hex(random_bytes(16));
        $headers = Response::securityHeaders($id);
        $routeName = 'request-rejected';
        $exceptionClass = null;
        $renderer = new Renderer($this->root . '/views');
        try {
            try {
                $host = (new HostResolver())->resolve($request->host, $this->config->hosts, $surface);
            } catch (\InvalidArgumentException) {
                $response = $this->error($renderer, 400, $id);
                return $this->finish($response, $headers, $request, $surface, 'bad-host', $id, $started);
            }
            $bodyLimit=$request->method==='POST'&&in_array($request->path,['/account/records','/account/care'],true)?9*1024*1024:16384;
            if (!$request->https || $request->contentLength > $bodyLimit) {
                $status = !$request->https ? 400 : 413;
                return $this->finish($this->error($renderer, $status, $id), $headers, $request, $surface, 'request-rejected', $id, $started);
            }
            if(in_array($request->path,['/hire','/events'],true)&&$surface==='book'&&$this->config->allowsIdentity($request->peer)){
                $headers['X-HorseLane-Environment']=$this->config->environment;
                if($session===null){$directory=$this->config->privateRoot.'/sessions/book';if(!is_dir($directory)&&!mkdir($directory,0700)){throw new \RuntimeException('Private guest session storage unavailable.');}Session::start($this->config->privateRoot,'book');$session=&$_SESSION;}
                $runtime=\HorseLane\Identity\IdentityRuntime::load($this->config);$portal=$request->path==='/events'?new \HorseLane\Http\EventPortal($this->config,$renderer,$runtime):new \HorseLane\Http\BookingPortal($this->config,$renderer,$runtime);$response=$portal->handle($request,$surface,$host,$session);
                return $this->finish($response,$headers,$request,$surface,'public-hire',$id,$started);
            }
            if (str_starts_with($request->path, '/account/')) {
                if (!$this->config->allowsIdentity($request->peer)) {
                    return $this->finish($this->error($renderer,404,$id),$headers,$request,$surface,'account-unavailable',$id,$started);
                }
                if (!in_array($surface,['my','app'],true)) {
                    return $this->finish($this->error($renderer,403,$id),$headers,$request,$surface,'account-denied',$id,$started);
                }
                $routeName='account';
                $headers['X-HorseLane-Environment']=$this->config->environment;
                if($session===null){Session::start($this->config->privateRoot,$surface);$session=&$_SESSION;}
                $runtime=\HorseLane\Identity\IdentityRuntime::load($this->config);
                $response=(new \HorseLane\Http\AccountPortal($this->config,$renderer,$runtime))->handle($request,$surface,$host,$session);
                return $this->finish($response,$headers,$request,$surface,$routeName,$id,$started);
            }
            $router = new Router();
            $router->add('GET', '/', 'home');
            $router->add('GET', '/protected', 'protected');
            if ($this->config->allowsDevelopment($request->peer)) {
                $router->add('GET', '/preview', 'preview');
            }
            if ($surface === 'app' && $this->config->allowsDevelopment($request->peer)) {
                $router->add('GET', '/design-system', 'design-system');
                $router->add('POST', '/design-system', 'reference-submit');
            }
            $route = $router->match($request);
            $routeName = $route['name'];
            if ($route['status'] !== 200) {
                $response = $this->error($renderer, $route['status'], $id);
                if ($route['status'] === 405) {
                    $headers['Allow'] = 'GET, HEAD' . ($request->path === '/design-system' ? ', POST' : '');
                }
            } elseif ($routeName === 'home') {
                $response = $surface==='book'&&$this->config->allowsIdentity($request->peer)?new Response('',302,['Location'=>'/index.php/hire']):($this->config->allowsIdentity($request->peer)&&in_array($surface,['my','app'],true)
                    ? new Response('',302,['Location'=>'/index.php/account/'.($surface==='app'?'organisations':'home')])
                    : ($this->config->allowsDevelopment($request->peer)
                    ? new Response('', 302, ['Location' => $surface === 'app' ? '/index.php/design-system' : '/index.php/preview'])
                    : $this->error($renderer, 403, $id)));
            } elseif ($routeName === 'protected') {
                // No identity, role, tenant or entitlement is fabricated in M1.
                $response = $this->error($renderer, 403, $id);
            } elseif ($routeName === 'preview') {
                $referenceHost = array_search('app', $this->config->hosts, true);
                if (!is_string($referenceHost)) {
                    throw new \RuntimeException('Design reference host unavailable.');
                }
                $response = new Response($renderer->render('preview', ['surface' => $surface,
                    'data' => PreviewData::forSurface($surface), 'components' => new Components($renderer),
                    'referenceUrl' => 'https://' . $referenceHost . '/index.php/design-system']));
            } else {
                if ($session === null) {
                    Session::start($this->config->privateRoot, $surface);
                    $session = &$_SESSION;
                }
                $csrf = new Csrf();
                $values = ['facility' => 'Outdoor school', 'duration' => '60', 'notes' => ''];
                $errors = [];
                $status = 200;
                if ($routeName === 'reference-submit') {
                    if (!(new RateLimiter($this->config->privateRoot . '/logs'))->allow($surface . ':' . $request->peer, time())) {
                        return $this->finish($this->error($renderer, 429, $id), $headers + ['Retry-After' => '60'], $request, $surface, 'rate-limited', $id, $started);
                    }
                    if (!$csrf->valid($session, $request->input['_csrf'] ?? null, time(), $request->origin, $host)) {
                        return $this->finish($this->error($renderer, 403, $id), $headers, $request, $surface, 'csrf-rejected', $id, $started);
                    }
                    $validation = (new Validator())->referenceForm($request->input);
                    $values = $validation['values'];
                    $errors = $validation['errors'];
                    if ($errors === []) {
                        $session['reference_success'] = true;
                        return $this->finish(new Response('', 303, ['Location' => '/index.php/design-system#forms']), $headers, $request, $surface, $routeName, $id, $started);
                    }
                    $status = 422;
                }
                $success = ($session['reference_success'] ?? false) === true;
                unset($session['reference_success']);
                $response = new Response($renderer->render('reference', [
                    'components' => new Components($renderer), 'csrfToken' => $csrf->token($session, time()),
                    'values' => $values, 'errors' => $errors, 'success' => $success,
                ]), $status);
            }
        } catch (Throwable $e) {
            $exceptionClass = $e::class;
            (new ErrorReporter($this->config->privateRoot . '/logs', $id))->record('exception', $exceptionClass);
            $response = new Response('<!doctype html><html lang="en-GB"><meta charset="utf-8"><title>HorseLane</title><h1>Something went wrong</h1><p>Please try again. Reference: ' . Html::escape($id) . '</p></html>', 500);
        }
        return $this->finish($response, $headers, $request, $surface, $routeName, $id, $started, $exceptionClass);
    }

    private function finish(Response $response, array $headers, Request $request, string $surface, string $route, string $id, float $started, ?string $exception = null): Response
    {
        $method = in_array($request->method, ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], true) ? $request->method : 'OTHER';
        (new RequestLogger($this->config->privateRoot . '/logs'))->record($id, $method, $surface, $route, $response->status, microtime(true) - $started, $exception);
        return new Response($response->body, $response->status, array_replace($headers, $response->headers));
    }

    private function error(Renderer $renderer, int $status, string $id): Response
    {
        return new Response($renderer->render('error', ['status' => $status, 'requestId' => $id]), $status);
    }
}
