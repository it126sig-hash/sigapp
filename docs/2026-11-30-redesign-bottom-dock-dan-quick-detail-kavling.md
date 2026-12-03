# 2026-11-30 — Log Progres & Debugging: Redesign Bottom Dock Menu Siteplan & Quick Detail Kavling

- **Tanggal Mulai:** 2026-11-30
- **Modul Terkait:** `Siteplan`
- **Mode Tugas:** `FEATURE` + `UI_REPORT`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Putaran 2 & Sinkronisasi Dokumentasi`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. Mengubah menu aksi Siteplan (`app/Views/siteplan/master.php`) dari floating dock (`.float`) menjadi **fixed bottom dock bar** (`bottom: 0`, sejajar di kanan sidebar pada `>= 768px`), tetap mempertahankan `<select id="siteplan-admin-dock-select">` untuk Admin dan warna tombol dari `btn_class` DB `siteplan_menu_items`.
2. Menambahkan fitur **Detail Singkat Kavling (`Quick Detail Card`)** saat klik kiri tunggal pada satu kavling di kanvas, menampilkan: Header (identitas, tipe/luas, status transaksi/akad, tombol `Lihat Detail` & `Tutup`), **Progress Bangunan + Tanggal Turun Pembangunan**, **Tagihan + Tanggal Jatuh Tempo (jika ada)**, **Hasil Akad + Tanggal Pengajuan**, **Target Kerja (jika ada)**, dan **Tag Masalah (jika ada)**.
3. Data quick detail dilayani oleh endpoint ringan `GET /api/siteplan/quick-detail/(:num)` (`SiteplanDetailService::getQuickDetail`) agar 100% konsisten dengan rumus `#modal_detail` tanpa memperlambat `load_kavling`.
4. Quick detail hanya muncul pada single left-click/tap tanpa multi-select (`Ctrl`/`Meta`/`Shift`) dan saat tidak ada mode interaktif kanvas yang aktif.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi Work Doc + Backend Quick-Detail API (`Repository`, `Service`, `Controller`, `Routes`, Unit Test) | `Orchestrator` + `sigapp-engineer` | `DONE` | Endpoint `GET /api/siteplan/quick-detail/(:num)` siap; `php -l` bersih; PHPUnit `14 tests, 86 assertions` PASS |
| **Fase B** | Redesign Fixed Bottom Dock Menu Siteplan (`siteplan-bottom-dock.css`, `master.php`, `master.js`, `tiket-masalah.js`, `style.css`) | `sigapp-frontend` | `DONE` | Fixed bottom dock (`bottom: 0`) aktif; `<select>` Admin & warna DB dipertahankan; tinggi kanvas & urgent toggle tersinkron; `php -l` & `node --check` bersih |
| **Fase C** | Implementasi UI & JS Quick Detail Card saat klik 1 kavling + Guard Interaksi | `sigapp-frontend` | `DONE` | `#siteplan-quick-detail-card` + `quick-detail.js` + `siteplan-quick-detail.css` terintegrasi; `php -l`, `node --check`, `git diff --check` bersih |
| **Fase D** | QA Independen (`D1`) & Sinkronisasi Docs (`D2`) | `sigapp-qa` + `sigapp-docs` | `DONE` | `D1` QA Putaran 2 `PASS`; `D2` `module:sync Siteplan`, `MODULE.md`, & work doc difinalisasi |

---

## 3. Log Progres & Debugging

### [2026-11-30 12:07] Fase 1 — Eksplorasi & Plan Disetujui (`sigapp-explorer`)
- **Temuan & Blast Radius:**
  - `SiteplanMenuService::renderForRole()` merender `.float.div_menu[data-siteplan-role]` ke `#menu_here`; seluruh `id`, `onclick`, dan `btn_class` harus dipertahankan agar `planning.js`, `produksi.js`, `tiket-masalah.js`, `backfill-selesai.js`, `target.js`, dan `SIGAPPMobileBottomNav` tetap utuh.
  - `syncSiteplanMainHeight()` (`master.js`) dan `.siteplan-urgent-toggle` (`master.php`) perlu memperhitungkan tinggi aktual fixed bottom dock agar kanvas, `#filter-side`, dan tombol urgent tidak tertutup.
  - `load_kavling` tidak memuat lengkap data konsumen/tagihan jatuh tempo/pengajuan akad/target kerja/tiket masalah di semua filter divisi, sedangkan `getDetail()` terlalu berat (15+ tabel & API eksternal); oleh karena itu ditambahkan endpoint ringan `GET /api/siteplan/quick-detail/(:num)` berbasis `SiteplanDetailService` & `PencairanAkadService`.
- **Debugging / Temuan:** Revisi plan disetujui User (pertahankan `<select>` Admin dan warna DB `btn_class`, plus tambahan fitur quick detail kavling).

