<?php
// © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE.
// LAB 05 — Traversal & filter validation.  *** INTENTIONALLY VULNERABLE ***
// Five filter levels, from none to a secure realpath check. Levels 1–3 are
// bypassable; level 4 is the fix taught in Lab 08.
declare(strict_types=1);
require __DIR__ . '/_lab.php';
lab_guard();
lab_seed();

$baseDir = lab_fs() . '/lab05/pages';
$level   = (int) ($_GET['level'] ?? 0);
$page    = $_GET['page'] ?? 'home.php';
$blocked = null;
$resolved = $page;

switch ($level) {
    case 1: // naive single-pass strip of ../
        $resolved = \str_replace('../', '', $page);
        break;
    case 2: // must sit under the base string and not contain ../..
        if (\str_contains($page, '../..') || !\str_contains($baseDir . '/' . $page, 'lab05')) {
            $blocked = 'Rejected by the base-directory check.';
        }
        break;
    case 3: // strip ../, THEN urldecode (double-encoding bypass)
        $resolved = \urldecode(\str_replace('../', '', $page));
        break;
    case 4: // SECURE: canonicalise then compare (the Lab 08 fix)
        $cand = $baseDir . '/' . $page;
        $real = \realpath($cand);
        $root = \realpath($baseDir);
        if ($real === false || $root === false || !\str_starts_with($real, $root . \DIRECTORY_SEPARATOR)) {
            $blocked = 'Rejected: resolved path is outside the allowed directory.';
        } else {
            $resolved = $real;
        }
        break;
}

\ob_start();
if ($blocked !== null) {
    echo $blocked;
} else {
    $target = ($level === 4) ? $resolved : $baseDir . '/' . $resolved;
    include $target;                       // <-- the sink (secure only at level 4)
}
$out = \ob_get_clean();

lab_page('Lab 05 — Traversal &amp; Filters (level ' . $level . ')',
    'GET /vuln/lab05.php?level=' . $level . '&page=' . $page,
    '<div class="nt-out" style="border-radius:8px;white-space:pre-wrap">'
    . \htmlspecialchars($out, \ENT_QUOTES, 'UTF-8') . '</div>');
