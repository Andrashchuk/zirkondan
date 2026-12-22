<?php
declare(strict_types=1);
require __DIR__ . '/app/lib.php';
$site = load_content()['site'] ?? [];
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
?><!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Політика конфіденційності — Zirkondan</title>
<meta name="robots" content="noindex, follow">
<meta name="theme-color" content="#111216">
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('assets/css/main.css') ?>">
</head>
<body>
<?php require __DIR__ . '/app/icons.php'; ?>
<header class="hdr"><div class="hdr__in">
  <a class="hdr__logo" href="./" aria-label="Zirkondan, на головну"><?= img($site['logo'] ?? null, '160px', ['loading' => 'eager', 'class' => 'logo']) ?></a>
  <a class="btn btn--ghost btn--sm" href="./"><?= icon('chev-l') ?>На головну</a>
</div></header>
<main class="wrap legal"><h1>Політика конфіденційності</h1><?= rich_text((string)($site['privacy'] ?? '')) ?></main>
<?php require __DIR__ . '/app/blocks/_footer.php'; ?>
</body>
</html>
