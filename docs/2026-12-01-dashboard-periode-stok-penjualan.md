# 2026-12-01 — Log Progres & Debugging: Dashboard — Filter Periode, Skeleton, Kartu Stok & Penjualan, Redesign Filter

- **Tanggal Mulai:** 2026-12-01
- **Modul Terkait:** `Home` (Dashboard)
- **Mode Tugas:** `UI_REPORT` + Backend Enhancement
- **Status Keseluruhan:** `COMPLETED` *(Fase A s/d G2 selesai & QA PASS)*

---

## 1. Tujuan & Keputusan yang Disetujui User
1. **Penjualan dihitung per unit** (`total unit`: jumlah kavling terjual / target unit).
2. **Definisi Booking & Akad:**
   - **Booking:** `mkdt` aktif (`COALESCE(is_batal, 0) = 0 AND LOWER(TRIM(COALESCE(status_mkdt, ''))) != 'batal'`, **NUP dimasukkan** ke perhitungan Booking) dengan `COALESCE(mkdt.akad_indent, 0) = 0 AND COALESCE(mkdt.akad, 0) = 0` dan kavling tidak di-flag `is_selesai_backfill = 1`.
   - **Akad:** `mkdt` aktif dengan `(COALESCE(mkdt.akad_indent, 0) = 1 OR COALESCE(mkdt.akad, 0) = 1)` **ATAU** kavling dengan `COALESCE(kavling.is_selesai_backfill, 0) = 1` (sebagaimana `2026-11-30-backfill-kavling-selesai-siteplan.md`; unit backfill dihitung sebagai Akad dan tidak didobel jika punya record `mkdt`).
3. **Tanggal Acuan per Periode (`sdate`–`edate`):**
   - Booking: `booking_tgl BETWEEN sdate AND edate` (jika NUP tanpa `booking_tgl`, gunakan `COALESCE(NULLIF(booking_tgl, '0000-00-00'), DATE(created_at))` — diverifikasi di Fase A).
   - Akad: untuk MKDT akad `COALESCE(NULLIF(akad_tgl, '0000-00-00'), NULLIF(akad_indent_tgl, '0000-00-00')) BETWEEN sdate AND edate`; untuk kavling backfill pada periode tahun tertentu, gunakan `backfill_tahun` / `backfill_at` bila relevan (diverifikasi di Fase A).
   - Penjualan (Booking + Akad) per periode: per unit terjual dalam periode sesuai acuan tanggal masing-masing.
4. **Target per Periode:** Target dari `target_siteplan` + `target_siteplan_kavling` per tahun periode (`YEAR(sdate)`), tidak dibagi 12 saat filter bulanan.
5. **Kartu Total & Keseluruhan:** Dibuat sebagai kartu terpisah dengan query agregat ringan (atau cache 60 detik per proyek), tidak ikut berubah/skeleton saat filter periode diganti.
6. **Filter Periode & Skeleton Loading:** Seluruh metrik operasional/event pada dashboard dipastikan mengikuti periode terpilih (alert/queue/master snapshot diberi label jelas), skeleton shimmer ditampilkan saat ganti periode, dan tab filter periode didesain ulang agar state aktif terlihat tegas.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi work doc, audit callers via `codegraph`, & verifikasi skema tanggal NUP/Backfill | `Orchestrator` + `sigapp-explorer` | `DONE` | 0 caller lintas modul; NUP tanpa `id_kavling` & duplikat `mkdt` non-aktif terdeteksi |
| **Fase B** | Backend `DashboardService` & `Home::getDashboard` (filter periode konsisten + 4 kartu stok/penjualan + NUP & Backfill) | `sigapp-engineer` | `DONE` | `php -l` bersih; query MySQL live terverifikasi (`query_ms` ~8.5–10.6 ms) |
| **Fase C** | Frontend `home/dashboard.php`, `dashboard.css`, `dashboard.js` (4 kartu, skeleton loading, redesign tab filter periode) | `sigapp-frontend` | `DONE` | `php -l`, `node --check`, & `git diff --check` target bersih |
| **Fase D1** | QA Independen: `codegraph`, Playwright E2E, `sigapp-ui-acuan`, & verifikasi angka SQL | `sigapp-qa` | `DONE` | Sertifikat `PASS` (Putaran 2): 0 broken callers, pill `#2057a3` 34px bebas Waves.js, angka & chart 2026↔2025 sinkron, skeleton & mobile `390x844` lulus |
| **Fase D2** | Sinkronisasi `docs/modules/Home/MODULE.md` & finalisasi work doc | `sigapp-docs` | `DONE` | `MODULE.md` disinkronkan via `module:sync`, work doc difinalisasi |
| **Fase E** | Backend: satukan definisi `Akad` (`Status Kavling` == `Penjualan vs Target`), tambah `batal` & `total_booking` | `sigapp-engineer` | `DONE` | `php -l` bersih; uji live MySQL Proyek 13 & 11 (`Akad === Total Penjualan`, `Total Booking = Aktif+NUP+Batal`) |
| **Fase F** | Frontend: redesign 3 kartu (hapus Total Kavling & Penjualan Kumulatif), icon Feather, & caption Akad | `sigapp-frontend` | `DONE` | `php -l`, `node --check`, & `git diff --check` target bersih |
| **Fase G1** | QA Independen: verifikasi `Akad == Total Penjualan`, `Total Booking = Aktif+NUP+Batal`, Playwright E2E | `sigapp-qa` | `DONE` | Sertifikat `PASS`: 3 kartu & 13 Feather SVG bersih, `Akad === Total Penjualan` (`15`/`65`/`30`), `Total Booking = Aktif+NUP+Batal` (`0`/`28`/`4` & `33`), mobile `390x844` lulus |
| **Fase G2** | Sinkronisasi `docs/modules/Home/MODULE.md` & finalisasi akhir work doc | `sigapp-docs` | `DONE` | Delegasi ke `sigapp-docs` |

