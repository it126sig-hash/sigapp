# 2026-11-30 — Log Progres & Debugging: Integrasi NUP ke Laporan Booking & Akad & Dashboard Graphic

- **Tanggal Mulai:** 2026-11-30
- **Modul Terkait:** `MKDT` (Laporan Booking & Akad `/laporan/booking-akad` + Dashboard Graphic `Home::getBookingAkad`)
- **Mode Tugas:** `FEATURE`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen & Sinkronisasi Docs`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. Target halaman laporan pertama adalah `app/Views/laporan/booking-akad.php` (`/laporan/booking-akad`, modul MKDT), bukan `app/Views/laporan/hasil-akad.php` (modul Keuangan).
2. Cakupan di Dashboard (`Home.php` & `dashboard.js`) hanya pada **Graphic Report (`#myLineChart`)** melalui `Home::getBookingAkad()`, tidak mengubah Card Sales Periode (`Home::getData()`) maupun Realisasi Target Booking (`Home::getDashboardTargetSummary()`).
3. Informasi NUP (`no_nup`) ditampilkan baik saat status masih aktif `NUP` (`id_kavling = NULL`) dengan badge `NUP` + nomor NUP, maupun sebagai sub-info (`NUP: <no_nup>` / `Ex-NUP: <no_nup>`) bila transaksi berasal dari NUP dan sudah diaktifkan ke kavling.
4. `BookingAkadReportRepository` dan `Home::getBookingAkad()` diubah dari `INNER JOIN` menjadi `LEFT JOIN` dengan filter proyek `COALESCE(NULLIF(m.id_proyek, 0), cl.id_proyek) = $idProyek` agar baris NUP (`id_kavling IS NULL`) terhitung sebagai Booking tanpa mengorbankan data kavling historis.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi Work Doc + Backend Laporan Booking & Akad (`BookingAkadReportRepository`, `BookingAkadReportService`, Unit/DB Tests) | `Orchestrator` + `sigapp-engineer` | `DONE` | `LEFT JOIN` + `COALESCE` proyek, status/info `NUP` di `formatDetailRow()`, 44 unit tests (223 assertions) + `TC-R08`/`TC-R09` PASS |
| **Fase B** | Backend Graphic Report Dashboard (`Home::getBookingAkad()`) | `sigapp-engineer` | `DONE` | `LEFT JOIN` + `COALESCE` proyek + agregasi PHP mengembalikan `kavling` & `items` NUP pada `cbooking`/`cakad`, `php -l` bersih |
| **Fase C** | Frontend Laporan Booking & Akad + Dashboard Graphic Modal & Tooltip (`sigapp-ui-acuan`) | `sigapp-frontend` | `DONE` | Badge `.booking-akad-badge-nup` + `No. NUP`/`Ex-NUP`, `Belum Pilih Kavling`, pill & tooltip NUP di dashboard; `node --check` & `git diff --check` bersih |
| **Fase D1** | QA Independen (`codegraph_explore`, Playwright E2E `citra`/`citra123`, `php spark`) | `sigapp-qa` | `DONE` | Putaran 2 **`PASS`**: 0 broken callers, 0 console/network errors, 46/46 PHPUnit tests (812 assertions) PASS, Playwright E2E `/laporan/booking-akad` & `/dashboard` terverifikasi |
| **Fase 3B** | Remediasi Bug Temuan QA (NUP Tarikan Precedence + Badge Kontras/Scoping) | `sigapp-engineer` + `sigapp-frontend` | `DONE` | Bug #1 (hierarki `Batal > NUP > Akad AJB > ...` + prioritas `catatan_nup`) & Bug #2 (hapus `.badge-light-info` pada `nup` + scope CSS penuh) selesai |
| **Fase D2** | Sinkronisasi `docs/modules/MKDT/MODULE.md` & Finalisasi Work Doc | `sigapp-docs` | `DONE` | `php spark module:sync MKDT` sukses; `MODULE.md` (Invariants, Key Functions, Notes, Change Log) & Work Doc disinkronkan 100% dengan `git status --short` |

---

## 3. Log Progres & Debugging

