<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
// Offline suite: unit + static security + content. Run:  php tests/offline.php
declare(strict_types=1);

require __DIR__ . '/lib.php';
require \dirname(__DIR__) . '/app/bootstrap.php';   // registers the autoloader

use NullTack\Lab\Support\{SafePath, Paths, Html};
use NullTack\Lab\Services\MarkdownRenderer;

echo "== UNIT: SafePath ==\n";
$base = Paths::modules();
T::check('U-SP1', 'resolves a real file under base', SafePath::within($base, $base . '/lab01/module.json') !== null);
T::eq('U-SP2', 'rejects traversal outside base', null, SafePath::within($base, $base . '/../config/app.php'));
T::eq('U-SP3', 'rejects a non-existent file (realpath=false)', null, SafePath::within($base, $base . '/nope.json'));
T::check('U-SP4', 'module id 05 valid', SafePath::isModuleId('05'));
T::check('U-SP5', 'module id 09 invalid', !SafePath::isModuleId('09'));
T::check('U-SP6', 'module id ../ invalid', !SafePath::isModuleId('../'));

echo "== UNIT: Html escaping ==\n";
T::eq('U-H1', 'escapes angle brackets and quotes', '&lt;script&gt;&quot;', Html::e('<script>"'));

echo "== UNIT: MarkdownRenderer (escape-first) ==\n";
$md = new MarkdownRenderer();
$out = $md->render("Hello <script>alert(1)</script> **bold**");
T::check('U-MD1', 'raw HTML is escaped, not emitted', !\str_contains($out, '<script>') && \str_contains($out, '&lt;script&gt;'));
T::check('U-MD2', 'bold becomes <strong>', \str_contains($out, '<strong>bold</strong>'));
$out2 = $md->render("```php\n<?php echo 1;\n```");
T::check('U-MD3', 'fenced code escaped', \str_contains($out2, '&lt;?php') && \str_contains($out2, 'nt-code'));
$out3 = $md->render("[x](javascript:alert(1))");
T::check('U-MD4', 'javascript: link rejected', !\str_contains($out3, 'href="javascript'));
$out4 = $md->render(":::then-vs-now\nNote body\n:::");
T::check('U-MD5', 'callout renders', \str_contains($out4, 'co-then'));

echo "== UNIT: AnswerValidator set-equality (via reflection) ==\n";
$rc = new ReflectionMethod(\NullTack\Lab\Services\AnswerValidator::class, 'setEquals');
$rc->setAccessible(true);
$av = (new ReflectionClass(\NullTack\Lab\Services\AnswerValidator::class))->newInstanceWithoutConstructor();
T::check('U-AV1', 'order-insensitive match', $rc->invoke($av, ['b','d'], 'd,b'));
T::check('U-AV2', 'rejects superset', !$rc->invoke($av, ['b','d'], 'b,d,a'));
T::check('U-AV3', 'rejects empty', !$rc->invoke($av, ['b','d'], ''));

echo "== STATIC SECURITY: no dangerous sinks in app/ ==\n";
$appFiles = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(Paths::root('app'), FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) { if ($f->getExtension() === 'php') { $appFiles[] = $f->getPathname(); } }
$banned = ['eval', 'exec', 'shell_exec', 'system', 'passthru', 'proc_open', 'popen', 'create_function', 'assert'];
$hits = [];
$inclHits = [];
foreach ($appFiles as $file) {
    $src = (string) \file_get_contents($file);
    foreach ($banned as $fn) {
        if (\preg_match('/(?<![\w\\\\>])' . $fn . '\s*\(/', $src)) {
            $hits[] = \basename($file) . ':' . $fn;
        }
    }
    // include/require must not sit on a line with a superglobal
    foreach (\preg_split('/\n/', $src) as $ln) {
        if (\preg_match('/\b(include|require)(_once)?\b/', $ln)
            && \preg_match('/\$_(GET|POST|REQUEST|COOKIE|SERVER|FILES)/', $ln)) {
            $inclHits[] = \basename($file) . ': ' . \trim($ln);
        }
    }
}
T::check('S-SINK1', 'no eval/exec/system/... in app/', $hits === [], \implode(', ', $hits));
T::check('S-SINK2', 'no include/require of a superglobal in app/', $inclHits === [], \implode(' | ', $inclHits));

echo "== STATIC SECURITY: no string-concatenated SQL with a variable ==\n";
$sqlHits = [];
foreach ($appFiles as $file) {
    $src = (string) \file_get_contents($file);
    if (\preg_match('/"\s*(SELECT|INSERT|UPDATE|DELETE)[^"]*"\s*\.\s*\$/i', $src)
        || \preg_match('/\$\w+\s*\.\s*"\s*(WHERE|VALUES|SET)/i', $src)) {
        $sqlHits[] = \basename($file);
    }
}
T::check('S-SQL1', 'no variable concatenated into SQL strings', $sqlHits === [], \implode(', ', $sqlHits));

echo "== CONTENT: every module valid and well-formed ==\n";
$ids = require Paths::root('config/modules.php');
foreach ($ids as $id) {
    $mf = Paths::modules("lab{$id}/module.json");
    $ok = \is_file($mf);
    $m = $ok ? \json_decode((string) \file_get_contents($mf), true) : null;
    T::check("C-{$id}A", "lab{$id}/module.json parses & id matches", \is_array($m) && ($m['id'] ?? null) === $id);
    if (!\is_array($m)) { continue; }
    T::check("C-{$id}B", "lab{$id} has title, difficulty, summary",
        !empty($m['title']) && !empty($m['difficulty']) && isset($m['summary']));
    // every scored task has a checkable answer
    foreach ($m['tasks'] ?? [] as $t) {
        $type = $t['type'] ?? 'flag';
        $hasAnswer = ($type === 'flag' || $type === 'text') ? !empty($t['answer_sha256'])
                   : !empty($t['answer']);
        T::check("C-{$id}T", "lab{$id} task {$t['id']} has a checkable answer ({$type})", $hasAnswer);
        T::check("C-{$id}H", "lab{$id} task {$t['id']} has 3 hints", \count($t['hints'] ?? []) === 3);
    }
    // theory section present
    T::check("C-{$id}S", "lab{$id} theory content exists",
        \is_file(Paths::modules("lab{$id}/content/en/02-theory.md")));
}

echo "== CONTENT: assessment bank integrity ==\n";
$bank = \json_decode((string) \file_get_contents(Paths::root('assessment/bank.json')), true);
$qs = $bank['questions'] ?? [];
T::check('C-AB1', 'bank has >= 30 questions', \count($qs) >= 30, 'count=' . \count($qs));
$bad = [];
foreach ($qs as $q) {
    $optIds = \array_column($q['options'] ?? [], 'id');
    foreach ($q['answer'] ?? [] as $a) {
        if (!\in_array($a, $optIds, true)) { $bad[] = $q['id']; }
    }
    if (empty($q['answer']) || empty($q['explain'])) { $bad[] = $q['id']; }
}
T::check('C-AB2', 'every question has a valid answer in its options + explanation', $bad === [], \implode(',', \array_unique($bad)));

exit(T::summary());
