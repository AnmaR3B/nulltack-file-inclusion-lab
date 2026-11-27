<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
//
// ============================================================================
//  INTENTIONALLY VULNERABLE TARGET ZONE
//  These endpoints are deliberately insecure. They are the lesson, not a bug.
//  They do NOT share the platform shell's session, database, or middleware.
//  Run ONLY on an isolated local machine or a disposable VM.
// ============================================================================
declare(strict_types=1);

/** Root of the per-lab virtual filesystem (planted training files + flags). */
function lab_fs(): string
{
    return __DIR__ . '/_labfs';
}

/** Localhost guard — even the vulnerable zone refuses off-loopback clients. */
function lab_guard(): void
{
    $addr = $_SERVER['REMOTE_ADDR'] ?? '';
    $ok = \in_array($addr, ['127.0.0.1', '::1', '0:0:0:0:0:0:0:1', ''], true);
    if (!$ok) {
        \http_response_code(403);
        exit("403 — this intentionally vulnerable lab only serves localhost.\n");
    }
}

/** Render the red safety banner + minimal chrome around a target's output. */
function lab_page(string $title, string $intro, string $bodyHtml): void
{
    $e = static fn($s) => \htmlspecialchars((string) $s, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    \header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . $e($title) . ' — NullTack vulnerable target</title>'
       . '<link rel="stylesheet" href="/assets/css/nulltack.css"></head><body>'
       . '<div class="nt-alert">⚠ <strong>Intentionally vulnerable target</strong> — '
       . $e($title) . '. Isolated / VM use only.</div>'
       . '<main class="nt-main" style="max-width:900px;margin:0 auto">'
       . '<p class="nt-crumb">' . $e($intro) . '</p>'
       . $bodyHtml
       . '</main></body></html>';
}

/**
 * Seed the per-lab filesystem with planted training files and flags on first
 * run. All data here is clearly fictional (NT{...} flags, fake credentials).
 */
function lab_seed(): void
{
    $fs = lab_fs();
    if (\is_file($fs . '/.seeded')) {
        return;
    }
    $put = static function (string $rel, string $content) use ($fs): void {
        $path = $fs . '/' . $rel;
        @\mkdir(\dirname($path), 0777, true);
        \file_put_contents($path, $content);
    };

    // ---- Lab 01: plain LFI. Flag sits outside the pages/ directory. ----
    $put('lab01/pages/home.php', "<h2>NullTack News</h2><p>Welcome to the training portal.</p>");
    $put('lab01/pages/about.php', "<h2>About</h2><p>An intentionally vulnerable demo app.</p>");
    $put('lab01/secret/flag01.txt', "NT{lfi_reads_any_file_you_name}\n");

    // ---- Lab 02: php://filter source disclosure. Flag is in config.php. ----
    $put('lab02/pages/home.php', "<h2>Multi-language portal</h2><p>Pick a language page.</p>");
    $put('lab02/pages/en.php', "<h2>English</h2><p>Hello.</p>");
    $put('lab02/config.php', "<?php\n// NullTack lab database config (fictional)\n\$DB_USER = 'nulltack_lab';\n\$DB_PASS = 'NT{source_leak_is_not_execution}';\n");

    // ---- Lab 03: remote/data inclusion. Bundled fake-remote payload. ----
    $put('lab03/pages/home.php', "<h2>Theme loader</h2><p>Loads a theme file.</p>");
    $put('lab03/remote/evil.txt', "<?php echo 'NT{remote_include_needs_the_switch}'; ?>");
    $put('lab03/allow_remote.flag', '0'); // lab-local model of allow_url_include

    // ---- Lab 04: log poisoning. Lab-local access log. ----
    $put('lab04/access.log', "127.0.0.1 - - \"GET / HTTP/1.1\" 200\n");
    $put('lab04/secret/flag04.txt', "NT{logs_you_control_become_code}\n");

    // ---- Lab 05: traversal + filters. Flag above the pages/ directory. ----
    $put('lab05/pages/home.php', "<h2>Report viewer</h2><p>Loads a report.</p>");
    $put('lab05/secret/flag05.txt', "NT{filters_are_not_allowlists}\n");

    // ---- Lab 06: extension validation. Flag is a .txt the naive check allows. ----
    $put('lab06/pages/home.php', "<h2>Template preview</h2>");
    $put('lab06/secret/flag06.txt', "NT{null_byte_died_in_php_5_3_4}\n");

    // ---- Lab 07: playground. Own flag in its own directory. ----
    $put('lab07/pages/home.php', "<h2>Playground</h2><p>No filters. Try everything.</p>");
    $put('lab07/secret/flag07.txt', "NT{playground_master_all_techniques}\n");

    $put('.seeded', \date('c') . "\n");
}
