# 2026-11-26 — Log Progres & Debugging: Penyelarasan Cashout Siteplan ke Modul Cashout V2 & Inventarisasi API/Routes Lama

- **Tanggal Mulai:** 2026-11-26
- **Modul Terkait:** `Keuangan`, `Siteplan`
- **Mode Tugas:** `FEATURE` + `REFACTOR`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen & Sinkronisasi Docs`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. **Migrasi Modal Siteplan ke API V2 + Pertahankan Route Lama sebagai Zero-Downtime Shim:**
   - `#modal-cashout-keu` dimigrasikan ke endpoint Full JSON V2 (`/api/keuangan/cashout-v2/*` + endpoint baru `GET /api/keuangan/cashout-v2/kavling/(:num)`).
   - 4 route lama `/keuangan/cashout/{ambil,listitem/ambil,save,delete}` dan `GET /api/keuangan/cashout/meta` tetap dipertahankan sebagai Zero-Downtime `@deprecated` shims dengan penambahan guard RBAC `[1, 3]`.
   - Orphan dead code berbahaya (0 callers) dihapus di Fase A: `Keuangan::getCashOut()`, `Keuangan::saveCashOut()`, `CashOutService::{insert,delete,format_tgl,is_active,num}`, `CashOutRepository::softDelete()`.
2. **Lingkup Input `#modal-cashout-keu`:** Fokus 1 kavling aktif dengan fitur V2 lengkap (`id_coa` biaya wajib + auto-default `coa_item_default`, `id_coa_kas` kas/bank opsional, `penerima`, dropzone `lampiran`, tautan sumber pembayaran departemen khusus kavling tsb, tabel riwayat V2 + badge Multi-Kavling, dan aksi Void dengan `void_reason` wajib + peringatan multi-kavling/sumber), ditambah tombol pintasan ke `/keuangan/cashout` untuk Multi-Kavling / Biaya Umum.
3. **RBAC Lampiran (`FileAccessService`):** Signed URL `cashout_lampiran` hanya diinjeksi dan ditampilkan di `#modal_detail` & `/cashout/kavling` jika role user termasuk `[1, 2, 3, 9]` agar user non-Keuangan tidak mengalami HTTP `403`.
4. **Routing Model & Commit per Fase:** Tugas ringan menggunakan `flash` (Fase A, C, E, F, G), tugas berat menggunakan `pro` (Fase B, D), dan setiap fase yang lulus *exit criteria* langsung di-commit terpisah.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen (Model) | Status | Commit | Catatan Ringkas |
|---|---|---|---|---|---|
| **Fase A** | Hardening RBAC shim `CashOutController`, hapus orphan dead code (`Keuangan.php`, `CashOutService`, `CashOutRepository`), & perbaiki import `SiteplanDetailService` | `sigapp-engineer` (`flash`) | `DONE` | `197e9167` | 5 file bersih (`php -l`, 31/31 PHPUnit 508 assertions, `php spark routes` PASS) |
| **Fase B** | Backend Kontrak V2 (`GET /api/keuangan/cashout-v2/kavling/(:num)`), enrichment query + Signed URL RBAC, filter `id_kavling` sumber, & DB test | `sigapp-engineer` (`pro`) | `DONE` | `df7267f2` | 10 file (`php -l`, 34/34 PHPUnit 642 assertions, MySQL 8 smoke check OK) |
| **Fase C** | Ekstraksi CSS `#modal-cashout-keu` (`sigapp-ui-acuan`) & pembaruan markup HTML modal | `sigapp-frontend` (`flash`) | `DONE` | `ce56781a` | 2 file (`siteplan-cashout-modal.css` baru + `siteplan/keuangan.php`; `php -l` & `sigapp-ui-acuan` bersih) |
| **Fase D** | Migrasi penuh JS `#modal-cashout-keu` ke API Cashout V2 (`siteplan/keuangan.js`) | `sigapp-frontend` (`pro`) | `DONE` | `8df2aa78` | 1 file (`node --check` PASS, 0 panggilan legacy `/keuangan/cashout/*`, 0 `uploads/`) |
| **Fase E** | Penyelarasan tampilan Cashout V2 pada `#modal_detail` Siteplan & child detail `/cashout/kavling` | `sigapp-frontend` (`flash`) | `DONE` | `14abda20` | 2 file (`siteplan-detail-modal.js` + `cashout_kavling/index.js`; `node --check` & 0 `uploads/`) |
| **Fase F** | QA Independen & Playwright E2E Audit (`$sigapp-local-testing`, `codegraph`, `spark`, PHPUnit) | `sigapp-qa` (`flash`) | `DONE` | `-` *(audit)* | Sertifikat QA **`PASS`** (0 broken callers, 34/34 PHPUnit, E2E `nisalis` & RBAC `purnama` 0 error) |
| **Fase G** | Sinkronisasi `ModuleCatalog.php`, `MODULE.md` (`Keuangan` & `Siteplan`), inventarisasi deprecated routes, & finalisasi work doc | `sigapp-docs` (`flash`) | `DONE` | `-` *(pending Fase G commit)* | `ModuleCatalog.php` (`siteplan-cashout-modal.css`), `php spark module:sync` (`Keuangan` & `Siteplan`), kurasi `MODULE.md`, & finalisasi work doc selesai |

