<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Repositories;

final class ProfileRepository
{
    public function __construct(private Database $db) {}

    public function byName(string $name): ?array
    {
        return $this->db->one('SELECT * FROM profiles WHERE name = :n', [':n' => $name]);
    }

    public function byId(int $id): ?array
    {
        return $this->db->one('SELECT * FROM profiles WHERE id = :i', [':i' => $id]);
    }

    public function ensure(string $name): array
    {
        $p = $this->byName($name);
        if ($p === null) {
            $this->db->run('INSERT INTO profiles (name) VALUES (:n)', [':n' => $name]);
            $p = $this->byName($name);
        }
        return $p ?? ['id' => 0, 'name' => $name];
    }
}