---

## 3. Log Progres & Debugging

### [2026-12-01 09:15] Fase 1 — Eksplorasi Awal & Plan Disetujui User
- **Temuan & Keputusan:** Plan di `implementation_plan.md` disetujui User dengan penyesuaian eksplisit: Penjualan = total unit, NUP masuk perhitungan Booking, dan kavling `is_selesai_backfill = 1` dihitung sebagai Akad.

### [2026-12-01 09:21] Fase A — Eksplorasi Codegraph & Verifikasi Skema DB (`sigapp-explorer`)
- **Temuan & Blast Radius:**
  - `Home::getDashboard`, `Home::getData`, `DashboardService::getDepartmentMetrics` terisolasi di modul `Home` (0 caller dari modul lain).
  - Terdapat 5 record `NUP` aktif dengan `id_kavling IS NULL/0` sehingga query `INNER JOIN kavling` menjatuhkan NUP; perlu `LEFT JOIN` dengan filter proyek `COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek)`.
  - Ditemukan 13 kavling memiliki >1 baris `mkdt` lama (`is_batal=0`); baris `mkdt` aktif yang valid untuk kavling ter-assign adalah `kavling.id_mkdt = mkdt.id_mkdt`.
  - Terdapat 128 kavling `is_selesai_backfill = 1` (23 di antaranya juga memiliki baris `mkdt`); unit backfill wajib dihitung 1x sebagai **Akad** dan tidak masuk **Booking**.
  - `DashboardService::getDepartmentMetrics()` menerima `$sdate/$edate` namun 4 method internalnya belum memfilter tanggal.
- **Verifikasi:** Blast radius & file inventory terpetakan; siap masuk ke Fase B (`sigapp-engineer`).

### [2026-12-01 09:31] Fase B — Backend Filter Periode & `getStockAndSalesSummary` (`sigapp-engineer`)
- **Perubahan:**
  - `app/Services/DashboardService.php`: Menambahkan `getStockAndSalesSummary(int $idProyek, string $sdate, string $edate): array` (4 blok: `periode`, `total`, `penjualan_target.periode`, `penjualan_target.total`, + `query_ms`), memperbarui `getMkdtSalesMetrics()`, `getProduksiMetrics()`, `getLegalMetrics()`, dan `getPlanningMetrics()` agar konsisten mengikuti `$sdate..$edate`, menyertakan NUP tanpa `id_kavling`, mencegah double-count via `k.id_mkdt = m.id_mkdt`, dan menghitung unit `is_selesai_backfill = 1` sebagai Akad.
  - `app/Controllers/Home.php`: Mengembalikan `stock_sales` pada `getDashboard()`, memperbarui `getData()` dengan `LEFT JOIN` agar NUP ikut terhitung, memfilter `getDashboardProductionSummary()` & `getDashboardTiketMasalahSummary()` dengan `$sdate..$edate`.
