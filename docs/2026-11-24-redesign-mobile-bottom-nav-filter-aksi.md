# 2026-11-24 — Log Progres & Debugging: Redesign Mobile Bottom Nav Bar, Filter Drawer Kanan, & Action Popover

- **Tanggal Mulai:** 2026-11-24
- **Modul Terkait:** `Siteplan` & Global Layout (`template/footer`, `style.css`, `scripts.js`, `kavling/list-kavling`)
- **Mode Tugas:** `UI_REPORT`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen & Sinkronisasi Docs`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. Mobile bottom nav bar (`#sigapp-mobile-bottom-nav`) diubah menjadi 5 tombol global di viewport mobile (`max-width: 767.98px`): **Menu**, **Siteplan** (`base_url('siteplan')`), **Permohonan** (`site_url('permohonan')`), **Filter**, dan **Aksi**.
2. Pada halaman non-Siteplan/non-List-Kavling yang tidak mendaftarkan filter/aksi, ke-5 tombol tetap tampil dengan tombol `Filter` & `Aksi` dalam status `disabled` (redup/nonaktif) demi konsistensi posisi.
3. Modal filter (`#sigapp-mobile-filter-sheet`) di-redesign menjadi slide-in drawer dari **samping kanan** dengan lebar **60–70% layar** (`clamp(240px, 68vw, 420px)`), tidak full screen, dan Select2 dropdown aman di atas drawer.
4. Menu aksi (`#sigapp-mobile-action-sheet`) di-redesign menjadi floating popover card di atas bottom nav bar (sesuai gambar referensi): bagian atas berisi `Export`, `Request Kavling + badge`, `Daftar NUP + badge` (tanpa duplikasi ID badge), dipisah garis, diikuti `#menu_here` (mis. `AKSI MKDT` dan tombol aksi sesuai role). `Input NUP` tetap tersedia di `#filter-side` desktop dan di dalam modal Daftar NUP.
5. Halaman `kavling/list-kavling` disinkronkan: tombol `Filter` bottom nav membuka `#modal-filter-lanjutan` (dengan lebar mobile `68vw`), dan tombol `Aksi` menampilkan `Tambah`, `Excel`, `PDF`.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi Work Doc + Global Bottom Nav (5 Tombol), Right-Slide Filter Drawer (60–70%), & Action Popover Shell | `Orchestrator` + `sigapp-frontend` | `DONE` | Selesai (`php -l`, `node --check`, `git diff --check` lolos) |
| **Fase B** | Integrasi Siteplan Action Popover & Kompatibilitas `list-kavling` | `sigapp-frontend` | `DONE` | Selesai (`php -l`, `node --check`, `git diff --check` lolos) |
| **Fase C1** | Inspeksi QA Independen (Codegraph, Playwright Mobile/Desktop, `sigapp-ui-acuan`) | `sigapp-qa` | `DONE` | Sertifikat QA `PASS` (0 broken callers, 0 console errors pada Siteplan & List Kavling, drawer 68% layar) |
| **Fase C2** | Sinkronisasi `MODULE.md` & Finalisasi Work Doc | `sigapp-docs` | `DONE` | `php spark module:sync Siteplan` selesai, `MODULE.md` & Work Doc difinalisasi (`COMPLETED`) |

---

## 3. Log Progres & Debugging

### [2026-11-24 20:27] Fase 1 — Eksplorasi & Plan Disetujui (`sigapp-explorer`)
- **Temuan & Blast Radius:** Pemetaan via `codegraph_explore` dan penelusuran view menemukan 2 caller `SIGAPPMobileBottomNav.register()` (`public/assets/js/siteplan/master.js` dan `app/Views/kavling/list-kavling.php`). Tombol `#btn-open-request-kavling` (`#badge-request-kavling-pending`), `Daftar NUP` (`.badge-nup-count`), dan `#btn-export-siteplan` berada di dalam `#filter-side` sehingga perlu diisolasi saat mobile agar tidak muncul di Filter Drawer dan tidak menduplikasi ID badge.
- **Keputusan Plan:** Implementation Plan di `implementation_plan.md` disetujui oleh User pada 2026-11-27.

