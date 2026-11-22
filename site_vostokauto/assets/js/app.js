// ВостокАвто: интерактив на всех страницах.
'use strict';

const csrf = () => document.querySelector('meta[name="csrf"]')?.content || '';
const fmtRub = (v) => new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 0 }).format(Math.round(v)) + ' ₽';

// ---------- выпадающие списки, которые отправляют форму сразу ----------
document.addEventListener('change', (ev) => {
  const el = ev.target.closest('[data-autosubmit]');
  if (el && el.form) el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit();
});

// ---------- живой калькулятор ----------
// Форма с data-live-calc отправляется в api/calc.php при каждом изменении; расчёт делает PHP,
// поэтому цифры в калькуляторе, каталоге и кабинете всегда одинаковые.
function setupLiveCalc(form) {
  const scope = document.getElementById(form.dataset.liveCalc) || form;
  const out = (name) => scope.querySelector(`[data-out="${name}"]`);
  let timer = null, controller = null;

  const customFields = form.querySelector('[data-custom-city]');
  const citySelect = form.querySelector('select[name="city"]');
  const toggleCustom = () => { if (customFields) customFields.hidden = citySelect?.value !== '__custom'; };
  toggleCustom();

  async function run() {
    controller?.abort();
    controller = new AbortController();
    const total = out('total');
    total?.classList.add('updating');
    try {
      const params = new URLSearchParams(new FormData(form));
      const res = await fetch('api/calc.php?' + params, { signal: controller.signal });
      const data = await res.json();
      showErrors(form, data.errors || {});
      if (!res.ok || !data.ok) return;
      render(data.result);
      scope.dispatchEvent(new CustomEvent('calc:updated', { detail: data.result }));
    } catch (e) {
      if (e.name !== 'AbortError') console.warn(e);
    } finally {
      total?.classList.remove('updating');
    }
  }

  function render(r) {
    if (out('total')) out('total').textContent = fmtRub(r.total);
    if (out('days')) out('days').textContent = `${r.days_min}–${r.days_max} дней`;
    if (out('city')) out('city').textContent = r.input.city_label;
    if (out('age')) out('age').textContent = r.age;
    if (out('util')) {
      out('util').textContent = r.util_preferential ? 'льготный утильсбор' : 'полный утильсбор';
      out('util').className = 'badge-util ' + (r.util_preferential ? 'ok' : 'full');
    }
    const bar = out('bar');
    if (bar) {
      for (const [g, v] of Object.entries(r.groups)) {
        const seg = bar.querySelector('.seg-' + g);
        if (seg) { seg.style.width = (v / r.total * 100).toFixed(1) + '%'; seg.title = fmtRub(v); }
      }
    }
    const body = out('lines');
    if (body) {
      const groupNames = { abroad: 'Покупка и фрахт', customs: 'Таможня и утильсбор', russia: 'Расходы в России', service: 'Наши услуги' };
      body.replaceChildren();
      let last = null;
      for (const l of r.lines) {
        if (l.group !== last) {
          const tr = body.insertRow(); const th = document.createElement('th');
          th.colSpan = 2; th.textContent = `${groupNames[l.group]} — ${fmtRub(r.groups[l.group])}`;
          tr.append(th); last = l.group;
        }
        const tr = body.insertRow();
        const a = tr.insertCell(); a.textContent = l.label;
        const note = document.createElement('span'); note.className = 'note'; note.textContent = l.note; a.append(note);
        tr.insertCell().textContent = fmtRub(l.rub);
      }
    }
    if (out('rates')) out('rates').textContent = `Курс: ${r.rates.source} на ${r.rates.date}. Тарифы на ${r.as_of}.`;
  }

  form.addEventListener('input', () => { toggleCustom(); clearTimeout(timer); timer = setTimeout(run, 250); });
  form.addEventListener('change', () => { toggleCustom(); clearTimeout(timer); timer = setTimeout(run, 50); });
  form.addEventListener('submit', (ev) => { if (form.dataset.noSubmit !== undefined) { ev.preventDefault(); run(); } });
  // поля, привязанные к форме атрибутом form="...", но стоящие вне неё (карточки комплектаций)
  document.addEventListener('change', (ev) => {
    if (ev.target.form === form && !form.contains(ev.target)) { clearTimeout(timer); timer = setTimeout(run, 30); }
  });
}