### [2026-11-30 12:15] Fase A — Backend Quick-Detail API (`sigapp-engineer`)
- **Perubahan:**
  - `app/Config/Routes.php`: tambah route `GET api/siteplan/quick-detail/(:num)` (`filter => 'login'`).
  - `app/Controllers/Api/Siteplan/SiteplanController.php`: tambah `quickDetail(?int $idKavling = null)` dengan envelope Full JSON `BaseApiController`.
  - `app/Services/Siteplan/SiteplanDetailService.php`: tambah `getQuickDetail()` + helper konsisten `#modal_detail` (tagihan, jatuh tempo, hasil akad `tenor`, status_info, target kerja, tag masalah).
  - `app/Repositories/Siteplan/SiteplanRepository.php`: tambah query ringan `getQuickDetailKavlingHeader`, `getActiveTiketMasalahByKavling`, `getActiveTargetKerjaByKavling`, `getLatestPencairanAkadPaymentDate`.
  - `tests/unit/SiteplanQuickDetailTest.php`: tambah 14 unit test PHPUnit.
- **Debugging / Temuan:** Tidak ada.
- **Verifikasi:** `php -l` 0 error pada semua file; `php spark routes` rute terdaftar; `vendor\bin\phpunit --no-coverage tests\unit\SiteplanQuickDetailTest.php` -> `OK (14 tests, 86 assertions)`.

### [2026-11-30 12:21] Fase B — Fixed Bottom Dock Menu Siteplan (`sigapp-frontend`)
- **Perubahan:**
  - `public/assets/css/siteplan-bottom-dock.css` (Baru): CSS fixed bottom dock (`bottom: 0`, selaras sidebar `290px` / `110px`), mempertahankan `#siteplan-admin-dock-select`, warna tombol DB `btn_class`, upward `#planningCollapse`, dukungan `.dark-layout`, & mobile sheet `< 768px`.
  - `app/Views/siteplan/master.php`: hapus inline CSS `.float`, muat `siteplan-bottom-dock.css` untuk semua role via `filemtime`, offset `.siteplan-urgent-toggle` & `.siteplan-urgent-panel` pakai `--siteplan-bottom-dock-height`.
  - `public/assets/js/siteplan/master.js`: update `syncSiteplanMainHeight()` ukur tinggi aktual `#menu_here`, set `--siteplan-bottom-dock-height`, ekspor `window.syncSiteplanMainHeight`, observer `menu-collapsed`, toggle `is-dock-actions-hidden`.
  - `public/assets/js/siteplan/tiket-masalah.js`: sinkronkan `--siteplan-bottom-dock-height` dan `window.syncSiteplanMainHeight()` saat hide/restore `#menu_here`.
- **Debugging / Temuan:** `style.css` sudah kompatibel dengan `#sigapp-mobile-action-sheet #menu_here`, tidak perlu diubah.
- **Verifikasi:** `php -l app/Views/siteplan/master.php`, `node --check` (`master.js`, `tiket-masalah.js`), dan `git diff --check` semua lulus (exit 0).

### [2026-11-30 12:27] Fase C — Quick Detail Card Klik Kavling (`sigapp-frontend`)
- **Perubahan:**
  - `public/assets/css/siteplan-quick-detail.css` (Baru): Styling `<article id="siteplan-quick-detail-card">`, native `<progress>` per warna (Bangunan `#2057a3`, Tagihan `#ea580c`, Hasil Akad `#10b981`), container query, `.dark-layout`, dan compact mobile card.
  - `public/assets/js/siteplan/quick-detail.js` (Baru): `window.SiteplanQuickDetail` (`openForShape`, `close`, `refreshIfOpen`, `isOpen`), render header instan + skeleton, `AbortController` fetch `/api/siteplan/quick-detail/{id}`, clamping posisi, handler `Lihat Detail`, `Target Kerja`, `Tag Masalah`, sanitasi `escapeHtml`.
  - `app/Views/siteplan/master.php`: muat `siteplan-quick-detail.css` & `siteplan/quick-detail.js` via `filemtime`, mount `<article id="siteplan-quick-detail-card" hidden>`.
  - `public/assets/js/siteplan/master.js`: integrasi `openForShape` pada single left-click/tap kavling + guard mode interaktif + `group.hide()` saat `tap` + `close()` pada `Ctrl+Click`, klik kosong, `dragstart`, `contextmenu dblclick dbltap`, `hapus_seleksi`, `clearSiteplanDataShapes`, `applyShapeVisibilityFilter`, dan `Escape`.
- **Debugging / Temuan:** `siteplan-detail-modal.js` dan `style.css` tidak perlu diubah.
- **Verifikasi:** `php -l app/Views/siteplan/master.php`, `node --check` (`quick-detail.js`, `master.js`), dan `git diff --check` lulus (exit 0).

