<?php
/**
 * Опис полів для адмінки: які блоки є і що в них можна редагувати.
 * Типи полів: text, textarea, image, video, icon, cats, list (з полями fields).
 */
declare(strict_types=1);

const ICONS = ['clock', 'calendar', 'tooth', 'building', 'headset', 'chat', 'shield', 'monitor', 'truck', 'layers', 'wallet', 'check', 'cube', 'scan', 'file', 'pin', 'mail', 'phone'];

function block_schemas(): array
{
    $img = static fn(string $label, array $sizes = [480, 1080]) => ['type' => 'image', 'label' => $label, 'sizes' => $sizes];
    return [
        'hero' => ['title' => 'Перший екран', 'fields' => [
            'eyebrow'       => ['type' => 'text', 'label' => 'Надзаголовок (десктоп)'],
            'eyebrowMobile' => ['type' => 'text', 'label' => 'Надзаголовок (телефон)'],
            'title'         => ['type' => 'text', 'label' => 'Заголовок'],
            'titleAccent'   => ['type' => 'text', 'label' => 'Виділена частина заголовка'],
            'lead'          => ['type' => 'textarea', 'label' => 'Підзаголовок'],
            'leadMore'      => ['type' => 'textarea', 'label' => 'Продовження підзаголовка (лише десктоп)'],
            'spec'          => ['type' => 'text', 'label' => 'Спеціалізації (лише телефон)'],
            'offer'         => ['type' => 'text', 'label' => 'Пропозиція: число'],
            'offerText'     => ['type' => 'text', 'label' => 'Пропозиція: текст'],
            'offerMore'     => ['type' => 'text', 'label' => 'Пропозиція: доповнення (десктоп)'],
            'video'         => ['type' => 'video', 'label' => 'Фонове відео (MP4, до 15 с, без звуку)'],
            'poster'        => $img('Кадр-заставка відео', [768, 1280]),
            'reelTitle'     => ['type' => 'text', 'label' => 'Картка справа: підпис'],
            'reelText'      => ['type' => 'text', 'label' => 'Картка справа: текст'],
            'reelImage'     => $img('Картка справа: фото', [480]),
            'stats'         => ['type' => 'list', 'label' => 'Цифри', 'item' => 'Показник', 'fields' => [
                'icon'  => ['type' => 'icon', 'label' => 'Іконка'],
                'label' => ['type' => 'text', 'label' => 'Підпис (десктоп)'],
                'value' => ['type' => 'text', 'label' => 'Значення (десктоп)'],
                'big'   => ['type' => 'text', 'label' => 'Велике число (телефон)'],
                'small' => ['type' => 'text', 'label' => 'Пояснення (телефон)'],
            ]],
        ]],
        'services' => ['title' => 'Послуги', 'fields' => [
            'title' => ['type' => 'text', 'label' => 'Заголовок'],
            'text'  => ['type' => 'textarea', 'label' => 'Опис'],
            'items' => ['type' => 'list', 'label' => 'Картки послуг', 'item' => 'Послуга', 'fields' => [
                'image' => $img('Фото', [480, 800]),
                'title' => ['type' => 'text', 'label' => 'Назва'],
                'text'  => ['type' => 'textarea', 'label' => 'Короткий опис'],
                'tags'  => ['type' => 'text', 'label' => 'Теги'],
                'more'  => ['type' => 'textarea', 'label' => 'Детальніше (розгортається)'],
                'cta'   => ['type' => 'text', 'label' => 'Текст посилання'],
                'href'  => ['type' => 'text', 'label' => 'Посилання (#order, #cases…)'],
            ]],
            'matTitle'  => ['type' => 'text', 'label' => 'Матеріали: заголовок'],
            'matSub'    => ['type' => 'text', 'label' => 'Матеріали: підзаголовок'],
            'materials' => ['type' => 'list', 'label' => 'Матеріали', 'item' => 'Конструкція', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Конструкція'],
                'list'  => ['type' => 'text', 'label' => 'Матеріали через кому'],
            ]],
            'groupsTitle' => ['type' => 'text', 'label' => 'Перелік конструкцій: заголовок'],
            'groups'     => ['type' => 'list', 'label' => 'Перелік конструкцій', 'item' => 'Група', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Назва групи'],
                'list'  => ['type' => 'textarea', 'label' => 'Що входить (через кому)'],
            ]],
            'extraTitle' => ['type' => 'text', 'label' => 'Додаткові конструкції: заголовок'],
            'extra'      => ['type' => 'textarea', 'label' => 'Додаткові конструкції (через кому)'],
            'matCta'     => ['type' => 'text', 'label' => 'Кнопка в матеріалах'],
            'techEyebrow' => ['type' => 'text', 'label' => 'Для техніків: надпис'],
            'techText'   => ['type' => 'textarea', 'label' => 'Для техніків: текст'],
            'techCta'    => ['type' => 'text', 'label' => 'Для техніків: кнопка'],
        ]],
        'works' => ['title' => 'Наші роботи', 'fields' => [
            'title'  => ['type' => 'text', 'label' => 'Заголовок'],
            'text'   => ['type' => 'textarea', 'label' => 'Опис'],
            'igText' => ['type' => 'text', 'label' => 'Текст посилання на Instagram'],
            'filters' => ['type' => 'list', 'label' => 'Фільтри', 'item' => 'Фільтр', 'fields' => [
                'key'   => ['type' => 'text', 'label' => 'Код (латиницею, all — «усі»)'],
                'label' => ['type' => 'text', 'label' => 'Назва'],
            ]],
            'items' => ['type' => 'list', 'label' => 'Фото робіт', 'item' => 'Робота', 'fields' => [
                'image' => $img('Фото (вертикальне 4:5 найкраще)', [480, 1080]),
                'title' => ['type' => 'text', 'label' => 'Підпис'],
                'tags'  => ['type' => 'text', 'label' => 'Матеріали (під підписом)'],
                'cats'  => ['type' => 'cats', 'label' => 'Фільтри, у яких показувати'],
                'pos'   => ['type' => 'text', 'label' => 'Фокус кадру (напр. 50% 40%)'],
            ]],
        ]],
        'why' => ['title' => 'Переваги', 'fields' => [
            'title' => ['type' => 'text', 'label' => 'Заголовок'],
            'text'  => ['type' => 'textarea', 'label' => 'Опис'],
            'items' => ['type' => 'list', 'label' => 'Переваги', 'item' => 'Перевага', 'fields' => [
                'icon'  => ['type' => 'icon', 'label' => 'Іконка'],
                'title' => ['type' => 'text', 'label' => 'Назва'],
                'text'  => ['type' => 'textarea', 'label' => 'Текст'],
            ]],
        ]],
        'allon' => ['title' => 'All-on-4/5/6', 'fields' => [
            'title' => ['type' => 'text', 'label' => 'Заголовок'],
            'text'  => ['type' => 'textarea', 'label' => 'Опис'],
            'variants' => ['type' => 'list', 'label' => 'Варіанти (all4 / all5 / all6)', 'item' => 'Варіант', 'fixed' => true, 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Назва'],
                'count' => ['type' => 'text', 'label' => 'Кількість імплантів'],
                'text'  => ['type' => 'textarea', 'label' => 'Опис'],
                'note'  => ['type' => 'textarea', 'label' => 'Підпис під схемою'],
            ]],
            'schemeNote'    => ['type' => 'text', 'label' => 'Примітка до схеми'],
            'examplesTitle' => ['type' => 'text', 'label' => 'Приклади: заголовок'],
            'examples'      => ['type' => 'textarea', 'label' => 'Приклади (кожен з нового рядка)'],
            'cta'           => ['type' => 'text', 'label' => 'Кнопка'],
            'ctaNote'       => ['type' => 'text', 'label' => 'Текст біля кнопки'],
        ]],
        'cycle' => ['title' => 'Як працюємо (цикл)', 'fields' => [
            'title' => ['type' => 'text', 'label' => 'Заголовок'],
            'text'  => ['type' => 'textarea', 'label' => 'Опис'],
            'steps' => ['type' => 'list', 'label' => 'Кроки', 'item' => 'Крок', 'fields' => [
                'image' => $img('Фото', [480, 800]),
                'title' => ['type' => 'text', 'label' => 'Назва'],
                'text'  => ['type' => 'textarea', 'label' => 'Текст'],
                'pos'   => ['type' => 'text', 'label' => 'Фокус кадру (напр. 50% 40%)'],
            ]],
            'facts' => ['type' => 'list', 'label' => 'Умови під кроками', 'item' => 'Умова', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Назва'],
                'text'  => ['type' => 'textarea', 'label' => 'Текст'],
            ]],
        ]],
        'discount' => ['title' => 'Знижка', 'fields' => [
            'big'  => ['type' => 'text', 'label' => 'Велике число'],
            'text' => ['type' => 'textarea', 'label' => 'Текст'],
        ]],
        'reviews' => ['title' => 'Відгуки', 'fields' => [
            'title' => ['type' => 'text', 'label' => 'Заголовок'],
            'text'  => ['type' => 'textarea', 'label' => 'Опис'],
            'rating'     => ['type' => 'text', 'label' => 'Рейтинг (напр. 4,8; порожньо — не показувати)'],
            'ratingNote' => ['type' => 'text', 'label' => 'Підпис до рейтингу'],
            'items' => ['type' => 'list', 'label' => 'Відгуки', 'item' => 'Відгук', 'fields' => [
                'text'   => ['type' => 'textarea', 'label' => 'Текст відгуку'],
                'author' => ['type' => 'text', 'label' => 'Автор (ім’я, клініка, місто)'],
                'label'  => ['type' => 'text', 'label' => 'Звідки відгук'],
                'stars'  => ['type' => 'text', 'label' => 'Зірок (1–5; порожньо — не показувати)'],
            ]],
            'url'     => ['type' => 'text', 'label' => 'Посилання на всі відгуки'],
            'urlText' => ['type' => 'text', 'label' => 'Текст посилання'],
        ]],
        'esco' => ['title' => 'Сканер ESCO', 'fields' => [
            'image' => $img('Фото', [640, 1100]),
            'title' => ['type' => 'text', 'label' => 'Заголовок'],
            'text'  => ['type' => 'textarea', 'label' => 'Текст'],
            'text2' => ['type' => 'textarea', 'label' => 'Текст 2'],
            'cta'   => ['type' => 'text', 'label' => 'Кнопка'],
            'protoTitle'   => ['type' => 'text', 'label' => 'Схема: заголовок'],
            'protoText'    => ['type' => 'text', 'label' => 'Схема: опис'],
            'classicTitle' => ['type' => 'text', 'label' => 'Класичний протокол: назва'],
            'classicSteps' => ['type' => 'text', 'label' => 'Класичний протокол: етапи через кому'],
            'digitalTitle' => ['type' => 'text', 'label' => 'Цифровий протокол: назва'],
            'digitalFrom'  => ['type' => 'text', 'label' => 'Цифровий: етап 1'],
            'digitalTo'    => ['type' => 'text', 'label' => 'Цифровий: етап 2'],
            'digitalArrow' => ['type' => 'text', 'label' => 'Цифровий: підпис стрілки'],
        ]],
        'faq' => ['title' => 'Питання', 'fields' => [
            'title'      => ['type' => 'text', 'label' => 'Заголовок'],
            'text'       => ['type' => 'textarea', 'label' => 'Опис'],
            'directText' => ['type' => 'text', 'label' => 'Текст посилання на Direct'],
            'items'      => ['type' => 'list', 'label' => 'Питання', 'item' => 'Питання', 'fields' => [
                'q' => ['type' => 'text', 'label' => 'Питання'],
                'a' => ['type' => 'textarea', 'label' => 'Відповідь'],
            ]],
        ]],
        'order' => ['title' => 'Форма заявки', 'fields' => [
            'title'      => ['type' => 'text', 'label' => 'Заголовок'],
            'text'       => ['type' => 'textarea', 'label' => 'Опис'],
            'stepsTitle' => ['type' => 'text', 'label' => 'Кроки: заголовок'],
            'steps'      => ['type' => 'textarea', 'label' => 'Кроки (кожен з нового рядка)'],
            'note'       => ['type' => 'text', 'label' => 'Примітка під кнопками'],
            'success'    => ['type' => 'textarea', 'label' => 'Повідомлення після відправки'],
        ]],
        'contacts' => ['title' => 'Контакти і карта', 'fields' => [
            'title'     => ['type' => 'text', 'label' => 'Заголовок'],
            'text'      => ['type' => 'textarea', 'label' => 'Опис'],
            'mapUrl'    => ['type' => 'text', 'label' => 'Посилання на Google Maps'],
            'routeText' => ['type' => 'text', 'label' => 'Текст кнопки'],
            'embedUrl'  => ['type' => 'text', 'label' => 'Адреса карти для вбудовування (google.com/maps…output=embed)'],
        ]],
    ];
}

