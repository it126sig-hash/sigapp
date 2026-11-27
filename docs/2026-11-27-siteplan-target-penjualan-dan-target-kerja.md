# 2026-11-27 — Log Progres & Debugging: Siteplan Rename Target Penjualan & Fitur Baru Target Kerja

- **Tanggal Mulai:** 2026-11-27
- **Modul Terkait:** `Siteplan` (terintegrasi dengan `Settings` / `config_shape` & `Notifikasi`)
- **Mode Tugas:** `FEATURE`
- **Status Keseluruhan:** `IN_PROGRESS`

---

## 1. Tujuan & Keputusan yang Disetujui User
1. Perubahan riwayat pencatatan keterangan kavling **di-skip** untuk dikerjakan pada sesi terpisah.
2. Fitur target penjualan tahunan eksisting di Siteplan direname label UI & menu-nya menjadi **Target Penjualan** secara *Zero-Downtime* (tanpa mengubah nama tabel, endpoint `/api/target/*`, atau key internal `filterwarna`).
3. Fitur baru diberi nama **Target Kerja** di `app/Views/siteplan/master.php`:
   - Semua role dengan akses proyek dapat melihat, membuat, mengedit/ubah status, dan berkomentar/menjawab.
   - Panel overlay muncul tepat di atas area filter (`#filter-side`), tidak auto-hide, hanya tutup lewat tombol Close (`×`) dengan konfirmasi `Swal` bila form tambah/edit dirty.
   - Tab `Aktif` / `Selesai` / `Batal`, pencarian (nama target, pembuat, tanggal, kavling), filter urgensi & sortir, pilih 0 kavling (Tanpa Kavling) atau >1 kavling (klik kanvas & Select2), tag user via `NotifikasiService` + deep-link `?target_kerja={id}`, serta thread komentar/balasan.
4. **Warna Border Kanvas & Indikator Urgensi (`config_shape`):**
   - Warna Target Kerja dibedakan berdasarkan **urgensi** (`Target Kerja Rendah`, `Target Kerja Normal`, `Target Kerja Tinggi`, `Target Kerja Urgent`) dan dapat diatur melalui modul Pengaturan Warna (`/configcolor` — tabel `config_shape`).
   - Maksimal **3 Target Kerja** aktif ditampilkan bersamaan di kanvas (menggunakan offscreen composite isolation agar tidak saling menghapus); mencoba mengaktifkan target ke-4 memunculkan toast warning.
5. **Eksekusi Bertahap & Kebijakan Commit:** Pekerjaan dipecah menjadi fase-fase kecil (`Fase A` s/d `Fase F2`), masing-masing diverifikasi dan di-commit segera setelah lulus *exit criteria*.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen & Model | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Rename UI & Menu "Target" → "Target Penjualan" (Zero-Downtime) | `sigapp-engineer` (`flash`) + `sigapp-frontend` (`flash`) | `DONE` | Menu DB, `SiteplanMenuService`, View & JS diperbarui; `php -l`, `node --check`, `php spark migrate` lulus |
| **Fase B1** | Migrasi 4 tabel Target Kerja, 4 Model, seed `config_shape` urgensi, & Event Notifikasi | `sigapp-engineer` (`inherit`) | `DONE` | 4 tabel `target_kerja*`, 4 warna urgensi di `config_shape`, 4 Model, & 2 event notifikasi lulus migrasi/seeder |
| **Fase B2** | Backend Core Target Kerja (Repo, Service, API Controller, Routes, Unit Test) | `sigapp-engineer` (`inherit`) | `DONE` | 6 endpoint REST `/api/target-kerja/*` (`RAW_JSON_READY`), PHPUnit 7/7 tests (76 assertions) PASS |
| **Fase C** | Multi-Overlay Canvas Engine (`target-overlay.js`, `master.js`, `planning.js`, Jest) | `sigapp-frontend` (`inherit`) | `DONE` | Offscreen `isolateComposite`, `buildMultiOverlayShapes`, `resolveTargetKerjaUrgensiStyle`, `targetKerjaOverlayLayer`, Jest 26/26 PASS |
| **Fase D** | UI Panel Target Kerja — List, Tab, Search, Toggle Max 3 Kanvas (`config_shape`) | `sigapp-frontend` (`flash`) | `DONE` | Tombol Target Kerja (semua role), `#target-kerja-panel`, CSS scoped, & List + toggle max 3 kanvas (`php -l`, `node --check` PASS) |
| **Fase E** | Form Tambah/Edit (Kanvas Pick & Tag User) + Detail & Komentar + Deep-Link | `sigapp-frontend` (`inherit`) | `DONE` | Form create/edit, Select2, Canvas Pick + highlight, dirty-form `Swal` guard, Detail, Status, Komentar, & Deep-Link (`php -l`, `node --check` PASS) |
| **Fase F1** | QA Independen (Codegraph, Playwright E2E multi-role, `sigapp-ui-acuan`, Spark) | `sigapp-qa` (`flash`) | `IN_PROGRESS` | Memulai audit independen (codegraph, Playwright E2E Planning & Produksi, UI check, CLI spark) |
| **Fase F2** | Sinkronisasi `ModuleCatalog`, `MODULE.md`, `modul-notifikasi.md`, & Finalisasi | `sigapp-docs` (`flash_lite`) | `TODO` | - |

