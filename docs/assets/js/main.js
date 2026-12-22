// Zirkondan — інтерактив сторінки. Без бібліотек, ~6 КБ.
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const phone = matchMedia('(max-width: 640px)');
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');

/* Мобільне меню */
(() => {
  const btn = $('[data-menu-toggle]');
  const menu = $('#m-menu');
  if (!btn || !menu) return;
  const set = (open) => {
    btn.setAttribute('aria-expanded', String(open));
    menu.hidden = !open;
    document.documentElement.classList.toggle('menu-open', open);
    document.dispatchEvent(new CustomEvent('menu', { detail: open }));
  };
  btn.addEventListener('click', () => set(btn.getAttribute('aria-expanded') !== 'true'));
  $$('[data-menu-close]', menu).forEach((a) => a.addEventListener('click', () => set(false)));
  addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) { set(false); btn.focus(); } });
  matchMedia('(min-width: 981px)').addEventListener('change', (e) => e.matches && set(false));
})();

/* Фонове відео: вантажиться після сторінки, не грає при «зменшити рух» і економії трафіку */
(() => {
  const v = $('.hero__video');
  if (!v) return;
  const toggle = $('[data-video-toggle]');
  const saveData = navigator.connection && navigator.connection.saveData;
  const sync = () => {
    if (!toggle) return;
    toggle.classList.toggle('is-paused', v.paused);
    toggle.setAttribute('aria-label', v.paused ? 'Відтворити фонове відео' : 'Зупинити фонове відео');
  };
  const start = () => {
    if (!v.src) { v.src = v.dataset.src; }
    v.muted = true;
    const p = v.play();
    if (p && p.catch) p.catch(sync);
  };
  v.addEventListener('playing', () => { v.classList.add('is-on'); sync(); });
  v.addEventListener('pause', sync);
  if (toggle) {
    toggle.hidden = false;
    toggle.addEventListener('click', () => (v.paused ? start() : v.pause()));
  }
  sync();
  if (reduceMotion.matches || saveData) return;
  const go = () => (window.requestIdleCallback ? requestIdleCallback(start, { timeout: 1500 }) : setTimeout(start, 300));
  document.readyState === 'complete' ? go() : addEventListener('load', go, { once: true });
  // Пауза, коли перший екран не видно — економимо батарею.
  new IntersectionObserver(([e]) => {
    if (!v.src) return;
    if (!e.isIntersecting) v.pause();
    else if (v.dataset.user !== 'paused') start();
  }).observe(v);
  if (toggle) toggle.addEventListener('click', () => { v.dataset.user = v.paused ? 'paused' : ''; });
})();

