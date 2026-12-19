<?php /** @var array $d @var string $id */ ?>
<section class="sec sec--alt" id="<?= e($id) ?>">
  <div class="wrap">
    <h2 class="h2"><?= e($d['title'] ?? '') ?></h2>
    <?php if (!empty($d['text'])): ?><p class="lead"><?= e($d['text']) ?></p><?php endif; ?>
    <div class="rev" data-rev tabindex="0" aria-label="Відгуки">
      <?php foreach ($d['items'] ?? [] as $r): ?>
      <figure class="card rev__card">
        <div><span class="mono muted"><?= e($r['label'] ?? '') ?></span><blockquote><?= e($r['text'] ?? '') ?></blockquote></div>
        <figcaption class="mono"><?= e($r['author'] ?? '') ?></figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
    <div class="rev__ctl"><button class="icon-btn" type="button" data-rev-prev aria-label="Попередній відгук"><?= icon('chev-l') ?></button><button class="icon-btn" type="button" data-rev-next aria-label="Наступний відгук"><?= icon('chev-r') ?></button></div>
  </div>
</section>
