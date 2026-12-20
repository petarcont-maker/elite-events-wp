(function () {
  'use strict';

  const cfg = window.EE_CONFIG || { restUrl: '/wp-json/elite-events/v1', homeUrl: '', imgBase: '/img/', data: {} };
  const D = cfg.data || {};
  const EVENTS = D.events || [];
  const ROOMS = D.rooms || [];
  const LAYOUTS = D.layouts || [];
  const GALLERY = D.gallery || [];
  const MENUS = D.menus || [];
  const THEMES = D.themes || [];
  const MUSIC = D.music || [];
  const DRINKS = D.drinks || [];

  const SESSION_KEY = 'ee_session';
  const planKey = (email) => 'ee_plan_' + email;

  function img(file) {
    if (!file) return '';
    if (file.startsWith('http') || file.startsWith('/')) return file;
    return cfg.imgBase + file;
  }

  function url(path) {
    const base = (cfg.homeUrl || '').replace(/\/$/, '');
    return base + (path.startsWith('/') ? path : '/' + path);
  }

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function getStore(k, fallback) {
    try {
      const v = JSON.parse(localStorage.getItem(k));
      return v !== null && v !== undefined ? v : fallback;
    } catch (e) {
      return fallback;
    }
  }

  function setStore(k, v) {
    try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {}
  }

  function getSession() {
    const s = getStore(SESSION_KEY, null);
    return s && s.token ? s : null;
  }

  function clearSession() {
    try { localStorage.removeItem(SESSION_KEY); } catch (e) {}
  }

  function defaultPlan() {
    return {
      type: 'svadbi',
      date: '',
      start: '18:00',
      end: '01:00',
      guestsGoal: 120,
      title: '',
      guests: [],
      tables: [],
      menu: 'klasik',
      diet: { veg: 0, vegan: 0, kids: 0, allergy: '' },
      drinks: [],
      music: 'dj',
      firstSong: '',
      playlist: '',
      theme: 'klasicno',
      flowers: '',
      decorNotes: '',
      timeline: [
        { t: '18:00', what: 'Пречек на гостите' },
        { t: '19:00', what: 'Вечера' }
      ],
      status: 'draft',
      sentAt: null,
      updatedAt: 0
    };
  }

  function loadLocalPlan(email) {
    return Object.assign(defaultPlan(), getStore(planKey(email), {}));
  }

  let saveTimer = null;
  function savePlan(email, plan, immediate) {
    const next = Object.assign({}, plan, { updatedAt: Date.now() });
    setStore(planKey(email), next);
    const s = getSession();
    if (!s || s.email !== email) return;
    clearTimeout(saveTimer);
    const push = () => {
      fetch(cfg.restUrl + '/plan', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, token: s.token, name: s.name, plan: next })
      }).catch(() => {});
    };
    if (immediate || (plan.status === 'sent' && plan.sentAt && Date.now() - new Date(plan.sentAt).getTime() < 3000)) {
      push();
    } else {
      saveTimer = setTimeout(push, 900);
    }
  }

  async function fetchRemotePlan(session) {
    try {
      const res = await fetch(
        cfg.restUrl + '/plan?email=' + encodeURIComponent(session.email) + '&token=' + encodeURIComponent(session.token),
        { cache: 'no-store' }
      );
      if (!res.ok) return null;
      const data = await res.json();
      return data.plan || null;
    } catch (e) {
      return null;
    }
  }

  function pingPresence() {
    const s = getSession();
    if (!s) return;
    const last = getStore('ee_ping', 0);
    if (Date.now() - last < 60000) return;
    setStore('ee_ping', Date.now());
    fetch(cfg.restUrl + '/ping', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: s.email, token: s.token, page: window.location.pathname })
    }).catch(() => {});
  }

  function isBaselineBooked(y, m, d) {
    const dow = new Date(y, m, d).getDay();
    return (((372 * y + 31 * m + d) * 2654435761) % 4294967296) % 100 < (dow === 5 || dow === 6 ? 55 : 18);
  }

  function presetTables(layout) {
    const t = [];
    if (layout === 'banket') {
      for (let r = 0; r < 3; r++) {
        for (let c = 0; c < 5; c++) {
          t.push({ id: 't' + (t.length + 1), shape: 'round', seats: 10, x: 230 + 145 * c, y: 200 + 135 * r });
        }
      }
    } else if (layout === 'koktel') {
      for (let r = 0; r < 4; r++) {
        for (let c = 0; c < 6; c++) {
          t.push({ id: 't' + (t.length + 1), shape: 'high', seats: 0, x: 220 + 115 * c + (r % 2) * 55, y: 190 + 100 * r });
        }
      }
    } else if (layout === 'teatar') {
      for (let r = 0; r < 9; r++) {
        t.push({ id: 'r' + r, shape: 'row', seats: 22, x: 540, y: 220 + 40 * r });
      }
    } else if (layout === 'uciliste') {
      for (let r = 0; r < 6; r++) {
        for (let c = 0; c < 2; c++) {
          t.push({ id: 't' + (t.length + 1), shape: 'desk', seats: 10, x: 380 + 330 * c, y: 220 + 62 * r });
        }
      }
    }
    return t;
  }

  function buildFloorPlanSvg(tables, opts) {
    const { selected, guestsByTable = {}, interactive = false } = opts || {};
    const windows = [140, 300, 460, 620, 780]
      .map((x) => '<rect x="' + x + '" y="14" width="80" height="12" fill="#fff" stroke="#26221E" stroke-width="1.5"/>')
      .join('');

    const room =
      '<g>' +
      '<rect x="20" y="20" width="960" height="580" fill="#FBF8F4" stroke="#26221E" stroke-width="3"/>' +
      windows +
      '<rect x="140" y="40" width="760" height="80" fill="#EAE3D9" stroke="#C9BEAE"/>' +
      '<text x="520" y="86" text-anchor="middle" font-size="15" fill="#776E64" letter-spacing="4">БИНА · ПОДИУМ</text>' +
      '<rect x="40" y="40" width="80" height="200" fill="#EFE9E0" stroke="#C9BEAE"/>' +
      '<text x="80" y="145" text-anchor="middle" font-size="13" fill="#776E64">DJ</text>' +
      '<rect x="40" y="380" width="80" height="200" fill="#EFE9E0" stroke="#C9BEAE"/>' +
      '<text x="80" y="485" text-anchor="middle" font-size="13" fill="#776E64">БАР</text>' +
      '<rect x="880" y="420" width="100" height="160" fill="#EFE9E0" stroke="#C9BEAE"/>' +
      '<text x="930" y="505" text-anchor="middle" font-size="13" fill="#776E64">КУЈНА</text>' +
      '<line x1="440" y1="600" x2="600" y2="600" stroke="#FBF8F4" stroke-width="6"/>' +
      '<text x="520" y="590" text-anchor="middle" font-size="12" fill="#776E64" letter-spacing="3">ВЛЕЗ</text>' +
      '</g>';

    const items = (tables || [])
      .map((t, idx) => {
        const active = selected === t.id;
        const stroke = active ? '#8A7358' : '#26221E';
        const count = guestsByTable[t.id] || 0;
        const label = t.shape === 'round' || t.shape === 'desk' ? idx + 1 : '';
        let inner = '';
        if (t.shape === 'round') {
          let chairs = '';
          for (let i = 0; i < t.seats; i++) {
            const ang = (i / t.seats) * Math.PI * 2;
            const cx = (t.x + 46 * Math.cos(ang)).toFixed(1);
            const cy = (t.y + 46 * Math.sin(ang)).toFixed(1);
            chairs += '<circle cx="' + cx + '" cy="' + cy + '" r="7" fill="' + (i < count ? '#8A7358' : '#fff') + '" stroke="#26221E" stroke-width="1"/>';
          }
          inner =
            chairs +
            '<circle cx="' + t.x + '" cy="' + t.y + '" r="33" fill="#fff" stroke="' + stroke + '" stroke-width="' + (active ? 3 : 1.5) + '"/>' +
            '<text x="' + t.x + '" y="' + (t.y + 5) + '" text-anchor="middle" font-size="14" fill="#26221E">' + label + '</text>';
        } else if (t.shape === 'high') {
          inner = '<circle cx="' + t.x + '" cy="' + t.y + '" r="16" fill="#fff" stroke="' + stroke + '" stroke-width="1.5"/>';
        } else if (t.shape === 'row') {
          let rects = '';
          for (let i = 0; i < t.seats; i++) {
            rects += '<rect x="' + (t.x - 330 + 30 * i) + '" y="' + (t.y - 9) + '" width="22" height="18" fill="#fff" stroke="#26221E" stroke-width="1"/>';
          }
          inner = rects;
        } else {
          inner =
            '<rect x="' + (t.x - 140) + '" y="' + (t.y - 14) + '" width="280" height="28" fill="#fff" stroke="' + stroke + '" stroke-width="' + (active ? 3 : 1.5) + '"/>' +
            '<text x="' + t.x + '" y="' + (t.y + 5) + '" text-anchor="middle" font-size="12" fill="#776E64">' + label + '</text>';
        }
        return '<g data-table-id="' + esc(t.id) + '" style="cursor:' + (interactive ? 'grab' : 'default') + '">' + inner + '</g>';
      })
      .join('');

    return '<svg viewBox="0 0 1000 620" class="' + (interactive ? 'floor' : '') + '">' + room + items + '</svg>';
  }

  // ===== HEADER NAV =====
  function initNav() {
    const openBtn = document.getElementById('ee-menu-open');
    const closeBtn = document.getElementById('ee-menu-close');
    const overlay = document.getElementById('ee-nav-overlay');
    const loginLink = document.getElementById('ee-nav-login');

    const s = getSession();
    if (loginLink && s) {
      loginLink.textContent = 'Мој планер';
      loginLink.setAttribute('href', url('/planer'));
    }

    if (openBtn && overlay) {
      openBtn.addEventListener('click', () => {
        overlay.hidden = false;
        document.body.style.overflow = 'hidden';
      });
    }
    if (closeBtn && overlay) {
      closeBtn.addEventListener('click', () => {
        overlay.hidden = true;
        document.body.style.overflow = '';
      });
    }
    if (overlay) {
      overlay.querySelectorAll('a').forEach((a) => {
        a.addEventListener('click', () => {
          overlay.hidden = true;
          document.body.style.overflow = '';
        });
      });
    }
    pingPresence();
  }

  // ===== /prostor =====
  function mountProstor(root) {
    let layout = 'banket';
    const session = getSession();
    const mainRoom = ROOMS[0] || { seats: {} };

    function render() {
      const tabs = LAYOUTS.map(
        (l) =>
          '<button type="button" class="chip ' + (layout === l.id ? 'on' : '') + '" data-layout="' + esc(l.id) + '">' +
          esc(l.name) + ' · ' + esc(mainRoom.seats[l.id] || 0) +
          '</button>'
      ).join('');

      const lockOverlay = session
        ? ''
        : '<div class="locked"><div>' +
          '<span class="eyebrow">Детален план на салата</span>' +
          '<h3>Најавете се за да го видите распоредот.</h3>' +
          '<a class="btn" href="' + esc(url('/najava?next=/prostor')) + '">Најава</a>' +
          '<span class="note">Бесплатно. Трае 20 секунди.</span>' +
          '</div></div>';

      const spacesHtml = ROOMS.map((r) => {
        const rows = LAYOUTS.filter((l) => r.seats[l.id])
          .map((l) => '<div class="cap-row"><span>' + esc(l.name) + '</span><span>' + esc(r.seats[l.id]) + '</span></div>')
          .join('');
        return (
          '<div class="space">' +
          '<img src="' + esc(img(r.img)) + '" alt="' + esc(r.name) + '"/>' +
          '<h3>' + esc(r.name) + '</h3>' +
          '<p class="meta">' + esc(r.size) + '</p>' +
          '<div style="margin-top:10px">' + rows + '</div>' +
          '</div>'
        );
      }).join('');

      root.innerHTML =
        '<div class="wrap page-head">' +
        '<span class="eyebrow">Простор</span>' +
        '<h1>Една сала. Четири начини.</h1>' +
        '<p>Главната сала се менува според настанот. Изберете распоред.</p>' +
        '</div>' +
        '<section class="wrap">' +
        '<div class="layout-tabs">' + tabs + '</div>' +
        '<div class="plan-box">' + buildFloorPlanSvg(presetTables(layout), {}) + lockOverlay + '</div>' +
        '</section>' +
        '<section class="section wrap">' +
        '<div class="center" style="margin-bottom:40px"><span class="eyebrow">Простории и капацитет</span></div>' +
        '<div class="spaces">' + spacesHtml + '</div>' +
        '</section>' +
        '<section class="wrap section" style="padding-top:0">' +
        '<div class="split">' +
        '<img src="' + esc(img('coworking.jpg')) + '" alt="Co-working"/>' +
        '<div>' +
        '<span class="eyebrow">Секој ден</span>' +
        '<h2 style="margin-top:14px">Кафуле и co-working.</h2>' +
        '<p class="muted" style="margin:18px 0 30px">Кога нема настан, просторот е отворен. Кафе, ручек и мирно место за работа.</p>' +
        '<div class="cap-row"><span>Дневен пасош</span><span>600 ден.</span></div>' +
        '<div class="cap-row"><span>Месечно членство</span><span>7.500 ден.</span></div>' +
        '<div class="cap-row"><span>Кафуле</span><span>08:00–23:00</span></div>' +
        '</div></div></section>';

      root.querySelectorAll('[data-layout]').forEach((btn) => {
        btn.addEventListener('click', () => {
          layout = btn.getAttribute('data-layout');
          render();
        });
      });
    }

    render();
  }

  // ===== /kalendar =====
  function mountKalendar(root) {
    const MONTHS = ['јануари', 'февруари', 'март', 'април', 'мај', 'јуни', 'јули', 'август', 'септември', 'октомври', 'ноември', 'декември'];
    const DOW = ['Пон', 'Вто', 'Сре', 'Чет', 'Пет', 'Саб', 'Нед'];
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const qs = new URLSearchParams(window.location.search);
    let cur = { y: today.getFullYear(), m: today.getMonth() };
    let selected = null;
    let tip = qs.get('tip') || 'svadbi';
    let guests = 100;
    let dbBooked = new Set();

    const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const fmt = (d) => d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear();

    fetch(cfg.restUrl + '/booked-dates', { cache: 'no-store' })
      .then((r) => (r.ok ? r.json() : null))
      .then((res) => {
        if (res && Array.isArray(res.dates)) {
          dbBooked = new Set(res.dates);
          render();
        }
      })
      .catch(() => {});

    function isBooked(d) {
      return isBaselineBooked(d.getFullYear(), d.getMonth(), d.getDate()) || dbBooked.has(iso(d));
    }

    function render() {
      const lead = (new Date(cur.y, cur.m, 1).getDay() + 6) % 7;
      const daysInMonth = new Date(cur.y, cur.m + 1, 0).getDate();
      const cells = [];
      for (let i = 0; i < lead; i++) cells.push(null);
      for (let d = 1; d <= daysInMonth; d++) cells.push(new Date(cur.y, cur.m, d));

      const freeCount = cells.filter((d) => d && d >= today && !isBooked(d)).length;

      const gridHtml =
        DOW.map((n) => '<div class="dow">' + n + '</div>').join('') +
        cells
          .map((d) => {
            if (!d) return '<div></div>';
            const past = d < today;
            const booked = !past && isBooked(d);
            const isSel = selected && d.getTime() === selected.getTime();
            const cls = past ? 'past' : booked ? 'booked' : isSel ? 'sel' : 'free';
            return (
              '<button type="button" class="day ' + cls + '" ' +
              (past || booked ? 'disabled' : 'data-date="' + iso(d) + '"') + '>' +
              d.getDate() +
              '</button>'
            );
          })
          .join('');

      const note =
        guests > 250
          ? 'Над 250 гости: коктел распоред во цел објект.'
          : guests > 70
          ? 'Главна сала.'
          : 'Салон или главна сала.';

      const panelHtml = selected
        ? '<span class="eyebrow">Избран датум</span>' +
          '<h3>' + esc(fmt(selected)) + '</h3>' +
          '<div class="field"><label>Настан</label><select id="ee-cal-tip" class="input">' +
          EVENTS.map((e) => '<option value="' + esc(e.slug) + '"' + (tip === e.slug ? ' selected' : '') + '>' + esc(e.name) + '</option>').join('') +
          '<option value="drugo"' + (tip === 'drugo' ? ' selected' : '') + '>Друго</option>' +
          '</select></div>' +
          '<div class="field"><label>Број на гости · <span id="ee-cal-gnum">' + guests + '</span></label>' +
          '<input id="ee-cal-guests" type="range" min="10" max="300" step="10" value="' + guests + '"/></div>' +
          '<p class="note" id="ee-cal-note">' + note + '</p>' +
          '<button type="button" id="ee-cal-go" class="btn">Резервирај и планирај</button>' +
          '<a class="link" style="justify-self:start" href="' + esc(url('/kontakt?datum=' + iso(selected))) + '">Само прашање</a>'
        : '<img src="' + esc(img('svadba-detail.jpg')) + '" alt="" style="aspect-ratio:4/3;object-fit:cover"/>' +
          '<h3>Изберете датум</h3>' +
          '<p class="muted">Зелените денови се слободни. Викендите се полнат први.</p>';

      root.innerHTML =
        '<div class="wrap page-head">' +
        '<span class="eyebrow">Слободни датуми</span>' +
        '<h1>Кога е вашиот ден?</h1>' +
        '</div>' +
        '<section class="wrap" style="padding-bottom:100px">' +
        '<div class="cal-wrap">' +
        '<div class="cal">' +
        '<div class="cal-head">' +
        '<button type="button" class="arrow" id="ee-cal-prev" aria-label="Претходен месец">←</button>' +
        '<h3>' + MONTHS[cur.m] + ' ' + cur.y + '</h3>' +
        '<button type="button" class="arrow" id="ee-cal-next" aria-label="Следен месец">→</button>' +
        '</div>' +
        '<div class="cal-grid">' + gridHtml + '</div>' +
        '<div class="legend">' +
        '<span><i style="background:#E4E8DC"></i>Слободно</span>' +
        '<span><i style="background:#EAE3D9"></i>Зафатено</span>' +
        '<span>' + freeCount + ' слободни дена</span>' +
        '</div></div>' +
        '<div class="panel">' + panelHtml + '</div>' +
        '</div></section>';

      root.querySelector('#ee-cal-prev').addEventListener('click', () => {
        const d = new Date(cur.y, cur.m - 1, 1);
        cur = { y: d.getFullYear(), m: d.getMonth() };
        render();
      });
      root.querySelector('#ee-cal-next').addEventListener('click', () => {
        const d = new Date(cur.y, cur.m + 1, 1);
        cur = { y: d.getFullYear(), m: d.getMonth() };
        render();
      });
      root.querySelectorAll('[data-date]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const parts = btn.getAttribute('data-date').split('-').map(Number);
          selected = new Date(parts[0], parts[1] - 1, parts[2]);
          render();
        });
      });

      const tipEl = root.querySelector('#ee-cal-tip');
      if (tipEl) tipEl.addEventListener('change', (e) => { tip = e.target.value; });

      const gEl = root.querySelector('#ee-cal-guests');
      if (gEl) {
        gEl.addEventListener('input', (e) => {
          guests = +e.target.value;
          const n = root.querySelector('#ee-cal-gnum');
          const nt = root.querySelector('#ee-cal-note');
          if (n) n.textContent = guests;
          if (nt) nt.textContent = guests > 250 ? 'Над 250 гости: коктел распоред во цел објект.' : guests > 70 ? 'Главна сала.' : 'Салон или главна сала.';
        });
      }

      const goBtn = root.querySelector('#ee-cal-go');
      if (goBtn) {
        goBtn.addEventListener('click', () => {
          const s = getSession();
          const dateStr = iso(selected);
          if (!s) {
            window.location.href = url('/najava?next=/planer&date=' + encodeURIComponent(dateStr) + '&tip=' + encodeURIComponent(tip) + '&gosti=' + guests);
            return;
          }
          const plan = loadLocalPlan(s.email);
          plan.date = dateStr;
          plan.type = tip;
          plan.guestsGoal = guests;
          savePlan(s.email, plan, true);
          window.location.href = url('/planer');
        });
      }
    }

    render();
  }

  // ===== /galerija =====
  function mountGalerija(root) {
    let filter = 'all';
    let lightbox = null;

    function render() {
      const items = GALLERY.filter((g) => filter === 'all' || g.tag === filter);
      const chips =
        '<button type="button" class="chip ' + (filter === 'all' ? 'on' : '') + '" data-tag="all">Сите</button>' +
        EVENTS.map((e) => '<button type="button" class="chip ' + (filter === e.slug ? 'on' : '') + '" data-tag="' + esc(e.slug) + '">' + esc(e.name) + '</button>').join('');

      root.innerHTML =
        '<div class="wrap page-head"><span class="eyebrow">Галерија</span><h1>Минати настани</h1></div>' +
        '<section class="wrap" style="padding-bottom:100px">' +
        '<div class="filters">' + chips + '</div>' +
        '<div class="masonry">' +
        items.map((g) => '<img src="' + esc(img(g.img)) + '" alt="" data-full="' + esc(img(g.img)) + '"/>').join('') +
        '</div></section>' +
        (lightbox ? '<div class="lightbox" id="ee-lb"><img src="' + esc(lightbox) + '" alt=""/></div>' : '');

      root.querySelectorAll('[data-tag]').forEach((b) => {
        b.addEventListener('click', () => { filter = b.getAttribute('data-tag'); render(); });
      });
      root.querySelectorAll('[data-full]').forEach((im) => {
        im.addEventListener('click', () => { lightbox = im.getAttribute('data-full'); render(); });
      });
      const lb = root.querySelector('#ee-lb');
      if (lb) lb.addEventListener('click', () => { lightbox = null; render(); });
    }

    render();
  }

  // ===== /najava =====
  function mountNajava(root) {
    let mode = 'login';
    let err = '';
    let busy = false;

    function render() {
      root.innerHTML =
        '<div class="auth">' +
        '<div class="auth-img" style="background-image:url(' + esc(img('planer.jpg')) + ')"></div>' +
        '<form class="auth-form" id="ee-auth-form">' +
        '<span class="eyebrow">Клиентски профил</span>' +
        '<h2>' + (mode === 'login' ? 'Добредојдовте назад.' : 'Отворете профил.') + '</h2>' +
        '<div class="tabs">' +
        '<button type="button" data-mode="login" class="' + (mode === 'login' ? 'on' : '') + '">Најава</button>' +
        '<button type="button" data-mode="register" class="' + (mode === 'register' ? 'on' : '') + '">Нов профил</button>' +
        '</div>' +
        (mode === 'register'
          ? '<div class="field"><label>Име и презиме</label><input name="name" class="input" required/></div>'
          : '') +
        '<div class="field"><label>Е-пошта</label><input name="email" type="email" class="input" required/></div>' +
        '<div class="field"><label>Лозинка</label><input name="password" type="password" class="input" minlength="4" required/></div>' +
        (err ? '<p class="err">' + esc(err) + '</p>' : '') +
        '<button class="btn" ' + (busy ? 'disabled' : '') + '>' + (busy ? 'Се вчитува...' : mode === 'login' ? 'Најави се' : 'Креирај профил') + '</button>' +
        '<p class="note">Со профил добивате: план на салата, личен планер, листа на гости и распоред на маси.</p>' +
        '</form></div>';

      root.querySelectorAll('[data-mode]').forEach((b) => {
        b.addEventListener('click', () => { mode = b.getAttribute('data-mode'); err = ''; render(); });
      });

      const form = root.querySelector('#ee-auth-form');
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        const payload = {
          mode,
          name: (fd.get('name') || '').toString().trim(),
          email: (fd.get('email') || '').toString().toLowerCase().trim(),
          password: (fd.get('password') || '').toString()
        };
        busy = true;
        err = '';
        render();

        try {
          const res = await fetch(cfg.restUrl + '/auth', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          busy = false;
          if (!res.ok) {
            err = data.error || 'Грешка. Обидете се повторно.';
            render();
            return;
          }
          setStore(SESSION_KEY, data);
          const qs = new URLSearchParams(window.location.search);
          if (qs.get('date')) {
            const p = loadLocalPlan(data.email);
            p.date = qs.get('date');
            p.type = qs.get('tip') || 'svadbi';
            p.guestsGoal = +(qs.get('gosti') || 100);
            savePlan(data.email, p, true);
          }
          const next = qs.get('next') || '/planer';
          window.location.href = url(next);
        } catch (ex) {
          busy = false;
          err = 'Нема врска со серверот.';
          render();
        }
      });
    }

    render();
  }

  // ===== /planer =====
  function mountPlaner(root) {
    const STEPS = [
      ['nastan', 'Настан'],
      ['gosti', 'Гости'],
      ['masi', 'Маси'],
      ['meni', 'Мени'],
      ['muzika', 'Музика'],
      ['tema', 'Тема и декор'],
      ['programa', 'Програма'],
      ['pregled', 'Преглед']
    ];

    const session = getSession();
    if (!session) {
      window.location.replace(url('/najava?next=/planer'));
      return;
    }

    let step = 'nastan';
    let selectedTable = null;
    let plan = loadLocalPlan(session.email);
    if (!plan.tables || !plan.tables.length) {
      plan.tables = presetTables('banket');
    }

    fetchRemotePlan(session).then((remote) => {
      if (remote && (remote.updatedAt || 0) > (plan.updatedAt || 0)) {
        plan = Object.assign(defaultPlan(), remote);
        if (!plan.tables || !plan.tables.length) plan.tables = presetTables('banket');
        setStore(planKey(session.email), plan);
        render();
      }
    });

    function updatePlan(patch, immediate) {
      const nextStatus = patch.status !== undefined ? patch.status : plan.status === 'sent' ? 'changed' : plan.status;
      plan = Object.assign({}, plan, patch, { status: nextStatus });
      savePlan(session.email, plan, immediate);
    }

    function guestsByTable() {
      const map = {};
      (plan.guests || []).forEach((g) => {
        if (g.table) map[g.table] = (map[g.table] || 0) + 1;
      });
      return map;
    }

    function tableNum(id) {
      return (plan.tables || []).findIndex((t) => t.id === id) + 1;
    }

    function bindDrag(svg) {
      if (!svg) return;
      let dragging = null;

      function toCoords(e) {
        const rect = svg.getBoundingClientRect();
        return {
          x: ((e.clientX - rect.left) / rect.width) * 1000,
          y: ((e.clientY - rect.top) / rect.height) * 620
        };
      }

      svg.querySelectorAll('g[data-table-id]').forEach((g) => {
        g.addEventListener('pointerdown', (e) => {
          const tid = g.getAttribute('data-table-id');
          dragging = tid;
          selectedTable = tid;
          if (svg.setPointerCapture) {
            try { svg.setPointerCapture(e.pointerId); } catch (_) {}
          }
          render();
        });
      });

      svg.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        const pt = toCoords(e);
        const nx = Math.round(Math.max(190, Math.min(840, pt.x)));
        const ny = Math.round(Math.max(170, Math.min(560, pt.y)));
        plan.tables = plan.tables.map((t) => (t.id === dragging ? Object.assign({}, t, { x: nx, y: ny }) : t));
        savePlan(session.email, plan, false);
        const container = root.querySelector('#ee-floor-wrap');
        if (container) {
          container.innerHTML = buildFloorPlanSvg(plan.tables, { selected: selectedTable, guestsByTable: guestsByTable(), interactive: true });
          bindDrag(container.querySelector('svg'));
        }
      });

      const stop = () => { dragging = null; };
      svg.addEventListener('pointerup', stop);
      svg.addEventListener('pointerleave', stop);
    }

    function render() {
      const ev = EVENTS.find((e) => e.slug === plan.type);
      const seatTables = (plan.tables || []).filter((t) => t.seats && t.shape !== 'row');
      const gbt = guestsByTable();
      const done = [
        plan.date,
        plan.guests.length > 0,
        plan.guests.some((g) => g.table),
        plan.menu,
        plan.music,
        plan.theme,
        plan.timeline.length > 2,
        plan.status === 'sent'
      ].filter(Boolean).length;

      const stepIdx = STEPS.findIndex((s) => s[0] === step);
      const stepTitle = STEPS[stepIdx][1];

      let bodyHtml = '';

      if (step === 'nastan') {
        bodyHtml =
          '<div class="box">' +
          '<div class="grid4">' +
          EVENTS.map(
            (e) =>
              '<button type="button" class="pick ' + (plan.type === e.slug ? 'on' : '') + '" data-type="' + esc(e.slug) + '">' +
              '<img src="' + esc(img(e.img)) + '" alt=""/><b>' + esc(e.name) + '</b><small>' + esc(e.capacity) + '</small></button>'
          ).join('') +
          '</div>' +
          '<div class="field"><label>Име на настанот</label><input id="ee-p-title" class="input" value="' + esc(plan.title) + '" placeholder="Свадба на Ана и Марко"/></div>' +
          '<div class="grid3">' +
          '<div class="field"><label>Датум</label><input id="ee-p-date" type="date" class="input" value="' + esc(plan.date) + '"/></div>' +
          '<div class="field"><label>Почеток</label><input id="ee-p-start" type="time" class="input" value="' + esc(plan.start) + '"/></div>' +
          '<div class="field"><label>Крај</label><input id="ee-p-end" type="time" class="input" value="' + esc(plan.end) + '"/></div>' +
          '</div>' +
          '<div class="field"><label>Очекуван број на гости · <span id="ee-p-gnum">' + plan.guestsGoal + '</span></label>' +
          '<input id="ee-p-goal" type="range" min="10" max="300" step="5" value="' + plan.guestsGoal + '"/></div>' +
          '</div>';
      } else if (step === 'gosti') {
        const confirmed = plan.guests.filter((g) => g.rsvp === 'доаѓа').length;
        const rows = plan.guests
          .map(
            (g, i) =>
              '<tr><td>' + (i + 1) + '</td><td>' + esc(g.first) + ' ' + esc(g.last) + '</td><td>' + esc(g.group) + '</td>' +
              '<td><select class="input" style="padding:6px" data-gtable="' + g.id + '"><option value="">—</option>' +
              seatTables
                .map((t) => '<option value="' + esc(t.id) + '"' + (g.table === t.id ? ' selected' : '') + '>Маса ' + tableNum(t.id) + ' (' + (gbt[t.id] || 0) + '/' + t.seats + ')</option>')
                .join('') +
              '</select></td>' +
              '<td><select class="input" style="padding:6px" data-grsvp="' + g.id + '">' +
              ['чека', 'доаѓа', 'не доаѓа'].map((r) => '<option' + (g.rsvp === r ? ' selected' : '') + '>' + r + '</option>').join('') +
              '</select></td>' +
              '<td><button type="button" class="x" data-gdel="' + g.id + '">×</button></td></tr>'
          )
          .join('');

        bodyHtml =
          '<div class="box">' +
          '<form id="ee-add-guest" class="grid4" style="align-items:end">' +
          '<div class="field"><label>Име</label><input name="first" class="input" required/></div>' +
          '<div class="field"><label>Презиме</label><input name="last" class="input"/></div>' +
          '<div class="field"><label>Група</label><input name="group" class="input" placeholder="Семејство, колеги..."/></div>' +
          '<button class="btn">+ Додај гостин</button>' +
          '</form>' +
          '<p class="note">' + plan.guests.length + ' од ' + plan.guestsGoal + ' гости · ' + confirmed + ' потврдени</p>' +
          (plan.guests.length
            ? '<div style="overflow-x:auto"><table class="table"><thead><tr><th>#</th><th>Име и презиме</th><th>Група</th><th>Маса</th><th>Потврда</th><th></th></tr></thead><tbody>' + rows + '</tbody></table></div>'
            : '') +
          '</div>';
      } else if (step === 'masi') {
        const selGuests = selectedTable ? plan.guests.filter((g) => g.table === selectedTable) : [];
        const freeGuests = selectedTable ? plan.guests.filter((g) => !g.table) : [];
        bodyHtml =
          '<div class="box">' +
          '<div style="display:flex;gap:8px;flex-wrap:wrap">' +
          '<button type="button" class="chip" id="ee-t-banket">Банкет (15 маси)</button>' +
          '<button type="button" class="chip" id="ee-t-long">Долги маси</button>' +
          '<button type="button" class="chip" id="ee-t-add">+ Маса</button>' +
          (selectedTable ? '<button type="button" class="chip" id="ee-t-rem">Отстрани маса ' + tableNum(selectedTable) + '</button>' : '') +
          '</div>' +
          '<p class="note">Повлечете ги масите. Кликнете маса за да ги видите гостите. Точките покажуваат зафатени места.</p>' +
          '<div id="ee-floor-wrap">' + buildFloorPlanSvg(plan.tables, { selected: selectedTable, guestsByTable: gbt, interactive: true }) + '</div>' +
          (selectedTable
            ? '<div><b>Маса ' + tableNum(selectedTable) + '</b><div class="chips" style="justify-content:flex-start;margin-top:10px">' +
              selGuests.map((g) => '<span class="chip">' + esc(g.first) + ' ' + esc(g.last) + '</span>').join('') +
              freeGuests.map((g) => '<button type="button" class="chip" style="opacity:.55" data-assign="' + g.id + '">+ ' + esc(g.first) + ' ' + esc(g.last) + '</button>').join('') +
              '</div></div>'
            : '') +
          '</div>';
      } else if (step === 'meni') {
        bodyHtml =
          '<div class="box">' +
          '<div class="grid4">' +
          MENUS.map(
            (m) =>
              '<button type="button" class="pick ' + (plan.menu === m.id ? 'on' : '') + '" data-menu="' + esc(m.id) + '">' +
              '<b style="font-family:var(--serif);font-size:22px;font-weight:400">' + esc(m.name) + '</b>' +
              '<small>' + esc(m.items) + '</small><span>' + esc(m.price) + '</span></button>'
          ).join('') +
          '</div>' +
          '<div class="grid4">' +
          '<div class="field"><label>Вегетаријанци</label><input type="number" min="0" class="input" data-diet="veg" value="' + (plan.diet.veg || 0) + '"/></div>' +
          '<div class="field"><label>Вегани</label><input type="number" min="0" class="input" data-diet="vegan" value="' + (plan.diet.vegan || 0) + '"/></div>' +
          '<div class="field"><label>Деца</label><input type="number" min="0" class="input" data-diet="kids" value="' + (plan.diet.kids || 0) + '"/></div>' +
          '<div class="field"><label>Алергии</label><input class="input" data-diet="allergy" value="' + esc(plan.diet.allergy || '') + '" placeholder="ореви, глутен..."/></div>' +
          '</div>' +
          '<div class="field"><label>Пијалоци</label><div class="chips" style="justify-content:flex-start;margin-top:4px">' +
          DRINKS.map((dr) => '<button type="button" class="chip ' + (plan.drinks.includes(dr) ? 'on' : '') + '" data-drink="' + esc(dr) + '">' + esc(dr) + '</button>').join('') +
          '</div></div></div>';
      } else if (step === 'muzika') {
        bodyHtml =
          '<div class="box">' +
          '<div class="grid4">' +
          MUSIC.map(
            (m) =>
              '<button type="button" class="pick ' + (plan.music === m[0] ? 'on' : '') + '" data-music="' + esc(m[0]) + '">' +
              '<b style="font-family:var(--serif);font-size:22px;font-weight:400">' + esc(m[1]) + '</b><small>' + esc(m[2]) + '</small></button>'
          ).join('') +
          '</div>' +
          '<div class="field"><label>Прва песна / песна за влез</label><input id="ee-p-firstsong" class="input" value="' + esc(plan.firstSong) + '"/></div>' +
          '<div class="field"><label>Линк до плејлиста или желби</label><textarea id="ee-p-playlist" class="input" placeholder="Spotify линк, песни што мора да се пуштат, песни што не сакате...">' + esc(plan.playlist) + '</textarea></div>' +
          '</div>';
      } else if (step === 'tema') {
        bodyHtml =
          '<div class="box">' +
          '<div class="grid3" style="grid-template-columns:repeat(5,1fr)">' +
          THEMES.map(
            (th) =>
              '<button type="button" class="pick ' + (plan.theme === th.id ? 'on' : '') + '" data-theme="' + esc(th.id) + '">' +
              '<span class="swatch">' + th.colors.map((c) => '<i style="background:' + esc(c) + '"></i>').join('') + '</span>' +
              '<b style="margin-top:8px">' + esc(th.name) + '</b></button>'
          ).join('') +
          '</div>' +
          '<div class="field"><label>Цвеќе</label><input id="ee-p-flowers" class="input" value="' + esc(plan.flowers) + '" placeholder="Бели рози, маслинови гранки..."/></div>' +
          '<div class="field"><label>Идеи за декор</label><textarea id="ee-p-decor" class="input" placeholder="Свеќи, балони, табла за добредојде, фото ќош...">' + esc(plan.decorNotes) + '</textarea></div>' +
          '</div>';
      } else if (step === 'programa') {
        bodyHtml =
          '<div class="box">' +
          plan.timeline
            .map(
              (item, idx) =>
                '<div style="display:grid;grid-template-columns:120px 1fr 40px;gap:10px">' +
                '<input type="time" class="input" data-tl-t="' + idx + '" value="' + esc(item.t) + '"/>' +
                '<input class="input" data-tl-w="' + idx + '" value="' + esc(item.what) + '"/>' +
                '<button type="button" class="x" data-tl-del="' + idx + '">×</button></div>'
            )
            .join('') +
          '<button type="button" id="ee-tl-add" class="btn ghost" style="justify-self:start">+ Ставка</button>' +
          '</div>';
      } else if (step === 'pregled') {
        const menuObj = MENUS.find((m) => m.id === plan.menu);
        const musicObj = MUSIC.find((m) => m[0] === plan.music);
        const themeObj = THEMES.find((t) => t.id === plan.theme);
        const summary = [
          ['Настан', ((ev && ev.name) || '') + (plan.title ? ' · ' + plan.title : '')],
          ['Датум и време', (plan.date || '—') + ' · ' + plan.start + '–' + plan.end],
          ['Гости', plan.guests.length + ' внесени / ' + plan.guestsGoal + ' очекувани'],
          ['Маси', seatTables.length + ' маси · ' + plan.guests.filter((g) => g.table).length + ' распоредени'],
          ['Мени', ((menuObj && menuObj.name) || '—') + ' · ' + (plan.drinks.join(', ') || 'без пијалоци')],
          ['Музика', (musicObj && musicObj[1]) || '—'],
          ['Тема', (themeObj && themeObj.name) || '—'],
          ['Посебни барања', plan.diet.veg + ' вег. · ' + plan.diet.vegan + ' веган · ' + plan.diet.kids + ' деца' + (plan.diet.allergy ? ' · ' + plan.diet.allergy : '')],
          ['Програма', plan.timeline.length + ' ставки']
        ];

        bodyHtml =
          '<div class="box">' +
          '<div class="grid3">' +
          summary
            .map(([k, v]) => '<div style="border-top:1px solid var(--line);padding-top:12px"><span class="eyebrow">' + esc(k) + '</span><p style="margin-top:4px">' + esc(v) + '</p></div>')
            .join('') +
          '</div>' +
          buildFloorPlanSvg(plan.tables, { guestsByTable: gbt, interactive: false }) +
          '<div style="display:flex;gap:12px;flex-wrap:wrap" class="noprint">' +
          '<button type="button" id="ee-send-plan" class="btn">Испрати до тимот</button>' +
          '<button type="button" id="ee-print-plan" class="btn ghost">Печати / PDF</button>' +
          '</div>' +
          (plan.status === 'sent'
            ? '<div class="ok-box">Испратено. Вашиот координатор ќе го прегледа планот и ќе ви се јави. Промените подоцна повторно се испраќаат со едно копче.</div>'
            : '') +
          '</div>';
      }

      const badgeText = plan.status === 'sent' ? 'Испратено до тимот' : plan.status === 'changed' ? 'Има нови промени' : 'Нацрт';

      root.innerHTML =
        '<div class="planner">' +
        '<aside class="side">' +
        '<div style="padding:0 14px 18px" class="noprint">' +
        '<span class="eyebrow">Мој планер</span>' +
        '<p style="font-family:var(--serif);font-size:22px;margin-top:6px">' + esc(session.name) + '</p>' +
        '</div>' +
        STEPS.map(
          ([k, label], idx) =>
            '<button type="button" class="' + (step === k ? 'on' : '') + '" data-step="' + k + '"><span>' + esc(label) + '</span><small>0' + (idx + 1) + '</small></button>'
        ).join('') +
        '<button type="button" id="ee-logout" style="margin-top:auto"><small>Одјава</small></button>' +
        '</aside>' +
        '<div class="pmain">' +
        '<div><div class="phead"><div>' +
        '<span class="eyebrow">' + esc((ev && ev.name) || 'Настан') + (plan.date ? ' · ' + esc(plan.date) : '') + '</span>' +
        '<h2 style="margin-top:6px">' + esc(stepTitle) + '</h2>' +
        '</div><span class="badge ' + (plan.status === 'sent' ? 'sent' : '') + '">' + badgeText + '</span></div>' +
        '<div class="progress"><i style="width:' + Math.round((done / 8) * 100) + '%"></i></div></div>' +
        bodyHtml +
        '<div style="display:flex;justify-content:space-between" class="noprint">' +
        (stepIdx > 0 ? '<button type="button" id="ee-prev-step" class="link" style="background:none;border:0;border-bottom:1px solid;cursor:pointer">Назад</button>' : '<span></span>') +
        (step !== 'pregled' ? '<button type="button" id="ee-next-step" class="btn">Следно</button>' : '') +
        '</div></div></div>';

      // Bind sidebar & footer buttons
      root.querySelectorAll('[data-step]').forEach((b) => {
        b.addEventListener('click', () => { step = b.getAttribute('data-step'); render(); });
      });
      const logoutBtn = root.querySelector('#ee-logout');
      if (logoutBtn) logoutBtn.addEventListener('click', () => { clearSession(); window.location.href = url('/'); });
      const prevBtn = root.querySelector('#ee-prev-step');
      if (prevBtn) prevBtn.addEventListener('click', () => { step = STEPS[stepIdx - 1][0]; render(); });
      const nextBtn = root.querySelector('#ee-next-step');
      if (nextBtn) nextBtn.addEventListener('click', () => { step = STEPS[stepIdx + 1][0]; render(); });

      // Step-specific bindings
      if (step === 'nastan') {
        root.querySelectorAll('[data-type]').forEach((b) => b.addEventListener('click', () => { updatePlan({ type: b.getAttribute('data-type') }); render(); }));
        root.querySelector('#ee-p-title').addEventListener('input', (e) => updatePlan({ title: e.target.value }));
        root.querySelector('#ee-p-date').addEventListener('change', (e) => { updatePlan({ date: e.target.value }); render(); });
        root.querySelector('#ee-p-start').addEventListener('change', (e) => updatePlan({ start: e.target.value }));
        root.querySelector('#ee-p-end').addEventListener('change', (e) => updatePlan({ end: e.target.value }));
        root.querySelector('#ee-p-goal').addEventListener('input', (e) => {
          updatePlan({ guestsGoal: +e.target.value });
          const gn = root.querySelector('#ee-p-gnum');
          if (gn) gn.textContent = e.target.value;
        });
      } else if (step === 'gosti') {
        const gf = root.querySelector('#ee-add-guest');
        gf.addEventListener('submit', (e) => {
          e.preventDefault();
          const fd = new FormData(gf);
          const first = (fd.get('first') || '').toString().trim();
          if (!first) return;
          const next = plan.guests.concat([{
            id: Date.now(),
            first,
            last: (fd.get('last') || '').toString().trim(),
            group: (fd.get('group') || '').toString().trim(),
            table: '',
            rsvp: 'чека'
          }]);
          updatePlan({ guests: next });
          render();
        });
        root.querySelectorAll('[data-gtable]').forEach((sel) => {
          sel.addEventListener('change', () => {
            const id = +sel.getAttribute('data-gtable');
            updatePlan({ guests: plan.guests.map((g) => (g.id === id ? Object.assign({}, g, { table: sel.value }) : g)) });
            render();
          });
        });
        root.querySelectorAll('[data-grsvp]').forEach((sel) => {
          sel.addEventListener('change', () => {
            const id = +sel.getAttribute('data-grsvp');
            updatePlan({ guests: plan.guests.map((g) => (g.id === id ? Object.assign({}, g, { rsvp: sel.value }) : g)) });
            render();
          });
        });
        root.querySelectorAll('[data-gdel]').forEach((b) => {
          b.addEventListener('click', () => {
            const id = +b.getAttribute('data-gdel');
            updatePlan({ guests: plan.guests.filter((g) => g.id !== id) });
            render();
          });
        });
      } else if (step === 'masi') {
        root.querySelector('#ee-t-banket').addEventListener('click', () => { updatePlan({ tables: presetTables('banket') }); selectedTable = null; render(); });
        root.querySelector('#ee-t-long').addEventListener('click', () => { updatePlan({ tables: presetTables('uciliste') }); selectedTable = null; render(); });
        root.querySelector('#ee-t-add').addEventListener('click', () => {
          updatePlan({ tables: plan.tables.concat([{ id: 't' + Date.now(), shape: 'round', seats: 10, x: 520, y: 360 }]) });
          render();
        });
        const rem = root.querySelector('#ee-t-rem');
        if (rem) {
          rem.addEventListener('click', () => {
            updatePlan({
              tables: plan.tables.filter((t) => t.id !== selectedTable),
              guests: plan.guests.map((g) => (g.table === selectedTable ? Object.assign({}, g, { table: '' }) : g))
            });
            selectedTable = null;
            render();
          });
        }
        root.querySelectorAll('[data-assign]').forEach((b) => {
          b.addEventListener('click', () => {
            const id = +b.getAttribute('data-assign');
            updatePlan({ guests: plan.guests.map((g) => (g.id === id ? Object.assign({}, g, { table: selectedTable }) : g)) });
            render();
          });
        });
        bindDrag(root.querySelector('#ee-floor-wrap svg'));
      } else if (step === 'meni') {
        root.querySelectorAll('[data-menu]').forEach((b) => b.addEventListener('click', () => { updatePlan({ menu: b.getAttribute('data-menu') }); render(); }));
        root.querySelectorAll('[data-diet]').forEach((inp) => {
          inp.addEventListener('input', () => {
            const k = inp.getAttribute('data-diet');
            const val = k === 'allergy' ? inp.value : +inp.value;
            updatePlan({ diet: Object.assign({}, plan.diet, { [k]: val }) });
          });
        });
        root.querySelectorAll('[data-drink]').forEach((b) => {
          b.addEventListener('click', () => {
            const dr = b.getAttribute('data-drink');
            const next = plan.drinks.includes(dr) ? plan.drinks.filter((x) => x !== dr) : plan.drinks.concat([dr]);
            updatePlan({ drinks: next });
            render();
          });
        });
      } else if (step === 'muzika') {
        root.querySelectorAll('[data-music]').forEach((b) => b.addEventListener('click', () => { updatePlan({ music: b.getAttribute('data-music') }); render(); }));
        root.querySelector('#ee-p-firstsong').addEventListener('input', (e) => updatePlan({ firstSong: e.target.value }));
        root.querySelector('#ee-p-playlist').addEventListener('input', (e) => updatePlan({ playlist: e.target.value }));
      } else if (step === 'tema') {
        root.querySelectorAll('[data-theme]').forEach((b) => b.addEventListener('click', () => { updatePlan({ theme: b.getAttribute('data-theme') }); render(); }));
        root.querySelector('#ee-p-flowers').addEventListener('input', (e) => updatePlan({ flowers: e.target.value }));
        root.querySelector('#ee-p-decor').addEventListener('input', (e) => updatePlan({ decorNotes: e.target.value }));
      } else if (step === 'programa') {
        root.querySelectorAll('[data-tl-t]').forEach((inp) => {
          inp.addEventListener('change', () => {
            const idx = +inp.getAttribute('data-tl-t');
            updatePlan({ timeline: plan.timeline.map((it, i) => (i === idx ? Object.assign({}, it, { t: inp.value }) : it)) });
          });
        });
        root.querySelectorAll('[data-tl-w]').forEach((inp) => {
          inp.addEventListener('input', () => {
            const idx = +inp.getAttribute('data-tl-w');
            updatePlan({ timeline: plan.timeline.map((it, i) => (i === idx ? Object.assign({}, it, { what: inp.value }) : it)) });
          });
        });
        root.querySelectorAll('[data-tl-del]').forEach((b) => {
          b.addEventListener('click', () => {
            const idx = +b.getAttribute('data-tl-del');
            updatePlan({ timeline: plan.timeline.filter((_, i) => i !== idx) });
            render();
          });
        });
        root.querySelector('#ee-tl-add').addEventListener('click', () => {
          updatePlan({ timeline: plan.timeline.concat([{ t: '', what: '' }]) });
          render();
        });
      } else if (step === 'pregled') {
        root.querySelector('#ee-send-plan').addEventListener('click', () => {
          updatePlan({ status: 'sent', sentAt: new Date().toISOString() }, true);
          render();
        });
        root.querySelector('#ee-print-plan').addEventListener('click', () => window.print());
      }
    }

    render();
  }

  // ===== /kontakt =====
  function mountKontakt(root) {
    let sent = false;
    const qs = new URLSearchParams(window.location.search);
    let datum = qs.get('datum') || '';

    function render() {
      const formOrOk = sent
        ? '<div class="panel"><h3>Ви благодариме.</h3><p class="muted">Ќе ви се јавиме во рок од 24 часа.</p></div>'
        : '<form class="panel" id="ee-contact-form">' +
          '<div class="row2">' +
          '<div class="field"><label>Име</label><input name="first" class="input" required/></div>' +
          '<div class="field"><label>Презиме</label><input name="last" class="input" required/></div>' +
          '</div>' +
          '<div class="row2">' +
          '<div class="field"><label>Е-пошта</label><input name="email" type="email" class="input" required/></div>' +
          '<div class="field"><label>Телефон</label><input name="phone" type="tel" class="input"/></div>' +
          '</div>' +
          '<div class="row2">' +
          '<div class="field"><label>Настан</label><select name="event" class="input">' +
          EVENTS.map((e) => '<option>' + esc(e.name) + '</option>').join('') +
          '<option>Друго</option></select></div>' +
          '<div class="field"><label>Датум</label><input name="date" type="date" class="input" value="' + esc(datum) + '"/></div>' +
          '</div>' +
          '<div class="field"><label>Порака</label><textarea name="message" class="input" placeholder="Број на гости, идеи, прашања..."></textarea></div>' +
          '<button class="btn">Испрати</button></form>';

      root.innerHTML =
        '<div class="wrap page-head"><span class="eyebrow">Контакт</span><h1>Да разговараме.</h1></div>' +
        '<section class="wrap" style="padding-bottom:100px"><div class="split" style="align-items:start">' +
        '<div style="display:grid;gap:24px">' +
        '<img src="' + esc(img('kafule.jpg')) + '" alt=""/>' +
        '<div class="cap-row"><span>Адреса</span><span>ул. Македонија бр. 1, Скопје</span></div>' +
        '<div class="cap-row"><span>Телефон</span><a href="tel:+38970123456">+389 70 123 456</a></div>' +
        '<div class="cap-row"><span>Е-пошта</span><a href="mailto:info@eliteevents.mk">info@eliteevents.mk</a></div>' +
        '<div class="cap-row"><span>Посета на салата</span><span>Пон–Саб, 10:00–19:00</span></div>' +
        '</div>' +
        formOrOk +
        '</div></section>';

      const form = root.querySelector('#ee-contact-form');
      if (form) {
        form.addEventListener('submit', (e) => {
          e.preventDefault();
          const payload = Object.fromEntries(new FormData(form));
          fetch(cfg.restUrl + '/inquiry', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
          }).catch(() => {});
          sent = true;
          render();
        });
      }
    }

    render();
  }

  document.addEventListener('DOMContentLoaded', () => {
    initNav();
    const rProstor = document.getElementById('ee-prostor-root');
    if (rProstor) mountProstor(rProstor);
    const rKalendar = document.getElementById('ee-kalendar-root');
    if (rKalendar) mountKalendar(rKalendar);
    const rGalerija = document.getElementById('ee-galerija-root');
    if (rGalerija) mountGalerija(rGalerija);
    const rNajava = document.getElementById('ee-najava-root');
    if (rNajava) mountNajava(rNajava);
    const rPlaner = document.getElementById('ee-planer-root');
    if (rPlaner) mountPlaner(rPlaner);
    const rKontakt = document.getElementById('ee-kontakt-root');
    if (rKontakt) mountKontakt(rKontakt);
  });
})();
