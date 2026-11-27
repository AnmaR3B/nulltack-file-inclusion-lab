<?php
// © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE.
// LAB 06 — Extension validation & the null-byte history. *** INTENTIONALLY VULNERABLE ***
// Demonstrates that %00 truncation is dead on PHP 8, and that an extension
// allowlist is NOT a traversal defence.
declare(strict_types=1);
require __DIR__ . '/_lab.php';
lab_guard();
lab_seed();

$baseDir = lab_fs() . '/lab06/pages';
$page    = $_GET['page'] ?? 'home.php';

\ob_start();
// Historical null byte: on PHP >= 5.3.4 a NUL in the path makes include fail.
if (\str_contains($page, "\0")) {
    echo "include(): path contains a null byte — rejected (fixed since PHP 5.3.4).";
} else {
    // Flawed "defence": an extension allowlist. It blocks .php-only logic but
    // does nothing about traversal to any allowed extension.
    $ext = \strtolower(\pathinfo($page, \PATHINFO_EXTENSION));
    if (!\in_array($ext, ['php', 'txt'], true)) {
        echo "Rejected: extension .{$ext} is not on the allowlist.";
    } else {
        include $baseDir . '/' . $page;    // <-- traversal still works to any .txt
    }
}
$out = \ob_get_clean();

lab_page('Lab 06 — Extensions &amp; Null Bytes',
    'GET /vuln/lab06.php?page=' . $page,
    '<div class="nt-out" style="border-radius:8px;white-space:pre-wrap">'
    . \htmlspecialchars($out, \ENT_QUOTES, 'UTF-8') . '</div>');
