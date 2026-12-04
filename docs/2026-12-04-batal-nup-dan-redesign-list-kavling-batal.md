# 2026-12-04 — Log Progres & Debugging: Batal NUP & Redesign `list-kavling-batal.php`

- **Tanggal Mulai:** 2026-12-04
- **Modul Terkait:** `MKDT`, `Siteplan`
- **Mode Tugas:** `FEATURE` + `UI_REPORT`
- **Status Keseluruhan:** `COMPLETED`

## 1. Tujuan & Keputusan yang Disetujui User
1. NUP yang dibatalkan tetap memakai `status_mkdt = 'Batal'` & `is_batal = 1`; query `PosisiKonsumenRepository::getQueryBatal()` diubah ke `LEFT JOIN kavling/jalan/cluster/proyek` dan menandai baris NUP sebagai status **`NUP`** (+ `no_nup`) serta memperhitungkan `booking_fee` pada `sudah_bayar`.
2. Tambah menu/aksi `Batal NUP` pada `app/Views/siteplan/modal/nup-modals.php` (`nup.js`) dengan modal `#modal-batal-nup` (Keterangan Batal, Perlu Refund, Surat Batal opsional) yang memanggil `POST api/nup/cancel` (RBAC role `1, 3, 4`).
3. Redesign `app/Views/kavling/list-kavling-batal.php` menyamai `app/Views/kavling/list-kavling.php` dengan filter 1 baris (`poskon-tabs-bar`), dropdown cepat status (`Semua Status` / `NUP` / `Kavling`), `#modal-filter-lanjutan`, chips filter aktif, dan export Excel/PDF.

## 2. Pelacak Progres per Fase
| Fase | Lingkup | Agen | Status | Catatan |
|---|---|---|---|---|
| **Fase A** | Backend Batal NUP, Query Batal & Export | `sigapp-engineer` | `DONE` | `api/nup/cancel` + query/export batal NUP lulus unit test |
| **Fase B** | Frontend Modal Batal NUP & Redesign `list-kavling-batal.php` | `sigapp-frontend` | `DONE` | Modal `#modal-batal-nup` + redesign `.poskon-batal-page` filter 1 baris; perbaikan forwarding filter di `PosisiKonsumenController::exportPoskon()` (`21 tests, 196 assertions`) |
| **Fase C** | QA Independen (Playwright E2E + Codegraph + Spark) | `sigapp-qa` | `DONE` | Putaran 2 `PASS`: `api/nup/cancel`, `list-kavling/batal` status `NUP`, filter 1 baris, export PDF/XLSX, mobile 0 console error |
| **Fase D** | Sinkronisasi `MODULE.md` & Finalisasi Work Doc | `sigapp-docs` | `DONE` | Sinkronisasi modul MKDT/Siteplan & finalisasi work doc terhadap `git status --short` |

## 3. Log Progres & Debugging
### [2026-12-04 09:47] Fase A — Backend Batal NUP, Query Batal & Export (`sigapp-engineer`)
- **File:** `Routes.php`, `NupController.php`, `NupService.php`, `NupRepository.php`, `PosisiKonsumenRepository.php`, `PosisiKonsumenService.php`, `PrintService.php`, `pdf/poskon-batal.php`, `PosisiKonsumenFilterTest.php`.
- **Temuan/Debug:** `MkdtHistoryService::log()` menerima `int $idKavling`, sehingga untuk batal NUP dipakai `0` (`id_kavling = null` pada tabel `mkdt`). `getQueryBatal()` diubah ke `LEFT JOIN` agar baris NUP muncul dan `sudah_bayar` memasukkan `total_booking`/`booking_fee`.
- **Verifikasi:** `php -l` 0 error; `php spark routes` memuat `POST api/nup/cancel`; `phpunit` (`PosisiKonsumenFilterTest` & `MkdtOperationServicesTest`) lulus `20 tests, 194 assertions`.

### [2026-12-04 09:52] Fase B — Frontend Modal Batal NUP & Redesign `list-kavling-batal.php` (`sigapp-frontend`)
- **File:** `nup-modals.php`, `nup.js`, `siteplan-nup.css`, `list-kavling-batal.php`, `poskon-list-kavling.css`, `poskon-list-kavling-batal.js` (baru).
- **Temuan/Debug:** `PosisiKonsumenController::exportPoskon()` (L103–115) belum meneruskan filter `periode_booking`, `periode_batal`, `jenis_batal`, dan `status_refund` ke `PosisiKonsumenService::exportPoskon()`.
- **Verifikasi:** `php -l` 0 error; `node --check` 0 error; `git diff --check` bersih untuk ke-6 file frontend.