function showErrors(form, errors) {
  form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
  for (const [name, msg] of Object.entries(errors)) {
    const field = form.elements[name];
    if (!field) continue;
    field.classList.add('is-invalid');
    let fb = field.parentElement.querySelector('.invalid-feedback');
    if (!fb) { fb = document.createElement('div'); fb.className = 'invalid-feedback'; field.after(fb); }
    fb.textContent = msg;
  }
}

document.querySelectorAll('form[data-live-calc]').forEach(setupLiveCalc);

// ---------- сохранить расчёт в кабинет ----------
document.addEventListener('click', async (ev) => {
  const btn = ev.target.closest('[data-save-calc]');
  if (!btn) return;
  const form = document.getElementById(btn.dataset.saveCalc);
  const status = document.getElementById(btn.dataset.status);
  btn.disabled = true;
  try {
    const res = await fetch('api/save_calc.php', {
      method: 'POST', headers: { 'X-CSRF-Token': csrf() }, body: new FormData(form),
    });
    const data = await res.json();
    if (res.status === 401) { location.href = 'login.php?next=' + encodeURIComponent(location.pathname.slice(1) + location.search); return; }
    status.textContent = data.ok ? 'Расчёт сохранён в кабинете. Курс зафиксирован на 24 часа.' : (data.error || 'Не удалось сохранить расчёт');
    if (data.ok) { const a = document.createElement('a'); a.href = 'account.php#calcs'; a.textContent = ' Открыть кабинет'; status.append(a); }
  } finally {
    btn.disabled = false;
  }
});

// ---------- избранное ----------
document.addEventListener('click', async (ev) => {
  const btn = ev.target.closest('.fav-btn, .fav-wide');
  if (!btn) return;
  ev.preventDefault();
  const res = await fetch('api/favorite.php', {
    method: 'POST', headers: { 'X-CSRF-Token': csrf(), 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ car_id: btn.dataset.car }),
  });
  if (res.status === 401) { location.href = 'login.php?next=' + encodeURIComponent(location.pathname.slice(1) + location.search); return; }
  const data = await res.json();
  if (data.ok) {
    btn.setAttribute('aria-pressed', String(data.favorite));
    if (btn.classList.contains('fav-wide')) btn.textContent = data.favorite ? 'В избранном' : 'В избранное';
    else btn.setAttribute('aria-label', data.favorite ? 'Убрать из избранного' : 'Добавить в избранное');
  }
});

