<?php
/**
 * API адмінки. Усі дії — POST з JSON або multipart, потрібні сесія й CSRF-токен.
 */
declare(strict_types=1);
require __DIR__ . '/../app/lib.php';
require __DIR__ . '/../app/schema.php';
require __DIR__ . '/auth.php';

admin_session();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST only'], 405);
}
if (!admin_logged_in()) {
    json_out(['ok' => false, 'error' => 'Сесія завершилась. Увійдіть знову.', 'auth' => false], 401);
}
if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF'] ?? '')) {
    json_out(['ok' => false, 'error' => 'Недійсний токен. Оновіть сторінку.'], 403);
}

$action = $_GET['a'] ?? '';
$in = str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')
    ? (json_decode((string)file_get_contents('php://input'), true) ?: [])
    : $_POST;

try {
    switch ($action) {
        case 'load':
            $cfg = config();
            json_out(['ok' => true, 'content' => load_content(), 'schemas' => block_schemas(), 'site' => site_schema(), 'icons' => ICONS,
                'settings' => [
                    'mail_to' => $cfg['mail']['to'], 'mail_from' => $cfg['mail']['from'],
                    'smtp_host' => $cfg['mail']['smtp']['host'], 'smtp_port' => $cfg['mail']['smtp']['port'], 'smtp_secure' => $cfg['mail']['smtp']['secure'],
                    'smtp_user' => $cfg['mail']['smtp']['user'], 'smtp_pass_set' => $cfg['mail']['smtp']['pass'] !== '',
                    'sheets_url' => $cfg['sheets_url'], 'sheets_secret' => $cfg['sheets_secret'],
                    'tg_chat_id' => $cfg['telegram']['chat_id'], 'tg_send_files' => (bool)$cfg['telegram']['send_files'],
                    'tg_token_set' => $cfg['telegram']['token'] !== '',
                ],
                'limits' => ['upload_mb' => upload_limit_mb()],
            ]);

        case 'save':
            $content = $in['content'] ?? null;
            if (!is_array($content) || !isset($content['site'], $content['blocks']) || !is_array($content['blocks'])) {
                throw new InvalidArgumentException('Неправильні дані');
            }
            $types = array_keys(block_schemas());
            $ids = [];
            foreach ($content['blocks'] as &$b) {
                if (!in_array($b['type'] ?? '', $types, true)) {
                    throw new InvalidArgumentException('Невідомий тип блоку');
                }
                $b['id'] = preg_replace('/[^a-z0-9_-]/i', '', (string)($b['id'] ?? '')) ?: $b['type'];
                while (in_array($b['id'], $ids, true)) {
                    $b['id'] .= '-2';
                }
                $ids[] = $b['id'];
                $b['enabled'] = !empty($b['enabled']);
                $b['data'] = is_array($b['data'] ?? null) ? $b['data'] : [];
            }
            unset($b);
            save_content($content);
            json_out(['ok' => true, 'saved' => date('H:i:s')]);

        case 'upload':
            json_out(['ok' => true, 'file' => handle_media_upload($_FILES['file'] ?? null, (string)($in['kind'] ?? 'image'), json_decode((string)($in['sizes'] ?? '[]'), true) ?: [1080])]);

        case 'settings':
            $patch = ['mail' => ['to' => trim((string)($in['mail_to'] ?? '')), 'from' => trim((string)($in['mail_from'] ?? '')),
                'smtp' => ['host' => trim((string)($in['smtp_host'] ?? '')), 'port' => (int)($in['smtp_port'] ?? 465),
                    'secure' => ($in['smtp_secure'] ?? 'ssl') === 'tls' ? 'tls' : 'ssl', 'user' => trim((string)($in['smtp_user'] ?? ''))]],
                'sheets_url' => trim((string)($in['sheets_url'] ?? '')), 'sheets_secret' => trim((string)($in['sheets_secret'] ?? ''))];
            if (!filter_var($patch['mail']['to'], FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Вкажіть правильний email для заявок');
            }
            $patch['telegram'] = ['chat_id' => trim((string)($in['tg_chat_id'] ?? '')), 'send_files' => !empty($in['tg_send_files'])];
            if (($in['tg_token'] ?? '') !== '') {
                $tok = trim((string)$in['tg_token']);
                if (!preg_match('/^\d{5,}:[\w-]{30,}$/', $tok)) {
                    throw new InvalidArgumentException('Токен бота має вигляд 123456789:AA… — скопіюйте його з @BotFather повністю');
                }
                $patch['telegram']['token'] = $tok;
            }
            if (($in['smtp_pass'] ?? '') !== '') {
                $patch['mail']['smtp']['pass'] = (string)$in['smtp_pass'];
            }
            if ($patch['sheets_url'] !== '' && !preg_match('#^https://script\.google\.com/#', $patch['sheets_url'])) {
                throw new InvalidArgumentException('Адреса Google Sheets має починатися з https://script.google.com/');
            }
            save_config($patch);
            json_out(['ok' => true]);

        case 'test-mail':
            require __DIR__ . '/../app/mailer.php';
            $ok = send_mail(config()['mail']['to'], 'Тест пошти з сайту Zirkondan', '<p>Пошта налаштована правильно ✔</p>');
            json_out(['ok' => $ok, 'error' => $ok ? null : 'Лист не відправився. Перевірте SMTP-налаштування.']);

        case 'tg-chats':
            // Знаходить chat_id людей/груп, які написали боту (після /start).
            require_once __DIR__ . '/../app/telegram.php';
            $tok = trim((string)($in['token'] ?? '')) ?: config()['telegram']['token'];
            if ($tok === '') {
                throw new InvalidArgumentException('Спочатку вставте токен бота');
            }
            $me = tg_call($tok, 'getMe');
            if ($me === null) {
                throw new InvalidArgumentException('Немає зв’язку з Telegram: ' . (($GLOBALS['tg_last_error'] ?? '') ?: 'невідома помилка'));
            }
            if (!($me['ok'] ?? false)) {
                throw new InvalidArgumentException('Telegram не прийняв токен. Перевірте його в @BotFather.');
            }
            $up = tg_call($tok, 'getUpdates', ['limit' => 100, 'allowed_updates' => '["message","my_chat_member"]']);
            $chats = [];
            foreach (($up['result'] ?? []) as $u) {
                $c = $u['message']['chat'] ?? $u['my_chat_member']['chat'] ?? null;
                if ($c) {
                    $chats[(string)$c['id']] = ['id' => (string)$c['id'], 'title' => $c['title'] ?? trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')) ?: ($c['username'] ?? ''), 'type' => $c['type'] ?? ''];
                }
            }
            $saved = '';
            if ($chats && trim((string)config()['telegram']['chat_id']) === '') {
                // Перший запуск: одразу зберігаємо знайдені чати й токен, щоб не треба було нічого клікати.
                $saved = implode(', ', array_keys($chats));
                $patch = ['telegram' => ['chat_id' => $saved]];
                if (trim((string)($in['token'] ?? '')) !== '') {
                    $patch['telegram']['token'] = $tok;
                }
                save_config($patch);
            }
            json_out(['ok' => true, 'bot' => '@' . ($me['result']['username'] ?? ''), 'chats' => array_values($chats), 'saved' => $saved]);

        case 'test-tg':
            require_once __DIR__ . '/../app/telegram.php';
            $c = config();
            if (trim((string)$c['telegram']['token']) === '') {
                throw new InvalidArgumentException('Токен бота не збережено. Вставте його й натисніть «Зберегти налаштування».');
            }
            if (!tg_chats((string)$c['telegram']['chat_id'])) {
                throw new InvalidArgumentException('Не вказано chat_id. Натисніть «Знайти chat_id» (перед цим — Start у боті).');
            }
            $ok = tg_send_lead($c['telegram'], ['intent' => 'Тест', 'name' => 'Перевірка зв’язку', 'phone' => '+380 00 000 00 00', 'message' => 'Якщо ви це бачите — заявки з сайту приходитимуть сюди ✔', 'date' => date('Y-m-d H:i')], []);
            json_out(['ok' => $ok, 'error' => $ok ? null : 'Telegram відхилив повідомлення: ' . (($GLOBALS['tg_last_desc'] ?? '') ?: ($GLOBALS['tg_last_error'] ?? '') ?: 'перевірте chat_id і чи натиснули Start у боті')]);

        case 'password':
            $cur = (string)($in['current'] ?? '');
            $new = (string)($in['new'] ?? '');
            if (!password_verify($cur, config()['admin']['password_hash'])) {
                throw new InvalidArgumentException('Поточний пароль неправильний');
            }
            if (mb_strlen($new) < 10) {
                throw new InvalidArgumentException('Новий пароль — щонайменше 10 символів');
            }
            save_config(['admin' => ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]]);
            json_out(['ok' => true]);

        case 'leads':
            $rows = [];
            if (is_file(DATA_DIR . '/leads.csv') && ($fh = fopen(DATA_DIR . '/leads.csv', 'rb'))) {
                $head = null;
                while (($r = fgetcsv($fh, 0, ';', '"', '')) !== false) {
                    if ($head === null) {
                        $head = array_map(static fn($h) => preg_replace('/^\xEF\xBB\xBF/', '', $h), $r);
                        continue;
                    }
                    $rows[] = array_combine($head, array_pad($r, count($head), ''));
                }
                fclose($fh);
            }
            json_out(['ok' => true, 'leads' => array_slice(array_reverse($rows), 0, 300)]);

        case 'backups':
            $files = glob(DATA_DIR . '/backups/content-*.json') ?: [];
            rsort($files);
            json_out(['ok' => true, 'backups' => array_map('basename', array_slice($files, 0, 30))]);

        case 'restore':
            $name = basename((string)($in['name'] ?? ''));
            $file = DATA_DIR . '/backups/' . $name;
            if (!preg_match('/^content-\d{8}-\d{6}\.json$/', $name) || !is_file($file)) {
                throw new InvalidArgumentException('Копію не знайдено');
            }
            $data = json_decode((string)file_get_contents($file), true);
            if (!is_array($data)) {
                throw new InvalidArgumentException('Копія пошкоджена');
            }
            save_content($data);
            json_out(['ok' => true]);

        case 'logout':
            admin_logout();
            json_out(['ok' => true]);
    }
    json_out(['ok' => false, 'error' => 'Невідома дія'], 404);
} catch (InvalidArgumentException $ex) {
    json_out(['ok' => false, 'error' => $ex->getMessage()], 422);
} catch (Throwable $ex) {
    error_log('Admin API: ' . $ex->getMessage());
    json_out(['ok' => false, 'error' => 'Помилка сервера: ' . $ex->getMessage()], 500);
}

function upload_limit_mb(): int
{
    $toMb = static function (string $v): int {
        $n = (int)$v;
        return match (strtoupper(substr(trim($v), -1))) { 'G' => $n * 1024, 'M' => $n, 'K' => max(1, intdiv($n, 1024)), default => max(1, intdiv($n, 1048576)) };
    };
    return min($toMb((string)ini_get('upload_max_filesize')), $toMb((string)ini_get('post_max_size')));
}

/** Завантаження фото (→ WebP у кількох розмірах) або відео. */
function handle_media_upload(?array $f, string $kind, array $sizes): array
{
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $code = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        throw new InvalidArgumentException($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE
            ? 'Файл більший за ліміт хостингу (' . upload_limit_mb() . ' МБ)' : 'Файл не завантажився');
    }
    $dirRel = 'uploads/media/' . date('Y-m');
    if (!is_dir(PUBLIC_DIR . '/' . $dirRel)) {
        mkdir(PUBLIC_DIR . '/' . $dirRel, 0775, true);
    }
    $slug = date('d-His') . '-' . bin2hex(random_bytes(3));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';

    if ($kind === 'video') {
        $ext = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'][$mime] ?? null;
        if (!$ext) {
            throw new InvalidArgumentException('Потрібне відео MP4 або WebM');
        }
        $rel = $dirRel . '/video-' . $slug . '.' . $ext;
        move_uploaded_file($f['tmp_name'], PUBLIC_DIR . '/' . $rel) || throw new RuntimeException('Не вдалося зберегти відео');
        return ['src' => $rel];
    }

    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
        throw new InvalidArgumentException('Потрібне фото JPG, PNG або WebP');
    }
    [$w, $h] = $info;
    $canWebp = function_exists('imagewebp') && function_exists('imagecreatefromstring');
    if (!$canWebp) { // без GD зберігаємо як є
        $ext = image_type_to_extension($info[2], false);
        $rel = $dirRel . '/img-' . $slug . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        move_uploaded_file($f['tmp_name'], PUBLIC_DIR . '/' . $rel) || throw new RuntimeException('Не вдалося зберегти фото');
        return ['src' => $rel, 'w' => $w, 'h' => $h, 'v' => [], 'alt' => ''];
    }
    $src = imagecreatefromstring((string)file_get_contents($f['tmp_name']));
    if (!$src) {
        throw new InvalidArgumentException('Не вдалося прочитати фото');
    }
    // Поворот за EXIF (фото з телефона).
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (int)(@exif_read_data($f['tmp_name'])['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot) {
            $src = imagerotate($src, $rot, 0);
            [$w, $h] = [imagesx($src), imagesy($src)];
        }
    }
    $base = $dirRel . '/img-' . $slug;
    $sizes = array_values(array_unique(array_map('intval', $sizes ?: [1080])));
    sort($sizes);
    $alpha = $info[2] === IMAGETYPE_PNG || $info[2] === IMAGETYPE_WEBP;
    foreach ($sizes as $tw) {
        $nw = min($tw, $w);
        $nh = (int)round($h * $nw / $w);
        $dst = imagecreatetruecolor($nw, $nh);
        if ($alpha) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagewebp($dst, PUBLIC_DIR . '/' . $base . '-' . $tw . '.webp', $alpha ? 90 : 80);
    }
    return ['src' => $base, 'w' => $w, 'h' => $h, 'v' => $sizes, 'alt' => ''];
}
