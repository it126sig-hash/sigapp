# 2026-11-30 — Log Progres & Debugging: Cleanup Duplikat MKDT Grup A & Guard Kavling

- **Tanggal Mulai:** 2026-11-30
- **Modul Terkait:** `MKDT` / `Transaksi`
- **Mode Tugas:** `BUGFIX`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen & Sinkronisasi Docs`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. **Record `154` (kavling 365, Nur Cahyati):** Dibiarkan (tidak dihapus dalam migration ini karena berbeda konsumen dengan 155 dan belum ada konfirmasi penghapusan).
2. **Mekanisme Migration Grup A (`446`, `449`, `318`, `71`):** Penghapusan permanen dalam satu transaksi database dengan menyimpan snapshot arsip JSON di tabel `mkdt_duplicate_cleanup_archive` serta menyediakan `down()` untuk restore penuh dengan PK asli.
3. **Eksekusi Migration:** Dijalankan di database lokal terlebih dahulu (termasuk uji rollback + re-migrate idempoten); eksekusi produksi dilakukan oleh user setelah review hasil lokal.
4. **Pengerasan Guard Backend:** Memperkuat `TransaksiService::saveTransaksi` (yang sudah memiliki `FOR UPDATE` pada baris kavling sejak refactor 13 Nov) agar tidak hanya mengecek pointer `kavling.id_mkdt`, melainkan juga langsung memeriksa keberadaan baris `mkdt` aktif pada `id_kavling` target, serta menyertakan regression test (`TransaksiDuplicateGuardTest`).
5. **Cek NIK `'0'` (G4):** Default tidak diubah kecuali ditemukan indikasi diperlukan di Fase A.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Eksplorasi jalur legacy (`Mkdt.php:524`), pemetaan tabel FK/dependen, & verifikasi awal Grup A | `sigapp-explorer` | `DONE` | AutoRoute aktif (`Mkdt::save` masih terjangkau); tabel dependen & FK (`log_pembayaran_detail` CASCADE, `history_log`, `notification`, dll.) terpetakan |
| **Fase B** | Pembuatan & verifikasi migration cleanup duplikat MKDT Grup A (`up`/`down`/arsip) | `sigapp-engineer` | `DONE` | `CleanupDuplicateMkdtGroupA` lulus `php -l`, `migrate` (36 baris terarsip), rollback, dan re-migrate; pasangan & `154` utuh |
| **Fase C** | Regression test & pengerasan guard anti-duplikat backend (`TransaksiService` + legacy jika terjangkau) | `sigapp-engineer` | `DONE` | Guard `assertTargetKavlingAvailable` (lock + cek pointer + cek tabel `mkdt`), `/mkdt/save` -> `410 Gone`, `TransaksiDuplicateGuardTest` 5/5 PASS |
| **Fase D** | QA Independen (`D1`) & Sinkronisasi Docs (`D2`) | `sigapp-qa` + `sigapp-docs` | `DONE` | QA PASS (17/17 test PHPUnit, Playwright E2E 0 error) & sinkronisasi module:sync `MKDT` & `Transaksi` selesai |

---

## 3. Log Progres & Debugging

### [2026-11-30 15:14] Fase 1 — Plan Disetujui User
- **Temuan Awal:** Guard `SELECT ... FOR UPDATE` atas `kavling` sudah ada di `App\Services\Transaksi\TransaksiService::saveTransaksi` sejak refactor `0fe64c10` (2026-11-13). Duplikat 2026-09-28 (`446`/`447`, `449`/`450`) terjadi sebelum guard tersebut ada. Celah tersisa: guard hanya memeriksa pointer `kavling.id_mkdt`, belum mengecek langsung baris `mkdt` aktif lain, belum punya regression test, dan jalur insert legacy `Mkdt.php:524` perlu dipastikan keterjangkauannya.

### [2026-11-30 15:20] Fase A — Eksplorasi & Pembuktian (`sigapp-explorer` + Verifikasi DB)
- **Pembuktian G3 (`App\Controllers\Mkdt::save`):** `app/Config/Routes.php:9` masih mengaktifkan `$routes->setAutoRoute(true)` dan `Filters.php:80` hanya menerapkan filter `login`. Tidak ada caller aktif dari view/JS (`mkdt.js` sudah mengarah ke `api/transaksi/*`), namun `/mkdt/save` masih dapat dijangkau langsung dan tidak memiliki occupancy guard (`Mkdt.php:237-238`, `509-541`).
- **Celah Guard `TransaksiService::saveTransaksi`:**
  1. Hanya memeriksa pointer `kavling.id_mkdt` (`TransaksiService.php:342-356`), belum memeriksa langsung tabel `mkdt` untuk baris aktif lain bila pointer `NULL`/stale.
  2. `createOrUpdate()` (L917-957) tidak memiliki guard internal pada cabang insert.
  3. `saveTransaksi()` L332 memanggil `\Config\Database::connect()` langsung bukan `$this->db`.
  4. `TransaksiRepository::lockConsumerReplacementContext()` (L207) belum menjaga `DBDriver !== 'SQLite3'` untuk `FOR UPDATE`.
- **Pemetaan Tabel Dependen & FK Grup A (`446, 449, 318, 71`):**
  - FK terdeteksi: `log_pembayaran_detail.fk_log_pembayaran_detail` (`ON DELETE CASCADE` ke `log_pembayaran`).
  - Tabel dengan data terkait di DB lokal: `keuangan`, `log_pembayaran` (`1183`, `1186`), `log_pembayaran_detail` (`1556`, `1559`), `finance_ledger` (`2281`, `2284`), `mkdt_booking_payment`, `mkdt_payment_summary`, `history_log` (`117`, `4245`, `4252` untuk `reference_type='mkdt'`), `notification` (`377`, `1733`, `3330`, `3337` untuk `id_konsumen` `70, 359, 487, 490`).

### [2026-11-30 15:25] Fase B — Migration Cleanup Grup A (`sigapp-engineer`)
- **Perubahan:** Membuat `app/Database/Migrations/2026-11-30-160000_CleanupDuplicateMkdtGroupA.php` beserta tabel arsip `mkdt_duplicate_cleanup_archive`.
- **Hasil Verifikasi:**
  - `php -l`: bersih.
  - `php spark migrate` (batch `52`): mengarsipkan dan menghapus 36 baris terkait target `446`, `449`, `318`, `71` (`mkdt=4`, `konsumen=4`, `notification=4`, `log_pembayaran=2`, `log_pembayaran_detail=2`, `finance_ledger=2`, `mkdt_booking_payment=4`, `mkdt_payment_summary=4`, `keuangan=7`, `history_log=3`).
  - Uji `php spark migrate:rollback -b 51`: 36 baris dipulihkan ke tabel asal dan bertanda `restored_at` (`active=0, restored=36`), lalu `php spark migrate` ulang kembali bersih.
  - Invariant: `kavling.id_mkdt` (`851->447`, `852->450`, `445->319`, `152->72`) dan record `154` (kavling `365`) tetap utuh.

### [2026-11-30 15:35] Fase C — Pengerasan Guard Backend & Regression Test (`sigapp-engineer`)
- **Perubahan:**
  - `app/Repositories/Transaksi/TransaksiRepository.php`: tambah `findActiveOccupantMkdtByKavling()` dan guard `FOR UPDATE` non-SQLite pada `lockConsumerReplacementContext()`.
  - `app/Services/Transaksi/TransaksiService.php`: tambah parameter opsional `?$db` pada constructor, gunakan `$this->db` di `saveTransaksi()`, ekstrak `assertTargetKavlingAvailable()` (kunci baris kavling `FOR UPDATE` + cek `kavling.id_mkdt` + cek langsung tabel `mkdt`), serta guard internal pada `createOrUpdate()`.
  - `app/Controllers/Mkdt.php`: nonaktifkan `@deprecated save()` menjadi `410 Gone` JSON.
  - `tests/database/TransaksiDuplicateGuardTest.php`: regression test baru (5 test, 32 assertion).
- **Verifikasi:** `php -l` bersih semua file; `TransaksiDuplicateGuardTest` `OK (5 tests, 32 assertions)`; `ConsumerReplacementServiceTest` + `MkdtOperationServicesTest` `OK (12 tests, 84 assertions)`.

### [2026-11-30 15:48] Fase D1 — QA Independen (`sigapp-qa`)
- **Status Sertifikat:** `PASS`
- **Audit Callers & CLI:** `codegraph_explore` + grep bersih (`0 broken callers`); `php spark migrate:status` batch `52` terpasang; `phpunit` (`TransaksiDuplicateGuardTest`, `ConsumerReplacementServiceTest`, `MkdtOperationServicesTest`) = `OK (17 tests, 116 assertions)`; `module:status MKDT` & `Transaksi` = `REFACTORED (100%)`.
- **Playwright E2E (`http://localhost/sigapp.dev`, akun `citra`, Proyek 13):**
  - `/laporan/booking-akad`: 0 console error; sel Booking April 2026 = `8` (`recordsTotal = 8`, `446` & `449` tidak ada); sel Booking September 2026 = `9` (`recordsTotal = 9`, `447` & `450` tetap ada).
  - Live Guard Check: `POST /api/transaksi/simpan` pada kavling `851` dengan `mkdt_data_baru=1` ditolak (`success: false`, `"Gagal menyimpan data: Kavling tujuan masih terisi oleh konsumen aktif lain."`) tanpa menambah baris di DB; `POST /mkdt/save` mengembalikan HTTP `410 Gone`.
  - Siteplan kavling `851` (`#modal_detail` & `#modal-isi_data_konsumen`): tampil normal (`Fajar Gumelar`, `id_mkdt=447`), 0 error pada endpoint MKDT/Transaksi (hanya 3 file gambar Produksi/Planning tidak ada di `writable/uploads/` lokal).

---

### [2026-11-30 15:49] Fase D2 — Sinkronisasi Dokumentasi & Finalisasi (`sigapp-docs`) — DONE
- **Sinkronisasi Modul:** Menjalankan `php spark module:sync MKDT` dan `php spark module:sync Transaksi` (`MODULE.md` berhasil diperbarui).
- **Finalisasi Work Doc:** Status keseluruhan diubah menjadi `COMPLETED`, seluruh tabel fase berstatus `DONE`.
- **Ringkasan File Final:** Diselaraskan dengan output aktual `git status --short`.

---

## 4. Ringkasan File Final
Output aktual `git status --short`:
```
 M app/Controllers/Api/Siteplan/TargetController.php
 M app/Controllers/Mkdt.php
 M app/Repositories/Transaksi/TransaksiRepository.php
 M app/Services/Siteplan/TargetSiteplanService.php
 M app/Services/Transaksi/TransaksiService.php
 M app/Views/siteplan/target.php
 M docs/modules/Siteplan/MODULE.md
 M public/assets/css/siteplan-target.css
 M public/assets/js/siteplan/target.js
 M tests/unit/TargetSiteplanServiceTest.php
?? app/Database/Migrations/2026-11-30-160000_CleanupDuplicateMkdtGroupA.php
?? docs/2026-11-30-cleanup-duplikat-mkdt-dan-guard-kavling.md
?? docs/2026-11-30-toggle-abaikan-konsumen-target-admin.md
?? docs/modules/MKDT/MODULE.md
?? docs/modules/Siteplan/MODULE.md
?? docs/modules/Transaksi/MODULE.md
?? tests/database/TransaksiDuplicateGuardTest.php
```
*(Catatan: File khusus tugas cleanup duplikat MKDT & guard kavling mencakup `CleanupDuplicateMkdtGroupA.php`, `TransaksiDuplicateGuardTest.php`, perubahan di `Mkdt.php`, `TransaksiRepository.php`, `TransaksiService.php`, serta dokumen `MODULE.md` MKDT & Transaksi).*