// ---------- таймер фиксации курса (счётчик с ограничением по времени) ----------
function tickTimers() {
  const now = Date.now();
  document.querySelectorAll('[data-lock-until]').forEach((el) => {
    const left = Math.floor((Date.parse(el.dataset.lockUntil) - now) / 1000);
    if (left <= 0) {
      el.textContent = 'курс больше не зафиксирован — пересчитайте';
      el.classList.add('expired');
      return;
    }
    const h = Math.floor(left / 3600), m = Math.floor(left % 3600 / 60), s = left % 60;
    el.textContent = `курс зафиксирован ещё ${h}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
  });
}
if (document.querySelector('[data-lock-until]')) { tickTimers(); setInterval(tickTimers, 1000); }

// ---------- маска телефона и проверка форм ----------
document.querySelectorAll('input[type="tel"]').forEach((input) => {
  input.addEventListener('input', () => {
    let d = input.value.replace(/\D/g, '');
    if (!d) return;
    if (d[0] === '8') d = '7' + d.slice(1);
    if (d[0] !== '7') d = '7' + d;
    d = d.slice(0, 11);
    const p = [d.slice(1, 4), d.slice(4, 7), d.slice(7, 9), d.slice(9, 11)];
    input.value = '+7' + (p[0] ? ' ' + p[0] : '') + (p[1] ? ' ' + p[1] : '') + (p[2] ? '-' + p[2] : '') + (p[3] ? '-' + p[3] : '');
  });
});

document.querySelectorAll('form.needs-validation').forEach((form) => {
  form.addEventListener('submit', (ev) => {
    if (!form.checkValidity()) {
      ev.preventDefault();
      form.querySelector(':invalid')?.focus();
    }
    form.classList.add('was-validated');
  });
});

// ---------- страница машины: выбор комплектации ----------
(function trimPage() {
  const calc = document.getElementById('carCalc');
  const form = document.getElementById('carCalcForm');
  if (!calc || !form || !document.querySelector('.trim-card')) return;
  const num = (v, d = 0) => new Intl.NumberFormat('ru-RU', { maximumFractionDigits: d, minimumFractionDigits: d }).format(v);
  let lastTrim = form.querySelector('input[name="trim_id"]:checked')?.value;
  let lastPlace = '';

  calc.addEventListener('calc:updated', (ev) => {
    const r = ev.detail, t = r.trim;
    if (!t) return;
    document.querySelectorAll('[data-out="trim-name"], [data-spec="name"]').forEach((el) => { el.textContent = t.name; });
    const set = (k, v) => { const el = document.querySelector(`[data-spec="${k}"]`); if (el) el.textContent = v; };
    set('engine', `${num(t.engine_cc)} см³, ${t.fuel}`);
    set('power', `${t.power_hp} л. с.`);
    set('drive', t.drive);
    const priceEl = document.querySelector('[data-spec="price"]');
    if (priceEl) priceEl.textContent = `${num(t.price_local)} ${priceEl.dataset.sign}`;
    const list = document.querySelector('[data-spec="features"]');
    if (list) list.replaceChildren(...t.features.map((f) => Object.assign(document.createElement('li'), { textContent: f })));
    document.querySelectorAll('[data-out="city"]').forEach((el) => { el.textContent = r.input.city_label; });
    const order = document.querySelector('[data-order-link]');
    if (order) order.href = `order.php?car=${form.elements.car_id.value}&trim_id=${t.id}`;
    // адрес страницы с выбранной комплектацией - им можно поделиться
    const url = new URL(location.href); url.searchParams.set('trim_id', t.id); history.replaceState(null, '', url);

    if (String(t.id) !== String(lastTrim)) {
      lastTrim = t.id;
      document.dispatchEvent(new CustomEvent('car:trim', { detail: { tier: t.tier, model: t.model.path } }));
    }
    // сменился город или доставка - пересчитать цены во всех карточках комплектаций
    const place = form.elements.city.value + '|' + form.elements.delivery.value;
    if (place !== lastPlace) { lastPlace = place; refreshCards(); }
  });

  async function refreshCards() {
    const base = new URLSearchParams(new FormData(form));
    await Promise.all([...document.querySelectorAll('[data-trim-total]')].map(async (el) => {
      const p = new URLSearchParams(base); p.set('trim_id', el.dataset.trimTotal);
      const res = await fetch('api/calc.php?' + p);
      if (!res.ok) return;
      const { result } = await res.json();
      el.textContent = fmtRub(result.total);
      const badge = document.querySelector(`[data-trim-util="${el.dataset.trimTotal}"]`);
      if (badge) {
        badge.textContent = result.util_preferential ? 'льготный утильсбор' : 'полный утильсбор';
        badge.className = 'badge-util ' + (result.util_preferential ? 'ok' : 'full');
      }
    }));
  }
  lastPlace = form.elements.city.value + '|' + form.elements.delivery.value;
})();
