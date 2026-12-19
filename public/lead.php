<?php
/**
 * Обробка заявки: перевірка → файли → лист на email → рядок у Google Sheets → копія в app/data/leads.csv.
 */
declare(strict_types=1);
require __DIR__ . '/app/lib.php';
require __DIR__ . '/app/mailer.php';

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$fail = static function (string $msg, int $code = 400) use ($wantsJson): never {
    if ($wantsJson) {
        json_out(['ok' => false, 'error' => $msg], $code);
    }
    http_response_code($code);
    echo '<!doctype html><meta charset="utf-8"><p>' . e($msg) . '</p><p><a href="./#order">Повернутися</a></p>';
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $fail('Метод не підтримується', 405);
}
// Порожній POST при перевищенні post_max_size.
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $fail('Файли завеликі. Зменшіть розмір або надішліть їх на email.', 413);
}

// Захист від ботів: приховане поле + мінімальний час заповнення + ліміт запитів.
if (trim((string)($_POST['website'] ?? '')) !== '') {
    json_out(['ok' => true]); // боту відповідаємо «успіхом»
}
$ts = (int)($_POST['ts'] ?? 0);
if ($ts && time() - $ts < 3) {
    $fail('Занадто швидко. Спробуйте ще раз.');
}
if (rate_limited('lead', 6, 600)) {
    $fail('Забагато заявок поспіль. Спробуйте за кілька хвилин або зателефонуйте нам.', 429);
}

$clean = static fn($v, int $max) => mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$v)), 0, $max);
$name    = $clean($_POST['name'] ?? '', 120);
$phone   = $clean($_POST['phone'] ?? '', 40);
$message = $clean($_POST['message'] ?? '', 2000);
$intent  = ($_POST['intent'] ?? '') === 'price' ? 'Отримати прайс' : 'Надіслати кейс';

if ($name === '') {
    $fail('Вкажіть, як до вас звертатися');
}
if (strlen(preg_replace('/\D/', '', $phone)) < 9) {
    $fail('Вкажіть коректний телефон');
}

// Файли
$cfg   = config();
$up    = $cfg['upload'];
$saved = [];
if (!empty($_FILES['files']['name']) && is_array($_FILES['files']['name'])) {
    $count = 0;
    $total = 0;
    $dirRel = 'uploads/leads/' . date('Y-m') . '/' . date('d-His') . '-' . bin2hex(random_bytes(6));
    foreach ($_FILES['files']['name'] as $i => $orig) {
        $err = $_FILES['files']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($err !== UPLOAD_ERR_OK) {
            $fail('Не вдалося завантажити файл «' . $orig . '». Спробуйте менший файл.');
        }
        if (++$count > (int)$up['max_files']) {
            $fail('Можна прикріпити до ' . (int)$up['max_files'] . ' файлів.');
        }
        $size = (int)$_FILES['files']['size'][$i];
        $total += $size;
        if ($total > (int)$up['max_mb'] * 1024 * 1024) {
            $fail('Загальний розмір файлів — до ' . (int)$up['max_mb'] . ' МБ.');
        }
        $ext = strtolower(pathinfo((string)$orig, PATHINFO_EXTENSION));
        if (!in_array($ext, $up['ext'], true)) {
            $fail('Формат «.' . $ext . '» не підтримується. Можна: ' . implode(', ', $up['ext']) . '.');
        }
        $base = preg_replace('/[^\p{L}\p{N}._-]+/u', '-', pathinfo((string)$orig, PATHINFO_FILENAME));
        $base = trim(mb_substr((string)$base, 0, 60), '-.') ?: 'file';
        if (!is_dir(PUBLIC_DIR . '/' . $dirRel)) {
            mkdir(PUBLIC_DIR . '/' . $dirRel, 0775, true);
        }
        $rel = $dirRel . '/' . $base . '.' . $ext;
        if (!move_uploaded_file($_FILES['files']['tmp_name'][$i], PUBLIC_DIR . '/' . $rel)) {
            $fail('Не вдалося зберегти файл. Спробуйте ще раз.', 500);
        }
        $saved[] = ['name' => (string)$orig, 'url' => base_url() . '/' . str_replace('%2F', '/', rawurlencode($rel)), 'size' => $size, 'path' => PUBLIC_DIR . '/' . $rel];
    }
}