function site_schema(): array
{
    return ['title' => 'Загальне', 'fields' => [
        'title'       => ['type' => 'text', 'label' => 'SEO: заголовок сторінки'],
        'description' => ['type' => 'textarea', 'label' => 'SEO: опис'],
        'logo'        => ['type' => 'image', 'label' => 'Логотип', 'sizes' => [400]],
        'phone'       => ['type' => 'text', 'label' => 'Телефон (головний)'],
        'phoneLabel'  => ['type' => 'text', 'label' => 'Телефон: чий номер (напр. адміністратор)'],
        'phone2'      => ['type' => 'text', 'label' => 'Телефон 2'],
        'phone2Label' => ['type' => 'text', 'label' => 'Телефон 2: чий номер (напр. помічник керівника)'],
        'phone3'      => ['type' => 'text', 'label' => 'Телефон 3'],
        'phone3Label' => ['type' => 'text', 'label' => 'Телефон 3: чий номер'],
        'email'       => ['type' => 'text', 'label' => 'Email'],
        'instagram'   => ['type' => 'text', 'label' => 'Instagram (посилання)'],
        'instagramHandle' => ['type' => 'text', 'label' => 'Instagram (нікнейм)'],
        'threads'     => ['type' => 'text', 'label' => 'Threads (посилання)'],
        'address'     => ['type' => 'text', 'label' => 'Адреса'],
        'hours'       => ['type' => 'textarea', 'label' => 'Графік роботи'],
        'hoursLd'     => ['type' => 'text', 'label' => 'Графік для Google (формат: Mo-Fr 09:00-18:00)'],
        'geo'         => ['type' => 'text', 'label' => 'Координати для Google (широта,довгота)'],
        'telegram'    => ['type' => 'text', 'label' => 'Telegram (нікнейм; порожньо — не показувати)'],
        'viber'       => ['type' => 'text', 'label' => 'Viber (номер; порожньо — не показувати)'],
        'license'     => ['type' => 'text', 'label' => 'Ліцензія'],
        'owner'       => ['type' => 'text', 'label' => 'ФОП'],
        'tagline'     => ['type' => 'text', 'label' => 'Підпис у футері'],
        'ctaPrimary'  => ['type' => 'text', 'label' => 'Головна кнопка'],
        'ctaSecondary' => ['type' => 'text', 'label' => 'Друга кнопка'],
        'nav'         => ['type' => 'list', 'label' => 'Меню', 'item' => 'Пункт', 'fields' => [
            'label' => ['type' => 'text', 'label' => 'Назва'],
            'href'  => ['type' => 'text', 'label' => 'Посилання (#services…)'],
        ]],
        'privacy'     => ['type' => 'textarea', 'label' => 'Політика конфіденційності («## » — заголовок, «- » — пункт списку)'],
    ]];
}
