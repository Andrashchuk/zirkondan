<?php /** @var array $d @var array $site @var string $id */ ?>
<section class="hero" id="<?= e($id) ?>" aria-labelledby="hero-title">
  <div class="hero__media" aria-hidden="true">
    <?= img($d['poster'] ?? null, '100vw', ['class' => 'hero__poster', 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => '']) ?>
    <?php if (!empty($d['video'])): [$psrc] = img_srcset($d['poster'] ?? ['src' => '']); ?>
    <video class="hero__video" data-src="<?= e($d['video']) ?>" poster="<?= e($psrc) ?>" muted loop playsinline preload="none"></video>
    <?php endif; ?>
    <div class="hero__shade"></div>
  </div>
  <?php if (!empty($d['video'])): ?>
  <button class="icon-btn hero__pause" type="button" data-video-toggle aria-label="Зупинити фонове відео" hidden><?= icon('pause', 'i i-pause') ?><?= icon('play', 'i i-play') ?></button>
  <?php endif; ?>
  <div class="wrap hero__in">
    <div class="hero__text">
      <p class="hero__eyebrow"><span class="dot" aria-hidden="true"></span><span class="d-only"><?= e($d['eyebrow'] ?? '') ?></span><span class="m-only"><?= e($d['eyebrowMobile'] ?? '') ?></span></p>
      <h1 id="hero-title"><?= e($d['title'] ?? '') ?> <span class="hl"><?= e($d['titleAccent'] ?? '') ?></span></h1>
      <p class="hero__lead"><?= e($d['lead'] ?? '') ?><?php if (!empty($d['leadMore'])): ?><span class="d-only"> <?= e($d['leadMore']) ?></span><?php endif; ?></p>
      <?php if (!empty($d['spec'])): ?><p class="hero__spec m-only"><?= tags($d['spec']) ?></p><?php endif; ?>
      <div class="hero__cta">
        <div class="hero__btns">
          <a class="btn btn--cream btn--lg" id="hero-cta" href="#order"><?= e($site['ctaPrimary'] ?? 'Надіслати кейс') ?><?= icon('arrow', 'i arr') ?></a>
          <a class="btn btn--ghost btn--lg hero__btn2" href="#order"><?= e($site['ctaSecondary'] ?? 'Отримати прайс') ?><?= icon('arrow', 'i arr') ?></a>
        </div>
        <p class="hero__offer"><span class="hero__offer-main"><b><?= e($d['offer'] ?? '') ?></b> <?= e($d['offerText'] ?? '') ?></span><?php if (!empty($d['offerMore'])): ?><span class="d-only"> · <?= e($d['offerMore']) ?></span><?php endif; ?></p>
      </div>
    </div>
    <?php if (!empty($d['reelTitle'])): ?>
    <a class="hero__reel" href="#cycle">
      <span class="hero__reel-img"><?= img($d['reelImage'] ?? null, '104px', ['alt' => '']) ?></span>
      <span class="hero__reel-txt"><span class="mono"><?= e($d['reelTitle']) ?></span><span><?= e($d['reelText'] ?? '') ?></span></span>
      <?= icon('arrow', 'i arr') ?>
    </a>
    <?php endif; ?>
  </div>
  <?php $stats = $d['stats'] ?? []; if ($stats): ?>
  <dl class="wrap stats" aria-label="Лабораторія в цифрах">
    <?php foreach ($stats as $s): ?>
    <div class="stats__item">
      <?= icon($s['icon'] ?? 'clock', 'i stats__ico') ?>
      <div class="stats__d"><dt><?= e($s['label'] ?? '') ?></dt><dd><?= e($s['value'] ?? '') ?></dd></div>
      <div class="stats__m" aria-hidden="true"><strong><?= e($s['big'] ?? '') ?></strong><span><?= e($s['small'] ?? '') ?></span></div>
    </div>
    <?php endforeach; ?>
  </dl>
  <?php endif; ?>
</section>
