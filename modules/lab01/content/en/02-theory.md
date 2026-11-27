Many apps load a page by name:

```php
// vuln/lab01.php — intentionally vulnerable
include(__DIR__ . '/pages/' . $_GET['page']);
```

The `pages/` prefix looks like a boundary. It is not. `include` resolves the
whole string as a path, so a `../` sequence climbs straight out of `pages/` and
into the rest of the filesystem. The app reads — and with PHP files, runs —
whatever you name.

The fix is never to build a path from user input. Lab 08 covers the allowlist
and canonicalisation patterns that actually hold.

:::note
On this Linux host `../../../../etc/passwd` is readable. On the Windows/XAMPP
target the equivalent is `..\..\..\..\Windows\win.ini`. Both are planted-free —
the lab's own flag sits just outside `pages/`.
:::
