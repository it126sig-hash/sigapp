# 2026-11-28 — Log Progres & Debugging: Perbaikan Workflow Pajak, Integrasi CashOut V2, & Halaman Khusus Kelola Pajak

- **Tanggal Mulai:** 2026-11-28
- **Modul Terkait:** `Keuangan` *(sub-domain `Pajak` & `CashOut`)*
- **Mode Tugas:** `FEATURE` *(mencakup `BUGFIX` workflow & keamanan modul Pajak)*
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen Putaran 2 & Sinkronisasi Docs`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. **Posisi Modul:** Pajak tetap resmi menjadi bagian dari Modul `Keuangan` (`App\*\Keuangan\Pajak*`), dengan halaman khusus di `/keuangan/pajak` (alias `/pajak`).
2. **Integrasi List CashOut (Opsi A — Disetujui User):** Menggunakan arsitektur CashOut V2 via `PajakSourceAdapter` (`pajak_pph42` & `pajak_ppn`) di `SumberPembayaranService` (`/keuangan/sumber-pembayaran`) ditambah tombol shortcut **"Catat ke CashOut"** di halaman **Kelola Pajak** agar Keuangan memilih COA Biaya Pajak, Kas/Bank, & No Voucher -> masuk ke `cashout` + `cashout_alokasi` + `cashout_source` -> tampil otomatis di `/keuangan/cashout` & `/keuangan/laporan-cashout` dengan jaminan 0 duplikasi dan 0 double-counting di `finance_ledger`.
3. **Cakupan Jenis Pajak:** Fokus penuh pada **PPh Final 4(2) & PPN** (tabel `pajak`, milik modul Keuangan), dengan referensi *read-only* NOP PBB/BPHTB dari `legal` tanpa mengubah tabel modul `Legal`.
4. **RBAC:** Role `1` (Admin), `3` (Keuangan), dan `10` (Pajak) dapat mengakses `/keuangan/pajak`, mengelola data/berkas pajak (`FileAccessService`), dan membuka modal pajak; khusus pembuatan/void voucher CashOut dibatasi untuk Role `1` & `3` (Role `10` *read-only* status & nomor voucher).
5. **Rekap `/cashout/kavling`:** Kolom `Total Pajak` tetap tampil sebagai rincian pajak per kavling tanpa double-counting di `Grand Total`.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi work doc, migrasi DB menu/siteplan/master cashout, perbaikan RBAC & bug inti Backend Pajak | `Orchestrator` + `sigapp-engineer` | `DONE` | Migrasi sukses (`menus` id=64, `siteplan_menu_items` role 10, `list_cashout` id=17,18); RBAC, `cleanNumeric()`, `FileAccessService`, `FinanceLedgerService`, `SiteplanDetailService` fixed; 10/10 unit tests PASS |
| **Fase B** | Integrasi Pembayaran Pajak <-> CashOut V2 (`PajakSourceAdapter`, `SumberPembayaranService`, `CashOutService`), Anti Double-Counting, & Web/API Kelola Pajak | `sigapp-engineer` | `DONE` | `PajakSourceAdapter` (`pajak_pph42`/`pajak_ppn`) aktif di `SumberPembayaran`; `CashOutService` + `CashoutKavlingRepo` 0 double-count; Web/API Kelola Pajak + routes aktif; PHPUnit 14+28 tests PASS |
| **Fase C** | Perbaikan Bug Frontend Modal Pajak & Siteplan + Halaman Khusus Kelola Pajak (`sigapp-ui-acuan`) | `sigapp-frontend` | `DONE` | Halaman `/keuangan/pajak` + CSS/JS (`filemtime`, scoping, `#2057a3`) + modal Quick CashOut selesai; seluruh bug `siteplan/pajak.js`, `pajak.php`, `master.php/js`, & `modal_detail` diperbaiki; `php -l` + `node --check` + `git diff --check` PASS |
| **Fase D1** | QA Independen (`codegraph`, Playwright E2E + `$sigapp-local-testing`, UI Audit, CLI `php spark`) | `sigapp-qa` | `DONE` | Sertifikat QA **PASS** (Putaran 2 pasca surgical fix Fase 3B `master.js`; 0 broken callers, 0 console error, RBAC 403 JSON, 100% `REFACTORED`) |
| **Fase D2** | Sinkronisasi `docs/modules/Keuangan/MODULE.md`, `ModuleCatalog.php`, & Finalisasi Work Doc | `sigapp-docs` | `DONE` | `php spark module:sync Keuangan` dijalankan; `MODULE.md` & `ModuleCatalog.php` diperbarui; work doc difinalisasi |

