/**
 * Auto-generate field "No. Surat" dengan format {kode}/{no_agenda}/{tahun}
 * saat kode klasifikasi atau tahun berubah. Field tetap bisa diedit manual
 * kapan saja — begitu diedit manual, auto-fill berikutnya berhenti
 * menimpa nilai yang sudah diketik pengguna.
 */
function initAutoNoSurat(config) {
  const { kodeInput, tahunInput, noSuratInput, nextAgendaUrl } = config;
  if (!kodeInput || !tahunInput || !noSuratInput) return;

  let nextAgenda = config.initialNext || null;
  let tahunDebounce = null;

  function buildSuggestion() {
    const kode = (kodeInput.value || '').trim();
    const tahun = (tahunInput.value || '').trim();
    if (!kode || !tahun || !nextAgenda) return '';
    return kode + '/' + nextAgenda + '/' + tahun;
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
    if (!/^\d{4}$/.test(tahun) || !nextAgendaUrl) return;
    fetch(nextAgendaUrl + '?tahun=' + encodeURIComponent(tahun))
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
}

