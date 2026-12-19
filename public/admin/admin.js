// Zirkondan — редактор сайту (конструктор блоків). Чистий JS, без бібліотек.
const app = document.getElementById('app');
const CSRF = app.dataset.csrf;
const ICON_NAMES = { clock: 'Годинник', calendar: 'Календар', tooth: 'Зуб', building: 'Будівля', headset: 'Гарнітура', chat: 'Повідомлення', shield: 'Щит', monitor: 'Монітор', truck: 'Доставка', layers: 'Шари', wallet: 'Гаманець', check: 'Галочка', cube: 'Модель', scan: 'Скан', file: 'Файл', pin: 'Мітка', mail: 'Пошта', phone: 'Телефон' };

let S = null; // { content, schemas, site, icons, settings, limits }
let view = { kind: 'block', i: 0 };
let dirty = false;

/* ---------- утиліти ---------- */
const h = (tag, attrs = {}, ...kids) => {
  const el = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs || {})) {
    if (v == null || v === false) continue;
    if (k === 'class') el.className = v;
    else if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
    else if (k === 'html') el.innerHTML = v;
    else el.setAttribute(k, v === true ? '' : v);
  }
  for (const kid of kids.flat()) if (kid != null && kid !== false) el.append(kid.nodeType ? kid : String(kid));
  return el;
};
const clone = (o) => JSON.parse(JSON.stringify(o));
async function api(action, body, isForm = false) {
  const res = await fetch(`api.php?a=${action}`, {
    method: 'POST',
    headers: isForm ? { 'X-CSRF': CSRF } : { 'X-CSRF': CSRF, 'Content-Type': 'application/json' },
    body: isForm ? body : JSON.stringify(body || {}),
  });
  const json = await res.json().catch(() => ({ ok: false, error: 'Сервер повернув некоректну відповідь' }));
  if (json.auth === false) { location.reload(); }
  if (!json.ok) throw new Error(json.error || 'Помилка');
  return json;
}
function toast(msg, bad = false) {
  const t = h('div', { class: 'toast' + (bad ? ' toast--bad' : ''), role: 'status' }, msg);
  document.body.append(t);
  setTimeout(() => t.classList.add('is-out'), 2800);
  setTimeout(() => t.remove(), 3300);
}
function markDirty() {
  dirty = true;
  document.querySelector('[data-save]')?.classList.add('is-dirty');
  const st = document.querySelector('[data-status]');
  if (st) st.textContent = 'Є незбережені зміни';
}
const thumb = (img) => (img && img.src ? (img.v && img.v.length ? `../${img.src}-${Math.min(...img.v)}.webp` : `../${img.src}`) : '');
function defaults(fields) {
  const o = {};
  for (const [k, f] of Object.entries(fields)) o[k] = f.type === 'list' ? [] : f.type === 'cats' ? [] : f.type === 'image' ? null : '';
  return o;
}

