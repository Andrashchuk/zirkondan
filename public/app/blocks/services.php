<?php /** @var array $d @var string $id */ $items = $d['items'] ?? []; $mats = $d['materials'] ?? []; $groups = $d['groups'] ?? [];
$total = count($mats); foreach ($groups as $g) $total += count(split_list($g['items'] ?? '', "\n")); ?>
<section class="sec sec--alt" id="<?= e($id) ?>">
  <div class="wrap">
    <h2 class="h2"><?= heading($d['title'] ?? '') ?></h2>
    <?php if (!empty($d['text'])): ?><p class="lead"><?= e($d['text']) ?></p><?php endif; ?>
    <div class="svc-grid">
      <?php foreach ($items as $it): ?>
      <article class="card svc">
        <div class="svc__img"><?= img($it['image'] ?? null, '(max-width: 640px) 50vw, (max-width: 980px) 50vw, 25vw') ?></div>
        <div class="svc__body">
          <h3><?= e($it['title'] ?? '') ?></h3>
          <?php if (!empty($it['text'])): ?><p class="svc__desc"><?= e($it['text']) ?></p><?php endif; ?>
          <?php if (!empty($it['tags'])): ?><p class="svc__tags"><?= tags($it['tags']) ?></p><?php endif; ?>
          <?php if (!empty($it['more'])): ?>
          <details class="svc__more"><summary>Детальніше</summary><p><?= e($it['more']) ?></p></details>
          <?php endif; ?>
          <?php if (!empty($it['cta'])): ?><a class="link-arr" href="<?= e($it['href'] ?? '#order') ?>"><?= e($it['cta']) ?><?= icon('arrow', 'i arr') ?></a><?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php if ($mats || $groups): ?>
    <details class="card mat">
      <summary>
        <span class="mat__ico"><?= icon('layers') ?></span>
        <span class="mat__t"><span><?= e($d['matTitle'] ?? '') ?></span><span class="muted"><?= $total ?> <?= plural($total, 'позиція', 'позиції', 'позицій') ?> · <?= e($d['matSub'] ?? '') ?></span></span>
        <span class="mat__plus"><?= icon('plus') ?></span>
      </summary>
      <div class="mat__body">
        <ul class="mat__grid">
          <?php foreach ($mats as $i => $m): ?>
          <li class="mat__card">
            <span class="mono muted"><?= sprintf('%02d', $i + 1) ?></span>
            <h3><?= e($m['title'] ?? '') ?></h3>
            <ul class="pills" aria-label="Матеріали"><?php foreach (split_list($m['list'] ?? '') as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php if ($groups): ?>
        <?php if (!empty($d['groupsTitle'])): ?><p class="eyebrow"><?= e($d['groupsTitle']) ?></p><?php endif; ?>
        <div class="mat__groups">
          <?php foreach ($groups as $g): ?>
          <section class="mat__card mat__group">
            <h3><?= heading($g['title'] ?? '') ?></h3>
            <?php if (!empty($g['note'])): ?><p class="muted"><?= e($g['note']) ?></p><?php endif; ?>
            <ul><?php foreach (split_list($g['items'] ?? '', "\n") as $p): [$a, $b] = array_pad(explode(': ', $p, 2), 2, ''); ?><li><?php if ($b !== ''): ?><b><?= e($a) ?>:</b> <?= e($b) ?><?php else: ?><?= e($a) ?><?php endif; ?></li><?php endforeach; ?></ul>
          </section>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($d['extra'])): ?>
        <p class="eyebrow"><?= e($d['extraTitle'] ?? '') ?></p>
        <ul class="pills pills--soft"><?php foreach (split_list($d['extra']) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <?php if (!empty($d['matCta'])): ?><a class="btn btn--ghost" href="#order"><?= e($d['matCta']) ?><?= icon('arrow', 'i arr') ?></a><?php endif; ?>
      </div>
    </details>
    <?php endif; ?>
    <?php if (!empty($d['techText'])): ?>
    <div class="card tech">
      <div><p class="eyebrow"><?= e($d['techEyebrow'] ?? '') ?></p><p class="tech__t"><?= e($d['techText']) ?></p></div>
      <a class="btn btn--ghost" href="#order"><?= e($d['techCta'] ?? 'Надіслати скан') ?><?= icon('arrow', 'i arr') ?></a>
    </div>
    <?php endif; ?>
  </div>
</section>