---

## 3. Log Progres & Debugging

### [2026-11-28 08:24] Fase 1 — Eksplorasi & Plan Disetujui (`sigapp-explorer` + `Orchestrator`)
- **Temuan & Blast Radius:**
  - Terkonfirmasi Pajak adalah bagian resmi Modul `Keuangan` (`REFACTORED 100/100`), namun `ModuleCatalog.php` belum mencatat `owner_tables` `pajak`, `pph`, `ppn`.
  - Ditemukan 8 bug/celah backend (RBAC `PajakController` kosong, `cleanNumeric()` mengalikan desimal 100x, tanggal/int kosong tidak dinormalkan ke `null`, orphan upload file saat rollback, `FinanceLedgerService::getPajak()` tanpa `id_proyek`, Role `3` kena 403 di `FileAccessService` & tidak punya `can_edit_pajak` di Siteplan, trigger notifikasi asimetris, dan belum terintegrasi dengan CashOut V2).
  - Ditemukan 7 bug/celah frontend (`null >= 0` mematikan auto-hitung PPh, copy-paste bug PPN membaca `r.pph42_nilai`, crash `TypeError` jika variabel global/tarif kosong, stray `</script>` di `pajak.php`, `siteplan_menu_items` Role `10` kosong, deep-link `?tab=legal` salah selector, dan belum ada halaman khusus Kelola Pajak).
- **Approval User:** Plan disetujui dengan pilihan **Opsi A** untuk integrasi CashOut V2.

### [2026-11-28 08:50] Fase A — Migrasi DB, RBAC & Perbaikan Inti Backend Pajak (`sigapp-engineer`)
- **Perubahan:**
  - `app/Database/Migrations/2026-11-28-000001_AddKelolaPajakMenuAndSiteplanRole10.php` (seed menu `Kelola Pajak` id=64 untuk role 1,3,10; seed `siteplan_menu_items` id=63-65 & `siteplan_menu_roles` role 10 bersih; seed `list_cashout` id=17 `PPh Final 4(2)` & id=18 `PPN`).
  - `app/Controllers/Api/Keuangan/PajakController.php` (RBAC enforcement `[1,3,10]` dengan 403 JSON murni).
  - `app/Services/Keuangan/PajakService.php` (fix `cleanNumeric()` desimal & format ID, normalizer tanggal/int kosong -> `null`, validasi/re-kalkulasi finansial DB, validasi upload max 10MB + cleanup orphan file saat rollback, simetri notifikasi PPh & PPN).
  - `app/Services/FileAccessService.php` (Role `3` Keuangan diizinkan mengakses `file_upload` `id_group = 10`).
  - `app/Services/Keuangan/FinanceLedgerService.php` (`getPajak()` mengambil `id_proyek`, gating `isPajakCoveredByPaidCashout()` + validasi `tgl_bayar` mencegah double-counting dengan `cashout_alokasi`).
  - `app/Services/Siteplan/SiteplanService.php` (`can_edit_pajak` diperluas ke `[1,3,10]`) & `app/Services/Siteplan/SiteplanDetailService.php` (expose objek `pajak` + status `cashout` di detail kavling).
  - `tests/unit/Keuangan/PajakServiceTest.php` (10 unit tests / 45 assertions).
- **Debugging / Temuan:** Tidak ada error; `siteplan_menu_roles` Role `10` sebelumnya memiliki mapping duplikat `others_*` yang sudah dibersihkan di migrasi.
- **Verifikasi:** `php -l` 8/8 file PASS; `php spark migrate` PASS (DB terverifikasi); `vendor/bin/phpunit --no-coverage tests/unit/Keuangan/PajakServiceTest.php` PASS (`OK (10 tests, 45 assertions)`).

