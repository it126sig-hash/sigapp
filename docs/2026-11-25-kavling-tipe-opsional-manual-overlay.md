# 2026-11-25 — Log Progres & Debugging: Kavling Tipe Opsional (`id_tipe` NULL), Kolom `tipe_manual`, & Overlay Statis Kanvas

- **Tanggal Mulai:** 2026-11-25
- **Modul Terkait:** `Siteplan` *(lintas kompatibilitas query `LEFT JOIN tipe` pada `Transaksi`, `MKDT`, `Legal`, `Produksi`, `Keuangan`)*
- **Mode Tugas:** `FEATURE`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen & Sinkronisasi Docs`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. Menjadikan pemilihan master `id_tipe` bersifat opsional (`NULL`) saat tambah maupun edit kavling (`jenis = kavling` / `ruko`) di modal Planning (`app/Views/siteplan/planning.php`).
2. Menambah kolom baru `kavling.tipe_manual` (`VARCHAR(255) NULL DEFAULT NULL AFTER id_tipe`) untuk catatan rencana tipe yang akan dipasarkan.
3. Perilaku input saling eksklusif (*mutually exclusive*):
   - Ketika `id_tipe` kosong/belum dipilih: field `tipe_manual` tampil dan disimpan ke `kavling.tipe_manual`.
   - Ketika master `id_tipe` dipilih (atau diterapkan via Request Kavling): field `tipe_manual` disembunyikan di UI dan dipaksa `NULL` di database.
4. Penanda shape di kanvas Siteplan menggunakan **Opsi A (Overlay Statis KonvaJS)** di layer terpisah `untypedOverlayLayer` (`listening: false`, tanpa animasi pulsing 30 FPS): garis tepi putus-putus + badge lingkaran statis `?` di centroid (otomatis bergeser bila ada tiket masalah aktif), serta tooltip & detail modal null-safe menampilkan `Tipe: Belum ditetapkan` dan `Rencana: <tipe_manual>`.
5. Seluruh query `INNER JOIN tipe` pada `kavling.id_tipe` di `SiteplanRepository`, `KavlingRepository`, dan repository lintas modul (`PosisiKonsumen`, `Stock`, `Transaksi`, `Legal`, `Produksi`, `Penagihan`, `Kalendar`) diubah menjadi `LEFT JOIN tipe`.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi Work Doc, Migrasi DB `kavling.tipe_manual`, & Update `KavlingModel` | `Orchestrator` + `sigapp-engineer` | `DONE` | Migrasi `2026-11-25-000001_AddTipeManualToKavling` sukses (`tipe_manual varchar(255) NULL`), `KavlingModel::$allowedFields` updated, `php -l` bersih |
| **Fase B** | Backend Logic (`SiteplanService`), Perbaikan `LEFT JOIN tipe` Lintas Repo, & PHPUnit | `sigapp-engineer` | `DONE` | `SiteplanService` mutually exclusive `id_tipe`/`tipe_manual`, `LEFT JOIN tipe` pada 11 repo, PHPUnit 24 tests / 667 assertions PASS |
| **Fase C** | Frontend Modal Planning, Overlay Statis `untyped-overlay.js`, Integrasi `master.js`, Detail Modal, & Jest | `sigapp-frontend` | `DONE` | `untyped-overlay.js` statis (Opsi A), `#div_tipe_manual` mutually exclusive, `master.js` layer & tooltip, `setLabelAlamat` & detail modal null-safe, Jest 16/16 PASS |
| **Fase D1** | Inspeksi QA Independen (`codegraph`, Playwright E2E, UI Audit, CLI) | `sigapp-qa` | `DONE` | Sertifikat `PASS`: 0 broken callers, E2E Planning (`QA-TEST-999` + cleanup), UI `sigapp-ui-acuan` OK, PHPUnit 24/24 & Jest 16/16 PASS |
| **Fase D2** | Sinkronisasi Dokumentasi Modul & Finalisasi Work Doc | `sigapp-docs` | `DONE` | `ModuleCatalog.php` updated (`siteplan/untyped-overlay.js`), `php spark module:sync Siteplan` & `Transaksi` `[SYNCED]`, `MODULE.md` & work doc difinalisasi (`COMPLETED`) |

