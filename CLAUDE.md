# Zirkondan — пам'ятка для Claude

Лендинг зуботехнічної лабораторії Zirkondan (Луцьк, @lab.zirkondan). Клієнт спілкується в Telegram @zirkondan_lab.
Розробник: Віктор (WebRise). Відповідати українською.

## Рішення
- Свій код, без WordPress/CMS (так вирішив Віктор). Пріоритет — максимальна швидкість.
- PHP 8 SSR + SCSS + vanilla JS, без фреймворків і зовнішніх запитів.
- Власна адмінка-конструктор `/admin/`, де клієнт сам редагує блоки.
- Заявки йдуть на email + Telegram-бот + CSV на сервері + Google Sheets (Apps Script).

## Де що
- `public/` — корінь сайту, саме його заливають на хостинг.
- `public/index.php` — head (meta, OG, JSON-LD), SVG-спрайт, цикл по блоках, header/footer.
- `public/app/data/content.json` — УВЕСЬ контент. Містить `site` (контакти, меню, SEO) і масив `blocks` [{id, type, enabled, data}].
- `public/app/blocks/{type}.php` — шаблон кожного блоку.
  - Типи: hero, services, works, why, allon, cycle, discount, reviews, esco, faq, order.
  - Плюс `_header.php` і `_footer.php` (у футері є mbar і лайтбокс).
- `public/app/schema.php` — опис полів кожного типу блоку для адмінки. Новий тип блоку = шаблон у `blocks/` + схема тут.
- `public/app/lib.php` — хелпери:
  - контент: `load_content`/`save_content` (з бекапами), `e()`, `img()`/`img_srcset`, `icon()`, `asset()`;
  - доступ: `rate_limited`.
- `public/app/icons.php` — SVG-спрайт, іконки беруться через `<use href="#i-name">`.
- `public/app/config.default.php` + `app/data/config.php` — налаштування пошти, SMTP, Sheets і хеш пароля адміна. `config.php` створює адмінка, у git/архів не класти.
- `public/app/mailer.php` — SMTP-клієнт (ssl/starttls) або `mail()`.
- `public/app/telegram.php` — заявки в Telegram-бот (sendMessage + sendDocument до 49 МБ). Налаштування `telegram.token/chat_id/send_files`, в адмінці кнопки «Знайти chat_id» (getUpdates) і «Надіслати тест»; дії api.php `tg-chats`, `test-tg`.
- `public/lead.php` — форма. Захист: honeypot `website`, ts ≥ 3 с, ліміт 6 заявок за 10 хв. Файли → `uploads/leads/Y-m/`, потім CSV, email, POST у Sheets із secret.
- `public/admin/` — адмінка:
  - `index.php` — вхід, при першому запуску створення пароля;
  - `auth.php` — сесія, CSRF;
  - `api.php` — дії load/save/upload/settings/test-mail/password/leads/backups/restore;
  - `admin.js` — SPA, форми будуються зі схем;
  - `admin.css`.
- `public/assets/` — `css/main.css` (скомпільований), `js/main.js`, `fonts/` (Geologica variable, IBM Plex Mono), `img/*.webp` у варіантах `-480/-800/-1080`, `video/hero-glaze.mp4`.
- `src/scss/` — `_tokens`, `_base`, `_header`, `_hero`, `_sections`, `main`. Збірка:
  `cd src/scss && sass --no-source-map --style=compressed main.scss ../../public/assets/css/main.css`
- `google-sheets/Code.gs` + `README.md` — приймач заявок у таблицю.
- `README.md` — запуск, деплой, SMTP Gmail, nginx.

## Дизайн-токени
- Кольори:
  - фон #111216, alt #17181C, card #1D1E23;
  - лінії #2C2E35 / #3A3C44 / #5A5D66;
  - cream #F3EEE3;
  - текст: muted #9A9CA3, основний #B9BAC0 / #D4D5D9.
- Брейкпоінти: md 980, sm 640.
- Мобільний hero (≤767): кінематографічний, з поверхами градієнта. Статистика 2×2 під відео. Sticky-бар прихований, поки видно CTA героя, форму, клавіатуру або меню.

## Пов'язане
- Дизайн-макет: артефакт Design canvas (slug 5f421fc8-cfeb-4511-887e-c724d8580701), файл `project/Main.dc.html`.
- Figma: файл ANZXkbJm7bjh2A3eiPns3J, фрейми «Zirkondan — десктоп 1440» (90:2) і «Zirkondan — мобайл 390» (90:1152).
- Контакти лабораторії: +380 (97) 489 89 69, +380 (97) 997 91 77, zirkondan.stl@gmail.com.

## Локальний запуск
Увага: локально PHP 8.6 — не використовувати curl_close/imagedestroy/finfo_close (deprecated з 8.5, ламали JSON). display_errors вимкнено в lib.php.
На ПК Віктора: подвійний клік `start-site.bat` у корені → http://127.0.0.1:8765 (порт 8080 у нього зайнятий). PHP 8.6.1 TS x64 лежить у `php/` (php.ini з gd, curl, fileinfo, mbstring, openssl).
`cd public && php -S 127.0.0.1:8080` → `/` і `/admin/`. Потрібні розширення gd, curl, fileinfo, mbstring, openssl.

