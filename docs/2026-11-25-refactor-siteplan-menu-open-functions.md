# 2026-11-25 — Log Progres & Debugging: Refactor Menu Siteplan (`isi_data()` → `open_<departemen>()`) & Sinkronisasi `list-kavling.php`

- **Tanggal Mulai:** 2026-11-25
- **Modul Terkait:** `Siteplan` *(lintas `MKDT`, `Legal`, `Produksi`, `Keuangan`, `Pajak`, dan `list-kavling`)*
- **Mode Tugas:** `REFACTOR` / `BUGFIX`
- **Status Keseluruhan:** `COMPLETED` *(DONE — Lulus QA Independen & Sinkronisasi Docs)*

---

## 1. Tujuan & Keputusan yang Disetujui User
1. Menghapus fungsi `isi_data()` di `public/assets/js/siteplan/master.js` dan mengarahkan `onclick` menu siteplan langsung ke fungsi per departemen (`open_mkdt()`, `open_legal()`, `open_produksi()`, `open_keuangan()`, `open_pajak()`).
2. Memperbarui `keuangan_bayar_tagihan` → `open_keuangan()`, menambahkan menu khusus Pajak (`pajak_isi_ubah_data` → `open_pajak()`, `id_group = 10`) beserta mapping `Lihat Detail` & `Hapus Seleksi` untuk Legal (`5`) dan Pajak (`10`), serta menonaktifkan `others_isi_ubah_data` (`is_active = 0`).
3. Melakukan *upsert* idempoten pada `legal_modal` (`id_group = 5`) dengan `onclick = 'open_legal()'`, `extra_id = 'edit_kavling_batch'`, dan `extra_class = ''` (membersihkan typo `btn-prmary` pada DB lokal tanpa membuat duplikasi di produksi).
4. Mempertahankan kompatibilitas signature 3-argumen `open_keuangan(sh, role, id_kavling)` dan `open_pajak(sh, role, id_kavling)` sambil menambahkan fallback 0-argumen dari `editdtt[0]`.
5. Memperbaiki `open_produksi()` (isi `role = 7`), `open_mkdt()` (target `#modal_divisi4` tanpa ketergantungan `#pilih-divisi`), `save_pajak()` (ganti `isi_data()` ke `open_pajak()`), `save_legal()` (hapus dead call `isi_data()`), serta melengkapi `buildKavlingShape(row)` dan `runSiteplanMenuAction()` di `app/Views/kavling/list-kavling.php`.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi Work Doc, update `SiteplanMenuService`, buat & jalankan Migration DB | `Master Orchestrator` + `sigapp-engineer` | `DONE` | Migrasi `2026-11-25-000004` (Batch 52) & `SiteplanMenuService` lulus `php -l` & `php spark migrate`; 0 baris aktif pakai `isi_data()` |
| **Fase B** | Refactor `master.js` (hapus `isi_data()`) & perbaiki `open_mkdt`, `open_produksi`, `open_legal`, `open_pajak`, `open_keuangan` | `sigapp-frontend` | `DONE` | Ke-6 file JS diperbarui; `node --check`, `git grep`, & `git diff --check` bersih |
| **Fase C** | Sinkronisasi & pengamanan `app/Views/kavling/list-kavling.php` | `sigapp-frontend` | `DONE` | `buildKavlingShape`, `syncProjectContextFromRow`, `runSiteplanMenuAction`, & `openDepartmentModal` diperbarui; `php -l` & `git diff --check` lulus |
| **Fase D1** | Inspeksi QA Independen (`codegraph_explore` + Playwright E2E + `php spark`) | `sigapp-qa` | `DONE` | Sertifikat QA `PASS` (0 broken callers, 0 console errors MKDT/Legal/Keuangan di `/list-kavling` & `/siteplan`, `module:deadcode` 0, catatan login `alika` gagal di DB lokal) |
| **Fase D2** | Sinkronisasi `docs/modules/Siteplan/MODULE.md` & finalisasi Work Doc | `sigapp-docs` | `DONE` | `php spark module:sync Siteplan`, `MODULE.md` (`Key Functions`, `Deprecated & Legacy Shims`, `Change Log`), & Work Doc difinalisasi |

---

## 3. Log Progres & Debugging

### [2026-11-25 13:37] Fase 1 — Eksplorasi & Plan Disetujui (`sigapp-explorer`)
- **Temuan & Blast Radius:**
  - DB lokal saat ini: `mkdt_ubah_status_kavling` (`open_mkdt()`), `produksi_isi_ubah_data` (`open_produksi()`), dan `legal_modal` (`open_legal()`, `extra_class = btn-prmary`) sudah diubah manual oleh user, sedangkan `keuangan_bayar_tagihan` dan `others_isi_ubah_data` masih memakai `isi_data()`. Pajak (`id_group = 10`) belum memiliki entri menu tersendiri dan sebelumnya jatuh ke fallback `others_isi_ubah_data`.
  - Titik *break* yang ditemukan: `produksi.js:1021` (`role` tidak diisi → `#modal_divisiundefined`), `mkdt.js:2214` (Admin membaca `#pilih-divisi` yang tidak ada di `list-kavling.php`), `tagihan-bayar-modal.js:712` & `pajak.js:52` (crash jika dipanggil 0-argumen), `pajak.js:214` (`save_pajak` memanggil `isi_data()`), `legal.js:379` (dead guard `isi_data()`), dan `list-kavling.php:779` (`buildKavlingShape` belum menyertakan `status_mkdt`, `id_sales`, `id_serah_terima`, `is_serah_terima`, `id_gambar_kerja`).
