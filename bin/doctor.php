<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
// Configuration self-check. Run: php bin/doctor.php
declare(strict_types=1);

require \dirname(__DIR__) . '/app/bootstrap.php';
use NullTack\Lab\Support\Paths;

$checks = [];
$add = static function (string $name, bool $ok, string $note = '') use (&$checks) {
    $checks[] = [$name, $ok, $note];
};

$add('PHP >= 8.1', \PHP_VERSION_ID >= 80100, \PHP_VERSION);
$add('ext pdo_sqlite', \extension_loaded('pdo_sqlite'));
$add('ext mbstring', \extension_loaded('mbstring'));
$add('allow_url_include = Off', \ini_get('allow_url_include') == false, 'required for shell safety');
$add('display_errors = Off', \ini_get('display_errors') == false, 'recommended');
$add('storage writable', \is_writable(Paths::storage()), Paths::storage());
$add('modules present', \is_dir(Paths::modules('lab01')), Paths::modules());

$fail = 0;
echo "NullTack Lab — configuration check\n\n";
foreach ($checks as [$name, $ok, $note]) {
    $fail += $ok ? 0 : 1;
    \printf("  [%s] %-28s %s\n", $ok ? 'OK' : '!!', $name, $note);
}
echo "\n" . ($fail ? "{$fail} issue(s) found.\n" : "All checks passed.\n");
exit($fail ? 1 : 0);
