<?php
// © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE.
// LAB 02 — PHP stream wrappers.  *** INTENTIONALLY VULNERABLE ***
// include($page . '.php') lets php://filter read source instead of running it.
declare(strict_types=1);
require __DIR__ . '/_lab.php';
lab_guard();
lab_seed();

\chdir(lab_fs() . '/lab02');              // so relative resources resolve here
$page = $_GET['page'] ?? 'pages/home';

\ob_start();
// VULNERABLE: user input + appended extension, no wrapper filtering.
include $page . '.php';                    // <-- the vulnerability
$out = \ob_get_clean();

lab_page('Lab 02 — Stream Wrappers',
    'GET /vuln/lab02.php?page=' . $page,
    '<div class="nt-out" style="border-radius:8px;white-space:pre-wrap">'
    . \htmlspecialchars($out, \ENT_QUOTES, 'UTF-8') . '</div>');
