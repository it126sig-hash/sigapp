# 2026-12-03 — Log Progres & Debugging: Modul Calon Konsumen, Pemecahan Role Sales & Integrasi NUP/MKDT

- **Tanggal Mulai:** 2026-12-03
- **Modul Terkait:** `CalonKonsumen`, `SalesExternal`, `Mkdt`, `Permohonan`, `Siteplan`, `Settings`
- **Mode Tugas:** `FEATURE`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen & Sinkronisasi Docs Lanjutan`)

## 1. Tujuan & Keputusan yang Disetujui User
1. **Pemecahan Role Sales:** Mempertahankan `auth_groups.id = 8` sebagai `Sales & Promotion` (Sales Internal, agar RBAC existing tetap aman) dan menambah group baru `Sales External` (`id = 12`, terpisah dari modul Fee Sales External).
2. **Akses & Filter `Sales External`:** Role `Sales External` mendapat akses menu ke Dashboard (`/`), `Calon Konsumen` (`/calon-konsumen`), `Siteplan` (read-only/cek kavling), dan `Pusat Permohonan` (`/permohonan`). Di `/calon-konsumen`, `Sales External` tetap bisa melihat seluruh data calon konsumen proyek, namun filter default otomatis menampilkan inputannya sendiri (`scope = mine`).
3. **Modul & Halaman Khusus Calon Konsumen (`/calon-konsumen`):** Input calon konsumen (`nama_konsumen`, `alamat`, `kontak`, `id_kavling` nullable, `id_sales`, `keterangan_sales`, `status`: `follow_up` | `confirm` | `batal`), badge sumber input (`Sales Internal` / `Sales External`), history catatan append-only (`calon_konsumen_catatan_log`), serta pengajuan **Request Tarik Data** oleh Sales yang masuk ke `/permohonan` (MKDT/Admin dapat menarik data berstatus `confirm` ke NUP atau langsung ke Isi Data Konsumen).
4. **Upgrade Select2 Sales & Fix Pindah Kavling:** Ubah input sales di Modal NUP menjadi Select2 Master Sales + tombol `+ Tambah Sales` langsung + kolom `Keterangan Sales`, tambahkan tombol `+ Tambah Sales` di Modal Isi Data Konsumen, perbaiki auto-fill `id_sales`/`sales`/`keterangan_sales` saat Pindah Kavling / Aktifkan NUP, dan tampilkan list catatan sales di `#modal_detail`.

## 2. Pelacak Progres per Fase
| Fase | Lingkup | Agen | Status | Catatan |
|---|---|---|---|---|
| **Fase A** | Migrasi DB (Group `Sales External`, Menu `Calon Konsumen`, 3 tabel `calon_konsumen*`) & Models | `sigapp-engineer` | `DONE` | Migrasi 2 file sukses, `auth_groups` 8 & 12, menu 61, 3 tabel & models PASS `php -l` |
| **Fase B** | Backend Modul `CalonKonsumen` + integrasi `Permohonan`, `Nup`, `Transaksi`, `SiteplanDetail`, `SalesExternal`, `Routes` | `sigapp-engineer` | `DONE` | Backend API & Web Controller, Repositories, Services, dan Routes terintegrasi penuh |
| **Fase C** | Frontend Reusable Select2 Sales (`+ Tambah Sales`), upgrade NUP & MKDT + fix Pindah Kavling, & Catatan Sales di `modal_detail.php` | `sigapp-frontend` | `DONE` | 1 JS helper baru + 7 file diperbarui, `php -l` / `node --check` / `git diff --check` PASS |
| **Fase D** | Frontend Halaman Khusus `/calon-konsumen` + Integrasi `/permohonan` | `sigapp-frontend` | `DONE` | View/CSS/JS `/calon-konsumen` baru + integrasi `/permohonan`, `php -l`/`node --check` PASS |
| **Fase E1** | QA Independen (Playwright E2E lintas role, Codegraph callers, `php spark routes`) | `sigapp-qa` | `DONE` | Putaran 2 **PASS** (0 console error, 0 broken callers, semua alur E2E lulus) |
| **Fase E2** | Sinkronisasi Docs (`MODULE.md` & finalisasi Work Doc) | `sigapp-docs` | `DONE` | Sinkronisasi katalog modul, `MODULE.md` (SalesExternal, MKDT, Permohonan, Siteplan, Transaksi, Settings) & Work Doc selesai |
| **Fase F1** | Backend thumbnail logo proyek (`proyek_logo`) & cache header immutable | `sigapp-engineer` | `DONE` | `FileController::streamThumbnail` immutable `?v=`, `logo_thumbnail_url` & `proyek_logo_url`, `php -l` PASS |
| **Fase F2** | Frontend: rata kiri & tombol rapi `/calon-konsumen`, `initModalListener`, cache thumbnail proyek, hapus Input NUP & tambah tombol Request Calon Konsumen di `siteplan/master.php` | `sigapp-frontend` | `DONE` | 6 file diperbarui (`calon_konsumen.*`, `master.php`, `nup-modals.php`, `nup.js`), `php -l`/`node --check`/`git diff --check` PASS |
| **Fase F3** | QA Independen Putaran Lanjutan (Playwright E2E & UI) | `sigapp-qa` | `DONE` | **PASS** (0 console error, 0 broken callers, HTTP cache `immutable`, E2E Promosi & MKDT lulus) |
| **Fase F4** | Sinkronisasi Docs Lanjutan (`MODULE.md` & Work Doc) | `sigapp-docs` | `DONE` | Sinkronisasi dokumen `MODULE.md` Siteplan, MKDT, dan finalisasi work doc `COMPLETED` |

