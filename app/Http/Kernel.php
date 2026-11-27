<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Http;

use NullTack\Lab\Support\Container;

/**
 * Builds the request, runs middleware, dispatches to the router, emits the
 * response, and catches everything (generic 500; detail to storage/logs).
 */
final class Kernel
{
    /** @param callable[] $middleware */
    public function __construct(
        private Container $c,
        private Router $router,
        private array $middleware,
    ) {}

    public function handle(Request $request): Response
    {
        try {
            // middleware pipeline -> final = dispatch
            $runner = function (Request $req): Response {
                return $this->dispatch($req);
            };
            foreach (\array_reverse($this->middleware) as $mw) {
                $next = $runner;
                $runner = static fn(Request $req): Response => $mw($req, $next);
            }
            return $runner($request);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    private function dispatch(Request $request): Response
    {
        $route = $this->router->match($request->method, $request->path);
        if ($route === null) {
            return $this->c->get('view')->error(404, 'Not found', $request);
        }
        [$class, $method] = $route['handler'];
        $controller = $this->c->get($class);
        $result = $controller->$method($request, $route['params']);
        return $result instanceof Response ? $result : Response::html((string) $result);
    }

    private function fail(\Throwable $e): Response
    {
        $line = \sprintf("[%s] %s: %s in %s:%d\n", \date('c'), $e::class, $e->getMessage(), $e->getFile(), $e->getLine());
        @\file_put_contents(\NullTack\Lab\Support\Paths::storage('logs/app.log'), $line, \FILE_APPEND);
        $debug = (bool) ($this->c->get('config')['app']['debug'] ?? false);
        $detail = $debug ? $line : '';
        try {
            return $this->c->get('view')->error(500, 'Something went wrong', null, $detail);
        } catch (\Throwable) {
            return Response::html('<h1>500</h1><pre>' . \htmlspecialchars($detail) . '</pre>', 500);
        }
    }
}
