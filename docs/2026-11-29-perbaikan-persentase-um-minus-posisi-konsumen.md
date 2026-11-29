# 2026-11-29 — Log Progres & Debugging: Perbaikan Persentase UM <= 0 & Surplus UM Minus Posisi Konsumen

- **Tanggal Mulai:** 2026-11-29
- **Modul Terkait:** `MKDT` (`PosisiKonsumen`) & `Keuangan` (`PrintService`)
- **Mode Tugas:** `BUGFIX`
- **Status Keseluruhan:** `COMPLETED` (DONE — Lulus QA Independen & Sinkronisasi Docs)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. Ketika `UM <= 0` (`harga_uang_muka - harga_diskon_uang_muka - harga_sbum <= 0`) dan belum ada pembayaran yang masuk ke pos `Uang Muka` (`total_um <= 0`), persentase kolom **UM** di Posisi Konsumen otomatis **`100%`**. Jika `total_um > 0` pada `UM <= 0`, tetap berstatus **`Perlu Rekonsiliasi`**.
2. Surplus dari UM minus (`um_surplus = max(0, -um_raw)`) dialokasikan secara dinamis untuk menutup shortfall kolom **B. Adm** dan **Biaya-biaya** (`gap-first` pada pos yang sudah dibayar `paid > 0`, urutan `adm` lalu `bb`; dan jika total shortfall seluruh komponen `<= um_surplus`, seluruh komponen otomatis `100%` meski `paid = 0`).
3. Nilai `targets()['total']` pada `MkdtFinancialBreakdownService` dan target kontrak **Tunai** (`is_kpr = 0`) menggunakan nilai net (`max(0, um_raw + adm + bb)`), sementara `targets()['um']` tetap non-negatif (`>= 0`) dan `progress(0, 0)` tetap `0%` untuk menjaga kontrak unit test eksisting.
4. Seluruh output Posisi Konsumen disinkronkan melalui helper terpusat `MkdtFinancialBreakdownService::posisiKonsumenProgress()`: DataTables HTML (`PosisiKonsumenService::getDataTable`), API JSON (`PosisiKonsumenService::getRawDataTables`), Export XLSX (`PrintService::exportPoskonXlsx`), dan Export PDF (`app/Views/pdf/poskon.php`).

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi work doc, implementasi `MkdtFinancialBreakdownService` (`targets`, `umProgress`, `posisiKonsumenProgress`) & unit tests | `Master Orchestrator` + `sigapp-engineer` | `DONE` | `php -l` lulus; PHPUnit `MkdtFinancialBreakdownServiceTest` (15/15) & `MkdtFinancialPaymentValidationTest` (5/5) PASS |
| **Fase B** | Integrasi `um_raw` & `posisiKonsumenProgress()` di `PosisiKonsumenRepository`, `PosisiKonsumenService`, `PrintService` | `sigapp-engineer` | `DONE` | `php -l` lulus (3 file); `PosisiKonsumenFilterTest` (8/8) & `MkdtFinancialBreakdownServiceTest` (15/15) PASS |
| **Fase C** | Penyesuaian `app/Views/pdf/poskon.php` memakai `posisiKonsumenProgress()` | `sigapp-frontend` | `DONE` | `php -l app/Views/pdf/poskon.php` & `git diff --check` bersih |
| **Fase D** | QA Independen (`D1`: `sigapp-qa`) & Sinkronisasi Docs (`D2`: `sigapp-docs`) | `sigapp-qa` + `sigapp-docs` | `DONE` | Fase D1-R QA `PASS` (31 tests / 149 assertions, Playwright E2E + 4 export OK); Fase D2 Sinkronisasi Modul MKDT & Keuangan (`module:sync`) & finalisasi work doc selesai |

---

## 3. Log Progres & Debugging

### [2026-11-29 21:38] Fase 1 — Eksplorasi & Plan Disetujui (`sigapp-explorer` + `Master Orchestrator`)
- **Temuan & Blast Radius:**
  - `PosisiKonsumenRepository::getBaseQuery()` (L51) & `getQueryBatal()` (L139) melakukan `GREATEST(..., 0) as um`, menghilangkan informasi UM minus (`um_raw`).
  - `PosisiKonsumenService`, `PrintService::exportPoskonXlsx()`, dan `app/Views/pdf/poskon.php` memanggil `MkdtFinancialBreakdownService::progress()` per pos tanpa aturan `UM <= 0 => 100%` maupun realokasi surplus UM minus ke `ADM`/`BB`.
  - `MkdtFinancialBreakdownService::targets()` (L37-58) meng-clamp `$um` lalu menjumlahkan `'total'`, sehingga berkonflik dengan `mkdt.js::hitung_total()` pada kontrak non-All-In dengan UM minus.
  - `bugfix_plan.md` telah direview dan disetujui oleh User.

