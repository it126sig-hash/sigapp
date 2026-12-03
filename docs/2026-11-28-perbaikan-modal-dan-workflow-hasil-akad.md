# 2026-11-28 — Log Progres & Debugging: Perbaikan Modal Pengajuan Batch & Workflow Kelola Hasil Akad

- **Tanggal Mulai:** 2026-11-28
- **Modul Terkait:** `Keuangan` (Hasil Akad / Pencairan Akad)
- **Mode Tugas:** `BUGFIX` + `UI_REPORT` / `FEATURE`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen & Sinkronisasi Docs`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. **Perbaikan 3 Bug Modal `#modal_batch_pengajuan` (`#btn-batch-pengajuan`) + `#modal_batch_pencairan`:**
   - Perbaiki struktur `<form class="modal-content">` agar `.modal-header`, `.modal-body`, dan `.modal-footer` menjadi direct flex children sesuai Bootstrap 4 `.modal-dialog-scrollable` dan tidak pecah/overflow di layar kecil.
   - Hapus `text-white` pada `#batch-modal-grand-total` agar nominal Total Pengajuan terbaca kontras (`#163f78`) di atas background biru muda `.alert-primary`.
   - Pasang konfirmasi tutup modal menggunakan `window.initModalListener` (`public/assets/js/scripts.js`) pada `#modal_batch_pengajuan` dan `#modal_batch_pencairan` dengan bypass `.data('isConfirmedClose', true)` saat submit berhasil.
2. **Perilaku Kavling Belum Diatur Termin di Modal Batch (Bug W1 — Opsi A Disetujui):**
   - Hilangkan mutasi `INSERT` auto-termin `100%` dari `PencairanAkadService::getEligibleBatchKavling()` (jadikan 100% *read-only*). Kavling yang belum diatur terminnya diberi status `Belum Atur Retensi/Termin` agar alur 4 langkah (`Retensi → Termin → Pengajuan → Pencairan`) terjaga dan Langkah 1 Retensi tidak terblokir.
3. **Penyempurnaan UX 4-Langkah Kelola Hasil Akad (Bug W2, W3, W4):**
   - Tampilkan 3 tombol cepat langsung di Tab 2 Termin (`Preset 100%`, `Preset 30/60/10`, `+ Tambah Manual`), perbaiki copy judul, dan sediakan panduan alur 4 langkah antar-tab.
   - Konsistenkan form Pengajuan Single di `#pencairan_akad_modal` (default `tanggal_pengajuan` hari ini, tampilkan input opsional `tanggal_rencana_cair` & `lampiran_surat`, tampilkan `nomor_batch` & link `access_url` di tabel, perbaiki `colspan="8"`, validasi nominal cair, isi `#pa-label-konsumen` dari `getData()`, dan trigger event refresh `pencairanAkad:updated`).
   - Rapikan nested `$db->transStart()` pada `cairkanBatch()` & `voidBatch()` serta sinkronisasi `pencairan_akad_plan.status` saat pengajuan di-void atau lunas penuh.
4. **Pemisahan Asset CSS/JS Sesuai `sigapp-ui-acuan` (Opsi A Disetujui):**
   - Ekstrak inline `<style>` & `<script>` `list-hasil-akad.php` serta inline `<style>` `modal_pencairan_akad.php` ke `public/assets/css/hasil-akad.css` dan `public/assets/js/hasil-akad.js` dengan cache-busting `?v=<?= filemtime(...) ?>`.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi Work Doc + Perbaikan Modal `#modal_batch_pengajuan` & `#modal_batch_pencairan`, `initModalListener`, & Ekstraksi CSS/JS (`hasil-akad.css`, `hasil-akad.js`) | `Orchestrator` + `sigapp-frontend` | `DONE` | Scrollable flex `<form class="modal-content">`, kontras `#batch-modal-grand-total` (`#163f78`), `initModalListener` + `isConfirmedClose`, CSS/JS diekstrak (`php -l`, `node --check`, `git diff --check` lulus) |
