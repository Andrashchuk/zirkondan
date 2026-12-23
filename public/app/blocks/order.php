<?php /** @var array $d @var array $site @var string $id */ $up = config()['upload']; ?>
<section class="ord" id="<?= e($id) ?>">
  <div class="wrap ord__in">
    <div class="ord__l">
      <div>
        <h2 class="ord__h" id="order-heading"><?= heading($d['title'] ?? '') ?></h2>
        <p class="ord__p"><?= e($d['text'] ?? '') ?></p>
        <p class="eyebrow eyebrow--dark"><?= e($d['stepsTitle'] ?? '') ?></p>
        <ol class="ord__ol"><?php foreach (split_list($d['steps'] ?? '', "\n") as $i => $st): ?><li><span><?= $i + 1 ?></span><?= e($st) ?></li><?php endforeach; ?></ol>
      </div>
      <div class="ord__c mono">
        <a href="<?= e(tel_href($site['phone'] ?? '')) ?>"><?= e($site['phone'] ?? '') ?></a>
        <?php if (!empty($site['phone2'])): ?><p><a href="<?= e(tel_href($site['phone2'])) ?>"><?= e($site['phone2']) ?></a><?php if (!empty($site['phone2Label'])): ?> <span><?= e($site['phone2Label']) ?></span><?php endif; ?></p><?php endif; ?>
        <?php if (!empty($site['instagram'])): ?><a href="<?= e($site['instagram']) ?>" target="_blank" rel="noopener">Direct: <?= e($site['instagramHandle'] ?? '') ?></a><?php endif; ?>
        <?php foreach (messengers($site) as $m): ?><a href="<?= e($m['href']) ?>"<?= $m['blank'] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($m['name']) ?></a><?php endforeach; ?>
        <a href="mailto:<?= e($site['email'] ?? '') ?>"><?= e($site['email'] ?? '') ?></a>
      </div>
    </div>
    <form class="ord__f" method="post" action="lead.php" enctype="multipart/form-data" novalidate aria-labelledby="order-heading" data-lead>
      <div class="fld">
        <label for="f-name">Ім’я<span aria-hidden="true"> *</span></label>
        <input id="f-name" name="name" type="text" required maxlength="120" autocomplete="name" enterkeyhint="next" aria-describedby="f-name-err">
        <p class="fld__err" id="f-name-err">Вкажіть, як до вас звертатися</p>
      </div>
      <div class="fld">
        <label for="f-phone">Телефон<span aria-hidden="true"> *</span></label>
        <input id="f-phone" name="phone" type="tel" required maxlength="40" inputmode="tel" autocomplete="tel" enterkeyhint="next" aria-describedby="f-phone-err">
        <p class="fld__err" id="f-phone-err">Вкажіть телефон, щоб менеджер міг передзвонити</p>
      </div>
      <div class="fld fld--wide">
        <label for="f-msg">Коментар (необов’язково)</label>
        <textarea id="f-msg" name="message" rows="2" maxlength="2000"></textarea>
      </div>
      <div class="fld fld--wide">
        <label for="f-files">Прикріпити STL або фото (необов’язково, до <?= (int)$up['max_files'] ?> файлів, <?= (int)$up['max_mb'] ?> МБ)</label>
        <input id="f-files" name="files[]" type="file" multiple accept="<?= e(implode(',', array_map(static fn($x) => '.' . $x, $up['ext']))) ?>,image/*">
      </div>
      <div class="hp" aria-hidden="true"><label>Не заповнюйте<input name="website" tabindex="-1" autocomplete="off"></label></div>
      <input type="hidden" name="ts" value="<?= time() ?>">
      <div class="fld--wide ord__btns">
        <button class="btn btn--dark" type="submit" name="intent" value="case"><?= e($site['ctaPrimary'] ?? 'Надіслати кейс') ?><?= icon('arrow', 'i arr') ?></button>
        <button class="btn btn--line-dark" type="submit" name="intent" value="price"><?= e($site['ctaSecondary'] ?? 'Отримати прайс') ?><?= icon('arrow', 'i arr') ?></button>
      </div>
      <p class="fld--wide ord__legal">Надсилаючи форму, ви погоджуєтесь з <a href="privacy.php" target="_blank" rel="noopener">політикою конфіденційності</a>.</p>
      <p class="fld--wide ord__note" data-lead-status role="status" aria-live="polite"><?= e($d['note'] ?? '') ?></p>
      <p class="fld--wide ord__ok" data-lead-ok hidden><?= icon('check') ?><?= e($d['success'] ?? 'Дякуємо!') ?></p>
    </form>
  </div>
</section>