/* ---------- поля ---------- */
function field(obj, key, f, ctx) {
  const id = 'f' + Math.random().toString(36).slice(2, 9);
  const wrap = h('div', { class: 'fld fld--' + f.type });
  const label = h('label', { for: id }, f.label);
  const set = (v) => { obj[key] = v; markDirty(); };

  switch (f.type) {
    case 'text': {
      wrap.append(label, h('input', { id, type: 'text', value: obj[key] ?? '', oninput: (e) => set(e.target.value) }));
      break;
    }
    case 'textarea': {
      const ta = h('textarea', { id, rows: 3, oninput: (e) => { set(e.target.value); grow(e.target); } });
      ta.value = obj[key] ?? '';
      requestAnimationFrame(() => grow(ta));
      wrap.append(label, ta);
      break;
    }
    case 'icon': {
      const sel = h('select', { id, onchange: (e) => set(e.target.value) }, S.icons.map((n) => h('option', { value: n, selected: obj[key] === n }, ICON_NAMES[n] || n)));
      wrap.append(label, sel);
      break;
    }
    case 'cats': {
      const filters = (ctx.block?.data?.filters || []).filter((x) => x.key !== 'all');
      const cur = new Set(obj[key] || []);
      wrap.append(h('span', { class: 'lbl' }, f.label), h('div', { class: 'checks' }, filters.map((flt) => h('label', { class: 'check' },
        h('input', { type: 'checkbox', checked: cur.has(flt.key), onchange: (e) => { e.target.checked ? cur.add(flt.key) : cur.delete(flt.key); set([...cur]); } }), flt.label))));
      break;
    }
    case 'image': {
      const img = obj[key];
      const box = h('div', { class: 'media' });
      const draw = () => {
        const v = obj[key];
        box.replaceChildren(
          v && v.src ? h('img', { src: thumb(v), alt: '' }) : h('div', { class: 'media__empty' }, 'Немає фото'),
          h('div', { class: 'media__side' },
            h('label', { class: 'btn btn--sm' }, v ? 'Замінити фото' : 'Завантажити фото',
              h('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp', hidden: true, onchange: (e) => upload(e.target, 'image', f.sizes) })),
            v ? h('button', { class: 'btn btn--sm btn--ghost', type: 'button', onclick: () => { set(null); draw(); } }, 'Прибрати') : null,
            v ? h('input', { type: 'text', placeholder: 'Опис фото для Google і незрячих (alt)', value: v.alt || '', oninput: (e) => { v.alt = e.target.value; markDirty(); } }) : null,
          ),
        );
      };
      async function upload(input, kind, sizes) {
        const file = input.files[0];
        if (!file) return;
        if (file.size > S.limits.upload_mb * 1048576) { toast(`Файл більший за ${S.limits.upload_mb} МБ`, true); return; }
        const fd = new FormData();
        fd.append('file', file); fd.append('kind', kind); fd.append('sizes', JSON.stringify(sizes || [1080]));
        box.classList.add('is-busy');
        try {
          const r = await api('upload', fd, true);
          r.file.alt = (obj[key] && obj[key].alt) || '';
          set(r.file); draw(); toast('Фото завантажено');
        } catch (err) { toast(err.message, true); } finally { box.classList.remove('is-busy'); }
      }
      wrap.append(h('span', { class: 'lbl' }, f.label), box);
      draw();
      void img;
      break;
    }
    case 'video': {
      const box = h('div', { class: 'media' });
      const draw = () => {
        const v = obj[key];
        box.replaceChildren(
          v ? h('video', { src: '../' + v, muted: true, playsinline: true, preload: 'metadata', class: 'media__video' }) : h('div', { class: 'media__empty' }, 'Без відео'),
          h('div', { class: 'media__side' },
            h('label', { class: 'btn btn--sm' }, v ? 'Замінити відео' : 'Завантажити відео',
              h('input', { type: 'file', accept: 'video/mp4,video/webm', hidden: true, onchange: async (e) => {
                const file = e.target.files[0];
                if (!file) return;
                if (file.size > S.limits.upload_mb * 1048576) { toast(`Відео більше за ${S.limits.upload_mb} МБ (ліміт хостингу)`, true); return; }
                const fd = new FormData(); fd.append('file', file); fd.append('kind', 'video');
                box.classList.add('is-busy');
                try { const r = await api('upload', fd, true); set(r.file.src); draw(); toast('Відео завантажено'); } catch (err) { toast(err.message, true); } finally { box.classList.remove('is-busy'); }
              } })),
            v ? h('button', { class: 'btn btn--sm btn--ghost', type: 'button', onclick: () => { set(''); draw(); } }, 'Прибрати відео') : null,
            h('p', { class: 'hint' }, 'Порада: MP4 (H.264), 1280×720, 10–20 секунд, без звуку, до 5 МБ — так сайт залишиться швидким.'),
          ),
        );
      };
      wrap.append(h('span', { class: 'lbl' }, f.label), box);
      draw();
      break;
    }
    case 'list': {
      if (!Array.isArray(obj[key])) obj[key] = [];
      const list = obj[key];
      const box = h('div', { class: 'list' });
      const draw = () => {
        box.replaceChildren(...list.map((item, i) => {
          const titleKey = Object.keys(f.fields).find((k) => ['title', 'q', 'label'].includes(k) && item[k]) ;
          const det = h('details', { class: 'item', open: item.__open || null, ontoggle: (e) => { item.__open = e.target.open || undefined; } },
            h('summary', {},
              item.image && item.image.src ? h('img', { class: 'item__thumb', src: thumb(item.image), alt: '' }) : null,
              h('span', { class: 'item__t' }, `${f.item || 'Елемент'} ${i + 1}${titleKey ? ': ' + item[titleKey] : ''}`),
              h('span', { class: 'item__tools' },
                h('button', { type: 'button', class: 'tool', title: 'Вище', disabled: i === 0, onclick: (e) => { e.preventDefault(); move(i, -1); } }, '↑'),
                h('button', { type: 'button', class: 'tool', title: 'Нижче', disabled: i === list.length - 1, onclick: (e) => { e.preventDefault(); move(i, 1); } }, '↓'),
                f.fixed ? null : h('button', { type: 'button', class: 'tool', title: 'Дублювати', onclick: (e) => { e.preventDefault(); const c = clone(item); delete c.__open; list.splice(i + 1, 0, c); markDirty(); draw(); } }, '⧉'),
                f.fixed ? null : h('button', { type: 'button', class: 'tool tool--del', title: 'Видалити', onclick: (e) => { e.preventDefault(); if (confirm('Видалити цей елемент?')) { list.splice(i, 1); markDirty(); draw(); } } }, '✕'),
              ),
            ),
            h('div', { class: 'item__body' }, Object.entries(f.fields).map(([k, sf]) => field(item, k, sf, ctx))),
          );
          return det;
        }), f.fixed ? '' : h('button', { type: 'button', class: 'btn btn--ghost btn--add', onclick: () => { list.push({ ...defaults(f.fields), __open: true }); markDirty(); draw(); } }, '+ Додати: ' + (f.item || 'елемент').toLowerCase()));
      };
      const move = (i, d) => { const [x] = list.splice(i, 1); list.splice(i + d, 0, x); markDirty(); draw(); };
      wrap.append(h('span', { class: 'lbl lbl--list' }, f.label, h('small', {}, ` · ${list.length}`)), box);
      draw();
      break;
    }
    default:
      wrap.append(label, h('input', { id, value: obj[key] ?? '', oninput: (e) => set(e.target.value) }));
  }
  return wrap;
}
function grow(ta) { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight + 2, 480) + 'px'; }

