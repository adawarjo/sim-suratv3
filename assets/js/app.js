// ---------------- Tema Warna ----------------
const SIM_SURAT_THEMES = [
  { id: 'indigo',  name: 'Indigo',  color: '#4f46e5' },
  { id: 'blue',    name: 'Biru',    color: '#2563eb' },
  { id: 'emerald', name: 'Hijau',   color: '#059669' },
  { id: 'teal',    name: 'Teal',    color: '#0d9488' },
  { id: 'purple',  name: 'Ungu',    color: '#9333ea' },
  { id: 'rose',    name: 'Merah Muda', color: '#e11d48' },
  { id: 'amber',   name: 'Kuning Emas', color: '#d97706' },
  { id: 'slate',   name: 'Abu Profesional', color: '#475569' },
];

function applySimSuratTheme(themeId, persistToServer) {
  document.documentElement.setAttribute('data-theme', themeId);
  try { localStorage.setItem('sim_surat_theme', themeId); } catch (e) {}
  updateActiveThemeSwatch();

  // Simpan ke server (jika login) agar tema konsisten di perangkat/browser lain,
  // tidak cuma tersimpan lokal di browser ini saja.
  if (persistToServer !== false) {
    const base = document.body.getAttribute('data-base-url') || '';
    const csrf = document.body.getAttribute('data-csrf') || '';
    fetch(base + '/users/save_theme.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'theme_color=' + encodeURIComponent(themeId) + '&csrf_token=' + encodeURIComponent(csrf)
    }).catch(() => { /* diamkan bila gagal (mis. belum login) — tema tetap berlaku lokal */ });
  }
}

function updateActiveThemeSwatch() {
  const current = document.documentElement.getAttribute('data-theme') || 'indigo';
  document.querySelectorAll('.theme-swatch').forEach((el) => {
    el.classList.toggle('active', el.dataset.themeId === current);
  });
}

function initThemeSwitcher() {
  const grid = document.getElementById('themeSwatchGrid');
  const toggleBtn = document.getElementById('themeToggleBtn');
  const panel = document.getElementById('themePanel');
  if (!grid || !toggleBtn || !panel) return;

  grid.innerHTML = SIM_SURAT_THEMES.map((t) => `
    <button type="button" class="theme-swatch" data-theme-id="${t.id}" style="background:${t.color}" title="${t.name}" aria-label="Tema ${t.name}"></button>
  `).join('');
  updateActiveThemeSwatch();

  grid.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-theme-id]');
    if (btn) applySimSuratTheme(btn.dataset.themeId);
  });

  toggleBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    panel.classList.toggle('hidden');
    const userMenu = document.getElementById('userMenu');
    if (userMenu) userMenu.classList.add('hidden');
  });
  document.addEventListener('click', () => panel.classList.add('hidden'));
}

// Sidebar toggle (mobile)
document.addEventListener('DOMContentLoaded', function () {
  const btn = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');

  function openSidebar() {
    sidebar.classList.remove('-translate-x-full');
    overlay.classList.remove('hidden');
  }
  function closeSidebar() {
    sidebar.classList.add('-translate-x-full');
    overlay.classList.add('hidden');
  }
  if (btn) btn.addEventListener('click', openSidebar);
  if (overlay) overlay.addEventListener('click', closeSidebar);

  // Auto-hide flash alert
  const flash = document.getElementById('flashAlert');
  if (flash) {
    setTimeout(() => { flash.style.transition = 'opacity .4s'; flash.style.opacity = '0'; setTimeout(() => flash.remove(), 400); }, 4000);
  }

  // Dropdown user menu
  const userBtn = document.getElementById('userMenuBtn');
  const userMenu = document.getElementById('userMenu');
  if (userBtn && userMenu) {
    userBtn.addEventListener('click', (e) => { e.stopPropagation(); userMenu.classList.toggle('hidden'); });
    document.addEventListener('click', () => userMenu.classList.add('hidden'));
  }

  // Pemilih tema warna
  initThemeSwitcher();
});

// Konfirmasi hapus universal (form dengan class .form-hapus)
function confirmDelete(formEl, message) {
  message = message || 'Data yang dihapus tidak dapat dikembalikan.';
  if (window.Swal) {
    Swal.fire({
      title: 'Yakin ingin menghapus?',
      text: message,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc2626',
      cancelButtonColor: '#94a3b8',
      confirmButtonText: 'Ya, hapus',
      cancelButtonText: 'Batal',
      reverseButtons: true
    }).then((result) => { if (result.isConfirmed) formEl.submit(); });
  } else {
    if (confirm('Yakin ingin menghapus data ini?')) formEl.submit();
  }
  return false;
}

// Toast sukses ringan (dipakai opsional)
function toast(msg, icon) {
  if (window.Swal) {
    Swal.fire({ toast: true, position: 'top-end', icon: icon || 'success', title: msg, showConfirmButton: false, timer: 2500, timerProgressBar: true });
  }
}

// Registrasi Service Worker untuk PWA
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function () {
    const swPath = document.body.getAttribute('data-sw-path');
    if (swPath) {
      navigator.serviceWorker.register(swPath).catch(function (err) {
        console.warn('SW registration failed:', err);
      });
    }
  });
}