/* Наші роботи: фільтр, «Показати ще», перегляд */
(() => {
  const root = $('[data-works]');
  if (!root) return;
  const items = $$('.gal__li', root);
  const chips = $$('[data-filter]', root);
  const moreWrap = $('.works__more', root);
  const rest = $('[data-rest]', root);
  let filter = 'all';
  let expanded = false;
  const limit = () => (phone.matches ? 7 : 9);
  const visible = () => items.filter((li) => filter === 'all' || li.dataset.cats.split(' ').includes(filter));

  const render = () => {
    const list = visible();
    const n = expanded ? list.length : Math.min(list.length, limit());
    items.forEach((li) => { li.hidden = true; li.classList.remove('is-big'); });
    list.slice(0, n).forEach((li, i) => {
      li.hidden = false;
      if (i === 0 && list.length >= 5) li.classList.add('is-big');
    });
    moreWrap.hidden = n >= list.length;
    if (rest) rest.textContent = String(list.length - n);
  };
  chips.forEach((c) => c.addEventListener('click', () => {
    filter = c.dataset.filter;
    expanded = false;
    chips.forEach((x) => x.setAttribute('aria-pressed', String(x === c)));
    render();
  }));
  $('[data-more]', root)?.addEventListener('click', () => { expanded = true; render(); });
  phone.addEventListener('change', render);
  render();

  // Перегляд
  const lb = $('[data-lb]');
  if (!lb) return;
  const img = $('[data-lb-img]', lb);
  const title = $('[data-lb-title]', lb);
  const tags = $('[data-lb-tags]', lb);
  const pos = $('[data-lb-pos]', lb);
  let cur = 0;
  let last = null;
  const show = (i) => {
    const list = visible();
    cur = (i + list.length) % list.length;
    const b = $('.gal__btn', list[cur]);
    img.src = b.dataset.full;
    img.alt = $('img', b)?.alt || '';
    title.textContent = b.dataset.title;
    tags.textContent = b.dataset.tags;
    pos.textContent = `${cur + 1} / ${list.length}`;
  };
  const close = () => {
    lb.hidden = true;
    document.documentElement.style.overflow = '';
    last?.focus();
  };
  root.addEventListener('click', (e) => {
    const b = e.target.closest('.gal__btn');
    if (!b) return;
    last = b;
    show(visible().indexOf(b.closest('.gal__li')));
    lb.hidden = false;
    document.documentElement.style.overflow = 'hidden';
    $('[data-lb-close]', lb).focus();
  });
  $('[data-lb-close]', lb).addEventListener('click', close);
  $('[data-lb-prev]', lb).addEventListener('click', () => show(cur - 1));
  $('[data-lb-next]', lb).addEventListener('click', () => show(cur + 1));
  lb.addEventListener('click', (e) => { if (e.target === lb) close(); });
  addEventListener('keydown', (e) => {
    if (lb.hidden) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowLeft') show(cur - 1);
    if (e.key === 'ArrowRight') show(cur + 1);
    if (e.key === 'Tab') { // утримуємо фокус у вікні
      const f = $$('button', lb);
      if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    }
  });
  let x0 = null;
  lb.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
  lb.addEventListener('touchend', (e) => {
    if (x0 === null) return;
    const dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 50) show(cur + (dx < 0 ? 1 : -1));
    x0 = null;
  });
})();

/* All-on-4/5/6 */
$$('[data-ao]').forEach((ao) => {
  const btns = $$('[data-ao-pick]', ao);
  btns.forEach((b) => b.addEventListener('click', () => {
    ao.dataset.v = b.dataset.aoPick;
    btns.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
  }));
});

/* Відгуки: гортання */
(() => {
  const track = $('[data-rev]');
  if (!track) return;
  const step = (dir) => {
    const card = track.firstElementChild;
    const w = card ? card.getBoundingClientRect().width + 12 : track.clientWidth;
    track.scrollBy({ left: dir * w, behavior: reduceMotion.matches ? 'auto' : 'smooth' });
  };
  $('[data-rev-prev]')?.addEventListener('click', () => step(-1));
  $('[data-rev-next]')?.addEventListener('click', () => step(1));
  // Стрілки потрібні лише тоді, коли є що гортати
  const ctl = $('[data-rev-ctl]');
  const fit = () => { if (ctl) ctl.hidden = track.scrollWidth <= track.clientWidth + 4; };
  addEventListener('resize', fit);
  fit();
})();

/* Карта: iframe Google вантажиться лише після кліку (швидкість і приватність) */
$$('[data-map]').forEach((box) => {
  $('[data-map-show]', box)?.addEventListener('click', () => {
    const f = document.createElement('iframe');
    f.src = box.dataset.embed;
    f.title = 'Карта: як знайти лабораторію Zirkondan';
    f.referrerPolicy = 'no-referrer-when-downgrade';
    f.allowFullscreen = true;
    box.replaceChildren(f);
    f.focus();
  });
});

/* Нижня панель на телефоні */
(() => {
  const bar = $('[data-mbar]');
  const cta = $('#hero-cta');
  const order = $('#order');
  if (!bar) return;
  bar.hidden = false;
  const st = { cta: true, order: false, kbd: false, menu: false };
  const update = () => {
    const hide = st.cta || st.order || st.kbd || st.menu;
    bar.classList.toggle('is-hidden', hide);
    document.body.classList.toggle('has-mbar', phone.matches);
  };
  const io = (el, key, margin = '0px') => {
    if (!el) { st[key] = false; return; }
    new IntersectionObserver(([e]) => { st[key] = e.isIntersecting; update(); }, { rootMargin: margin }).observe(el);
  };
  io(cta, 'cta');
  io(order, 'order', '0px 0px 160px 0px');
  addEventListener('focusin', (e) => { if (e.target.matches('input, textarea, select')) { st.kbd = true; update(); } });
  addEventListener('focusout', () => { st.kbd = false; update(); });
  document.addEventListener('menu', (e) => { st.menu = e.detail; update(); });
  phone.addEventListener('change', update);
  update();
})();