---

## 3. Log Progres & Debugging

### [2026-11-25 23:28] Fase 1 — Eksplorasi & Plan Disetujui (`sigapp-explorer`)
- **Temuan & Blast Radius:**
  - Kolom `kavling.id_tipe` aktual di DB sudah `varchar(255) DEFAULT NULL` tanpa FK, namun terdapat 14+ query `INNER JOIN tipe` (termasuk `KavlingRepository::baseQuery()` dan 5 method di `SiteplanRepository`) yang akan menghilangkan kavling `id_tipe = NULL` dari kanvas & gagal edit.
  - `setLabelAlamat()` di `public/assets/js/scripts.js` (7 callers lintas modul) belum null-safe saat `tipe_rumah` / `no_tipe_rumah` kosong.
  - `SiteplanDetailService::getDetail()` dan `SiteplanVisualStatusService::buildFill()` sudah memiliki guard `id_tipe` / `tipe_rumah` kosong.
- **Plan Disetujui:** `implementation_plan.md` disetujui user pada 2026-11-25 23:31 WIB.

### [2026-11-25 23:33] Fase A — Migrasi DB & Update `KavlingModel` (`sigapp-engineer`)
- **Perubahan:**
  - Membuat `app/Database/Migrations/2026-11-25-000001_AddTipeManualToKavling.php` (`AddTipeManualToKavling::up()` & `down()` dengan guard `tableExists` & `fieldExists`, menambah kolom `tipe_manual VARCHAR(255) NULL DEFAULT NULL AFTER id_tipe`).
  - Menambahkan `'tipe_manual'` ke `$allowedFields` pada `app/Models/KavlingModel.php`.
- **Debugging / Temuan:** Tidak ada.
- **Verifikasi:** `php -l` bersih pada kedua file, `php spark migrate` sukses (`Migrations complete`), `DESCRIBE kavling` & `php spark db:table kavling --metadata` mengonfirmasi `id_tipe varchar(255) NULL` dan `tipe_manual varchar(255) NULL`.

### [2026-11-25 23:38] Fase B — Backend Logic, `LEFT JOIN tipe` Lintas Repo, & PHPUnit (`sigapp-engineer`)
- **Perubahan:**
  - `SiteplanService`: menambah `normalizeTipeInput()` untuk normalisasi & aturan *mutually exclusive* (`id_tipe > 0` → `tipe_manual = null`), validasi `tipe_manual` `permit_empty|max_length[255]`, dan update notifikasi `KAVLING_ADDED`.
  - `SiteplanRepository`, `KavlingRepository`, `KavlingRequestRepository`: ubah `INNER JOIN tipe` → `LEFT JOIN tipe`, proyeksikan `kavling.id_tipe` & `kavling.tipe_manual` tanpa tertimpa `tipe.id_tipe`, dan reset `tipe_manual = null` saat `updateKavlingsTipe()`.
  - Lintas modul (`PosisiKonsumenRepository`, `StockRepository`, `TransaksiRepository`, `LegalRepository`, `ProduksiRepository`, `PenagihanRepository`, `KalendarRepository`): ubah `INNER JOIN tipe` pada `kavling.id_tipe` → `LEFT JOIN tipe`.
  - Menambah test pada `KavlingCompositeQueryTest.php` dan membuat `SiteplanServiceTipeManualTest.php`.
- **Debugging / Temuan:** Tidak ada.
- **Verifikasi:** `php -l` bersih pada 13 file; `vendor/bin/phpunit --no-coverage tests/unit/KavlingCompositeQueryTest.php tests/unit/SiteplanServiceTipeManualTest.php tests/unit/SiteplanDataServiceTest.php` PASS (24 tests, 667 assertions).

