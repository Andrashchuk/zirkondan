<?php
declare(strict_types=1);
require __DIR__ . '/app/lib.php';

$content = load_content();
$site    = $content['site'] ?? [];
$blocks  = array_values(array_filter($content['blocks'] ?? [], static fn($b) => !empty($b['enabled'])));
$hero    = null;
foreach ($blocks as $b) {
    if (($b['type'] ?? '') === 'hero') {
        $hero = $b['data'];
        break;
    }
}

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$phone = $site['phone'] ?? '';
$canonical = base_url() . '/';
$ld = [
    '@context'  => 'https://schema.org',
    '@type'     => ['MedicalBusiness', 'LocalBusiness'],
    'name'      => 'Zirkondan',
    'description' => $site['description'] ?? '',
    'url'       => $canonical,
    'telephone' => preg_replace('/[^\d+]/', '', $phone),
    'email'     => $site['email'] ?? '',
    'address'   => ['@type' => 'PostalAddress', 'streetAddress' => 'пр-т Відродження 50А', 'addressLocality' => 'Луцьк', 'addressRegion' => 'Волинська обл.', 'addressCountry' => 'UA'],
    'sameAs'    => array_values(array_filter([$site['instagram'] ?? '', $site['threads'] ?? ''])),
];
if (preg_match('/^\s*(-?[\d.]+)\s*,\s*(-?[\d.]+)\s*$/', (string)($site['geo'] ?? ''), $g)) {
    $ld['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)$g[1], 'longitude' => (float)$g[2]];
}
if (!empty($site['hoursLd'])) {
    $ld['openingHours'] = $site['hoursLd'];
}
foreach ($blocks as $b) {
    if (($b['type'] ?? '') === 'contacts' && !empty($b['data']['mapUrl'])) {
        $ld['hasMap'] = $b['data']['mapUrl'];
    }
}
$ld['image'] = base_url() . '/assets/img/og.jpg';
$faq = null;
foreach ($blocks as $b) {
    if (($b['type'] ?? '') === 'faq') {
        $faq = $b['data'];
    }
}
?><!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($site['title'] ?? 'Zirkondan') ?></title>
<meta name="description" content="<?= e($site['description'] ?? '') ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta name="theme-color" content="#111216">
<meta property="og:type" content="website">
<meta property="og:locale" content="uk_UA">
<meta property="og:title" content="<?= e($site['title'] ?? '') ?>">
<meta property="og:description" content="<?= e($site['description'] ?? '') ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e(base_url() . '/' . asset('assets/img/og.jpg')) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<?php if ($hero && !empty($hero['poster'])): [$posterSrc] = img_srcset($hero['poster']); ?>
<link rel="preload" as="image" href="<?= e($posterSrc) ?>" imagesrcset="<?= e(img_srcset($hero['poster'])[1]) ?>" imagesizes="100vw" fetchpriority="high">
<?php endif; ?>
<link rel="preload" href="assets/fonts/geologica-cyrillic-shrp-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<script>matchMedia('(prefers-reduced-motion: reduce)').matches||document.documentElement.classList.add('motion')</script>
<link rel="stylesheet" href="<?= asset('assets/css/main.css') ?>">
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php if ($faq && !empty($faq['items'])): ?>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'FAQPage',
    'mainEntity' => array_map(static fn($i) => ['@type' => 'Question', 'name' => $i['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a']]], $faq['items']),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?>
<script type="module" src="<?= asset('assets/js/main.js') ?>"></script>
</head>
<body>
<?php require __DIR__ . '/app/icons.php'; ?>
<a class="skip" href="#main">До основного вмісту</a>
<?php require __DIR__ . '/app/blocks/_header.php'; ?>
<main id="main">
<?php
foreach ($blocks as $block) {
    $type = preg_replace('/[^a-z0-9_-]/', '', (string)($block['type'] ?? ''));
    $file = __DIR__ . '/app/blocks/' . $type . '.php';
    if ($type === '' || $type[0] === '_' || !is_file($file)) {
        continue;
    }
    $d  = $block['data'] ?? [];
    $id = preg_replace('/[^a-z0-9_-]/i', '', (string)($block['id'] ?? $type));
    require $file;
}
?>
</main>
<?php require __DIR__ . '/app/blocks/_footer.php'; ?>
</body>
</html>