---

## 3. Log Progres & Debugging

### [2026-11-27 16:46] Fase 1 — Eksplorasi Codebase, `config_shape`, & Persetujuan Plan (`sigapp-explorer`)
- **Temuan & Blast Radius:**
  - `Siteplan` berstatus `REFACTORED (100/100)`. Owner tables Target Penjualan: `target_siteplan*`.
  - Temuan kritis canvas: `SiteplanTargetOverlay.createOverlayShape()` memakai `destination-out` Pass 2 langsung pada `nativeContext`, sehingga multi-overlay membutuhkan offscreen buffer (`isolateComposite: true`) agar tidak saling menghapus border antar-target.
  - `config_shape` (owner table `Settings`, UI di `/configcolor`) memiliki PK `config_name` + `fill`, `stroke`, `strokeWidth`, `dashed`, `keterangan`, dan otomatis dimuat ke `siteplan/master.php` via `const conf`. Seed 4 baris `Target Kerja Rendah/Normal/Tinggi/Urgent` langsung kompatibel dengan `/configcolor` tanpa memengaruhi legend warna kavling eksisting.
  - `NotifikasiService::create(NotificationData, NotificationAudience::forUsers($userIds))` + `NotificationNavigationService::processOpen()` mendukung notifikasi personal & deep-link `siteplan/view?target_kerja={id}` out-of-the-box.

### [2026-11-27 17:58] Fase A — Rename UI & Menu "Target" → "Target Penjualan" (`sigapp-engineer` + `sigapp-frontend`)
- **Perubahan:**
  - `app/Services/Settings/SiteplanMenuService.php`: `GROUP_LABELS[11]` diubah dari `'Target'` → `'Target Penjualan'`.
  - `app/Database/Migrations/2026-11-27-000001_RenameTargetPenjualanMenuLabels.php`: Migrasi idempoten rename `siteplan_menu_items` (`mkdt_set_target` → `'Set Target Penjualan'`, `planning_target_request` → `'Target Penjualan'`, `group_label` → `'Target Penjualan'`).
  - `app/Views/siteplan/master.php`, `app/Views/siteplan/target.php`, `public/assets/js/siteplan/target.js`, `public/assets/js/siteplan/master.js`: Seluruh label UI user-facing, tooltip, active filter badge, & display label legend diperbarui menjadi `Target Penjualan` tanpa mengubah key internal `filterwarna`, ID DOM, maupun endpoint `/api/target/*`.
- **Debugging / Temuan:** Subagent A2 sempat mengalami transient network timeout setelah menyelesaikan seluruh edit file; verifikasi ulang `git diff`, `php -l`, `node --check`, dan `git diff --check` mengonfirmasi semua perubahan utuh dan bersih.
- **Verifikasi:** `php -l` (0 error), `node --check` (0 error), `php spark migrate` (`RenameTargetPenjualanMenuLabels` complete), `php spark db:table siteplan_menu_items` terverifikasi.

