Remote File Inclusion is Local File Inclusion where the included resource lives
somewhere you control. The mechanism is identical: a file that contains PHP runs
the moment it is included.

```php
// vuln/lab03.php — intentionally vulnerable
include($_GET['theme']);   // local path, or a URL
```

Point `theme` at a file you planted and its PHP executes. In this lab the payload
is bundled locally, so the attack works out of the box.

:::then-vs-now
A `http://` or `data://` URL only executes when **`allow_url_include=On`**. That
switch has been **Off by default since PHP 5.2** and the directive is
**deprecated since 7.4**, so real RFI today means a server that was misconfigured
on purpose. The included-file-runs-as-code behaviour, though, is unchanged — which
is why a *local* payload still gives execution.
:::
