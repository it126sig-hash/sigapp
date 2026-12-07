# 2026-11-30 — Log Progres & Debugging: Toggle Abaikan Konsumen Aktif saat Tambah Target (Admin)

- **Tanggal Mulai:** 2026-11-30
- **Modul Terkait:** `Siteplan` (`Target Penjualan`)
- **Mode Tugas:** `FEATURE`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen & Sinkronisasi Docs`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. Menambahkan toggle **"Abaikan kavling sudah memiliki konsumen"** khusus user **Admin (`role_id = 1`)** pada `#target-interactive-card` (`app/Views/siteplan/target.php`) saat Mode Set Target Penjualan aktif, dengan default **OFF** saat masuk/keluar mode, dan pembersihan item berkonsumen aktif di daftar *staged* jika toggle dimatikan.
2. Menegakkan guard RBAC di backend (`TargetController::addKavling()`): `ignore_active_consumer` bernilai truthy ditolak `403` jika user bukan Admin (`! in_groups(['1'])`).
3. Pada `TargetSiteplanService::addKavlingToYear()`, lewati `assertNoActiveConsumers()` hanya bila `ignore_active_consumer = true`, dan catat metadata `'ignore_active_consumer' => true` di `recordTargetHistory()`.
4. Pada `TargetSiteplanService::save()`, saat mode update (`$idTarget` ada), validasi `assertNoActiveConsumers()` hanya memeriksa kavling yang baru ditambahkan (`array_diff($idKavlings, $existingIds)`) agar target berisi kavling berkonsumen aktif tetap bisa disimpan catatannya.
5. Baris kavling berkonsumen aktif yang masuk target tetap terkunci untuk *Ubah Tipe* di modal Kelola Target (`canEditTargetRow = false`), namun tetap bisa dihapus satuan (`removeKavling`).

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi Work Doc + Backend RBAC, Bypass Kondisional, Fix `save()`, & Unit Test | `Orchestrator` + `sigapp-engineer` | `DONE` | `TargetController`, `TargetSiteplanService`, & `TargetSiteplanServiceTest` selesai; `php -l` bersih & PHPUnit 18/18 passed (318 assertions) |
| **Fase B** | Frontend View (`target.php`), CSS (`siteplan-target.css`), & JS (`target.js`) | `sigapp-frontend` | `DONE` | Toggle `#target-bar-ignore-consumer` khusus Admin, CSS scoped `#target-interactive-card`, & logika JS selesai; `php -l`, `node --check`, `git diff --check` bersih |
| **Fase C1** | Inspeksi QA Independen (`codegraph`, Playwright E2E, UI Check `sigapp-ui-acuan`) | `sigapp-qa` | `DONE` | Sertifikat QA `PASS` (Codegraph 0 broken callers, PHPUnit 18/18, MKDT E2E + RBAC 403 0 console error; Admin browser E2E belum dijalankan karena kredensial Admin tidak tersedia di `sigapp-local-testing`) |
| **Fase C2** | Sinkronisasi `MODULE.md` & Finalisasi Work Doc | `sigapp-docs` | `DONE` | `php spark module:sync Siteplan` sukses, `docs/modules/Siteplan/MODULE.md` diperbarui dengan Change Log, work doc difinalisasi |

---

## 3. Log Progres & Debugging

### [2026-11-30 15:24] Fase 1 — Eksplorasi & Plan Disetujui (`sigapp-explorer`)
- **Temuan & Blast Radius:** `docs/modules/Siteplan/MODULE.md` berstatus `REFACTORED` (100/100). `TargetController::addKavling()` dipanggil oleh `POST /api/target/add-kavling` dari `submitStagedKavlings()` di `public/assets/js/siteplan/target.js`. Terdeteksi blast radius penting pada `TargetSiteplanService::save()` (`L581`) yang memanggil `assertNoActiveConsumers()` untuk seluruh `id_kavling` ketika user menyimpan catatan modal target (`save_target_siteplan()`). Plan disetujui User pada 2026-11-30 15:25.

### [2026-11-30 15:28] Fase A — Implementasi Backend RBAC, Bypass Kondisional, Fix `save()`, & Unit Test (`sigapp-engineer`)
- **Perubahan:**
  - `app/Controllers/Api/Siteplan/TargetController.php`: Validasi `ignore_active_consumer` (`permit_empty|in_list[0,1,true,false]`), normalisasi boolean, dan guard RBAC `in_groups(['1'])` (`403` Full JSON jika non-Admin mengirim `ignore_active_consumer` truthy).
  - `app/Services/Siteplan/TargetSiteplanService.php`: `addKavlingToYear()` melewati `assertNoActiveConsumers()` hanya jika `ignore_active_consumer === true` dan mencatat `'ignore_active_consumer' => true` di metadata `history_log`; `save()` pada mode update hanya menjalankan `assertNoActiveConsumers()` pada `$newlyAddedIds` agar edit `deskripsi` pada target berisi kavling berkonsumen aktif tidak gagal.
  - `tests/unit/TargetSiteplanServiceTest.php`: Menambahkan kolom fixture `is_selesai_backfill` pada `db_kavling` serta 2 test case baru untuk bypass Admin dan update `save()` eksisting.
