(() => {
  const root = document.getElementById('cb');
  if (!root) return;
  const $ = id => document.getElementById(id);
  const cfg = JSON.parse($('cb-config').textContent);
  const launch = $('cb-launch'), panel = $('cb-panel'), body = $('cb-body'), down = $('cb-down');
  const chipsBox = $('cb-chips'), form = $('cb-form'), input = $('cb-input'), sendBtn = $('cb-send');
  const KEY = 'trimas-chat-v1:' + cfg.locale;
  const MAX_SENT = 8, MAX_KEPT = 40;
  const mobile = () => window.matchMedia('(max-width:480px)').matches;

  // ── Riwayat (sessionStorage, boleh gagal) ──
  const load = () => { try { const v = JSON.parse(sessionStorage.getItem(KEY) || 'null'); return Array.isArray(v) ? v : null; } catch { return null; } };
  const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify(msgs.slice(-MAX_KEPT))); } catch { /* abaikan */ } };
  const fresh = () => [{ role: 'assistant', content: cfg.greeting, greet: true }];
  let msgs = load() || fresh();
  let busy = false;

  // ── DOM aman: hanya textContent, tanpa innerHTML ──
  const node = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; };

  // **tebal** dan baris bernomor "1. ..." dirender manual.
  const inline = (parent, text) => {
    text.split(/(\*\*[^*]+\*\*)/).forEach(part => {
      if (/^\*\*[^*]+\*\*$/.test(part)) parent.appendChild(node('strong', '', part.slice(2, -2)));
      else if (part) parent.appendChild(document.createTextNode(part));
    });
  };
  const richText = (container, text) => {
    text.split('\n').forEach(line => {
      const m = line.match(/^\s*(\d+)\.\s+(.*)$/);
      if (!line.trim()) container.appendChild(node('div', 'cb-gap'));
      else if (m) { const r = node('div', 'cb-li'); r.appendChild(node('span', 'n', m[1] + '.')); const t = node('span'); inline(t, m[2]); r.appendChild(t); container.appendChild(r); }
      else { const r = node('div'); inline(r, line); container.appendChild(r); }
    });
  };

  const bubble = m => {
    const b = node('div', 'cb-msg ' + (m.role === 'user' ? 'cb-user' : 'cb-bot'));
    if (m.role === 'user') b.textContent = m.content; else richText(b, m.content);
    if (m.actions && m.actions.length) {
      const box = node('div', 'cb-actions');
      m.actions.forEach(a => {
        // Hanya tautan satu situs yang diterima.
        try { const u = new URL(a.url, location.href); if (u.origin !== location.origin) return; } catch { return; }
        const link = node('a', '', a.label + ' →'); link.href = a.url; box.appendChild(link);
      });
      if (box.children.length) b.appendChild(box);
    }
    return b;
  };

  const toBottom = (smooth = true) => body.scrollTo({ top: body.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
  const render = () => { body.textContent = ''; msgs.forEach(m => body.appendChild(bubble(m))); toBottom(false); };

  const typing = node('div', 'cb-msg cb-bot cb-typing');
  typing.setAttribute('aria-label', '…');
  typing.append(node('span'), node('span'), node('span'));

  const setBusy = v => { busy = v; sendBtn.disabled = v; input.disabled = v; if (v) { body.appendChild(typing); toBottom(); } else typing.remove(); };

  const chips = () => {
    chipsBox.textContent = '';
    cfg.chips.forEach(c => { const b = node('button', 'cb-chip', c); b.type = 'button'; b.addEventListener('click', () => send(c)); chipsBox.appendChild(b); });
  };

  const send = async text => {
    text = (text || '').trim();
    if (!text || busy) return;
    input.value = '';
    const u = { role: 'user', content: text };
    msgs.push(u); body.appendChild(bubble(u)); save(); setBusy(true);

    const payload = msgs.filter(m => !m.greet && !m.error).slice(-MAX_SENT).map(m => ({ role: m.role, content: m.content }));
    try {
      const r = await fetch(root.dataset.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': root.dataset.token },
        body: JSON.stringify({ messages: payload }),
      });
      if (!r.ok) throw new Error(r.status);
      const j = await r.json();
      const m = { role: 'assistant', content: j.reply, actions: j.actions || [] };
      msgs.push(m); setBusy(false); body.appendChild(bubble(m));
    } catch {
      const m = { role: 'assistant', content: cfg.error, error: true };
      msgs.push(m); setBusy(false); body.appendChild(bubble(m));
    }
    save(); toBottom(); if (!mobile()) input.focus();
  };

  // ── Buka / tutup ──
  const open = v => {
    root.classList.toggle('cb-open', v);
    panel.hidden = !v;
    launch.setAttribute('aria-expanded', String(v));
    document.documentElement.classList.toggle('cb-lock', v && mobile());
    if (v) { toBottom(false); if (!mobile()) input.focus(); } else launch.focus();
  };
  launch.addEventListener('click', () => open(true));
  $('cb-close').addEventListener('click', () => open(false));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && root.classList.contains('cb-open')) open(false); });
  $('cb-restart').addEventListener('click', () => { msgs = fresh(); save(); render(); });

  form.addEventListener('submit', e => { e.preventDefault(); send(input.value); });

  // Tombol "ke pesan terbaru" muncul bila pengguna menggulir ke atas.
  body.addEventListener('scroll', () => { down.hidden = body.scrollHeight - body.scrollTop - body.clientHeight < 120; }, { passive: true });
  down.addEventListener('click', () => toBottom());

  chips(); render();
})();
