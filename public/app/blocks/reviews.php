<?php /** @var array $d @var string $id */
$rating = trim((string)($d['rating'] ?? ''));
$url    = trim((string)($d['url'] ?? ''));
$safe   = preg_match('#^https://#', $url) ? $url : '';
$stars  = static function (int $n): string {
    return '<span class="stars" role="img" aria-label="' . $n . ' із 5">' . str_repeat(icon('star'), max(0, min(5, $n))) . '</span>';
};
?>
<section class="sec sec--alt" id="<?= e($id) ?>">
  <div class="wrap">
    <div class="rev__head">
      <div>
        <h2 class="h2"><?= e($d['title'] ?? '') ?></h2>
        <?php if (!empty($d['text'])): ?><p class="lead"><?= e($d['text']) ?></p><?php endif; ?>
      </div>
      <?php if ($rating !== ''): ?>
      <div class="rev__sum">
        <span class="rev__num"><?= e($rating) ?></span>
        <div><?= $stars((int)round((float)str_replace(',', '.', $rating))) ?><span class="mono muted"><?= e($d['ratingNote'] ?? '') ?></span></div>
      </div>
      <?php endif; ?>
    </div>
    <div class="rev" data-rev tabindex="0" aria-label="Відгуки">
      <?php foreach ($d['items'] ?? [] as $r): $n = (int)($r['stars'] ?? 0); ?>
      <figure class="card rev__card">
        <div><?php if ($n > 0): ?><?= $stars($n) ?><?php endif; ?><blockquote><?= e($r['text'] ?? '') ?></blockquote></div>
        <figcaption><b><?= e($r['author'] ?? '') ?></b><span class="mono muted"><?= e($r['label'] ?? '') ?></span></figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
    <div class="rev__foot">
      <?php if ($safe): ?><a class="link-u" href="<?= e($safe) ?>" target="_blank" rel="noopener"><?= e($d['urlText'] ?? 'Усі відгуки') ?><?= icon('arrow-up') ?></a><?php endif; ?>
      <div class="rev__ctl" data-rev-ctl><button class="icon-btn" type="button" data-rev-prev aria-label="Попередній відгук"><?= icon('chev-l') ?></button><button class="icon-btn" type="button" data-rev-next aria-label="Наступний відгук"><?= icon('chev-r') ?></button></div>
    </div>
  </div>
</section>
