/**
 * Autocomplete sederhana untuk field Kode Klasifikasi.
 * data: array of { kode, nama }
 * Nilai yang tersimpan di input adalah `kode` (sesuai kolom database).
 */
function escapeHtmlAC(str) {
  return String(str).replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));
}

function initKlasifikasiAutocomplete(input, panel, data, hintEl) {
  if (!input || !panel) return;
  data = Array.isArray(data) ? data : [];

  function findByKode(kode) {
    return data.find(d => d.kode === kode);
  }

  function updateHint() {
    if (!hintEl) return;
    const match = findByKode(input.value.trim());
    hintEl.textContent = match ? match.nama : '';
    hintEl.classList.toggle('hidden', !match);
  }

  function render(list) {
    if (!list.length) { panel.classList.add('hidden'); panel.innerHTML = ''; return; }
    panel.innerHTML = list.slice(0, 8).map((item) => `
      <button type="button" class="w-full text-left px-3 py-2 hover:bg-brand-50 border-b border-slate-50 last:border-0" data-kode="${escapeHtmlAC(item.kode)}">
        <span class="block font-mono text-xs font-semibold text-brand-600">${escapeHtmlAC(item.kode)}</span>
        <span class="block text-slate-600 text-xs truncate">${escapeHtmlAC(item.nama)}</span>
      </button>
    `).join('');
    panel.classList.remove('hidden');
  }

  function filterAndRender(query) {
    const q = query.toLowerCase().trim();
    if (!q) { panel.classList.add('hidden'); return; }
    const filtered = data.filter((d) =>
      d.kode.toLowerCase().includes(q) || d.nama.toLowerCase().includes(q)
    );
    render(filtered);
  }

  input.addEventListener('input', () => {
    filterAndRender(input.value);
    updateHint();
  });

  input.addEventListener('focus', () => {
    filterAndRender(input.value || '');
  });

  panel.addEventListener('mousedown', (e) => {
    const btn = e.target.closest('button[data-kode]');
    if (btn) {
      e.preventDefault();
      input.value = btn.dataset.kode;
      panel.classList.add('hidden');
      updateHint();
      input.focus();
      input.dispatchEvent(new Event('kodeklasifikasi:pilih', { bubbles: true }));
    }
  });

  document.addEventListener('click', (e) => {
    if (e.target !== input && !panel.contains(e.target)) {
      panel.classList.add('hidden');
    }
  });

  updateHint();
}

