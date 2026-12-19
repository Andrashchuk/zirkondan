<?php
/**
 * Налаштування за замовчуванням. НЕ редагуйте цей файл:
 * зміни зберігаються в app/data/config.php (через адмінку → «Налаштування»).
 */
return [
    // Куди приходять заявки.
    'mail' => [
        'to'        => 'zirkondan.stl@gmail.com',
        'from'      => '',            // напр. noreply@ваш-домен.ua (порожньо = noreply@домен сайту)
        'from_name' => 'Сайт Zirkondan',
        // SMTP (рекомендовано на хостингу, щоб листи не йшли в спам). Порожній host = PHP mail().
        'smtp' => [
            'host'   => '',           // напр. smtp.gmail.com
            'port'   => 465,          // 465 (SSL) або 587 (STARTTLS)
            'secure' => 'ssl',        // ssl | tls
            'user'   => '',
            'pass'   => '',           // для Gmail — пароль застосунку
        ],
    ],
    // URL веб-застосунку Google Apps Script (див. google-sheets/README.md). Порожньо = не надсилати.
    'sheets_url'    => '',
    'sheets_secret' => '',
    // Telegram-бот: токен від @BotFather і chat_id (кілька — через кому). Порожньо = не надсилати.
    'telegram' => [
        'token'      => '',
        'chat_id'    => '',
        'send_files' => true,   // надсилати файли заявки документами (до 49 МБ)
    ],
    // Файли до заявки.
    'upload' => [
        'max_files' => 5,
        'max_mb'    => 50,
        'ext'       => ['stl', 'ply', 'obj', 'zip', 'pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic'],
    ],
    // Адмінка: хеш пароля задається при першому вході.
    'admin' => [
        'password_hash' => '',
    ],
];
