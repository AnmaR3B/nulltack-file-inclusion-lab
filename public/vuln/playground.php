<?php
// © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE.
// LAB 07 — Playground.  *** INTENTIONALLY VULNERABLE ***
// Unfiltered inclusion for free experimentation with every technique learned.
declare(strict_types=1);
require __DIR__ . '/_lab.php';
lab_guard();
lab_seed();

\chdir(lab_fs() . '/lab07');
$page = $_GET['page'] ?? 'pages/home.php';

\ob_start();
include $page;                             // <-- no filtering at all
$out = \ob_get_clean();

lab_page('Lab 07 — Playground',
    'GET /vuln/playground.php?page=' . $page,
    '<div class="nt-out" style="border-radius:8px;white-space:pre-wrap">'
    . \htmlspecialchars($out, \ENT_QUOTES, 'UTF-8') . '</div>');