---

## 3. Log Progres & Debugging

### [2026-11-26 21:37] Fase 1 — Eksplorasi Read-Only (`sigapp-explorer` 1A & 1B, `flash`) & Plan Disetujui
- **Temuan & Blast Radius:**
  - Modal `#modal-cashout-keu` (`app/Views/siteplan/keuangan.php` + `public/assets/js/siteplan/keuangan.js`) di-include di 3 host (`siteplan/master.php`, `kavling/list-kavling.php`, `cashout_kavling/index.php`) dan masih memakai 4 route V1 `/keuangan/cashout/{ambil,listitem/ambil,save,delete}` tanpa field COA/Kas/Penerima/Lampiran/Sumber serta tanpa input `void_reason`.
  - Bug minor ditemukan di `public/assets/js/siteplan/keuangan.js:2112` (`#fm-co-label_bookingfee` diisi `konsumen.harga_jual`, seharusnya `konsumen.booking_fee`).
  - `Api\Keuangan\CashOutController::insert()` dan `delete()` belum memiliki guard RBAC `[1, 3]`.
  - Ditemukan orphan dead code (0 callers) berbahaya di `App\Controllers\Keuangan::{getCashOut,saveCashOut}`, `CashOutService::{insert,delete,format_tgl,is_active,num}`, dan `CashOutRepository::softDelete()`.
  - `SiteplanDetailService` masih mengimpor shim `@deprecated` `App\Repositories\CashOutRepository` dan accordion Cash Out `#modal_detail` memotong 10 baris tanpa info Voucher/COA/Multi-Kavling/Lampiran.
- **Persetujuan:** `implementation_plan.md` disetujui User pada 2026-11-26 21:49. Memulai eksekusi bertahap mulai Fase A.

### [2026-11-26 21:54] Fase A — Hardening RBAC Shim, Cleanup Orphan Dead Code, & Fix Import Siteplan (`sigapp-engineer`, `flash`) — DONE (`197e9167`)
- **Perubahan:**
  - `app/Controllers/Api/Keuangan/CashOutController.php`: Menambahkan `checkCashoutAccess()` (`logged_in()` + `in_groups(['1', '3'])`, HTTP 403 JSON untuk `?format=raw` & legacy) pada `getListItem`, `getByIDKavling`, `insert`, `delete`, serta menandai class/method `@deprecated` menuju `CashoutV2Controller` (`/api/keuangan/cashout-v2/*`).
  - `app/Controllers/Keuangan.php`: Menghapus 2 orphan legacy methods berbahaya (`getCashOut`, `saveCashOut`).
  - `app/Services/Keuangan/CashOutService.php`: Menghapus 5 orphan dead methods (`insert`, `delete`, `num`, `format_tgl`, `is_active`) & menandai 7 method shim V1 `@deprecated`.
  - `app/Repositories/Keuangan/CashOutRepository.php`: Menghapus orphan dead method `softDelete()`.
  - `app/Services/Siteplan/SiteplanDetailService.php`: Memperbarui import ke `\App\Repositories\Keuangan\CashOutRepository` kanonis.
- **Debugging / Temuan:** Tidak ada kendala.
- **Verifikasi:** `php -l` 5/5 file bersih; PHPUnit 31 tests / 508 assertions PASS; `php spark routes` valid; committed ke `197e9167`.

