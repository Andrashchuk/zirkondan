<?php /** @var array $d @var string $id */ ?>
<section class="sec" id="<?= e($id) ?>">
  <div class="wrap">
    <h2 class="h2"><?= heading($d['title'] ?? '') ?></h2>
    <?php if (!empty($d['text'])): ?><p class="lead lead--narrow"><?= e($d['text']) ?></p><?php endif; ?>
    <ul class="why">
      <?php foreach ($d['items'] ?? [] as $it): ?>
      <li class="card why__li"><span class="ico-box"><?= icon($it['icon'] ?? 'check') ?></span><h3><?= e($it['title'] ?? '') ?></h3><p><?= e($it['text'] ?? '') ?></p></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