/* ---------- екрани ---------- */
function renderBlock(i) {
  const b = S.content.blocks[i];
  if (!b) return h('p', {}, 'Блок не знайдено');
  const sc = S.schemas[b.type];
  return h('div', { class: 'panel' },
    h('div', { class: 'panel__head' },
      h('div', {}, h('p', { class: 'eyebrow' }, 'Блок'), h('h2', {}, sc.title)),
      h('label', { class: 'switch' }, h('input', { type: 'checkbox', checked: b.enabled, onchange: (e) => { b.enabled = e.target.checked; markDirty(); drawNav(); } }), h('span', {}, 'Показувати на сайті')),
    ),
    h('div', { class: 'panel__meta' },
      h('label', {}, 'Якір (для меню: #', h('input', { type: 'text', value: b.id, class: 'mono', oninput: (e) => { b.id = e.target.value.replace(/[^a-z0-9_-]/gi, ''); markDirty(); } }), ')'),
      h('button', { type: 'button', class: 'btn btn--sm btn--ghost', onclick: () => { const c = clone(b); c.id = b.id + '-copy'; S.content.blocks.splice(i + 1, 0, c); markDirty(); go({ kind: 'block', i: i + 1 }); } }, 'Дублювати блок'),
      h('button', { type: 'button', class: 'btn btn--sm btn--danger', onclick: () => { if (confirm(`Видалити блок «${sc.title}» зі сторінки?`)) { S.content.blocks.splice(i, 1); markDirty(); go({ kind: 'block', i: Math.max(0, i - 1) }); } } }, 'Видалити блок'),
    ),
    h('div', { class: 'form' }, Object.entries(sc.fields).map(([k, f]) => field(b.data, k, f, { block: b }))),
  );
}
function renderSite() {
  return h('div', { class: 'panel' },
    h('div', { class: 'panel__head' }, h('div', {}, h('p', { class: 'eyebrow' }, 'Сайт'), h('h2', {}, 'Загальні дані'))),
    h('p', { class: 'hint' }, 'Контакти, логотип, меню та SEO. Використовуються у шапці, футері, формі й кнопках.'),
    h('div', { class: 'form' }, Object.entries(S.site.fields).map(([k, f]) => field(S.content.site, k, f, {}))),
  );
}
function renderSettings() {
  const st = { ...S.settings, smtp_pass: '', tg_token: '' };
  const inp = (k, label, type = 'text', ph = '') => h('div', { class: 'fld' }, h('label', {}, label), h('input', { type, value: st[k] ?? '', placeholder: ph, oninput: (e) => { st[k] = e.target.value; } }));
  const pw = { current: '', new: '' };
  let tgChat, tgList;
  return h('div', { class: 'panel' },
    h('div', { class: 'panel__head' }, h('div', {}, h('p', { class: 'eyebrow' }, 'Налаштування'), h('h2', {}, 'Заявки й безпека'))),
    h('section', { class: 'card' }, h('h3', {}, 'Куди надсилати заявки'),
      h('div', { class: 'form form--2' }, inp('mail_to', 'Email для заявок', 'email'), inp('mail_from', 'Відправник (необов’язково)', 'email', 'noreply@ваш-домен.ua')),
      h('h3', {}, 'SMTP (рекомендовано, щоб листи не потрапляли в спам)'),
      h('div', { class: 'form form--2' }, inp('smtp_host', 'Сервер', 'text', 'smtp.gmail.com'), inp('smtp_port', 'Порт', 'number', '465'),
        h('div', { class: 'fld' }, h('label', {}, 'Шифрування'), h('select', { onchange: (e) => { st.smtp_secure = e.target.value; } }, h('option', { value: 'ssl', selected: st.smtp_secure !== 'tls' }, 'SSL (465)'), h('option', { value: 'tls', selected: st.smtp_secure === 'tls' }, 'STARTTLS (587)'))),
        inp('smtp_user', 'Логін'), inp('smtp_pass', 'Пароль' + (S.settings.smtp_pass_set ? ' (збережено, введіть для зміни)' : ''), 'password')),
      h('h3', {}, 'Telegram-бот'),
      h('p', { class: 'hint' }, '1) У Telegram відкрийте @BotFather → /newbot → скопіюйте токен. 2) Відкрийте свого бота й натисніть «Start» (або додайте бота в робочу групу і напишіть туди будь-що). 3) Вставте токен і натисніть «Знайти chat_id».'),
      h('div', { class: 'form form--2' },
        inp('tg_token', 'Токен бота' + (S.settings.tg_token_set ? ' (збережено, введіть для зміни)' : ''), 'password', '123456789:AA…'),
        h('div', { class: 'fld' }, h('label', {}, 'Chat ID (кілька — через кому)'), tgChat = h('input', { type: 'text', value: st.tg_chat_id ?? '', placeholder: '123456789, -100…', oninput: (e) => { st.tg_chat_id = e.target.value; } }))),
      h('label', { class: 'check' }, h('input', { type: 'checkbox', checked: st.tg_send_files !== false, onchange: (e) => { st.tg_send_files = e.target.checked; } }), ' Надсилати файли заявки (STL, фото) прямо в чат — до 49 МБ кожен'),
      tgList = h('div', { class: 'tg-chats' }),
      h('div', { class: 'row' },
        h('button', { class: 'btn btn--ghost', type: 'button', onclick: async () => {
          try {
            const r = await api('tg-chats', { token: st.tg_token });
            if (r.saved) { st.tg_chat_id = r.saved; tgChat.value = r.saved; S.settings.tg_chat_id = r.saved; S.settings.tg_token_set = true; toast('Знайшов і зберіг chat_id — тепер натисніть «Надіслати тест у Telegram»'); }
            if (!r.chats.length) { tgList.replaceChildren(h('p', { class: 'hint' }, `Бот ${r.bot} знайдений, але йому ще ніхто не писав. Натисніть у ньому «Start» і спробуйте знову.`)); return; }
            tgList.replaceChildren(h('p', { class: 'hint' }, `Бот ${r.bot}. Натисніть, щоб додати:`), ...r.chats.map((c) => h('button', { class: 'chip', type: 'button', onclick: () => {
              const ids = (st.tg_chat_id || '').split(/[\s,;]+/).filter(Boolean);
              if (!ids.includes(c.id)) ids.push(c.id);
              st.tg_chat_id = ids.join(', '); tgChat.value = st.tg_chat_id;
            } }, `${c.title || 'чат'} · ${c.id}`)));
          } catch (e) { toast(e.message, true); }
        } }, 'Знайти chat_id'),
        h('button', { class: 'btn btn--ghost', type: 'button', onclick: async () => { try { const r = await api('test-tg'); if (!r.ok) throw new Error(r.error); toast('Тестове повідомлення надіслано в Telegram'); } catch (e) { toast(e.message, true); } } }, 'Надіслати тест у Telegram'),
      ),
      h('p', { class: 'hint' }, 'Тест надсилається з уже збережених налаштувань — спершу натисніть «Зберегти налаштування».'),
      h('h3', {}, 'Google Sheets'),
      h('p', { class: 'hint' }, 'Вставте адресу веб-застосунку Apps Script і секретне слово з інструкції google-sheets/README.md.'),
      h('div', { class: 'form form--2' }, inp('sheets_url', 'URL веб-застосунку', 'url', 'https://script.google.com/macros/s/…/exec'), inp('sheets_secret', 'Секретне слово')),
      h('div', { class: 'row' },
        h('button', { class: 'btn btn--primary', type: 'button', onclick: async () => { try { await api('settings', st); S.settings = { ...S.settings, ...st, smtp_pass: '', tg_token: '', smtp_pass_set: S.settings.smtp_pass_set || !!st.smtp_pass, tg_token_set: S.settings.tg_token_set || !!st.tg_token }; toast('Налаштування збережено'); } catch (e) { toast(e.message, true); } } }, 'Зберегти налаштування'),
        h('button', { class: 'btn btn--ghost', type: 'button', onclick: async () => { try { await api('test-mail'); toast('Тестовий лист надіслано'); } catch (e) { toast(e.message, true); } } }, 'Надіслати тестовий лист'),
      ),
    ),
    h('section', { class: 'card' }, h('h3', {}, 'Пароль адміністратора'),
      h('div', { class: 'form form--2' },
        h('div', { class: 'fld' }, h('label', {}, 'Поточний пароль'), h('input', { type: 'password', autocomplete: 'current-password', oninput: (e) => { pw.current = e.target.value; } })),
        h('div', { class: 'fld' }, h('label', {}, 'Новий пароль (від 10 символів)'), h('input', { type: 'password', autocomplete: 'new-password', oninput: (e) => { pw.new = e.target.value; } }))),
      h('button', { class: 'btn btn--primary', type: 'button', onclick: async () => { try { await api('password', pw); toast('Пароль змінено'); } catch (e) { toast(e.message, true); } } }, 'Змінити пароль'),
    ),
  );
}
function renderLeads() {
  const box = h('div', { class: 'leads' }, h('p', { class: 'hint' }, 'Завантаження…'));
  api('leads').then(({ leads }) => {
    if (!leads.length) { box.replaceChildren(h('p', { class: 'hint' }, 'Заявок поки немає.')); return; }
    box.replaceChildren(h('table', {}, h('thead', {}, h('tr', {}, ['Дата', 'Тип', 'Ім’я', 'Телефон', 'Коментар', 'Файли'].map((t) => h('th', {}, t)))),
      h('tbody', {}, leads.map((l) => h('tr', {}, h('td', { class: 'mono' }, l.date), h('td', {}, l.intent), h('td', {}, l.name), h('td', {}, h('a', { href: 'tel:' + l.phone.replace(/[^\d+]/g, '') }, l.phone)), h('td', {}, l.message),
        h('td', {}, (l.files || '').split('\n').filter(Boolean).map((u, i) => h('a', { href: u, target: '_blank', rel: 'noopener', class: 'file' }, 'файл ' + (i + 1))))))),
    ));
  }).catch((e) => box.replaceChildren(h('p', { class: 'err' }, e.message)));
  return h('div', { class: 'panel' }, h('div', { class: 'panel__head' }, h('div', {}, h('p', { class: 'eyebrow' }, 'Заявки'), h('h2', {}, 'Останні заявки з сайту'))),
    h('p', { class: 'hint' }, 'Копія всіх заявок на сервері — на випадок, якщо пошта чи таблиця тимчасово недоступні.'), box);
}
function renderBackups() {
  const box = h('div', {}, h('p', { class: 'hint' }, 'Завантаження…'));
  api('backups').then(({ backups }) => {
    box.replaceChildren(backups.length ? h('ul', { class: 'backups' }, backups.map((b) => {
      const m = b.match(/(\d{4})(\d{2})(\d{2})-(\d{2})(\d{2})(\d{2})/);
      return h('li', {}, h('span', { class: 'mono' }, m ? `${m[3]}.${m[2]}.${m[1]} ${m[4]}:${m[5]}` : b),
        h('button', { class: 'btn btn--sm btn--ghost', type: 'button', onclick: async () => {
          if (!confirm('Відновити сайт до цієї версії? Поточна версія теж збережеться в копіях.')) return;
          try { await api('restore', { name: b }); toast('Версію відновлено'); await boot(); } catch (e) { toast(e.message, true); }
        } }, 'Відновити'));
    })) : h('p', { class: 'hint' }, 'Копій ще немає — вони створюються при кожному збереженні.'));
  });
  return h('div', { class: 'panel' }, h('div', { class: 'panel__head' }, h('div', {}, h('p', { class: 'eyebrow' }, 'Історія'), h('h2', {}, 'Резервні копії'))),
    h('p', { class: 'hint' }, 'Кожне збереження створює копію (зберігаються 30 останніх).'), box);
}