/* Форма заявки */
(() => {
  const form = $('[data-lead]');
  if (!form) return;
  const status = $('[data-lead-status]', form);
  const ok = $('[data-lead-ok]', form);
  const note = status.textContent;
  const req = $$('[required]', form);
  const check = (el) => {
    const bad = !el.value.trim() || (el.type === 'tel' && el.value.replace(/\D/g, '').length < 9);
    el.closest('.fld').classList.toggle('is-err', bad);
    el.setAttribute('aria-invalid', String(bad));
    return !bad;
  };
  req.forEach((el) => el.addEventListener('blur', () => el.value && check(el)));
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const bad = req.filter((el) => !check(el));
    if (bad.length) { bad[0].focus(); return; }
    const files = $('input[type=file]', form)?.files || [];
    const data = new FormData(form);
    data.set('intent', e.submitter?.value || 'case');
    const btns = $$('button[type=submit]', form);
    btns.forEach((b) => { b.disabled = true; });
    status.classList.remove('is-err');
    status.textContent = files.length ? 'Надсилаємо файли…' : 'Надсилаємо…';
    try {
      const res = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.ok) throw new Error(json.error || 'Не вдалося надіслати. Спробуйте ще раз або зателефонуйте нам.');
      form.reset();
      ok.hidden = false;
      status.textContent = note;
      ok.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    } catch (err) {
      status.textContent = err.message;
      status.classList.add('is-err');
    } finally {
      btns.forEach((b) => { b.disabled = false; });
    }
  });
})();

/* Анімації появи при прокрутці + лічильники в статистиці (лише якщо рух не вимкнено) */
(() => {
  if (!document.documentElement.classList.contains('motion') || !('IntersectionObserver' in window)) return;
  const groups = [
    '.sec .eyebrow, .sec .h2, .sec .h2 + .lead, .works__head',
    '.svc', '.mat, .tech', '.gal__li:not([hidden])', '.why__li', '.ao__dia, .ao__item',
    '.cyc__li', '.deliv, .pay', '.disc__in > *', '.rev', '.esco__img, .esco__txt', '.proto__box',
    '.faq__aside, .faq__item', '.ord__in > *', '.cnt__in > *',
  ];
  const targets = new Set();
  groups.forEach((sel) => $$(sel).forEach((el) => {
    if (el.closest('.hero, details') || targets.has(el)) return;
    const sibs = [...el.parentElement.children].filter((c) => c.matches(sel));
    el.style.setProperty('--i', String(Math.min(sibs.indexOf(el), 6)));
    el.setAttribute('data-rv', '');
    targets.add(el);
  }));
  const io = new IntersectionObserver((entries) => entries.forEach((e) => {
    if (!e.isIntersecting) return;
    const el = e.target;
    el.classList.add('in');
    io.unobserve(el);
    // Після появи прибираємо атрибут, щоб працювали звичайні hover-переходи без затримки.
    setTimeout(() => { el.removeAttribute('data-rv'); el.classList.remove('in'); el.style.removeProperty('--i'); }, 1400);
  }), { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
  targets.forEach((el) => io.observe(el));

  // Лічильники: 15+, 1200+, 30+ … рахують від нуля при першій появі статистики.
  const nums = $$('.stats__m strong, .stats__d dd').filter((el) => /\d/.test(el.textContent));
  const run = (el) => {
    const src = el.textContent;
    const m = src.match(/\d[\d\s\u00a0]*/);
    if (!m) return;
    const target = parseInt(m[0].replace(/\D/g, ''), 10);
    if (!target || target < 3) return;
    const t0 = performance.now(), dur = 1300;
    const tick = (t) => {
      const p = Math.min(1, (t - t0) / dur), eased = 1 - (1 - p) ** 3;
      el.textContent = src.replace(m[0], String(Math.round(target * eased)) + (m[0].match(/\s+$/) || [''])[0]);
      if (p < 1) requestAnimationFrame(tick); else el.textContent = src;
    };
    requestAnimationFrame(tick);
  };
  setTimeout(() => nums.forEach(run), 650);
})();
