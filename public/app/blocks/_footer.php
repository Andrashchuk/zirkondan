<?php /** @var array $site */ ?>
<footer class="ftr">
  <div class="wrap ftr__in">
    <div class="ftr__brand">
      <?= img($site['logo'] ?? null, '160px', ['class' => 'logo']) ?>
      <p><?= e($site['tagline'] ?? '') ?></p>
    </div>
    <div class="ftr__col">
      <p><?= icon('pin') ?>Адреса: <?= e($site['address'] ?? '') ?></p>
      <a href="<?= e(tel_href($site['phone'] ?? '')) ?>"><?= icon('phone') ?><?= e($site['phone'] ?? '') ?></a>
      <?php if (!empty($site['phone2'])): ?><a href="<?= e(tel_href($site['phone2'])) ?>"><?= icon('phone') ?><?= e($site['phone2']) ?></a><?php endif; ?>
      <a href="mailto:<?= e($site['email'] ?? '') ?>"><?= icon('mail') ?>Email: <?= e($site['email'] ?? '') ?></a>
    </div>
    <div class="ftr__col">
      <?php if (!empty($site['instagram'])): ?><a href="<?= e($site['instagram']) ?>" rel="noopener" target="_blank"><?= icon('instagram') ?>Instagram: <?= e($site['instagramHandle'] ?? '') ?></a><?php endif; ?>
      <?php if (!empty($site['threads'])): ?><a href="<?= e($site['threads']) ?>" rel="noopener" target="_blank"><?= icon('threads') ?>Threads: <?= e($site['instagramHandle'] ?? '') ?></a><?php endif; ?>
      <p class="ftr__legal"><?= e($site['license'] ?? '') ?></p>
      <p class="ftr__legal"><?= e($site['owner'] ?? '') ?></p>
      <a class="ftr__legal" href="privacy.php">Політика конфіденційності</a>
    </div>
  </div>
</footer>
<div class="mbar" data-mbar hidden>
  <a class="mbar__call" href="<?= e(tel_href($site['phone'] ?? '')) ?>" aria-label="Подзвонити: <?= e($site['phone'] ?? '') ?>"><?= icon('phone') ?></a>
  <a class="btn btn--cream" href="#order"><?= e($site['ctaPrimary'] ?? 'Надіслати кейс') ?><?= icon('arrow', 'i arr') ?></a>
</div>
<div class="lb" data-lb hidden role="dialog" aria-modal="true" aria-label="Перегляд роботи">
  <button class="icon-btn lb__close" type="button" data-lb-close aria-label="Закрити перегляд"><?= icon('close') ?></button>
  <figure class="lb__fig"><img class="lb__img" alt="" data-lb-img><figcaption><span data-lb-title></span><span class="mono" data-lb-tags></span></figcaption></figure>
  <div class="lb__nav">
    <button class="icon-btn" type="button" data-lb-prev aria-label="Попереднє фото"><?= icon('chev-l') ?></button>
    <span class="mono" aria-live="polite" data-lb-pos></span>
    <button class="icon-btn" type="button" data-lb-next aria-label="Наступне фото"><?= icon('chev-r') ?></button>
  </div>
</div>