### [2026-11-29 21:41] Fase A — Logika Inti `MkdtFinancialBreakdownService` & Unit Tests (`sigapp-engineer`)
- **Perubahan:**
  - `app/Services/Mkdt/MkdtFinancialBreakdownService.php`: Memperbarui `targets()` (`um_raw`, `um_surplus`, `total` net tanpa menghilangkan `um >= 0`), menambahkan `umProgress(float $rawUm, float $paidUm)` (`<= 0` & `paid <= 0` → `100%`, `paid > 0` → `reconcile`), dan `posisiKonsumenProgress(array|object $row)` untuk konsistensi KPR (`ADM`/`BB` menerima alokasi dinamis surplus UM minus pada pos yang sudah dibayar) & Tunai (`netTarget`).
  - `tests/unit/MkdtFinancialBreakdownServiceTest.php`: Menambahkan unit test skenario `UM <= 0`, `targets()['total']`, `validateContractAndSchedule()`, dan seluruh skenario `posisiKonsumenProgress()`.
- **Debugging / Temuan:** Tidak ada; kontrak test eksisting (`testUmNeverBecomesNegative` dan `testZeroTargetAndZeroPaymentIsZeroPercent`) tetap terjaga.
- **Verifikasi:** `php -l` bersih; `vendor/bin/phpunit tests/unit/MkdtFinancialBreakdownServiceTest.php` (`15 tests, 51 assertions` PASS) dan `tests/database/MkdtFinancialPaymentValidationTest.php` (`5 tests, 8 assertions` PASS).

### [2026-11-29 21:44] Fase B — Integrasi Repository, `PosisiKonsumenService`, & `PrintService` (`sigapp-engineer`)
- **Perubahan:**
  - `app/Repositories/Mkdt/PosisiKonsumenRepository.php`: Menambahkan seleksi `um_raw` (tanpa clamp) pada `getBaseQuery()` dan `getQueryBatal()`, mempertahankan `um`.
  - `app/Services/Mkdt/PosisiKonsumenService.php`: Menambahkan `renderProgressArray()`, menyelaraskan `getRawDataTables()` & `getDataTable()` dengan `posisiKonsumenProgress()`, serta memperbarui `total_tagihan` & `sisa_tagihan` pada `getDataTablesBatal()` / `getRawDataTablesBatal()` memakai basis net `max(0, um_raw + adm + bb)`.
  - `app/Services/Keuangan/PrintService.php`: Menyelaraskan `exportPoskonXlsx()` dengan `posisiKonsumenProgress()` dan `exportBatalPoskonXlsx()` dengan basis net `max(0, um_raw + adm + bb)`.
- **Debugging / Temuan:** Tidak ada.
- **Verifikasi:** `php -l` bersih pada seluruh file yang diubah; `vendor/bin/phpunit tests/unit/PosisiKonsumenFilterTest.php` (`8 tests, 48 assertions` PASS) dan `tests/unit/MkdtFinancialBreakdownServiceTest.php` (`15 tests, 51 assertions` PASS).

### [2026-11-29 21:46] Fase C — Penyesuaian Template PDF `poskon.php` (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/pdf/poskon.php` (L127-L142): Mengganti kalkulasi manual persentase TUNAI/UM/ADM/BB dengan `$prog = $financialProgress->posisiKonsumenProgress($row);`.
- **Debugging / Temuan:** Tidak ada.
- **Verifikasi:** `php -l app/Views/pdf/poskon.php` lulus; `git diff --check -- app/Views/pdf/poskon.php` bersih.

### [2026-11-29 21:53] Fase D1 — Inspeksi QA Independen (`sigapp-qa`) — STATUS: FAIL
- **PHPUnit & Codegraph:** Semua unit test lulus (`MkdtFinancialBreakdownServiceTest` 15/15, `MkdtFinancialPaymentValidationTest` 5/5, `PosisiKonsumenFilterTest` 8/8), 0 broken PHP callers. API `/api/mkdt/posisi-konsumen/datatable?format=raw` terverifikasi akurat pada data `um_raw < 0` (`id_mkdt: 400`, `id_mkdt: 375`).
- **Temuan Kegagalan (Playwright E2E — Akun MKDT `citra`):**
  1. **Bug #1 (Backend — Pergeseran Kolom DataTables `#data_tables`):** `PosisiKonsumenRepository::getBaseQuery()` menambahkan `um_raw` tepat setelah `um` (index 18) dan `PosisiKonsumenService::getDataTable()` tidak memanggil `->hide('um_raw')`, sehingga kolom index 18..29 pada `/list-kavling` dan `/list-kavling/akad` bergeser +1.
  2. **Bug #2 (Backend & View PDF — HTTP 500 Export Poskon Batal):** `POST /export/poskon/pdf/batal` (`app/Views/pdf/poskon-batal.php:113`) dan `POST /export/poskon/xlsx/batal` (`app/Services/Keuangan/PrintService.php:811`) error 500 `Undefined property: stdClass::$id_tipe` karena `PosisiKonsumenRepository::getQueryBatal()` memilih `tipe.tipe_rumah`, bukan `id_tipe`. Selain itu `app/Views/pdf/poskon-batal.php:95` masih memakai `$row->um` alih-alih `um_raw`, serta ada typo `/<style>` di `poskon.php:5` dan `poskon-batal.php:13`.
