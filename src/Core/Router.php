<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var list<array{method: string, pattern: string, regex: string, handler: callable|array{class-string, string}, middlewares: list<class-string>}> */
    private array $routes = [];

    /**
     * @param callable|array{class-string, string} $handler
     * @param list<class-string> $middlewares
     */
    public function get(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('GET', $pattern, $handler, $middlewares);
    }

    /**
     * @param callable|array{class-string, string} $handler
     * @param list<class-string> $middlewares
     */
    public function post(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('POST', $pattern, $handler, $middlewares);
    }

    /**
     * @param callable|array{class-string, string} $handler
     * @param list<class-string> $middlewares
     */
    private function add(string $method, string $pattern, callable|array $handler, array $middlewares): void
    {
        $normalized = $pattern === '/' ? '/' : rtrim($pattern, '/');
        $regex = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $normalized);
        $this->routes[] = [
            'method' => $method,
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(Request $request): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method) {
                continue;
            }
            if (preg_match($route['regex'], $request->path, $matches) === 1) {
                $params = [];
                foreach ($matches as $key => $val) {
                    if (is_string($key)) {
                        $params[$key] = $val;
                    }
                }
                $request->params = $params;

                foreach ($route['middlewares'] as $middlewareClass) {
                    $middleware = new $middlewareClass();
                    $middleware->handle($request);
                }

                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $method] = $handler;
                    $controller = new $class();
                    $controller->$method($request);
                } else {
                    $handler($request);
                }
                return;
            }
        }

        http_response_code(404);
        View::render('pages/error', [
            'pageTitle' => Copy::get('errors.not_found_title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('errors.not_found_desc'),
            'noindex' => true,
            'statusCode' => 404,
            'errorHeading' => Copy::get('errors.not_found_title'),
            'errorMessage' => Copy::get('errors.not_found_desc'),
        ]);
    }
}