### [2026-11-26 22:11] Fase B — Backend Kontrak V2 Siteplan, Enrichment Query + Signed URL RBAC, & DB Test (`sigapp-engineer`, `pro`) — DONE (`df7267f2`)
- **Perubahan:**
  - `app/Config/Routes.php` & `CashoutV2Controller::kavlingContext($1)`: Menambahkan endpoint Full JSON `GET /api/keuangan/cashout-v2/kavling/(:num)` dengan guard `ensureMenuAccess(['keuangan/cashout'])`.
  - `CashOutService::getKavlingContext()` & `canCurrentUserAccessLampiran()`: Mengembalikan `{ kavling, konsumen, biaya_mkdt, riwayat_bayar, sumber_tersedia, can_manage }` dengan Signed URL `FileAccessService` (`cashout_lampiran`) khusus role `[1, 2, 3, 9]`.
  - `CashOutRepository::getKavlingDetail()` & `getRiwayatBayarCashOutByIDKavling()`: Memperkaya metadata V2 (`id_coa_kas`, COA kas, `penerima`, `lampiran_path`/`name`, `total_header`, `allocation_type`, `target_scope`, batch `kavling_count` & `sources_count`).
  - `ProduksiSourceAdapter::fetchList()` & `SumberPembayaranController::list()`: Menambahkan dukungan filter `id_kavling`.
  - `CashoutKavlingRepo::{getCashoutRowsByKavling,getDetailList}`, `CashoutKavlingService::getDetailList()`, & `SiteplanDetailService::{getDetail,buildFinanceFlow}`: Memperkaya metadata V2 + Signed URL lampiran dengan guard role `[1, 2, 3, 9]`.
  - `tests/database/CashoutSiteplanAlignmentTest.php`: Menambahkan 3 DB test cases komprehensif.
- **Debugging / Temuan:** Menyesuaikan turunan kolom `target_scope`, `luas_kavling` (`luas_tanah`/fallback `tipe.lt`), dan `nama_tipe` (`tipe_rumah`/fallback `tipe_manual`) agar 100% selaras skema MySQL 8.0.30 & SQLite3.
- **Verifikasi:** `php -l` 10/10 file bersih; PHPUnit 34 tests / 642 assertions PASS; `php spark routes` valid; smoke check langsung pada MySQL 8.0.30 (`MYSQL8_SMOKE_OK`); committed ke `df7267f2`.

### [2026-11-26 22:17] Fase C — Ekstraksi CSS Eksternal & Pembaruan Markup `#modal-cashout-keu` (`sigapp-frontend`, `flash`) — DONE (`ce56781a`)
- **Perubahan:**
  - `public/assets/css/siteplan-cashout-modal.css` *(baru)*: Ekstraksi penuh CSS `#modal-cashout-keu` (scoping `#modal-cashout-keu` + `.sco-*`, `#2057a3`, dropzone `.sco-dropzone`, panel sumber `.sco-sumber-card`, badge `.sco-badge--*`, responsif mobile).
  - `app/Views/siteplan/keuangan.php`: Memuat CSS eksternal dengan `filemtime`, menghapus inline `<style>` khusus modal cashout, menambahkan tombol pintasan `#co-btn-full-menu` (`/keuangan/cashout`), hidden `#co-id_proyek`, alert `#co-alert-area`, field COA Biaya (`#co-id_coa` + `#co-coa-auto-hint`), COA Kas/Bank (`#co-id_coa_kas`), Penerima (`#co-penerima`), Dropzone Lampiran (`#co-lampiran*`), Panel Sumber Departemen (`#co-sumber-*`), serta memperbarui tabel `#cashout-table` menjadi 6 kolom + footer `#co-total-riwayat`.
- **Debugging / Temuan:** Tidak ada kendala; modal Keuangan lainnya (`#dana_akad_modal`, `#bank_kpr_modal`, dll.) tidak disentuh.
- **Verifikasi:** `php -l app/Views/siteplan/keuangan.php` bersih; `git diff --check` bersih; 0 `time()` & 0 hardcode `uploads/`; committed ke `ce56781a`.

