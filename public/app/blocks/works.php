<?php /** @var array $d @var array $site @var string $id */ $items = $d['items'] ?? []; $filters = $d['filters'] ?? []; ?>
<section class="sec works" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-title" data-works>
  <div class="wrap">
    <div class="works__head">
      <div>
        <h2 class="h2" id="<?= e($id) ?>-title"><?= heading($d['title'] ?? '') ?></h2>
        <?php if (!empty($d['text'])): ?><p class="lead"><?= e($d['text']) ?></p><?php endif; ?>
      </div>
      <?php if (!empty($site['instagram'])): ?><a class="link-u" href="<?= e($site['instagram']) ?>" target="_blank" rel="noopener"><?= e($d['igText'] ?? 'Instagram') ?><?= icon('arrow-up') ?></a><?php endif; ?>
    </div>
    <?php if (count($filters) > 1): ?>
    <div class="chips" role="group" aria-label="Фільтр робіт">
      <?php foreach ($filters as $i => $f): ?><button type="button" class="chip" data-filter="<?= e($f['key']) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($f['label']) ?></button><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <ul class="gal">
      <?php foreach ($items as $i => $it): ?>
      <li class="gal__li<?= $i === 0 && count($items) >= 5 ? ' is-big' : '' ?>"<?= $i >= 9 ? ' hidden' : '' ?> data-cats="<?= e(implode(' ', (array)($it['cats'] ?? []))) ?>">
        <button type="button" class="gal__btn" aria-label="Відкрити фото: <?= e($it['title'] ?? '') ?>" data-full="<?= e(img_srcset($it['image'] ?? [])[0]) ?>" data-title="<?= e($it['title'] ?? '') ?>" data-tags="<?= e($it['tags'] ?? '') ?>">
          <?php $big = $i === 0 && count($items) >= 5; ?>
          <?= img($it['image'] ?? null, $big ? '(max-width: 640px) 150vw, 1600px' : '(max-width: 640px) 50vw, (max-width: 980px) 33vw, 25vw', ['style' => 'object-position:' . preg_replace('/[^0-9% .a-z-]/', '', (string)($it['pos'] ?? '50% 50%'))]) ?>
          <span class="gal__cap" aria-hidden="true"><span><?= e($it['title'] ?? '') ?></span><span class="gal__tags"><?= tags($it['tags'] ?? '') ?></span></span>
        </button>
      </li>
      <?php endforeach; ?>
    </ul>
    <div class="works__more"<?= count($items) > 9 ? '' : ' hidden' ?>><button type="button" class="btn btn--ghost" data-more><span>Показати ще <b data-rest><?= max(0, count($items) - 9) ?></b> фото</span><?= icon('arrow-down') ?></button></div>
  </div>
</section>