## 3. Log Progres & Debugging
### [2026-12-03 19:23] Fase B — Backend CalonKonsumen & Integrasi Lintas Modul (`sigapp-engineer`)
- **File:** `CalonKonsumenRepository.php`, `CalonKonsumenService.php`, `Web/Sales/CalonKonsumenController.php`, `Api/Sales/CalonKonsumenController.php`, `Routes.php`, `SalesExternalController.php`, `SalesExternalService.php`, `NupRepository.php`, `NupService.php`, `TransaksiController.php`, `TransaksiService.php`, `PermohonanRepository.php`, `PermohonanService.php`, `PermohonanController.php`, `SiteplanDetailService.php`.
- **Kontrak/Temuan:** Endpoint Full JSON `/api/calon-konsumen/*`, `/api/sales-external/quick-create`, `NupRepository`/`NupService` simpan & select `id_sales`/`keterangan_sales`, `markPulled()` terintegrasi di NUP & Transaksi, `Permohonan` cabang ke-8 `calon_konsumen`, `SiteplanDetailService::getDetail()` tambah `sales_notes`.
- **Verifikasi:** `php -l` 15/15 PASS, `php spark routes` PASS.

### [2026-12-03 19:32] Fase C — Frontend Select2 Sales, Upgrade NUP/MKDT, & Catatan Sales Detail (`sigapp-frontend`)
- **File:** `sales-select2-helper.js`, `nup-modals.php`, `mkdt-isi_data_konsumen.php`, `nup.js`, `mkdt.js`, `modal_detail.php`, `siteplan-detail-modal.js`, `siteplan-catatan.css`.
- **Kontrak/Temuan:** Helper `SIGAPP_SALES_SELECT2` (quick-create + fix ID `"0"`/inactive pada `change`), `#nup-sales_select` + `#nup-keterangan_sales` + preservasi sales saat Pindah Kavling/Aktifkan NUP, prefill `?tarik_calon_konsumen=`, serta `#dt-sales-notes-card` di `#modal_detail`.
- **Verifikasi:** `php -l`, `node --check`, dan `git diff --check` PASS.

### [2026-12-03 21:36] Fase F4 — Sinkronisasi Dokumentasi Lanjutan (`sigapp-docs`)
- **File:** `docs/modules/Siteplan/MODULE.md`, `docs/modules/MKDT/MODULE.md`, `docs/2026-12-03-calon-konsumen-dan-role-sales.md`.
- **Aktivitas:** Sinkronisasi modul via `php spark module:sync` untuk Siteplan & MKDT, pembaruan Change Log `[2026-12-03] [FEATURE]`, serta finalisasi work doc ke status `COMPLETED` (`DONE`).

