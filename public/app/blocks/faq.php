<?php /** @var array $d @var array $site @var string $id */ ?>
<section class="sec sec--alt" id="<?= e($id) ?>">
  <div class="wrap faq">
    <div class="faq__aside">
      <h2 class="h2"><?= heading($d['title'] ?? '') ?></h2>
      <p class="muted"><?= e($d['text'] ?? '') ?></p>
      <a class="btn btn--ghost btn--sm" href="<?= e(tel_href($site['phone'] ?? '')) ?>"><?= e($site['phone'] ?? '') ?></a>
      <?php if (!empty($site['instagram'])): ?><a class="link-u" href="<?= e($site['instagram']) ?>" target="_blank" rel="noopener"><?= e($d['directText'] ?? 'Direct') ?></a><?php endif; ?>
    </div>
    <div class="faq__list">
      <?php foreach ($d['items'] ?? [] as $i => $q): ?>
      <details class="faq__item"<?= $i === 0 ? ' open' : '' ?>>
        <summary><h3><?= e($q['q'] ?? '') ?></h3><span class="faq__pm" aria-hidden="true"><?= icon('plus') ?></span></summary>
        <p><?= e($q['a'] ?? '') ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
