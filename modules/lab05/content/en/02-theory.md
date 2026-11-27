This target applies a different filter at each level. Work through them in order.

```php
// Level 1 — strips "../" once
$page = str_replace('../', '', $page);
```

A single pass is blind to nesting: `....//` has its inner `../` removed and
collapses back to `../`.

```php
// Level 2 — "must contain the base, must not contain ../.."
if (!str_contains($p,'../..') && str_contains($p,'/var/www/html')) include($p);
```

This blocks a literal `../..` but not `..//..//`, and it checks *contains*, not
*starts-with*, so the base string can sit anywhere.

Level 3 decodes **after** filtering, so a double-encoded `%252e%252e%252f`
survives the strip and then becomes `../`.

:::then-vs-now
A plain single URL-encoding — `%2e%2e%2f` — does **not** beat a filter on
`$_GET`, because PHP decodes the query string before your code runs. Single
encoding only helps against something that inspects the raw request first, like a
WAF. Level 4 is the real fix: resolve with `realpath`, then confirm the result is
under the base.
:::
