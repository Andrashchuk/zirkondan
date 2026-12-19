<?php
/**
 * Сповіщення про заявки в Telegram через бота (Bot API).
 * Токен бота й chat_id задаються в адмінці → «Налаштування» → «Telegram».
 */
declare(strict_types=1);

/** Виклик методу Bot API. Повертає розібрану відповідь або null. */
function tg_call(string $token, string $method, array $params = [], bool $multipart = false): ?array
{
    if ($token === '' || !function_exists('curl_init')) {
        return null;
    }
    $ch = curl_init('https://api.telegram.org/bot' . $token . '/' . $method);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $multipart ? $params : http_build_query($params),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => $multipart ? 60 : 10,
    ]);
    $res = curl_exec($ch);
    $GLOBALS['tg_last_error'] = $res === false ? curl_error($ch) : '';
    $json = is_string($res) ? json_decode($res, true) : null;
    return is_array($json) ? $json : null;
}

/** Список chat_id через кому/пробіл → масив. */
function tg_chats(string $raw): array
{
    return array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $raw) ?: []), static fn($c) => preg_match('/^-?\d+$|^@\w+$/', $c)));
}

function tg_esc(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Надсилає заявку в усі вказані чати: текст + файли документами (до 49 МБ кожен — ліміт Bot API).
 * $files: [['name'=>..., 'url'=>..., 'size'=>..., 'path'=>абсолютний шлях]]
 */
function tg_send_lead(array $tg, array $lead, array $files): bool
{
    $token = trim((string)($tg['token'] ?? ''));
    $chats = tg_chats((string)($tg['chat_id'] ?? ''));
    if ($token === '' || !$chats) {
        return false;
    }
    $lines = ['<b>🦷 Нова заявка — ' . tg_esc($lead['intent']) . '</b>', ''];
    $lines[] = '<b>Ім’я:</b> ' . tg_esc($lead['name']);
    $lines[] = '<b>Телефон:</b> ' . tg_esc($lead['phone']);
    if ($lead['message'] !== '') {
        $lines[] = '<b>Коментар:</b> ' . tg_esc(mb_substr($lead['message'], 0, 3000));
    }
    if ($files) {
        $lines[] = '';
        $lines[] = '<b>Файли (' . count($files) . '):</b>';
        foreach ($files as $f) {
            $lines[] = '• <a href="' . tg_esc($f['url']) . '">' . tg_esc($f['name']) . '</a> · ' . round($f['size'] / 1048576, 1) . ' МБ';
        }
    }
    $lines[] = '';
    $lines[] = '<i>' . tg_esc($lead['date']) . '</i>';
    $text = implode("\n", $lines);

    $ok = false;
    foreach ($chats as $chat) {
        $r = tg_call($token, 'sendMessage', ['chat_id' => $chat, 'text' => $text, 'parse_mode' => 'HTML', 'disable_web_page_preview' => 'true']);
        if (!($r['ok'] ?? false)) {
            $GLOBALS['tg_last_desc'] = (string)($r['description'] ?? '');
            error_log('Telegram error: ' . ($r['description'] ?? ('no response ' . ($GLOBALS['tg_last_error'] ?? ''))));
            continue;
        }
        $ok = true;
        $mid = $r['result']['message_id'] ?? null;
        foreach ($files as $f) {
            if (!empty($tg['send_files']) && is_file($f['path']) && $f['size'] <= 49 * 1048576) {
                tg_call($token, 'sendDocument', [
                    'chat_id' => $chat,
                    'document' => new CURLFile($f['path'], 'application/octet-stream', $f['name']),
                    'reply_to_message_id' => $mid,
                ], true);
            }
        }
    }
    return $ok;
}