### [2026-11-27 18:04] Fase B1 — Fondasi DB, Model, `config_shape` Urgensi, & Event Notifikasi (`sigapp-engineer`)
- **Perubahan:**
  - `app/Database/Migrations/2026-11-27-000002_CreateTargetKerjaTables.php`: Membuat 4 tabel baru (`target_kerja`, `target_kerja_kavling`, `target_kerja_pic`, `target_kerja_komentar`) lengkap dengan index & unique key, serta seed idempoten 4 baris warna urgensi di `config_shape` (`Target Kerja Rendah/Normal/Tinggi/Urgent`, `strokeWidth: 3`).
  - `app/Models/TargetKerjaModel.php`, `TargetKerjaKavlingModel.php`, `TargetKerjaPicModel.php`, `TargetKerjaKomentarModel.php`: 4 Model CI4 standar.
  - `app/Enums/NotificationEvent.php`, `app/Database/Seeds/NotificationEventTypeSeeder.php`, `app/Support/NotificationTaxonomy.php`: Menambahkan event `target_kerja_assign` & `target_kerja_komentar` serta preservasi query `?target_kerja={id}` pada `spa_route` `/siteplan`.
- **Debugging / Temuan:** Tidak ada kendala; seluruh kolom & `strokeWidth` kompatibel dengan strict mode MySQL & validasi `PengaturanWarnaService`.
- **Verifikasi:** `php -l` (8/8 file lulus), `php spark migrate` (complete), `php spark db:seed NotificationEventTypeSeeder` (seeded), verifikasi metadata DB & `NotificationTaxonomy::resolve()` sukses.

### [2026-11-27 18:13] Fase B2 — Backend Core & REST API Target Kerja (`sigapp-engineer`)
- **Perubahan:**
  - `app/Repositories/Siteplan/TargetKerjaRepository.php`: Query list/filter/search (`nama_target`, pembuat, tanggal, kavling)/sort, count per status, detail + kavling + PIC + komentar, opsi kavling proyek, user aktif + role (aman MySQL 8 `ONLY_FULL_GROUP_BY`), serta konfigurasi warna urgensi dari `config_shape`.
  - `app/Services/Siteplan/TargetKerjaService.php`: Validasi 0 atau >1 kavling dalam proyek, DB transaction multi-tabel, auto-log komentar saat ubah status, dan integrasi `NotifikasiService::create` (`NotificationAudience::forUsers`) dengan deep-link `siteplan/view?target_kerja={id}`.
  - `app/Controllers/Api/Siteplan/TargetKerjaController.php` & `app/Config/Routes.php`: 6 endpoint `RAW_JSON_READY` (`/api/target-kerja/{meta,list,detail/(:num),save,status,add-comment}`) dengan filter `login` & cek akses proyek tanpa pembatasan role.
  - `tests/unit/TargetKerjaServiceTest.php`: 7 skenario unit test lengkap.
- **Debugging / Temuan:** Tidak ada error; seluruh kasus 0 kavling, multi kavling, validasi kavling asing, diff notifikasi PIC baru, komentar, dan meta urgensi dari `config_shape` berjalan bersih.
- **Verifikasi:** `php -l` (5/5 file lulus), `php spark routes` (semua rute `api/target-kerja/*` terdaftar), PHPUnit `TargetKerjaServiceTest` **PASS (7 tests, 76 assertions)**.

### [2026-11-27 18:23] Fase C — Multi-Overlay Canvas Engine & Hooks Siteplan (`sigapp-frontend`)
- **Perubahan:**
  - `public/assets/js/siteplan/target-overlay.js`: Menambahkan `resolveTargetKerjaUrgensiStyle(urgensi, conf)`, opsi `shapeId`/`shapeName`/`isolateComposite` (offscreen `<canvas>` 2-pass ter-cache agar multi-overlay tidak saling menghapus piksel via `destination-out`), serta `buildMultiOverlayShapes()` dengan urutan prioritas urgensi `rendah` → `urgent`.
  - `public/assets/js/siteplan/master.js`: Menambahkan `targetKerjaOverlayLayer` di atas `targetOverlayLayer`, API global (`setSiteplanTargetKerjaOverlays`, `syncSiteplanTargetKerjaOverlay`, `getSiteplanVisibleKavlingIds`, `focusSiteplanKavlingIds`), guard mutual-exclusion untuk `isTargetKerjaCanvasPickActive()`, serta one-shot deep-link `?target_kerja=<id>`.
  - `public/assets/js/siteplan/planning.js`: Guard `!isTargetKerjaCanvasPickActive()` pada `planningDeselect` & `dblclick`.
  - `tests/js/siteplan-target-overlay.test.js`: Tambahan test untuk resolver warna `config_shape`, offscreen composite isolation, dan `buildMultiOverlayShapes`.