### [2026-11-30 12:51] Fase D1 (Putaran 1) — Inspeksi QA Independen (`sigapp-qa`) → `FAIL`
- **Temuan Lulus:** Codegraph callers bersih (`0 broken callers`), `php spark routes` OK, PHPUnit `14 tests, 86 assertions` PASS, `module:deadcode` bersih, Fixed Bottom Dock (`#menu_here` + `--siteplan-bottom-dock-height` + manual seleksi tag masalah + mobile `375px`) & interaksi guards (`Ctrl+Click`, `Escape`, klik kosong, `Tambah Jalan`) lulus, API `quick-detail/{id}` langsung mengembalikan Full JSON akurat.
- **Temuan Gagal (Blocker — Frontend):**
  - **Gejala:** Fetch `GET /api/siteplan/quick-detail/{id}` saat klik 1 kavling mengenai `http://localhost/api/siteplan/quick-detail/{id}` (`404 Not Found`).
  - **RCA:** `app/Views/template/menu.php:16` memakai `const base_url = "..."` (lexical global binding, bukan properti `window`), sedangkan `getBaseUrl()` di `public/assets/js/siteplan/quick-detail.js:26-29` hanya memeriksa `window.base_url`, sehingga jatuh ke fallback `'/'`.
- **Tindak Lanjut:** Fase 3B surgical fix oleh `sigapp-frontend` pada `public/assets/js/siteplan/quick-detail.js`.

### [2026-11-30 12:52] Fase 3B — Surgical Bugfix `getBaseUrl()` (`sigapp-frontend`)
- **Perubahan:** `public/assets/js/siteplan/quick-detail.js` (L26-31): `getBaseUrl()` kini memprioritaskan lexical global `base_url` (`typeof base_url === 'string' && base_url !== ''`) sebelum `window.base_url` dan `'/'`, dengan normalisasi trailing slash tunggal.
- **Verifikasi:** `node --check public/assets/js/siteplan/quick-detail.js` lulus (exit 0); 0 trailing whitespace. Menunggu re-test `sigapp-qa` putaran 2.

### [2026-11-30 20:01] Fase 4 / D2 — Penyesuaian Posisi Quick Detail Pojok Kiri Desktop & Redesign Tooltip Hover Konva (`sigapp-docs`) — DONE
- **Perubahan Lanjutan yang Diselesaikan:**
  - `public/assets/js/siteplan/quick-detail.js`:
    - `positionCard()` kini selalu menempatkan `#siteplan-quick-detail-card` di pojok kiri atas `#stage-parent` (`left: 12px`, `top: 12px`) pada desktop (`>= 768px`) dengan `maxHeight` menjaga jarak aman terhadap `#menu_here`, dan mereset inline style pada mobile (`< 768px`).
  - `public/assets/js/siteplan/master.js`:
    - Redesign tooltip hover Konva (`tooltip`, `tooltipbg`, `setSiteplanTooltip`) menjadi kartu putih (`#ffffff`), border abu tipis (`#d8dde3`), `cornerRadius: 8`, drop shadow (`rgba(15, 23, 42, 0.16)`, `shadowBlur: 12`), tipografi `'Plus Jakarta Sans'`, serta tepat 2 baris:
      1. `{{Nama Jalan}} No. {{no Kavling}} ({{Tipe Rumah}})`
      2. `Harga Jual : {{Harga Jual}}`
    - Menghapus helper `compositeTooltipLines` & `compositeRowSummary` yang sudah tidak terpakai di `master.js` (`composite-shape.js` tidak diubah).
- Menjalankan `php spark module:sync Siteplan` dan memperbarui `docs/modules/Siteplan/MODULE.md`.
- Memverifikasi status dokumen kerja `COMPLETED` dan `git status --short`.

---

## 4. Ringkasan File Final
- `app/Config/Routes.php` (Modified)
- `app/Controllers/Api/Siteplan/SiteplanController.php` (Modified)
- `app/Services/Siteplan/SiteplanDetailService.php` (Modified)
- `app/Repositories/Siteplan/SiteplanRepository.php` (Modified)
- `tests/unit/SiteplanQuickDetailTest.php` (New)
- `public/assets/css/siteplan-bottom-dock.css` (New)
- `public/assets/css/siteplan-quick-detail.css` (New)
- `public/assets/js/siteplan/quick-detail.js` (New)
- `app/Views/siteplan/master.php` (Modified)
- `public/assets/js/siteplan/master.js` (Modified)
- `public/assets/js/siteplan/tiket-masalah.js` (Modified)
- `docs/modules/Siteplan/MODULE.md` (Modified)
- `docs/2026-11-30-redesign-bottom-dock-dan-quick-detail-kavling.md` (Modified)