### [2026-11-30 16:04] Fase 1 — Eksplorasi & Plan Disetujui (`sigapp-explorer`)
- **Temuan & Blast Radius:**
  - `app/Views/laporan/hasil-akad.php` milik modul Keuangan (tidak memiliki kolom Booking maupun Status modal detail); laporan Booking & Akad yang dimaksud berada di `app/Views/laporan/booking-akad.php`.
  - Penyebab NUP (`status_mkdt = 'NUP'`, `id_kavling = NULL`, `booking_tgl` terisi, `id_proyek` terisi) tidak terhitung di Laporan Booking & Akad maupun Graphic Dashboard adalah penggunaan `INNER JOIN kavling -> jalan -> cluster -> proyek` pada `BookingAkadReportRepository::baseMkdtQuery()`, `baseMkdtDetailQuery()`, dan `Home::getBookingAkad()`.
  - Callers `BookingAkadReportRepository` dan `Home::getBookingAkad()` dipetakan aman via `codegraph_explore`. Plan artefak disetujui User.

### [2026-11-30 16:10] Fase A — Backend Laporan Booking & Akad (`sigapp-engineer`)
- **Perubahan:**
  - `app/Repositories/Mkdt/BookingAkadReportRepository.php`: mengubah `baseMkdtQuery()` dan `baseMkdtDetailQuery()` ke `LEFT JOIN` dengan filter `COALESCE(NULLIF(m.id_proyek, 0), cl.id_proyek) = $idProyek`, menambah seleksi NUP (`no_nup`, `nup_source`, `catatan_nup`, `nup_at`), cabang status `'NUP'` (badge `'info'`), `alamat_kavling = 'Belum Pilih Kavling'` saat `id_kavling` kosong, fallback `catatan_nup`, dan pencarian `booking_akad.no_nup`.
  - `app/Services/Mkdt/BookingAkadReportService.php`: menambah `'NUP' => 'info'` pada `STATUS_BADGE_MAP`, memperbarui `resolveStatusTerakhir()`, `resolveStatusBadge()`, `resolveTanggalStatusTerakhir()`, `resolveCatatanMkdt()`, serta menambah field `no_nup`, `is_nup`, `is_from_nup`, `nup_source` di `formatDetailRow()`.
  - `tests/unit/BookingAkadReportServiceTest.php` & `tests/database/BookingAkadReportLiveDbTest.php`: menambah test `testDetailFormatsNupAndExNupRows` dan menyelaraskan query pembanding `TC-R09`.
- **Debugging / Temuan:**
  - `TC-R03` pada `BookingAkadReportLiveDbTest` mencatat kegagalan pre-existing karena ekspektasi snapshot statis (`170` Akad AJB vs data DB live `186`); `TC-R08` (kesamaan count matriks vs `recordsTotal` detail) dan `TC-R09` lulus penuh.
- **Verifikasi:**
  - `php -l` bersih pada keempat file PHP.
  - `vendor/bin/phpunit --no-coverage tests/unit/BookingAkadReportServiceTest.php tests/unit/BookingAkadReportServiceOverhaulTest.php`: `OK (44 tests, 223 assertions)`.

### [2026-11-30 16:13] Fase B — Backend Graphic Report Dashboard (`sigapp-engineer`)
- **Perubahan:**
  - `app/Controllers/Home.php::getBookingAkad()`: menambahkan whitelist `$field`, mengubah join menjadi `LEFT JOIN` (`kavling`, `jalan`, `cluster`, `proyek`, `konsumen`), filter proyek `COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek)`, guard tanggal `> '1970-01-01'`, memperbaiki `DAY(mkdt.{$field})` pada branch `$bln !== null`, serta mengganti `GROUP_CONCAT` dengan agregasi PHP bulanan yang mengembalikan `kavling` (string) + `items` (objek terstruktur `{ label, kavling_label, is_nup, is_from_nup, no_nup, nama_konsumen, status_mkdt }`).
- **Debugging / Temuan:**
  - Tidak ada kendala; `getData()` dan `getDashboardTargetSummary()` dipertahankan tidak berubah sesuai persetujuan User.
- **Verifikasi:**
  - `php -l app/Controllers/Home.php`: No syntax errors detected.

