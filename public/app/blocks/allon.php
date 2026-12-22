<?php
/** @var array $d @var string $id */
$variants = $d['variants'] ?? [];
// Геометрія дуги (нумерація FDI), як у макеті: еліпс rx 34, ry 50, центр (50, 66), viewBox 100×80.
$rx = 34; $ry = 50; $cx = 50; $cy = 66; $thMax = deg2rad(98);
$widths = [7.2, 6.2, 6.8, 6.6, 6.6, 9, 8.6, 7.8];
$steps = 400; $table = [0.0];
for ($i = 1; $i <= $steps; $i++) {
    $a = $thMax * ($i - 1) / $steps; $b = $thMax * $i / $steps;
    $table[] = $table[$i - 1] + hypot($rx * (sin($b) - sin($a)), $ry * (cos($b) - cos($a)));
}
$gap = ($table[$steps] - array_sum($widths)) / count($widths);
$thetaAt = static function (float $s) use ($table, $steps, $thMax): float { $i = 0; while ($i < $steps && $table[$i] < $s) { $i++; } return $thMax * $i / $steps; };
$at = static fn(float $th): array => [$cx + $rx * sin($th), $cy - $ry * cos($th)];
$teeth = []; $angle = ['mid' => 0.0]; $s = $gap / 2;
foreach ($widths as $k => $w) {
    $th = $thetaAt($s + $w / 2); $s += $w + $gap;
    $x = $rx * sin($th); $y = $cy - $ry * cos($th);
    $deg = rad2deg(atan2($ry * sin($th), $rx * cos($th)));
    $nx = sin($th) / $rx; $ny = -cos($th) / $ry; $len = hypot($nx, $ny); $dd = $w * 0.56 + 3.2;
    $lx = $x + $nx / $len * $dd; $ly = $y + $ny / $len * $dd;
    $q1 = 11 + $k; $q2 = 21 + $k;
    $angle[$q1] = -$th; $angle[$q2] = $th;
    $teeth[] = ['n' => $q1, 'x' => $cx - $x, 'y' => $y, 'w' => $w, 'r' => -$deg, 'lx' => $cx - $lx, 'ly' => $ly];
    $teeth[] = ['n' => $q2, 'x' => $cx + $x, 'y' => $y, 'w' => $w, 'r' => $deg, 'lx' => $cx + $lx, 'ly' => $ly];
}
$sets = ['all4' => [15, 12, 22, 25], 'all5' => [15, 12, 'mid', 22, 25], 'all6' => [16, 14, 12, 22, 24, 26]];
$f = static fn(float $n): string => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
$first = $variants[0]['key'] ?? 'all4';
?>
<section class="sec sec--alt" id="<?= e($id) ?>">
  <div class="wrap ao" data-ao data-v="<?= e($first) ?>">
    <div class="ao__c1">
      <div class="chips ao__tabs" role="group" aria-label="Тип конструкції">
        <?php foreach ($variants as $i => $v): ?><button type="button" class="chip chip--mono" data-ao-pick="<?= e($v['key']) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($v['title']) ?></button><?php endforeach; ?>
      </div>
      <div class="ao__dia">
        <svg viewBox="0 0 100 80" role="img" aria-label="Схема зубної дуги за нумерацією FDI з позиціями імплантів. Схема умовна.">
          <?php foreach ($sets as $key => $ids):
              $angles = array_map(static fn($i) => $angle[$i], $ids);
              $from = min($angles); $to = max($angles); $pts = [];
              for ($i = 0; $i <= 60; $i++) { [$px, $py] = $at($from + ($to - $from) * $i / 60); $pts[] = $f($px) . ',' . $f($py); }
          ?>
          <g class="ao__set" data-set="<?= e($key) ?>">
            <polyline points="<?= implode(' ', $pts) ?>" />
            <?php foreach ($ids as $i): [$px, $py] = $at($angle[$i]); ?><circle cx="<?= $f($px) ?>" cy="<?= $f($py) ?>" r="1.35" /><?php endforeach; ?>
          </g>
          <?php endforeach; ?>
          <?php foreach ($teeth as $t):
              $h = $t['w'] * 1.12;
              $on = implode(' ', array_keys(array_filter($sets, static fn($ids) => in_array($t['n'], $ids, true))));
          ?>
          <rect class="ao__tooth" x="<?= $f($t['x'] - $t['w'] / 2) ?>" y="<?= $f($t['y'] - $h / 2) ?>" width="<?= $f($t['w']) ?>" height="<?= $f($h) ?>" rx="<?= $f($t['w'] * 0.42) ?>" transform="rotate(<?= $f($t['r']) ?> <?= $f($t['x']) ?> <?= $f($t['y']) ?>)" />
          <text class="ao__num" x="<?= $f($t['lx']) ?>" y="<?= $f($t['ly']) ?>" data-on="<?= e($on) ?>"><?= $t['n'] ?></text>
          <?php endforeach; ?>
        </svg>
        <div class="ao__label" aria-live="polite">
          <?php foreach ($variants as $v): ?>
          <div data-for="<?= e($v['key']) ?>"><p class="ao__title"><?= e($v['title']) ?></p><p class="mono muted"><?= e($v['count'] ?? '') ?></p></div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php foreach ($variants as $v): ?><p class="ao__note" data-for="<?= e($v['key']) ?>"><?= e($v['note'] ?? '') ?></p><?php endforeach; ?>
      <p class="ao__sch muted"><?= e($d['schemeNote'] ?? '') ?></p>
    </div>
    <div class="ao__c2">
      <h2 class="h2"><?= heading($d['title'] ?? '') ?></h2>
      <?php if (!empty($d['text'])): ?><p class="lead"><?= e($d['text']) ?></p><?php endif; ?>
      <dl class="ao__dl">
        <?php foreach ($variants as $v): ?><div class="ao__item" data-for="<?= e($v['key']) ?>"><dt><?= e($v['title']) ?></dt><dd><?= e($v['text'] ?? '') ?></dd></div><?php endforeach; ?>
      </dl>
      <?php $ex = split_list($d['examples'] ?? '', "\n"); if ($ex): ?>
      <p class="eyebrow"><?= e($d['examplesTitle'] ?? '') ?></p>
      <ul class="ao__ex"><?php foreach ($ex as $x): ?><li><?= icon('tooth') ?><?= e($x) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <div class="ao__cta"><a class="btn btn--cream" href="#order"><?= e($d['cta'] ?? 'Надіслати кейс') ?><?= icon('arrow', 'i arr') ?></a><span class="muted"><?= e($d['ctaNote'] ?? '') ?></span></div>
    </div>
  </div>
</section>
