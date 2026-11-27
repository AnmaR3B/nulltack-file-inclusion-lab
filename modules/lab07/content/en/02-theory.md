No filters, no scoring — a free target for everything you have learned.

```php
// vuln/playground.php — intentionally vulnerable
include($_GET['page']);
```

Try each technique and watch the response:
- plain traversal: `../lab01/secret/flag01.txt`
- source disclosure: `php://filter/convert.base64-encode/resource=pages/home.php`
- a payload file that executes when included

Then open Lab 08 and work out how you would stop every one of them.
