# 2026-12-03 — Log Progres & Debugging: Redesign Modal NUP, Modal Request Calon Konsumen & Global Phone Helper

- **Tanggal Mulai:** 2026-12-03
- **Modul Terkait:** `Siteplan`, `MKDT`, `CalonKonsumen`
- **Mode Tugas:** `UI_REPORT`
- **Status Keseluruhan:** `COMPLETED` (DONE — Lulus QA Independen & Sinkronisasi Docs)

## 1. Tujuan & Keputusan yang Disetujui User
1. Global Phone Helper (`public/assets/js/phone-helper.js`, dimuat di `app/Views/template/header.php` + CSS di `public/assets/css/style.css`) untuk memecah nomor berdelimiter `/`, menormalisasi `0`/`+62` → `62`, serta menyediakan aksi Copy & WhatsApp.
2. Memperpanjang `calon_konsumen.kontak` → `VARCHAR(255)` dan memastikan `konsumen.hp_konsumen` minimal `VARCHAR(255)` via migration tanpa pemotongan di UI.
3. Redesign 4 modal NUP (`#modal-daftar-nup`, `#modal-form-nup`, `#modal-tarik-nup`, `#modal-pilih-kavling-nup`) dengan header putih senada, tabel List NUP 8 kolom (sinkron dengan `#table-tab-daftar-nup` di `list-kavling.php`), tombol `"NUP"` di `siteplan/master.php`, serta tombol `"Edit"`.
4. Redesign `#modal-request-calon-konsumen`: perbaiki posisi tengah layar (`modal-dialog-centered` + `margin: 1rem auto;`), 6 kolom (gabung Kontak ke Konsumen, gabung Target Tujuan ke Minat Kavling, Catatan Request + klik keterangan terakhir catatan sales → sub-modal `#modal-rck-catatan-history`).

## 2. Pelacak Progres per Fase
| Fase | Lingkup | Agen | Status | Catatan |
|---|---|---|---|---|
| **Fase A** | Migration panjang HP/kontak & field `nama_kavling_tujuan` | `sigapp-engineer` | `DONE` | Migration & API field additive terverifikasi |
| **Fase B** | Global phone helper & tombol `"NUP"` di `master.php` | `sigapp-frontend` | `DONE` | `SIGAPP_PHONE` + tombol NUP terverifikasi |
| **Fase C** | Redesign modal NUP, RCK, CSS ter-scope, `list-kavling.php`, `nup.js` | `sigapp-frontend` | `DONE` | Header putih, 8/6 kolom, centering & sub-modal riwayat terpasang |
| **Fase D** | QA (`D1`) & Docs (`D2`) | `sigapp-qa` + `sigapp-docs` | `DONE` | Lulus QA PASS & Dokumen tersinkronisasi |

## 3. Log Progres & Debugging
### [2026-12-03 22:35] Fase A — Migration Panjang HP/Kontak & Field `nama_kavling_tujuan` (`sigapp-engineer`)
- **File:** `app/Database/Migrations/2026-12-03-000004_ExtendPhoneColumnsLength.php`, `app/Repositories/Sales/CalonKonsumenRepository.php`, `app/Services/Sales/CalonKonsumenService.php`.
- **Verifikasi:** `php -l` 0 error; `php spark migrate` sukses; `SHOW COLUMNS` mengonfirmasi `calon_konsumen.kontak` dan `konsumen.hp_konsumen` bertipe `varchar(255) NULL`.

### [2026-12-03 22:38] Fase B — Global Phone Helper & Tombol NUP (`sigapp-frontend`)
- **File:** `public/assets/js/phone-helper.js` (baru), `app/Views/template/header.php`, `public/assets/css/style.css`, `app/Views/siteplan/master.php`.
- **Verifikasi:** `php -l`, `node --check`, uji Node `SIGAPP_PHONE.parsePhones`, dan `git diff --check` lulus semua.

### [2026-12-03 22:43] Fase C — Redesign Modal NUP, Modal RCK & Sinkronisasi `list-kavling` (`sigapp-frontend`)
- **File:** `public/assets/css/siteplan-nup.css` (baru), `app/Views/siteplan/modal/nup-modals.php`, `app/Views/kavling/list-kavling.php`, `public/assets/js/siteplan/nup.js`.
- **Verifikasi:** `php -l` (2 view), `node --check nup.js`, dan `git diff --check` lulus semua tanpa error.

### [2026-12-03 22:51] Fase D1 — QA Independen (`sigapp-qa`) — `FAIL`
- **Temuan/RCA:** Semua skenario UI/E2E lulus, namun `phone-helper.js` memakai `<i class="fab fa-whatsapp"></i>` yang memicu 404 pada `vendors/css/webfonts/fa-brands-400.*` (font brands tidak tersedia di folder tersebut).
- **Tindak Lanjut (Fase 3B):** Delegasi ke `sigapp-frontend` untuk mengganti ikon WA ke inline SVG di `public/assets/js/phone-helper.js`.

### [2026-12-03 22:52] Fase 3B — Remediasi Ikon WA (`sigapp-frontend`)
- **File:** `public/assets/js/phone-helper.js`, `public/assets/css/style.css`.
- **Verifikasi:** `node --check phone-helper.js` dan `git diff --check` lulus; ikon WA kini inline `<svg>` bebas `fa-brands`.

### [2026-12-03 22:54] Fase D1 — QA Ulang (`sigapp-qa`) — `PASS`
- **Verifikasi:** Playwright E2E di `/siteplan/view` (Proyek 13) dan `/list-kavling` (`#list_nup`) lulus penuh (tombol `"NUP"`, header putih, 8/6 kolom, centering modal, Copy/WA inline SVG, sub-modal riwayat catatan sales), `0` console error, `0` broken callers, `php spark routes` exit 0.

### [2026-12-03 22:54] Fase D2 — Perekaman Perubahan, Sinkronisasi Modul & Finalisasi Work Doc (`sigapp-docs`) — `DONE`
- **Tindakan:** Menjalankan `php spark module:sync Siteplan` & `MKDT`, memperbarui `docs/modules/Siteplan/MODULE.md` dan `docs/modules/MKDT/MODULE.md` (menambahkan Change Log UI_REPORT), serta memfinalisasi work doc `docs/2026-12-03-redesign-nup-rck-modals.md`.
- **Verifikasi:** Sinkron dengan `git status --short`.

## 4. Ringkasan File Final
```text
 M app/Config/Routes.php
 M app/Repositories/Sales/CalonKonsumenRepository.php
 M app/Repositories/Siteplan/SiteplanRepository.php
 M app/Services/Sales/CalonKonsumenService.php
 M app/Services/Siteplan/SiteplanDetailService.php
 M app/Views/kavling/list-kavling.php
 M app/Views/laporan/cash-in.php
 M app/Views/siteplan/master.php
 M app/Views/siteplan/modal/nup-modals.php
 M app/Views/siteplan/partials/modal_detail.php
 M app/Views/siteplan/partials/modal_detail_styles.php
 M app/Views/template/header.php
 M docs/modules/MKDT/MODULE.md
 M docs/modules/Siteplan/MODULE.md
 M public/assets/css/style.css
 M public/assets/js/scripts.js
 M public/assets/js/siteplan-detail-modal.js
 M public/assets/js/siteplan/nup.js
?? app/Database/Migrations/2026-12-03-000004_ExtendPhoneColumnsLength.php
?? docs/2026-12-03-redesign-modal-detail.md
?? docs/2026-12-03-redesign-nup-rck-modals.md
?? public/assets/css/siteplan-nup.css
?? public/assets/js/phone-helper.js
```
