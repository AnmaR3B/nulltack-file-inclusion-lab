<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
// Creates storage dirs and applies the schema. Run: php bin/install.php
declare(strict_types=1);

require \dirname(__DIR__) . '/app/bootstrap.php';
use NullTack\Lab\Support\Paths;
use NullTack\Lab\Repositories\Database;

foreach (['database', 'sessions', 'logs'] as $d) {
    $p = Paths::storage($d);
    if (!\is_dir($p)) { \mkdir($p, 0700, true); echo "created storage/{$d}\n"; }
}

$config = require Paths::root('config/database.php');
$db = new Database($config);
$pdo = $db->pdo();
$schema = (string) \file_get_contents(Paths::root('database/schema.sql'));
$pdo->exec($schema);
echo "schema applied -> " . $config['path'] . "\n";

$v = $pdo->query('SELECT MAX(version) FROM schema_version')->fetchColumn();
$n = $pdo->query('SELECT COUNT(*) FROM profiles')->fetchColumn();
echo "schema_version={$v}, profiles={$n}\n";
echo "Done. Start XAMPP Apache and open http://127.0.0.1:8088/\n";