### [2026-12-03 20:22] Fase F1 — Backend Thumbnail Logo Proyek & Cache (`sigapp-engineer`)
- **File:** `app/Controllers/FileController.php`, `app/Repositories/Sales/CalonKonsumenRepository.php`, `app/Services/Sales/CalonKonsumenService.php`.
- **Kontrak/Temuan:** `FileController::streamThumbnail` mendukung `?v=` immutable (`max-age=2592000, immutable`), `CalonKonsumenService` mengirim `logo_thumbnail_url` & `proyek_logo_url`.
- **Verifikasi:** `php -l` 3/3 PASS.

### [2026-12-03 20:28] Fase F2 — Penyempurnaan UI Calon Konsumen & Siteplan Master (`sigapp-frontend`)
- **File:** `app/Views/sales/calon_konsumen.php`, `public/assets/css/calon-konsumen.css`, `public/assets/js/sales/calon_konsumen.js`, `app/Views/siteplan/master.php`, `app/Views/siteplan/modal/nup-modals.php`, `public/assets/js/siteplan/nup.js`.
- **Kontrak/Temuan:** Seluruh kolom `#ck-table` rata kiri, `.ck-actions-wrap` 2 baris rata kiri, `initModalListener` guard modal (dengan `isConfirmedClose` saat simpan sukses), thumbnail proyek + Blob cache client-side, hapus `Input NUP` di `siteplan/master.php`, serta tambah `#btn-open-request-calon-konsumen` + `#modal-request-calon-konsumen` untuk MKDT/Admin.
- **Verifikasi:** `php -l`, `node --check`, dan `git diff --check` PASS.

### [2026-12-03 21:32] Fase F3 — QA Independen (`sigapp-qa`) — PASS
- **Hasil:** **PASS** — Codegraph 0 broken callers, `module:deadcode Siteplan` 0 dead code, `files/proyek_logo/{id}/thumbnail?w=64&h=64&v=...` `200 OK` (`Cache-Control: private, max-age=2592000, immutable`), Playwright E2E (`benny` & `citra`, 0 console error): rata kiri `#ck-table`, tombol aksi rapi, `.ck-proyek-thumb` ter-cache (0 re-fetch saat refresh), guard `initModalListener`, hapus `Input NUP`, serta `#btn-open-request-calon-konsumen` + `#modal-request-calon-konsumen` lulus penuh. Data uji QA dibersihkan.

