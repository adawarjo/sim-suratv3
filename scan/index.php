<?php
require_once __DIR__ . '/../config/config.php';
requireModuleAccess($pdo, 'scan');
$pageTitle = 'Scan QR Disposisi';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-lg mx-auto">
  <div class="card p-5 mb-4">
    <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-solid fa-qrcode text-brand-600"></i> Scan QR Disposisi</h3>
    <p class="text-sm text-slate-500">Arahkan kamera ke QR Code pada lembar disposisi/blangko yang tercetak untuk langsung membuka form entri disposisi surat tersebut.</p>
  </div>

  <div class="card p-4 mb-4">
    <div id="reader" class="w-full"></div>
    <div id="scan-status" class="text-center text-sm text-slate-400 mt-3 hidden">
      <i class="fa-solid fa-spinner fa-spin"></i> Memproses hasil scan...
    </div>
  </div>

  <div class="card p-5">
    <p class="text-sm font-medium text-slate-700 mb-2"><i class="fa-regular fa-keyboard"></i> Atau masukkan kode manual</p>
    <p class="text-xs text-slate-400 mb-3">Kode tertulis kecil di bawah QR Code, format: <code>tahun-noagenda</code> (mis. <code>2026-94</code>)</p>
    <form id="form-manual" class="flex gap-2">
      <input type="text" id="input-manual" placeholder="2026-94" class="input-modern font-mono" pattern="[0-9]{4}-[0-9]+" required>
      <button type="submit" class="btn btn-primary whitespace-nowrap"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
    </form>
  </div>
</div>

<script src="<?= assetUrl('/assets/vendor/html5-qrcode.min.js') ?>"></script>
<script>
(function() {
  var BASE_URL = <?= json_encode(BASE_URL) ?>;
  var CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;
  var statusEl = document.getElementById('scan-status');
  var processing = false;

  function prosesKode(kode) {
    kode = (kode || '').trim();
    if (!/^\d{4}-\d+$/.test(kode)) {
      Swal.fire({ icon: 'error', title: 'Format Kode Tidak Valid', text: 'Kode harus berformat tahun-noagenda, contoh: 2026-94' });
      return;
    }
    if (processing) return;
    processing = true;
    statusEl.classList.remove('hidden');

    fetch(BASE_URL + '/scan/proses.php?kode=' + encodeURIComponent(kode) + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN))
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.ok) {
          window.location.href = data.redirect;
        } else {
          processing = false;
          statusEl.classList.add('hidden');
          Swal.fire({ icon: 'warning', title: 'Surat Tidak Ditemukan', text: data.message || ('Tidak ada surat masuk dengan kode ' + kode) });
        }
      })
      .catch(function() {
        processing = false;
        statusEl.classList.add('hidden');
        Swal.fire({ icon: 'error', title: 'Gagal Memproses', text: 'Terjadi kesalahan jaringan, silakan coba lagi.' });
      });
  }

  // Scanner kamera
  if (typeof Html5QrcodeScanner !== 'undefined') {
    var scanner = new Html5QrcodeScanner('reader', {
      fps: 10,
      qrbox: { width: 250, height: 250 },
      rememberLastUsedCamera: true,
      showTorchButtonIfSupported: true,
    }, false);
    scanner.render(function(decodedText) {
      scanner.pause(true);
      prosesKode(decodedText);
    }, function() { /* abaikan error per-frame (wajar saat kamera belum fokus ke QR) */ });
  } else {
    document.getElementById('reader').innerHTML = '<p class="text-sm text-red-500 text-center py-6"><i class="fa-solid fa-triangle-exclamation"></i> Kamera tidak dapat dimuat. Gunakan input manual di bawah.</p>';
  }

  // Input manual
  document.getElementById('form-manual').addEventListener('submit', function(e) {
    e.preventDefault();
    prosesKode(document.getElementById('input-manual').value);
  });
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

