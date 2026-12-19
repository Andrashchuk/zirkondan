<?php /** @var array $site */ $nav = $site['nav'] ?? []; ?>
<header class="hdr" id="top">
  <div class="hdr__in">
    <a class="hdr__logo" href="#top" aria-label="Zirkondan, на початок сторінки"><?= img($site['logo'] ?? null, '160px', ['loading' => 'eager', 'class' => 'logo']) ?></a>
    <nav class="hdr__nav" aria-label="Розділи сторінки">
      <?php foreach ($nav as $n): ?><a href="<?= e($n['href']) ?>"><?= e($n['label']) ?></a><?php endforeach; ?>
    </nav>
    <div class="hdr__side">
      <a class="hdr__phone" href="<?= e(tel_href($site['phone'] ?? '')) ?>"><?= e($site['phone'] ?? '') ?></a>
      <a class="btn btn--cream btn--sm hdr__cta" href="#order"><?= e($site['ctaPrimary'] ?? 'Надіслати кейс') ?><?= icon('arrow', 'i arr') ?></a>
      <a class="icon-btn hdr__call" href="<?= e(tel_href($site['phone'] ?? '')) ?>" aria-label="Подзвонити: <?= e($site['phone'] ?? '') ?>"><?= icon('phone') ?></a>
      <button class="icon-btn hdr__burger" type="button" aria-expanded="false" aria-controls="m-menu" aria-label="Меню" data-menu-toggle><?= icon('menu', 'i i-open') ?><?= icon('close', 'i i-close') ?></button>
    </div>
  </div>
  <nav class="mmenu" id="m-menu" aria-label="Розділи сторінки" hidden>
    <?php foreach ($nav as $n): ?><a href="<?= e($n['href']) ?>" data-menu-close><?= e($n['label']) ?><?= icon('arrow') ?></a><?php endforeach; ?>
    <a class="btn btn--cream" href="#order" data-menu-close><?= e($site['ctaPrimary'] ?? 'Надіслати кейс') ?><?= icon('arrow', 'i arr') ?></a>
  </nav>
</header>