## 4. Ringkasan File Final (`git status --short`)
```text
 M app/Config/Routes.php
 M app/Controllers/Api/Permohonan/PermohonanController.php
 D app/Controllers/Api/Produksi/ChecklistGroupController.php
 D app/Controllers/Api/Produksi/ChecklistItemController.php
 D app/Controllers/Api/Produksi/ChecklistSubItemController.php
 M app/Controllers/Api/Produksi/ProduksiController.php
 D app/Controllers/Api/Produksi/SalesController.php
 M app/Controllers/Api/SalesExternal/SalesExternalController.php
 M app/Controllers/Api/Transaksi/TransaksiController.php
 D app/Controllers/ChecklistGroup.php
 D app/Controllers/ChecklistItem.php
 D app/Controllers/ChecklistSubItem.php
 M app/Controllers/Home.php
 D app/Controllers/Sales.php
 D app/Controllers/Web/Produksi/ChecklistGroupController.php
 D app/Controllers/Web/Produksi/ChecklistItemController.php
 D app/Controllers/Web/Produksi/ChecklistSubItemController.php
 M app/Libraries/ModuleManager/ModuleCatalog.php
 D app/Models/ChecklistGroupModel.php
 D app/Models/ChecklistItemModel.php
 D app/Models/ChecklistSubItemModel.php
 D app/Models/ChecklistWorkModel.php
 M app/Models/KavlingModel.php
 D app/Models/KomplainModel.php
 D app/Models/SerahTerimaModel.php
 M app/Repositories/Mkdt/NupRepository.php
 M app/Repositories/Mkdt/PosisiKonsumenRepository.php
 M app/Repositories/Permohonan/PermohonanRepository.php
 D app/Repositories/Produksi/ChecklistRepository.php
 M app/Repositories/Produksi/ProduksiRepository.php
 M app/Repositories/Siteplan/SiteplanRepository.php
 M app/Services/DashboardService.php
 M app/Services/FileAccessService.php
 M app/Services/Keuangan/Cashout/CashoutKavlingService.php
 M app/Services/Mkdt/NupService.php
 M app/Services/Mkdt/PosisiKonsumenService.php
 M app/Services/Mkdt/StockService.php
 M app/Services/Permohonan/PermohonanService.php
 D app/Services/Produksi/ChecklistService.php
 M app/Services/Produksi/ProduksiService.php
 M app/Services/SalesExternal/SalesExternalService.php
 M app/Services/Settings/SiteplanMenuService.php
 M app/Services/Siteplan/SiteplanDetailService.php
 M app/Services/Siteplan/SiteplanService.php
 M app/Services/Transaksi/TransaksiService.php
 D app/Views/checklist/checklistGroup.php
 D app/Views/checklist/checklistItem.php
 D app/Views/checklist/checklistSubItem.php
 M app/Views/kavling/list-kavling.php
 M app/Views/kavling/list-stock.php
 M app/Views/permohonan/index.php
 M app/Views/siteplan/master.php
 M app/Views/siteplan/modal/mkdt-isi_data_konsumen.php
 M app/Views/siteplan/modal/nup-modals.php
 M app/Views/siteplan/partials/modal_detail.php
 M app/Views/siteplan/produksi.php
 D app/Views/siteplan/sales.php
 M app/Views/siteplan/test.php
 M docs/modules/Home/MODULE.md
 M docs/modules/Keuangan/MODULE.md
 M docs/modules/MKDT/MODULE.md
 M docs/modules/Permohonan/MODULE.md
 M docs/modules/Produksi/MODULE.md
 M docs/modules/SalesExternal/MODULE.md
 M docs/modules/Settings/MODULE.md
 M docs/modules/Siteplan/MODULE.md
 M docs/modules/Transaksi/MODULE.md
 M public/assets/css/produksi.css
 M public/assets/css/siteplan-catatan.css
 M public/assets/js/dashboard.js
 M public/assets/js/laporan-booking-akad.js
 M public/assets/js/laporan-cash-in.js
 M public/assets/js/laporan-hasil-akad.js
 M public/assets/js/permohonan.js
 M public/assets/js/siteplan-detail-modal.js
 M public/assets/js/siteplan/master.js
 M public/assets/js/siteplan/mkdt.js
 M public/assets/js/siteplan/nup.js
 M public/assets/js/siteplan/produksi.js
 D public/assets/js/siteplan/sales.js
 M public/assets/js/siteplan/test.js
 M tests/js/booking-akad-frontend.test.js
 M tests/js/openEditModal.property2.test.js
 M tests/js/openEditModal.property3.test.js
 M tests/unit/PosisiKonsumenFilterTest.php
 M tests/unit/TransaksiRepositorySpptbLuasTanahTest.php
 M writable/modules/deadcode_MKDT.json
 M writable/modules/deadcode_Produksi.json
 M writable/modules/module_map.json
?? app/Controllers/Api/Sales/
?? app/Controllers/Web/Sales/
?? app/Database/Migrations/2026-12-03-000002_CreateSalesExternalGroupAndCalonKonsumenMenu.php
?? app/Database/Migrations/2026-12-03-000003_CreateCalonKonsumenTables.php
?? app/Database/Migrations/2026-12-03-190000_DropSerahTerimaChecklistKomplain.php
?? app/Models/CalonKonsumenCatatanLogModel.php
?? app/Models/CalonKonsumenModel.php
?? app/Models/CalonKonsumenRequestModel.php
?? app/Repositories/Sales/
?? app/Services/Sales/
?? app/Views/sales/calon_konsumen.php
?? docs/2026-12-03-calon-konsumen-dan-role-sales.md
?? docs/2026-12-03-hapus-serah-terima-ceklis-komplain.md
?? public/assets/css/calon-konsumen.css
?? public/assets/js/sales/calon_konsumen.js
?? public/assets/js/sales/sales-select2-helper.js
```

## 4. Ringkasan File Final
- *(diisi `sigapp-docs` di Fase E2, sinkron dengan `git status --short`)*