- **Debugging / Temuan:** PHPUnit awal gagal karena fixture SQLite `db_kavling` di `TargetSiteplanServiceTest.php` belum memiliki kolom `is_selesai_backfill`; telah ditambahkan dan seluruh test menjadi hijau.
- **Verifikasi:** `php -l` bersih pada 3 file PHP; `vendor/bin/phpunit tests/unit/TargetSiteplanServiceTest.php` -> **18 / 18 tests passed, 318 assertions, 0 errors, 0 failures**.

### [2026-11-30 15:31] Fase B — Implementasi Frontend View, CSS Scoped, & Logika JS (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/siteplan/target.php`: Menambahkan blok `.target-ignore-consumer-box` dengan switch `#target-bar-ignore-consumer` khusus Admin (`role_id = 1` / `in_groups(['1'])`) di dalam `#target-interactive-card`.
  - `public/assets/css/siteplan-target.css`: Menambahkan styling scoped `#target-interactive-card` (warna `#2057a3`, `.target-staged-consumer-pill`, dan dukungan `.dark-layout`).
  - `public/assets/js/siteplan/target.js`: Menambahkan `isIgnoreActiveConsumerEnabled()` dan `updateTargetBarModeCopy()`, menyelaraskan `resolveShapeHasActiveConsumer()` (`is_selesai_backfill === 1`), memperbarui `handleTargetCanvasClick()`, `renderTargetStagedList()`, `enterTargetSetMode()`, `exitTargetSetMode()`, `submitStagedKavlings()`, dan handler `change` `#target-bar-ignore-consumer`.
- **Debugging / Temuan:** Tidak ada kendala.
- **Verifikasi:** `php -l app/Views/siteplan/target.php` bersih, `node --check public/assets/js/siteplan/target.js` bersih, `git diff --check` bersih.

### [2026-11-30 15:42] Fase C1 — Inspeksi QA Independen (`sigapp-qa`)
- **Status Sertifikat:** `PASS` *(dengan catatan cakupan browser Admin)*
- **Temuan & Verifikasi:**
  - `codegraph_explore` + `Select-String`: 0 broken callers.
  - PHPUnit (`vendor/bin/phpunit --no-coverage tests/unit/TargetSiteplanServiceTest.php`): `OK (18 tests, 318 assertions)`.
  - Playwright E2E (`http://localhost/sigapp.dev/public/siteplan/view`, akun MKDT `citra`): 0 console error 404/500, `#target-bar-ignore-consumer` tidak dirender untuk MKDT, klik kavling berkonsumen aktif (`CALYA RAYA No. 8`) memunculkan toast warning, dan `POST /api/target/add-kavling` dengan `ignore_active_consumer: 1` dari sesi MKDT ditolak HTTP `403` Full JSON.
  - Kepatuhan `sigapp-ui-acuan`, `php spark routes`, & `php spark module:status Siteplan` (`REFACTORED | Score: 100%`) lulus.
  - **Catatan Cakupan:** E2E browser langsung sebagai Admin (`role_id = 1`) belum dijalankan karena kredensial Admin tidak tersedia di `sigapp-local-testing`; skenario Admin terverifikasi via PHPUnit dan audit statis Controller/View/CSS/JS.

---

### [2026-11-30 15:42] Fase C2 — Sinkronisasi Dokumentasi & Katalog Modul (`sigapp-docs`) — DONE
- **Perubahan:**
  - Menjalankan `php spark module:sync Siteplan` (sukses memperbarui metadata modul Siteplan).
  - Memperbarui `docs/modules/Siteplan/MODULE.md` pada bagian `## Change Log` dengan entri fitur `2026-11-30` [`FEATURE`] penambahan toggle "Abaikan Konsumen" target (Admin).
  - Mengaudit dan memfinalisasi work doc `docs/2026-11-30-toggle-abaikan-konsumen-target-admin.md` (`Status Keseluruhan: COMPLETED`, seluruh baris fase berstatus `DONE`, dan sinkronisasi `## 4. Ringkasan File Final` dengan `git status --short`).
  - Memeriksa aturan MIGRATION_PROGRESS.md (mode tugas `FEATURE`, sehingga tidak ada perubahan pada `MIGRATION_PROGRESS.md`) dan modul notifikasi (tidak ada penambahan notifikasi baru, sehingga `docs/modul-notifikasi.md` tidak diubah).
- **Verifikasi:** `git status --short` menunjukkan daftar file modifikasi dan file baru sesuai dengan target tugas.

---

## 4. Ringkasan File Final
- `M app/Controllers/Api/Siteplan/TargetController.php`
- `M app/Controllers/Mkdt.php`
- `M app/Repositories/Transaksi/TransaksiRepository.php`
- `M app/Services/Siteplan/TargetSiteplanService.php`
- `M app/Services/Transaksi/TransaksiService.php`
- `M app/Views/siteplan/target.php`
- `M docs/modules/Siteplan/MODULE.md`
- `M public/assets/css/siteplan-target.css`
- `M public/assets/js/siteplan/target.js`
- `M tests/unit/TargetSiteplanServiceTest.php`
- `?? app/Database/Migrations/2026-11-30-160000_CleanupDuplicateMkdtGroupA.php`
- `?? docs/2026-11-30-cleanup-duplikat-mkdt-dan-guard-kavling.md`
- `?? docs/2026-11-30-toggle-abaikan-konsumen-target-admin.md`
- `?? tests/database/TransaksiDuplicateGuardTest.php`
