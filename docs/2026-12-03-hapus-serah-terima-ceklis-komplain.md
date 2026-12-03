# 2026-12-03 — Log Progres & Debugging: Penghapusan Serah Terima, Ceklis, & Komplain Legacy

- **Tanggal Mulai:** 2026-12-03
- **Modul Terkait:** `Produksi`, `Siteplan`, `MKDT`, `Keuangan`, `Home`, `Transaksi`
- **Mode Tugas:** `REFACTOR`
- **Status Keseluruhan:** `IN_PROGRESS`

## 1. Tujuan & Keputusan yang Disetujui User
1. Menghapus total sub-fitur **Serah Terima**, **Ceklis/Checklist** (Master + `checklist_work`), dan **Komplain legacy** (diganti `TiketMasalah`), tanpa mempertahankan shim/route lama; modul `SalesExternal` dan `produksi.st_0`–`st_100` tetap dipertahankan.
2. Membuat dan menjalankan migration `DROP` untuk 6 tabel (`serah_terima`, `komplain`, `checklist_work`, `checklist_subitem`, `checklist_item`, `checklist_group`), 5 kolom `kavling` (`is_checked`, `is_serah_terima`, `id_serah_terima`, `id_komplain`, `status_komplain`), serta cleanup `siteplan_menu_items`/`siteplan_menu_roles` dan `menus`/`menu_roles`/`menu_user_access`.
3. Menghapus metrik & alert `komplain_aktif` di Dashboard (`Home`/`DashboardService`/`dashboard.js`) dan mengubah kartu `"Utilitas & Komplain"` → `"Utilitas"`.
4. Mengarahkan filter `'Masalah'` di `public/assets/js/siteplan/master.js` ke `active_tiket_id` agar sinkron dengan `TiketMasalah`, serta membersihkan referensi di file legacy `siteplan/test.php` & `siteplan/test.js`.

## 2. Pelacak Progres per Fase
| Fase | Lingkup | Agen | Status | Catatan |
|---|---|---|---|---|
| **Fase A** | Pembersihan Frontend (Views, CSS, JS, JS Tests) | `sigapp-frontend` | `DONE` | 5 file dihapus, 17 file dibersihkan, `php -l` & JS tests PASS |
| **Fase B** | Decoupling Backend Lintas-Modul & Unit Tests | `sigapp-engineer` | `DONE` | 12 file diubah, `php -l` 12/12 OK, 43/43 PHPUnit terkait PASS |
| **Fase C** | Penghapusan Core Produksi, Models, Routes, & ModuleCatalog | `sigapp-engineer` | `DONE` | 19 file dihapus, 6 file diubah, `php spark routes` & 113 PHPUnit tests OK |
| **Fase D** | Migration `DROP` Database & Eksekusi `php spark migrate` | `sigapp-engineer` | `DONE` | Migration Batch 59 sukses; 6 tabel, 5 kolom `kavling`, & menu terhapus |
| **Fase E1** | QA Independen (Codegraph, Spark, Playwright E2E) | `sigapp-qa` | `DONE` | `PASS` — 4 departemen E2E 0 console error, 0 broken callers, `module:status` 96.5% |
| **Fase E2** | Sinkronisasi Docs (`MODULE.md` & Work Doc Final) | `sigapp-docs` | `IN_PROGRESS` | - |

## 3. Log Progres & Debugging
### [2026-12-03 19:09] Fase A — Pembersihan Frontend (`sigapp-frontend`)
- **File:** Hapus `sales.php`, `sales.js`, `views/checklist/*` (3 file); edit 17 file (`produksi.{php,css,js}`, `master.{php,js}`, `list-kavling.php`, `list-stock.php`, `nup.js`, `laporan-*.js`, `dashboard.js`, `test.{php,js}`, `tests/js/*`).
- **Temuan/Debug:** `test.js` L1 punya syntax error pre-existing; `bpb-interface.test.js` gagal pre-existing (di luar cakupan). Filter `'Masalah'` di `master.js` diarahkan ke `active_tiket_id`.
- **Verifikasi:** `php -l` 5/5 OK, `node --check` 10/11 OK, 3 suite `tests/js` terkait PASS, `git diff --check` 0 error.

