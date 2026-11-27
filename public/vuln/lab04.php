<?php
// © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE.
// LAB 04 — Log poisoning.  *** INTENTIONALLY VULNERABLE ***
// Attacker-controlled text is written to a log, then the log is included as PHP.
declare(strict_types=1);
require __DIR__ . '/_lab.php';
lab_guard();
lab_seed();

\chdir(lab_fs() . '/lab04');
$log = lab_fs() . '/lab04/access.log';

// Every request's User-Agent is appended to the log (realistic, and poisonable).
// A `log=` convenience param lets the training console inject without header tools.
$inject = $_GET['log'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? '');
if ($inject !== '') {
    \file_put_contents($log, '127.0.0.1 - - "GET / HTTP/1.1" 200 "' . $inject . "\"\n", \FILE_APPEND);
}

$page = $_GET['page'] ?? null;
\ob_start();
if ($page !== null) {
    // VULNERABLE: including the log executes any PHP an attacker wrote into it.
    include $page;                         // e.g. ../lab04/access.log
} else {
    echo "Access log updated. Include it to view.\n";
}
$out = \ob_get_clean();

lab_page('Lab 04 — Log &amp; Session Poisoning',
    'GET /vuln/lab04.php' . ($page !== null ? '?page=' . $page : ''),
    '<div class="nt-out" style="border-radius:8px;white-space:pre-wrap">'
    . \htmlspecialchars($out, \ENT_QUOTES, 'UTF-8') . '</div>');