### [2026-11-28 09:05] Fase B — Integrasi CashOut V2, Anti Double-Counting, & Web/API Kelola Pajak (`sigapp-engineer`)
- **Perubahan:**
  - `app/Services/Keuangan/SumberPembayaran/PajakSourceAdapter.php` *(baru)* & `SumberPembayaranService.php` (registrasi adapter `pajak_pph42` & `pajak_ppn`, dedup `departemen_list` + filter `departemen=pajak`).
  - `app/Services/Keuangan/CashOutService.php` (anti-duplikasi/overpayment sumber pajak, dukungan `no_voucher` opsional, sinkronisasi `FinanceLedgerService::syncExpensesFromPajak()` pada `saveCashOutV2()` dan `voidCashOut()`).
  - `app/Repositories/Keuangan/Cashout/CashoutKavlingRepo.php` & `CashoutKavlingService.php` (0 double-counting antara `total_pajak` & `total_cashout_keu`, RBAC `can_pajak` diperluas ke `[1,3,10]`).
  - `app/Repositories/Keuangan/PajakRepository.php` & `app/Services/Keuangan/PajakService.php` (`getKelolaPajakRows()`, `getKelolaPajakMeta()`, `getKelolaPajakList()`, `createCashoutFromPajak()`, serta penambahan status `cashout` pada `getOneBundle()`).
  - `app/Controllers/Web/Keuangan/PajakController.php` *(baru)*, `app/Controllers/Api/Keuangan/PajakController.php` (`meta`, `list`, `createCashout` Full JSON `RAW_JSON_READY`), & `app/Config/Routes.php` (9 rute aktif dengan Zero-Downtime legacy shims).
  - `tests/database/CashoutKavlingClassificationTest.php` (skenario E2E DB integrasi Pajak -> CashOut V2 -> Void -> 0 double-counting).
- **Debugging / Temuan:** Schema kolom `legal` menggunakan `pbb_pecah_nop`, `bphtb_nominal_tervalidasi`/`bphtb_nominal_disetujui`, `bphtb_tanggal_pembayaran` dan tabel tipe bernama `tipe` (bukan `tipe_rumah`); query `PajakRepository` telah disesuaikan terhadap metadata DB aktual.
- **Verifikasi:** `php -l` 11/11 file PASS; `php spark routes` bersih; PHPUnit target (`PajakServiceTest` + `CashoutKavlingClassificationTest`) PASS (`14 tests, 93 assertions`); PHPUnit regresi CashOut & Sumber Pembayaran PASS (`28 tests, 614 assertions`).

### [2026-11-28 09:14] Fase C — Halaman Khusus Kelola Pajak & Perbaikan Bug Frontend (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/keuangan/pajak/index.php` *(baru)*, `public/assets/css/keuangan-pajak.css` *(baru)*, `public/assets/js/keuangan-pajak.js` *(baru)* — Halaman Kelola Pajak dengan 5 KPI cards, filter cascade Proyek/Cluster/Jalan/Status Pajak/Status CashOut/Search, DataTables Full JSON, & Modal Quick CashOut `#modal_pajak_cashout` sesuai standar `sigapp-ui-acuan`.
  - `app/Views/siteplan/pajak.php` & `public/assets/js/siteplan/pajak.js` — Hapus stray `</script>`, tambah box `#pajak-cashout-summary`, `accept=".pdf,.jpg,.jpeg,.png"`, perbaiki bug `null >= 0` PPh, copy-paste bug PPN + event change `#pajak-ppn_tarif`, guard globals (`pph`/`ppn`/`dt_proyek`/`sh.data2`/`r.token`), `.custom-file-label`, serta penutupan modal bersih + callback `window.onPajakSaved`.
  - `app/Views/siteplan/master.php` (izinkan Role `3` memuat partial `siteplan/pajak`), `public/assets/js/siteplan/master.js` (fix deep-link `?tab=legal` & `?tab=pajak`), `app/Views/siteplan/partials/modal_detail.php` & `public/assets/js/siteplan-detail-modal.js` (render `#dt-pajak-summary-wrap` ringkasan PPh 4(2), PPN, & status CashOut).
