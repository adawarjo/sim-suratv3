<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();
$pageTitle = 'Pengaturan Kertas';

// Pastikan baris pengaturan ada (jaga-jaga bila tabel baru saja dimigrasikan
// tapi baris default belum sempat ter-insert)
$pdo->exec("INSERT IGNORE INTO tbl_pengaturan_cetak (id, margin_atas, margin_bawah, margin_kiri, margin_kanan) VALUES (1, 0.70, 0.70, 0.70, 0.70)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();

    // Margin Atas/Bawah dibatasi lebih ketat (maks 1,5cm) karena tinggi
    // konten lembar disposisi sudah nyaris memenuhi penuh tinggi kertas A4
    // landscape (210mm) — margin atas+bawah yang lebih besar berisiko
    // membuat cetakan meluber ke halaman kedua. Margin Kiri/Kanan aman
    // sampai 5cm karena tidak memengaruhi jumlah halaman (lebar kertas
    // landscape 297mm jauh lebih lega).
    $sisi = [
        'margin_atas'  => ['label' => 'Atas',  'max' => 1.0],
        'margin_bawah' => ['label' => 'Bawah', 'max' => 1.0],
        'margin_kiri'  => ['label' => 'Kiri',  'max' => 5],
        'margin_kanan' => ['label' => 'Kanan', 'max' => 5],
    ];
    $nilai = [];
    $error = null;

    foreach ($sisi as $key => $cfg) {
        $v = str_replace(',', '.', trim($_POST[$key] ?? ''));
        if (!is_numeric($v) || (float)$v < 0 || (float)$v > $cfg['max']) {
            $error = "Margin {$cfg['label']} harus berupa angka antara 0 dan {$cfg['max']} (cm).";
            break;
        }
        $nilai[$key] = round((float)$v, 2);
    }

    if ($error) {
        setFlash('error', $error);
    } else {
        $stmt = $pdo->prepare("UPDATE tbl_pengaturan_cetak SET margin_atas=?, margin_bawah=?, margin_kiri=?, margin_kanan=? WHERE id=1");
        $stmt->execute([$nilai['margin_atas'], $nilai['margin_bawah'], $nilai['margin_kiri'], $nilai['margin_kanan']]);
        setFlash('success', 'Pengaturan margin cetak berhasil disimpan.');
    }
    redirect(BASE_URL . '/pengaturan/kertas.php');
}

$margin = getPengaturanCetak($pdo);

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto card p-6">
  <h3 class="font-semibold text-slate-800 mb-1 flex items-center gap-2"><i class="fa-solid fa-ruler-combined text-brand-600"></i> Pengaturan Kertas Cetak Disposisi</h3>
  <p class="text-sm text-slate-500 mb-5">Atur margin (jarak dari tepi kertas) untuk cetak Lembar Disposisi &amp; Blangko Kosong. Berlaku untuk kertas A4 posisi landscape.</p>

  <form method="POST" class="space-y-5">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <!-- Ilustrasi visual kertas dengan 4 input margin di posisinya masing-masing -->
    <div class="rounded-2xl bg-slate-50 ring-1 ring-slate-200 p-6 pb-12">
      <div class="relative bg-white rounded-lg shadow-sm ring-1 ring-slate-300 mx-auto" style="width: 100%; max-width: 380px; height: 260px;">
        <div class="absolute inset-x-0 top-0 flex justify-center -translate-y-1/2">
          <div class="w-20">
            <label class="block text-[11px] text-slate-500 text-center mb-1 whitespace-nowrap">Atas (cm)</label>
            <input type="number" step="0.1" min="0" max="1.0" name="margin_atas" value="<?= clean($margin['margin_atas']) ?>" class="input-modern w-20 text-center">
          </div>
        </div>
        <div class="absolute inset-x-0 bottom-0 flex justify-center translate-y-1/2">
          <div class="w-20">
            <input type="number" step="0.1" min="0" max="1.0" name="margin_bawah" value="<?= clean($margin['margin_bawah']) ?>" class="input-modern w-20 text-center">
            <label class="block text-[11px] text-slate-500 text-center mt-1 whitespace-nowrap">Bawah (cm)</label>
          </div>
        </div>
        <div class="absolute inset-y-0 left-0 flex items-center -translate-x-1/2">
          <div class="w-20">
            <label class="block text-[11px] text-slate-500 text-center mb-1 whitespace-nowrap">Kiri (cm)</label>
            <input type="number" step="0.1" min="0" max="5" name="margin_kiri" value="<?= clean($margin['margin_kiri']) ?>" class="input-modern w-20 text-center">
          </div>
        </div>
        <div class="absolute inset-y-0 right-0 flex items-center translate-x-1/2">
          <div class="w-20">
            <label class="block text-[11px] text-slate-500 text-center mb-1 whitespace-nowrap">Kanan (cm)</label>
            <input type="number" step="0.1" min="0" max="5" name="margin_kanan" value="<?= clean($margin['margin_kanan']) ?>" class="input-modern w-20 text-center">
          </div>
        </div>
        <div class="absolute inset-0 flex items-center justify-center text-slate-300 text-xs">
          <i class="fa-regular fa-file-lines text-3xl"></i>
        </div>
      </div>
      <p class="text-center text-[11px] text-slate-400 mt-8">Kertas A4 Landscape (ilustrasi, tidak skala persis) &middot; Margin Atas &amp; Bawah maksimal 1,0cm</p>
    </div>

    <div class="rounded-xl bg-blue-50 ring-1 ring-blue-200 px-4 py-3 text-sm text-blue-700">
      <i class="fa-solid fa-circle-info"></i> Nilai default pabrik: 0,7 cm di semua sisi. Gunakan titik atau koma untuk angka desimal (mis. <code>0.7</code> atau <code>0,7</code>).
      <br><br>
      <i class="fa-solid fa-triangle-exclamation"></i> Margin <strong>Atas &amp; Bawah dibatasi maksimal 1,0cm</strong> — isi lembar disposisi (terutama blangko kosong) hampir memenuhi penuh tinggi kertas A4 landscape, margin lebih besar dari itu berisiko membuat cetakan meluber ke halaman kedua. Margin Kiri &amp; Kanan aman sampai 5cm.
    </div>

    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
      <a href="<?= BASE_URL ?>/index.php" class="btn btn-secondary">Batal</a>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan</button>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

