<?php
/** © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. */
use function NullTack\Lab\e;
use function NullTack\Lab\base;
/** @var array $result */
$a = $result['attempt'];
$score = (int) $a['score']; $max = (int) $a['max_score'];
$pct = $max > 0 ? (int) round($score / $max * 100) : 0;
$labels = [];
foreach ($modules as $id => $m) { $labels[$id] = $m['title']; }
?>
<div class="nt-app">
  <?php require __DIR__ . '/../partials/sidebar.php'; ?>
  <main class="nt-main" style="max-width:820px">
    <div class="nt-topline"><span class="nt-crumb">Final Assessment · Result</span></div>
    <section class="nt-hero" style="text-align:center">
      <span class="nt-tag2">Your score</span>
      <h1 style="font-size:46px;margin:4px 0"><?= $score ?> / <?= $max ?></h1>
      <p style="color:#B9C4DF"><?= $pct ?>%<?= $pct >= 80 ? ' — strong pass' : ($pct >= 60 ? ' — pass' : ' — keep practising') ?></p>
    </section>

    <section class="nt-section">
      <h3>By module</h3>
      <?php foreach ($result['byModule'] as $mid => $b): $p = $b['total'] ? (int) round($b['correct']/$b['total']*100) : 0; ?>
        <div style="margin:10px 0">
          <div style="display:flex;justify-content:space-between;font-size:13px">
            <span>Lab <?= e($mid) ?> · <?= e($labels[$mid] ?? '') ?></span>
            <span><?= (int)$b['correct'] ?>/<?= (int)$b['total'] ?></span>
          </div>
          <div class="bar" style="height:8px"><i style="width:<?= $p ?>%;background:<?= $p>=60?'var(--nt-ok)':'var(--nt-orange)' ?>"></i></div>
        </div>
      <?php endforeach; ?>
    </section>

    <section class="nt-section">
      <h3>Review</h3>
      <?php foreach ($result['review'] as $n => $r): $q=$r['q']; $ok=$r['correct']; ?>
        <div style="padding:12px 0;border-bottom:1px solid var(--nt-border)">
          <p style="font-weight:600;color:var(--nt-navy)">
            <span style="color:<?= $ok?'var(--nt-ok)':'var(--nt-danger)' ?>"><?= $ok?'✓':'✗' ?></span>
            Q<?= $n+1 ?>. <?= e($q['prompt']) ?>
          </p>
          <?php
            $correctLabels = [];
            foreach ($q['options'] as $o) { if (in_array($o['id'], $q['answer'], true)) $correctLabels[] = $o['label']; }
          ?>
          <p style="font-size:13px;color:#374151;margin:4px 0">
            Correct: <b><?= e(implode(' · ', $correctLabels)) ?></b>
          </p>
          <p style="font-size:13px;color:var(--nt-muted);margin:0"><?= e($q['explain']) ?></p>
        </div>
      <?php endforeach; ?>
    </section>
    <p style="margin:18px 0 40px"><a href="<?= base('/assessment') ?>">← Take it again</a></p>
  </main>
</div>
