<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Services;

use NullTack\Lab\Support\{Paths, SafePath};

/**
 * Loads module metadata (modules/lab{ID}/module.json) for allowlisted IDs only.
 * Never reads a path derived from request data (SR-03). This is the content
 * source of truth; the DB only stores state.
 */
final class ModuleCatalog
{
    /** @var array<string,array<string,mixed>>|null */
    private ?array $cache = null;

    /** @param string[] $allow */
    public function __construct(private array $allow) {}

    /** @return array<string,array<string,mixed>> id => metadata */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $out = [];
        foreach ($this->allow as $id) {
            if (!SafePath::isModuleId($id)) {
                continue;
            }
            $file = Paths::modules("lab{$id}/module.json");
            $real = SafePath::within(Paths::modules(), $file);
            if ($real === null || !\is_file($real)) {
                continue;
            }
            $data = \json_decode((string) \file_get_contents($real), true);
            if (\is_array($data) && ($data['id'] ?? null) === $id) {
                $out[$id] = $data;
            }
        }
        $this->cache = $out;
        return $out;
    }

    public function find(string $id): ?array
    {
        return $this->all()[$id] ?? null;
    }

    public function ids(): array
    {
        return \array_keys($this->all());
    }
}
