/**
 * Клиентские сценарии сайта «ЛингваНова»:
 * маршрутизация статической сборки, фильтры курсов и расписания,
 * калькулятор стоимости, тест уровня, проверка форм, демо-кабинет.
 */
(() => {
  'use strict';
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => Array.from(root.querySelectorAll(s));
  const isStatic = document.body.dataset.static === '1';
  const rub = n => n.toLocaleString('ru-RU') + ' ₽';
  const store = {
    get(k, d) { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch (e) { return d; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* хранилище недоступно */ } }
  };

  /* ---------- 1. Маршрутизация статической сборки ---------- */
  if (isStatic) {
    const meta = JSON.parse($('#page-meta')?.textContent || '{}');
    const show = () => {
      const raw = location.hash.slice(1) || 'index';
      const [page, block] = raw.split('--');
      const view = $('#view-' + page) ? page : 'index';
      $$('.view').forEach(v => { v.hidden = v.id !== 'view-' + view; });
      $$('[data-nav]').forEach(a => a.classList.toggle('active', a.dataset.nav === view && a.classList.contains('nav-link')));
      if (meta[view]) {
        document.title = meta[view].title;
        $('meta[name="description"]')?.setAttribute('content', meta[view].description);
        $('meta[name="keywords"]')?.setAttribute('content', meta[view].keywords);
      }
      const target = block ? $('#' + block) : null;
      if (target) target.scrollIntoView({ behavior: 'smooth' }); else window.scrollTo(0, 0);
      $('#mainNav')?.classList.remove('show');
    };
    window.addEventListener('hashchange', show);
    show();
  }

  /* ---------- 2. Каталог курсов: фильтр и поиск ---------- */
  const courseList = $('#courseList');
  if (courseList) {
    let lang = 'all';
    const search = $('#courseSearch');
    const apply = () => {
      const q = search.value.trim().toLowerCase();
      let shown = 0;
      $$('.course-item', courseList).forEach(el => {
        const ok = (lang === 'all' || el.dataset.lang === lang) && (!q || el.dataset.text.includes(q));
        el.hidden = !ok;
        if (ok) shown++;
      });
      $('#courseEmpty').hidden = shown > 0;
    };
    $$('[data-filter]').forEach(btn => btn.addEventListener('click', () => {
      lang = btn.dataset.filter;
      $$('[data-filter]').forEach(b => b.classList.toggle('active', b === btn));
      apply();
    }));
    search.addEventListener('input', apply);
  }

  // Переход «Записаться» из карточки курса подставляет курс в форму
  $$('[data-course]').forEach(a => a.addEventListener('click', () => {
    try { sessionStorage.setItem('ln-course', a.dataset.course); } catch (e) { /* нет хранилища */ }
    const sel = $('#e-course');
    if (sel) sel.value = a.dataset.course;
  }));
  try {
    const pre = sessionStorage.getItem('ln-course');
    if (pre && $('#e-course')) { $('#e-course').value = pre; sessionStorage.removeItem('ln-course'); }
  } catch (e) { /* нет хранилища */ }

  /* ---------- 3. Калькулятор стоимости (та же формула, что price_calculate() в PHP) ---------- */
  const calc = $('#calcForm');
  if (calc) {
    const FORMATS = { group: 650, mini: 900, individual: 1600, online: 1300 };
    const LANGS = { en: 1.0, de: 1.05, fr: 1.05, es: 1.0, zh: 1.2 };
    const recalc = () => {
      const lang = $('#c-lang').value;
      const format = $('input[name="format"]:checked', calc).value;
      const perWeek = +$('#c-week').value;
      const months = +$('#c-months').value;
      const family = $('#c-family').checked;
      const perLesson = Math.round(FORMATS[format] * LANGS[lang]);
      const lessons = perWeek * 4 * months;
      const base = perLesson * lessons;
      let rate = months >= 6 ? 0.10 : months >= 3 ? 0.05 : 0;
      if (family) rate += 0.07;
      const discount = Math.round(base * rate);
      const total = base - discount;
      $('#weekOut').textContent = perWeek;
      $('#monthsOut').textContent = months;
      $('#rLesson').textContent = rub(perLesson);
      $('#rLessons').textContent = lessons;
      $('#rBase').textContent = rub(base);
      $('#rDiscount').textContent = '−' + rub(discount);
      $('#rTotal').textContent = rub(total);
      $('#rMonth').textContent = rub(Math.round(total / months));
      store.set('ln-calc', { lang, format, perWeek, months, family });
      $('#calcEnroll').dataset.summary =
        `Расчёт: ${$('#c-lang').selectedOptions[0].text}, ${$('label[for="f-' + format + '"]').textContent}, ` +
        `${perWeek} зан./нед., ${months} мес. — ${rub(total)}`;
    };
    // восстановление последнего расчёта
    const saved = store.get('ln-calc', null);
    if (saved && !location.search) {
      $('#c-lang').value = saved.lang;
      const r = $('#f-' + saved.format); if (r) r.checked = true;
      $('#c-week').value = saved.perWeek; $('#c-months').value = saved.months;
      $('#c-family').checked = saved.family;
    }
    calc.addEventListener('input', recalc);
    calc.addEventListener('change', recalc);
    $('#calcEnroll').addEventListener('click', e => {
      const c = $('#e-comment');
      if (c && !c.value) c.value = e.currentTarget.dataset.summary || '';
      try { sessionStorage.setItem('ln-comment', e.currentTarget.dataset.summary || ''); } catch (err) { /* нет хранилища */ }
    });
    recalc();
  }
  try {
    const pc = sessionStorage.getItem('ln-comment');
    if (pc && $('#e-comment') && !$('#e-comment').value) { $('#e-comment').value = pc; sessionStorage.removeItem('ln-comment'); }
  } catch (e) { /* нет хранилища */ }

  /* ---------- 4. Тест уровня английского ---------- */
  const quiz = $('#quiz');
  if (quiz) {
    const total = +quiz.dataset.total;
    const qs = $$('.quiz-q', quiz);
    let step = 0, score = 0;
    const LEVELS = [
      [3, 'A1', 'Начальный уровень. Рекомендуем курс «Общий английский» с уровня A1 — уже через месяц вы сможете рассказать о себе.'],
      [5, 'A2', 'Элементарный уровень. Подойдёт «Общий английский» A2: закрепим времена и расширим словарь для бытовых ситуаций.'],
      [8, 'B1', 'Средний уровень. Рекомендуем «Общий английский» B1 и разговорный клуб, чтобы снять языковой барьер.'],
      [10, 'B2', 'Выше среднего. Вам подойдут деловой английский или подготовка к IELTS.'],
      [12, 'C1', 'Продвинутый уровень. Рекомендуем подготовку к IELTS и разговорный клуб для поддержания беглости.']
    ];
    const render = () => {
      qs.forEach((q, i) => { q.hidden = i !== step; });
      $('#quizBar').style.width = (step / total * 100) + '%';
      $('#quizCount').textContent = step < total ? `Вопрос ${step + 1} из ${total}` : 'Тест завершён';
      if (step >= total) {
        const [, level, text] = LEVELS.find(([max]) => score <= max);
        $('#quizLevel').textContent = level;
        $('#quizText').textContent = `Правильных ответов: ${score} из ${total}. ${text}`;
        $('#quizResult').hidden = false;
        store.set('ln-test', { level, score, date: new Date().toLocaleDateString('ru-RU') });
        if ($('#quizSaveLevel')) { $('#quizSaveLevel').value = level; $('#quizSaveScore').value = score; }
      } else {
        $('#quizResult').hidden = true;
      }
    };
    quiz.addEventListener('click', e => {
      const opt = e.target.closest('.quiz-opt');
      if (!opt) return;
      const q = opt.closest('.quiz-q');
      if (+opt.dataset.v === +q.dataset.a) score++;
      step++;
      render();
    });
    $('#quizRestart').addEventListener('click', () => { step = 0; score = 0; render(); });
    render();
  }

  /* ---------- 5. Фильтр расписания ---------- */
  const sched = $('#scheduleTable');
  if (sched) {
    let day = 'all';
    const apply = () => {
      const lang = $('#sLang').value;
      let shown = 0;
      $$('tbody tr', sched).forEach(tr => {
        const ok = (lang === 'all' || tr.dataset.lang === lang) && (day === 'all' || tr.dataset.day === day);
        tr.hidden = !ok;
        if (ok) shown++;
      });
      $('#scheduleEmpty').hidden = shown > 0;
    };
    $('#sLang').addEventListener('change', apply);
    $$('[data-day]').forEach(b => b.addEventListener('click', () => {
      day = b.dataset.day;
      $$('[data-day]').forEach(x => x.classList.toggle('active', x === b));
      apply();
    }));
  }

  /* ---------- 6. Форма заявки: маска телефона и проверка ---------- */
  const enroll = $('#enroll');
  if (enroll) {
    const phone = $('#e-phone');
    phone.addEventListener('input', () => {
      let d = phone.value.replace(/\D/g, '');
      if (d.startsWith('8')) d = '7' + d.slice(1);
      if (d && !d.startsWith('7')) d = '7' + d;
      d = d.slice(0, 11);
      const p = [d.slice(1, 4), d.slice(4, 7), d.slice(7, 9), d.slice(9, 11)];
      phone.value = d ? '+7' + (p[0] ? ' (' + p[0] : '') + (p[1] ? ') ' + p[1] : '') + (p[2] ? '-' + p[2] : '') + (p[3] ? '-' + p[3] : '') : '';
    });
    const rules = {
      'e-name': el => el.value.trim().length >= 2,
      'e-phone': el => el.value.replace(/\D/g, '').length === 11,
      'e-email': el => !el.value || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value),
      'e-agree': el => el.checked
    };
    const check = el => { const ok = rules[el.id](el); el.classList.toggle('is-invalid', !ok); return ok; };
    // Ошибка снимается сразу при исправлении поля; полная проверка — при отправке.
    // (Проверка по blur сдвигала кнопку «Отправить» в момент клика.)
    Object.keys(rules).forEach(id => {
      const el = $('#' + id);
      el.addEventListener(el.type === 'checkbox' ? 'change' : 'input', () => {
        if (el.classList.contains('is-invalid')) check(el);
      });
    });
    enroll.addEventListener('submit', e => {
      const ok = Object.keys(rules).map(id => check($('#' + id))).every(Boolean);
      if (!ok) { e.preventDefault(); $('.is-invalid', enroll)?.focus(); return; }
      if (isStatic) {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(enroll));
        const list = store.get('ln-requests', []);
        list.push({ date: new Date().toLocaleString('ru-RU'), name: data.name, phone: data.phone, email: data.email, course: data.course, status: 'новая' });
        store.set('ln-requests', list);
        const okBox = $('#enrollOk');
        okBox.textContent = `Спасибо, ${data.name}! Заявка проверена и сохранена (демо-режим).`;
        okBox.hidden = false;
        enroll.reset();
        okBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  }

  /* ---------- 7. Демо-кабинет для статической сборки ---------- */
  if (isStatic && $('#authBox')) {
    const box = $('#authBox'), cab = $('#demoCabinet');
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const hash = s => Array.from(s).reduce((h, c) => (h * 31 + c.charCodeAt(0)) >>> 0, 7).toString(16);
    const draw = () => {
      const me = store.get('ln-session', null);
      const user = me && store.get('ln-users', {})[me];
      box.hidden = !!user; cab.hidden = !user;
      if (!user) return;
      const test = store.get('ln-test', null);
      const reqs = store.get('ln-requests', []);
      cab.innerHTML = `
        <div class="row g-4"><div class="col-lg-4"><div class="contact-card">
          <h2 class="h4">Профиль</h2>
          <dl class="contact-list"><div><dt>Имя</dt><dd>${esc(user.name)}</dd></div>
          <div><dt>E-mail</dt><dd>${esc(user.email)}</dd></div>
          <div><dt>Уровень по тесту</dt><dd>${test ? esc(test.level) + ' (' + test.score + ' из 12, ' + esc(test.date) + ')' : 'тест не пройден — <a href="#test">пройти</a>'}</dd></div></dl>
          <button class="btn btn-outline-primary" type="button" id="demoLogout">Выйти</button></div></div>
          <div class="col-lg-8"><h2 class="h4">Мои заявки</h2>
          ${reqs.length ? `<table class="table stack"><thead><tr><th>Дата</th><th>Курс</th><th>Статус</th></tr></thead><tbody>
            ${reqs.map(r => `<tr><td>${esc(r.date)}</td><td>${esc(r.course || 'консультация')}</td><td>${esc(r.status)}</td></tr>`).join('')}</tbody></table>`
            : '<p>Заявок пока нет. <a href="#contacts--enroll">Записаться на пробный урок</a>.</p>'}
          </div></div>`;
      $('#demoLogout').addEventListener('click', () => { store.set('ln-session', null); draw(); });
    };
    $$('.auth-form').forEach(f => f.addEventListener('submit', e => {
      e.preventDefault();
      const d = Object.fromEntries(new FormData(f));
      const msg = $('.auth-msg', f);
      const users = store.get('ln-users', {});
      const email = (d.email || '').trim().toLowerCase();
      if (d.action === 'register') {
        if ((d.name || '').trim().length < 2 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { msg.textContent = 'Проверьте имя и e-mail.'; return; }
        if ((d.password || '').length < 8 || d.password !== d.password2) { msg.textContent = 'Пароль не короче 8 символов, пароли должны совпадать.'; return; }
        if (users[email]) { msg.textContent = 'Такой e-mail уже зарегистрирован.'; return; }
        users[email] = { name: d.name.trim(), email, hash: hash(email + d.password) };
        store.set('ln-users', users);
      } else if (!users[email] || users[email].hash !== hash(email + d.password)) {
        msg.textContent = 'Неверный e-mail или пароль.'; return;
      }
      store.set('ln-session', email);
      f.reset(); msg.textContent = '';
      draw();
    }));
    window.addEventListener('hashchange', () => { if (location.hash === '#cabinet') draw(); });
    draw();
  }

  /* ---------- 8. Кнопка «Наверх» и подписи ячеек таблиц для телефона ---------- */
  const up = $('.to-top');
  window.addEventListener('scroll', () => { up.hidden = window.scrollY < 600; }, { passive: true });
  up.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

  const label = () => $$('.stack td:not([data-l])').forEach(c => {
    let i = 0, p = c; while ((p = p.previousElementSibling)) i += p.colSpan;
    c.dataset.l = c.closest('table').rows[0].cells[i]?.textContent || '';
  });
  label();
  const mo = new MutationObserver(label);
  mo.observe(document.body, { childList: true, subtree: true });
})();