| **Fase B** | Perbaikan Backend Workflow (`PencairanAkadService`: read-only `getEligibleBatchKavling`, `nama_konsumen`/`nomor_batch`, nested transaction & status sync, unit test) | `sigapp-engineer` | `DONE` | `getEligibleBatchKavling()` 100% read-only + `needs_setup_kavlings`, `getData()` tambah `nama_konsumen`/`nomor_batch`/`access_url`, hapus nested `transStart()`, tambah `syncPlanStatus()`, PHPUnit 19/19 PASS |
| **Fase C** | Penyempurnaan UX 4-Langkah Kelola Hasil Akad (`modal_pencairan_akad.php`, `pencairan-akad-modal.js`, preset cepat, auto-refresh, validasi cair) | `sigapp-frontend` | `DONE` | Stepper 4-langkah interaktif, 3 tombol cepat Termin (`100%`, `30/60/10`, `+ Manual`), `needs_setup_kavlings` box, auto-fill tanggal & `tanggal_rencana_cair`/`lampiran_surat`, 9 kolom + `nomor_batch`/`access_url`, validasi cair, auto-refresh `pencairanAkad:updated`, 0 inline `<style>` |
| **Fase D1** | Inspeksi QA Independen (`codegraph`, Playwright E2E desktop + mobile via `$sigapp-local-testing`, CLI `php spark`) | `sigapp-qa` | `DONE` | Sertifikat QA **PASS**: 0 broken callers, 0 console/HTTP error, layout scrollable lulus `800×600` & `390×664`, kontras `#163f78`, `initModalListener` (`z-index: 12000`), PHPUnit 19/19 PASS |
| **Fase D2** | Sinkronisasi `ModuleCatalog.php`, `php spark module:sync Keuangan`, update `MODULE.md`, & Finalisasi Work Doc | `sigapp-docs` | `DONE` | `ModuleCatalog.php` (`pencairan_akad_batch`, `keuangan/partials`, `hasil-akad.{css,js}`), `php spark module:sync Keuangan`, `MODULE.md` & Work Doc selesai disinkronkan |

---

## 3. Log Progres & Debugging

### [2026-11-28 07:31] Fase 1 — Eksplorasi, RCA, & Plan Disetujui (`sigapp-explorer` & `Master Orchestrator`)
- **Temuan & Blast Radius:**
  - `modal_pencairan_akad.php` + `pencairan-akad-modal.js` dipakai di 3 halaman (`keuangan/list-hasil-akad.php`, `siteplan/keuangan.php`, `laporan/hasil-akad.php`) dan `PencairanAkadService::getData()` dipanggil lintas modul oleh `SiteplanDetailService.php`.
  - RCA Bug 1a: `<form id="form-batch-pengajuan">` berada di dalam `<div class="modal-content">` memutus direct flex children Bootstrap `.modal-dialog-scrollable` (juga terjadi pada `modal_batch_pencairan.php`).
  - RCA Bug 1b: `#batch-modal-grand-total` memakai class `text-white` di dalam `.alert-primary` (bg `#eaf2ff`, color `#163f78`).
  - RCA Bug 1c: `initModalListener` belum dipasang pada `#modal_batch_pengajuan` maupun `#modal_batch_pencairan`.
  - RCA Workflow W1–W4: `getEligibleBatchKavling()` melakukan side-effect `INSERT` Termin 1 = 100% yang memblokir Langkah 1 Retensi; preset Termin tersembunyi di popup SweetAlert; form single menyembunyikan rencana cair & lampiran; mutasi modal single tidak me-refresh tabel host; nested `transStart()` di `cairkanBatch()`/`voidBatch()`.
- **Status Plan:** Artefak `implementation_plan.md` disetujui User pada `2026-11-28 07:39`.

