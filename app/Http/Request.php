<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Http;

use function NullTack\Lab\base;

/** Immutable request built once from superglobals. Typed getters cap length (SR-10). */
final class Request
{
    /** @param array<string,string> $query @param array<string,string> $post @param array<string,string> $server */
    private function __construct(
        public readonly string $method,
        public readonly string $path,
        private array $query,
        private array $post,
        private array $server,
        private int $maxBytes,
    ) {}

    public static function capture(int $maxBytes = 512): self
    {
        $method = \strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri    = $_SERVER['REQUEST_URI'] ?? '/';
        $path   = \rawurldecode(\explode('?', $uri, 2)[0]);
        $path   = '/' . \trim($path, '/');

        // Strip the configured base_path so the router sees clean paths
        $basePath = \rtrim(base(), '/');
        if ($basePath !== '' && \str_starts_with($path, $basePath)) {
            $path = \substr($path, \strlen($basePath));
            if ($path === '' || $path === false) {
                $path = '/';
            }
        }

        return new self($method, $path === '//' ? '/' : $path,
            $_GET ?? [], $_POST ?? [], $_SERVER ?? [], $maxBytes);
    }

    public function isPost(): bool { return $this->method === 'POST'; }

    public function wantsJson(): bool
    {
        return ($this->server['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
            || \str_contains($this->server['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    public function string(string $key, string $default = ''): string
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? $default;
        if (!\is_string($v)) {
            return $default;
        }
        $v = \substr($v, 0, $this->maxBytes);
        // reject invalid UTF-8 and raw NUL at the boundary (SR-10)
        if (!\mb_check_encoding($v, 'UTF-8')) {
            return $default;
        }
        return \str_replace("\0", '', $v);
    }

    /** @return array<int,string> repeated/array field values, each capped and cleaned */
    public function strings(string $key): array
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? [];
        if (\is_string($v)) {
            $v = [$v];
        }
        if (!\is_array($v)) {
            return [];
        }
        $out = [];
        foreach ($v as $item) {
            if (\is_string($item)) {
                $item = \str_replace("\0", '', \substr($item, 0, $this->maxBytes));
                if (\mb_check_encoding($item, 'UTF-8')) {
                    $out[] = $item;
                }
            }
        }
        return $out;
    }

    public function int(string $key, int $default = 0): int
    {
        $v = $this->post[$key] ?? $this->query[$key] ?? null;
        return \is_numeric($v) ? (int) $v : $default;
    }

    public function server(string $key, string $default = ''): string
    {
        return (string) ($this->server[$key] ?? $default);
    }

    public function remoteAddr(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '');
    }
}