- **Plan Artefak:** Disetujui user di `<Artifact Directory Path>/implementation_plan.md`.

### [2026-11-25 13:50] Fase A — Update `SiteplanMenuService` & Migration DB (`sigapp-engineer`)
- **Perubahan:**
  - `app/Services/Settings/SiteplanMenuService.php`: menambahkan group `10 => 'Pajak'` (`GROUP_LABELS`) dan `10 => 'pajak_menu'` (`GROUP_CONTAINER_IDS`).
  - `app/Database/Migrations/2026-11-25-000004_UpdateSiteplanMenuDirectOpenHandlers.php`: migrasi idempoten `up()` & `down()` yang mengubah `keuangan_bayar_tagihan` → `open_keuangan()`, memastikan `mkdt_ubah_status_kavling` → `open_mkdt()` dan `produksi_isi_ubah_data` → `open_produksi()`, melakukan upsert `legal_modal` (`id_group = 5`, `open_legal()`, `extra_id = 'edit_kavling_batch'`, membersihkan typo `btn-prmary`) dan `pajak_isi_ubah_data` (`id_group = 10`, `open_pajak()`), memetakan `others_lihat_detail` & `others_hapus_seleksi` ke group `5` dan `10`, serta menonaktifkan `others_isi_ubah_data` (`is_active = 0`).
- **Debugging / Temuan:** Tidak ada; migrasi idempoten berhasil berjalan di atas DB lokal yang sebagian itemnya sudah diubah manual sebelumnya.
- **Verifikasi:** `php -l` bersih pada kedua file PHP, `php spark migrate` sukses (Batch `52`), dan query tabel `siteplan_menu_items` memastikan 0 baris aktif masih menggunakan `isi_data()`.

### [2026-11-25 13:53] Fase B — Refactor `master.js` & Perbaikan JS Departemen (`sigapp-frontend`)
- **Perubahan:**
  - `public/assets/js/siteplan/master.js`: menghapus `isi_data()` dan cabang `targetOnclick === 'isi_data()'` pada `runSiteplanMenuActionFromCanvas()`.
  - `public/assets/js/siteplan/mkdt.js`: `open_mkdt()` kini memakai `const role = 4;` secara langsung (tidak membaca `#pilih-divisi`).
  - `public/assets/js/siteplan/produksi.js`: `open_produksi()` kini mengisi `const role = 7;` dan `open_fproduksi()` menggunakan fallback `role || 7`.
  - `public/assets/js/siteplan/legal.js`: `open_legal()` menetapkan `const role = 5;` dan `save_legal()` membersihkan dead call `isi_data()`.
  - `public/assets/js/siteplan/pajak.js`: `open_pajak(sh, role, id_kavling)` mendukung pemanggilan 0-argumen dari `editdtt[0]` serta 3-argumen legacy; `save_pajak()` mengganti `isi_data()` menjadi `open_pajak()`.
  - `public/assets/js/tagihan-bayar-modal.js`: `open_keuangan(sh, role, id_kavling)` mendukung pemanggilan 0-argumen dari `editdtt[0]` serta 3-argumen legacy dengan default `role = 3`.
- **Debugging / Temuan:** Tidak ada; seluruh pemanggil 3-argumen (`openSiteplanKeuanganFromUrgent`, `openSiteplanKeuanganFromNotification`, `cek_jatuh_tempo`) terkonfirmasi kompatibel.
- **Verifikasi:** `node --check` pada 6 file JS lulus, `git grep` bersih dari pemanggilan `isi_data()` di runtime utama, dan `git diff --check` bersih.

### [2026-11-25 13:58] Fase C — Sinkronisasi `app/Views/kavling/list-kavling.php` (`sigapp-frontend`)
- **Perubahan:**
  - `buildKavlingShape(row)`: melengkapi field `status_mkdt`, `id_sales`, `nama_proyek` (`data`) serta `id_serah_terima`, `is_serah_terima`, `id_gambar_kerja` (`data2`).
  - `syncProjectContextFromRow(row)`: menyinkronkan `window.dt_proyek = dt_proyek`.
  - `runSiteplanMenuAction(onclick, row, menuItem)`: menghapus cabang khusus `isi_data()` sehingga semua menu aksi mengeksekusi handler `open_<departemen>()` langsung via `new Function(onclick)` setelah `editdtt` dan `.id_kavling` terisi.
  - `openDepartmentModal()` & `window.openEdit()`: disinkronkan pengisian `.id_kavling` dan `syncProjectContextFromRow(row)` sebagai kompatibilitas.