### [2026-12-03 19:14] Fase B — Decoupling Backend Lintas-Modul (`sigapp-engineer`)
- **File:** Edit 12 file (`SiteplanService/Repository`, `PosisiKonsumenService/Repository`, `StockService`, `NupRepository`, `CashoutKavlingService`, `Home`, `DashboardService`, `FileAccessService`, `tests/unit/{PosisiKonsumenFilterTest,TransaksiRepositorySpptbLuasTanahTest}`).
- **Temuan/Debug:** Argumen ke-4 `CashoutKavlingService::__construct` dijaga sebagai `$deprecatedUnused = null` agar caller test yang mengirim `$fileAccessService` di posisi ke-5 tidak bergeser; 1 error di `SiteplanQuickDetailTest` adalah pre-existing (skema SQLite test tanpa `db_auth_groups_users`).
- **Verifikasi:** `php -l` 12/12 OK; 43/43 tests PASS (`PosisiKonsumenFilterTest`, `CashoutKavlingClassificationTest`, `TransaksiRepositorySpptbLuasTanahTest`, `KeuanganCashoutApiBridgeTest`, `SiteplanDataServiceTest`, `SiteplanServiceTipeManualTest`).

### [2026-12-03 19:18] Fase C — Penghapusan Core Produksi, Models, Routes, & ModuleCatalog (`sigapp-engineer`)
- **File:** Hapus 19 file (`SalesController`, `Checklist*Controller` Web/Api, 4 shims, `ChecklistService/Repository`, 6 Model); edit 6 file (`Routes.php`, `ProduksiController`, `ProduksiService`, `ProduksiRepository`, `KavlingModel`, `ModuleCatalog`).
- **Temuan/Debug:** `SiteplanDataServiceTest::testOthersRepositoryGetSegmentsByOthersIdsRespectsGuardOrderAndSoftDeletes` error pre-existing (SQLite test env tanpa `db_produksi_jalan_segmen`).
- **Verifikasi:** `git grep` di `app/` 0 dead reference; `php -l` 6/6 OK; `php spark routes` & `php spark module:map` sukses; 113 tests (434 assertions) PASS.

### [2026-12-03 19:21] Fase D — Migration DROP Database (`sigapp-engineer`)
- **File:** Buat `app/Database/Migrations/2026-12-03-190000_DropSerahTerimaChecklistKomplain.php`.
- **Temuan/Debug:** 0 FK ditemukan pada 5 kolom `kavling`; parent menu sidebar `Checklist` (`id=11`, `url='#'`) ikut dihapus karena menjadi yatim tanpa child.
- **Verifikasi:** `php -l` OK; `php spark migrate` (Batch 59) sukses; DB lokal bersih (0 tabel/kolom/menu tersisa); `PosisiKonsumenFilterTest` & `TransaksiRepositorySpptbLuasTanahTest` 22/22 PASS.

### [2026-12-03 19:30] Fase E1 — QA Independen (`sigapp-qa`)
- **File:** Audit read-only lintas `Produksi`, `Siteplan`, `MKDT`, `Keuangan`, `Home`.
- **Temuan/Debug:** 0 broken callers di codegraph/grep; `/siteplan/view`, `/list-kavling`, `/list-stock`, `/cashout/kavling`, dan `/` (Dashboard) berjalan bersih tanpa error `$list`/`id_komplain`/`status_komplain`.
- **Verifikasi:** `PASS` — Playwright 4 departemen (`Produksi`, `Promosi`, `MKDT`, `Keuangan`) 0 console/network error; `php spark routes` OK; `module:status` 18/20 `REFACTORED` (avg 96.5%).

## 4. Ringkasan File Final
- *(diisi `sigapp-docs` di Fase 4, sinkron dengan `git status --short`)*
