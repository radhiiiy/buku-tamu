(() => {
  const box = document.getElementById('ai-box');
  if (!box) return;
  const input = document.getElementById('ai-text');
  const go = document.getElementById('ai-go');
  const out = document.getElementById('ai-result');
  const purpose = document.getElementById('purpose');
  const host = document.getElementById('host_id');
  const d = box.dataset;

  const show = (text, isError) => {
    out.hidden = false;
    out.textContent = text;
    out.classList.toggle('ai-err', !!isError);
  };
  // Isi lewat kode tidak memicu event; kirim manual agar bar progres formulir ikut bergerak.
  const fire = el => { el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); };

  const run = async () => {
    const text = input.value.trim();
    if (text.length < 4) { show(d.msgEmpty, true); return; }
    go.disabled = true;
    try {
      const body = { text };
      if (d.date && d.time) { body.date = d.date; body.time = d.time; }
      const r = await fetch(d.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': d.token },
        body: JSON.stringify(body),
      });
      if (!r.ok) throw new Error(r.status);
      const j = await r.json();

      if (j.purpose && purpose) { purpose.value = j.purpose; fire(purpose); }
      let note = d.msgDone;
      if (j.host_id && host) {
        const opt = [...host.options].find(o => o.value === String(j.host_id) && !o.disabled);
        if (opt) { host.value = opt.value; fire(host); note += ' ' + (j.host_label || '') + (j.reason ? ' · ' + j.reason : ''); }
        else note += ' ' + d.msgNohost;
      } else note += ' ' + d.msgNohost;
      show(note.trim(), false);
    } catch { show(d.msgFail, true); }
    go.disabled = false;
  };

  go.addEventListener('click', run);
  // Enter di kolom ini tidak boleh mengirim formulir utama.
  input.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); run(); } });
})();