### [2026-11-27 16:23] Fase A — Global Mobile Bottom Nav, Right-Slide Filter Drawer, & Action Popover Shell (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/template/footer.php`: Mengubah `#sigapp-mobile-bottom-nav` menjadi 5 item (`Menu`, `Siteplan`, `Permohonan`, `Filter`, `Aksi`), menghapus handle pada `#sigapp-mobile-filter-sheet`, dan menjadikan `#sigapp-mobile-action-sheet` sebagai popover container tanpa header/handle.
  - `public/assets/css/style.css`: Mengatur grid 5 kolom bottom nav, `.is-disabled` & `.is-route-active`, right-slide filter drawer `clamp(240px, 68vw, 420px)` (`max-width: 70vw`), z-index Select2 `1060`, serta floating action popover di atas bottom nav (termasuk `.dark-layout`).
  - `public/assets/js/scripts.js`: Mengaktifkan bottom nav global di semua halaman mobile, active route `/siteplan` & `/permohonan`, dukungan `filter.onClick`, array `state.movedSources`, serta dukungan `{ type: 'dom' }` & `{ type: 'divider' }` di `actions`.
- **Debugging / Temuan:** Tidak ada kendala.
- **Verifikasi:** `php -l app/Views/template/footer.php` bersih, `node --check public/assets/js/scripts.js` lolos, `git diff --check` bersih.

### [2026-11-27 16:31] Fase B — Integrasi Siteplan Action Popover & Kompatibilitas `list-kavling` (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/siteplan/master.php`: Menambahkan wrapper `.siteplan-filter-top-actions`, `.siteplan-filter-export-divider`, `.siteplan-filter-export-wrap`, `#btn-open-daftar-nup`, dan ikon download di `#btn-export-siteplan`.
  - `public/assets/js/siteplan/master.js`: Memperbarui `registerSiteplanMobileBottomNav()` untuk menyambungkan `#btn-export-siteplan`, `#btn-open-request-kavling`, `#btn-open-daftar-nup`, divider, dan `#menu_here` ke Action Popover.
  - `app/Views/kavling/list-kavling.php`: Memperbarui `registerPoskonMobileBottomNav()` agar tombol `Filter` membuka `#modal-filter-lanjutan` dan `actions` berisi `Tambah`, `Excel`, `PDF`.
  - `public/assets/css/style.css`: Menyembunyikan top actions & export di `#sigapp-mobile-filter-sheet`, menata flat action rows + badge pill + tombol `#menu_here` + `.dark-layout` di `#sigapp-mobile-action-sheet`, serta mengatur lebar `#modal-filter-lanjutan .modal-dialog` mobile `clamp(240px, 68vw, 420px)`.
- **Debugging / Temuan:** Selector `.float > .d-none` pada `#menu_here` disesuaikan menjadi `.float > .d-none:not(.menu-group-label)` agar `.menu-group-label` tetap tampil di mobile Action Popover.
- **Verifikasi:** `php -l` (`master.php`, `list-kavling.php`), `node --check public/assets/js/siteplan/master.js`, dan `git diff --check` bersih.

### [2026-11-27 16:52] Fase C1 — Inspeksi QA Independen (`sigapp-qa`)
- **Sertifikat QA:** `PASS` (MKDT `citra` di `http://localhost/sigapp.dev`).
- **Codegraph & Callers:** `0` broken callers pada `SIGAPPMobileBottomNav`, `registerMobileBottomNav`, `registerSiteplanMobileBottomNav`, dan `registerPoskonMobileBottomNav`.
- **Playwright E2E Mobile (`390x844`) & Desktop (`1440x900`):**
  - `siteplan/view` (mobile): 5 tombol bottom nav (`Menu`, `Siteplan` `.is-route-active`, `Permohonan`, `Filter`, `Aksi`) aktif; `Menu` toggle sidebar; `Filter` membuka drawer kanan selebar `265.19px` (`68%` dari `390px`) tanpa handle dan tanpa tombol export/request/NUP, dengan Select2 terbuka di `z-index: 1060`; `Aksi` membuka floating popover di atas bottom nav berisi `#btn-export-siteplan`, `#btn-open-request-kavling` (badge `3`), `#btn-open-daftar-nup`, divider, dan `#menu_here` (10 tombol MKDT + `.menu-group-label`).
  - `/permohonan` (mobile): shortcut bekerja, `Permohonan` `.is-route-active`, `Filter` & `Aksi` `.is-disabled`. *(Catatan non-blocking pre-existing: 403 `api/keuangan/cashout-subkon/meta?id_proyek=13` untuk role MKDT di halaman `/permohonan`, bukan 404/500 dan tidak terkait bottom nav).*
  - `list-kavling` (mobile): `Filter` membuka `#modal-filter-lanjutan` selebar `265.19px` (`68%`), `Aksi` berisi `Tambah`, `Excel`, `PDF`, 0 console errors.
  - `siteplan/view` (desktop `1440x900`): bottom nav tersembunyi, `#filter-side` kembali normal, 0 console errors.
