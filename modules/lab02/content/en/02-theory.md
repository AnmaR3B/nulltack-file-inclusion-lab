The target includes whatever you name in `page`, then appends `.php`:

```php
// vuln/lab02.php — intentionally vulnerable
include($_GET['page'] . '.php');
```

Pointing `page` at a wrapper that base64-encodes the resource makes PHP hand you
the raw **source** instead of running it. The appended `.php` is absorbed by the
wrapper's `resource=`.

:::then-vs-now
`php://filter` needs no special PHP setting and still works on PHP 8.3. It only
**reads** — code execution needs `data://` plus `allow_url_include=On`, which you
meet in [Lab 03](/labs/03).
:::
