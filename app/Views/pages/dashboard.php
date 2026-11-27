<?php
/** © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. */
use function NullTack\Lab\e;
use function NullTack\Lab\base;
/** @var array $modules @var array $summary @var array $app @var string $profileName */
$pills = ['beginner'=>'pill-beg','intermediate'=>'pill-int','advanced'=>'pill-adv'];
?>
<div class="nt-app">
  <?php require __DIR__ . '/../partials/sidebar.php'; ?>
  <main class="nt-main">
    <div class="nt-topline">
      <span class="nt-crumb">Home · File Inclusion</span>
      <span class="nt-chip">👤 <?= e($profileName) ?></span>
    </div>
    <section class="nt-hero">
      <span class="nt-tag2">NullTack Training Lab</span>
      <h1>File Inclusion &amp; Directory Traversal</h1>
      <p>Eight hands-on labs against a deliberately vulnerable PHP target. Read files you shouldn't,
         poison a log, break a weak filter — then learn to shut each one down.
         Capture the <b style="color:#ffd27a">NT{…}</b> flag in every lab.</p>
    </section>
    <h2 class="nt-h2">Modules</h2>
    <div class="nt-grid">
      <?php foreach ($modules as $id => $m):
        $bm = $summary['by_module'][$id] ?? ['done'=>0,'total'=>0,'complete'=>false];
        $pct = ($bm['total'] ?? 0) > 0 ? (int) round($bm['done'] / $bm['total'] * 100) : 0;
        if ($bm['complete']) { $badge='b-done'; $label='Completed'; }
        elseif ($bm['done'] > 0) { $badge='b-now'; $label='In progress'; }
        else { $badge='b-todo'; $label='Available'; }
        $diff = strtolower((string)($m['difficulty'] ?? 'beginner'));
      ?>
      <a class="nt-card" href="<?= base('/labs/' . e($id)) ?>" style="text-decoration:none;color:inherit;display:block">
        <span class="num">LAB <?= e($id) ?></span>
        <h3><?= e($m['title']) ?></h3>
        <p><?= e($m['summary'] ?? '') ?></p>
        <div class="foot">
          <span class="nt-pill <?= $pills[$diff] ?? 'pill-beg' ?>">● <?= e(ucfirst($diff)) ?></span>
          <span class="nt-badge <?= $badge ?>"><?= e($label) ?></span>
        </div>
        <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
      </a>
      <?php endforeach; ?>
    </div>
  </main>
</div>
