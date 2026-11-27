Two lessons here: one dead technique, one that still bites.

**The null byte is dead.** `?page=../../etc/passwd%00.php` once truncated the
appended extension. It was fixed in **PHP 5.3.4 (December 2010)**. On PHP 8 a NUL
in an include path makes the call fail outright, and filesystem functions throw a
`ValueError`.

**Extension allowlists are not traversal defences.** This target only accepts
`.php` and `.txt`:

```php
$ext = pathinfo($page, PATHINFO_EXTENSION);
if (in_array($ext, ['php','txt'])) include($base . '/' . $page);
```

The check says nothing about `../`, so any `.txt` anywhere is still reachable.

:::note
On Windows, extension checks also miss case (`.PHP`) and trailing dots
(`report.php.` resolves to `report.php`). Validate the resolved path, not the
string you were handed.
:::
