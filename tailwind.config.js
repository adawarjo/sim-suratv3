/**
 * Konfigurasi build Tailwind CSS untuk SIM-Surat.
 *
 * PENTING — DIBACA SEBELUM MENAMBAH HALAMAN/FITUR BARU:
 * Sejak v1.16.3, Tailwind di-build jadi file CSS statis (assets/css/tailwind.min.css),
 * BUKAN lagi Play CDN yang meng-compile class secara live di browser. Konsekuensinya:
 * setiap kali menambah file .php/.js baru yang memakai class Tailwind yang BELUM
 * pernah dipakai sebelumnya di file manapun, file CSS ini WAJIB di-build ulang,
 * kalau tidak class barunya tidak akan punya efek apa pun (tidak error, cuma diam
 * tidak bergaya).
 *
 * Cara build ulang (butuh Node.js terpasang, hanya untuk development, TIDAK
 * dibutuhkan oleh server produksi saat aplikasi berjalan):
 *   npm install
 *   npm run build:css
 *
 * Atau langsung tanpa install lebih dulu:
 *   npx tailwindcss@3 -c tailwind.config.js -i tailwind.input.css -o assets/css/tailwind.min.css --minify
 */
module.exports = {
  content: [
    './**/*.php',
    './assets/js/**/*.js',
  ],
  safelist: [
    // Jaring pengaman kecil untuk kelas warna brand di shade yang jarang muncul literal
    { pattern: /^(bg|text|ring|border)-brand-(50|100|500|600|700|800)$/ },
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          50: 'var(--brand-50)',
          100: 'var(--brand-100)',
          200: 'var(--brand-200)',
          500: 'var(--brand-500)',
          600: 'var(--brand-600)',
          700: 'var(--brand-700)',
          800: 'var(--brand-800)',
          900: 'var(--brand-900)',
        },
      },
    },
  },
  plugins: [],
};

