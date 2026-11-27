<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Http;

/**
 * Static route table. Path parameters are validated by regex in the pattern
 * itself, so controllers never receive an unvalidated id (C-IN-1 / SR-03).
 */
final class Router
{
    /** @var array<int,array{method:string,regex:string,handler:array,params:array}> */
    private array $routes = [];

    private const TYPES = [
        'lab'     => '0[1-8]',
        'task'    => 't[0-9]{1,2}',
        'num'     => '[0-9]{1,9}',
        'slug'    => '[a-z0-9\-]{1,40}',
    ];

    /** @param array{0:class-string,1:string} $handler */
    public function add(string $method, string $pattern, array $handler): void
    {
        $params = [];
        $regex = \preg_replace_callback('/\{(\w+)(?::([^}]+))?\}/', function ($m) use (&$params) {
            $params[] = $m[1];
            $type = $m[2] ?? (self::TYPES[$m[1]] ?? '[^/]+');
            return '(' . $type . ')';
        }, $pattern);
        $this->routes[] = [
            'method'  => \strtoupper($method),
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
            'params'  => $params,
        ];
    }

    /** @return array{handler:array,params:array<string,string>}|null */
    public function match(string $method, string $path): ?array
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        foreach ($this->routes as $r) {
            if ($r['method'] !== $method) {
                continue;
            }
            if (\preg_match($r['regex'], $path, $m)) {
                $params = [];
                foreach ($r['params'] as $i => $name) {
                    $params[$name] = $m[$i + 1];
                }
                return ['handler' => $r['handler'], 'params' => $params];
            }
        }
        return null;
    }
}
