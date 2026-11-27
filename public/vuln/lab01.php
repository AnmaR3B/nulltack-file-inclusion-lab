<?php
// © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE.
// LAB 01 — Local File Inclusion.  *** INTENTIONALLY VULNERABLE ***
// The classic bug: a user-controlled page name passed straight to include().
declare(strict_types=1);
require __DIR__ . '/_lab.php';
lab_guard();
lab_seed();

$page = $_GET['page'] ?? 'home.php';

\ob_start();
// VULNERABLE: no validation. The base directory does not stop ../ traversal.
include lab_fs() . '/lab01/pages/' . $page;        // <-- the vulnerability
$out = \ob_get_clean();

lab_page('Lab 01 — Intro to LFI',
    'GET /vuln/lab01.php?page=' . $page,
    '<div class="nt-out" style="border-radius:8px">' . $out . '</div>');
