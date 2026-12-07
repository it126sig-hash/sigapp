# 2026-11-30 — Log Progres & Debugging: Perbaikan Filter Urgent Notification Center (MKDT & Keuangan)

- **Tanggal Mulai:** 2026-11-30
- **Modul Terkait:** `Notifikasi` *(lintas `SiteplanUrgentRepository` & `Keuangan`)*
- **Mode Tugas:** `BUGFIX`
- **Status Keseluruhan:** `COMPLETED` (`DONE`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. **MKDT (`sp3k_expire` & `rencana_akad`):** Konsumen/kavling yang sudah **Akad Indent** (`akad_indent = 1`, `akad_indent_tgl > '1000-01-01'`, `is_ajb = 'PPJB'`), **Akad AJB** (`akad = 1`, `akad_tgl > '1000-01-01'`), berstatus `status_mkdt` `'Akad'`/`'Batal'`, `is_batal = 1`, atau baris `mkdt` non-aktif (`kavling.id_mkdt != mkdt.id_mkdt`) wajib dikecualikan dari `sp3k_expire` dan `rencana_akad` di Notification Center, Siteplan Urgent Panel, dan Dashboard alert cards.
2. **Keuangan (`list jatuh tempo`):** Tagihan jatuh tempo wajib menghilang dari list jatuh tempo Notification Center, Siteplan Urgent Panel, dan ringkasan jatuh tempo ketika sudah dilakukan pembayaran / lunas (menutup celah `mkdt.is_lunas = 1`, `status_mkdt = 'Batal'`, `kavling.id_mkdt = mkdt.id_mkdt`, sinkronisasi `keuangan.sudah_dibayar` di jalur `PenagihanService::saveLegacyPayment()`, tampilan sisa tagihan pada pembayaran parsial, serta auto-refresh badge/Notification Center/Urgent Panel di `tagihan-bayar-modal.js` setelah pembayaran atau hapus riwayat bayar).
3. **Konsistensi Lintas Summary:** Selaraskan guard `is_lunas`, `status_mkdt != 'Batal'`, dan `kavling.id_mkdt = mkdt.id_mkdt` pada `SiteplanUrgentRepository::tagihanBaseBuilder()`, `Home::getDashboardFinanceSummary()`, dan `KeuanganRepository::getAllJatuhTempo()`.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Perbaikan Query Backend MKDT & Keuangan + Unit Test | `sigapp-engineer` | `DONE` | Query MKDT/Keuangan diperketat (`mkdtDateAlertBaseBuilder`, `tagihanBaseBuilder`, `Home`, `KeuanganRepository`, `PenagihanService`); `php -l` bersih; PHPUnit 5+22 test lulus |
| **Fase B** | Auto-Refresh UI Notification Center & Urgent Panel Pasca-Pembayaran | `sigapp-frontend` | `DONE` | `syncTagihanViewsAfterBookingChange()` di `tagihan-bayar-modal.js` diperbarui (`loadNotificationBadge`, `getNotif(true)`, `loadSiteplanUrgentPanel({ force: false })`); `node --check` & `git diff --check` bersih |
| **Fase C1** | Inspeksi QA Independen (Codegraph, Playwright E2E MKDT & Keuangan, CLI Spark) | `sigapp-qa` | `DONE` | Sertifikat QA `PASS`: PHPUnit 5/5 lulus, 0 broken callers, Playwright MKDT (`citra`) & Keuangan (`nisalis`) 0 console error, DB cross-check 0 mismatch |
| **Fase C2** | Sinkronisasi `MODULE.md`, `modul-notifikasi.md`, & Finalisasi Work Doc | `sigapp-docs` | `DONE` | Sinkronisasi modul (`Notifikasi`, `Siteplan`, `Keuangan`), pembaruan `modul-notifikasi.md`, finalisasi work doc (`COMPLETED`), serta pencocokan file final via `git status --short` selesai |

---

## 3. Log Progres & Debugging

### [2026-11-30 09:28] Fase 1 — Eksplorasi & Plan Disetujui (`sigapp-explorer`)
- **Temuan & Blast Radius:**
  - `SiteplanUrgentRepository::countMkdtDateAlerts()` (L68–104) & `getMkdtDateUrgent()` (L245–296) hanya mengecek `m.akad_tgl` dan `m.is_batal`, sehingga `akad_indent = 1` (`TransaksiService::saveStatus()` L811–827), `akad = 1`, `status_mkdt = 'Akad'/'Batal'`, `is_ajb = 'PPJB'`, dan `mkdt` historis (`k.id_mkdt != m.id_mkdt`) bocor ke `sp3k_expire` dan `rencana_akad`.
  - `SiteplanUrgentRepository::tagihanBaseBuilder()` (L357–379), `Home::getDashboardFinanceSummary()` (L230–253), & `KeuanganRepository::getAllJatuhTempo()` (L33–69) belum memeriksa `m.is_lunas`, `status_mkdt != 'Batal'`, dan `k.id_mkdt = m.id_mkdt`; `PenagihanService::saveLegacyPayment()` (L268) belum menyinkronkan `keuangan.sudah_dibayar`; dan `tagihan-bayar-modal.js` (`syncTagihanViewsAfterBookingChange()` L357–365) belum me-refresh `loadNotificationBadge()` / `getNotif(true)` / `loadSiteplanUrgentPanel()`.
- **Approval User (2026-11-30 09:34):** `bugfix_plan.md` disetujui dengan penegasan: *"notif list jatuh tempo menghilang ketika sudah dilakukan pembaaran"*.

### [2026-11-30 09:44] Fase A — Perbaikan Query Backend MKDT & Keuangan (`sigapp-engineer`)
- **Perubahan:**
  - `app/Repositories/Siteplan/SiteplanUrgentRepository.php`: Ekstrak `mkdtDateAlertBaseBuilder()` untuk `countMkdtDateAlerts()` & `getMkdtDateUrgent()` dengan join `k.id_kavling = m.id_kavling AND k.id_mkdt = m.id_mkdt` dan exclude `akad = 1`, `akad_tgl > '1000-01-01'`, `akad_indent = 1`, `akad_indent_tgl > '1000-01-01'`, `is_ajb = 'PPJB'`, `status_mkdt IN ('akad', 'batal')`, `is_batal = 1`. Perketat `tagihanBaseBuilder()` dengan `k.id_mkdt = m.id_mkdt`, `is_lunas = 0/NULL`, `status_mkdt != 'batal'`, serta agregasi `log_pembayaran_tagihan` (`lpt_agg`) untuk menyembunyikan tagihan yang alokasinya `>= nominal - 0.01` dan menghitung `sisa_tagihan` parsial di `getTagihanUrgent()`.
  - `app/Services/Siteplan/SiteplanUrgentService.php`: `formatTagihanItem()` menyertakan `nominal`, `nominal_terbayar`, `sisa_tagihan`, serta menampilkan format `Sisa Rp X (dari Rp Y)` bila dibayar sebagian.
  - `app/Controllers/Home.php` (`getDashboardFinanceSummary()`) & `app/Repositories/Keuangan/KeuanganRepository.php` (`getAllJatuhTempo()`): Diselaraskan dengan guard `k.id_mkdt = m.id_mkdt`, `is_lunas = 0/NULL`, `is_batal = 0/NULL`, dan `status_mkdt != 'batal'`.
  - `app/Services/Keuangan/PenagihanService.php`: Menambahkan `syncLegacyTagihanPayment()` & `parseLegacyTagihanIds()` pada `saveLegacyPayment()` agar pembayaran legacy via `bt-for`/`bt-for_bb` menyinkronkan `log_pembayaran_tagihan` / `keuangan.sudah_dibayar` secara aman.
  - `tests/unit/Notifikasi/SiteplanUrgentRepositoryTest.php`: Penambahan 5 skenario uji regresi MKDT & Keuangan.
- **Debugging / Temuan:**
  - Pada CI4 `BaseBuilder`, memanggil `getCompiledSelect()` setelah `join()` di builder utama mereset `$db->aliasedTables` dan memicu salah prefix alias saat memakai `DBPrefix`; solusi: kompilasi subquery `lpt_agg` sebelum builder utama dibangun.
  - `LogPembayaranTagihanRepository::recalculateSudahDibayarByMkdt()` dapat mereset `sudah_dibayar = 0` untuk tagihan lama tanpa baris `log_pembayaran_tagihan`, sehingga `syncLegacyTagihanPayment()` hanya mengkalkulasi ulang ID tagihan terkait.
- **Verifikasi:**
  - `php -l` pada seluruh 6 file PHP: `No syntax errors detected`.
  - `vendor/bin/phpunit --no-coverage tests/unit/Notifikasi/SiteplanUrgentRepositoryTest.php`: `OK (5 tests, 37 assertions)`.
  - `vendor/bin/phpunit --no-coverage tests/database/PembayaranTagihanAllocationTest.php tests/unit/Keuangan/KeuanganCashInApiBridgeTest.php`: `OK (22 tests, 195 assertions)`.

### [2026-11-30 09:47] Fase B — Auto-Refresh UI Notification Center & Urgent Panel (`sigapp-frontend`)
- **Perubahan:**
  - `public/assets/js/tagihan-bayar-modal.js` (L357–373): Menghapus early `return;` pada `syncTagihanViewsAfterBookingChange()` agar setelah `refreshTagihanList(true)` / `BookingVerifiedTab.reload()`, fungsi turut memanggil `loadNotificationBadge()`, `getNotif(true)`, dan `loadSiteplanUrgentPanel({ force: false })` secara guarded (`typeof ... === "function"`).
- **Debugging / Temuan:**
  - Di `public/assets/js/siteplan/master.js` (L5046–5110), `renderSiteplanUrgentPanel()` akan memaksa membuka panel kosong (`toggleSiteplanUrgentPanel(true)`) jika `total <= 0` dan `options.force === true`. Mengikuti pola `cashout_subkon.js` (L790–792), digunakan `{ force: false }` agar data panel ter-refresh tanpa memaksa membuka drawer saat item urgent menjadi 0.
- **Verifikasi:**
  - `node --check public/assets/js/tagihan-bayar-modal.js`: lulus (exit code 0).
  - `git diff --check`: lulus (exit code 0).

### [2026-11-30 09:54] Fase C2 — Sinkronisasi Dokumentasi & Finalisasi (`sigapp-docs`)
- **Aksi Dokumen:**
  - Menjalankan `php spark module:sync Notifikasi`, `Siteplan`, dan `Keuangan` untuk menyegarkan `docs/modules/*/MODULE.md`.
  - Memperbarui `docs/modul-notifikasi.md` dengan detail perbaikan filter MKDT & Keuangan serta auto-refresh view pembayaran.
  - Memperbarui `docs/2026-11-30-notifikasi-urgent-mkdt-keuangan.md` (`Status Keseluruhan: COMPLETED`, seluruh fase `DONE`, tambah log Fase C2).
  - Sinkronisasi seksi `## 4. Ringkasan File Final` dengan output `git status --short`.
- **Status Migrasi Progress:** Bukan mode `REFACTOR` penuh (`BUGFIX`), sehingga `docs/MIGRATION_PROGRESS.md` tidak diubah sesuai aturan.

---

## 4. Ringkasan File Final (Sinkron 100% dengan `git status --short`)
- **Routes / Config:**
  - `M app/Config/Routes.php`
- **Controllers & Models:**
  - `M app/Controllers/Api/Siteplan/SiteplanController.php`
  - `M app/Controllers/Home.php`
  - `M app/Models/KavlingModel.php`
- **Repositories & Services:**
  - `M app/Repositories/Keuangan/KeuanganRepository.php`
  - `M app/Repositories/Mkdt/StockRepository.php`
  - `M app/Repositories/Siteplan/SiteplanRepository.php`
  - `M app/Repositories/Siteplan/SiteplanUrgentRepository.php`
  - `M app/Repositories/Siteplan/TargetSiteplanRepository.php`
  - `M app/Repositories/Transaksi/KavlingRepository.php`
  - `M app/Services/Keuangan/PenagihanService.php`
  - `M app/Services/Siteplan/SiteplanDetailService.php`
  - `M app/Services/Siteplan/SiteplanService.php`
  - `M app/Services/Siteplan/SiteplanUrgentService.php`
  - `M app/Services/Siteplan/SiteplanVisualStatusService.php`
- **Views & Assets:**
  - `M app/Views/siteplan/master.php`
  - `M app/Views/siteplan/partials/modal_detail.php`
  - `M public/assets/js/siteplan-detail-modal.js`
  - `M public/assets/js/siteplan/master.js`
  - `M public/assets/js/tagihan-bayar-modal.js`
- **Documentation & Tests:**
  - `M docs/modul-notifikasi.md`
  - `M docs/modules/Keuangan/MODULE.md`
  - `M docs/modules/Notifikasi/MODULE.md`
  - `M docs/modules/Siteplan/MODULE.md`
  - `M tests/unit/SiteplanVisualStatusServiceTest.php`
  - `M writable/modules/deadcode_Notifikasi.json`
  - `?? app/Database/Migrations/2026-11-30-093000_AddBackfillColumnsToKavling.php`
  - `?? app/Views/siteplan/partials/modal_backfill_selesai.php`
  - `?? docs/2026-11-30-backfill-kavling-selesai-siteplan.md`
  - `?? docs/2026-11-30-notifikasi-urgent-mkdt-keuangan.md`
  - `?? public/assets/css/siteplan-backfill.css`
  - `?? public/assets/js/siteplan/backfill-selesai.js`
  - `?? tests/unit/Notifikasi/`
