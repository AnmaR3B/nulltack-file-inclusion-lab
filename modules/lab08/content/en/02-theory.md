Every bug in this course comes from the same root: a path built from user input
reaches `include`. There are two reliable fixes.

**Allowlist map** — the user never supplies a path, only a key:

```php
$pages = ['home' => 'home.php', 'about' => 'about.php'];
$file  = $pages[$_GET['page']] ?? 'home.php';   // unknown key -> default
include __DIR__ . '/pages/' . $file;
```

**Canonicalise, then compare** — when you must accept a name, resolve it and
confirm it stays inside the allowed directory:

```php
$base = realpath(__DIR__ . '/pages');
$real = realpath($base . '/' . $_GET['page']);
if ($real !== false && str_starts_with($real, $base . DIRECTORY_SEPARATOR)) {
    include $real;
}
```

Back these with configuration: `allow_url_include=Off`, an `open_basedir` jail,
and least-privilege file permissions so a single mistake is not fatal.

:::note
`realpath()` returns `false` for a file that does not exist — check for it, or a
missing file silently skips your boundary test.
:::
