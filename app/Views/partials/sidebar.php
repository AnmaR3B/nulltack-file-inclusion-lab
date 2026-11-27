<?php
/** © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. */
use function NullTack\Lab\e;
use function NullTack\Lab\base;
/** @var array $modules @var array $summary @var string $active @var array $app */
$ticks = ['complete' => '<span class="tick done">●</span>',
          'partial'  => '<span class="tick now">◐</span>',
          'none'     => '<span class="tick todo">○</span>'];
?>
<aside class="nt-side">
  <div class="nt-brand">
    <svg class="nt-logo" viewBox="0 0 48 48" aria-label="NullTack"><rect x="8" y="6" width="32" height="12" rx="2.5" fill="#FF8C00"/><path d="M10 24 l7 -12 h8 l-7 12 z" fill="#FF8C00"/><path d="M23 24 l7 -12 h8 l-7 12 z" fill="#FF8C00"/><polygon points="10,26 22,26 16,38" fill="#FF8C00"/><polygon points="26,26 38,26 32,38" fill="#FF8C00"/></svg>
    <b>Null<span>Tack</span></b>
  </div>
  <div class="nt-tag"><?= e($app['tagline']) ?></div>
  <div class="nt-navgrp">Course</div>
  <nav class="nt-nav"><a class="<?= $active==='dashboard'?'active':'' ?>" href="<?= base('/') ?>">▦ Dashboard</a></nav>
  <div class="nt-navgrp">Labs</div>
  <nav class="nt-nav">
    <?php foreach ($modules as $id => $m):
        $bm = $summary['by_module'][$id] ?? ['done'=>0,'total'=>0,'complete'=>false];
        $state = $bm['complete'] ? 'complete' : ($bm['done'] > 0 ? 'partial' : 'none'); ?>
      <a class="<?= $active===('lab'.$id)?'active':'' ?>" href="<?= base('/labs/' . e($id)) ?>">
        <?= e($id) ?> · <?= e($m['title']) ?> <?= $ticks[$state] ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="nt-navgrp">Assess</div>
  <nav class="nt-nav"><a class="<?= $active==='assessment'?'active':'' ?>" href="<?= base('/assessment') ?>">★ Final Assessment <span class="tick todo">○</span></a></nav>
  <div class="nt-progress">
    <div class="nt-progbar"><i style="width:<?= (int)($summary['percent'] ?? 0) ?>%"></i></div>
    <small><span>Course progress</span><span><?= (int)($summary['percent'] ?? 0) ?>%</span></small>
  </div>
</aside>