### [2026-11-26 22:31] Fase D — Migrasi Penuh JS `#modal-cashout-keu` ke API Cashout V2 (`sigapp-frontend`, `pro`) — DONE (`8df2aa78`)
- **Perubahan:**
  - `public/assets/js/siteplan/keuangan.js`: Memigrasikan seluruh blok Cashout (`isi_cashout`, `save_cashout`, `void_cashout`, alias `hapus_cashout`) ke endpoint Full JSON V2 (`/api/keuangan/cashout-v2/{kavling,meta,save,void}`); menambahkan cache meta proyek, Select2 COA/Kas + auto-default COA (`#co-coa-auto-hint.is-auto`), panel sumber departemen (`#co-sumber-wrapper`) dengan auto-fill nominal opsional, dropzone lampiran + `FormData` upload, tabel riwayat 6 kolom (Voucher, COA, Kas, Penerima, badge Multi-Kavling, Signed URL `FileAccessService`), dialog Void wajib `void_reason` + peringatan multi-kavling/sumber, perbaikan bug `#fm-co-label_bookingfee` (`booking_fee`), `initModalListener` dengan bypass pasca-submit, dan refresh otomatis `#cashout-kavling-table`.
- **Debugging / Temuan:** Menambahkan auto-inisialisasi Flatpickr `#co-tgl_bayar` untuk host `/cashout/kavling` serta `_enforceFocus` override agar textarea SweetAlert2 & Select2 search dapat diketik di dalam modal Bootstrap.
- **Verifikasi:** `node --check public/assets/js/siteplan/keuangan.js` PASS; `git diff --check` PASS; `git grep` 0 panggilan legacy `/keuangan/cashout/*` & 0 `uploads/`; committed ke `8df2aa78`.

### [2026-11-26 22:39] Fase E — Penyelarasan `#modal_detail` Siteplan & Child Detail `/cashout/kavling` (`sigapp-frontend`, `flash`) — DONE (`14abda20`)
- **Perubahan:**
  - `public/assets/js/siteplan-detail-modal.js`: Memperkaya `renderFinanceFlowTable` (`#dt-finance-expense-table`) & `loadCashOut` (`#dt-cashout-table`) dengan `no_voucher`, `departemen`, COA Biaya/Kas, `penerima`, `keterangan`, badge `Multi-Kavling` + `Total Voucher`, link Lampiran Signed URL kondisional, HTML escaping XSS penuh, serta tombol toggle `"Tampilkan Semua (N)"` / `"Tampilkan Ringkas (10)"` menggantikan pemotongan kaku 10 baris.
  - `public/assets/js/cashout_kavling/index.js`: Memperkaya child row detail (`.ck-detail-table`) dengan Voucher, COA Biaya/Kas, Penerima, badge Multi-Kavling, kolom Lampiran Signed URL, serta auto-refresh child row terbuka via event `sigapp:cashout-updated`.
- **Debugging / Temuan:** Tidak ada kendala.
- **Verifikasi:** `node --check` 2/2 file JS PASS; `git diff --check` PASS; 0 hardcode `uploads/`; committed ke `14abda20`.

### [2026-11-26 22:53] Fase F — Inspeksi QA Independen & Playwright E2E (`sigapp-qa`, `flash`) — DONE (`PASS`)
- **Hasil Sertifikat QA:** **`PASS`** (tanpa bug blokir; tidak perlu Fase 3B).
- **Verifikasi:**
  - `codegraph_explore` & `git grep`: **0 broken callers** pada seluruh simbol yang dihapus/diubah (`Keuangan::{getCashOut,saveCashOut}`, `CashOutService::{insert,delete,format_tgl,is_active,num}`, `CashOutRepository::softDelete`, `CashOutService::getKavlingContext`, `SiteplanDetailService`, `CashoutKavlingService`).
  - CLI & Tests: `php spark routes` valid (`api/keuangan/cashout-v2/kavling/([0-9]+)`), `php spark module:deadcode Keuangan` 0 dead code baru, `php spark module:status` `Keuangan` `100%` & `Siteplan` `100%` (`REFACTORED`), PHPUnit **34/34 tests (642 assertions)** PASS.
  - Playwright E2E Sesi 1 (`nisalis` / Keuangan): `/siteplan/view` -> `#modal-cashout-keu` (auto-default COA, Kas/Bank, Penerima, upload PNG temp) -> `POST /api/keuangan/cashout-v2/save` HTTP `201` (`CO/2026/11/0012`) -> Signed URL HTTP `200` (`image/png`) -> `#modal_detail` tab Keuangan menampilkan Voucher, COA, Penerima, & tombol Preview/Unduh -> Void validasi alasan kosong ditolak -> Void dengan alasan `"Cleanup QA Fase F"` HTTP `200` (DB bersih); `/cashout/kavling` expandable `.ck-detail-table` & `.ck-open-cashout` lulus; mobile `375x812` bersih; **0 console error 404/500**.
  - Playwright E2E Sesi 2 (`purnama` / Planning): `#modal_detail` tab Keuangan 0 link `cashout_lampiran` (`lampiran_access_url: null`) & 0 error 403/500 pada endpoint siteplan/cashout; uji RBAC API `GET /api/keuangan/cashout-v2/kavling/130`, `POST /keuangan/cashout/save`, `POST /keuangan/cashout/delete` seluruhnya ditolak **HTTP 403 Full JSON**.

