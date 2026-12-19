/**
 * Zirkondan — приймач заявок із сайту в Google Таблицю.
 * Вставте цей код у: Таблиця → Розширення → Apps Script.
 * SECRET має збігатися з полем «Секретне слово» в адмінці сайту (Налаштування).
 */
const SECRET = 'ЗАМІНІТЬ_НА_ДОВГИЙ_ВИПАДКОВИЙ_РЯДОК';
const SHEET_NAME = 'Заявки';
const HEADERS = ['Дата', 'Тип заявки', 'Ім\'я', 'Телефон', 'Коментар', 'Файли', 'Сторінка', 'Статус'];

function doPost(e) {
  let data;
  try { data = JSON.parse(e.postData.contents); } catch (err) { return out({ ok: false, error: 'bad json' }); }
  if (!data || data.secret !== SECRET) return out({ ok: false, error: 'forbidden' });

  const lock = LockService.getScriptLock();
  lock.waitLock(10000);
  try {
    const sh = sheet_();
    const clean = v => {
      v = String(v == null ? '' : v).slice(0, 5000);
      return /^[=+\-@]/.test(v) ? "'" + v : v; // захист від формул у клітинках
    };
    sh.appendRow([
      clean(data.date), clean(data.intent), clean(data.name), clean(data.phone),
      clean(data.message), clean(data.files), clean(data.page), 'Нова'
    ]);
  } finally {
    lock.releaseLock();
  }
  return out({ ok: true });
}

function doGet() { return out({ ok: true, service: 'zirkondan-leads' }); }

function sheet_() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  let sh = ss.getSheetByName(SHEET_NAME);
  if (!sh) {
    sh = ss.insertSheet(SHEET_NAME);
    sh.appendRow(HEADERS);
    sh.setFrozenRows(1);
    sh.getRange(1, 1, 1, HEADERS.length).setFontWeight('bold').setBackground('#F3EEE3');
    sh.setColumnWidths(1, HEADERS.length, 170);
    sh.setColumnWidth(5, 320);
    sh.getRange('H2:H').setDataValidation(
      SpreadsheetApp.newDataValidation().requireValueInList(['Нова', 'В роботі', 'Закрита', 'Спам']).build()
    );
  }
  return sh;
}

/** Запустіть один раз вручну, щоб створити аркуш і надати дозволи. */
function setup() { sheet_(); }

function out(o) {
  return ContentService.createTextOutput(JSON.stringify(o)).setMimeType(ContentService.MimeType.JSON);
}
