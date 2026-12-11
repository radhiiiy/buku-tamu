(() => {
  // Langkah 2: progres tombol kirim
  const bf = document.getElementById('booking-form');
  if (bf) {
    window.addEventListener('pageshow', e => { if (e.persisted) { const b = bf.querySelector('button[type=submit]'); b.disabled = false; b.style.opacity = ''; } });
    bf.addEventListener('submit', () => { const b = bf.querySelector('button[type=submit]'); b.disabled = true; b.style.opacity = .7; });
  }

  // Langkah 1: kalender + pilihan jam
  const root = document.getElementById('booking-picker');
  if (!root) return;
  const $ = s => root.querySelector(s);
  const loc = root.dataset.locale, min = root.dataset.min, max = root.dataset.max;
  const open = root.dataset.open.split(',').map(Number);
  const fDate = $('#f-date'), fTime = $('#f-time'), btn = $('#btn-next');
  const days = $('#cal-days'), slotGrid = $('#slot-grid'), box = $('#sched-box');
  const fmt = (o, d) => new Intl.DateTimeFormat(loc, { timeZone: 'UTC', ...o }).format(d);
  const pad = n => String(n).padStart(2, '0');
  const iso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
  const parse = s => { const [y, m, d] = s.split('-').map(Number); return { y, m: m - 1, d }; };

  let selected = fDate.value || '', time = fTime.value || '';
  const seed = parse(selected || min);
  let view = { y: seed.y, m: seed.m };
  const minM = parse(min), maxM = parse(max);
  const monthIdx = v => v.y * 12 + v.m;

  // Judul hari (Senin–Minggu)
  const dow = $('#cal-dow');
  for (let i = 0; i < 7; i++) { const s = document.createElement('span'); s.textContent = fmt({ weekday: 'short' }, new Date(Date.UTC(2024, 0, 1 + i))); dow.appendChild(s); }

  function renderCal() {
    $('#cal-title').textContent = fmt({ month: 'long', year: 'numeric' }, new Date(Date.UTC(view.y, view.m, 1)));
    days.innerHTML = '';
    const lead = (new Date(Date.UTC(view.y, view.m, 1)).getUTCDay() + 6) % 7;
    const dim = new Date(Date.UTC(view.y, view.m + 1, 0)).getUTCDate();
    for (let i = 0; i < lead; i++) days.appendChild(document.createElement('span'));
    for (let d = 1; d <= dim; d++) {
      const id = iso(view.y, view.m, d), isoDow = ((lead + d - 1) % 7) + 1;
      const b = document.createElement('button');
      b.type = 'button'; b.textContent = d; b.className = 'day' + (id === selected ? ' on' : '');
      b.disabled = !(id >= min && id <= max && open.includes(isoDow));
      b.setAttribute('aria-label', fmt({ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }, new Date(Date.UTC(view.y, view.m, d))));
      if (id === selected) b.setAttribute('aria-pressed', 'true');
      b.addEventListener('click', () => { selected = id; time = ''; renderCal(); loadSlots(); sync(); });
      days.appendChild(b);
    }
    $('#cal-prev').disabled = monthIdx(view) <= monthIdx(minM);
    $('#cal-next').disabled = monthIdx(view) >= monthIdx(maxM);
  }
  $('#cal-prev').addEventListener('click', () => { view = view.m === 0 ? { y: view.y - 1, m: 11 } : { y: view.y, m: view.m - 1 }; renderCal(); });
  $('#cal-next').addEventListener('click', () => { view = view.m === 11 ? { y: view.y + 1, m: 0 } : { y: view.y, m: view.m + 1 }; renderCal(); });

  let ctrl;
  async function loadSlots() {
    slotGrid.innerHTML = '';
    if (!selected) { slotGrid.innerHTML = `<p class="muted small slot-msg">${root.dataset.msgPick}</p>`; return; }
    slotGrid.innerHTML = `<p class="muted small slot-msg">${root.dataset.msgLoading}</p>`;
    ctrl?.abort(); ctrl = new AbortController();
    try {
      const r = await fetch(root.dataset.slotsUrl + '?date=' + selected, { headers: { Accept: 'application/json' }, signal: ctrl.signal });
      if (!r.ok) throw 0;
      const { slots } = await r.json();
      slotGrid.innerHTML = '';
      if (!slots.some(s => s.available)) { slotGrid.innerHTML = `<p class="muted small slot-msg">${root.dataset.msgNone}</p>`; time = ''; sync(); return; }
      if (!slots.some(s => s.available && s.time === time)) time = '';
      slots.forEach(s => {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'slot' + (s.time === time ? ' on' : ''); b.textContent = s.time.replace(':', '.');
        b.disabled = !s.available; b.dataset.end = s.end;
        b.addEventListener('click', () => { time = s.time; $$('.slot').forEach(x => x.classList.toggle('on', x === b)); sync(); });
        slotGrid.appendChild(b);
      });
      sync();
    } catch (e) { if (e.name !== 'AbortError') slotGrid.innerHTML = `<p class="error-text slot-msg">${root.dataset.msgFail}</p>`; }
  }
  const $$ = s => [...root.querySelectorAll(s)];

  function sync() {
    fDate.value = selected; fTime.value = time;
    btn.disabled = !(selected && time);
    box.hidden = !(selected && time);
    if (selected && time) {
      const p = parse(selected);
      $('#sched-date').textContent = fmt({ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }, new Date(Date.UTC(p.y, p.m, p.d)));
      const end = ($(`.slot.on`)?.dataset.end) || '';
      $('#sched-time').textContent = time.replace(':', '.') + (end ? '–' + end.replace(':', '.') : '') + ' WIB';
    }
  }

  renderCal();
  if (selected) loadSlots(); else slotGrid.innerHTML = `<p class="muted small slot-msg">${root.dataset.msgPick}</p>`;
  sync();
})();