### [2026-11-26 22:59] Fase G — Sinkronisasi Dokumentasi Modul & Finalisasi (`sigapp-docs`, `flash`) — DONE
- **Katalog & Sinkronisasi Otomatis:**
  - `app/Libraries/ModuleManager/ModuleCatalog.php`: Mendaftarkan `'siteplan-cashout-modal.css'` ke `Siteplan['assets_css']` (mengikuti konvensi `app/Views/siteplan/*.php` & `siteplan-*.css` pada `Siteplan`, sementara `siteplan/keuangan.js` tetap di `Keuangan['assets_js']`). Hasil `php -l app/Libraries/ModuleManager/ModuleCatalog.php`: bersih.
  - `php spark module:sync Keuangan` & `php spark module:sync Siteplan`: `[SYNCED]` (`Status: REFACTORED`, `Readiness Score: 100/100`).
- **Pembaruan `docs/modules/Keuangan/MODULE.md`:**
  - *Contracts A:* Memastikan seluruh rute Cashout V2 & Laporan Cashout (`GET|POST /api/keuangan/cashout-v2/list`, `GET /api/keuangan/cashout-v2/kavling/(:num)`, `GET|POST /api/keuangan/sumber-pembayaran/list`, `GET|POST /api/keuangan/laporan-cashout/{per-coa,kavling-vs-umum,belum-dicashout,transaksi}`) tercantum, serta menandai 5 rute V1 (`/keuangan/cashout/{ambil,listitem/ambil,save,delete}` & `GET /api/keuangan/cashout/meta`) sebagai `🟡 DEPRECATED / SHIM` (RBAC `[1, 3]`, pengganti `/api/keuangan/cashout-v2/*`).
  - *Key Functions:* Memperbarui dokumentasi `CashOutController::checkCashoutAccess`, `CashoutV2Controller::kavlingContext`, `CashOutService::{getKavlingContext,canCurrentUserAccessLampiran}`, `CashOutRepository::{getKavlingDetail,getRiwayatBayarCashOutByIDKavling}`, `ProduksiSourceAdapter::fetchList`, `CashoutKavlingRepo::{getCashoutRowsByKavling,getDetailList}`, `CashoutKavlingService::{getDetailList,canCurrentUserAccessLampiran}`, serta aset frontend `siteplan/keuangan.js` & `cashout_kavling/index.js`.
  - *Deprecated & Legacy Shims & Notes:* Menginventarisasi lengkap 5 rute V1, AutoRoute shims (`CashOut`, `CashoutKavling`), 7 method shim V1 `CashOutService`, penghapusan permanen orphan dead code (`Keuangan::{getCashOut,saveCashOut}`, `CashOutService::{insert,delete,num,format_tgl,is_active}`, `CashOutRepository::softDelete`), serta pembaruan cross-module caller `SiteplanDetailService` ke `App\Repositories\Keuangan\CashOutRepository` kanonis.
  - *Change Log:* Menambahkan entri teratas `2026-11-26 [FEATURE + REFACTOR]`.
- **Pembaruan `docs/modules/Siteplan/MODULE.md`:**
  - *File Inventory, Key Functions, Notes, & Change Log:* Mencatat `SiteplanDetailService` (import kanonis `App\Repositories\Keuangan\CashOutRepository`, `enrichCashoutLampiranUrls`, `canUserAccessCashoutLampiran`), `#modal-cashout-keu` V2 (`app/Views/siteplan/keuangan.php`, `public/assets/css/siteplan-cashout-modal.css`, & cross-ref `public/assets/js/siteplan/keuangan.js`), serta `#modal_detail` V2 (`public/assets/js/siteplan-detail-modal.js`), dan menambahkan entri teratas di `## Change Log`.
- **Kebijakan Dokumen Global:** `docs/MIGRATION_PROGRESS.md` & `docs/modul-notifikasi.md` tidak diubah (bukan migrasi modul baru dari legacy & tidak ada perubahan notifikasi).

