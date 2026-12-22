<?php /** @var array $d @var string $id */ $facts = $d['facts'] ?? []; ?>
<section class="sec" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-title">
  <div class="wrap">
    <div class="cyc__head">
      <h2 class="h2" id="<?= e($id) ?>-title"><?= heading($d['title'] ?? '') ?></h2>
      <?php if (!empty($d['text'])): ?><p class="lead"><?= e($d['text']) ?></p><?php endif; ?>
    </div>
    <ol class="cyc">
      <?php foreach ($d['steps'] ?? [] as $i => $st): ?>
      <li class="cyc__li">
        <div class="cyc__img"><?= img($st['image'] ?? null, '(max-width: 640px) 124px, (max-width: 980px) 67vw, 34vw', ['style' => 'object-position:' . preg_replace('/[^0-9% .a-z-]/', '', (string)($st['pos'] ?? '50% 50%'))]) ?></div>
        <div class="cyc__body"><span class="mono muted">Крок <?= $i + 1 ?></span><h3><?= e($st['title'] ?? '') ?></h3><p><?= e($st['text'] ?? '') ?></p></div>
      </li>
      <?php endforeach; ?>
    </ol>
    <?php if ($facts): ?>
    <ul class="cyc__facts" aria-label="Умови роботи">
      <?php foreach ($facts as $f): ?><li class="cyc__fact"><h3><?= e($f['title'] ?? '') ?></h3><p><?= e($f['text'] ?? '') ?></p></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</section>
