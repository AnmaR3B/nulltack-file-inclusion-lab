<?php
/** © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. */
use function NullTack\Lab\e;
use function NullTack\Lab\base;
/** @var array $app @var string $_body @var string $title */
$title = $title ?? ($app['name'] ?? 'NullTack');
$bare  = $bare ?? false;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="author" content="NullTack — nulltack.com">
<title><?= e($title) ?> — NullTack</title>
<link rel="stylesheet" href="<?= base('/assets/css/nulltack.css') ?>">
</head>
<body>
<?php if (!empty($vulnerable)): ?>
<div class="nt-alert">⚠ This target is <strong>intentionally vulnerable</strong>. Run it only on an isolated local machine or VM — never on a public server or one holding real data.</div>
<?php endif; ?>
<?= $_body ?>
<div class="nt-foot">© <?= e($app['year'] ?? 2026) ?> NullTack — nulltack.com · For authorised use only · v<?= e($app['version'] ?? '') ?></div>
<?php if (!$bare): ?><script type="module" src="<?= base('/assets/js/app.js') ?>"></script><?php endif; ?>
</body>
</html>