## Додано 22.12.2026
- Блок `contacts` (`app/blocks/contacts.php`): адреса, графік, маршрут, карта Google (iframe лише після кліку).
- `reviews`: рейтинг + короткі фрагменти справжніх відгуків із Google Maps (https://maps.app.goo.gl/Df6T1aYq5c1tmtdh9). Вигаданих відгуків не додавати; відгук Mykola Danilchuk не брати — ім'я збігається з власником.
- `public/privacy.php` — політика; текст у `site.privacy`, рендер `rich_text()` у lib.php. Чернетка, її має перевірити клієнт/юрист.
- `site`: hours, hoursLd, geo, telegram, viber (порожні месенджери не показуються, `messengers()` у lib.php).
- `assets/img/og.jpg` — картинка для прев'ю посилання (1200×630).
- Фільтр галереї `crown` «Коронки та мости».
- `tools/build-static.py` — збирає `docs/` для GitHub Pages: https://andrashchuk.github.io/zirkondan/ (репозиторій Andrashchuk/zirkondan). Копія з noindex.
- `icons.php` починається з `<?php` — інакше копіювання додає в SVG зайві метадані.

## Новий дизайн (22.12.2026, вечір)
Макет і сайт збігаються: Claude Design, slug 5f421fc8-cfeb-4511-887e-c724d8580701. Правки дизайну Віктор робить спершу в макеті, потім просить перенести на сайт.
- Перший екран: `hero-glaze.mp4` — те саме лабораторне відео на 30 с, але починається з глазурі (переставлено порядок, нічого не вирізано). Заставка `hero-glaze-poster`. Затемнення: ліворуч сильне, праворуч майже немає; на планшеті (≤980) окреме, сильніше.
- Галерея: перша (велика) плитка — `work-35`, на телефоні 4:5. Фото `work-10` прибрано навмисно, не повертати. Перед додаванням фото дивитися, чи немає на моделях написів від руки.
- Блок `cycle` тепер об'єднує «Переваги» й «Цикл»: `steps` (image, title, text, pos) + `facts` (title, text). Полів delivery*/pay* більше немає. Тип `why` лишився в конструкторі, але на сторінці не використовується.
- `lib.php`: `heading()` — нерозривні прийменники й слова з дефісом у заголовках; `tags()` — підписи «a · b»; `nowrap()`.
- Найдрібніший текст 14px (телефон 13px); моноширинний лише для міток, цифр і телефонів.
- All-on на ≤980: порядок через `display: contents` + `order` — заголовок, перемикач, схема, текст.

## Правки клієнта (23.12.2026, з чату Telegram)
- Прибрано на прохання клієнта, не повертати: `work-06`, `work-12`, `work-16`, `work-31`, старе фото картки цирконію, згенерована картинка кроку 1.
- Картка цирконію — `svc-zirconia4` (Drive, IMG_0387). Крок 1 — `cycle-5` (Drive, папка «Процеси», AAA_4820). На частині командних фото видно бланки з іменами лікарів і пацієнтів (AAA_4928, AAA_4929) — їх не використовувати без ретуші.
- Вініри: `work-23`, `26`, `30`, `36`, `37`. Клієнт: E.max і вініри — те саме, тому фільтр один: `em` «Вініри E.max».
- Katana ніде не згадувати, лише «циркон» / «цирконій». Титану немає в «Конструкціях на імплантах».
- `services.groups` — «Хірургічні та знімні конструкції»: title, list (через кому). Картки такі самі, як у матеріалів: клієнт просив не розписувати прайс детально.
- `site.phone2`/`phone3` + `…Label` — помічник керівника і «Микола Миколайович, керівник лабораторії» (номер із Google); `phones()` у lib.php, показуються у формі, контактах і підвалі.
- Питання: договір із фіксованими цінами; доставка в Європу Новою поштою або автобусом, індивідуально.

## Правки клієнта (28–29.12.2026)
- `work-38` — колишнє `work-02`: ясна згенеровано в ChatGPT на прохання клієнта і вклеєно в справжнє фото: коронки, модель і руки з оригіналу, лише верхній край коронок біля ясен добудовано. Прибрано з перших дев'яти плиток, стоїть під «Показати ще». На його місці вгорі `work-05`.
- `work-19` видалено на прохання клієнта, не повертати.
- Номери: `phones()` у lib.php; підписи `phoneLabel` (адміністратор), `phone2Label` (помічник керівника), `phone3Label` (Микола Миколайович, керівник лабораторії).

## Статус (29.12.2026)
- Працює: сайт, адмінка, форма, Telegram-бот @zirkondan_leads_bot.
- Не зроблено: хостинг і домен, SMTP, Google Sheets.
- Чекаємо від клієнта: старий сайт zirkondan-lab.com.ua не відкривається (чий домен?); Telegram/Viber; способи оплати; бренди сканерів; ціни.