- **Debugging / Temuan:** MySQL 8 strict mode menolak `NULLIF(col, '0000-00-00')`; diganti dengan ekspresi `CASE WHEN col IS NOT NULL AND col > '1000-01-01' THEN col ... END` agar aman pada semua query tanggal.
- **Verifikasi:** `php -l` kedua file bersih; eksekusi query live MySQL Proyek `13` (`2026-02`, `2026`, `2025`) & Proyek `11` (`2022`) sukses tanpa error SQL (`query_ms` 8.46–10.59 ms).

### [2026-12-01 09:38] Fase C — Frontend 4 Kartu Stok/Penjualan, Skeleton Loading, & Redesign Filter (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/home/dashboard.php`: Mengganti `.project-stock-target-card` menjadi grid 2x2 4 kartu (`#card-stock-periode`, `#card-stock-total`, `#card-sales-periode`, `#card-sales-total`), menambah `#dashboard-active-period-chip` di header, dan menambahkan badge cakupan waktu (`Periode`, `Saat ini`, `Master Proyek`) pada header/panel.
  - `public/assets/css/dashboard.css`: Redesign `#filter-statistik-pills` (active solid `#2057a3` teks putih + ikon kalender putih, 1 baris horizontal scroll di mobile), styling `.stock-sales-grid` 2x2 / 1 kolom mobile, serta `@keyframes dashboardSkeletonShimmer` & state `.is-loading`.
  - `public/assets/js/dashboard.js`: Menambahkan `renderStockAndSalesCards(r.stock_sales)`, skeleton placeholder (`renderKpiSkeleton`, `renderAlertsSkeleton`, `renderTiketSkeleton`, `.is-loading` pada panel & chart overlay) dengan pembersihan di `complete`, sinkronisasi `chartThn` saat `#filter-bulan` dipilih kembali setelah `Per Tahun 2025`, serta membersihkan selector yatim `#prod-val-menunggu`/`#prod-val-telat`.
- **Debugging / Temuan:** Tidak ada.
- **Verifikasi:** `php -l app/Views/home/dashboard.php` bersih, `node --check public/assets/js/dashboard.js` exit 0, `git diff --check` pada 3 file target bersih.

### [2026-12-01 09:55] Fase D2 — Perekaman Perubahan, Sinkronisasi Modul, & Finalisasi Work Doc (`sigapp-docs`)
- **Aksi:** Memperbarui `ModuleCatalog.php` (mendaftarkan `public/assets/css/dashboard.css`), menjalankan `php spark module:sync Home`, memperbarui `docs/modules/Home/MODULE.md`, serta memfinalisasi dokumen kerja ini (`Status Keseluruhan` = `COMPLETED`, seluruh baris fase `DONE`, entri log Fase D2 ditambahkan, dan ringkasan file final diselaraskan).
- **Verifikasi:** `git status --short` diverifikasi bersih dari file liar.

### [2026-12-01 10:59] Fase E (Mulai) — Persetujuan Redesign 3 Kartu & Fix Bug Selisih Stok vs Penjualan
- **Keputusan Disetujui User:**
  1. Redesign menjadi **3 kartu**: (1) *Performa Periode — Status Kavling* (tanpa Total Kavling; tampilkan Booking Aktif + NUP, Akad Indent+AJB, Batal, & footer Total Booking), (2) *Penjualan vs Target* (preferensi desain gambar 1 tanpa persentase besar di kanan; dihitung dari kavling **Akad** + caption keterangan), dan (3) *Posisi Keseluruhan Proyek — Status Kavling* (tanpa Total Kavling & tanpa Penjualan Kumulatif; tampilkan Booking Aktif + NUP, Total Akad, Batal, & footer Total Booking).
  2. `Batal` = `is_batal = 1 OR status_mkdt = 'Batal'` (tidak termasuk yang sudah akad), tanggal acuan periode `booking_tgl` (fallback `DATE(created_at)`).
  3. `Total Booking = Booking Aktif + NUP + Batal`.
  4. `Penjualan vs Target` dihitung dari **Akad** saja (`akad_indent=1 OR akad=1 OR is_selesai_backfill=1`) dengan tanggal acuan akad tunggal (`akad_tgl`, fallback `akad_indent_tgl`, atau aturan backfill), sehingga `status_kavling.periode.akad === penjualan_target.periode.total_penjualan`.

