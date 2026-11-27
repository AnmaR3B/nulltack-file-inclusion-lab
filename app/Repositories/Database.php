<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Repositories;

use PDO;

/** PDO/SQLite factory. Prepared statements only, everywhere (SR-06). */
final class Database
{
    private ?PDO $pdo = null;

    /** @param array<string,mixed> $cfg */
    public function __construct(private array $cfg) {}

    public function pdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }
        $dir = \dirname($this->cfg['path']);
        if (!\is_dir($dir)) {
            @\mkdir($dir, 0700, true);
        }
        $pdo = new PDO('sqlite:' . $this->cfg['path'], null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        foreach ($this->cfg['pragmas'] as $k => $v) {
            $pdo->exec("PRAGMA {$k} = {$v}");
        }
        return $this->pdo = $pdo;
    }

    /** @param array<string,mixed> $params @return array<int,array<string,mixed>> */
    public function all(string $sql, array $params = []): array
    {
        $st = $this->pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** @param array<string,mixed> $params */
    public function one(string $sql, array $params = []): ?array
    {
        $st = $this->pdo()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();
        return $row === false ? null : $row;
    }

    /** @param array<string,mixed> $params */
    public function run(string $sql, array $params = []): void
    {
        $this->pdo()->prepare($sql)->execute($params);
    }
}