- **Debugging / Temuan:** Tidak ada error; seluruh file bebas `time()` dan hardcode `uploads/`.
- **Verifikasi:** `php -l` 4/4 View PASS; `node --check` 4/4 JS PASS; `git diff --check` bersih.

### [2026-11-28 09:24] Fase D1 (Putaran 1) — QA Independen (`sigapp-qa`) — `FAIL` (1 Bug Deep-Link Frontend)
- **Hasil Lulus:** Codegraph 0 broken callers, `php spark routes` & `module:status` (100% `REFACTORED`), PHPUnit unit test 10/10 PASS, `/keuangan/pajak` (0 console error, API Full JSON, 5 KPI, cascade filter, mobile 375x812), modal `#modal_divisi10` (auto-calc PPh/PPN + `FileAccessService` 200 OK untuk Role 3), modal `#modal_pajak_cashout`, `/keuangan/sumber-pembayaran` (57 item Pajak), `/keuangan/cashout`, `/cashout/kavling`, Siteplan Role 3, & RBAC Negatif (`citra` -> HTTP 403 JSON).
- **Temuan Debugging (`FAIL` — Domain Frontend):**
  - Membuka `/siteplan/view?id_kavling=338&tab=pajak` memicu `TypeError: Cannot read properties of undefined (reading 'legal')` di `scripts.js:440` karena `handlePendingNotificationDeepLink()` di `public/assets/js/siteplan/master.js:5699-5720` memakai `setTimeout(..., 500)` yang mendahului selesainya AJAX `detail_kavling()` (`dr` masih `undefined`).
- **Tindak Lanjut (Fase 3B):** Delegasi surgical fix ke `sigapp-frontend` untuk mengganti `setTimeout(..., 500)` dengan event `$('#modal_detail').one('shown.bs.modal', ...)` setelah `dr` terisi.

### [2026-11-28 09:28] Fase 3B — Surgical Bugfix Deep-Link Race Condition (`sigapp-frontend`)
- **Perubahan:** `public/assets/js/siteplan/master.js` (`window.handlePendingNotificationDeepLink`, baris 5684–5755) — mengganti `setTimeout(..., 500)` dengan listener namespaced `$('#modal_detail').off('shown.bs.modal.notifDeepLink').one('shown.bs.modal.notifDeepLink', ...)`, guard `dr`, normalisasi `aria-selected`/`.active` (hanya 1 tab aktif), dan expand `#detail-legal-pajak` via `shown.bs.tab.notifDeepLink`.
- **Verifikasi:** `node --check public/assets/js/siteplan/master.js` PASS; `git diff --check public/assets/js/siteplan/master.js` PASS. Lanjut Re-QA (`sigapp-qa`).

### [2026-11-28 09:31] Fase D1 (Putaran 2) — Re-Verifikasi QA Independen (`sigapp-qa`) — `PASS`
- **Hasil Re-Verifikasi:**
  - Deep-link `/siteplan/view?id_kavling=338&tab=pajak` & `/siteplan/view?id_kavling=338&tab=legal`: **0 JS `TypeError`**, `#modal_detail` terbuka, hanya `#dt-legal-tab` yang `.active` (`aria-selected="true"`), accordion `#detail-legal-pajak` terbuka (`.show`), dan `#dt-pajak-summary-wrap` terender 2 card ringkasan PPh 4(2) & PPN.
  - Smoke-check `/keuangan/pajak`: 0 console errors, KPI & DataTable (`227 kavling`) normal.
  - Codegraph 0 broken callers, `php spark routes` OK, `php spark module:status` Keuangan `100% REFACTORED`.
- **Sertifikat QA:** `PASS`. Lanjut Fase D2 (`sigapp-docs`).

---