---

## 4. Ringkasan File Final
### Perubahan Ter-Commit (Fase A–E: `197e9167~1..HEAD`)
- `M app/Config/Routes.php` — Tambah `GET /api/keuangan/cashout-v2/kavling/(:num)`.
- `M app/Controllers/Api/Keuangan/CashOutController.php` — Hardening RBAC `checkCashoutAccess()` `[1, 3]` & anotasi `@deprecated`.
- `M app/Controllers/Api/Keuangan/Cashout/CashoutV2Controller.php` — Tambah `kavlingContext($idKavling = null)`.
- `M app/Controllers/Api/Keuangan/SumberPembayaranController.php` — Teruskan filter `id_kavling` pada `list()`.
- `M app/Controllers/Keuangan.php` — Hapus orphan dead methods (`getCashOut`, `saveCashOut`).
- `M app/Repositories/Keuangan/CashOutRepository.php` — Enrichment `getKavlingDetail()` & `getRiwayatBayarCashOutByIDKavling()`, hapus orphan `softDelete()`.
- `M app/Repositories/Keuangan/Cashout/CashoutKavlingRepo.php` — Enrichment metadata V2 pada `getCashoutRowsByKavling()` & `getDetailList()`.
- `M app/Services/Keuangan/CashOutService.php` — Tambah `getKavlingContext()` & `canCurrentUserAccessLampiran()`, tandai `@deprecated` 7 method shim V1, hapus 5 orphan dead methods (`insert`, `delete`, `num`, `format_tgl`, `is_active`).
- `M app/Services/Keuangan/Cashout/CashoutKavlingService.php` — Enrichment V2 + Signed URL `cashout_lampiran` ber-guard role `[1, 2, 3, 9]` pada `getDetailList()`.
- `M app/Services/Keuangan/SumberPembayaran/ProduksiSourceAdapter.php` — Dukungan filter `id_kavling` pada `fetchList()`.
- `M app/Services/Siteplan/SiteplanDetailService.php` — Perbaiki import kanonis `App\Repositories\Keuangan\CashOutRepository`, tambah `enrichCashoutLampiranUrls()` & `canUserAccessCashoutLampiran()` (`[1, 2, 3, 9]`).
- `M app/Views/siteplan/keuangan.php` — Muat `siteplan-cashout-modal.css` (`filemtime`), hapus inline `<style>` modal cashout, & markup lengkap V2 `#modal-cashout-keu`.
- `A public/assets/css/siteplan-cashout-modal.css` — Ekstraksi CSS ter-scope `#modal-cashout-keu` + `.sco-*` (`sigapp-ui-acuan`).
- `M public/assets/js/cashout_kavling/index.js` — Child row detail `.ck-detail-table` V2 + listener `sigapp:cashout-updated`.
- `M public/assets/js/siteplan-detail-modal.js` — Accordion & tab Keuangan `#modal_detail` V2 + XSS escaping + toggle `"Tampilkan Semua"`.
- `M public/assets/js/siteplan/keuangan.js` — Migrasi penuh blok Cashout ke endpoint V2 (`/api/keuangan/cashout-v2/{kavling,meta,save,void}`), 0 panggilan `/keuangan/cashout/*`, perbaikan bug `booking_fee`.
- `A tests/database/CashoutSiteplanAlignmentTest.php` — 3 DB test cases penyelarasan Cashout Siteplan & RBAC lampiran.

### Perubahan Working Tree Saat Ini (Fase G — Belum Di-Commit, sesuai `git status --short`)
- `M app/Libraries/ModuleManager/ModuleCatalog.php` — Daftarkan `'siteplan-cashout-modal.css'` pada `Siteplan['assets_css']`.
- `M docs/modules/Keuangan/MODULE.md` — Hasil `module:sync Keuangan` + kurasi Contracts A, Key Functions, Deprecated & Legacy Shims, Notes, & Change Log.
- `M docs/modules/Siteplan/MODULE.md` — Hasil `module:sync Siteplan` + kurasi File Inventory, Key Functions, Notes, & Change Log.
- `M writable/modules/deadcode_Keuangan.json` — Artefak output `php spark module:deadcode Keuangan` dari verifikasi Fase F.
- `?? docs/2026-11-26-penyelarasan-cashout-siteplan-dan-inventarisasi-api.md` — Dokumen log progres & finalisasi pekerjaan ini.
