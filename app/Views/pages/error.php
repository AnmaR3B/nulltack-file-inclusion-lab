<?php
/** © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. */
use function NullTack\Lab\e;
use function NullTack\Lab\base;
/** @var int $status @var string $message @var string $detail */
?>
<main class="nt-main" style="max-width:720px;margin:0 auto">
  <div style="text-align:center;padding:60px 20px">
    <div style="font-size:64px;font-weight:700;color:#FF8C00"><?= e($status) ?></div>
    <h1 style="border:0"><?= e($message) ?></h1>
    <p style="color:#6B7280"><a href="<?= base('/') ?>">← Back to the dashboard</a></p>
    <?php if ($detail !== ''): ?><pre class="nt-code" style="text-align:left;margin-top:20px"><?= e($detail) ?></pre><?php endif; ?>
  </div>
</main>
