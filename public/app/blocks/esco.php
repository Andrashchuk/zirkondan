<?php /** @var array $d @var string $id */ $classic = split_list($d['classicSteps'] ?? ''); $cicons = ['impression', 'cube', 'scan', 'monitor']; ?>
<section class="sec" id="<?= e($id) ?>">
  <div class="wrap">
    <div class="esco">
      <div class="esco__img"><?= img($d['image'] ?? null, '(max-width: 980px) 100vw, 50vw') ?></div>
      <div class="esco__txt">
        <h2 class="h2"><?= heading($d['title'] ?? '') ?></h2>
        <p><?= e($d['text'] ?? '') ?></p>
        <?php if (!empty($d['text2'])): ?><p><?= e($d['text2']) ?></p><?php endif; ?>
        <a class="btn btn--ghost" href="#order"><?= e($d['cta'] ?? '') ?><?= icon('arrow', 'i arr') ?></a>
      </div>
    </div>
    <div class="proto">
      <h3><?= e($d['protoTitle'] ?? '') ?></h3>
      <p class="muted"><?= e($d['protoText'] ?? '') ?></p>
      <div class="card proto__box">
        <div class="proto__head"><span><?= e($d['classicTitle'] ?? '') ?></span><span class="mono muted"><?= sprintf('%02d', count($classic)) ?> етапи</span></div>
        <div class="proto__row">
          <?php foreach ($classic as $i => $c): ?><?php if ($i): ?><span class="proto__chev"><?= icon('chev-r') ?></span><?php endif; ?><div class="proto__tile"><?= icon($cicons[$i] ?? 'check') ?><?= e($c) ?></div><?php endforeach; ?>
        </div>
      </div>
      <div class="card proto__box proto__box--hi">
        <div class="proto__head"><span><?= e($d['digitalTitle'] ?? '') ?></span><span class="mono muted">02 етапи</span></div>
        <div class="proto__dig">
          <div class="proto__tile proto__tile--hi"><?= icon('scan') ?><?= e($d['digitalFrom'] ?? '') ?></div>
          <div class="proto__arrow"><span class="proto__hline"></span><small class="mono"><?= e($d['digitalArrow'] ?? '') ?></small></div>
          <div class="proto__tile proto__tile--hi"><?= icon('monitor') ?><?= e($d['digitalTo'] ?? '') ?></div>
        </div>
      </div>
    </div>
  </div>
</section>
