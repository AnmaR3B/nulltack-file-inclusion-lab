<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Support;

/** A tiny service container (array of closures). No external library (ADR-002). */
final class Container
{
    /** @var array<string,\Closure> */
    private array $factories = [];
    /** @var array<string,mixed> */
    private array $shared = [];

    public function set(string $id, \Closure $factory): void
    {
        $this->factories[$id] = $factory;
    }

    public function value(string $id, mixed $value): void
    {
        $this->shared[$id] = $value;
    }

    public function get(string $id): mixed
    {
        if (\array_key_exists($id, $this->shared)) {
            return $this->shared[$id];
        }
        if (!isset($this->factories[$id])) {
            throw new \RuntimeException("Service not registered: {$id}");
        }
        return $this->shared[$id] = ($this->factories[$id])($this);
    }
}