$now  = date('Y-m-d H:i:s');
$lead = [
    'date'    => $now,
    'intent'  => $intent,
    'name'    => $name,
    'phone'   => $phone,
    'message' => $message,
    'files'   => implode("\n", array_column($saved, 'url')),
    'page'    => base_url() . '/',
    'ip'      => client_ip(),
];

// 1) Копія на сервері (CSV) — заявка не загубиться, навіть якщо пошта чи таблиця недоступні.
$csv = DATA_DIR . '/leads.csv';
$isNew = !is_file($csv);
if ($fh = fopen($csv, 'ab')) {
    flock($fh, LOCK_EX);
    if ($isNew) {
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, array_keys($lead), ';', '"', '');
    }
    fputcsv($fh, array_values($lead), ';', '"', '');
    flock($fh, LOCK_UN);
    fclose($fh);
}

// 2) Лист
$rows = '';
foreach (['Тип' => $intent, 'Ім’я' => $name, 'Телефон' => $phone, 'Коментар' => $message] as $k => $v) {
    if ($v !== '') {
        $rows .= '<tr><td style="padding:6px 16px 6px 0;color:#777">' . e($k) . '</td><td style="padding:6px 0">' . nl2br(e($v)) . '</td></tr>';
    }
}
$filesHtml = '';
foreach ($saved as $f) {
    $filesHtml .= '<li><a href="' . e($f['url']) . '">' . e($f['name']) . '</a> (' . round($f['size'] / 1048576, 1) . ' МБ)</li>';
}
$html = '<div style="font:15px/1.5 Arial,sans-serif;color:#111">'
    . '<h2 style="margin:0 0 12px">Нова заявка з сайту Zirkondan</h2>'
    . '<table style="border-collapse:collapse">' . $rows . '</table>'
    . ($filesHtml ? '<p style="margin:16px 0 6px"><b>Файли:</b></p><ul>' . $filesHtml . '</ul>' : '')
    . '<p style="margin-top:16px"><a href="' . e(tel_href($phone)) . '">Подзвонити ' . e($phone) . '</a></p>'
    . '<p style="color:#888;font-size:12px">' . e($now) . ' · ' . e(base_url()) . '</p></div>';
$mailOk = send_mail($cfg['mail']['to'], 'Заявка: ' . $intent . ' — ' . $name, $html);

// 3) Telegram-бот
$tgOk = null;
if (!empty($cfg['telegram']['token']) && !empty($cfg['telegram']['chat_id'])) {
    require_once __DIR__ . '/app/telegram.php';
    $tgOk = tg_send_lead($cfg['telegram'], $lead, $saved);
}

// 4) Google Sheets (Apps Script)
$sheetOk = null;
if (!empty($cfg['sheets_url'])) {
    $payload = json_encode($lead + ['secret' => $cfg['sheets_secret']], JSON_UNESCAPED_UNICODE);
    $ch = curl_init($cfg['sheets_url']);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $res = curl_exec($ch);
    $sheetOk = $res !== false && curl_getinfo($ch, CURLINFO_HTTP_CODE) < 400;
    if (!$sheetOk) {
        error_log('Sheets error: ' . (is_string($res) ? substr($res, 0, 300) : 'curl failed'));
    }
}

if (!$mailOk) {
    error_log('Lead mail failed for ' . $now);
}

if ($wantsJson) {
    json_out(['ok' => true]);
}
header('Location: ./?sent=1#order', true, 303);
