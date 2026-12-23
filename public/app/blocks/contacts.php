<?php /** @var array $d @var array $site @var string $id */
$map   = preg_match('#^https://#', (string)($d['mapUrl'] ?? '')) ? $d['mapUrl'] : '';
$embed = preg_match('#^https://(www\.|maps\.)?google\.[a-z.]+/maps#', (string)($d['embedUrl'] ?? '')) ? $d['embedUrl'] : '';
?>
<section class="sec cnt" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-title">
  <div class="wrap cnt__in">
    <div class="cnt__l">
      <h2 class="h2" id="<?= e($id) ?>-title"><?= heading($d['title'] ?? '') ?></h2>
      <?php if (!empty($d['text'])): ?><p class="lead"><?= e($d['text']) ?></p><?php endif; ?>
      <dl class="cnt__dl">
        <div><dt><?= icon('pin') ?>Адреса</dt><dd><?= e($site['address'] ?? '') ?></dd></div>
        <?php if (!empty($site['hours'])): ?><div><dt><?= icon('clock') ?>Графік</dt><dd><?= nl($site['hours']) ?></dd></div><?php endif; ?>
        <div><dt><?= icon('phone') ?>Телефон</dt><dd><a href="<?= e(tel_href($site['phone'] ?? '')) ?>"><?= e($site['phone'] ?? '') ?></a><?php if (!empty($site['phone2'])): ?><br><a href="<?= e(tel_href($site['phone2'])) ?>"><?= e($site['phone2']) ?></a><?php if (!empty($site['phone2Label'])): ?> <span class="muted"><?= e($site['phone2Label']) ?></span><?php endif; ?><?php endif; ?></dd></div>
        <?php if ($ms = messengers($site)): ?><div><dt><?= icon('chat') ?>Написати</dt><dd><?php foreach ($ms as $i => $m): ?><?= $i ? ' · ' : '' ?><a href="<?= e($m['href']) ?>"<?= $m['blank'] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($m['name']) ?></a><?php endforeach; ?></dd></div><?php endif; ?>
      </dl>
      <?php if ($map): ?><a class="btn btn--cream" href="<?= e($map) ?>" target="_blank" rel="noopener"><?= e($d['routeText'] ?? 'Прокласти маршрут') ?><?= icon('arrow', 'i arr') ?></a><?php endif; ?>
    </div>
    <div class="cnt__map" data-map<?= $embed ? ' data-embed="' . e($embed) . '"' : '' ?>>
      <div class="cnt__ph">
        <?= icon('pin') ?>
        <p><?= e($site['address'] ?? '') ?></p>
        <?php if ($embed): ?><button class="btn btn--ghost btn--sm" type="button" data-map-show>Показати карту</button><span class="muted">Карта завантажиться з Google</span><?php endif; ?>
      </div>
    </div>
  </div>
</section>
