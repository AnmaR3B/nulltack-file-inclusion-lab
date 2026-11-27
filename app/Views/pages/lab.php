<?php
/** © 2026 NullTack — nulltack.com | For authorised use only. See LICENSE. */
use function NullTack\Lab\e;
use function NullTack\Lab\base;
use NullTack\Lab\Support\Csrf;
/** @var array $module @var string $theoryHtml @var array $modules @var array $summary @var array $app */
$pills = ['beginner'=>'pill-beg','intermediate'=>'pill-int','advanced'=>'pill-adv'];
$diff = strtolower((string)($module['difficulty'] ?? 'beginner'));
?>
<div class="nt-app nt-app--3col">
  <?php require __DIR__ . '/../partials/sidebar.php'; ?>
  <main class="nt-main">
    <div class="nt-topline">
      <span class="nt-crumb">Labs · <?= e($module['id']) ?> <?= e($module['title']) ?></span>
      <span>
        <span class="nt-pill <?= $pills[$diff] ?? 'pill-beg' ?>">● <?= e(ucfirst($diff)) ?></span>
        <span class="nt-chip" style="margin-left:10px">⏱ ~<?= (int)($module['minutes'] ?? 20) ?> min</span>
      </span>
    </div>
    <h2 class="nt-h2">Lab <?= e($module['id']) ?> — <?= e($module['title']) ?></h2>
    <p style="color:#6B7280;margin-top:0"><?= e($module['summary'] ?? '') ?></p>

    <?php if (!empty($module['objectives'])): ?>
    <section class="nt-section">
      <h3>🎯 Learning objectives</h3>
      <ul class="nt-obj"><?php foreach ($module['objectives'] as $o): ?><li><?= e($o) ?></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>

    <?php if ($theoryHtml !== ''): ?>
    <section class="nt-section"><h3>📖 Theory</h3><?= $theoryHtml ?></section>
    <?php endif; ?>

    <?php $param = $module['param'] ?? 'page'; ?>
    <section class="nt-section">
      <h3>🖥 Live target <span class="nt-vulntag">VULNERABLE</span></h3>
      <p style="font-size:13px;color:#6B7280">Send a payload to the real vulnerable endpoint and read its response. You can also open the URL directly in a new tab.</p>
      <div class="nt-console" data-endpoint="<?= e(base($module['endpoint'] ?? '')) ?>" data-param="<?= e($param) ?>">
        <div class="bar2"><span class="nt-dot r"></span><span class="nt-dot y"></span><span class="nt-dot g"></span>
          <span class="nt-url" id="nt-url"><?= e(base($module['endpoint'] ?? '/vuln/')) ?>?<?= e($param) ?>=<b id="nt-url-payload">…</b></span>
        </div>
        <div style="display:flex;gap:8px;padding:10px 12px;background:#0b1220">
          <input class="nt-input" id="nt-payload" style="flex:1;background:#060a14;color:#9fb3c8;border-color:#1b2740"
                 placeholder="<?= e($param) ?> value, e.g. ../secret/flag<?= e($module['id']) ?>.txt" autocomplete="off">
          <button class="nt-btn" id="nt-run" type="button">Send</button>
        </div>
        <div class="nt-out" id="nt-out">Awaiting payload…</div>
      </div>
      <noscript><p style="font-size:13px;color:#6B7280">JavaScript is off. Open
        <code><?= e(base($module['endpoint'] ?? '/vuln/')) ?>?<?= e($param) ?>=YOUR_PAYLOAD</code> directly.</p></noscript>
    </section>

    <?php $task0 = $module['tasks'][0] ?? null; $isMulti = ($task0['type'] ?? '') === 'multi'; ?>
    <?php if ($isMulti && !empty($task0['snippets'])): ?>
    <section class="nt-section">
      <h3>🔍 Compare the code</h3>
      <?php foreach ($task0['snippets'] as $s): ?>
        <p style="margin:12px 0 4px;font-weight:600;color:var(--nt-navy)"><?= e($s['label']) ?></p>
        <pre class="nt-code"><code><?= e($s['code']) ?></code></pre>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section class="nt-section" id="challenge">
      <h3>🧪 Challenge</h3>
      <p><?= e($module['challenge'] ?? 'Capture the flag planted in this lab.') ?></p>
      <?php if ($task0): $tid = $task0['id']; ?>
      <form method="post" action="<?= base('/labs/' . e($module['id']) . '/tasks/' . e($tid) . '/submit') ?>"
            data-ajax<?= $isMulti ? ' data-multi' : '' ?> data-lab="<?= e($module['id']) ?>" data-task="<?= e($tid) ?>">
        <?= Csrf::field() ?>
        <?php if ($isMulti): ?>
          <div style="margin-bottom:12px">
          <?php foreach ($task0['options'] as $o): ?>
            <label style="display:flex;gap:10px;align-items:flex-start;padding:9px 12px;border:1px solid var(--nt-border);border-radius:8px;margin-bottom:8px;cursor:pointer">
              <input type="checkbox" name="opt[]" value="<?= e($o['id']) ?>" style="margin-top:3px">
              <span><?= e($o['label']) ?></span>
            </label>
          <?php endforeach; ?>
          </div>
          <button class="nt-btn" type="submit">Submit answer</button>
        <?php else: ?>
          <div class="nt-answer">
            <input class="nt-input" name="answer" placeholder="NT{...}" autocomplete="off">
            <button class="nt-btn" type="submit">Submit flag</button>
          </div>
        <?php endif; ?>
      </form>
      <div id="nt-feedback" aria-live="polite">
        <?php foreach (($flash ?? []) as $f): ?>
          <div class="nt-feedback <?= $f['type']==='ok'?'fb-ok':'fb-again' ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>

    <?php if (!empty($module['tasks'][0]['hints'])): ?>
    <section class="nt-section" id="hints" data-lab="<?= e($module['id']) ?>" data-task="<?= e($module['tasks'][0]['id']) ?>">
      <h3>💡 Hints</h3>
      <div class="nt-hint-list" id="nt-hints">
        <?php foreach ($module['tasks'][0]['hints'] as $k => $h): $lvl=$k+1; $pen=[10,20,30][$k]??0; ?>
          <details class="nt-hint" data-level="<?= $lvl ?>">
            <summary>Hint <?= $lvl ?> — <?= ['Concept','Technique','Direction'][$k] ?? 'Hint' ?>
              <span class="cost">−<?= $pen ?>%</span></summary>
            <div class="body" data-empty>Reveal to load this hint…</div>
          </details>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
  </main>

  <aside class="nt-right">
    <h4>Progress</h4>
    <div class="nt-status">Module <?= e($module['id']) ?> · <?= (int)($summary['by_module'][$module['id']]['done'] ?? 0) ?>/<?= (int)($summary['by_module'][$module['id']]['total'] ?? 0) ?> tasks</div>
    <h4>Related concepts</h4>
    <div class="nt-related">
      <?php foreach (($module['related'] ?? []) as $r): ?><a href="#"><?= e($r) ?></a><?php endforeach; ?>
    </div>
    <?php if (!empty($module['tasks'])): ?>
    <h4>Reset</h4>
    <form method="post" action="<?= base('/labs/' . e($module['id']) . '/reset') ?>">
      <?= Csrf::field() ?>
      <button class="nt-btn ghost" type="submit" style="font-size:13px;padding:7px 12px">Reset this lab</button>
    </form>
    <?php endif; ?>
  </aside>
</div>