### [2026-11-30 16:17] Fase C — Frontend Laporan & Dashboard (`sigapp-frontend`)
- **Perubahan:**
  - `public/assets/js/laporan-booking-akad.js`: menambahkan penanganan status `NUP` di `statusBadge()`, menampilkan `"Belum Pilih Kavling"` pada kolom Kavling saat `id_kavling <= 0`, menampilkan `No. NUP: <strong>...</strong>` / `Ex-NUP: <strong>...</strong>` pada kolom Status Terakhir, dan menjaga kolom Aksi bernilai `"-"` saat `id_kavling <= 0`.
  - `public/assets/css/laporan-booking-akad.css`: menambahkan `.booking-akad-badge-nup` (palette teal kontras) dan `#booking_akad_detail_modal .booking-akad-nup-info`.
  - `public/assets/js/dashboard.js`: menggunakan `v.items` (fallback `v.kavling`) pada `load_dashboard()`, membaca label aman pada `tooltip.callbacks.afterBody`, dan merender badge/pill NUP (`is-nup`, `is-from-nup`) di `showChartKavlingModal()`.
  - `public/assets/css/dashboard.css`: menambahkan style scoped `.kavling-pill-item.is-nup`, `.is-from-nup`, `.kavling-pill-badge.is-nup`, dan `.kavling-pill-badge.is-ex-nup` di `#modal-chart-kavling`.
- **Debugging / Temuan:**
  - Repo tidak memiliki `package.json`/Jest terpasang untuk menjalankan `tests/js/booking-akad-frontend.test.js`, namun skema 7 kolom dan attribute `.booking-akad-view-kavling` diverifikasi tetap kompatibel.
- **Verifikasi:**
  - `node --check` pada `laporan-booking-akad.js` dan `dashboard.js`: exit code 0.
  - `git diff --check` pada seluruh file CSS/JS yang diubah: exit code 0.

### [2026-11-30 18:21] Fase D1 (Putaran 1) — Inspeksi QA Independen (`sigapp-qa` — `FAIL`)
- **Hasil QA:**
  - Codegraph & `php spark routes`: Bersih (0 broken callers), unit test 44/44 PASS, `BookingAkadReportMatrixDetailCoherenceLiveTest` PASS (577 assertions).
  - Playwright E2E Dashboard (`/`): **LULUS** (Proyek 13 tahun 2026 Juni=14, Juli=10; modal klik grafik menampilkan badge `NUP` + no_nup + konsumen).
  - Playwright E2E `/laporan/booking-akad`: **GAGAL (2 Temuan Bug)**:
    1. **Bug #1 (Backend):** NUP tarikan (`id_mkdt=348, 381`, `status_mkdt='NUP'`, `nup_source='TARIKAN'`) masih memiliki histori `wawancara=1` / `wawancara_tgl`, sehingga tertimpa status `Wawancara` dan tampil `Ex-NUP: 3` / `Ex-NUP: 4` karena cek `NUP` berada di bawah `Wawancara`.
    2. **Bug #2 (Frontend/CSS):** `.booking-akad-badge-nup` terkena `color: #00cfe8 !important` dari class `.badge-light-info` Vuexy di atas `#f0fdfa` (kontras ~1.83:1) serta masih memiliki selector unscoped di `laporan-booking-akad.css`.
- **Tindakan:** Masuk ke **Fase 3B** dengan `bugfix_plan.md`.

### [2026-11-30 18:24] Fase 3B — Remediasi Bug Temuan QA (`sigapp-engineer` & `sigapp-frontend`)
- **Perubahan Bug #1 (`sigapp-engineer`):**
  - `BookingAkadReportRepository::compileDetailQuery()` & `BookingAkadReportService::resolveStatusTerakhir()`: memindahkan pengecekan status aktif `'nup'` tepat setelah `Batal` dan sebelum `Akad AJB` / `Akad Indent` / `SP3K` / `Wawancara`, serta memprioritaskan `catatan_nup` saat status aktif `'nup'` (non-batal) di `catatan_mkdt` & `resolveCatatanMkdt()`.
  - `tests/unit/BookingAkadReportServiceTest.php`: menambah unit test `testDetailFormatsNupTarikanWithHistoricalWawancaraAsNup`.
- **Perubahan Bug #2 (`sigapp-frontend`):**
  - `public/assets/js/laporan-booking-akad.js` (`statusBadge()`): mengembalikan `<span class="badge booking-akad-badge-status booking-akad-badge-nup">` tanpa class `.badge-light-info` Vuexy untuk status `nup`.
  - `public/assets/css/laporan-booking-akad.css`: menghapus selector unscoped `.booking-akad-badge-nup` dan menerapkan scoping penuh `.booking-akad-report-page .booking-akad-badge-nup, #booking_akad_detail_modal .booking-akad-badge-nup` (`#0f766e` di atas `#f0fdfa`).