### [2026-11-28 09:35] Fase D2 — Sinkronisasi Dokumentasi & Katalog Modul (`sigapp-docs`) — DONE
- **Pekerjaan yang Diselesaikan:**
  - Mendaftarkan file baru (`app/Controllers/Web/Keuangan/PajakController.php`, `app/Database/Migrations/2026-11-28-000001_AddKelolaPajakMenuAndSiteplanRole10.php`, `app/Services/Keuangan/SumberPembayaran/PajakSourceAdapter.php`, `app/Views/keuangan/pajak/`, `public/assets/css/keuangan-pajak.css`, `public/assets/js/keuangan-pajak.js`, dll.) ke array modul `Keuangan` di `app/Libraries/ModuleManager/ModuleCatalog.php` serta memperkaya `owner_tables` dengan `pajak`, `pph`, dan `ppn`.
  - Menjalankan `php spark module:sync Keuangan` untuk memperbarui `docs/modules/Keuangan/MODULE.md` secara otomatis.
  - Memperbarui bagian kurasi `MODULE.md` (database owner tables `pajak`, `pph`, `ppn`, serta Change Log entri `[2026-11-28] [FEATURE + BUGFIX]`).
  - Memperbarui status work doc menjadi `COMPLETED`, memperbarui seluruh baris tabel pelacak progres per fase menjadi `DONE`, dan mengisi `## 4. Ringkasan File Final` agar sinkron 100% dengan output `git status --short`.

## 4. Ringkasan File Final (Sinkron 100% dengan `git status --short`)
- `M app/Config/Routes.php`
- `M app/Controllers/Api/Keuangan/PajakController.php`
- `M app/Libraries/ModuleManager/ModuleCatalog.php`
- `M app/Repositories/Keuangan/Cashout/CashoutKavlingRepo.php`
- `M app/Repositories/Keuangan/PajakRepository.php`
- `M app/Services/FileAccessService.php`
- `M app/Services/Keuangan/CashOutService.php`
- `M app/Services/Keuangan/Cashout/CashoutKavlingService.php`
- `M app/Services/Keuangan/FinanceLedgerService.php`
- `M app/Services/Keuangan/PajakService.php`
- `M app/Services/Keuangan/PencairanAkadService.php`
- `M app/Services/Keuangan/SumberPembayaran/SumberPembayaranService.php`
- `M app/Services/Siteplan/SiteplanDetailService.php`
- `M app/Services/Siteplan/SiteplanService.php`
- `M app/Views/keuangan/list-hasil-akad.php`
- `M app/Views/keuangan/partials/modal_batch_pencairan.php`
- `M app/Views/keuangan/partials/modal_batch_pengajuan.php`
- `M app/Views/keuangan/partials/modal_pencairan_akad.php`
- `M app/Views/siteplan/master.php`
- `M app/Views/siteplan/pajak.php`
- `M app/Views/siteplan/partials/modal_detail.php`
- `M docs/modul-notifikasi.md`
- `M docs/modules/Keuangan/MODULE.md`
- `M public/assets/js/pencairan-akad-modal.js`
- `M public/assets/js/siteplan-detail-modal.js`
- `M public/assets/js/siteplan/master.js`
- `M public/assets/js/siteplan/pajak.js`
- `M tests/database/CashoutKavlingClassificationTest.php`
- `M tests/unit/PencairanAkadBatchServiceTest.php`
- `M writable/modules/deadcode_Keuangan.json`
- `?? app/Controllers/Web/Keuangan/PajakController.php`
- `?? app/Database/Migrations/2026-11-28-000001_AddKelolaPajakMenuAndSiteplanRole10.php`
- `?? app/Services/Keuangan/SumberPembayaran/PajakSourceAdapter.php`
- `?? app/Views/keuangan/pajak/`
- `?? docs/2026-11-28-perbaikan-workflow-pajak-integrasi-cashout-halaman-kelola-pajak.md`
- `?? public/assets/css/keuangan-pajak.css`
- `?? public/assets/js/keuangan-pajak.js`
- `?? tests/unit/Keuangan/`
