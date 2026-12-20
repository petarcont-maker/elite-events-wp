(function () {
  'use strict';

  const cfg = window.EE_COCKPIT || { restUrl: '/wp-json/elite-events/v1', homeUrl: '/', nonce: '', mode: 'frontend', data: {} };
  const D = cfg.data || {};
  const EVENTS = D.events || [];
  const MENUS = D.menus || [];
  const THEMES = D.themes || [];
  const MUSIC = D.music || [];
  const STATUSES = D.statuses || ['Нова', 'Во разговор', 'Потврдена', 'Платена капара', 'Завршена', 'Откажана'];

  const TABS = [
    ['pregled', 'Преглед'],
    ['klienti', 'Клиенти'],
    ['naracki', 'Нарачки'],
    ['prasanja', 'Прашања'],
    ['aktivnost', 'Активност']
  ];

  const ACT_LABELS = {
    register: 'отвори профил',
    login: 'се најави',
    plan_sent: 'испрати план',
    inquiry: 'испрати прашање'
  };

  const MON = ['јан', 'фев', 'мар', 'апр', 'мај', 'јун', 'јул', 'авг', 'сеп', 'окт', 'ное', 'дек'];

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function fmtDate(val) {
    if (!val) return '–';
    const d = new Date(val);
    if (isNaN(d.getTime())) return String(val);
    return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear();
  }

  function fmtDateTime(val) {
    const d = new Date(val);
    if (isNaN(d.getTime())) return '–';
    return fmtDate(val) + ', ' + String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
  }

  function ago(ts, now) {
    if (!ts) return '–';
    const mins = Math.round((now - ts) / 60000);
    if (mins < 1) return 'сега';
    if (mins < 60) return 'пред ' + mins + ' мин';
    const hrs = Math.round(mins / 60);
    return hrs < 24 ? 'пред ' + hrs + ' ч' : 'пред ' + Math.round(hrs / 24) + ' д';
  }

  function fmtDen(n) {
    return (Number(n) || 0).toLocaleString('de-DE') + ' ден.';
  }

  function eventName(slug) {
    const e = EVENTS.find((x) => x.slug === slug);
    return (e && e.name) || slug || '–';
  }

  function menuPrice(id) {
    const m = MENUS.find((x) => x.id === id);
    return m ? (m.priceNum || parseInt(String(m.price).replace(/\D/g, ''), 10) || 0) : 0;
  }

  function menuObj(id) {
    return MENUS.find((x) => x.id === id) || null;
  }

  function apiHeaders() {
    const h = { 'Content-Type': 'application/json' };
    if (cfg.nonce) h['X-WP-Nonce'] = cfg.nonce;
    return h;
  }

  function mount(root) {
    let data = null;
    let authed = null; // null = loading, false = needs login, true = authed
    let tab = 'pregled';
    let selectedEmail = null;
    let loginErr = '';
    let detailStatus = '';
    let detailNote = '';
    let savedFlash = false;

    async function load() {
      try {
        const res = await fetch(cfg.restUrl + '/owner/data', {
          cache: 'no-store',
          credentials: 'same-origin',
          headers: cfg.nonce ? { 'X-WP-Nonce': cfg.nonce } : {}
        });
        if (res.status === 401 || res.status === 403) {
          authed = false;
          data = null;
          render();
          return;
        }
        data = await res.json();
        authed = true;
        render();
      } catch (e) {
        authed = false;
        render();
      }
    }

    function compute() {
      const ownerMap = Object.fromEntries((data.owner || []).map((o) => [o.email, o]));
      const planMap = Object.fromEntries((data.plans || []).map((p) => [p.email, p]));
      const orders = (data.plans || [])
        .filter((p) => p.status === 'sent' || p.status === 'changed')
        .map((p) =>
          Object.assign({}, p, {
            owner: ownerMap[p.email] || { status: 'Нова', note: '' },
            value: (p.guestsGoal || 0) * menuPrice(p.menu)
          })
        )
        .sort((a, b) => (b.sentAt || '').localeCompare(a.sentAt || ''));

      const active = orders.filter((o) => o.owner.status !== 'Откажана');
      const todayIso = new Date().toISOString().slice(0, 10);
      return {
        ownerMap,
        planMap,
        orders,
        online: (data.users || []).filter((u) => data.now - (u.lastSeen || 0) < 300000),
        newOrders: orders.filter((o) => o.owner.status === 'Нова').length,
        revenue: active.reduce((sum, o) => sum + o.value, 0),
        upcoming: active
          .filter((o) => o.date && o.date >= todayIso)
          .sort((a, b) => a.date.localeCompare(b.date))
          .slice(0, 5)
      };
    }

    function renderActivity(items, now) {
      if (!items || !items.length) return '<p class="note">Нема активност.</p>';
      return (
        '<ul class="kp-feed">' +
        items
          .map(
            (a) =>
              '<li><span class="kp-tag t-' + esc(a.type) + '"></span>' +
              '<span><b>' + esc(a.who || a.email) + '</b> ' + esc(ACT_LABELS[a.type] || a.type) + (a.date ? ' · ' + esc(fmtDate(a.date)) : '') + '</span>' +
              '<span class="note">' + esc(ago(a.t, now)) + '</span></li>'
          )
          .join('') +
        '</ul>'
      );
    }

    function openOrder(email, orders) {
      selectedEmail = email;
      const ord = orders.find((o) => o.email === email);
      if (ord) {
        detailStatus = ord.owner.status || 'Нова';
        detailNote = ord.owner.note || '';
      }
      savedFlash = false;
      render();
    }

    function render() {
      if (authed === false) {
        root.innerHTML =
          '<div class="kp-login"><form id="ee-kp-login">' +
          '<div class="kp-logo">ELITE EVENTS</div>' +
          '<span class="eyebrow">Кокпит на сопственикот</span>' +
          '<input name="password" type="password" class="input" placeholder="Лозинка" autofocus required/>' +
          (loginErr ? '<p class="err">' + esc(loginErr) + '</p>' : '') +
          '<button class="btn">Влез</button>' +
          '<a href="' + esc(cfg.homeUrl) + '" class="note">Назад кон сајтот</a>' +
          '</form></div>';

        const f = root.querySelector('#ee-kp-login');
        f.addEventListener('submit', async (e) => {
          e.preventDefault();
          const pass = f.password.value;
          const res = await fetch(cfg.restUrl + '/owner/login', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ password: pass })
          });
          if (res.ok) {
            loginErr = '';
            load();
          } else {
            loginErr = 'Погрешна лозинка.';
            render();
          }
        });
        return;
      }

      if (!data) {
        root.innerHTML = '<div class="kp-loading">Се вчитува...</div>';
        return;
      }

      const w = compute();
      const badges = { naracki: w.newOrders, prasanja: (data.inquiries || []).length };

      let mainHtml = '';

      if (tab === 'pregled') {
        const upHtml = !w.upcoming.length
          ? '<p class="note">Сè уште нема закажани настани.</p>'
          : w.upcoming
              .map((o) => {
                const m = menuObj(o.menu);
                return (
                  '<button type="button" class="kp-row" data-open-order="' + esc(o.email) + '">' +
                  '<span class="kp-date">' + esc(fmtDate(o.date)) + '</span>' +
                  '<span>' + esc(eventName(o.type)) + ' · ' + esc(o.name) + '<br/><small>' + esc(o.guestsGoal) + ' гости · ' + esc(m ? m.name : '') + '</small></span>' +
                  '<span class="kp-pill s' + STATUSES.indexOf(o.owner.status) + '">' + esc(o.owner.status) + '</span>' +
                  '</button>'
                );
              })
              .join('');

        mainHtml =
          '<div class="kp-kpis">' +
          '<div><span>Клиенти</span><b>' + data.users.length + '</b></div>' +
          '<div><span>Онлајн сега</span><b>' + w.online.length + '</b><em>' + esc(w.online.map((u) => u.name).join(', ') || 'никој') + '</em></div>' +
          '<div><span>Нарачки</span><b>' + w.orders.length + '</b><em>' + w.newOrders + ' нови</em></div>' +
          '<div><span>Прашања</span><b>' + data.inquiries.length + '</b></div>' +
          '<div><span>Проценет промет</span><b>' + esc(fmtDen(w.revenue)) + '</b><em>гости × мени, без откажани</em></div>' +
          '</div>' +
          '<div class="kp-two">' +
          '<div class="kp-card"><h3>Следни настани</h3>' + upHtml + '</div>' +
          '<div class="kp-card"><h3>Последна активност</h3>' + renderActivity((data.activity || []).slice(0, 8), data.now) + '</div>' +
          '</div>';
      } else if (tab === 'klienti') {
        const rows = (data.users || [])
          .slice()
          .sort((a, b) => (b.lastSeen || 0) - (a.lastSeen || 0))
          .map((u) => {
            const p = w.planMap[u.email];
            const isOn = data.now - (u.lastSeen || 0) < 300000;
            const pLabel = !p ? '–' : p.status === 'sent' ? 'Испратен' : p.status === 'changed' ? 'Изменет' : 'Нацрт';
            return (
              '<tr>' +
              '<td><span class="kp-dot ' + (isOn ? 'on' : '') + '" title="' + (isOn ? 'онлајн' : '') + '"></span></td>' +
              '<td>' + esc(u.name) + '<br/><span class="note">' + esc(u.email) + '</span></td>' +
              '<td>' + esc(fmtDate(u.createdAt)) + '</td>' +
              '<td>' + esc(ago(u.lastLogin, data.now)) + '</td>' +
              '<td>' + (u.logins || 0) + '</td>' +
              '<td>' + (isOn ? 'онлајн' : esc(ago(u.lastSeen, data.now))) + (u.lastPage ? '<br/><span class="note">' + esc(u.lastPage) + '</span>' : '') + '</td>' +
              '<td>' + pLabel + '</td>' +
              '<td>' + (p && p.date ? esc(fmtDate(p.date)) : '–') + '</td>' +
              '</tr>'
            );
          })
          .join('');

        mainHtml =
          '<div class="kp-card kp-scroll"><table class="table"><thead><tr>' +
          '<th></th><th>Клиент</th><th>Профил од</th><th>Последна најава</th><th>Најави</th><th>Последно видено</th><th>План</th><th>Датум</th>' +
          '</tr></thead><tbody>' + rows + '</tbody></table></div>';
      } else if (tab === 'naracki') {
        const ord = selectedEmail ? w.orders.find((o) => o.email === selectedEmail) : null;
        if (ord) {
          const m = menuObj(ord.menu);
          const th = THEMES.find((x) => x.id === ord.theme);
          const mu = MUSIC.find((x) => x[0] === ord.music);
          const tIdx = (id) => (ord.tables || []).findIndex((t) => t.id === id) + 1;
          const guests = ord.guests || [];
          const diet = ord.diet || {};
          const kvs = [
            ['Настан', eventName(ord.type) + (ord.title ? ' · ' + ord.title : '')],
            ['Датум и време', fmtDate(ord.date) + ' · ' + (ord.start || '') + '–' + (ord.end || '')],
            ['Гости', guests.length + ' внесени од ' + ord.guestsGoal + ' · ' + guests.filter((g) => g.rsvp === 'доаѓа').length + ' потврдени'],
            ['Мени', (m ? m.name + ' · ' + m.price : '–')],
            ['Пијалоци', (ord.drinks || []).join(', ') || '–'],
            ['Посебна исхрана', 'Вегетаријанци ' + (diet.veg || 0) + ' · Вегани ' + (diet.vegan || 0) + ' · Деца ' + (diet.kids || 0) + (diet.allergy ? ' · Алергии: ' + diet.allergy : '')],
            ['Музика', (mu ? mu[1] : '–') + (ord.firstSong ? ' · Прва песна: ' + ord.firstSong : '')],
            ['Тема', (th ? th.name : '–') + (ord.flowers ? ' · Цвеќе: ' + ord.flowers : '')],
            ['Декор', ord.decorNotes || '–'],
            ['Маси', (ord.tables || []).filter((t) => t.seats).length + ' маси'],
            ['Испратено', ord.sentAt ? fmtDateTime(ord.sentAt) : '–']
          ];

          const tlHtml =
            ord.timeline && ord.timeline.length
              ? '<h3 style="margin-top:28px">Програма</h3>' +
                ord.timeline.map((it) => '<div class="kp-kv"><span>' + esc(it.t) + '</span><span>' + esc(it.what) + '</span></div>').join('')
              : '';

          const gRows = guests
            .map(
              (g, i) =>
                '<tr><td>' + (i + 1) + '</td><td>' + esc(g.first) + ' ' + esc(g.last) + '</td><td>' + esc(g.group || '–') + '</td>' +
                '<td>' + (g.table ? 'Маса ' + tIdx(g.table) : '–') + '</td><td>' + esc(g.rsvp) + '</td></tr>'
            )
            .join('');

          mainHtml =
            '<button type="button" class="kp-back" id="ee-kp-back">← Сите нарачки</button>' +
            '<div class="kp-two wide">' +
            '<div class="kp-card">' +
            '<span class="eyebrow">' + esc(ord.email) + '</span>' +
            '<h2>' + esc(ord.name) + '</h2>' +
            kvs.map(([k, v]) => '<div class="kp-kv"><span>' + esc(k) + '</span><span>' + esc(v) + '</span></div>').join('') +
            tlHtml +
            '</div>' +
            '<div class="kp-card">' +
            '<h3>Статус</h3>' +
            '<div class="chips" style="margin-top:12px">' +
            STATUSES.map((st) => '<button type="button" class="chip ' + (detailStatus === st ? 'on' : '') + '" data-st="' + esc(st) + '">' + esc(st) + '</button>').join('') +
            '</div>' +
            '<label class="note" style="display:block;margin-top:18px">Белешка (само за вас)</label>' +
            '<textarea id="ee-kp-note" class="input" rows="4" placeholder="Капара, разговори, посебни барања...">' + esc(detailNote) + '</textarea>' +
            '<button type="button" id="ee-kp-save" class="btn" style="margin-top:12px">' + (savedFlash ? 'Зачувано' : 'Зачувај') + '</button>' +
            '<h3 style="margin-top:32px">Вредност</h3>' +
            '<p class="kp-big">' + esc(fmtDen(ord.value)) + '</p>' +
            '<p class="note">' + esc(ord.guestsGoal) + ' гости × ' + esc(m ? m.price : '') + '</p>' +
            '</div></div>' +
            '<div class="kp-card kp-scroll" style="margin-top:20px"><h3>Листа на гости (' + guests.length + ')</h3>' +
            '<table class="table"><thead><tr><th>#</th><th>Име и презиме</th><th>Група</th><th>Маса</th><th>Потврда</th></tr></thead><tbody>' +
            gRows +
            '</tbody></table></div>';
        } else {
          const rows = w.orders
            .map((o) => {
              const m = menuObj(o.menu);
              return (
                '<tr class="kp-click" data-open-order="' + esc(o.email) + '">' +
                '<td>' + esc(o.name) + '<br/><span class="note">' + esc(o.email) + '</span></td>' +
                '<td>' + esc(eventName(o.type)) + (o.title ? '<br/><span class="note">' + esc(o.title) + '</span>' : '') + '</td>' +
                '<td>' + esc(fmtDate(o.date)) + '<br/><span class="note">' + esc(o.start) + '–' + esc(o.end) + '</span></td>' +
                '<td>' + ((o.guests && o.guests.length) || 0) + ' / ' + esc(o.guestsGoal) + '</td>' +
                '<td>' + esc(m ? m.name : '–') + '</td>' +
                '<td>' + esc(fmtDen(o.value)) + '</td>' +
                '<td><span class="kp-pill s' + STATUSES.indexOf(o.owner.status) + '">' + esc(o.owner.status) + '</span>' + (o.status === 'changed' ? '<br/><span class="note">изменет</span>' : '') + '</td>' +
                '<td>→</td></tr>'
              );
            })
            .join('');

          mainHtml =
            '<div class="kp-card kp-scroll"><table class="table"><thead><tr>' +
            '<th>Клиент</th><th>Настан</th><th>Датум</th><th>Гости</th><th>Мени</th><th>Вредност</th><th>Статус</th><th></th>' +
            '</tr></thead><tbody>' + rows + '</tbody></table>' +
            (!w.orders.length ? '<p class="note" style="padding:20px">Сè уште нема испратени планови.</p>' : '') +
            '</div>';
        }
      } else if (tab === 'prasanja') {
        const rows = (data.inquiries || [])
          .map(
            (q) =>
              '<tr>' +
              '<td>' + esc(ago(q.t, data.now)) + '</td>' +
              '<td>' + esc(q.name) + '</td>' +
              '<td><a href="mailto:' + esc(q.email) + '">' + esc(q.email) + '</a>' + (q.phone ? '<br/><a href="tel:' + esc(q.phone) + '">' + esc(q.phone) + '</a>' : '') + '</td>' +
              '<td>' + esc(q.event) + '</td>' +
              '<td>' + (q.date ? esc(fmtDate(q.date)) : '–') + '</td>' +
              '<td style="max-width:320px">' + esc(q.message) + '</td></tr>'
          )
          .join('');

        mainHtml =
          '<div class="kp-card kp-scroll"><table class="table"><thead><tr>' +
          '<th>Испратено</th><th>Име</th><th>Контакт</th><th>Настан</th><th>Датум</th><th>Порака</th>' +
          '</tr></thead><tbody>' + rows + '</tbody></table>' +
          (!data.inquiries.length ? '<p class="note" style="padding:20px">Сè уште нема прашања од контакт формата.</p>' : '') +
          '</div>';
      } else if (tab === 'aktivnost') {
        mainHtml = '<div class="kp-card">' + renderActivity(data.activity || [], data.now) + '</div>';
      }

      const tabTitle = (TABS.find((t) => t[0] === tab) || ['', ''])[1];
      const timeStr = (fmtDateTime(data.now).split(', ')[1]) || '';

      root.innerHTML =
        '<div class="kp">' +
        '<aside class="kp-side">' +
        '<div class="kp-logo">ELITE EVENTS</div>' +
        '<span class="kp-sub">Кокпит</span>' +
        '<nav>' +
        TABS.map(
          ([k, label]) =>
            '<button type="button" class="' + (tab === k ? 'on' : '') + '" data-tab="' + k + '">' +
            esc(label) + (badges[k] ? '<i>' + badges[k] + '</i>' : '') + '</button>'
        ).join('') +
        '</nav>' +
        '<div class="kp-foot">' +
        '<a href="' + esc(cfg.homeUrl) + '" target="' + (cfg.mode === 'wp-admin' ? '_blank' : '_self') + '">Кон сајтот</a>' +
        (cfg.mode === 'frontend' ? '<button type="button" id="ee-kp-logout">Одјава</button>' : '') +
        '</div></aside>' +
        '<section class="kp-main">' +
        '<header class="kp-head"><h1>' + esc(tabTitle) + '</h1><span class="note">Се освежува на секои 20 секунди · ' + esc(timeStr) + '</span></header>' +
        mainHtml +
        '</section></div>';

      // Bindings
      root.querySelectorAll('[data-tab]').forEach((b) => {
        b.addEventListener('click', () => {
          tab = b.getAttribute('data-tab');
          selectedEmail = null;
          render();
        });
      });

      root.querySelectorAll('[data-open-order]').forEach((el) => {
        el.addEventListener('click', () => {
          tab = 'naracki';
          openOrder(el.getAttribute('data-open-order'), w.orders);
        });
      });

      const backBtn = root.querySelector('#ee-kp-back');
      if (backBtn) backBtn.addEventListener('click', () => { selectedEmail = null; render(); });

      root.querySelectorAll('[data-st]').forEach((b) => {
        b.addEventListener('click', () => {
          detailStatus = b.getAttribute('data-st');
          render();
        });
      });

      const noteEl = root.querySelector('#ee-kp-note');
      if (noteEl) noteEl.addEventListener('input', (e) => { detailNote = e.target.value; });

      const saveBtn = root.querySelector('#ee-kp-save');
      if (saveBtn) {
        saveBtn.addEventListener('click', async () => {
          await fetch(cfg.restUrl + '/owner/update', {
            method: 'POST',
            credentials: 'same-origin',
            headers: apiHeaders(),
            body: JSON.stringify({ email: selectedEmail, status: detailStatus, note: detailNote })
          });
          savedFlash = true;
          await load();
          setTimeout(() => { savedFlash = false; render(); }, 1800);
        });
      }

      const logoutBtn = root.querySelector('#ee-kp-logout');
      if (logoutBtn) {
        logoutBtn.addEventListener('click', async () => {
          await fetch(cfg.restUrl + '/owner/login', { method: 'DELETE', credentials: 'same-origin' });
          authed = false;
          data = null;
          render();
        });
      }
    }

    load();
    setInterval(load, 20000);
  }

  document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('ee-kokpit-root');
    if (root) mount(root);
  });
})();