### [2026-11-25 23:49] Fase C — Frontend Modal Planning, Overlay Statis, & Jest (`sigapp-frontend`)
- **Perubahan:**
  - Membuat `public/assets/js/siteplan/untyped-overlay.js` (modul UMD statis tanpa `Konva.Animation`: border putus-putus `#d97706`, badge statis `?` radius `7`, auto-offset anti-overlap dengan tiket aktif).
  - Memperbarui `app/Views/siteplan/master.php` untuk memuat `untyped-overlay.js` dengan `?v=<?= filemtime(...) ?>`.
  - Memperbarui `app/Views/siteplan/planning.php`, `public/assets/css/siteplan-planning.css`, dan `public/assets/js/siteplan/planning.js` (label `Tipe (Opsional)`, field `#div_tipe_manual` / `#tipe_manual` *mutually exclusive*, `#planning-batch-tipe-note`, guard `edit_kavling_batch` & `add_kavling`).
  - Memperbarui `public/assets/js/siteplan/master.js` (layer `untypedOverlayLayer` pada `stage.add`, sinkronisasi di `load_kavling`/`clearSiteplanDataShapes`/`applyShapeVisibilityFilter`/`reset_server_filter`, guard `harga_akhir`/batal, tooltip null-safe).
  - Memperbarui `public/assets/js/scripts.js` (`setLabelAlamat`) & `public/assets/js/siteplan-detail-modal.js` (`detail_kavling`, `loadTipeDetail`) agar null-safe tanpa mencetak `"null"`.
  - Membuat `tests/js/siteplan-untyped-overlay.test.js` (16 test case).
- **Debugging / Temuan:** Tidak ada; 1 suite Jest pre-existing unrelated (`bpb-interface.test.js`) gagal, sementara seluruh suite Siteplan & `siteplan-untyped-overlay.test.js` lulus.
- **Verifikasi:** `php -l` view bersih; `node --check` 6 file JS lulus; `git diff --check` bersih; Jest `siteplan-untyped-overlay.test.js` PASS (16/16).

### [2026-11-26 00:02] Fase D1 — Inspeksi QA Independen (`sigapp-qa`)
- **Status Sertifikat QA:** `PASS`
- **Codegraph & Callers:** 0 broken callers lintas `SiteplanService`, `SiteplanRepository`, `KavlingRepository`, `KavlingRequestRepository`, `setLabelAlamat`, `SiteplanUntypedOverlay`, dan seluruh repositori `LEFT JOIN tipe`.
- **Playwright E2E (`purnama` / Planning):**
  - Skenario 1 (Tambah kavling `QA-TEST-999` tanpa `id_tipe` + `tipe_manual`): `POST /siteplan/add_kavling` `200 OK`, shape + overlay `#untyped-border-kav1005` & `#untyped-badge-kav1005` statis tampil di `untypedOverlayLayer`.
  - Skenario 2 (Tooltip & Detail Modal): `Tipe: Belum ditetapkan`, `Rencana: Rencana Tipe 45/90` tampil aman tanpa string `"null"`.
  - Skenario 3 (Filter Legend, Edit Mutually Exclusive, & AllowClear): Filter legend menyinkronkan overlay (`2 -> 0 -> 2`); pilih master tipe menyembunyikan `#div_tipe_manual` & menghapus overlay; `allowClear` mengembalikan `id_tipe = NULL` + `tipe_manual`.
  - Cleanup: Data uji `QA-TEST-999` (`id_kavling = 1005`), 3 `history_log`, dan 3 `notification` telah dibersihkan dari DB lokal.
- **CLI & Automated Tests:** `php spark migrate:status` (Batch 54), `php spark module:deadcode Siteplan` (0 kandidat), PHPUnit 24 tests / 667 assertions PASS, Jest `siteplan-untyped-overlay.test.js` 16/16 PASS.
- **UI Audit (`sigapp-ui-acuan`):** CSS ter-scope `#modals-slide-in`, `filemtime`, viewport mobile `390x844` bebas horizontal overflow.

