<?php
declare(strict_types=1);
require __DIR__ . '/../app/lib.php';
require __DIR__ . '/auth.php';

admin_session();
header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$hash  = config()['admin']['password_hash'];
$setup = $hash === '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !admin_logged_in()) {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        $error = 'Сторінка застаріла. Спробуйте ще раз.';
    } elseif ($setup) {
        $p1 = (string)($_POST['password'] ?? '');
        $p2 = (string)($_POST['password2'] ?? '');
        if (mb_strlen($p1) < 10) {
            $error = 'Пароль — щонайменше 10 символів.';
        } elseif ($p1 !== $p2) {
            $error = 'Паролі не збігаються.';
        } else {
            save_config(['admin' => ['password_hash' => password_hash($p1, PASSWORD_DEFAULT)]]);
            admin_login();
            header('Location: ./', true, 303);
            exit;
        }
    } elseif (rate_limited('login', 8, 900)) {
        $error = 'Забагато спроб. Зачекайте 15 хвилин.';
    } elseif (password_verify((string)($_POST['password'] ?? ''), $hash)) {
        rate_reset('login');
        admin_login();
        header('Location: ./', true, 303);
        exit;
    } else {
        usleep(400000);
        $error = 'Неправильний пароль.';
    }
}
$logged = admin_logged_in();
?><!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Zirkondan — керування сайтом</title>
<link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="admin.css?v=<?= filemtime(__DIR__ . '/admin.css') ?>">
</head>
<body>
<?php if (!$logged): ?>
<main class="login">
  <form method="post" class="login__card">
    <img src="../assets/img/favicon.svg" alt="" width="48" height="48">
    <h1><?= $setup ? 'Створіть пароль адміністратора' : 'Вхід у керування сайтом' ?></h1>
    <?php if ($setup): ?><p class="muted">Перший вхід: придумайте пароль (від 10 символів). Його можна змінити пізніше.</p><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <label>Пароль<input type="password" name="password" required minlength="<?= $setup ? 10 : 1 ?>" autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>" autofocus></label>
    <?php if ($setup): ?><label>Повторіть пароль<input type="password" name="password2" required minlength="10" autocomplete="new-password"></label><?php endif; ?>
    <?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?>
    <button class="btn btn--primary" type="submit"><?= $setup ? 'Зберегти й увійти' : 'Увійти' ?></button>
    <a class="muted" href="../">← На сайт</a>
  </form>
</main>
<?php else: ?>
<div id="app" data-csrf="<?= e($_SESSION['csrf']) ?>"><p class="boot">Завантаження…</p></div>
<script type="module" src="admin.js?v=<?= filemtime(__DIR__ . '/admin.js') ?>"></script>
<?php endif; ?>
</body>
</html>
