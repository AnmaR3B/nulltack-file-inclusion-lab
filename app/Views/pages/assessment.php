<?php
/** © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. */
use function NullTack\Lab\e;
use function NullTack\Lab\base;
use NullTack\Lab\Support\Csrf;
/** @var array $attempt @var array $questions */
?>
<div class="nt-app">
  <?php require __DIR__ . '/../partials/sidebar.php'; ?>
  <main class="nt-main" style="max-width:820px">
    <div class="nt-topline"><span class="nt-crumb">Final Assessment</span></div>
    <h2 class="nt-h2">Final Assessment</h2>

    <?php if (!$attempt): ?>
      <section class="nt-section">
        <p>30 questions across all eight modules: multiple choice and multi-select.
           You can answer in any order and submit once. Your score and a per-module
           breakdown appear at the end, with the correct answers for review.</p>
        <form method="post" action="<?= base('/assessment/start') ?>">
          <?= Csrf::field() ?>
          <button class="nt-btn" type="submit">Start assessment</button>
        </form>
      </section>
    <?php else: ?>
      <form method="post" action="<?= base('/assessment/finish') ?>">
        <?= Csrf::field() ?>
        <?php foreach ($questions as $n => $q): $multi = ($q['type'] ?? 'mcq') === 'multi'; ?>
        <section class="nt-section">
          <h3 style="border:0;font-size:16px">
            <span class="num" style="color:var(--nt-orange);font-family:var(--nt-mono)">Q<?= $n+1 ?></span>
            · <span style="color:var(--nt-muted);font-size:12px">Lab <?= e($q['module']) ?><?= $multi ? ' · select all' : '' ?></span>
          </h3>
          <p style="font-weight:600;color:var(--nt-navy)"><?= e($q['prompt']) ?></p>
          <?php foreach ($q['options'] as $o): ?>
            <label style="display:flex;gap:10px;align-items:flex-start;padding:8px 12px;border:1px solid var(--nt-border);border-radius:8px;margin-bottom:6px;cursor:pointer">
              <input type="<?= $multi ? 'checkbox' : 'radio' ?>" name="q_<?= e($q['id']) ?>[]" value="<?= e($o['id']) ?>" style="margin-top:3px">
              <span><?= e($o['label']) ?></span>
            </label>
          <?php endforeach; ?>
        </section>
        <?php endforeach; ?>
        <div style="margin:18px 0 40px"><button class="nt-btn" type="submit">Submit assessment</button></div>
      </form>
    <?php endif; ?>
  </main>
</div>