- **Debugging / Temuan:** Tidak ada kendala; backward compatibility `Target Penjualan` (`targetOverlayLayer`) terjaga 100%.
- **Verifikasi:** `node --check` (4/4 file lulus), Jest `siteplan-target-overlay.test.js` **PASS (26/26 tests)**, `git diff --check` bersih.

### [2026-11-27 18:28] Fase D — UI Panel Target Kerja (List, Tab, Search, & Toggle Max 3 Kanvas) (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/siteplan/master.php`: Menambahkan tombol `#btn-open-target-kerja` + `#badge-target-kerja-aktif` (semua role), memuat CSS `siteplan-target-kerja.css`, partial `siteplan/target_kerja`, dan JS `siteplan/target-kerja.js` dengan `filemtime`.
  - `app/Views/siteplan/target_kerja.php`: Markup lengkap panel overlay `#target-kerja-panel` (header sticky non-auto-hide, view List, Form, & Detail).
  - `public/assets/css/siteplan-target-kerja.css`: CSS 100% scoped (`#filter-side.is-tk-panel-open`, `#target-kerja-panel`), aksen warna urgensi `--tk-urgensi-color` dari `config_shape`, `#2057a3`, `.dark-layout`, & mobile responsive.
  - `public/assets/js/siteplan/target-kerja.js`: Namespace `window.SIGAPP_TARGET_KERJA`, list card lengkap, tab `Aktif`/`Selesai`/`Batal`, search debounce, filter urgensi & sort, toggle kanvas maks 3 target aktif bersamaan (warning toast saat mencoba ke-4), zoom fokus, serta sinkron counter kavling visible.
- **Debugging / Temuan:** Tidak ada error; seluruh handler hooks (`registerHandlers`) siap dihubungkan pada Fase E.
- **Verifikasi:** `php -l` (`master.php`, `target_kerja.php` lulus), `node --check` (`target-kerja.js` lulus), `git diff --check` bersih.

### [2026-11-27 18:38] Fase E — Form Tambah/Edit, Canvas Pick, Detail, Komentar & Deep-Link (`sigapp-frontend`)
- **Perubahan:**
  - `public/assets/js/siteplan/target-kerja.js`: Implementasi penuh `openCreateForm`, `openEditForm`, Select2 kavling & tag user PIC, `startCanvasPickMode`/`stopCanvasPickMode` + Konva highlight (`tk-pick-selection-group` di layer `masked`), konfirmasi `Swal.fire` saat Close di Form dan saat Back bila dirty, `openDetail` + chip kavling klik-zoom, ubah status cepat (`Tandai Selesai`/`Batalkan`/`Aktifkan Kembali`) dengan modal catatan, thread komentar/balas + tag user notifikasi, serta `window.openTargetKerjaFromDeepLink()` untuk `?target_kerja={id}`.
  - `app/Views/siteplan/target_kerja.php` & `public/assets/css/siteplan-target-kerja.css`: Penyesuaian `maxlength="255"`, label tombol status cepat, serta styling ter-scope Select2, state aktif canvas-pick, detail, & thread komentar (light + `.dark-layout`).
- **Debugging / Temuan:** `kavling_ids` & `pic_user_ids` dikirim sebagai JSON string eksplisit (`"[]"` / `"[1,2]"`) agar konsisten untuk kasus 0 kavling (Tanpa Kavling) maupun >1 kavling.
- **Verifikasi:** `php -l` (`target_kerja.php` lulus), `node --check` (`target-kerja.js` lulus), `git diff --check` bersih.

---

## 4. Ringkasan File Final
- *(Diisi & diverifikasi sinkron dengan `git status --short` oleh `sigapp-docs` pada Fase F2)*
