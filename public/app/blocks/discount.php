<?php /** @var array $d @var array $site @var string $id */ ?>
<section class="disc" id="<?= e($id) ?>" aria-label="Знижка на перше замовлення">
  <div class="wrap disc__in">
    <div><p class="disc__big mono"><?= e($d['big'] ?? '') ?></p><p class="disc__t"><?= e($d['text'] ?? '') ?></p></div>
    <div class="disc__btns">
      <a class="btn btn--dark" href="#order"><?= e($site['ctaPrimary'] ?? 'Надіслати кейс') ?><?= icon('arrow', 'i arr') ?></a>
      <a class="btn btn--line-dark" href="#order"><?= e($site['ctaSecondary'] ?? 'Отримати прайс') ?><?= icon('arrow', 'i arr') ?></a>
    </div>
  </div>
</section>
