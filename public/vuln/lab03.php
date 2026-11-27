<?php
// © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE.
// LAB 03 — Remote / wrapper inclusion.  *** INTENTIONALLY VULNERABLE ***
// include() of a user-named resource. A payload file included as code runs —
// locally out of the box; remotely (http://, data://) when allow_url_include=On.
declare(strict_types=1);
require __DIR__ . '/_lab.php';
lab_guard();
lab_seed();

$theme = $_GET['theme'] ?? 'pages/home.php';
$base  = lab_fs() . '/lab03/';

\ob_start();
// VULNERABLE: no validation. Including a file that contains PHP executes it,
// which is exactly how RFI achieves code execution.
if (\preg_match('#^(https?|ftp|data|php)://#i', $theme)) {
    // Models the remote case. Real PHP needs allow_url_include=On for this to run.
    if (\ini_get('allow_url_include')) {
        include $theme;                    // <-- remote inclusion (config-gated)
    } else {
        echo "allow_url_include is Off — remote wrappers will not execute here.\n"
           . "Tip: a *local* file that contains PHP is included and executed just the same.\n";
    }
} else {
    include $base . $theme;                // <-- local inclusion, no suffix
}
$out = \ob_get_clean();

lab_page('Lab 03 — Remote File Inclusion',
    'GET /vuln/lab03.php?theme=' . $theme,
    '<div class="nt-out" style="border-radius:8px;white-space:pre-wrap">'
    . \htmlspecialchars($out, \ENT_QUOTES, 'UTF-8') . '</div>');
