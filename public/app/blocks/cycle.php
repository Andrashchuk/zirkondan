<?php /** @var array $d @var string $id */ ?>
<section class="sec" id="<?= e($id) ?>">
  <div class="wrap">
    <h2 class="h2"><?= e($d['title'] ?? '') ?></h2>
    <?php if (!empty($d['text'])): ?><p class="lead"><?= e($d['text']) ?></p><?php endif; ?>
    <ol class="cyc">
      <?php foreach ($d['steps'] ?? [] as $i => $st): ?>
      <li class="card cyc__li">
        <div class="cyc__img"><?= img($st['image'] ?? null, '(max-width: 640px) 96px, 25vw') ?></div>
        <div class="cyc__body"><span class="mono muted">КРОК <?= sprintf('%02d', $i + 1) ?></span><h3><?= e($st['title'] ?? '') ?></h3><p><?= e($st['text'] ?? '') ?></p></div>
      </li>
      <?php endforeach; ?>
    </ol>
    <div class="cyc__info">
      <div class="card deliv">
        <p class="eyebrow"><?= e($d['deliveryTitle'] ?? '') ?></p>
        <div class="deliv__row"><span>Лабораторія</span><span class="deliv__line"><i></i><small><?= e($d['deliveryTo'] ?? '') ?></small></span><span>Клініка</span></div>
        <div class="deliv__row deliv__row--back"><span>Лабораторія</span><span class="deliv__line"><i></i><small><?= e($d['deliveryBack'] ?? '') ?></small></span><span>Клініка</span></div>
      </div>
      <div class="card pay"><span class="ico-box"><?= icon('wallet') ?></span><div><p class="pay__big mono"><?= e($d['payBig'] ?? '') ?></p><p class="muted"><?= e($d['payText'] ?? '') ?></p></div></div>
    </div>
  </div>
</section>
