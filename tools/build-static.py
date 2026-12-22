#!/usr/bin/env python3
"""Статична копія сайту для перегляду (GitHub Pages). Потрібен запущений локальний сервер.
Запуск: python3 tools/build-static.py http://127.0.0.1:8765 docs https://andrashchuk.github.io/zirkondan"""
import re, shutil, sys, urllib.request
from pathlib import Path
src, out, public = sys.argv[1].rstrip('/'), Path(sys.argv[2]), sys.argv[3].rstrip('/')
root = Path(__file__).resolve().parent.parent
out.mkdir(parents=True, exist_ok=True)
shutil.rmtree(out / 'assets', ignore_errors=True)  # щоб прибрані файли не лишались у копії
shutil.copytree(root / 'public/assets', out / 'assets', dirs_exist_ok=True)
DEMO = """<script>
document.addEventListener('submit',function(e){var f=e.target;if(!f.matches('[data-lead]'))return;e.preventDefault();e.stopImmediatePropagation();
var s=f.querySelector('[data-lead-status]');s.textContent='Це демо-перегляд: форма запрацює на хостингу (заявка → Telegram + email + Google Таблиця).';},true);
</script>"""
for page, name in (('', 'index.html'), ('privacy.php', 'privacy.html')):
    h = urllib.request.urlopen(f'{src}/{page}').read().decode()
    h = h.replace(src, public).replace('privacy.php', 'privacy.html').replace('href="./"', 'href="index.html"')
    if name == 'index.html':
        h = h.replace('<meta name="theme-color"', '<meta name="robots" content="noindex">\n<meta name="theme-color"', 1).replace('</head>', DEMO + '</head>', 1)
    (out / name).write_text(h, encoding='utf-8')
print('ok', out)