- **Verifikasi:**
  - `php -l` bersih; `phpunit` unit tests: `OK (45 tests, 235 assertions)`; `BookingAkadReportMatrixDetailCoherenceLiveTest`: `OK (1 test, 577 assertions)`.
  - `node --check` & `git diff --check` bersih.

### [2026-11-30 18:28] Fase D1 (Putaran 2) — Inspeksi QA Independen (`sigapp-qa` — `PASS`)
- **Hasil QA:**
  - Audit Callers (`codegraph_explore` & grep): 0 broken callers.
  - Playwright E2E (`citra` / `citra123`, Proyek 13 Tahun 2026):
    - `/laporan/booking-akad` (Juni = 14, Juli = 10): `id_mkdt=348, 381, 457, 458` tampil dengan status badge `NUP`, label `No. NUP: ...`, kolom Kavling `Belum Pilih Kavling`, serta computed style `#0f766e` di atas `#f0fdfa` (tanpa `.badge-light-info`).
    - `/dashboard` (`#myLineChart` & `#modal-chart-kavling`): seri Booking `[7,1,4,8,6,14,10,8,9,3,2,0]` koheren 100%, modal klik grafik menampilkan badge `NUP` + nomor NUP + nama konsumen.
    - Console Errors: `0`, HTTP 404/500: `0`, responsif mobile (`375x812`) bersih.
  - CLI: `php spark routes` valid; PHPUnit (`BookingAkadReportServiceTest` + `BookingAkadReportServiceOverhaulTest` + `BookingAkadReportMatrixDetailCoherenceLiveTest`): `46 / 46 tests passed (812 assertions)`.

### [2026-11-30 18:32] Fase D2 — Sinkronisasi Dokumentasi & Finalisasi (`sigapp-docs`) — DONE
- **Sinkronisasi Modul (`php spark module:sync MKDT`):**
  - `[SYNCED] MKDT -> docs\modules\MKDT\MODULE.md` (Status `REFACTORED`, Readiness Score `100/100`, Last Synced `2026-11-30 18:29:45` @ `a90c494`).
  - Memperbarui `## Invariants` (`Status Precedence Hierarchy` `Batal > NUP > Akad AJB > ...`, aturan `LEFT JOIN` + `COALESCE` proyek, dan kontrak modal detail 7 kolom untuk NUP), `## Key Functions` (`BookingAkadReportService`, `BookingAkadReportRepository`, `laporan-booking-akad.{js,css}`, dan interaksi lintas modul `Home::getBookingAkad()` + `dashboard.{js,css}`), `## Deprecated & Legacy Shims`, `## Notes` (Cross-Module Callers & JSON payload extensions), serta menambahkan entri teratas `2026-11-30 [FEATURE]` di `## Change Log`.
- **Ledger Global & Notifikasi:**
  - `docs/MIGRATION_PROGRESS.md` tidak diubah (mode tugas `FEATURE`, bukan `REFACTOR` modul penuh).
  - `docs/modul-notifikasi.md` tidak diubah (tidak ada penambahan/perubahan notifikasi).
- **Finalisasi Work Doc:** `Status Keseluruhan` -> `COMPLETED`, seluruh fase berstatus `DONE`, dan `## 4. Ringkasan File Final` disinkronkan 100% dengan `git status --short`.

---

## 4. Ringkasan File Final
- `M app/Controllers/Home.php`
- `M app/Repositories/Mkdt/BookingAkadReportRepository.php`
- `M app/Services/Mkdt/BookingAkadReportService.php`
- `M docs/modules/MKDT/MODULE.md`
- `M public/assets/css/dashboard.css`
- `M public/assets/css/laporan-booking-akad.css`
- `M public/assets/js/dashboard.js`
- `M public/assets/js/laporan-booking-akad.js`
- `M tests/database/BookingAkadReportLiveDbTest.php`
- `M tests/unit/BookingAkadReportServiceTest.php`
- `?? docs/2026-11-30-integrasi-nup-booking-report-dan-dashboard-graphic.md`