### [2026-11-28 07:45] Fase A — Perbaikan Modal Batch, `initModalListener`, & Ekstraksi Asset (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/keuangan/partials/modal_batch_pengajuan.php` & `modal_batch_pencairan.php`: memindahkan `<form>` menjadi elemen `.modal-content` langsung (direct flex children `.modal-header`, `.modal-body`, `.modal-footer`), menstandarkan modal header putih + `.detail-title-icon` sesuai `sigapp-ui-acuan`, serta menghapus `text-white` pada `#batch-modal-grand-total`.
  - `app/Views/keuangan/list-hasil-akad.php`: menghapus inline `<style>` (~332 baris) & inline `<script>` (~1364 baris), memuat `assets/css/hasil-akad.css` & `assets/js/hasil-akad.js` dengan `?v=<?= filemtime(...) ?>`.
  - `public/assets/css/hasil-akad.css`: CSS scoped (`.list-hasil-akad-page`, `#modal-filter`, `#modal_batch_pengajuan`, `#modal_batch_pencairan`), flex scrollable `100dvh - 1rem`, kontras `#163f78`, dan `.swal2-container { z-index: 12000 !important; }`.
  - `public/assets/js/hasil-akad.js`: mengekstrak seluruh script halaman, memasang `window.initModalListener` pada `#modal_batch_pengajuan` & `#modal_batch_pencairan`, menambahkan bypass `.data('isConfirmedClose', true)` saat submit sukses, serta memasang listener `$(document).on('pencairanAkad:updated', ...)` untuk auto-refresh DataTables.
- **Debugging / Temuan:** Tidak ada.
- **Verifikasi:** `php -l` (3 view PHP) `No syntax errors detected`; `node --check public/assets/js/hasil-akad.js` exit `0`; `git diff --check` exit `0`.

### [2026-11-28 07:54] Fase B — Perbaikan Backend Workflow `PencairanAkadService` (`sigapp-engineer`)
- **Perubahan:**
  - `app/Services/Keuangan/PencairanAkadService.php`:
    - `getEligibleBatchKavling()` diubah menjadi 100% read-only (menghapus `ensurePlan()` & auto-insert Termin 1 = 100%), serta mengembalikan `needs_setup_kavlings`, `total_needs_setup`, `grand_total_available`, dan `suggested_nomor_batch`.
    - `getData()` & `getMkdtContext()` menambahkan `nama_konsumen` secara additive; `listPengajuan()` melakukan `LEFT JOIN pencairan_akad_batch` untuk `nomor_batch` serta menyertakan `access_url` & `download_url` dari `FileAccessService`.
    - Menambahkan `syncPlanStatus(?int $idPlan, int $actorId)` (`draft` / `diajukan` / `partial` / `paid`) dan memanggilnya pada `storePengajuanCore`, `storeBatchPengajuan`, `cairkanCore`, `voidCore`, dan `voidPayment`.
    - Menghilangkan nested `$this->db->transStart()` pada `cairkanBatch()` dan `voidBatch()` lewat flag `$manageTransaction` pada `cairkanCore()` & `voidCore()`.
  - `tests/unit/PencairanAkadBatchServiceTest.php`: menambah unit test untuk read-only `getEligibleBatchKavling()`, additive payload `getData()`, single outer transaction (`transDepth === 1`) + atomic rollback pada `cairkanBatch()`, serta sinkronisasi `pencairan_akad_plan.status` saat `voidBatch()`.
- **Debugging / Temuan:** `Api\Keuangan\PencairanAkadController` tidak perlu diubah karena `respondDual()` sudah meneruskan seluruh field additive pada mode Full JSON maupun legacy.
- **Verifikasi:** `php -l` PASS; `vendor/bin/phpunit --no-coverage tests/unit/PencairanAkadBatchServiceTest.php tests/unit/PencairanAkadListFilterTest.php tests/unit/PencairanAkadImportValidationTest.php` -> **OK (19 tests, 76 assertions, 0.297s)**.