### [2026-11-26 00:05] Fase 4 / D2 — Sinkronisasi Dokumentasi & Katalog Modul (`sigapp-docs`) — DONE
- **Katalog & `module:sync`:**
  - Menambahkan `'siteplan/untyped-overlay.js'` ke `ModuleCatalog['Siteplan']['assets_js']` di `app/Libraries/ModuleManager/ModuleCatalog.php`.
  - Menjalankan `php spark module:sync Siteplan` (`[SYNCED]`) dan `php spark module:sync Transaksi` (`[SYNCED]`).
- **Kurasi `MODULE.md`:**
  - Memperbarui `docs/modules/Siteplan/MODULE.md` pada seksi `## Key Functions`, `## Deprecated & Legacy Shims`, `## Notes`, dan `## Change Log` (`2026-11-25 [FEATURE]`).
  - Memperbarui `docs/modules/Transaksi/MODULE.md` pada seksi `## Key Functions`, `### Deprecated & Legacy Shims`, dan `## Change Log` (`2026-11-25 [FEATURE]`).
- **Ledger & Notifikasi:**
  - `docs/MIGRATION_PROGRESS.md` tidak diubah (mode tugas `FEATURE`, bukan `REFACTOR` modul penuh).
  - `docs/modul-notifikasi.md` tidak diubah (tidak ada event/tabel/alur notifikasi baru; hanya penyempurnaan isi pesan event existing `KAVLING_ADDED`).
- **Verifikasi Git:** `git status --short` bersih dan sinkron 100% dengan ringkasan file final di bawah.

---

## 4. Ringkasan File Final

Total **28 file** (`23` modified, `5` untracked/baru), 100% sinkron dengan `git status --short`:

- **Database Migration & Model:**
  - `?? app/Database/Migrations/2026-11-25-000001_AddTipeManualToKavling.php`
  - ` M app/Models/KavlingModel.php`
- **Services & Repositories (Siteplan, Transaksi, & Kompatibilitas `LEFT JOIN tipe` Lintas Modul):**
  - ` M app/Services/Siteplan/SiteplanService.php`
  - ` M app/Repositories/Siteplan/SiteplanRepository.php`
  - ` M app/Repositories/Siteplan/KalendarRepository.php`
  - ` M app/Repositories/Transaksi/KavlingRepository.php`
  - ` M app/Repositories/Transaksi/KavlingRequestRepository.php`
  - ` M app/Repositories/Transaksi/TransaksiRepository.php`
  - ` M app/Repositories/Mkdt/PosisiKonsumenRepository.php`
  - ` M app/Repositories/Mkdt/StockRepository.php`
  - ` M app/Repositories/Legal/LegalRepository.php`
  - ` M app/Repositories/Produksi/ProduksiRepository.php`
  - ` M app/Repositories/Keuangan/PenagihanRepository.php`
- **Views, CSS, & JavaScript:**
  - ` M app/Views/siteplan/master.php`
  - ` M app/Views/siteplan/planning.php`
  - ` M public/assets/css/siteplan-planning.css`
  - `?? public/assets/js/siteplan/untyped-overlay.js`
  - ` M public/assets/js/siteplan/planning.js`
  - ` M public/assets/js/siteplan/master.js`
  - ` M public/assets/js/siteplan-detail-modal.js`
  - ` M public/assets/js/scripts.js`
- **Tests:**
  - ` M tests/unit/KavlingCompositeQueryTest.php`
  - `?? tests/unit/SiteplanServiceTipeManualTest.php`
  - `?? tests/js/siteplan-untyped-overlay.test.js`
- **Module Catalog & Documentation:**
  - ` M app/Libraries/ModuleManager/ModuleCatalog.php`
  - ` M docs/modules/Siteplan/MODULE.md`
  - ` M docs/modules/Transaksi/MODULE.md`
  - `?? docs/2026-11-25-kavling-tipe-opsional-manual-overlay.md`