- **Kepatuhan `sigapp-ui-acuan`:** Lulus (Tier 1 scoped CSS `#sigapp-mobile-*`, `#2057a3`, `.dark-layout`, `filemtime()`).

### [2026-11-27 17:59] Fase C2 — Sinkronisasi Dokumentasi Modul & Finalisasi Work Doc (`sigapp-docs`) — DONE
- **Sinkronisasi `MODULE.md`:** Menjalankan `php spark module:sync Siteplan` (`Last Synced: 2026-11-27 17:59:22` @ `2dbf808`), lalu memperbarui `docs/modules/Siteplan/MODULE.md` pada bagian `## Key Functions` (`SIGAPPMobileBottomNav`, `registerSiteplanMobileBottomNav()`, `registerPoskonMobileBottomNav()`, view & CSS mobile bottom nav/drawer/popover), `## Deprecated & Legacy Shims` (penghapusan `runBack()` & opsi `showBack`), dan `## Change Log` (`2026-11-27` [`UI_REPORT`]).
- **Dokumen Terjaga (Tidak Diubah):** `docs/MIGRATION_PROGRESS.md` dan `docs/modul-notifikasi.md` tidak diubah karena mode tugas adalah `UI_REPORT` tanpa perubahan notifikasi.
- **Finalisasi Work Doc:** Mengubah `Status Keseluruhan` menjadi `COMPLETED`, menandai seluruh baris tabel fase `DONE`, dan menyinkronkan `## 4. Ringkasan File Final` dengan `git status --short` (mencatat bahwa `app/Views/siteplan/master.php` & `public/assets/js/siteplan/master.js` sudah ikut ter-commit di `2dbf808`).

---

## 4. Ringkasan File Final
### A. Status Working Tree Saat Ini (`git status --short`)
- `M app/Views/kavling/list-kavling.php` — Pembaruan `registerPoskonMobileBottomNav()` (`filter.onClick` -> `#modal-filter-lanjutan`, `actions` -> `Tambah`, `Excel`, `PDF`, tanpa `showBack`).
- `M app/Views/template/footer.php` — `#sigapp-mobile-bottom-nav` 5 tombol global, `#sigapp-mobile-filter-sheet` tanpa handle, `#sigapp-mobile-action-sheet` popover container.
- `M docs/modules/Siteplan/MODULE.md` — Disinkronkan via `php spark module:sync Siteplan` dan dilengkapi catatan `Key Functions`, `Deprecated & Legacy Shims`, dan `Change Log`.
- `M public/assets/css/style.css` — Grid 5 kolom bottom nav, `.is-disabled`/`.is-route-active`, right-slide filter drawer (`clamp(240px, 68vw, 420px)`), Select2 `z-index: 1060`, floating action popover + `.dark-layout`, dan `#modal-filter-lanjutan` mobile `68vw`.
- `M public/assets/js/scripts.js` — `SIGAPPMobileBottomNav` aktif global di mobile, deteksi rute aktif (`/siteplan`, `/permohonan`), `filter.onClick`, `state.movedSources`, `{ type: 'dom' }` & `{ type: 'divider' }`, auto-close popover, serta penghapusan `runBack()`.
- `?? docs/2026-11-24-redesign-mobile-bottom-nav-filter-aksi.md` — Work doc & log progres tugas (final `COMPLETED`).

### B. File Tugas Ini yang Sudah Ter-commit Sebelumnya (`2dbf808`)
- `app/Views/siteplan/master.php` — Wrapper `.siteplan-filter-top-actions`, `.siteplan-filter-export-divider`, `.siteplan-filter-export-wrap`, `#btn-open-daftar-nup`, dan ikon download pada `#btn-export-siteplan`.
- `public/assets/js/siteplan/master.js` — Pembaruan `registerSiteplanMobileBottomNav()` untuk Filter Drawer + Action Popover (tanpa `showBack`).