- **Debugging / Temuan:** Memverifikasi seluruh helper global (`swal`, `loading`, `dt_proyek`, `activeProyekId`, `setLabelAlamat`, `setDatePicker`, dll.) tersedia dari layout global sehingga bebas `ReferenceError`.
- **Verifikasi:** `php -l app/Views/kavling/list-kavling.php` dan `git diff --check` lulus (exit 0).

### [2026-11-25 14:19] Fase D1 — Inspeksi QA Independen (`sigapp-qa`)
- **Perubahan:** Tidak ada (read-only + CLI + Playwright E2E).
- **Temuan & Verifikasi:**
  - Codegraph & grep audit: 0 broken callers.
  - CLI & DB: `php spark migrate:status` Batch `52` terpasang, `siteplan_menu_items` memiliki 0 baris aktif `isi_data()`, `php spark module:deadcode Siteplan` 0 kandidat, `php -l` bersih.
  - Playwright E2E (`/list-kavling` & `/siteplan`): MKDT (`citra`), Legal (`marlina`), dan Keuangan (`nisalis`) berhasil membuka modal masing-masing (`#modal_divisi4`, `#modal_flegal`, `#modal_divisi3`) baik dari dropdown/floating dock maupun `#modal-tambah-poskon` dengan **0 console errors**.
  - Catatan: Login Produksi (`alika`) ditolak form login lokal (`"Unable to log you in. Please check your password."`); jalur DB (`produksi_isi_ubah_data` → `open_produksi()`) dan kode `produksi.js` (`role = 7` → `#modal_divisi7`) terverifikasi bersih secara statis.
  - **Sertifikat QA:** `PASS`.

### [2026-11-25 14:21] Fase D2 / Fase 4 — Sinkronisasi Dokumentasi & Katalog Modul (`sigapp-docs`) — DONE
- **Perubahan:**
  - Menjalankan `php spark module:sync Siteplan` (sinkronisasi metadata & jumlah baris `public/assets/js/siteplan/master.js` `5114` baris; `Last Synced: 2026-11-25 14:19:54 @ 71e0f59`) serta `php spark module:sync Siteplan --check-only` (`[OK] Siteplan: MODULE.md ada`).
  - Memverifikasi `app/Libraries/ModuleManager/ModuleCatalog.php` (seluruh file JS/View/Service yang berubah sudah terdaftar pada modul masing-masing: `Siteplan`, `Settings`, `MKDT`, `Produksi`, `Legal`, `Keuangan`).
  - Memperbarui `docs/modules/Siteplan/MODULE.md` pada bagian `## Key Functions`, `## Deprecated & Legacy Shims`, dan `## Change Log` (`2026-11-25 [REFACTOR / BUGFIX]`).
  - Tidak mengubah `docs/MIGRATION_PROGRESS.md` (refactor surgical menu siteplan, bukan migrasi modul penuh baru) maupun `docs/modul-notifikasi.md` (tidak ada perubahan alur notifikasi).
- **Verifikasi:** Work doc difinalisasi (`Status Keseluruhan: COMPLETED`, seluruh fase `DONE`) dan disinkronkan dengan `git status --short`.

---

## 4. Ringkasan File Final
### File Lingkup Tugas Ini (Terverifikasi di `git status --short`)
- `?? app/Database/Migrations/2026-11-25-000004_UpdateSiteplanMenuDirectOpenHandlers.php`
- ` M app/Services/Settings/SiteplanMenuService.php`
- ` M app/Views/kavling/list-kavling.php`
- ` M public/assets/js/siteplan/master.js`
- ` M public/assets/js/siteplan/mkdt.js`
- ` M public/assets/js/siteplan/produksi.js`
- ` M public/assets/js/siteplan/legal.js`
- ` M public/assets/js/siteplan/pajak.js`
- ` M public/assets/js/tagihan-bayar-modal.js`
- ` M docs/modules/Siteplan/MODULE.md`
- `?? docs/2026-11-25-refactor-siteplan-menu-open-functions.md`

### Catatan `git status --short` Workspace
*(Perubahan paralel milik tugas lain — modul `Copilot` — yang juga berada di working tree saat audit dan **tidak disentuh** oleh pekerjaan ini):*
- ` M app/Controllers/Api/Copilot/SettingController.php`
- ` M app/Libraries/ModuleManager/ModuleCatalog.php`
- ` M app/Repositories/Copilot/SettingRepository.php`
- ` M app/Services/Copilot/CopilotOrchestrator.php`
- ` M app/Services/Copilot/TelegramService.php`
- ` M app/Views/copilot/index.php`
- ` M docs/modules/Copilot/MODULE.md`
- ` M public/assets/css/copilot.css`
- ` M public/assets/js/copilot.js`
- ` M tests/unit/Copilot/OrchestratorAndApiTest.php`
- ` M tests/unit/Copilot/TelegramIntegrationTest.php`
- `?? app/Services/Copilot/TelegramMarkdownFormatter.php`
- `?? docs/2026-11-25-copilot-soul-dan-format-rendering.md`
- `?? tests/unit/Copilot/TelegramMarkdownFormatterTest.php`
- `?? writable/modules/deadcode_Copilot.json`