### [2026-11-28 08:12] Fase C — Penyempurnaan UX 4-Langkah Kelola Hasil Akad & Integrasi `needs_setup_kavlings` (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/keuangan/partials/modal_batch_pengajuan.php` & `public/assets/js/hasil-akad.js`: menambahkan kotak info collapsible `#batch-needs-setup-box` untuk `needs_setup_kavlings` lengkap dengan tombol pintas **"Atur Retensi/Termin"** (menutup modal batch via `isConfirmedClose = true` lalu membuka `openPencairanAkadModal`), serta panduan saat belum ada kavling siap diajukan.
  - `app/Views/keuangan/partials/modal_pencairan_akad.php` & `public/assets/js/pencairan-akad-modal.js`:
    - Menghapus seluruh inline `<style>` (~282 baris) ke `public/assets/css/hasil-akad.css` dengan guard PHP `$GLOBALS['sigapp_hasil_akad_css_loaded']` (juga diset di `list-hasil-akad.php`) agar caller `siteplan/keuangan.php` & `laporan/hasil-akad.php` otomatis ter-cover.
    - Menambahkan stepper interaktif 4 langkah (`#pa-workflow-stepper`: `1. Retensi -> 2. Termin -> 3. Pengajuan -> 4. Pencairan`) dengan status live dan tombol navigasi antar-step.
    - Tab 2 Termin: mengganti copy divider & menambahkan 3 tombol cepat eksplisit (`#pa-btn-preset-100`, `#pa-btn-preset-306010`, `#pa-btn-add-tenor-manual` tanpa popup/overwrite baris terkunci) + alert `#pa-tenor-mismatch-alert` bila Retensi membuat Termin melebihi Dana Akad Bersih.
    - Tab 3 & 4 Pengajuan/Pencairan: auto-fill `tanggal_pengajuan` & `tanggal_cair` hari ini, menampilkan `tanggal_rencana_cair` & dropzone `lampiran_surat`, mengisi `#pa-label-konsumen` dari `getData()`, memperbarui `#tbl-pencairan-akad-pengajuan` menjadi 9 kolom dengan `colspan` dinamis, badge `nomor_batch`, & link `access_url` (`FileAccessService`), validasi client-side nominal cair, serta trigger event `pencairanAkad:updated` pada seluruh 6 mutasi sukses.
- **Debugging / Temuan:** Subagent Fase C pertama sempat terhenti karena error kuota `429` pada model `flash` setelah mengedit sebagian `modal_pencairan_akad.php`; dilanjutkan penuh oleh `sigapp-frontend` (model aktif) hingga seluruh checklist Fase C tuntas 100%.
- **Verifikasi:** `php -l` (3 view PHP) PASS; `node --check` (`pencairan-akad-modal.js` & `hasil-akad.js`) exit `0`; `git diff --check` exit `0`; grep `<style`, `uploads/`, `time()` pada 6 file Fase C -> 0 temuan.

### [2026-11-28 08:23] Fase D1 — Inspeksi QA Independen (`sigapp-qa`)
- **Hasil Sertifikat QA:** **`PASS`** (Departemen diuji: Keuangan — `nisalis` via `$sigapp-local-testing`).
- **Audit Codegraph & Callers:** 0 broken callers (`PencairanAkadService`, `SiteplanDetailService`, `openPencairanAkadModal`, `addPencairanAkadTenorRow`, dan seluruh partial modal).
- **Playwright E2E & UI Audit (`sigapp-ui-acuan`):**
  - `#modal_batch_pengajuan` dengan 3 kavling (`Rp 470,945,000`) pada viewport `800×600` dan `390×664`: `headerInsideContent: true`, `footerInsideContent: true`, `contentInsideViewport: true`, `.modal-body` scrollable (`overflowY: auto`).
  - Kontras `#batch-modal-grand-total`: `rgb(22, 63, 120)` (`#163f78`) di atas `.alert-primary` `rgb(234, 242, 255)` (`#eaf2ff`).
  - `initModalListener`: dialog konfirmasi SweetAlert2 tampil pada `z-index: 12000`; tombol `Tidak` menjaga modal terbuka, tombol `Ya` menutup bersih (`backdropCount: 0`).
  - `#pencairan_akad_modal`: `#pa-label-konsumen` menampilkan `"EVA WISNA"`, stepper 4 langkah interaktif, Tab 2 menampilkan 3 tombol cepat (`100%`, `30/60/10`, `+ Tambah Manual` tanpa popup Swal/overwrite), Tab 3 auto-fill tanggal hari ini + `tanggal_rencana_cair` & dropzone lampiran, tabel pengajuan 9 kolom (`colspan === 9`) + badge `nomor_batch`.
  - `#modal_batch_pencairan` pada `800×600`: scrollable rapi & `initModalListener` aktif; smoke check `/laporan/hasil-akad` 0 console error.
