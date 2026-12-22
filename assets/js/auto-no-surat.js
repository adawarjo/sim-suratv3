/**
 * Auto-generate field "No. Surat" dengan format {kode}/{no_agenda}/{tahun}
 * saat kode klasifikasi atau tahun berubah. Field tetap bisa diedit manual
 * kapan saja — begitu diedit manual, auto-fill berikutnya berhenti
 * menimpa nilai yang sudah diketik pengguna.
 */
function initAutoNoSurat(config) {
  const { kodeInput, tahunInput, noSuratInput, nextAgendaUrl, subKegiatanInput } = config;
  if (!kodeInput || !tahunInput || !noSuratInput) return;

  let nextAgenda = config.initialNext || null;
  let tahunDebounce = null;

  function buildSuggestion() {
    const kode = (kodeInput.value || '').trim();
    const tahun = (tahunInput.value || '').trim();
    const sub = subKegiatanInput ? (subKegiatanInput.value || '').trim() : '';
    const agenda = subKegiatanInput
      ? ((config.initialAgendaBySub || {})[sub] || nextAgenda)
      : nextAgenda;
    if (!kode || !tahun || !agenda || (subKegiatanInput && !sub)) return '';
    return kode + '/' + agenda + (subKegiatanInput ? '/' + sub.toUpperCase() : '') + '/' + tahun;
  }

  function applySuggestion() {
    const suggestion = buildSuggestion();
    if (!suggestion) return;
    // Hanya isi otomatis bila kosong ATAU masih berisi hasil auto-generate sebelumnya
    // (belum diketik ulang manual oleh pengguna)
    if (noSuratInput.value === '' || noSuratInput.value === noSuratInput.dataset.auto) {
      noSuratInput.value = suggestion;
      noSuratInput.dataset.auto = suggestion;
    }
  }

  function refreshNextAgenda() {
    const tahun = (tahunInput.value || '').trim();
    const sub = subKegiatanInput ? (subKegiatanInput.value || '').trim() : '';
    if (!/^\d{4}$/.test(tahun) || !nextAgendaUrl || (subKegiatanInput && !sub)) return;
    const params = new URLSearchParams({ tahun });
    if (subKegiatanInput) params.set('sub_kegiatan', sub);
    fetch(nextAgendaUrl + '?' + params.toString())
      .then((r) => r.json())
      .then((data) => {
        if (data && data.next) {
          nextAgenda = data.next;
          applySuggestion();
        }
      })
      .catch(() => {});
  }

  kodeInput.addEventListener('kodeklasifikasi:pilih', applySuggestion);
  kodeInput.addEventListener('input', applySuggestion);
  kodeInput.addEventListener('change', applySuggestion);
  subKegiatanInput?.addEventListener('change', () => {
    applySuggestion();
    refreshNextAgenda();
  });

  tahunInput.addEventListener('input', () => {
    clearTimeout(tahunDebounce);
    tahunDebounce = setTimeout(refreshNextAgenda, 400);
  });

  // Begitu No. Surat diedit manual oleh pengguna, hentikan penimpaan otomatis berikutnya
  noSuratInput.addEventListener('input', () => {
    if (noSuratInput.value !== noSuratInput.dataset.auto) {
      noSuratInput.dataset.auto = '__manual__';
    }
  });

  applySuggestion();
  if (subKegiatanInput && subKegiatanInput.value) refreshNextAgenda();
}