/* ---------- каркас ---------- */
let nav, main;
function drawNav() {
  const blocks = S.content.blocks;
  let dragFrom = null;
  nav.replaceChildren(
    h('p', { class: 'nav__h' }, 'Блоки сторінки'),
    h('ol', { class: 'blocks' }, blocks.map((b, i) => h('li', {
      class: 'blk' + (view.kind === 'block' && view.i === i ? ' is-active' : '') + (b.enabled ? '' : ' is-off'),
      draggable: true,
      ondragstart: (e) => { dragFrom = i; e.dataTransfer.effectAllowed = 'move'; e.currentTarget.classList.add('is-drag'); },
      ondragend: (e) => e.currentTarget.classList.remove('is-drag'),
      ondragover: (e) => { e.preventDefault(); e.currentTarget.classList.add('is-over'); },
      ondragleave: (e) => e.currentTarget.classList.remove('is-over'),
      ondrop: (e) => { e.preventDefault(); if (dragFrom === null || dragFrom === i) return; const [x] = blocks.splice(dragFrom, 1); blocks.splice(i, 0, x); markDirty(); view = { kind: 'block', i }; drawNav(); drawMain(); },
    },
      h('span', { class: 'blk__grip', 'aria-hidden': 'true' }, '⋮⋮'),
      h('button', { type: 'button', class: 'blk__name', onclick: () => go({ kind: 'block', i }) }, S.schemas[b.type]?.title || b.type, h('small', {}, '#' + b.id)),
      h('button', { type: 'button', class: 'tool', title: 'Вище', disabled: i === 0, onclick: () => { [blocks[i - 1], blocks[i]] = [blocks[i], blocks[i - 1]]; markDirty(); if (view.i === i) view.i--; drawNav(); drawMain(); } }, '↑'),
      h('button', { type: 'button', class: 'tool', title: 'Нижче', disabled: i === blocks.length - 1, onclick: () => { [blocks[i + 1], blocks[i]] = [blocks[i], blocks[i + 1]]; markDirty(); if (view.i === i) view.i++; drawNav(); drawMain(); } }, '↓'),
      h('button', { type: 'button', class: 'tool' + (b.enabled ? '' : ' tool--off'), title: b.enabled ? 'Сховати' : 'Показати', onclick: () => { b.enabled = !b.enabled; markDirty(); drawNav(); if (view.kind === 'block' && view.i === i) drawMain(); } }, b.enabled ? '👁' : '—'),
    ))),
    h('div', { class: 'add' }, h('select', { 'aria-label': 'Тип нового блоку', onchange: (e) => {
      const type = e.target.value;
      if (!type) return;
      const sc = S.schemas[type];
      blocks.push({ id: type + '-' + Math.random().toString(36).slice(2, 5), type, enabled: true, data: defaults(sc.fields) });
      markDirty(); go({ kind: 'block', i: blocks.length - 1 });
    } }, h('option', { value: '' }, '+ Додати блок…'), Object.entries(S.schemas).map(([t, sc]) => h('option', { value: t }, sc.title)))),
    h('p', { class: 'nav__h' }, 'Сайт'),
    ...['site:Загальні дані', 'leads:Заявки', 'settings:Налаштування', 'backups:Резервні копії'].map((x) => { const [k, t] = x.split(':'); return h('button', { type: 'button', class: 'navlink' + (view.kind === k ? ' is-active' : ''), onclick: () => go({ kind: k }) }, t); }),
    h('button', { type: 'button', class: 'navlink navlink--muted', onclick: async () => { if (dirty && !confirm('Є незбережені зміни. Вийти?')) return; dirty = false; await api('logout'); location.reload(); } }, 'Вийти'),
  );
}
function drawMain() {
  const v = view.kind === 'block' ? renderBlock(view.i) : view.kind === 'site' ? renderSite() : view.kind === 'settings' ? renderSettings() : view.kind === 'leads' ? renderLeads() : renderBackups();
  main.replaceChildren(v);
}
function go(v) { view = v; drawNav(); drawMain(); main.scrollTo(0, 0); document.body.classList.remove('nav-open'); }

