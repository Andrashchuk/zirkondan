<?php
/**
 * Zirkondan — спільні функції для сайту, адмінки й форми заявок.
 */
declare(strict_types=1);

const APP_DIR      = __DIR__;
const DATA_DIR     = __DIR__ . '/data';
const CONTENT_FILE = DATA_DIR . '/content.json';
const PUBLIC_DIR   = __DIR__ . '/..';

// Попередження PHP не повинні потрапляти у відповідь (ламають JSON і верстку) — лише в лог.
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

/** Налаштування (пошта, Google Sheets, пароль адмінки). */
function config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $defaults = require APP_DIR . '/config.default.php';
        $local    = is_file(DATA_DIR . '/config.php') ? require DATA_DIR . '/config.php' : [];
        $cfg = array_replace_recursive($defaults, is_array($local) ? $local : []);
    }
    return $cfg;
}

function save_config(array $patch): void
{
    $current = is_file(DATA_DIR . '/config.php') ? require DATA_DIR . '/config.php' : [];
    $next = array_replace_recursive(is_array($current) ? $current : [], $patch);
    write_atomic(DATA_DIR . '/config.php', "<?php\nreturn " . var_export($next, true) . ";\n");
}

function load_content(): array
{
    $raw = @file_get_contents(CONTENT_FILE);
    $data = $raw ? json_decode($raw, true) : null;
    return is_array($data) ? $data : ['site' => [], 'blocks' => []];
}

function save_content(array $content): void
{
    $dir = DATA_DIR . '/backups';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    if (is_file(CONTENT_FILE)) {
        copy(CONTENT_FILE, $dir . '/content-' . date('Ymd-His') . '.json');
        // Зберігаємо лише 30 останніх копій.
        $files = glob($dir . '/content-*.json') ?: [];
        sort($files);
        foreach (array_slice($files, 0, max(0, count($files) - 30)) as $old) {
            @unlink($old);
        }
    }
    write_atomic(CONTENT_FILE, json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
}

function write_atomic(string $file, string $data): void
{
    $tmp = $file . '.tmp-' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, $data, LOCK_EX) === false || !rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('Не вдалося записати ' . basename($file));
    }
}

/** HTML-екранування. */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Текст із переносами рядків у <br>. */
function nl($v): string
{
    return nl2br(e($v), false);
}

/** Заголовок: прийменники не висять у кінці рядка, слова з дефісом (All-on-4, будь-якої) не розриваються. */
function heading($v): string
{
    $t = e($v);
    $t = preg_replace('/(?<![\p{L}\p{N}])(з|із|зі|в|у|о|і|й|та|до|на|по|за|від|для|без|не|як) +(?=\S)/iu', "$1\u{00A0}", $t) ?? $t;
    return nowrap($t);
}

/** Слова з дефісом не розриваються (очікує вже екранований текст). */
function nowrap(string $t): string
{
    return preg_replace('/[\p{L}\p{N}]+(?:-[\p{L}\p{N}\/]+)+[,.:;!?]?/u', '<span class="nw">$0</span>', $t) ?? $t;
}

/** Підпис «a · b · c»: крапка-роздільник не переноситься на початок рядка. */
function tags($v): string
{
    return nowrap(str_replace(' · ', "\u{00A0}· ", e($v)));
}

/** Рядок «a, b, c» або багаторядковий текст → масив. */
function split_list($v, string $sep = ','): array
{
    if (is_array($v)) {
        return $v;
    }
    $parts = $sep === "\n" ? preg_split('/\R/u', (string)$v) : explode($sep, (string)$v);
    return array_values(array_filter(array_map('trim', $parts), 'strlen'));
}

/** Шлях до статичного файла з версією для довгого кешу. */
function asset(string $path): string
{
    $file = PUBLIC_DIR . '/' . ltrim($path, '/');
    $v = is_file($file) ? substr(base_convert((string)filemtime($file), 10, 36), -6) : '0';
    return e($path) . '?v=' . $v;
}

/** Українська форма числівника: 1 позиція, 2 позиції, 5 позицій. */
function plural(int $n, string $one, string $few, string $many): string
{
    $d = $n % 10;
    $h = $n % 100;
    return $d === 1 && $h !== 11 ? $one : ($d >= 2 && $d <= 4 && ($h < 12 || $h > 14) ? $few : $many);
}