### [2026-12-04 10:12] Fase C — QA Independen (`sigapp-qa`) — `FAIL` (Fase 3B Backend)
- **Temuan/RCA:** `POST api/nup/cancel` (200 OK) & layout filter 1 baris PASS, namun `POST list-kavling/batal/ambil` & `export/poskon/pdf/batal` error 500 di MySQL 8 strict mode: `Incorrect DATETIME value: ''` akibat `COALESCE(NULLIF(mkdt.mkdt_batal_tgl, ''), NULLIF(mkdt.keuangan_batal_tgl, ''))` di `PosisiKonsumenRepository.php` L158 & L636.
- **Tindakan:** Delegasikan perbaikan surgical ke `sigapp-engineer` (Fase 3B) lalu QA ulang.

### [2026-12-04 10:14] Fase 3B — Fix MySQL 8 Strict DATETIME (`sigapp-engineer`)
- **File:** `app/Repositories/Mkdt/PosisiKonsumenRepository.php`, `tests/unit/PosisiKonsumenFilterTest.php`.
- **Perbaikan:** Mengganti `NULLIF(mkdt.mkdt_batal_tgl, '')` / `keuangan_batal_tgl` di L158 & L636 dengan `CASE WHEN ... IS NOT NULL AND ... > '1970-01-01'` dan `$this->db->escape(...)`.
- **Verifikasi:** `php -l` 0 error; `phpunit` (`PosisiKonsumenFilterTest` & `MkdtOperationServicesTest`) lulus `21 tests, 200 assertions`.

### [2026-12-04 10:16] Fase C — QA Independen Putaran 2 (`sigapp-qa`) — `PASS`
- **Hasil:** Playwright E2E (`NUP-QA-TEST` batal -> tampil di `list-kavling/batal` berstatus `NUP` + `Sudah Bayar: 1,500,000`), filter 1 baris (`#filter_jenis_batal`), `#modal-filter-lanjutan`, export PDF/XLSX, mobile 390x844 (0 console error), codegraph (0 broken callers), `php spark routes`, & PHPUnit (`21 tests, 200 assertions`) semua `PASS`.

### [2026-12-04 10:17] Fase 4 / D — Sinkronisasi Dokumentasi & Finalisasi Work Doc (`sigapp-docs`)
- **Aksi:** Menjalankan `php spark module:sync MKDT` dan `php spark module:sync Siteplan`, memperbarui `docs/modules/MKDT/MODULE.md` dengan riwayat perubahan fitur pembatalan NUP dan redesign `list-kavling-batal.php`, serta menyelaraskan ringkasan file final 100% dengan `git status --short`.

## 4. Ringkasan File Final
Berdasarkan `git status --short`:
- **Modified (Backend & Core):**
  - `app/Config/Routes.php`
  - `app/Controllers/Api/Mkdt/NupController.php`
  - `app/Controllers/Api/Mkdt/PosisiKonsumenController.php`
  - `app/Repositories/Mkdt/NupRepository.php`
  - `app/Repositories/Mkdt/PosisiKonsumenRepository.php`
  - `app/Repositories/Sales/CalonKonsumenRepository.php`
  - `app/Repositories/Siteplan/SiteplanRepository.php`
  - `app/Services/Keuangan/PrintService.php`
  - `app/Services/Mkdt/NupService.php`
  - `app/Services/Mkdt/PosisiKonsumenService.php`
  - `app/Services/Sales/CalonKonsumenService.php`
  - `app/Services/Siteplan/SiteplanDetailService.php`
- **Modified (Frontend Views & Assets):**
  - `app/Views/kavling/list-kavling-batal.php`
  - `app/Views/kavling/list-kavling.php`
  - `app/Views/laporan/cash-in.php`
  - `app/Views/pdf/poskon-batal.php`
  - `app/Views/siteplan/master.php`
  - `app/Views/siteplan/modal/nup-modals.php`
  - `app/Views/siteplan/partials/modal_detail.php`
  - `app/Views/siteplan/partials/modal_detail_styles.php`
  - `app/Views/template/header.php`
  - `public/assets/css/poskon-list-kavling.css`
  - `public/assets/css/style.css`
  - `public/assets/js/scripts.js`
  - `public/assets/js/siteplan-detail-modal.js`
  - `public/assets/js/siteplan/nup.js`
- **Modified (Documentation):**
  - `docs/modules/MKDT/MODULE.md`
  - `docs/modules/Siteplan/MODULE.md`
- **Tests & New Files:**
  - `tests/unit/PosisiKonsumenFilterTest.php`
  - `app/Database/Migrations/2026-12-03-000004_ExtendPhoneColumnsLength.php`
  - `docs/2026-12-03-redesign-modal-detail.md`
  - `docs/2026-12-03-redesign-nup-rck-modals.md`
  - `docs/2026-12-04-batal-nup-dan-redesign-list-kavling-batal.md`
  - `public/assets/css/siteplan-nup.css`
  - `public/assets/js/phone-helper.js`
  - `public/assets/js/poskon-list-kavling-batal.js`