async function save() {
  const btn = document.querySelector('[data-save]');
  btn.disabled = true;
  try {
    const content = JSON.parse(JSON.stringify(S.content, (k, v) => (k === '__open' ? undefined : v)));
    const r = await api('save', { content });
    dirty = false;
    btn.classList.remove('is-dirty');
    document.querySelector('[data-status]').textContent = 'Збережено о ' + r.saved;
    toast('Зміни опубліковано на сайті');
  } catch (e) { toast(e.message, true); } finally { btn.disabled = false; }
}

async function boot() {
  S = await api('load');
  dirty = false;
  app.replaceChildren(
    h('header', { class: 'top' },
      h('button', { type: 'button', class: 'tool top__menu', 'aria-label': 'Меню', onclick: () => document.body.classList.toggle('nav-open') }, '☰'),
      h('strong', {}, 'Zirkondan'), h('span', { class: 'top__sub' }, 'керування сайтом'),
      h('span', { class: 'top__status', 'data-status': true }, ''),
      h('a', { class: 'btn btn--ghost btn--sm', href: '../', target: '_blank', rel: 'noopener' }, 'Відкрити сайт ↗'),
      h('button', { class: 'btn btn--primary', type: 'button', 'data-save': true, onclick: save }, 'Зберегти й опублікувати'),
    ),
    h('div', { class: 'layout' }, nav = h('nav', { class: 'nav', 'aria-label': 'Розділи' }), main = h('main', { class: 'main' })),
  );
  drawNav(); drawMain();
}

addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); } });
addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
boot().catch((e) => { app.replaceChildren(h('p', { class: 'err boot' }, 'Не вдалося завантажити: ' + e.message)); });