/** Номери з налаштувань: [[номер, чий], ...]. Перший — головний. */
function phones(array $site): array
{
    $out = [];
    foreach (['phone', 'phone2', 'phone3'] as $k) {
        if (!empty($site[$k])) $out[] = [$site[$k], $site[$k . 'Label'] ?? ''];
    }
    return $out;
}

function tel_href(string $phone): string
{
    return 'tel:' . preg_replace('/[^\d+]/', '', $phone);
}

/**
 * Зображення з набором розмірів (WebP). $img = ['src' => 'assets/img/x', 'w', 'h', 'v' => [480, 1080], 'alt']
 * Якщо 'v' порожній — 'src' це шлях до готового файла.
 */
function img_srcset(array $img): array
{
    $variants = $img['v'] ?? [];
    if (!$variants) {
        return [$img['src'] ?? '', ''];
    }
    sort($variants);
    $set = [];
    foreach ($variants as $w) {
        $set[] = $img['src'] . '-' . $w . '.webp ' . min($w, (int)($img['w'] ?? $w)) . 'w';
    }
    return [$img['src'] . '-' . end($variants) . '.webp', implode(', ', $set)];
}

function img(?array $img, string $sizes = '100vw', array $attrs = []): string
{
    if (!$img || empty($img['src'])) {
        return '';
    }
    [$src, $srcset] = img_srcset($img);
    $a = [
        'src'      => $src,
        'srcset'   => $srcset ?: null,
        'sizes'    => $srcset ? $sizes : null,
        'width'    => $img['w'] ?? null,
        'height'   => $img['h'] ?? null,
        'alt'      => $img['alt'] ?? '',
        'loading'  => 'lazy',
        'decoding' => 'async',
    ];
    $a = array_merge($a, $attrs);
    $html = '<img';
    foreach ($a as $k => $v) {
        if ($v === null || $v === false) {
            continue;
        }
        $html .= ' ' . $k . '="' . e($v) . '"';
    }
    return $html . '>';
}

/** Іконка зі спрайту. */
function icon(string $name, string $class = 'i'): string
{
    return '<svg class="' . e($class) . '" aria-hidden="true"><use href="#i-' . e($name) . '"></use></svg>';
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function base_url(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https' : 'http') . '://' . $host;
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Простий ліміт запитів по IP (файловий). Повертає true, якщо ліміт перевищено. */
function rate_limited(string $bucket, int $max, int $seconds): bool
{
    $dir = DATA_DIR . '/ratelimit';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $file = $dir . '/' . $bucket . '-' . md5(client_ip()) . '.json';
    $now = time();
    $hits = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
    $hits = array_values(array_filter($hits, static fn($t) => $t > $now - $seconds));
    if (count($hits) >= $max) {
        return true;
    }
    $hits[] = $now;
    file_put_contents($file, json_encode($hits), LOCK_EX);
    return false;
}

function rate_reset(string $bucket): void
{
    @unlink(DATA_DIR . '/ratelimit/' . $bucket . '-' . md5(client_ip()) . '.json');
}

/** Простий текст → HTML: «## Заголовок», «- пункт списку», порожній рядок = новий абзац. */
function rich_text(string $src): string
{
    $html = '';
    foreach (preg_split('/\R{2,}/u', trim($src)) ?: [] as $part) {
        $lines = preg_split('/\R/u', trim($part)) ?: [];
        if (str_starts_with($lines[0], '## ')) {
            $html .= '<h2>' . e(substr(array_shift($lines), 3)) . '</h2>';
        }
        $list = array_filter($lines, static fn($l) => str_starts_with($l, '- '));
        if ($lines && count($list) === count($lines)) {
            $html .= '<ul>' . implode('', array_map(static fn($l) => '<li>' . e(substr($l, 2)) . '</li>', $lines)) . '</ul>';
        } elseif ($lines) {
            $html .= '<p>' . implode('<br>', array_map('e', $lines)) . '</p>';
        }
    }
    return $html;
}

/** Месенджери, заповнені в адмінці (порожні поля не показуються). */
function messengers(array $site): array
{
    $out = [];
    $tg = ltrim(trim((string)($site['telegram'] ?? '')), '@');
    if (preg_match('/^\w{4,}$/', $tg)) {
        $out[] = ['name' => 'Telegram', 'href' => 'https://t.me/' . $tg, 'blank' => true];
    }
    $vb = preg_replace('/\D/', '', (string)($site['viber'] ?? ''));
    if (strlen($vb) >= 10) {
        $out[] = ['name' => 'Viber', 'href' => 'viber://chat?number=%2B' . $vb, 'blank' => false];
    }
    return $out;
}