- **Tindak Lanjut:** Masuk **Fase 3B** (perbaikan oleh `sigapp-engineer` dan `sigapp-frontend`).

### [2026-11-29 21:59] Fase 3B (Backend) — Perbaikan Pergeseran Kolom DataTable & Export Batal (`sigapp-engineer`)
- **Perubahan:**
  - `app/Repositories/Mkdt/PosisiKonsumenRepository.php`: Memindahkan `um_raw` ke blok kolom internal di `getBaseQuery()` dan menambahkan `hargajual.id_tipe` pada `getQueryBatal()`.
  - `app/Services/Mkdt/PosisiKonsumenService.php`: Menambahkan `->hide('um_raw')` di `getDataTable()`, serta `->hide('um_raw')` dan `->hide('id_tipe')` di `getDataTablesBatal()`.
  - `app/Services/Keuangan/PrintService.php`: Menggunakan `$row->id_tipe ?? $row->tipe_rumah ?? ''` di `exportBatalPoskonXlsx()`.
  - `tests/unit/PosisiKonsumenFilterTest.php`: Menambahkan 3 unit test untuk kontrak kolom posisional `getDataTable()`/`getDataTablesBatal()` dan fallback `id_tipe` pada export batal.
- **Debugging / Temuan:** Tidak ada.
- **Verifikasi:** `php -l` bersih; `vendor/bin/phpunit --no-coverage tests/unit/PosisiKonsumenFilterTest.php` (`11 tests, 90 assertions` PASS) dan `tests/unit/MkdtFinancialBreakdownServiceTest.php` (`15 tests, 51 assertions` PASS).

### [2026-11-29 22:00] Fase 3B (Frontend/PDF) — Perbaikan `poskon-batal.php` & `poskon.php` (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/pdf/poskon-batal.php`: Membersihkan typo `/<style>` (L13), menambahkan null-safe `$poskon[0]->nama_proyek ?? ''` (L67), menyelaraskan `$total` dengan basis net `max(0.0, um_raw + adm + bb)` (L95), dan menggunakan fallback `$row->id_tipe ?? $row->tipe_rumah ?? ''` (L113).
  - `app/Views/pdf/poskon.php`: Membersihkan typo `/<style>` (L5).
- **Debugging / Temuan:** Tidak ada.
- **Verifikasi:** `php -l` bersih pada kedua file PDF; `git diff --check` bersih.

### [2026-11-29 22:06] Fase D1-R — Re-Verifikasi QA Independen (`sigapp-qa`) — STATUS: PASS
- **PHPUnit:** `MkdtFinancialBreakdownServiceTest`, `MkdtFinancialPaymentValidationTest`, & `PosisiKonsumenFilterTest` lulus seluruhnya (**31 tests, 149 assertions**).
- **Codegraph & CLI:** `0 broken callers`, `php -l` bersih pada seluruh file PHP yang diubah, `php spark routes` valid.
- **Playwright E2E (Akun MKDT `citra`):**
  - `/list-kavling` (`30` kolom sejajar, `um_raw` tersembunyi), `/api/mkdt/posisi-konsumen/datatable?format=raw` 200 OK (verified pada `id_mkdt: 400`, `id_mkdt: 375`: `UM = 100%`, `B. ADM = 100%`, surplus masuk ke `BB`).
  - `/list-kavling/akad` (30 kolom) & `/list-kavling/batal` (`13` kolom sejajar) 200 OK, 0 console errors.
  - Export `pdf/aktif`, `xlsx/aktif`, `pdf/batal`, `xlsx/batal`: seluruhnya `200 OK`, `status: true`, payload `.pdf` / `.xlsx` valid (0 error 500).
- **Tindak Lanjut:** Masuk **Fase D2 (Fase 4 — Sinkronisasi Dokumentasi & Finalisasi)** oleh `sigapp-docs`.

---

## 4. Ringkasan File Final
### [2026-11-29 22:07] Fase 4 / D2 — Sinkronisasi Dokumentasi & Finalisasi Work Doc (`sigapp-docs`) — DONE
- **Aksi Sinkronisasi:**
  - Menjalankan `php spark module:sync MKDT` dan `php spark module:sync Keuangan` (`MODULE.md` berhasil diperbarui dan disinkronkan).
  - Melakukan audit dan finalisasi dokumen kerja `docs/2026-11-29-perbaikan-persentase-um-minus-posisi-konsumen.md` (Status Keseluruhan: `COMPLETED`, seluruh baris tabel fase berstatus `DONE`).
  - Memverifikasi keselarasan 100% pada bagian Ringkasan File Final dengan `git status --short`.
- **Verifikasi Git:** `git status --short` menunjukkan hanya file modifikasi modul MKDT & Keuangan, test unit, dan dokumen kerja yang berubah.
