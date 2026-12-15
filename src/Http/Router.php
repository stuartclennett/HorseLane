<?php
declare(strict_types=1);

namespace HorseLane\Http;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, string $name): void
    {
        $this->routes[$path][$method] = $name;
    }

    public function match(Request $request): array
    {
        $method = $request->method === 'HEAD' ? 'GET' : $request->method;
        if (!isset($this->routes[$request->path])) {
            return ['name' => 'not-found', 'status' => 404];
        }
        return isset($this->routes[$request->path][$method])
            ? ['name' => $this->routes[$request->path][$method], 'status' => 200]
            : ['name' => 'method-not-allowed', 'status' => 405];
    }
}
