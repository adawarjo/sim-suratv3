/**
 * Auto-isi field "Perihal / Isi Ringkas" dengan template siap pakai
 * berdasarkan Jenis Surat yang dipilih (Undangan / Disposisi). Untuk
 * "Biasa", field dikosongkan (isian bebas seperti biasa).
 *
 * Aman terhadap isian pengguna: template HANYA ditimpa bila field
 * kosong ATAU masih persis berisi template hasil auto-isi sebelumnya
 * (dilacak lewat dataset.autoTemplate) — begitu pengguna mengetik/
 * mengubah isinya sendiri, pilihan Jenis Surat berikutnya tidak akan
 * menimpa tulisan pengguna.
 */
const TEMPLATE_PERIHAL = {
  undangan: 'Perihal      :\nHari/Tanggal :\nPukul        :\nAcara        :\nTempat       :\nKeterangan   :',
  disposisi: 'Perihal           :\nDisposisi Bupati  :\nDisposisi Sekda   :\nDisposisi Asisten :',
  biasa: ''
};

function initTemplatePerihal(jenisSelectEl, textareaEl) {
  if (!jenisSelectEl || !textareaEl) return;

  const sesuaikanTinggi = () => {
    textareaEl.style.height = 'auto';
    const style = window.getComputedStyle(textareaEl);
    const lineHeight = parseFloat(style.lineHeight) || 20;
    const minHeight = lineHeight * 3 + (parseFloat(style.paddingTop) || 0) + (parseFloat(style.paddingBottom) || 0);
    textareaEl.style.height = Math.max(textareaEl.scrollHeight, minHeight) + 'px';
  };

  textareaEl.addEventListener('input', sesuaikanTinggi);
  sesuaikanTinggi();

  jenisSelectEl.addEventListener('change', () => {
    const jenis = jenisSelectEl.value;
    const template = TEMPLATE_PERIHAL[jenis] ?? '';
    const isEmpty = textareaEl.value.trim() === '';
    const isUnchangedAutoTemplate = textareaEl.value === textareaEl.dataset.autoTemplate;

    if (isEmpty || isUnchangedAutoTemplate) {
      textareaEl.value = template;
      textareaEl.dataset.autoTemplate = template;
      sesuaikanTinggi();
      textareaEl.focus();
    }
    // Jika field sudah diisi manual oleh pengguna dan tidak cocok dengan
    // template sebelumnya, biarkan apa adanya (tidak ditimpa) — aman.
  });
}