- **Verifikasi CLI:** `php spark routes` 27 rute utuh; `php spark module:deadcode Keuangan` 0 dead code di `PencairanAkadService`; PHPUnit `19 tests, 76 assertions` PASS; 0 console error & 0 HTTP 404/500.
- **Catatan Minor Non-Blocking:** Pada `#pa-workflow-stepper`, nomor bulat `1` tampil berdampingan dengan prefiks `1.` di label teks (opsional, tidak memengaruhi fungsi).

### [2026-11-28 08:26] Fase 4 / D2 — Sinkronisasi Dokumentasi & Finalisasi (`sigapp-docs`) — DONE
- **Katalog Modul (`app/Libraries/ModuleManager/ModuleCatalog.php`):**
  - Mendaftarkan tabel pemilik `pencairan_akad_batch` pada `owner_tables` modul `Keuangan` (sekaligus menutup temuan poin 5 audit `2026-11-22`).
  - Mendaftarkan folder view `keuangan/partials` pada `views` (6 partial modal), `hasil-akad.js` pada `assets_js`, dan `hasil-akad.css` pada `assets_css`.
- **Sinkronisasi Otomatis (`php spark module:sync Keuangan`):**
  - Berhasil disinkronkan (`[SYNCED] Keuangan -> docs\modules\Keuangan\MODULE.md`, `Last Synced: 2026-11-28 08:25:06 @ d236ce9`, Status `REFACTORED`, Readiness Score `100/100`).
  - Inventory otomatis ter-update: `pencairan_akad_batch` di `Owner Table(s)`, `syncPlanStatus(?int $idPlan, int $actorId)` di `Public PHP Services`, `Views (13 folder)` termasuk `app/Views/keuangan/partials`, dan `JavaScript (16 file)` termasuk `public/assets/js/hasil-akad.js`.
- **Pembaruan Kurasi `docs/modules/Keuangan/MODULE.md`:**
  - Memperbarui `## Key Functions` (`PencairanAkadService` & blok `Hasil Akad / Pencairan Akad — Modal Batch & Workflow 4-Langkah`), `## Notes` (cross-module callers & kontrak additive `getEligibleBatchKavling`/`getData`), mempertahankan `## Deprecated & Legacy Shims` (tidak ada deprecation baru), serta menambahkan entri terbaru `### [2026-11-28] [BUGFIX/FEATURE/UI_REPORT]` di puncak `## Change Log`.
- **Ledger & Notifikasi:**
  - `docs/MIGRATION_PROGRESS.md`: **Tidak diubah** (bukan mode `REFACTOR` modul penuh).
  - `docs/modul-notifikasi.md`: **Tidak diubah** (tidak ada perubahan notifikasi).

---

## 4. Ringkasan File Final

### A. File Milik Tugas Ini (Sinkron dengan `git status --short`)
- **Backend & Unit Test:**
  - `M app/Services/Keuangan/PencairanAkadService.php`
  - `M tests/unit/PencairanAkadBatchServiceTest.php`
- **Views:**
  - `M app/Views/keuangan/list-hasil-akad.php`
  - `M app/Views/keuangan/partials/modal_batch_pengajuan.php`
  - `M app/Views/keuangan/partials/modal_batch_pencairan.php`
  - `M app/Views/keuangan/partials/modal_pencairan_akad.php`
- **Frontend Assets (CSS & JS):**
  - `?? public/assets/css/hasil-akad.css` *(Baru)*
  - `?? public/assets/js/hasil-akad.js` *(Baru)*
  - `M public/assets/js/pencairan-akad-modal.js`
- **Module Catalog & Dokumentasi:**
  - `M app/Libraries/ModuleManager/ModuleCatalog.php`
  - `M docs/modules/Keuangan/MODULE.md`
  - `?? docs/2026-11-28-perbaikan-modal-dan-workflow-hasil-akad.md` *(Baru)*

### B. Artefak CLI / Non-Sumber di Working Tree
- `M writable/modules/deadcode_Keuangan.json` *(dihasilkan oleh eksekusi `php spark module:deadcode Keuangan` pada Fase D1 QA — bukan file sumber bisnis)*