### [2026-12-01 11:02] Fase E — Penyelarasan Definisi Akad & Tambahan Metrik Batal/Total Booking (`sigapp-engineer`)
- **Perubahan:** `app/Services/DashboardService.php` (`getStockAndSalesSummary` L101–314) direfaktor memakai definisi & tanggal acuan `Akad` tunggal untuk `periode.akad` dan `penjualan_target.periode.total_penjualan`, menghapus `$saleDateExpr` yang sebelumnya memicu selisih, serta menambahkan `batal`, `total_booking` (`booking + batal`), dan `persen_target`.
- **Verifikasi:** `php -l app/Services/DashboardService.php` bersih; uji CLI CI4/MySQL Proyek `13` (`2026-02`: `15 === 15`, `2026`: `65 === 65` & `total_booking = 24+4 = 28`, `2025`: `30 === 30`, `total`: `210 === 210` & `total_booking = 24+9 = 33`) & Proyek `11` (`2022`: `18 === 18`) lulus 100%.

### [2026-12-01 11:06] Fase F — Redesign Frontend 3 Kartu & Feather Icons (`sigapp-frontend`)
- **Perubahan:**
  - `app/Views/home/dashboard.php`: Mengganti layout 4 kartu menjadi 2 blok visual berisi 3 kartu (`#card-stock-periode`, `#card-sales-periode` dengan catatan `.sales-akad-note` & tanpa kotak persentase besar kanan, serta `#card-stock-total` tanpa Total Kavling & Penjualan Kumulatif) dengan Feather icons murni.
  - `public/assets/css/dashboard.css`: Styling scoped `.dashboard-page` untuk `.dashboard-period-section`, `.dashboard-overall-section`, `.stock-tiles-grid`, `.stock-footer-strip`, `.sales-hero-block`, `.sales-akad-note`, shimmer `.is-loading`, serta pembersihan class 4 kartu lama.
  - `public/assets/js/dashboard.js`: Memperbarui `renderStockAndSalesCards()` untuk 3 kartu + cleanup selector Card 4 (`#card-sales-total`, `#sales-all-*`).
- **Verifikasi:** `php -l app/Views/home/dashboard.php` bersih, `node --check public/assets/js/dashboard.js` exit 0, `git diff --check` 3 file target bersih.

### [2026-12-01 11:12] Fase G1 — Inspeksi QA Independen Redesign 3 Kartu (`sigapp-qa`) → `PASS`
- **Hasil QA:** Sertifikat **`PASS`**.
- **Audit Simbol & CLI:** `codegraph_explore` = 0 broken callers; 0 sisa referensi selector lama (`#card-sales-total`, `#sales-all-`, `#stock-total-kavling`, `#stock-periode-total`); `php spark routes` valid.
- **Playwright E2E (`http://localhost/sigapp.dev/dashboard`):**
  - MKDT (`citra`, Proyek `13`, `0` console error): `#dashboard-period-section` (2 kartu) & `#dashboard-overall-section` (1 kartu) tampil dengan 13 Feather SVG (`0` emoji/gambar eksternal, `0` kotak persentase besar kanan, `.sales-akad-note` tampil). Harmoni angka terverifikasi di `2026-02` (`15 === 15`, booking `0+0=0`), `Per Tahun 2026` (`65 === 65`, booking `24+4=28`, target `15/114` + non-target `50`), `Per Tahun 2025` (`30 === 30`, booking `0+4=4`), dan keseluruhan (`33 = 24+9`, akad `210`, batal `9`); skeleton shimmer & mobile `390x844` (`0` overflow) lulus.
  - Planning (`purnama`): Mode non-finance & 3 kartu tampil normal (`0` error JS).

---

## 4. Ringkasan File Final
## 4. Ringkasan File Final
- `app/Controllers/Home.php`
- `app/Libraries/ModuleManager/ModuleCatalog.php`
- `app/Repositories/Mkdt/BookingAkadReportRepository.php`
- `app/Services/DashboardService.php`
- `app/Services/Mkdt/BookingAkadReportService.php`
- `app/Views/home/dashboard.php`
- `docs/2026-11-30-redesign-bottom-dock-dan-quick-detail-kavling.md`
- `docs/modules/Home/MODULE.md`
- `docs/modules/MKDT/MODULE.md`
- `docs/modules/Siteplan/MODULE.md`
- `public/assets/css/dashboard.css`
- `public/assets/css/laporan-booking-akad.css`
- `public/assets/js/dashboard.js`
- `public/assets/js/laporan-booking-akad.js`
- `public/assets/js/siteplan/master.js`
- `public/assets/js/siteplan/quick-detail.js`
- `tests/database/BookingAkadReportLiveDbTest.php`
- `tests/unit/BookingAkadReportServiceTest.php`
- `docs/2026-11-30-integrasi-nup-booking-report-dan-dashboard-graphic.md` (Untracked)
- `docs/2026-12-01-dashboard-periode-stok-penjualan.md` (Untracked)
