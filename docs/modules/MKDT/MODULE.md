# Module: MKDT

**Status:** `REFACTORED`  
**Readiness Score:** `100/100`  
**Last Synced:** `2026-12-05 18:52:04` @ `0897a22`  

## Purpose
Manajemen Konsumen dan Transaksi (MKDT): tata kelola siklus transaksi konsumen mulai dari NUP, booking unit, verifikasi data konsumen, posisi kavling, wawancara perbankan, persetujuan SP3K, akad indent (PPJB), akad AJB, mutasi/pergantian konsumen, hingga pembatalan unit (`mkdt`, `konsumen`, `mkdt_kavling_history`).

Termasuk di dalamnya subfitur pelaporan performa penjualan dan konversi transaksi **Laporan Booking & Akad** (`/laporan/booking-akad`). Subfitur ini mengelola pemantauan 12 bulan matriks transaksi 6 status (Booking, Wawancara, SP3K, Batal, Akad Indent, Akad AJB), perhitungan rasio konversi riil berbasis cohort transaksi unik (`mkdt.uniq_id`), perbandingan performa tahunan side-by-side, serta rincian data unit kavling terintegrasi modal siteplan.

## Out of scope
- Hal-hal di luar tanggung jawab domain MKDT (seperti penjurnalan akuntansi keuangan kas/bank, konstruksi fisik produksi, dan penerbitan sertifikat legal induk).

## Invariants
- **Exclusive Write Ownership**: Modul lain dilarang memanipulasi tabel pemilik (`mkdt`, `konsumen`, `mkdt_kavling_history`, `promo`, `riwayat_export_poskon`, `si`, `list_si`) secara langsung; seluruh mutasi wajib melalui Service MKDT.
- **Service-Level Financial & Data Sanitization**: Perubahan data finansial dan status transaksi wajib diverifikasi di level Service dengan sanitasi numerik aman (`cleanNumeric()`) dan dibungkus transaksi database atomic (`$db->transStart()` / `$db->transComplete()`).
- **6 Statuses Pipeline Integrity**: Transaksi unit diklasifikasikan secara tegas ke dalam 6 kategori status resmi: `booking`, `wawancara`, `sp3k`, `batal`, `akad_indent`, dan `akad_ajb`.
- **Status Precedence Hierarchy**: Dalam penentuan status terakhir transaksi (terutama pada drilldown modal detail dan klasifikasi data historis), diterapkan hierarki ketat:
  $$\text{Batal} \succ \text{NUP} \succ \text{Akad AJB} \succ \text{Akad Indent} \succ \text{SP3K} \succ \text{Wawancara} \succ \text{Booking}$$
  - Transaksi yang berstatus Batal (`is_batal = 1` atau `status_mkdt = 'Batal'`) selalu diprioritaskan sebagai Batal.
  - Transaksi yang berstatus aktif NUP (`LOWER(TRIM(COALESCE(status_mkdt, ''))) = 'nup'`) diprioritaskan di atas tahap historis kavling (`Akad AJB` / `Akad Indent` / `SP3K` / `Wawancara`), sehingga NUP tarikan (`nup_source = 'TARIKAN'`) yang membawa riwayat wawancara/SP3K tetap tampil sebagai `NUP`.
  - Transaksi Akad AJB (`akad = 1` atau `akad_tgl > '1970-01-01'`) diprioritaskan di atas Akad Indent.
  - Transaksi Akad Indent (`akad_indent = 1` atau `akad_indent_tgl > '1970-01-01'`) diprioritaskan di atas SP3K.
  - Transaksi SP3K (`sp3k = 1`, `sp3k_tgl > '1970-01-01'`, atau `sp3k_no` terisi valid bukan `''`/`'-'`) diprioritaskan di atas Wawancara.
  - Transaksi Wawancara (`wawancara = 1` atau `wawancara_tgl > '1970-01-01'`) diprioritaskan di atas Booking murni.
- **NUP Integration as Booking (`LEFT JOIN` & `COALESCE` Proyek)**: Query agregasi dan detail pada Laporan Booking & Akad (`BookingAkadReportRepository::baseMkdtQuery()`, `baseMkdtDetailQuery()`) serta Graphic Report Dashboard (`Home::getBookingAkad()`) wajib menggunakan `LEFT JOIN` (`kavling -> jalan -> cluster -> proyek`) dengan filter proyek `COALESCE(NULLIF(m.id_proyek, 0), cl.id_proyek) = $idProyek` agar transaksi NUP (`id_kavling IS NULL` / `0`) tetap terhitung di metrik Booking dan cohort tanpa memengaruhi data kavling historis.
- **Real Cohort Conversion based on `mkdt.uniq_id`**: Rasio konversi dihitung bukan dari perbandingan kuantitas per bulan kalender, melainkan dari cohort transaksi unik berbasis kode transaksi (`mkdt.uniq_id`). Mengukur berapa persen transaksi unik yang melakukan booking pada bulan bersangkutan yang akhirnya berhasil mencapai akad (baik Akad Indent maupun Akad AJB) sepanjang siklus hidupnya. Persentase dibatasi pada interval $[0.0\%, 100.0\%]$.
- **Safe Zero-Date Filtering**: Seluruh query agregasi dan tanggal status wajib memfilter tanggal tidak valid atau dirty zero-dates (`'0000-00-00'`, `'0000-00-00 00:00:00'`, `NULL`, atau `<= '1970-01-01'`) menggunakan kriteria `> '1970-01-01'` untuk mencegah kesalahan parsing dan kegagalan fungsi tanggal. Tanggal yang tidak valid dirender sebagai `-`.
- **Modal Detail 7-Column Contract**: Tabel modal detail transaksi (`#booking_akad_detail_table`) wajib menyajikan tepat 7 kolom:
  1. `No` (`text-center`, width 40px): Nomor urut baris DataTables (`meta.row + meta.settings._iDisplayStart + 1`).
  2. `Kavling` (`text-left`): Nama Jalan + No. Kavling + sales muted (`<small class="text-muted d-block">${sales}</small>`), atau `"Belum Pilih Kavling"` bila `id_kavling <= 0` (NUP aktif).
  3. `Konsumen` (`text-left`): Nama Konsumen + tipe rumah pricelist (`<small class="text-muted d-block">${tipe_rumah}</small>`) + badge Subsidi/Komersil (`badge-light-success` / `badge-light-primary`).
  4. `Tanggal Booking` (`text-center`): Tanggal transaksi booking unit berformat `d-m-Y`.
  5. `Status Terakhir` (`text-left`): Tanggal milestone status terakhir (`booking-akad-status-date`) berformat `d-m-Y` (atau `-`) disertai badge status semantik (`secondary`, `warning`, `primary`, `danger`, `info`, `success`; status `NUP` memakai badge scoped `.booking-akad-badge-nup` tanpa `.badge-light-info` Vuexy) dan sub-info `.booking-akad-nup-info` (`No. NUP: ...` saat `is_nup`, atau `Ex-NUP: ...` saat `is_from_nup && !is_nup`).
  6. `Catatan / Keterangan` (`text-left`): Teks catatan transaksi MKDT bertingkat dari `mkdt` — memprioritaskan `catatan_nup` -> `keterangan` -> `keterangan_status` -> `-` saat status aktif `NUP` (non-batal), dan `keterangan_batal` -> `keterangan` -> `keterangan_status` -> `catatan_nup` -> `-` untuk status lainnya.
  7. `Aksi` (`text-center`, width 70px): Tombol aksi `.booking-akad-view-kavling` untuk memicu modal detail kavling siteplan (`#modal_detail`) dengan integrasi stacked modal `window.initSigappModalStacking()` (z-index 1070 di atas modal laporan 1050), atau `"-"` bila `id_kavling <= 0`.
- **6-Column Matrix Layout with Embedded Conversion**: Tabel matriks tahunan menyajikan tepat 6 kolom kategori status per tahun (`Booking`, `Wawancara`, `SP3K`, `Batal`, `Akad Indent`, `Akad AJB`), di mana persentase konversi kohort riil disematkan langsung di dalam sel `Booking` (pada baris bulanan dan Total Tahun via `.booking-cell-wrapper` dan `.booking-konversi-sub`).
- **Event-Based Monthly Totals & Detail Alignment**: Angka bulanan untuk setiap kategori status merefleksikan kondisi kualifikasi tahap dan tanggal efektif terjadinya aktivitas/milestone masing-masing pada bulan tersebut (`booking_tgl`, `stageDateSql('m.wawancara_tgl')`, `stageDateSql('m.sp3k_tgl')`, `batalDateExpr`, `stageDateSql('m.akad_indent_tgl')`, `stageDateSql('m.akad_tgl')`), dan query modal detail diselaraskan 100% sehingga `recordsTotal` modal detail identik dengan angka pada sel matriks.
- **Text Alignment Standard (R4)**: Seluruh teks pada tabel laporan dan tabel modal detail wajib rata kiri (`text-left`), kecuali kolom nominal/angka metrik rata kanan (`text-right`), serta kolom tanggal, nomor urut, dan rasio persentase rata tengah (`text-center`).

## Database Tables
### Owner Table(s)
- `mkdt` *(akses tulis eksklusif hanya untuk modul MKDT)*
- `konsumen` *(akses tulis eksklusif hanya untuk modul MKDT)*
- `mkdt_kavling_history` *(akses tulis eksklusif hanya untuk modul MKDT)*
- `promo` *(akses tulis eksklusif hanya untuk modul MKDT)*
- `riwayat_export_poskon` *(akses tulis eksklusif hanya untuk modul MKDT)*
- `si` *(akses tulis eksklusif hanya untuk modul MKDT)*
- `list_si` *(akses tulis eksklusif hanya untuk modul MKDT)*

### Shared Tables (Dibaca dari modul lain)
- `kavling`
- `keuangan`
- `legal`

## Contracts
### A. Public HTTP Endpoints & Routes Inventory
| Method | URI / Pattern | Tipe | Handler | Status Migrasi | Target API / Catatan |
|---|---|---|---|---|---|
| `GET` | `/list-kavling` | `Explicit` | `\App\Controllers\Web\Mkdt\PosisiKonsumenController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/list-kavling/(:segment)` | `Explicit` | `\App\Controllers\Web\Mkdt\PosisiKonsumenController::index/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/list-kavling/ambil` | `Explicit` | `\App\Controllers\Api\Mkdt\PosisiKonsumenController::getDataTables` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/list-kavling/akad/ambil` | `Explicit` | `\App\Controllers\Api\Mkdt\PosisiKonsumenController::getDataTablesAkad` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/list-kavling/batal/ambil` | `Explicit` | `\App\Controllers\Api\Mkdt\PosisiKonsumenController::getDataTablesBatal` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/export/poskon/(:segment)/(:segment)` | `Explicit` | `\App\Controllers\Api\Mkdt\PosisiKonsumenController::exportPoskon/$1/$2` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/riwayat/poskon/(:segment)` | `Explicit` | `\App\Controllers\Api\Mkdt\PosisiKonsumenController::getRiwayatExport/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/mkdt/posisi-konsumen/export/(:segment)/(:segment)` | `Explicit` | `PosisiKonsumenController::exportPoskon/$1/$2` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/mkdt/posisi-konsumen/export/progress/(:segment)` | `Explicit` | `PosisiKonsumenController::exportProgress/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/nup/list` | `Explicit` | `NupController::list` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/nup/detail` | `Explicit` | `NupController::detail` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/nup/save` | `Explicit` | `NupController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/nup/pull` | `Explicit` | `NupController::pull` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/nup/cancel` | `Explicit` | `NupController::cancel` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/nup/kavling-options` | `Explicit` | `NupController::kavlingOptions` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/nup/kavling-history` | `Explicit` | `NupController::kavlingHistory` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/promo` | `Explicit` | `\App\Controllers\Web\Mkdt\PromoController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/mkdt/promo/add` | `Explicit` | `PromoController::add` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/mkdt/promo/edit` | `Explicit` | `PromoController::edit` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/mkdt/promo/edit/(:num)` | `Explicit` | `PromoController::edit/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/mkdt/promo/remove` | `Explicit` | `PromoController::remove` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/mkdt/promo/remove/(:num)` | `Explicit` | `PromoController::remove/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/laporan/booking-akad` | `Explicit` | `\App\Controllers\Web\Mkdt\BookingAkadReportController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/laporan/booking-akad/summary` | `Explicit` | `BookingAkadReportController::summary` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/laporan/booking-akad/detail` | `Explicit` | `BookingAkadReportController::detail` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/list-stock` | `Explicit` | `\App\Controllers\Web\Mkdt\StockController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/mkdt/si/save` | `Explicit` | `MkdtOperationController::saveSi` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/mkdt/batal/simpan` | `Explicit` | `MkdtOperationController::simpanBatal` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/mkdt/saveSI` | `Explicit` | `MkdtOperationController::saveSi` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/mkdt/savesi` | `Explicit` | `MkdtOperationController::saveSi` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/mkdt/simpan_batal` | `Explicit` | `MkdtOperationController::simpanBatal` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |

### B. Public PHP Services (Backend Contract Antar-Modul)
#### `MkdtHistoryService.php`
- `actionLabel(string $action)`
- `log(int $idKavling, ?int $idMkdt, string $action, string $summary, ?array $oldData = null, ?array $newData = null, ?int $actorId = null, array $metadata = [])`
- `getConsumerReplacementSnapshots(int $idMkdt)`
- `getConsumerReplacementHistory(int $idMkdt, int $idKavling)`
- `getHistory(int $idKavling, int $limit = 10, int $offset = 0)`
- `buildSetHargaSummary(?array $old, array $new, ?string $pricelistLabel = null)`
- `buildKonsumenSummary(?object $oldMkdt, array $kons, array $mk, bool $isNew)`
- `buildStatusSummary(?object $old, array $new, array $perintahBangun = [])`
- `buildTurunPembangunanSummary(?array $old, array $new)`
- `buildStandingInstructionSummary(array $items)`
- `buildBatalSummary(array $data)`
#### `MkdtSettlementService.php`
- `synchronize(int $idMkdt)`
#### `MkdtPricingService.php`
- `updateHargaNetAjb(int $idMkdt, float $hargaNetAjb)`
#### `MkdtFinancialBreakdownService.php`
- `targets(array|object $mkdt)`
- `validTurunKpr(array|object $mkdt)`
- `progress(float $target, float $paid)`
- `umProgress(float $rawUm, float $paidUm)`
- `posisiKonsumenProgress(array|object $row)`
- `hasFinancialChanges(?object $old, array $new)`
- `validateContractAndSchedule(array $mkdt, array $schedules)`
- `validatePaymentAllocation(int $idMkdt, array $allocations, float $headerNominal)`
#### `MkdtFinancialReconciliationService.php`
- `audit(?int $idMkdt = null)`
- `apply(array $manifest, ?int $actorId = null)`
#### `PosisiKonsumenService.php`
- `getIndexData(?string $status, int $userId, array $userGroups, ?int $idProyek = null)`
- `userHasProjectAccess(?object $proyek, int $userId)`
- `getRawDataTables(array $params, ?string $status = null)`
- `calculateBatalAmounts(object $row)`
- `getRawDataTablesBatal(array $params)`
- `exportPoskon(string $tipe, string $status, array $filters, int $userId)`
- `sanitizeExportToken(string $token)`
- `getExportProgress(string $token)`
- `writeExportProgress(?string $token, int $percent, string $stage, string $message, bool $done = false)`
- `getDataTable($request, $status = null)`
- `getDataTablesBatal($request)`
- `getRiwayatExport($id_proyek, $status)`
- `insertRiwayatExport($data)`
- `format_tgl($tgl)`
- `is_active($id, $texts, $textf)`
#### `KonsumenService.php`
- `upsert(?int $idKonsumen, array $data)`
- `getKonsumenTransaksi($id_mkdt, $select = [])`
- `getByIDKavling($id_kavling)`
#### `NupService.php`
- `getListByProyek(int $idProyek, ?string $search = null)`
- `getDetail(int $idMkdt)`
- `saveNup(array $post, array $files, int $actorId)`
- `pullToNup(array $post, ?UploadedFile $fileLampiran, int $actorId)`
- `cancelNup(array $input, ?UploadedFile $suratBatalFile, int $actorId, array $userGroupIds = [])`
- `getKavlingOptions(int $idProyek, ?string $search = null, ?int $currentIdKavling = null, ?int $lastIdKavling = null, ?string $filterHargaJual = null)`
- `getFormattedKavlingHistory(int $idMkdt = 0, int $idKavling = 0)`
#### `PromoService.php`
- `getIndexData()`
- `getDataTables(array $params, bool $raw = false)`
- `getAll(?int $idProyek = null, string $search = '', bool $raw = false)`
- `getOne(int $id)`
- `create(array $input, int $actorId)`
- `update(int $id, array $input, int $actorId)`
- `deactivate(int $id, int $actorId)`
- `formatDate(?string $tgl)`
- `statusBadge($id, string $activeText, string $inactiveText)`
- `cleanNumeric(mixed $value)`
#### `BookingAkadReportService.php`
- `getAvailableYears(int $idProyek)`
- `getSummary(int $idProyek, int $yearA, ?int $yearB = null)`
- `getDetail(int $idProyek, array|int $requestOrYear, ?int $month = null, ?string $category = null, array $dataTable = [])`
- `monthLabel(int $month)`
- `resolveStatusBadge(string $status)`
- `resolveStatusTerakhir(array $row)`
- `resolveTanggalStatusTerakhir(array $row, string $status)`
- `resolveCatatanMkdt(array $row)`
- `formatDate(?string $date)`
#### `StockService.php`
- `getIndexData()`
- `getListStock(array $params, bool $raw = false)`
- `formatTanggal(?string $tgl)`
- `formatDateTime(?string $datetime)`
#### `StandingInstructionService.php`
- `getByKavling(int $idKavling)`
- `save(int $idKavling, array $items, array $uploadedFiles, int $actorId)`
#### `BatalBookingService.php`
- `cleanNumeric(mixed $value)`
- `getDetail(int $idMkdt)`
- `cancelBooking(array $input, ?UploadedFile $suratBatalFile, int $actorId, array $userGroupIds)`

## File Inventory
### Controllers (9)
- `app/Controllers/Web/Mkdt/PosisiKonsumenController.php` (38 baris, 1 public methods: `index($status = null)`)
- `app/Controllers/Api/Mkdt/PosisiKonsumenController.php` (212 baris, 7 public methods: `meta()`, `getDataTables($status = null)`, `getDataTablesAkad()`, `getDataTablesBatal()`, `exportPoskon($tipe = 'xlsx', $status = 'aktif')`, `exportProgress(string $token = '')`, `getRiwayatExport($status = 'Aktif')`)
- `app/Controllers/Api/Mkdt/NupController.php` (310 baris, 7 public methods: `list()`, `detail()`, `save()`, `pull()`, `cancel()`, `kavlingOptions()`, `kavlingHistory()`)
- `app/Controllers/Web/Mkdt/PromoController.php` (33 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Mkdt/PromoController.php` (206 baris, 7 public methods: `meta()`, `getDataTable()`, `getAll()`, `getOne($id = null)`, `add()`, `edit($id = null)`, `remove($id = null)`)
- `app/Controllers/Web/Mkdt/BookingAkadReportController.php` (49 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Mkdt/BookingAkadReportController.php` (81 baris, 2 public methods: `summary()`, `detail()`)
- `app/Controllers/Web/Mkdt/StockController.php` (27 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Mkdt/MkdtOperationController.php` (219 baris, 6 public methods: `meta()`, `getListStock()`, `getSi()`, `saveSi()`, `getBatal()`, `simpanBatal()`)

### Services (13)
- `app/Services/Mkdt/MkdtHistoryService.php` (316 baris, 11 public methods)
- `app/Services/Mkdt/MkdtSettlementService.php` (48 baris, 1 public methods)
- `app/Services/Mkdt/MkdtPricingService.php` (33 baris, 1 public methods)
- `app/Services/Mkdt/MkdtFinancialBreakdownService.php` (348 baris, 8 public methods)
- `app/Services/Mkdt/MkdtFinancialReconciliationService.php` (275 baris, 2 public methods)
- `app/Services/Mkdt/PosisiKonsumenService.php` (1198 baris, 15 public methods)
- `app/Services/Mkdt/KonsumenService.php` (62 baris, 3 public methods)
- `app/Services/Mkdt/NupService.php` (714 baris, 7 public methods)
- `app/Services/Mkdt/PromoService.php` (492 baris, 10 public methods)
- `app/Services/Mkdt/BookingAkadReportService.php` (788 baris, 9 public methods)
- `app/Services/Mkdt/StockService.php` (173 baris, 4 public methods)
- `app/Services/Mkdt/StandingInstructionService.php` (190 baris, 2 public methods)
- `app/Services/Mkdt/BatalBookingService.php` (270 baris, 3 public methods)

### Repositories (9)
- `app/Repositories/Mkdt/MkdtHistoryRepository.php` (55 baris, 4 public methods: `hasTable()`, `insert(array $fields)`, `countByKavling(int $idKavling)`, `getByKavling(int $idKavling, int $limit, int $offset)`)
- `app/Repositories/Mkdt/PosisiKonsumenRepository.php` (815 baris, 22 public methods: `updateHargaNetAjb(int $idMkdt, float $hargaNetAjb)`, `getBaseQuery($status = "Booking")`, `getQueryBatal()`, `getRiwayatExport($id_proyek, $status)`, `insertRiwayatExport($data)`, `getFirstProyek()`, `getProyekById(int $idProyek)`, `getClustersByProyek(int $idProyek)`, `getJalansByProyek(int $idProyek)`, `getPphList()`, `getPpnList()`, `getLiKeu()`, `getConfigShapeMap()`, `getHakAksesByUser(int $userId, ?string $namaHak = null)`, `normalizeStatusKavling(?string $statusKavling)`, `applyStatusKavlingFilter(BaseBuilder $builder, string $statusKavling)`, `getRawDataTables(array $params, ?string $status = null)`, `getRawDataTablesBatal(array $params)`, `applyBaseFilters(BaseBuilder $builder, array $params, bool $applyDefaultStatusKavling = true)`, `applyBaseSearch(BaseBuilder $builder, string $search)`, `applyBatalFilters(BaseBuilder $builder, array $params)`, `applyBatalSearch(BaseBuilder $builder, string $search)`)
- `app/Repositories/Mkdt/KonsumenRepository.php` (60 baris, 1 public methods: `getKonsumenTransaksi(int $idMkdt, $select = [])`)
- `app/Repositories/Mkdt/NupRepository.php` (456 baris, 11 public methods: `getNupListByProyek(int $idProyek, ?string $search = null)`, `getNupDetail(int $idMkdt, bool $lock = false)`, `getKavlingRow(int $idKavling, bool $lock = false)`, `getKavlingLabel(?int $idKavling)`, `getProyekIdByKavling(?int $idKavling)`, `getKavlingOptionsForTransfer(int $idProyek, ?string $search = null, ?int $currentIdKavling = null, ?int $lastIdKavling = null, ?string $filterHargaJual = null)`, `insertKavlingHistory(array $data)`, `getKavlingHistory(int $idMkdt = 0, int $idKavling = 0)`, `isNoNupExists(string $noNup, int $idProyek, int $excludeIdMkdt = 0)`, `updateBatalNup(int $idMkdt, array $data)`, `generateNextNupNumber(int $idProyek)`)
- `app/Repositories/Mkdt/PromoRepository.php` (201 baris, 7 public methods: `getProyekList()`, `getDataTables(array $params)`, `getAll(?int $idProyek = null, string $search = '')`, `getById(int $id)`, `insert(array $fields)`, `updateById(int $id, array $fields)`, `deactivate(int $id, int $actorId, string $timestamp)`)
- `app/Repositories/Mkdt/BookingAkadReportRepository.php` (679 baris, 8 public methods: `getAvailableYears(int $idProyek)`, `getAvailableYearBounds(int $idProyek)`, `getMonthlyBookingTotals(int $idProyek, array $years)`, `getMonthlyAkadTotals(int $idProyek, array $years)`, `getMonthlyStatusTotals(int $idProyek, array $years)`, `getMonthlySummaryTotals(int $idProyek, array $years)`, `getSummary(int $idProyek, int $year)`, `getDetailRows(int $idProyek, int $year, int $month, string $category, array $dataTable = [])`)
- `app/Repositories/Mkdt/StockRepository.php` (163 baris, 1 public methods: `getStockListDataTables(array $params)`)
- `app/Repositories/Mkdt/StandingInstructionRepository.php` (100 baris, 6 public methods: `getByKavling(int $idKavling)`, `getSiListIdBySiId(int $idSi)`, `getListSiNameById(int $idListSi)`, `getKavlingMkdtId(int $idKavling)`, `insertSi(array $data)`, `updateSi(int $idSi, array $data)`)
- `app/Repositories/Mkdt/BatalBookingRepository.php` (88 baris, 5 public methods: `getMkdtDetailForBatal(int $idMkdt)`, `getMkdtRawById(int $idMkdt)`, `getPembayaranLogsByMkdt(int $idMkdt)`, `getProyekIdByKavling(int $idKavling)`, `updateMkdtBatal(int $idMkdt, array $data)`)

### Models (3)
- `app/Models/MkdtModel.php`
- `app/Models/KonsumenModel.php`
- `app/Models/MkdtKavlingHistoryModel.php`

### Views (3 folder)
- `app/Views/kavling` (4 file: `list-kavling-akad.php`, `list-kavling-batal.php`, `list-kavling.php`, `list-stock.php`)
- `app/Views/promo` (1 file: `index.php`)
- `app/Views/laporan` (4 file: `booking-akad.php`, `cash-in-out-kavling.php`, `cash-in.php`, `hasil-akad.php`)

### JavaScript (2 file)
- `public/assets/js/siteplan/mkdt.js` (3667 baris)
- `public/assets/js/laporan-booking-akad.js` (714 baris)

### Zero-Downtime Shims (19 file)
- `app/Controllers/Mkdt.php`
- `app/Controllers/PosisiKonsumen.php`
- `app/Controllers/Promo.php`
- `app/Controllers/Api/NupController.php`
- `app/Controllers/Web/BookingAkadReportController.php`
- `app/Controllers/Api/BookingAkadReportController.php`
- `app/Services/MkdtHistoryService.php`
- `app/Services/MkdtSettlementService.php`
- `app/Services/MkdtFinancialBreakdownService.php`
- `app/Services/MkdtFinancialReconciliationService.php`
- `app/Services/PosisiKonsumenService.php`
- `app/Services/KonsumenService.php`
- `app/Services/NupService.php`
- `app/Services/BookingAkadReportService.php`
- `app/Repositories/MkdtHistoryRepository.php`
- `app/Repositories/PosisiKonsumenRepository.php`
- `app/Repositories/KonsumenRepository.php`
- `app/Repositories/NupRepository.php`
- `app/Repositories/BookingAkadReportRepository.php`

## Key Functions
- **Controllers:**
  - `App\Controllers\Web\Mkdt\BookingAkadReportController`:
    - `index()`: Menginisialisasi dan merender tampilan utama laporan Booking & Akad tahunan (`app/Views/laporan/booking-akad.php`) dengan proteksi otorisasi `MenuAccessService::canAccessUrl()` berdasarkan role pengguna, mendeteksi proyek aktif via `ActiveProyekService`, dan menyediakan daftar tahun transaksi yang tersedia.
  - `App\Controllers\Api\Mkdt\BookingAkadReportController`:
    - `summary()`: Endpoint JSON POST `/api/laporan/booking-akad/summary` untuk menyajikan ringkasan matriks agregasi bulanan (12 bulan) untuk single year maupun komparasi 2 tahun, mencakup 6 status transaksi resmi dan konversi cohort riil berbasis `uniq_id`.
    - `detail()`: Endpoint JSON POST `/api/laporan/booking-akad/detail` untuk melayani server-side DataTables rincian transaksi kavling per bulan dan kategori status dengan payload 7 kolom terstruktur dan token CSRF terbaru.
  - `App\Controllers\Api\Mkdt\NupController`: Endpoint terstruktur untuk listing, detail, simpan, pull transaksi ke NUP, opsi kavling, dan histori pemindahan kavling (`/api/nup/*`).
  - `App\Controllers\Mkdt` (**Zero-Downtime Legacy Shim**, terdaftar di `ModuleCatalog::MODULES['MKDT']['shims']`):
    - `@deprecated` Opsi A endpoints (`get_data_by_id()`, `save()`, `set_harga()`, `export_xlsx()`) & `@deprecated` orphan public helpers (`if_where()`, `format_tgl()`, `is_active()`): menulis `log_message('warning', 'DEPRECATED_MKDT_HIT: ...')` untuk observasi log sebelum penghapusan permanen pada follow-up, serta `@deprecated` internal helper `num()`.
    - `@deprecated` `list_stock()` -> mendelegasikan ke `App\Controllers\Web\Mkdt\StockController::index()`.
    - `@deprecated` `getListStock()`, `getsi()`, `saveSI()`, `batal_mkdt()`, `simpan_batal()` -> mendelegasikan ke `App\Controllers\Api\Mkdt\MkdtOperationController` (`getListStock()`, `getSi()`, `saveSi()`, `getBatal()`, `simpanBatal()`).
  - `App\Controllers\Web\Mkdt\StockController`:
    - `index()`: Thin Web Controller (`GET /list-stock`) yang memanggil `StockService::getIndexData()` dan merender `template` dengan view `kavling/list-stock` serta konteks proyek aktif untuk modal `siteplan/mkdt`.
  - `App\Controllers\Api\Mkdt\MkdtOperationController` (`extends BaseApiController`):
    - `meta()`: Mengembalikan metadata operasi MKDT (`proyek`, `active_proyek_id`, `title`, `user_group_ids`, `is_keuangan`) via `GET|POST /api/mkdt/operations/meta`.
    - `getListStock()`: Melayani server-side DataTables daftar kavling stock (`GET|POST /api/mkdt/stock/list` & legacy `/mkdt/getListStock`, `/mkdt/getliststock`) dalam dual-mode (`?format=raw` -> JSON bersih via `isRawFormat()` dengan penanda `// TODO(full-json)`; default -> payload DataTables legacy + CSRF token).
    - `getSi()` & `saveSi()`: Mengambil (`GET|POST /api/mkdt/si` & `/mkdt/getsi`) dan menyimpan (`POST /api/mkdt/si/save` & `/mkdt/saveSI`, `/mkdt/savesi`) multi-row Standing Instruction per kavling dalam dual-mode (`?format=raw` -> JSON terstruktur 422 saat validasi gagal).
    - `getBatal()` & `simpanBatal()`: Mengambil detail pembatalan (`GET|POST /api/mkdt/batal/detail` & `/mkdt/batal_mkdt`) beserta `surat_batal_access_url` dan menyimpan pembatalan booking (`POST /api/mkdt/batal/simpan` & `/mkdt/simpan_batal`) dalam dual-mode (`?format=raw` -> JSON 404/422 terstruktur).
  - `App\Controllers\Web\Mkdt\PosisiKonsumenController`:
    - `index($status = null)`: Thin Web Controller yang memanggil `PosisiKonsumenService::getIndexData()` (membawa `user_id` & daftar role Myth/Auth) dan merender `template` dengan view `kavling/list-kavling`, `kavling/list-kavling-akad`, atau `kavling/list-kavling-batal`.
  - `App\Controllers\Api\Mkdt\PosisiKonsumenController` (`extends BaseApiController`):
    - `meta()`: Mengembalikan metadata awal Posisi Konsumen (`proyek`, `active_proyek_id`, `pph`, `ppn`, `li_keu`, `conf`, `has_akses`, `list`, `status_options`, `status_kavling_options` [`semua`, `aktif`, `indent`, `akad`, `ajb_indent`], `bulan_field_options`) dalam format JSON terstruktur (`GET|POST /api/mkdt/posisi-konsumen/meta`).
    - `getDataTables($status = null)` & `getDataTablesAkad()`: Melayani server-side DataTables Posisi Konsumen Aktif/Booking dan Akad dalam dual-mode (`?format=raw` -> `RAW_JSON_READY` dengan penanda `// TODO(full-json)` pada `isRawRequest()`; default -> payload DataTables legacy). Mendukung parameter `status_kavling` (`semua` | `aktif` | `indent` | `akad` | `ajb_indent`, plus alias legacy `'booking'` -> `'aktif'`) sambil mempertahankan alur legacy `akad`/`akad_indent` jika `status_kavling` tidak dikirim.
    - `getDataTablesBatal()`: Melayani server-side DataTables Posisi Konsumen Batal dalam dual-mode (`?format=raw` -> `getRawDataTablesBatal()`; default -> `getDataTablesBatal()` legacy).
    - `exportPoskon($tipe = 'xlsx', $status = 'aktif')`: Mengekspor PDF/XLSX Posisi Konsumen via `PosisiKonsumenService::exportPoskon()` dengan dukungan payload filter penuh (`id_proyek`, `id_cluster`, `id_jalan`, `status_kavling`, `bulan_field`, `bulan`, `tahun`, `sp3k`, `wawancara`, `search`, `export_token`) dan respon JSON terstruktur (HTTP 422 pada mode raw atau `{status: 'error'}` pada mode legacy bila `id_proyek` tidak tersedia).
    - `exportProgress(string $token = '')`: Endpoint `GET /api/mkdt/posisi-konsumen/export/progress/(:segment)` (`RAW_JSON_READY`) untuk polling real-time progress export berbasis file cache tanpa PHP Session lock (mengembalikan `token`, `percent`, `stage`, `message`, `done`, dan HTTP 422 bila token tidak valid).
    - `getRiwayatExport($status = 'Aktif')`: Mengambil maksimal 20 riwayat ekspor terbaru per proyek dan status (`GET|POST /api/mkdt/posisi-konsumen/riwayat/(:segment)` dan `POST /riwayat/poskon/(:segment)`).
  - `App\Controllers\PosisiKonsumen`: **Zero-Downtime Legacy Delegator Shim** (`@deprecated`):
    - `initController()`: Meneruskan `RequestInterface`, `ResponseInterface`, dan `LoggerInterface` ke `Web\Mkdt\PosisiKonsumenController` serta `Api\Mkdt\PosisiKonsumenController` (0 layer violations).
    - Mendelegasikan `index()`, `getDataTables()`, `getDataTablesAkad()`, `getDataTablesBatal()`, `exportPoskon()`, `getRiwayatExport()`, serta `exportPoskonPdf()` / `exportPoskonXlsx()` (kini mengarah ke `Api\Mkdt\PosisiKonsumenController::exportPoskon()`, memperbaiki bug pemanggilan method `PrintService` legacy yang tidak ada), serta mempertahankan helper `@deprecated` (`format_tgl()`, `is_active()`).
  - `App\Controllers\Web\Mkdt\PromoController`:
    - `index()`: Merender halaman web daftar Promo (`app/Views/promo/index.php`) dengan data proyek dari `PromoService::getIndexData()`.
  - `App\Controllers\Api\Mkdt\PromoController` (`extends BaseApiController`):
    - `meta()`: Mengembalikan metadata awal Promo (daftar proyek, `active_proyek_id`, `status_options`) dalam format JSON terstruktur (`GET|POST /api/mkdt/promo/meta`).
    - `getDataTable()`: Melayani server-side DataTables Promo dalam dual-mode (`?format=raw` -> `RAW_JSON_READY` dengan penanda `// TODO(full-json)`; default -> payload DataTables 13 kolom legacy + CSRF token).
    - `getAll()`: Mengambil seluruh daftar Promo terfilter proyek/pencarian (dual-mode `?format=raw` vs legacy).
    - `getOne($id = null)`: Mengambil detail satu Promo berdasarkan ID (mendukung param `id`, `id_promo`, dan legacy `id_cluster`), mengembalikan JSON 422/404 tanpa HTML exception.
    - `add()`, `edit($id = null)`, `remove($id = null)`: Endpoint mutasi CRUD & soft-deactivate Promo dengan delegasi ke `PromoService` dan respon JSON terstruktur (422/404 saat error di mode raw).
  - `App\Controllers\Promo`: **Zero-Downtime Legacy Delegator Shim** (`@deprecated`):
    - `initController()`: Meneruskan `RequestInterface`, `ResponseInterface`, dan `LoggerInterface` ke `Web\Mkdt\PromoController` serta `Api\Mkdt\PromoController` (0 layer violations).
    - Mendelegasikan `index()`, `getDataTable()`, `getAll()`, `getOne()`, `add()`, `edit()`, `remove()` ke controller kanonik, serta mempertahankan helper `@deprecated` (`if_where()`, `is_active()`, `format_tgl()`).
- **Services:**
  - `App\Services\Mkdt\BookingAkadReportService`:
    - `CATEGORIES` & `STATUS_BADGE_MAP`: Konstanta 6 status transaksi resmi (`booking`, `wawancara`, `sp3k`, `batal`, `akad_indent`, `akad_ajb`) dan pemetaan badge visual semantik (`Batal => danger`, `Akad AJB => success`, `Akad Indent => info`, `SP3K => primary`, `Wawancara => warning`, `NUP => info`, `Booking => secondary`).
    - `getAvailableYears(int $idProyek)`: Mengambil rentang daftar tahun yang tersedia dari batas tahun seluruh tanggal aktivitas transaksi (`booking_tgl`, `wawancara_tgl`, `sp3k_tgl`, `akad_indent_tgl`, `akad_tgl`, dan tanggal batal) pada proyek aktif dengan guard aman `> '1970-01-01'`.
    - `getSummary(int $idProyek, int $yearA, ?int $yearB = null)`: Agregasi matriks bulanan 12 bulan untuk 6 kategori status transaksi, menghitung rasio konversi cohort riil per bulan dan total tahunan berbasis transaksi unik (`mkdt.uniq_id`) dengan pembatasan [0.0%, 100.0%], serta mendukung komparasi 2 tahun side-by-side.
    - `getDetail(int $idProyek, array|int $requestOrYear, ?int $month = null, ?string $category = null, array $dataTable = [])`: Server-side DataTables provider dengan normalisasi parameter, pagination, searching multi-kolom (termasuk `no_nup`), sorting (termasuk kolom ke-6 / index 5 `catatan_mkdt`), dan pemformatan data baris 7 kolom terstruktur via `formatDetailRow()` (termasuk field NUP `no_nup`, `is_nup`, `is_from_nup`, `nup_source`, dan `alamat_kavling = 'Belum Pilih Kavling'` saat `id_kavling <= 0`).
    - `normalizeDataTableRequest(array $request)`: Normalisasi request DataTables dengan pemetaan sorting kolom ke-6 (index 5) ke `booking_akad.catatan_mkdt` dan alias nama mapping.
    - `resolveStatusBadge(string $status)`: Normalisasi label status (`Sp3k` -> `SP3K`, `Akad Ajb` -> `Akad AJB`, `Nup` -> `NUP`) dan mengembalikan class/token badge dari `STATUS_BADGE_MAP`.
    - `resolveStatusTerakhir(array $row)`: Menentukan status transaksi terakhir mengikuti hierarki `Batal > NUP > Akad AJB > Akad Indent > SP3K > Wawancara > Booking` (sehingga NUP tarikan dengan histori `wawancara`/`sp3k` tetap terklasifikasi `NUP` selama bukan `Batal`).
    - `resolveTanggalStatusTerakhir(array $row, string $status)`: Menentukan tanggal milestone status terakhir sesuai status aktif dengan fallback kandidat tanggal valid (`firstValidDate()`) serta dukungan alias `akad_tgl`/`tgl_akad`, dan cabang `NUP` (`booking_tgl` -> `nup_at` -> `updated_at`).
    - `isValidDate(?string $date)`, `hasValidSp3kNo(?string $sp3kNo)`, & `firstValidDate(?string ...$candidates)`: Helper internal untuk memvalidasi tanggal (`> '1970-01-01'` dan bukan zero-date), memvalidasi nomor SP3K (`!= ''` dan `!= '-'`), serta memilih tanggal valid pertama dari kandidat fallback (`stage_tgl` -> `booking_tgl` -> `updated_at`).
    - `resolveCatatanMkdt(array $row)`: Mengambil keterangan/catatan transaksi bertingkat dari `mkdt`; saat status aktif `NUP` (non-batal), memprioritaskan `catatan_nup` -> `keterangan` -> `keterangan_status` -> `-`, sedangkan status lain memprioritaskan `keterangan_batal` -> `keterangan` -> `keterangan_status` -> `catatan_nup` -> `-`.
    - `formatDate(?string $date)`: Sanitasi dan format tanggal aman (`d-m-Y` atau `-` untuk zero-date/NULL).
    - `monthLabel(int $month)`: Label nama bulan bahasa Indonesia standar (Januari - Desember).
  - `App\Services\Mkdt\MkdtHistoryService`: Pencatatan log histori kavling, consumer replacement snapshots, dan build summary status/perubahan (termasuk audit trail perubahan `akad_indent_tgl` serta pembedaan label `Akad AJB` vs `Akad Indent`).
  - `App\Services\Mkdt\MkdtSettlementService`: Sinkronisasi status pelunasan transaksi MKDT.
  - `App\Services\Mkdt\MkdtPricingService`: Kontrak publik tipis (`__construct(?BaseConnection $db = null, ?PosisiKonsumenRepository $repo = null)`, `updateHargaNetAjb(int $idMkdt, float $hargaNetAjb): bool`) untuk pembaruan `mkdt.harga_net_ajb` oleh modul eksternal (`SalesExternalService`) tanpa membuka transaksi DB baru agar tetap atomik dalam transaksi pemanggil.
  - `App\Services\Mkdt\MkdtFinancialBreakdownService`: Validasi breakdown finansial kavling, target, progress pembayaran, dan jadwal angsuran.
  - `App\Services\Mkdt\MkdtFinancialReconciliationService`: Audit dan rekonsiliasi data transaksi finansial MKDT.
  - `App\Services\Mkdt\PosisiKonsumenService`:
    - `getIndexData(?string $status, int $userId, array $userGroups)`: Menyusun data view web & metadata `/api/mkdt/posisi-konsumen/meta` dengan resolusi proyek aktif via `ActiveProyekService::resolveAndGet()` (fallback `getFirstProyek()`), daftar PPh/PPN/item keuangan/config shape, checklist sub-item, `status_options`, `status_kavling_options` (`semua`: Semua Status, `aktif`: Kavling Aktif, `indent`: Akad Indent, `akad`: Akad AJB, `ajb_indent`: Akad AJB & Indent), dan hak akses proyek/legal/update tanggal pembangunan.
    - `userHasProjectAccess(?object $proyek, int $userId)`: Memeriksa keanggotaan `userId` pada daftar `proyek.id_users`.
    - `getRawDataTables(array $params, ?string $status = null)` & `getRawDataTablesBatal(array $params)`: Payload DataTables JSON terstruktur bebas HTML untuk mode `?format=raw` (`items`/`data`, `recordsTotal`, `recordsFiltered`, `row_payload`); `getRawDataTables()` meneruskan parameter `status_kavling` (`semua` | `aktif` | `indent` | `akad` | `ajb_indent`, plus alias `'booking'` -> `'aktif'`) ke `PosisiKonsumenRepository`.
    - `exportPoskon(string $tipe, string $status, array $filters, int $userId)`: Orkestrasi ekspor PDF/XLSX via `PrintService` dengan meneruskan filter aktif penuh & `$progressToken`, menuliskan progress (`5%` init, `95%` saving_history, `100%` done/error), dan mencatat riwayat ekspor ke tabel `riwayat_export_poskon`.
    - `sanitizeExportToken(string $token)`, `getExportProgress(string $token)`, & `writeExportProgress(?string $token, int $percent, string $stage, string $message, bool $done = false)`: Pengelolaan progress export real-time secara atomik di `WRITEPATH . 'cache/export_progress_<token>.json'` (tanpa PHP Session lock agar polling tidak terblokir).
    - `getDataTable($request, $status = null)`, `getDataTablesBatal($request)`, `getRiwayatExport($id_proyek, $status)`, `insertRiwayatExport($data)`, `format_tgl($tgl)`, `is_active($id, $texts, $textf)`: Business logic DataTables legacy posisi konsumen (Booking, Akad, Batal). `getDataTable()` mengevaluasi `status_kavling` (`semua` | `aktif` | `indent` | `akad` | `ajb_indent`, plus alias `'booking'` -> `'aktif'`) via `normalizeStatusKavling()` + `applyStatusKavlingFilter()` (mengabaikan `akad`/`akad_indent` legacy saat `status_kavling` valid diberikan, atau mempertahankan alur legacy bila tidak dikirim), dukungan filter acuan waktu `bulan_field == 'indent'` (terhadap `mkdt.akad_indent_tgl`), rendering kolom `TGL AKAD` eksklusif (`AJB: <tgl>` / `Indent: <tgl>` / `-`), dan riwayat ekspor.
    - `renderPoskonActionHtml(object $row, string $rowEncoded)` (`private`, L227–266): Merender cell tombol aksi DataTables legacy (`getDataTable()` untuk `/list-kavling` & `/list-kavling/akad`, serta `getDataTablesBatal()`); trigger dropdown `"Aksi"` diperbarui menjadi tombol ikon titik 3 vertikal `.poskon-action-menu-btn` (`<i class="fa fa-ellipsis-v"></i>`) tanpa mengubah kontrak raw JSON `getRawDataTables()`.
  - `App\Services\Mkdt\KonsumenService`: Upsert master data konsumen dan query relasi konsumen transaksi (`__construct` mendukung DI opsional; `getKonsumenTransaksi()` dan `getByIDKavling()` dilengkapi null/non-positive guard & `! empty($kaVling->id_mkdt)` agar aman saat kavling belum memiliki konsumen / `id_mkdt = null`).
  - `App\Services\Mkdt\NupService`: Manajemen siklus NUP, transfer kavling, validasi nomor NUP unik per proyek, penyimpanan `id_sales`/`sales`/`keterangan_sales`, integrasi `CalonKonsumenService::markPulled()` saat `saveNup()` menarik calon konsumen ke NUP, dan lampiran berkas.
  - `App\Services\Mkdt\PromoService`:
    - `getIndexData()`: Menyediakan daftar proyek, `active_proyek_id`, dan opsi status (`Aktif`/`Tidak Aktif`) untuk halaman web Promo maupun endpoint `/api/mkdt/promo/meta`.
    - `getDataTables(array $params, bool $raw = false)`: Logika bisnis server-side DataTables Promo dalam dual-mode (`$raw = true` -> array asosiatif bersih `items`/`data` tanpa HTML; `$raw = false` -> 13 kolom legacy dengan badge & tombol aksi).
    - `getAll(?int $idProyek = null, string $search = '', bool $raw = false)`: Mengambil seluruh daftar Promo terfilter proyek & pencarian dalam dual-mode.
    - `getOne(int $id)`, `create(array $input, int $actorId)`, `update(int $id, array $input, int $actorId)`, `deactivate(int $id, int $actorId)`: Validasi CI4 (`nama_promo` required max 255, `id_proyek`), normalisasi payload & tanggal, serta orkestrasi CRUD + soft-deactivate (`status = 0`).
    - `formatDate(?string $tgl)` (safe zero-date guard `0000-00-00` -> `-`), `statusBadge($id, string $activeText, string $inactiveText)`, & `cleanNumeric(mixed $value)` (sanitasi format ribuan koma/titik).
  - `App\Services\Mkdt\StockService`:
    - `getIndexData()`: Menyediakan konteks halaman `kavling/list-stock` dan proyek aktif via `ActiveProyekService::resolveAndGet()`.
    - `getListStock(array $params, bool $raw = false)`: Menyusun payload DataTables daftar kavling stock dalam dual-mode (`$raw = true` -> JSON terstruktur bebas HTML; `$raw = false` -> baris legacy lengkap dengan `terakhir_diperbarui` dan format tanggal aman `formatTanggal()` / `formatDateTime()`).
  - `App\Services\Mkdt\StandingInstructionService`:
    - `getByKavling(int $idKavling)`: Mengambil daftar Standing Instruction per kavling dan menyisipkan signed/access URL berkas via `FileAccessService::addAccessUrlsToRows($rows, 'si')`.
    - `save(int $idKavling, array $items, array $uploadedFiles, int $actorId)`: Validasi input & tanggal SI, upload berkas ke `uploads/si/{Ymd}/` via `FileAccessService::storeAs()` sebelum transaksi DB (`transStart`/`transComplete`), insert/update tabel `si`, serta pencatatan audit trail via `MkdtHistoryService::log()` (`ACTION_STANDING_INSTRUCTION`).
  - `App\Services\Mkdt\BatalBookingService`:
    - `cleanNumeric(mixed $value)`: Sanitasi angka aman dari pemisah ribuan.
    - `getDetail(int $idMkdt)`: Mengambil detail pembatalan booking, menghitung ulang total biaya (`uang_muka`, `biaya_biaya`) dan total sudah bayar dari `log_pembayaran`, serta menyertakan `surat_batal_access_url` via `FileAccessService::accessUrl('mkdt_surat_batal', $idMkdt)` (perbaikan bug `batal_mkdt`).
    - `cancelBooking(array $input, ?UploadedFile $suratBatalFile, int $actorId, array $userGroupIds)`: Validasi `id_mkdt` & `id_kavling`, menyimpan file `surat_batal` ke `uploads/batal/{Ymd}/` via `FileAccessService::storeAs()` **sebelum** update DB (`updateMkdtBatal()` dalam transaksi DB — memperbaiki bug `simpan_batal` legacy yang dulu meng-update `mkdt` sebelum file di-upload), mencatat audit trail `MkdtHistoryService::log()` (`ACTION_BATAL_BOOKING`), mengirim notifikasi `NotificationEvent::BATAL_BOOKING`, serta mengembalikan `surat_batal_access_url`.
- **Repositories:**
  - `App\Repositories\Mkdt\BookingAkadReportRepository`:
    - `baseMkdtQuery(int $idProyek)` & `baseMkdtDetailQuery(int $idProyek)`: Menggunakan `LEFT JOIN` (`kavling`, `jalan`, `cluster`, `proyek`, serta `konsumen`, `tipe`, `hargajual`, `tipe thj` pada detail) dengan filter proyek `COALESCE(NULLIF(m.id_proyek, 0), cl.id_proyek) = $idProyek` agar baris NUP (`id_kavling IS NULL` / `0`) ikut terhitung di metrik Booking, cohort, dan modal detail.
    - `getAvailableYears(int $idProyek)`: Menghitung rentang tahun yang tersedia dari minimum dan maksimum bounds seluruh tanggal aktivitas transaksi, diapit minimal tahun berjalan - 1 hingga tahun berjalan.
    - `getAvailableYearBounds(int $idProyek)`: Query batas tahun minimum dan maksimum dari seluruh tanggal milestone menggunakan kondisi kualifikasi tahap (`wawancaraConditionSql()`, `sp3kConditionSql()`, `akadIndentConditionSql()`, `akadAjbConditionSql()`) dan ekspresi tanggal efektif (`stageDateSql()` serta `batalDateSql()`), dipagari kriteria `> '1970-01-01'`.
    - `getMonthlyStatusTotals(int $idProyek, array $years)`: Multi-metric SQL query untuk menghitung agregasi bulanan berdasarkan kondisi kualifikasi dan tanggal efektif masing-masing status (`booking` via `m.booking_tgl`, `wawancara` via `wawancaraConditionSql()` + `stageDateSql('m.wawancara_tgl')`, `sp3k` via `sp3kConditionSql()` + `stageDateSql('m.sp3k_tgl')`, `batal` via `batalDateSql()`, `akad_indent` via `akadIndentConditionSql()` + `stageDateSql('m.akad_indent_tgl')`, `akad_ajb` via `akadAjbConditionSql()` + `stageDateSql('m.akad_tgl')`), serta konversi kohort transaksi booking (`total_booking_cohort` dan `booking_converted_akad` via `akadAjbConditionSql() OR akadIndentConditionSql()`), dilengkapi safe zero-date filtering `> '1970-01-01'`.
    - `getMonthlySummaryTotals(int $idProyek, array $years)`: Alias untuk `getMonthlyStatusTotals()`.
    - `getSummary(int $idProyek, int $year)`: Adapter yang mengembalikan array asosiatif 12 bulan (1..12) dari data status totals untuk kemudahan konsumsi Service.
    - `getMonthlyBookingTotals(int $idProyek, array $years)` & `getMonthlyAkadTotals(int $idProyek, array $years)`: Query agregasi bulanan untuk backward compatibility.
    - `getDetailRows(int $idProyek, int $year, int $month, string $category, array $dataTable = [])`: Query detail transaksi unit kavling dan NUP (`LEFT JOIN`), penentuan status terakhir & tanggal status terakhir di SQL, filter safe zero-date, pencarian global DataTables (termasuk `booking_akad.no_nup`), dan pagination.
    - `compileDetailQuery(...)` & `addressSql()`: Menyeleksi `no_nup`, `nup_source`, `catatan_nup`, `nup_at`, menyelaraskan filter kategori modal detail 100% dengan metrik matriks, menerapkan hierarki `Batal > NUP > Akad AJB > Akad Indent > SP3K > Wawancara > Booking`, memprioritaskan `catatan_nup` saat status aktif `NUP` (non-batal), serta menghasilkan `alamat_kavling = 'Belum Pilih Kavling'` bila `id_kavling` kosong/`0`.
    - `wawancaraConditionSql()`, `sp3kConditionSql()`, `akadIndentConditionSql()`, `akadAjbConditionSql()`, & `stageDateSql(string $column)`: Helper ekspresi SQL terpusat untuk kondisi kualifikasi 5 kolom status non-batal dan fallback tanggal efektif tahap (`COALESCE(DATE($column), DATE(m.booking_tgl), DATE(m.updated_at), DATE(m.created_at))` dengan guard `> '1970-01-01'`).
  - `App\Repositories\Mkdt\MkdtHistoryRepository`: Query dan persistensi tabel histori aktivitas transaksi kavling.
  - `App\Repositories\Mkdt\PosisiKonsumenRepository`:
    - `__construct(?BaseConnection $db = null)` & `updateHargaNetAjb(int $idMkdt, float $hargaNetAjb): bool`: Mendukung injeksi koneksi transaksi/fixture serta memperbarui kolom `mkdt.harga_net_ajb` via Query Builder langsung (tanpa `MkdtModel` agar kompatibel lintas skema MySQL & SQLite test fixture).
    - `getBaseQuery($status = "Booking")`, `getQueryBatal()`, `getRiwayatExport($id_proyek, $status)`, `insertRiwayatExport($data)`: Query builder DataTables posisi konsumen aktif, akad, batal (termasuk seleksi kolom `mkdt.akad_indent_tgl`), dan log ekspor `riwayat_export_poskon`. `getBaseQuery($status)` hanya menerapkan `where('mkdt.status_mkdt', $status)` bila `$status !== null && $status !== ''` sehingga kompatibel baik untuk filter lintas status `status_kavling` maupun pemanggil legacy (`PrintService::exportPoskonPdf()`, `PrintService::exportPoskonXlsx()`, `list-kavling-akad.php`).
    - `normalizeStatusKavling(?string $statusKavling)` & `applyStatusKavlingFilter(BaseBuilder $builder, string $statusKavling)`: Normalisasi whitelist filter `status_kavling` (`semua` | `aktif` | `indent` | `akad` | `ajb_indent`, dengan alias legacy `'booking'` -> `'aktif'` dan default fallback `'aktif'`) dan penerapan query presisi pada `mkdt` (`semua`: `status_mkdt IN ('Booking', 'Akad')`; `aktif`: `status_mkdt IN ('Booking', 'Akad')`, `COALESCE(mkdt.akad, 0) = 0`, `COALESCE(mkdt.akad_indent, 0) = 0`; `indent`: `status_mkdt IN ('Booking', 'Akad')`, `COALESCE(mkdt.akad, 0) = 0`, `COALESCE(mkdt.akad_indent, 0) = 1`; `akad`: `status_mkdt IN ('Booking', 'Akad')`, `COALESCE(mkdt.akad, 0) = 1`; `ajb_indent`: `status_mkdt IN ('Booking', 'Akad')`, `COALESCE(mkdt.akad_indent, 0) = 1`).
    - `getFirstProyek()`, `getPphList()`, `getPpnList()`, `getLiKeu()`, `getConfigShapeMap()`, `getChecklistSubItemsWithGroup()`, `getHakAksesByUser(int $userId, ?string $namaHak = null)`: Query referensi metadata halaman & API Posisi Konsumen (menggantikan query langsung di controller legacy).
    - `getRawDataTables(array $params, ?string $status = null)`, `applyBaseFilters(BaseBuilder $builder, array $params, bool $applyDefaultStatusKavling = true)` (`public`), `applyBaseSearch(BaseBuilder $builder, string $search)` (`public`), & `getRawDataTablesBatal(array $params)`: Query paginated + search/filter server-side untuk endpoint DataTables mode `?format=raw` dan pemakaian ulang pada `Keuangan\PrintService` (`exportPoskonPdf()` & `exportPoskonXlsx()`), mendukung filter 5 status `status_kavling` dengan fallback penuh ke filter legacy `akad`/`akad_indent` bila `status_kavling` tidak dikirim.
  - `App\Repositories\Mkdt\KonsumenRepository`: Query master konsumen terkait transaksi MKDT.
  - `App\Repositories\Mkdt\NupRepository`: Query detail NUP, validasi nomor NUP, histori perpindahan kavling, dan opsi kavling transfer.
  - `App\Repositories\Mkdt\PromoRepository`:
    - `getProyekList()`: Mengambil daftar proyek (`id_proyek, nama_proyek`) untuk dropdown/filter Promo.
    - `getDataTables(array $params)` & `getAll(?int $idProyek = null, string $search = '')`: Query builder tabel `promo` join `proyek` + `users` (`add_by`/`edit_by`) dengan filter proyek & pencarian; menghapus anomali legacy `ClusterModel` pada `getAll()`.
    - `getById(int $id)`, `insert(array $fields)`, `updateById(int $id, array $fields)`, `deactivate(int $id, int $actorId, string $timestamp)`: Query detail dan persistensi tulis eksklusif ke tabel `promo`.
  - `App\Repositories\Mkdt\StockRepository`:
    - `getStockListDataTables(array $params)`: Query DataTables server-side untuk unit kavling dengan `progres_bangunan = 100` dan status belum terjual/batal (`status_mkdt = 'Batal'` atau `NULL`), mendukung scope lokasi (`id_jalan`, `id_cluster`, `id_proyek`), filter rentang tanggal (`tanggal_pembangunan`, `tanggal_selesai_pembangunan`), dan pencarian global.
  - `App\Repositories\Mkdt\StandingInstructionRepository`:
    - `getByKavling(int $idKavling)`, `getSiListIdBySiId(int $idSi)`, `getListSiNameById(int $idListSi)`, `getKavlingMkdtId(int $idKavling)`, `insertSi(array $data)`, `updateSi(int $idSi, array $data)`: Query master `list_si` LEFT JOIN `si` dan persistensi tulis ke tabel `si`.
  - `App\Repositories\Mkdt\BatalBookingRepository`:
    - `getMkdtDetailForBatal(int $idMkdt)`, `getMkdtRawById(int $idMkdt)`, `getPembayaranLogsByMkdt(int $idMkdt)`, `getProyekIdByKavling(int $idKavling)`, `updateMkdtBatal(int $idMkdt, array $data)`: Query detail transaksi MKDT + konsumen + `log_pembayaran` dan persistensi status batal pada tabel `mkdt`.
- **Models:**
  - `App\Models\MkdtModel`: Definisi entitas dan akses data tabel `mkdt`, dengan whitelist `$allowedFields` mencakup `akad_indent_tgl` (DATE, Nullable).
  - `App\Models\KonsumenModel`: Definisi entitas master data konsumen.
  - `App\Models\MkdtKavlingHistoryModel`: Definisi entitas riwayat mutasi transaksi kavling.
- **Frontend & Assets (Views, CSS, & JS):**
  - `app/Views/laporan/booking-akad.php`: View layout laporan Booking & Akad dengan matriks 6 kolom, card KPI, canvas Chart.js, thead modal detail 7 kolom (`#booking_akad_detail_table`: No, Kavling, Konsumen, Tanggal Booking, Status Terakhir, Catatan / Keterangan, Aksi), pemuatan jQuery kondisional, eliminasi deklarasi duplikat `var loaded = []` (mencegah fatal SyntaxError dengan `scripts.js:346`), dan fallback aman `dt_proyek.id_perumahan_sikumbang`.
  - `public/assets/js/laporan-booking-akad.js`: Interaktivitas laporan analitik Booking & Akad:
    - Rendering tabel matriks 6 kolom per tahun (`Booking`, `Wawancara`, `SP3K`, `Batal`, `Akad Indent`, `Akad AJB`) dengan rasio konversi kohort riil tersemat di dalam sel `Booking` (`.booking-cell-wrapper`, `.booking-konversi-sub`) baik pada baris bulanan maupun baris Total Tahun.
    - Server-side DataTables modal detail 7 kolom terstruktur: kolom ke-2 menampilkan `"Belum Pilih Kavling"` saat `id_kavling <= 0`, kolom ke-5 menampilkan tanggal status terakhir + badge status semantik (`statusBadge()` merender `<span class="badge booking-akad-badge-status booking-akad-badge-nup">` tanpa class `.badge-light-info` Vuexy untuk status `NUP`) + sub-info `.booking-akad-nup-info` (`No. NUP: ...` / `Ex-NUP: ...`), kolom ke-6 menampilkan teks catatan MKDT, kolom ke-7 aksi tombol lihat detail kavling (`"-"` saat `id_kavling <= 0`).
    - Integrasi stacked modal `openKavlingDetailModal()` dengan helper global `window.initSigappModalStacking()` di `scripts.js` (z-index 1070 di atas modal laporan 1050).
  - `public/assets/css/laporan-booking-akad.css`: Scoped styling sel booking (`.booking-cell-wrapper`, `.booking-konversi-sub`), sel status (`.booking-akad-status-cell`, `.booking-akad-status-date`), sub-info NUP (`#booking_akad_detail_modal .booking-akad-nup-info`), badge NUP scoped penuh (`.booking-akad-report-page .booking-akad-badge-nup, #booking_akad_detail_modal .booking-akad-badge-nup` dengan `#0f766e` di `#f0fdfa`), teks catatan (`.booking-akad-catatan-text`), badge status 6 kategori, dan penegakan perataan teks tegas (R4).
  - `public/assets/js/siteplan/mkdt.js`:
    - `normalizeIdkMaritalStatus(value)` & `syncIdkMaritalStatusFields(options)`: Normalisasi nilai status pernikahan dari data NUP (`"Belum Menikah"` -> `"Belum Kawin"`, `"Menikah"` -> `"Kawin"`), serta penguncian otomatis field pasangan (`.idk-pasangan-field`) pada modal `#modal-isi_data_konsumen`: saat `"Belum Kawin"`, 4 input teks (`#idk-nama_pasangan`, `#idk-nik_pasangan`, `#idk-hp_pasangan`, `#idk-instansi_pasangan`) dikunci `disabled` & `readonly`, dan `#idk-status_pekerjaan_pasangan` dikunci `disabled` serta dilepas `required` (nilai dibersihkan bila `clearWhenUnmarried: true` pada perubahan user/reset form/pindah konsumen); tetap menjaga kunci penuh form bila `#idk-status_pernikahan` sudah `disabled` (mis. `status_mkdt === "Batal"`). Terhubung pada event `change.idkMarital`, `shown.bs.modal.idkMarital`, `bindKavlingContext()`, `fillMkdt()`, `prepareConsumerReplacementForm()`, dan `#refresh-btn-idk_keu`.
    - Event listener switch `#akad_indent` & `#akad` (Status Akad Indent & AJB): Logika sinkronisasi otomatis status akta PPJB / AJB pada modal form MKDT (`#modal_divisi4` / `#fm-mkdt`):
      - Jika switch `#akad` diaktifkan (`akad == 1`), dropdown `#is_ajb` otomatis diset ke `'AJB'`.
      - Jika switch `#akad` dinonaktifkan (`akad == 0`): tanggal `#akad_tgl` di-reset, dan jika `#akad_indent` masih aktif (`akad_indent == 1`) maka `#is_ajb` di-fallback ke `'PPJB'`, jika tidak maka `#is_ajb` di-reset ke `''`.
      - Jika switch `#akad_indent` diaktifkan (`akad_indent == 1`) dan `#akad` belum aktif (`akad == 0`), dropdown `#is_ajb` otomatis diset ke `'PPJB'`.
      - Jika switch `#akad_indent` dinonaktifkan (`akad_indent == 0`): tanggal `#akad_indent_tgl` di-reset, dan jika `#akad` juga nonaktif (`akad == 0`) maka `#is_ajb` di-reset ke `''`.
  - `app/Views/siteplan/modal/mkdt-isi_data_konsumen.php` & `app/Views/siteplan/modal/nup-modals.php`:
    - Penambahan class `.idk-pasangan-field` pada `#idk-nama_pasangan`, `#idk-nik_pasangan`, `#idk-hp_pasangan`, `#idk-status_pekerjaan_pasangan`, dan `#idk-instansi_pasangan` beserta styling scoped `:disabled` / `[readonly]` (termasuk `.dark-layout`).
    - Integrasi tombol `+ Tambah Sales` (`SIGAPP_SALES_SELECT2`) pada form Isi Data Konsumen dan upgrade input sales NUP menjadi Select2 Master Sales (`#nup-sales_select` + `#nup-keterangan_sales`), serta modal `#modal-request-calon-konsumen` di `nup-modals.php` & `public/assets/js/siteplan/nup.js` (beserta prefill & preservasi sales saat Pindah Kavling / Aktifkan NUP di `mkdt.js` dan `nup.js`).
  - `app/Views/promo/index.php`:
    - Penanda `// TODO(follow-up)` di baris 9 untuk migrasi AJAX `/promo/*` ke `/api/mkdt/promo/*?format=raw` dan ekstraksi inline JS/CSS ke aset eksternal per standar `sigapp-ui-acuan`.
    - Perbaikan bug JS Fase 3B: (1) penghapusan re-deklarasi `const base_url` agar tidak bentrok dengan `template/menu.php`, (2) inisialisasi tunggal `$('#add-form').validate(...)` + helper `resetPromoForm()` agar alur `Add -> Edit` mengirimkan `POST /promo/edit` (bukan duplikat ke `/promo/add`), dan (3) pengisian `$("#idProyek").val(r.id_proyek).trigger('change')` pada `edit()` serta guard null-safe `promoDateFields`.
  - `app/Views/kavling/list-kavling.php`, `app/Views/kavling/list-kavling-akad.php`, `app/Views/kavling/list-kavling-batal.php`:
    - Penanda `<!-- TODO(follow-up) -->` pada baris 1 masing-masing view untuk migrasi endpoint AJAX (`/list-kavling*`, `/export/poskon*`, `/riwayat/poskon*`) ke `/api/mkdt/posisi-konsumen/*?format=raw`.
    - Perbaikan bug Fase 3B pada `app/Views/kavling/list-kavling.php` L716–721 & L1634: memperbaiki pembacaan double-nesting `$data['data'][...]` menjadi variabel langsung `$has_akses`, `$pph`, `$ppn`, `$li_keu`, `$conf`, `$proyek` dengan fallback aman serta meneruskan payload `$data` yang tepat ke partial `siteplan/partials/modal_detail`.
    - Penambahan filter Status Konsumen di `app/Views/kavling/list-kavling.php` (`#poskon-tabs-bar`, `#poskon-status-filter-desktop-slot`, `#poskon-status-filter-mobile-slot`, `#poskon-status-filter-wrap`, 5 opsi `#filter_status_kavling`: `semua` [`Semua Status`], `aktif` [`Kavling Aktif`, default], `indent` [`Akad Indent`], `akad` [`Akad AJB`], `ajb_indent` [`Akad AJB & Indent`]), helper `mountStatusKavlingFilter(isMobile)` untuk relokasi single-DOM Select2 antara desktop `.poskon-tabs-bar` dan mobile `#modal-filter-lanjutan` (`<= 767.98px`), serta pembaruan `initPoskonTable`, `applyPoskonFilters`, `resetPoskonFilterFields`, `removeFilterByKey`, dan HTML escaping `renderActiveFilterChips` (kolom 9 `TGL AKAD` tampil saat `filterVal !== 'aktif'`; chip filter aktif tampil saat bukan `'aktif'`; DataTables selalu memanggil `POST /list-kavling/ambil` dengan `status_kavling`).
    - Penambahan fitur Export Sinkron Filter & Progress Bar pada `app/Views/kavling/list-kavling.php` + `public/assets/css/poskon-list-kavling.css` (scoped `#modal_export_progress`, dimuat dengan `filemtime()`): modal Bootstrap 4 `#modal_export_progress` (`#2057a3`), `export_file()` mengirimkan filter aktif penuh (`id_proyek`, `id_cluster`, `id_jalan`, `status_kavling`, `bulan_field`, `bulan`, `tahun`, `sp3k`, `wawancara`, `search`, `export_token`), polling `GET api/mkdt/posisi-konsumen/export/progress/{token}` per 350ms, disable tombol selama export, nama file download dinamis, dan `load_riwayat()`.
    - Redesign Compact Table `#data_tables` pada `app/Views/kavling/list-kavling.php` (root scope `<div class="app-content content poskon-page">` dan class opt-in `sigapp-table-compact` pada `<table id="data_tables">` L457 per `sigapp-ui-acuan`):
      - Pemindahan seluruh rule inline `#data_tables`, `.poskon-datatable-card`, dan `.poskon-action-cell` dari blok `<style>` View ke CSS eksternal `public/assets/css/poskon-list-kavling.css` (mempertahankan rule `#riwayat_export` mobile media query).
      - `applyPoskonTableHeight()` & `syncPoskonFixedHeaderWidths()`: Memanggil `columns.adjust()`, `fixedColumns().relayout()`, dan menyinkronkan lebar `th` antara `.dataTables_scrollHead` dan `.DTFC_LeftHeadWrapper` (termasuk trigger `document.fonts.ready`) agar header FixedColumns selalu selaras 1:1 pasca-reload AJAX.
      - `renderPoskonActionCell()` (`L884`): Menyelaraskan tombol trigger dropdown dari teks `"Aksi"` menjadi ikon titik 3 vertikal `.poskon-action-menu-btn` (`<i class="fa fa-ellipsis-v"></i>`).
      - `columnDefs` DataTables (`L1185–1219`): Menempatkan `{ targets: [7, 9], orderable: true }` sebelum `{ targets: '_all', orderable: false }`, menerapkan `[2]` → `poskon-col-left poskon-col-blok`, `[5]` → `poskon-col-left`, `[7, 8, 9, 13, 14]` → `poskon-col-date` (`width: '130px'`), visibilitas col `9`, hidden col `15`, dan target `29` → `poskon-keterangan-status` (`width: '260px'`); menghapus dead inline jQuery width selectors `$('#tb-BLOK')`, `$('#tb_nama_konsumen')`, dan `$('#tb_tgl_booking, #tb_tgl_wwc, #tb_terbit, #tb_expired, #tb_pricelist')`.
      - Integrasi Global Display Scale: blok `<style>` toolbar/filter/card dan `.poskon-page .poskon-filter-actions .btn` memakai `var(--sigapp-space-ratio, 1)` untuk spacing `rem` serta `var(--sigapp-ui-scale, 1)` untuk dimensi `px`, dan `applyPoskonTableHeight()` ikut dipanggil saat `document.fonts.ready` serta event `sigapp:scale-changed`.
  - `public/assets/css/poskon-list-kavling.css` *(aset CSS terdaftar di `ModuleCatalog::MODULES['MKDT']['assets_css']`, dimuat eksklusif oleh `app/Views/kavling/list-kavling.php`)*:
    - Mempertahankan penuh styling `#modal_export_progress` (L1–133).
    - Section scoped `.poskon-page` (L135–529) yang mengonsolidasikan header/sorting/border `1px` ke utility global opt-in `.sigapp-table-compact` (`style.css`), lalu menangani layout & cell spesifik Posisi Konsumen: opaque surface FixedColumns + reset margin atas/bawah, penetralan override `components.css` (`width: auto !important; min-width: 100% !important;`), rata kiri `text-align: left !important` untuk `.poskon-col-left` & `.poskon-keterangan-status` (body dan leaf header), `.poskon-col-blok` (`120px` `border-box`), `.poskon-col-date` (`130px` `border-box` + `white-space: nowrap`), dimensi sejajar `.poskon-action-cell .btn.btn-sm` (desktop & mobile), compact body rows & inner-cell density (pill `TUNAI`/`KPR`, `.badge`, `.poskon-referral`, `i.fa-check + br { display: none }`, `.poskon-keterangan-status` `260px`), compact DataTables chrome, integrasi Global Display Scale (`--sigapp-font-scale`, `--sigapp-ui-scale`, `--sigapp-space-ratio`), fallback `.dark-layout`, dan responsivitas mobile `@media (max-width: 767.98px)` (termasuk `.dataTables_filter label` flex vertikal).
  - `public/assets/css/style.css` *(aset stylesheet global Tier 1, L1975–2252 — dikonsumsi opt-in oleh `MKDT`)*:
    - `.poskon-action-menu-btn.dropdown-toggle::after { display: none; }`: Menghilangkan caret bawaan Bootstrap ganda pada tombol aksi titik 3 (`list-kavling.php` & `list-kavling-akad.php`).
    - `table.dataTable.sigapp-table-compact`: Utility opt-in global untuk compact header (`2px 6px` parent rows, `3px 6px` leaf headers, `10px`, `#f3f4f8`), border tipis `1px` (`#e2e8f0`, reset `border-bottom-width: 2px` Bootstrap pada `border-collapse: separate`), panah sorting `#2057a3`, guard hidden sizing `thead` (`.dataTables_scrollBody`, `.DTFC_LeftBodyWrapper`, `.DTFC_RightBodyWrapper`), konsistensi border body `1px` (`#e5e7eb`), dan varian `.dark-layout`.
  - `app/Views/pdf/poskon.php`: Guard array `$poskon` kosong agar tidak memicu `Undefined array key 0` saat hasil export filter bernilai 0 baris (fallback ke `$nama_proyek` atau `'Semua Proyek'`).
  - `app/Views/kavling/list-stock.php`:
    - Penanda `<!-- TODO(follow-up): migrate /mkdt/getListStock AJAX call to /api/mkdt/stock/list?format=raw -->` pada baris 1.
- **Interaksi Lintas Modul (Cross-Module Invariants & Key Handlers):**
  - **Modul Legal (`legal` via `kavling.id_legal`):**
    - Sumber kebenaran data yuridis resmi: membaca `legal.ppjb_tanggal` untuk penanggalan Akad Indent/PPJB dan `legal.ajb_tanggal` untuk penanggalan Akad AJB. Digunakan dalam proses migrasi backfill pemisahan status transaksi serta sebagai acuan integritas data transaksi MKDT.
  - **Modul Transaksi (`App\Services\TransaksiService`, `App\Controllers\Api\TransaksiController`, `App\Controllers\Transaksi`):**
    - Menyimpan pembaruan status transaksi MKDT; memvalidasi mandatory `akad_indent_tgl` saat switch Akad Indent diaktifkan (`akad_indent == 1`), serta mereset menjadi `null` saat switch nonaktif.
  - **Modul Keuangan (`App\Services\PrintService`):**
    - `exportPoskonXlsx()`: Mengekspor laporan Posisi Konsumen ke Excel dengan kolom terpisah `TGL AKAD INDENT` (Kolom I) dan `TGL AKAD` (Kolom J).
  - **Modul Siteplan (`App\Services\SiteplanVisualStatusService` & Asset UI):**
    - Mendeteksi penanda visual kavling `Akad Indent` pada siteplan jika flag `akad_indent == 1` atau tanggal `akad_indent_tgl` terisi valid.
    - Menampilkan data `Tgl Akad Indent` dan `Tgl Akad (AJB)` secara terpisah pada summary card & section status Modal Detail kavling (`siteplan-detail-modal.js`, `modal_detail.php`).
  - **Modul Dashboard / Home (`App\Controllers\Home::getBookingAkad()` & `public/assets/js/dashboard.js` + `public/assets/css/dashboard.css`):**
    - `Home::getBookingAkad($field = 'booking_tgl', $id_proyek = null, $thn = null, $bln = null)` *(konsumsi dari `Home::getDashboard()` untuk grafik `cbooking` & `cakad` via `POST /get-dashboard`)*: whitelist `$field` (`booking_tgl`, `akad_tgl`, `akad_indent_tgl`, `sp3k_tgl`, `wawancara_tgl`), `LEFT JOIN` (`kavling`, `jalan`, `cluster`, `proyek`, `konsumen`), filter proyek `COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek)`, guard tanggal `> '1970-01-01'`, perbaikan `DAY(mkdt.{$field})` pada branch `$bln !== null`, serta agregasi PHP bulanan yang mengembalikan `kavling` (array string untuk backward compatibility) dan `items` (array objek `{ label, kavling_label, is_nup, is_from_nup, no_nup, nama_konsumen, status_mkdt }`). `Home::getData()` (Card Sales Periode) dan `Home::getDashboardTargetSummary()` (Realisasi Target Booking) tidak diubah.
    - `public/assets/js/dashboard.js` & `public/assets/css/dashboard.css`: `load_dashboard()` mengonsumsi `v.items` (fallback `v.kavling`), `tooltip.callbacks.afterBody` membaca label aman, dan `showChartKavlingModal()` merender pill/badge scoped `.kavling-pill-item.is-nup`, `.is-from-nup`, `.kavling-pill-badge.is-nup`, `.kavling-pill-badge.is-ex-nup` di `#modal-chart-kavling`.

## Deprecated & Legacy Shims
- **Zero-Downtime Namespace Shims (16 File — Fase 1 Migrasi MKDT):**
  Seluruh class root/non-modular di bawah ini dipertahankan sebagai *inheritance shim* demi kompatibilitas pemanggil eksternal (*Zero-Downtime*) dan dinyatakan **DEPRECATED** untuk pemakaian baru; gunakan namespace kanonik `*\Mkdt\*`:
  - **Controllers (3 shims):**
    - `app/Controllers/Api/NupController.php` (`App\Controllers\Api\NupController`) -> **DEPRECATED**, gunakan `App\Controllers\Api\Mkdt\NupController`.
    - `app/Controllers/Web/BookingAkadReportController.php` (`App\Controllers\Web\BookingAkadReportController`) -> **DEPRECATED**, gunakan `App\Controllers\Web\Mkdt\BookingAkadReportController`.
    - `app/Controllers/Api/BookingAkadReportController.php` (`App\Controllers\Api\BookingAkadReportController`) -> **DEPRECATED**, gunakan `App\Controllers\Api\Mkdt\BookingAkadReportController`.
  - **Services (8 shims):**
    - `app/Services/MkdtHistoryService.php` -> **DEPRECATED**, gunakan `App\Services\Mkdt\MkdtHistoryService`.
    - `app/Services/MkdtSettlementService.php` -> **DEPRECATED**, gunakan `App\Services\Mkdt\MkdtSettlementService`.
    - `app/Services/MkdtFinancialBreakdownService.php` -> **DEPRECATED**, gunakan `App\Services\Mkdt\MkdtFinancialBreakdownService`.
    - `app/Services/MkdtFinancialReconciliationService.php` -> **DEPRECATED**, gunakan `App\Services\Mkdt\MkdtFinancialReconciliationService`.
    - `app/Services/PosisiKonsumenService.php` -> **DEPRECATED**, gunakan `App\Services\Mkdt\PosisiKonsumenService`.
    - `app/Services/KonsumenService.php` -> **DEPRECATED**, gunakan `App\Services\Mkdt\KonsumenService`.
    - `app/Services/NupService.php` -> **DEPRECATED**, gunakan `App\Services\Mkdt\NupService`.
    - `app/Services/BookingAkadReportService.php` -> **DEPRECATED**, gunakan `App\Services\Mkdt\BookingAkadReportService`.
  - **Repositories (5 shims):**
    - `app/Repositories/MkdtHistoryRepository.php` -> **DEPRECATED**, gunakan `App\Repositories\Mkdt\MkdtHistoryRepository`.
    - `app/Repositories/PosisiKonsumenRepository.php` -> **DEPRECATED**, gunakan `App\Repositories\Mkdt\PosisiKonsumenRepository`.
    - `app/Repositories/KonsumenRepository.php` -> **DEPRECATED**, gunakan `App\Repositories\Mkdt\KonsumenRepository`.
    - `app/Repositories/NupRepository.php` -> **DEPRECATED**, gunakan `App\Repositories\Mkdt\NupRepository`.
    - `app/Repositories/BookingAkadReportRepository.php` -> **DEPRECATED**, gunakan `App\Repositories\Mkdt\BookingAkadReportRepository`.
- **Zero-Downtime Legacy Controller Shim (Fase 2 Migrasi MKDT — Promo):**
  - `app/Controllers/Promo.php` (`App\Controllers\Promo`) -> **DEPRECATED**, dipertahankan sebagai Zero-Downtime delegator shim ke `App\Controllers\Web\Mkdt\PromoController` dan `App\Controllers\Api\Mkdt\PromoController` (0 layer violations).
  - Method `@deprecated` pada `App\Controllers\Promo`:
    - `if_where($var, $column, $condition, $query)` -> **DEPRECATED**, gunakan query builder filtering di `App\Repositories\Mkdt\PromoRepository`.
    - `is_active($id, $texts, $textf)` -> **DEPRECATED**, gunakan `App\Services\Mkdt\PromoService::statusBadge()`.
    - `format_tgl($tgl)` -> **DEPRECATED**, gunakan `App\Services\Mkdt\PromoService::formatDate()`.
- **Zero-Downtime Legacy Controller Shim (Fase 3 Migrasi MKDT — PosisiKonsumen):**
  - `app/Controllers/PosisiKonsumen.php` (`App\Controllers\PosisiKonsumen`) -> **DEPRECATED**, dipertahankan sebagai Zero-Downtime delegator shim ke `App\Controllers\Web\Mkdt\PosisiKonsumenController` dan `App\Controllers\Api\Mkdt\PosisiKonsumenController` (0 layer violations).
  - Method `@deprecated` pada `App\Controllers\PosisiKonsumen`:
    - `exportPoskonPdf($status = 'aktif')` -> **DEPRECATED**, gunakan `App\Controllers\Api\Mkdt\PosisiKonsumenController::exportPoskon('pdf', $status)`.
    - `exportPoskonXlsx($status = 'aktif')` -> **DEPRECATED**, gunakan `App\Controllers\Api\Mkdt\PosisiKonsumenController::exportPoskon('xlsx', $status)`.
    - `format_tgl($tgl)` -> **DEPRECATED**, gunakan `App\Services\Mkdt\PosisiKonsumenService::format_tgl()`.
    - `is_active($id, $texts, $textf)` -> **DEPRECATED**, gunakan `App\Services\Mkdt\PosisiKonsumenService::is_active()`.
- **Zero-Downtime Legacy Controller Shim & Deprecation In-Place (Fase 4 & Fase 5 Migrasi MKDT — `App\Controllers\Mkdt`):**
  - `app/Controllers/Mkdt.php` (`App\Controllers\Mkdt`) kini sepenuhnya terdaftar di `ModuleCatalog::MODULES['MKDT']['shims']` dengan anotasi kelas `@deprecated Zero-Downtime legacy shim`.
  - **6 Method Delegator Shim (Fase 4):**
    - `list_stock()` -> **DEPRECATED**, mendelegasikan ke `App\Controllers\Web\Mkdt\StockController::index()`.
    - `getListStock()` -> **DEPRECATED**, mendelegasikan ke `App\Controllers\Api\Mkdt\MkdtOperationController::getListStock()`.
    - `getsi()` -> **DEPRECATED**, mendelegasikan ke `App\Controllers\Api\Mkdt\MkdtOperationController::getSi()`.
    - `saveSI()` -> **DEPRECATED**, mendelegasikan ke `App\Controllers\Api\Mkdt\MkdtOperationController::saveSi()`.
    - `batal_mkdt()` -> **DEPRECATED**, mendelegasikan ke `App\Controllers\Api\Mkdt\MkdtOperationController::getBatal()`.
    - `simpan_batal()` -> **DEPRECATED**, mendelegasikan ke `App\Controllers\Api\Mkdt\MkdtOperationController::simpanBatal()`.
  - **4 Method Opsi A + 3 Helper Publik dengan Log Observasi `DEPRECATED_MKDT_HIT:` + `num()` (Fase 5):**
    Seluruh method di bawah ini beranotasi `@deprecated` dan menulis `log_message('warning', 'DEPRECATED_MKDT_HIT: ' . __METHOD__ . ' called by user ...')` ke log aplikasi untuk observasi Zero-Downtime sebelum penghapusan permanen pada follow-up:
    - `get_data_by_id($st = null)` -> **DEPRECATED**, gunakan `App\Controllers\Api\Transaksi\TransaksiController`.
    - `save()` -> **DEPRECATED**, gunakan `App\Controllers\Api\Transaksi\TransaksiController`.
    - `set_harga()` -> **DEPRECATED**, gunakan `App\Controllers\Api\Transaksi\HargajualController::set_harga()`.
    - `export_xlsx()` -> **DEPRECATED**, dipertahankan sementara untuk observasi Zero-Downtime (belum ada target modular pengganti).
    - `if_where($var, $column, $condition, $query)` -> **DEPRECATED** (orphan public helper; observasi `DEPRECATED_MKDT_HIT:`).
    - `format_tgl($tgl)` -> **DEPRECATED** (orphan public helper; observasi `DEPRECATED_MKDT_HIT:`).
    - `is_active($id, $texts, $textf)` -> **DEPRECATED** (orphan public helper; observasi `DEPRECATED_MKDT_HIT:`).
    - `num($d)` (`protected`) -> **DEPRECATED** (internal helper hanya dipakai oleh `save()` / `set_harga()`).
  - **Dead Code Yatim yang Dihapus Permanen (Fase 5):**
    - Properti yatim `$lpModel`, `$username`, `$mkdtHistoryService` dan method yatim `get_kavling()`, `get_kavling_konsumen()` telah dihapus dari `app/Controllers/Mkdt.php`.
- **Legacy Routes / Shims:**
  - Route broken `GET /list-batal` (sebelumnya menunjuk `Mkdt::list_batal` yang tidak ada) telah diganti menjadi `$routes->addRedirect('/list-batal', '/list-kavling/batal')` di `app/Config/Routes.php` L52 (HTTP 302 redirect ke `/list-kavling/batal`).
  - Route `GET /list-stock` kini mengarah ke `\App\Controllers\Web\Mkdt\StockController::index` (rute AutoRoute `/mkdt/list_stock` -> **DEPRECATED**).
  - Route Legacy Zero-Downtime Operasi MKDT pada `app/Config/Routes.php` (kini menunjuk langsung ke `App\Controllers\Api\Mkdt\MkdtOperationController` dalam default mode; penanda follow-up migrasi frontend ke `/api/mkdt/*?format=raw`):
    - `GET|POST /mkdt/getListStock`, `/mkdt/getliststock` -> **DEPRECATED (Zero-Downtime)**, gunakan `GET|POST /api/mkdt/stock/list?format=raw`.
    - `GET|POST /mkdt/getsi` -> **DEPRECATED (Zero-Downtime)**, gunakan `GET|POST /api/mkdt/si?format=raw`.
    - `POST /mkdt/saveSI`, `/mkdt/savesi` -> **DEPRECATED (Zero-Downtime)**, gunakan `POST /api/mkdt/si/save?format=raw`.
    - `GET|POST /mkdt/batal_mkdt` -> **DEPRECATED (Zero-Downtime)**, gunakan `GET|POST /api/mkdt/batal/detail?format=raw`.
    - `POST /mkdt/simpan_batal` -> **DEPRECATED (Zero-Downtime)**, gunakan `POST /api/mkdt/batal/simpan?format=raw`.
  - Route Web & Legacy AJAX Zero-Downtime Posisi Konsumen pada `app/Config/Routes.php` (sudah menunjuk controller kanonik `Web\Mkdt\PosisiKonsumenController` & `Api\Mkdt\PosisiKonsumenController` dalam default mode; penanda follow-up migrasi frontend ke `/api/mkdt/posisi-konsumen/*?format=raw`):
    - `GET /list-kavling`, `GET /list-kavling/(:segment)` -> `Web\Mkdt\PosisiKonsumenController::index`
    - `POST /list-kavling/ambil`, `POST /list-kavling/akad/ambil`, `POST /list-kavling/batal/ambil`, `POST /export/poskon/(:segment)/(:segment)`, `POST /riwayat/poskon/(:segment)` -> **DEPRECATED (Zero-Downtime AJAX)**, gunakan `/api/mkdt/posisi-konsumen/*?format=raw`.
  - Endpoint AutoRoute Legacy pada shim `Mkdt` (Opsi A & orphan helpers; memicu log `DEPRECATED_MKDT_HIT:` saat dipanggil selama masa observasi):
    - `ANY /mkdt/get_data_by_id` (`Mkdt::get_data_by_id`) — **LEGACY / DEPRECATED**: Gunakan `App\Controllers\Api\Transaksi\TransaksiController`.
    - `ANY /mkdt/save` (`Mkdt::save`) — **LEGACY / DEPRECATED**: Gunakan `App\Controllers\Api\Transaksi\TransaksiController`.
    - `ANY /mkdt/set_harga` (`Mkdt::set_harga`) — **LEGACY / DEPRECATED**: Gunakan `App\Controllers\Api\Transaksi\HargajualController::set_harga()`.
    - `ANY /mkdt/export_xlsx` (`Mkdt::export_xlsx`) — **LEGACY / DEPRECATED**: Dipertahankan sementara untuk observasi Zero-Downtime.
    - `ANY /mkdt/if_where` (`Mkdt::if_where`), `ANY /mkdt/format_tgl` (`Mkdt::format_tgl`), `ANY /mkdt/is_active` (`Mkdt::is_active`) — **LEGACY / DEPRECATED**: Orphan public helpers.
  - Route `ANY /posisi_konsumen/format_tgl` (`PosisiKonsumen::format_tgl`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /posisi_konsumen/is_active` (`PosisiKonsumen::is_active`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /posisi_konsumen/exportposkonpdf` (`PosisiKonsumen::exportPoskonPdf`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /posisi_konsumen/exportposkonxlsx` (`PosisiKonsumen::exportPoskonXlsx`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /promo/index` (`Promo::index`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /promo/getdatatable` (`Promo::getDataTable`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /promo/getall` (`Promo::getAll`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /promo/getone` (`Promo::getOne`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /promo/add` (`Promo::add`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /promo/edit` (`Promo::edit`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /promo/remove` (`Promo::remove`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /promo/if_where` (`Promo::if_where`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /promo/is_active` (`Promo::is_active`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Route `ANY /promo/format_tgl` (`Promo::format_tgl`) — **LEGACY / DEPRECATED**: Gunakan endpoint eksplisit di `/api/...` atau controller modular.
  - Seluruh rute eksplisit legacy Zero-Downtime `/promo/*` pada `app/Config/Routes.php` (`GET /promo/index`, `GET|POST /promo/{getDataTable,getdatatable,getAll,getall,getOne,getone,getOne/(:num),getone/(:num)}`, `POST /promo/{add,edit,edit/(:num),remove}`) -> **DEPRECATED (Zero-Downtime)**: Gunakan `GET /promo` (Web) dan `/api/mkdt/promo/*` (API).
- **Deprecated UI Option & Backward-Compatibility Alias:**
  - Opsi `#filter_status_kavling` nilai `'booking'` (`Konsumen Booking`) dihapus dari dropdown UI `app/Views/kavling/list-kavling.php` dan `meta.status_kavling_options` (digantikan oleh `'aktif'` / `Kavling Aktif` dengan aturan `akad = 0 AND akad_indent = 0`). Nilai `'booking'` dipertahankan sementara sebagai alias internal ke `'aktif'` pada `App\Repositories\Mkdt\PosisiKonsumenRepository::normalizeStatusKavling()` demi kompatibilitas pemanggil API lama.
- **Deprecated / Removed Inline CSS Rules & Dead JS Selectors (`list-kavling.php`):**
  - Seluruh rule inline `#data_tables`, `.poskon-datatable-card .card-body`, dan `.poskon-action-cell` di dalam blok `<style>` `app/Views/kavling/list-kavling.php` telah dipindahkan/dihapus ke stylesheet scoped eksternal `public/assets/css/poskon-list-kavling.css` (di bawah root scope `.poskon-page`), sementara rule header/sorting/border `1px` dikonsolidasikan ke utility global opt-in `.sigapp-table-compact` di `public/assets/css/style.css`.
  - Dead inline jQuery width selectors `$('#tb-BLOK')`, `$('#tb_nama_konsumen')`, dan `$('#tb_tgl_booking, #tb_tgl_wwc, #tb_terbit, #tb_expired, #tb_pricelist')` telah dihapus dari `app/Views/kavling/list-kavling.php` (lebar & perataan kolom kini dikelola penuh melalui `columnDefs` className `poskon-col-blok`, `poskon-col-left`, `poskon-col-date`, dan `poskon-keterangan-status`).
- **Catatan Pembaruan `2026-11-30` (Integrasi NUP Laporan Booking & Akad + Dashboard Graphic):**
  - Tidak ada fungsi, method, route, ataupun Zero-Downtime shim baru yang di-deprecate pada pembaruan ini. Array string `kavling` pada payload `POST /get-dashboard` (`Home::getBookingAkad()`) tetap dipertahankan bersama `items` untuk backward compatibility.

## Readiness Checklist
- [x] Has Service Layer
- [x] Has Repository Layer
- [x] Web & API Controllers Separated
- [x] Explicit Routes Defined
- [x] Zero Controller Layer Violations
- [x] MODULE.md Initialized

## Dead Code Candidates
_Jalankan `php spark module:deadcode MKDT` untuk mengaudit dead code kandidat._

## Notes
- Modul MKDT bertanggung jawab atas siklus transaksi konsumen dari NUP, booking, akad, hingga pembatalan unit.
- Subfitur Laporan Perhitungan Booking & Akad (`/laporan/booking-akad`) menggunakan arsitektur modern Thin Controller -> Service -> Repository. Dokumentasi teknis komprehensif, kamus data modal detail, pemetaan status, dan formulasi matematis kohort riil tersedia di: [`docs/modules/MKDT/laporan-booking-akad.md`](laporan-booking-akad.md).
- **Penyajian Matriks 6 Kolom & Konversi Kohort di Kolom Booking:**
  Kolom mandiri *Konversi (%)* dihilangkan dari tabel matriks tahunan. Sebagai gantinya, persentase konversi kohort transaksi unik riil disematkan langsung di dalam sel `Booking` (`.booking-cell-wrapper` & `.booking-konversi-sub`) pada setiap baris bulan dan baris Total Tahun.
- **Kalkulasi Event-Based Bulanan & Keselarasan 100% Modal Detail:**
  Angka bulanan untuk 6 kolom status dihitung berdasarkan kondisi kualifikasi dan tanggal efektif aktivitas masing-masing milestone (`booking_tgl`, `stageDateSql('m.wawancara_tgl')`, `stageDateSql('m.sp3k_tgl')`, `batalDateExpr`, `stageDateSql('m.akad_indent_tgl')`, `stageDateSql('m.akad_tgl')`). Filter kategori modal detail pada `BookingAkadReportRepository::compileDetailQuery(...)` diselaraskan 100% dengan kondisi kualifikasi dan rentang bulan tanggal efektif terkait sehingga jumlah baris (`recordsTotal`) modal detail selalu identik dengan angka pada sel matriks, serta baris yang memiliki flag/nomor valid namun tanggalnya zero-date tidak terlewat.
- **Eliminasi Bug Rasio Kalender Legacy (Anomali 1400%):**
  Pada implementasi sebelumnya, rasio konversi dihitung dengan membagi kuantitas akad pada bulan $M$ dengan kuantitas booking pada bulan $M$: $\frac{\text{Akad}_M}{\text{Booking}_M} \times 100\%$. Karena proses pemenuhan berkas KPR memerlukan waktu lintas bulan (wawancara, verifikasi berkas, analisa perbankan, hingga penerbitan SP3K), transaksi akad yang selesai pada bulan $M$ hampir selalu berasal dari booking bulan-bulan sebelumnya. Akibatnya, pada bulan dengan booking baru yang sedikit (misal 1 unit booking) namun pencairan akad tinggi (misal 14 unit akad), rasio melonjak drastis hingga 1400%. Bug perbandingan kalender ini dieliminasi total dengan beralih ke metodologi pelacakan cohort riil.
- **Formula Konversi Riil Berbasis Transaksi Unik (`mkdt.uniq_id`):**
  - **Matriks Bulanan:**
    $$\text{Konversi}_M = \frac{\text{Jumlah Transaksi Unik Booking Bulan } M \text{ yang Telah Akad}}{\text{Total Transaksi Unik Booking Bulan } M} \times 100\%$$
    Denominator adalah `COUNT(DISTINCT m.uniq_id)` dengan tanggal booking pada bulan $M$. Numerator adalah `COUNT(DISTINCT m.uniq_id)` dari kohort booking tersebut yang telah mencapai status Akad Indent (`akad_indent = 1` / PPJB) atau Akad AJB (`akad = 1` / AJB), dan tidak berstatus Batal. Jika Denominator $= 0$, nilai konversi adalah $0.0\%$.
  - **Total Tertimbang Tahunan (Annual Weighted Total):**
    $$\text{Konversi}_{\text{Tahunan}} = \frac{\sum_{M=1}^{12} \text{Booking Terkonversi Akad}_M}{\sum_{M=1}^{12} \text{Total Booking Cohort}_M} \times 100\%$$
    Baris total tahunan dihitung dari total akumulasi riil numerator sepanjang tahun dibagi akumulasi riil denominator sepanjang tahun (weighted cohort sum), bukan rata-rata aritmatika dari persentase bulanan.
  - **Batas Nilai (Bounds Enforcement):**
    Nilai persentase dipagari secara matematis pada interval tertutup $[0.0\%, 100.0\%]$ via `max(0.0, min(100.0, (float) $konversi))` sehingga anomali rasio di atas 100% mustahil terjadi.
- **Integrasi Tombol Aksi Modal Kavling Siteplan & Stacked Modal (`window.initSigappModalStacking`):**
  - Tombol aksi pada kolom ke-7 modal detail memicu fungsi `detail_kavling(sh, idKavling)` untuk membuka modal siteplan kavling (`#modal_detail`) secara bertumpuk (*stacked*) via helper global `window.initSigappModalStacking()` di `scripts.js` (z-index 1070 di atas modal laporan 1050).
  - Untuk menjamin stabilitas tanpa runtime error (`ReferenceError` / `TypeError`), template `booking-akad.php` menyertakan stylesheet `<style><?= view('siteplan/partials/modal_detail_styles') ?></style>`, pemuatan vendor jQuery kondisional, eliminasi deklarasi duplikat `var loaded = []` (menghindari fatal SyntaxError dengan `let loaded = []` di `scripts.js:346`), dan deklarasi variabel global proteksi: `window.base_url`, `window.loaded = window.loaded || []`, `window.editdtt`, serta `dt_proyek` (dengan fallback `id_perumahan_sikumbang`).
- **Cross-Module Callers / Consumers & Integration:**
  - Modul Legal: integrasi pembacaan data akta yuridis resmi (`legal.ppjb_tanggal` dan `legal.ajb_tanggal`) via relasi `kavling.id_legal` untuk sinkronisasi tanggal akta PPJB & AJB serta acuan backfill data historis.
  - Modul Keuangan: sinkronisasi status pembayaran dan pelunasan kavling via `MkdtSettlementService`, pembacaan & penyaringan query filter penuh (`getBaseQuery()`, `applyBaseFilters()`, `applyBaseSearch()`) pada `PosisiKonsumenRepository` serta pelaporan progress via `PosisiKonsumenService::writeExportProgress()` oleh `PrintService::exportPoskonPdf()` dan `PrintService::exportPoskonXlsx()`, termasuk ekspor Excel Posisi Konsumen dengan kolom `TGL AKAD INDENT` dan `TGL AKAD` serta guard `0` baris.
  - Modul Transaksi: manipulasi status unit kavling, validasi dan persistensi `akad_indent_tgl` & `akad_tgl` via `TransaksiService`, serta log pergantian konsumen via `MkdtHistoryService`.
  - Modul Siteplan: visual status marker `Akad Indent` pada peta interaktif via `SiteplanVisualStatusService`, serta integrasi summary card dan status Akad Indent pada modal detail kavling (`siteplan-detail-modal.js`, `app/Views/siteplan/partials/modal_detail.php`).
  - Modul SalesExternal (`App\Services\SalesExternal\SalesExternalService`): mengonsumsi kontrak publik tipis `App\Services\Mkdt\MkdtPricingService::updateHargaNetAjb(int $idMkdt, float $hargaNetAjb): bool` (dari `saveFeeHeader()` dan `applyPriceRecalculationForMkdt()`) untuk memperbarui `mkdt.harga_net_ajb` secara atomik dalam transaksi pemanggil tanpa mutasi langsung ke tabel `mkdt`.
  - Modul Dashboard / Home (`App\Controllers\Home::getBookingAkad()` via `POST /get-dashboard` -> `cbooking` & `cakad`): mengonsumsi tabel `mkdt` dengan `LEFT JOIN` (`kavling -> jalan -> cluster -> proyek`) + filter `COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek)` sehingga transaksi NUP (`id_kavling IS NULL` / `0`) ikut masuk ke seri grafik `#myLineChart`, tooltip chart, dan `#modal-chart-kavling` (`public/assets/js/dashboard.js`, `public/assets/css/dashboard.css`) melalui array `items[]` sambil tetap mempertahankan array string `kavling[]`.
  - Frontend Laporan & Posisi Konsumen: mengonsumsi REST API `/api/laporan/booking-akad/summary`, `/api/laporan/booking-akad/detail` (termasuk field NUP `no_nup`, `is_nup`, `is_from_nup`, `nup_source`, serta `alamat_kavling = 'Belum Pilih Kavling'` saat `id_kavling <= 0`), `/api/mkdt/posisi-konsumen/{meta,datatable}`, `/api/mkdt/posisi-konsumen/export/progress/(:segment)`, `/export/poskon/(:segment)/(:segment)`, dan `/list-kavling/ambil` (`status_kavling`: `semua` | `aktif` | `indent` | `akad` | `ajb_indent`, plus alias legacy `booking` -> `aktif`). Styling compact table `#data_tables` pada `app/Views/kavling/list-kavling.php` mengonsumsi utility global opt-in `.sigapp-table-compact` dan `.poskon-action-menu-btn` di `public/assets/css/style.css`, sedangkan layout & cell spesifik Posisi Konsumen diisolasi di bawah root scope `.poskon-page` dalam `public/assets/css/poskon-list-kavling.css` (dimuat eksklusif via `filemtime()`, bebas dampak ke `list-kavling-akad.php`, `list-kavling-batal.php`, maupun `/laporan/booking-akad`).
- **Follow-up Plan (Migrasi Endpoint Frontend `/api/mkdt/*` Full JSON):**
  - Sesuai keputusan arsitektur yang disetujui pada Fase 0 migrasi MKDT (#3 & #4), seluruh endpoint `/api/mkdt/*` mendukung dual-mode (`?format=raw`) beserta flag penanda follow-up Full JSON (`// TODO(full-json)` pada `App\Controllers\Api\Mkdt\PromoController::isRawRequest()`, `App\Controllers\Api\Mkdt\PosisiKonsumenController::isRawRequest()`, dan `App\Controllers\Api\Mkdt\MkdtOperationController`), sementara aset frontend JS/View eksisting (`public/assets/js/siteplan/mkdt.js`, `app/Views/siteplan/mkdt.php`, `app/Views/kavling/*.php`, `app/Views/promo/index.php`) **tidak dialihkan** ke `/api/mkdt/*` selama migrasi ini dan ditandai sebagai pekerjaan follow-up pasca-migrasi MKDT.
  - Pada `app/Views/promo/index.php:9`, telah ditambahkan penanda `// TODO(follow-up): migrate /promo/* AJAX calls and inline JS/CSS to /api/mkdt/promo/*?format=raw + external assets per sigapp-ui-acuan`.
  - Pada `app/Views/kavling/list-kavling.php:1`, `app/Views/kavling/list-kavling-akad.php:1`, dan `app/Views/kavling/list-kavling-batal.php:1`, telah ditambahkan penanda `<!-- TODO(follow-up): migrate /list-kavling*, /export/poskon*, /riwayat/poskon* AJAX calls to /api/mkdt/posisi-konsumen/*?format=raw -->`.
  - Pada `app/Views/kavling/list-stock.php:1`, telah ditambahkan penanda `<!-- TODO(follow-up): migrate /mkdt/getListStock AJAX call to /api/mkdt/stock/list?format=raw -->`.
  - Kontrak lengkap API Promo dual-mode pada `app/Config/Routes.php` (`api/mkdt/promo`): `GET|POST meta`, `GET|POST {datatable,getdatatable,getDataTable}`, `GET|POST {all,getall,getAll}`, `GET|POST {getone,getOne}` & `/{getone,getOne}/(:num)`, `POST add`, `POST edit` & `/edit/(:num)`, `POST remove` & `/remove/(:num)`.
  - Kontrak lengkap API Posisi Konsumen dual-mode pada `app/Config/Routes.php` (`api/mkdt/posisi-konsumen`): `GET|POST meta` (menyertakan `data.status_kavling_options` 5 opsi: `semua`: Semua Status, `aktif`: Kavling Aktif, `indent`: Akad Indent, `akad`: Akad AJB, `ajb_indent`: Akad AJB & Indent, di samping `data.status_options`), `GET|POST datatable`, `GET|POST datatable/(:segment)`, `GET|POST datatable-akad`, `GET|POST datatable-batal`, `POST export/(:segment)/(:segment)`, `GET export/progress/(:segment)` (`RAW_JSON_READY`), `GET|POST riwayat/(:segment)`. Endpoint `datatable` (baik `?format=raw` maupun default), `POST /list-kavling/ambil`, serta `export/(:segment)/(:segment)` / `POST /export/poskon/(:segment)/(:segment)` mendukung parameter `status_kavling` (`semua` | `aktif` | `indent` | `akad` | `ajb_indent`, plus alias `'booking' => 'aktif'`) dan filter aktif penuh sambil tetap mempertahankan jalur parameter legacy (`akad`/`akad_indent`) bila `status_kavling` tidak dikirim.
  - Kontrak lengkap API Operasi MKDT dual-mode pada `app/Config/Routes.php` (`api/mkdt`): `GET|POST operations/meta`, `GET|POST stock/list`, `GET|POST si`, `POST si/save`, `GET|POST batal/detail`, `POST batal/simpan` (`MkdtOperationController`).
  - Perbaikan Fase 4 pada alur Batal Booking: (1) `BatalBookingService::cancelBooking()` kini mengunggah/menyimpan `surat_batal` via `FileAccessService::storeAs()` **sebelum** melakukan `updateMkdtBatal()` di database (mengatasi bug urutan legacy `Mkdt::simpan_batal` yang menyebabkan `surat_batal` gagal tersimpan), dan (2) `BatalBookingService::getDetail()` (`batal_mkdt` / `/api/mkdt/batal/detail`) serta hasil `cancelBooking()` kini menyertakan `surat_batal_access_url` via `FileAccessService::accessUrl('mkdt_surat_batal', $idMkdt)`.

- **Backlog Follow-up Non-Blocking Pasca-Migrasi MKDT:**
  1. Migrasi view/JS legacy (`app/Views/promo/index.php`, `app/Views/kavling/list-kavling.php`, `app/Views/kavling/list-kavling-akad.php`, `app/Views/kavling/list-kavling-batal.php`, `app/Views/kavling/list-stock.php`) agar memanggil endpoint `/api/mkdt/*?format=raw` dan mengekstrak inline JS/CSS ke aset eksternal per `sigapp-ui-acuan`.
  2. Switch default response `/api/mkdt/*` ke full JSON setelah seluruh frontend bermigrasi (`// TODO(full-json)` pada `PromoController::isRawRequest()`, `PosisiKonsumenController::isRawRequest()`, dan `MkdtOperationController::isRawFormat()`).
  3. Pembersihan method `@deprecated` di `app/Controllers/Mkdt.php` setelah periode observasi log `DEPRECATED_MKDT_HIT:` bersih.
  4. Pemutakhiran atau pengarsipan 2 unit/DB test pra-refaktor dari commit `bc174ee` (`tests/unit/BookingAkadReportM2ChallengerTest.php` & `tests/database/BookingAkadReportProyek13MetricsTest.php`).

### Audit Verifikasi Migrasi (2026-11-22)
- **Status Ledger:** `COMPLETED (Catatan Minor)` (Readiness Score `100/100`, 9 Controllers, 13 Services termasuk `MkdtPricingService`, 9 Repositories, 3 Models, 29 Modular Routes, 19 Shims; 0 missing/non-modular/syntax/namespace mismatch). *(Catatan: penambahan `MkdtPricingService` pada `2026-11-22` bertujuan mengisolasi mutasi `mkdt.harga_net_ajb` oleh `SalesExternal`; temuan internal `MKDT` di bawah tidak menjadi target sesi tersebut sehingga status ledger `#15 MKDT` tetap `COMPLETED (Catatan Minor)`).*
- **Controllers & Routes:** Seluruh controller modular Web/API (`App\Controllers\Web\Mkdt\*`, `App\Controllers\Api\Mkdt\*`) bersih tanpa pelanggaran layer; API DataTables/Operasi sudah mendukung dual-mode `?format=raw`. `app/Controllers/PosisiKonsumen.php` (96 baris) dan `app/Controllers/Promo.php` (107 baris) terverifikasi delegator shim bersih (0 pelanggaran DB/Model), sementara `app/Controllers/Mkdt.php` (775 baris) masih berstatus `fat_legacy` untuk 4 endpoint `@deprecated` Opsi A (`get_data_by_id`, `save`, `set_harga`, `export_xlsx`) yang masih memakai `db_connect()`, `$this->db->table()`, dan `new *Model()`. Terdapat 5 rute legacy `/promo/*` di `app/Config/Routes.php` (L480, L489–492; plus L481–488 di grup `promo`) yang menunjuk delegator shim `Promo`, sedangkan rute kanonik `GET /promo` dan `/api/mkdt/promo/*` sudah modular.
- **Service Layering & Cross-Module Boundary:**
  - `App\Services\Mkdt\MkdtFinancialBreakdownService`: query `$db->table('keuangan_item_list')` (L145) dan `$db->table('log_pembayaran_detail')` (L185) langsung di Service.
  - `App\Services\Mkdt\MkdtFinancialReconciliationService`: query/update `$this->db->table('mkdt')` (L35, L177), raw SQL `SELECT` via `$this->db->query()` (L149–153), query `$this->db->table('log_pembayaran')` (L207) & `log_pembayaran_detail` (L229), serta mutasi tabel milik modul `AuditTrail` (`history_log` insert, L181).
  - `App\Services\Mkdt\NupService`: pada `pullToNup()`, selain transaksi DB (`transStart`/`transComplete`), melakukan mutasi langsung tabel milik modul lain: `kavling` (`Transaksi`, L363) dan `finance_ledger` (`Keuangan`, L410).
  - `App\Services\Mkdt\PosisiKonsumenService`: memanggil `\Config\Database::connect()` di `__construct()` (L29) pada properti `$this->db` yang tidak terpakai.
  - Catatan bersih: `MkdtPricingService` (mendelegasikan ke `PosisiKonsumenRepository`), `StandingInstructionService` (L32, L129, L160) dan `BatalBookingService` (L37, L218, L220) hanya memakai `Database::connect()` untuk manajemen transaksi (`transStart`/`transComplete`), dan `MkdtSettlementService` (L14–15) hanya meneruskan koneksi ke `BookingPaymentRepository`.

## Change Log
- **`2026-12-05` [`API-BRIDGE & BUGFIX`] — Pembaruan API Bridge Posisi Konsumen SPA (`/meta`, `datatable*` Pagination/Field Projection, & `isRawRequest()` JSON+Query) (`5c60cf8a`, `0897a223`):**
  - **Routes & Public Contracts:**
    - `GET|POST /api/mkdt/posisi-konsumen/meta`: kini menerima `id_proyek` opsional (divalidasi via `ActiveProyekService::userCanAccess()` kecuali admin) dan menambahkan field `clusters`, `jalans`, `action_items` (`SiteplanMenuService::getActionItemsForList($roleId)`), serta `permissions` (`role_id`, `is_admin`, `can_tambah`, `can_nup`, `can_export`, `can_pindah_kavling`, `can_tarik_nup`) pada payload `data`.
    - `GET|POST /api/mkdt/posisi-konsumen/{datatable,datatable/(:segment),datatable-akad,datatable-batal}` (`?format=raw`): mendukung pagination server-side `page` & `per_page` (`meta: { page, per_page, total, last_page }`) di samping `draw`/`recordsTotal`/`recordsFiltered`, fallback `X-Project-Id`, serta proyeksi field `nama_cluster`, `tipe_manual`, `status_mkdt`, `status_kavling`, dan `id_mkdt` (`?int`).
  - **Controller / Service / Repo / Model:**
    - `app/Controllers/Api/Mkdt/PosisiKonsumenController.php`: validasi `id_proyek` (`422`) di `meta()`, injeksi fallback header `X-Project-Id` di `getDataTables()`/`getDataTablesBatal()`, dan perbaikan `isRawRequest()` agar mengecek `isRawFormat()` (`getGet('format') === 'raw'`) + `readRequestData()['format']` (mengatasi `POST` JSON + query `?format=raw`).
    - `app/Services/Mkdt/PosisiKonsumenService.php`: pembaruan `getIndexData()` (terima `?$idProyek`), `getRawDataTables()`, `getRawDataTablesBatal()`, & `buildPaginationMeta()`.
    - `app/Repositories/Mkdt/PosisiKonsumenRepository.php`: penambahan `getProyekById()`, `getClustersByProyek()`, `getJalansByProyek()`, dukungan `page`/`per_page` pada `getRawDataTables()`/`getRawDataTablesBatal()`, serta seleksi `nama_cluster` & `tipe_manual`.
  - **View / CSS / JS:** Tidak ada perubahan view legacy `sigapp.dev`.
  - **Testing & Verification:** `php -l` bersih; PHPUnit `tests/unit/PosisiKonsumenFilterTest.php` (`16/16` tests, `171` assertions) `PASS`; `php spark module:sync MKDT` `[SYNCED]`.
  - **Deprecations:** Tidak ada.
- **`2026-12-04` [`UI_REPORT`] — Penyesuaian Modal Ubah Status Konsumen MKDT (`#modal_divisi4`):**
  - **Routes & Public Contracts:** Tidak ada perubahan rute atau kontrak API.
  - **View / CSS / JS:** `app/Views/siteplan/mkdt.php`, `public/assets/js/siteplan/mkdt.js`, `public/assets/css/siteplan-catatan.css`:
    - Menjadikan `Status Booking` (`#status_mkdt`) `readonly` dan otomatis berubah menjadi `Akad` saat `akad_indent = 1` atau `akad = 1` (kembali ke `Booking` bila keduanya tidak dicentang).
    - Menghapus tab Form/History lama dan memindahkan tombol `Riwayat` (`#btn-mkdt-history-toggle`) ke header modal di sebelah tombol close (`×`).
    - Pada card `Status Keterangan`, menghapus input tambah catatan cepat ke log dan memindahkan riwayat keterangan menjadi tombol toggle (`#btn-mkdt-catatan-toggle`) dengan lazy-load saat diklik.
    - Memindahkan tombol aksi modal ke `.modal-footer.mkdt-modal-footer` full-width sticky di bagian bawah modal (`Tarik ke NUP`, `Pindah Kavling`, `Pindah Konsumen` di kiri; `Cancel`, `Simpan Data` di kanan).
  - **Deprecations:** Tidak ada.
- **`2026-12-03` [`UI_REPORT`] — Redesign NUP & RCK Modals & Phone Normalizer Helper:**
  - **Routes & Public Contracts:** Tidak ada rute baru.
  - **Controller / Service / Repo / Model:** Pembaruan repositori dan layanan terkait penanganan NUP dan RCK di modul MKDT / Siteplan.
  - **View / CSS / JS:** Sinkronisasi tabel NUP, 8 kolom daftar NUP, 6 kolom RCK, centering, dan sub-modal `#modal-rck-catatan-history`.
  - **Deprecations:** Tidak ada.
- **`2026-12-03` [`FEATURE`] — Integrasi Calon Konsumen, Select2 Master Sales (`+ Tambah Sales`), Keterangan Sales NUP, & Preservasi Sales Pindah Kavling:**
  - **Routes & Public Contracts:** Tidak ada rute baru pada modul MKDT; `NupService::saveNup()` memanggil `CalonKonsumenService::markPulled($idCalonKonsumen, 'nup', $idMkdt, $actorId)` saat menarik calon konsumen ke NUP, sementara frontend mengonsumsi `POST /api/sales-external/quick-create` dan `/api/calon-konsumen/*`.
  - **Controller / Service / Repo / Model:** `app/Repositories/Mkdt/NupRepository.php` (`getNupListByProyek()`, `getNupDetail()` memilih `id_sales` & `keterangan_sales`) dan `app/Services/Mkdt/NupService.php` (`saveNup()` menyimpan `id_sales`/`sales`/`keterangan_sales` & memanggil `CalonKonsumenService::markPulled()`).
  - **View / CSS / JS:** `app/Views/siteplan/modal/nup-modals.php`, `app/Views/siteplan/modal/mkdt-isi_data_konsumen.php`, `public/assets/js/siteplan/nup.js`, `public/assets/js/siteplan/mkdt.js`, dan `public/assets/js/sales/sales-select2-helper.js` (Select2 Sales + `+ Tambah Sales`, field `Keterangan Sales`, modal `#modal-request-calon-konsumen` beserta aksi Tarik ke NUP / Tarik ke Konsumen / Tolak, prefill `?tarik_calon_konsumen=`, serta preservasi `id_sales`/`sales`/`keterangan_sales` saat Pindah Kavling / Aktifkan NUP).
  - **Deprecations:** Tidak ada.
- **`2026-11-30` [`FEATURE`] — Integrasi NUP ke Laporan Booking & Akad (`/laporan/booking-akad`) dan Graphic Report Dashboard (`Home::getBookingAkad`):**
  - **Routes & Public Contracts:**
    - Tidak ada route HTTP baru.
    - `POST /api/laporan/booking-akad/detail` (`BookingAkadReportService::getDetail()` -> `formatDetailRow()`): menambah field NUP pada setiap item `data[]`: `no_nup`, `is_nup`, `is_from_nup`, `nup_source`, serta `alamat_kavling = 'Belum Pilih Kavling'` saat `id_kavling <= 0`.
    - `POST /get-dashboard` (`Home::getDashboard()` -> `Home::getBookingAkad()` pada `cbooking` & `cakad`): menambah array objek `items[]` (`label`, `kavling_label`, `is_nup`, `is_from_nup`, `no_nup`, `nama_konsumen`, `status_mkdt`) selain array string `kavling[]` untuk backward compatibility.
  - **Controller / Service / Repo / Model:**
    - `app/Repositories/Mkdt/BookingAkadReportRepository.php`: mengubah `baseMkdtQuery()` dan `baseMkdtDetailQuery()` ke `LEFT JOIN` dengan filter `COALESCE(NULLIF(m.id_proyek, 0), cl.id_proyek) = $idProyek` agar NUP (`id_kavling IS NULL`) terhitung di metrik Booking & cohort; memperbarui `compileDetailQuery()`, `addressSql()`, dan `getDetailRows()` (seleksi & search `no_nup`, hierarki status detail `Batal > NUP > Akad AJB > Akad Indent > SP3K > Wawancara > Booking`, serta prioritas `catatan_nup` saat status aktif `NUP`).
    - `app/Services/Mkdt/BookingAkadReportService.php`: menambah `'NUP' => 'info'` di `STATUS_BADGE_MAP`, memperbarui `resolveStatusBadge()`, `resolveStatusTerakhir()` (NUP di atas tahap historis kavling selain Batal), `resolveTanggalStatusTerakhir()`, `resolveCatatanMkdt()`, dan `formatDetailRow()`.
    - `app/Controllers/Home.php` (`getBookingAkad()`, lintas modul Dashboard): mengubah join ke `LEFT JOIN` + filter `COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek)`, whitelist `$field`, guard tanggal `> '1970-01-01'`, agregasi PHP bulanan mengembalikan `kavling` + `items` NUP (tanpa mengubah `getData()` dan `getDashboardTargetSummary()`).
    - `tests/unit/BookingAkadReportServiceTest.php` & `tests/database/BookingAkadReportLiveDbTest.php`: menambah cakupan test NUP aktif, NUP tarikan dengan histori wawancara, dan ex-NUP.
  - **View / CSS / JS:**
    - `public/assets/js/laporan-booking-akad.js` & `public/assets/css/laporan-booking-akad.css`: menampilkan `"Belum Pilih Kavling"`, badge scoped `.booking-akad-badge-nup` (tanpa `.badge-light-info` Vuexy, `#0f766e` di `#f0fdfa`, scoped penuh di `.booking-akad-report-page` / `#booking_akad_detail_modal`), dan sub-info `No. NUP: ...` / `Ex-NUP: ...`.
    - `public/assets/js/dashboard.js` & `public/assets/css/dashboard.css` (aset Dashboard terkait): konsumsi `items` di `load_dashboard()`, label aman pada `tooltip.callbacks.afterBody`, serta pill/badge `.is-nup` & `.is-from-nup` di `#modal-chart-kavling`.
  - **Deprecations:** Tidak ada fungsi, route, atau shim baru yang di-deprecate.
- **`2026-11-26` [`BUGFIX`] — Null Guard `KonsumenService::getKonsumenTransaksi` & `getByIDKavling` untuk Kavling Tanpa Konsumen:**
  - **Routes & Public Contracts:** Tidak ada perubahan rute HTTP; signature publik `KonsumenService` tetap backward-compatible dengan constructor DI opsional.
  - **Controller / Service / Repo / Model:**
    - `app/Services/Mkdt/KonsumenService.php`: Menambahkan null/non-positive guard pada `getKonsumenTransaksi()` dan pengecekan `! empty($kaVling->id_mkdt)` pada `getByIDKavling()` agar tidak melempar HTTP 500 `TypeError` ketika dipanggil dari modul Keuangan (`CashOutService::getByIDKavling()` / modal `#modal-cashout-keu`) pada kavling tanpa konsumen (`id_mkdt = null`).
  - **View / CSS / JS:** Tidak ada perubahan di modul MKDT.
  - **Deprecations:** Tidak ada.
- **`2026-11-24` [`UI_REPORT`] — Penyempurnaan Border Header 1px, Rata Kiri, Kolom Tanggal Seragam 130px, Tombol Titik 3, & Global Header `.sigapp-table-compact`:**
  - **Routes & Public Contracts:** Tidak ada perubahan rute HTTP maupun kontrak raw JSON (`getRawDataTables()` tetap utuh).
  - **Controller / Service / Repo / Model:**
    - `app/Services/Mkdt/PosisiKonsumenService.php`: Memperbarui `renderPoskonActionHtml()` (`L256`) sehingga trigger tombol dropdown `"Aksi"` berubah menjadi ikon titik 3 vertikal (`<i class="fa fa-ellipsis-v"></i>`) dengan class `.poskon-action-menu-btn` pada `getDataTable()` (`/list-kavling` & `/list-kavling/akad`) serta `getDataTablesBatal()`.
  - **View / CSS / JS:**
    - `public/assets/css/style.css` (`L1975–2252`, asset global Tier 1): Menambahkan `.poskon-action-menu-btn.dropdown-toggle::after { display: none; }` dan utility opt-in global `table.dataTable.sigapp-table-compact` (header compact `2px 6px`/`3px 6px` `10px`, border tipis `1px` `#e2e8f0`, panah sorting `#2057a3`, guard hidden sizing `thead` untuk `scrollX`/`FixedColumns`, border body `1px`, dan varian `.dark-layout`).
    - `app/Views/kavling/list-kavling.php`: Memasang class `sigapp-table-compact` pada `#data_tables` (`L457`), menyelaraskan `renderPoskonActionCell()` (`L884`) ke `.poskon-action-menu-btn`, memperbarui `columnDefs` (`L1185–1219`: `[2]` → `poskon-col-left poskon-col-blok`, `[5]` → `poskon-col-left`, `[7, 8, 9, 13, 14]` → `poskon-col-date` `130px`), dan menghapus dead inline jQuery selectors `$('#tb-BLOK')`, `$('#tb_nama_konsumen')`, `$('#tb_tgl_booking, ...')`.
    - `public/assets/css/poskon-list-kavling.css` (`L135–529`): Mengonsolidasikan header/sorting/border `1px` ke `.sigapp-table-compact` (`style.css`), menambahkan rata kiri `.poskon-col-left` & `.poskon-keterangan-status`, lebar `.poskon-col-blok` `120px` `border-box`, lebar `.poskon-col-date` `130px` `border-box` + `white-space: nowrap`, dan ukuran sejajar `.poskon-action-cell .btn.btn-sm` (desktop & mobile).
  - **Deprecations:** Dead inline jQuery width selectors (`$('#tb-BLOK')`, `$('#tb_nama_konsumen')`, `$('#tb_tgl_booking, ...')`) dihapus dari `app/Views/kavling/list-kavling.php`; duplikasi rule header/sorting lama di `public/assets/css/poskon-list-kavling.css` dikonsolidasikan ke `.sigapp-table-compact` di `public/assets/css/style.css`.
- **`2026-11-24` [`UI_REPORT`] — Integrasi Pengaturan Scale Layar Global (`--sigapp-ui-scale`, `--sigapp-font-scale`, `--sigapp-space-ratio`) & Fix Alignment FixedColumns pada List Posisi Konsumen (`list-kavling`):**
  - **Routes & Public Contracts:** Tidak ada perubahan rute HTTP maupun kontrak API/Service backend (pengaturan skala disimpan di `localStorage` global oleh template `display-scale.js`).
  - **Controller / Service / Repo / Model:** Tidak ada perubahan backend.
  - **View / CSS / JS:**
    - `app/Views/kavling/list-kavling.php`: Memperbarui blok `<style>` toolbar, filter, Select2 `#poskon-tabs-bar` / `#modal-filter-lanjutan`, `.poskon-page .poskon-filter-actions .btn`, `.poskon-page .poskon-table-card .card-body`, dan media query mobile agar spacing `rem` memakai `calc(... * var(--sigapp-space-ratio, 1))` serta tinggi/dimensi `px` memakai `calc(... * var(--sigapp-ui-scale, 1))` sehingga UI Scale dan Font Scale bergerak independen.
    - `public/assets/css/poskon-list-kavling.css`: Mengalikan seluruh `font-size` `px` tabel `#data_tables` dengan `var(--sigapp-font-scale, 1)`, spacing/padding/height `px` dengan `var(--sigapp-ui-scale, 1)`, dan spacing `rem` dengan `var(--sigapp-space-ratio, 1)`, serta menambahkan `.DTFC_LeftHeadWrapper table.dataTable` dan `.DTFC_LeftBodyWrapper table.dataTable` ke aturan `margin-top: 0 !important; margin-bottom: 0 !important;` (memperbaiki offset vertikal 6px FixedColumns).
  - **Deprecations:** Tidak ada.
- **`2026-11-24` [`UI_REPORT`] — Redesign Compact Table `#data_tables` pada List Posisi Konsumen (`list-kavling`):**
  - **Routes & Public Contracts:** Tidak ada perubahan rute HTTP maupun kontrak API/Service backend (100% `UI_REPORT` Frontend).
  - **Controller / Service / Repo / Model:** Tidak ada perubahan backend.
  - **View / CSS / JS:**
    - `app/Views/kavling/list-kavling.php`: Menambahkan root scope class `poskon-page` pada `<div class="app-content content poskon-page">`, memindahkan seluruh rule inline `#data_tables`, `.poskon-datatable-card .card-body`, dan `.poskon-action-cell` dari blok `<style>` ke CSS eksternal (mempertahankan rule `#riwayat_export` mobile media query), menambahkan helper `syncPoskonFixedHeaderWidths()` pada `applyPoskonTableHeight()` (plus trigger `document.fonts.ready` dan `columns.adjust()`), memperbaiki urutan `columnDefs` DataTables (`{ targets: [7, 9], orderable: true }` sebelum `{ targets: '_all', orderable: false }`), menyelaraskan target 29 (`.poskon-keterangan-status`) ke `width: '260px'`, dan menyesuaikan `#tb-BLOK` ke `120px`.
    - `public/assets/css/poskon-list-kavling.css`: Mempertahankan penuh style `#modal_export_progress` (L1–133) dan menambahkan section scoped `.poskon-page` (L135–629) untuk compact table `#data_tables`: opaque FixedColumns surface, penetralan override global `components.css` (`width: auto !important; min-width: 100% !important;`), visible 3-row compact header (`59px`, tone light `#f3f4f8`), proteksi hidden sizing `thead` (`height: 0`, `font-size: 10px`), panah sorting presisi (`#2057a3`, bebas SVG chevron), compact body rows (`padding: 2px 6px`, `font-size: 10.5px`) & inner-cell density (`.poskon-action-cell .btn.btn-sm`, pill `TUNAI`/`KPR`, `.badge`, `.poskon-referral`, `i.fa-check + br` hidden, `.poskon-keterangan-status` `260px`), compact DataTables chrome, fallback `.dark-layout`, dan responsivitas mobile `@media (max-width: 767.98px)` termasuk fix overflow `.dataTables_filter label`.
  - **Deprecations:** Rule inline `#data_tables`, `.poskon-datatable-card .card-body`, dan `.poskon-action-cell` di `<style>` `app/Views/kavling/list-kavling.php` dipindahkan ke `public/assets/css/poskon-list-kavling.css` (selector pre-existing `#tb_nama_konsumen`, `#tb_tgl_booking`, dll. pada view tetap dipertahankan).
- **`2026-11-24` [`FEATURE`] — Pembaruan Filter `#filter_status_kavling` (5 Status), Export Sinkron dengan Filter Aktif, & Progress Bar Export Posisi Konsumen:**
  - **Routes & Public Contracts:**
    - `app/Config/Routes.php`: Menambahkan rute `GET api/mkdt/posisi-konsumen/export/progress/(:segment)` -> `Api\Mkdt\PosisiKonsumenController::exportProgress/$1` (`RAW_JSON_READY`, mengembalikan `{ success, messages, data: { token, percent, stage, message, done }, token }`).
    - Memperbarui `POST export/poskon/(:segment)/(:segment)` & `POST api/mkdt/posisi-konsumen/export/(:segment)/(:segment)` (`Api\Mkdt\PosisiKonsumenController::exportPoskon`) untuk menerima parameter filter aktif penuh (`id_proyek`, `id_cluster`, `id_jalan`, `status_kavling`, `bulan_field`, `bulan`, `tahun`, `sp3k`, `wawancara`, `search`, `export_token`).
    - `GET|POST /api/mkdt/posisi-konsumen/meta` (`PosisiKonsumenService::getIndexData`): Memperbarui `meta.status_kavling_options` menjadi 5 opsi resmi (`semua`: `Semua Status`, `aktif`: `Kavling Aktif`, `indent`: `Akad Indent`, `akad`: `Akad AJB`, `ajb_indent`: `Akad AJB & Indent`).
  - **Controller / Service / Repo / Model:**
    - `app/Controllers/Api/Mkdt/PosisiKonsumenController.php`: Memperbarui `exportPoskon()` (baca filter penuh + `export_token`) dan menambahkan `exportProgress(string $token = '')`.
    - `app/Repositories/Mkdt/PosisiKonsumenRepository.php`: Memperbarui `normalizeStatusKavling()` (whitelist 5 nilai + alias `'booking' => 'aktif'`), `applyStatusKavlingFilter()` (5 aturan SQL pada `mkdt`), mengubah `applyBaseFilters()` dan `applyBaseSearch()` menjadi `public` untuk dipakai ulang oleh `PrintService`, serta menjaga kompatibilitas `getRawDataTables()`.
    - `app/Services/Mkdt/PosisiKonsumenService.php`: Memperbarui `getIndexData()` (`meta.status_kavling_options`) & `exportPoskon()` (meneruskan filter penuh & `$progressToken`), serta menambahkan `sanitizeExportToken()`, `getExportProgress()`, dan `writeExportProgress()` (cache atomik `WRITEPATH . 'cache/export_progress_<token>.json'` tanpa PHP Session lock).
    - `app/Services/Keuangan/PrintService.php` (lintas modul `Keuangan`): Memperbarui `exportPoskonPdf()`, `exportPoskonXlsx()`, `exportPBataloskonPdf()`, dan `exportBatalPoskonXlsx()` dengan dukungan `$filters` penuh, pelaporan progress (`buildPoskonExportRows()`, `resolvePoskonProjectName()`, `reportRowIterationProgress()`), penghapusan raw `header(...)` attachment yang bentrok JSON, serta guard `0` baris.
    - `app/Libraries/ModuleManager/ModuleCatalog.php`: Mendaftarkan `assets_css` (`laporan-booking-akad.css`, `poskon-list-kavling.css`) pada definisi modul `MKDT`.
    - `tests/unit/PosisiKonsumenFilterTest.php` *(baru)*: 8 unit tests (48 assertions) untuk validasi 5 filter status, SQL WHERE, progress cache, & guard `0` baris.
  - **View / CSS / JS:**
    - `app/Views/kavling/list-kavling.php`: Memperbarui `#filter_status_kavling` ke 5 opsi (`semua`, `aktif` [default `Kavling Aktif`], `indent`, `akad`, `ajb_indent`), menyinkronkan visibilitas kolom 9 (`TGL AKAD`) saat inisialisasi DataTable dan `applyPoskonFilters()` (`filterVal !== 'aktif'`), menambahkan HTML escaping pada chip filter aktif, menambahkan modal `#modal_export_progress` (Bootstrap 4 + `#2057a3`), serta memperbarui `export_file()` untuk mengirim seluruh filter aktif + `export_token`, polling progress setiap 350ms, menonaktifkan tombol selama export, penamaan file dinamis, dan memanggil `load_riwayat()`.
    - `public/assets/css/poskon-list-kavling.css` *(baru)*: Stylesheet eksternal scoped `#modal_export_progress` (dimuat via `filemtime()`).
    - `app/Views/pdf/poskon.php`: Menambahkan guard array `$poskon` kosong agar aman saat hasil filter export `0` baris.
  - **Deprecations:** Opsi UI `#filter_status_kavling` nilai `'booking'` (`Konsumen Booking`) dihapus dari dropdown UI dan `meta.status_kavling_options`; nilai `'booking'` dipertahankan sebagai alias internal ke `'aktif'` pada `PosisiKonsumenRepository::normalizeStatusKavling()` demi backward compatibility API.
- **`2026-11-22` [`REFACTOR`] — Penambahan Kontrak Publik Tipis `MkdtPricingService` untuk Isolasi Mutasi `mkdt.harga_net_ajb` oleh `SalesExternal`:**
  - **Routes & Public Contracts:** Tidak ada perubahan rute HTTP. Menambahkan kontrak PHP publik lintas modul `App\Services\Mkdt\MkdtPricingService::updateHargaNetAjb(int $idMkdt, float $hargaNetAjb): bool` (konsumen lintas modul: `App\Services\SalesExternal\SalesExternalService::saveFeeHeader()` dan `applyPriceRecalculationForMkdt()`).
  - **Controller / Service / Repo / Model:**
    - `app/Repositories/Mkdt/PosisiKonsumenRepository.php`: Menambahkan `__construct(?BaseConnection $db = null)` dan `updateHargaNetAjb(int $idMkdt, float $hargaNetAjb): bool` menggunakan Query Builder langsung (tanpa `MkdtModel` agar kompatibel lintas MySQL & SQLite test fixture tanpa `updated_at`).
    - `app/Services/Mkdt/MkdtPricingService.php` *(baru)*: Kontrak publik tipis (`__construct(?BaseConnection $db = null, ?PosisiKonsumenRepository $repo = null)` & `updateHargaNetAjb()`) yang berjalan dalam transaksi pemanggil tanpa membuka transaksi baru.
    - `app/Libraries/ModuleManager/ModuleCatalog.php`: Mendaftarkan `Mkdt/MkdtPricingService.php` pada blok `MKDT`.
  - **View / CSS / JS:** Tidak ada perubahan.
  - **Deprecations:** Tidak ada. *(Status ledger `#15 MKDT` pada `docs/MIGRATION_PROGRESS.md` tetap `COMPLETED (Catatan Minor)` karena temuan internal `MKDT` tidak menjadi target sesi ini).*
- `2026-11-22` [`AUDIT`] — Verifikasi migrasi modular `MKDT`: status ledger `COMPLETED (Catatan Minor)` (Score `100%`), dokumentasi temuan layering/boundary pada `MkdtFinancialBreakdownService`, `MkdtFinancialReconciliationService`, `NupService`, `PosisiKonsumenService`, shim Opsi A `Mkdt.php`, dan rute legacy `/promo/*`.
- **`2026-11-20` [`FEATURE`] — Penambahan Opsi `Semua Status` (`semua`) pada Filter Status Konsumen Posisi Konsumen (`list-kavling`):**
  - **Routes & Public Contracts:**
    - Tidak ada perubahan route di `app/Config/Routes.php`.
    - `GET|POST /api/mkdt/posisi-konsumen/meta` (`RAW_JSON_READY`): `data.status_kavling_options` kini memuat `['value' => 'semua', 'label' => 'Semua Status']` di urutan pertama sebelum `aktif`, `booking`, `indent`, `akad`.
    - `POST /list-kavling/ambil` dan `GET|POST /api/mkdt/posisi-konsumen/datatable` (termasuk `?format=raw` `RAW_JSON_READY`): parameter `status_kavling` kini menerima nilai `'semua'` (`mkdt.status_mkdt IN ('Booking', 'Akad')` — menampilkan gabungan Booking + Akad Indent + Akad tanpa Batal/NUP).
  - **Controller / Service / Repo / Model:**
    - `app/Repositories/Mkdt/PosisiKonsumenRepository.php`:
      - `normalizeStatusKavling(?string $statusKavling): ?string`: whitelist diperbarui menjadi `['semua', 'aktif', 'booking', 'indent', 'akad']`.
      - `applyStatusKavlingFilter(BaseBuilder $builder, string $statusKavling): void`: ditambahkan `case 'semua': $builder->whereIn('mkdt.status_mkdt', ['Booking', 'Akad']); break;`.
    - `app/Services/Mkdt/PosisiKonsumenService.php`:
      - `getIndexData(?string $status, int $userId, array $userGroups)`: menambahkan `['value' => 'semua', 'label' => 'Semua Status']` sebagai elemen pertama di `meta.status_kavling_options`.
  - **View / CSS / JS:**
    - `app/Views/kavling/list-kavling.php`: menambahkan `<option value="semua">Semua Status</option>` sebagai opsi pertama `#filter_status_kavling` (default tetap `aktif` / `Konsumen Aktif`); perilaku relokasi responsif (`mountStatusKavlingFilter`), visibilitas kolom 9 `TGL AKAD` untuk `semua`, dan chip filter aktif (`Status: Semua Status`) tetap konsisten.
  - **Deprecations:** Tidak ada.
- **`2026-11-20` [`FEATURE`] — Filter Status Konsumen (`status_kavling`) pada Posisi Konsumen (`list-kavling`) & Penguncian Field Pasangan (`Belum Kawin`) pada Modal Isi Data Konsumen:**
  - **Routes & Public Contracts:**
    - Tidak ada perubahan route di `app/Config/Routes.php`.
    - `GET|POST /api/mkdt/posisi-konsumen/meta` (`RAW_JSON_READY`): menambahkan `data.status_kavling_options` (`aktif`: Konsumen Aktif, `booking`: Konsumen Booking, `indent`: Konsumen Akad Indent, `akad`: Konsumen Akad) sambil mempertahankan `data.status_options`.
    - `POST /list-kavling/ambil` dan `GET|POST /api/mkdt/posisi-konsumen/datatable` (termasuk `?format=raw` `RAW_JSON_READY`): mendukung parameter baru `status_kavling` (`aktif` | `booking` | `indent` | `akad`). Jika `status_kavling` valid diberikan, filter menyaring secara presisi dan mengabaikan parameter legacy `akad`/`akad_indent`; jika tidak dikirim, alur legacy tetap dipertahankan 100% (untuk `list-kavling-akad.php` dan caller legacy).
  - **Controller / Service / Repo / Model:**
    - `app/Repositories/Mkdt/PosisiKonsumenRepository.php`:
      - Memperbarui `getBaseQuery($status = "Booking")` agar hanya menerapkan `where('mkdt.status_mkdt', $status)` bila `$status !== null && $status !== ''` (mempertahankan kompatibilitas caller seperti `PrintService::exportPoskonPdf()` & `PrintService::exportPoskonXlsx()`).
      - Menambahkan `normalizeStatusKavling(?string $statusKavling): ?string` dan `applyStatusKavlingFilter(BaseBuilder $builder, string $statusKavling): void` (menangani `aktif`, `booking`, `indent`, `akad` dengan `groupStart()...groupEnd()` untuk `aktif`).
      - Memperbarui `getRawDataTables(array $params, ?string $status = null)` dan `applyBaseFilters(BaseBuilder $builder, array $params)` untuk mendukung `status_kavling`.
    - `app/Services/Mkdt/PosisiKonsumenService.php`:
      - Memperbarui `getIndexData(?string $status, int $userId, array $userGroups)` dengan menambahkan `meta.status_kavling_options`.
      - Memperbarui `getDataTable($request, $status = null)` untuk mendukung `status_kavling` via `normalizeStatusKavling()` & `applyStatusKavlingFilter()` tanpa merusak jalur legacy.
  - **View / CSS / JS:**
    - `app/Views/kavling/list-kavling.php`:
      - Menambahkan `#poskon-tabs-bar`, `#poskon-status-filter-desktop-slot`, `#poskon-status-filter-mobile-slot`, `#poskon-status-filter-wrap`, dan 4 opsi pada `#filter_status_kavling` (`aktif` default, `booking`, `indent`, `akad`) beserta styling Select2 desktop/mobile.
      - Menambahkan helper `mountStatusKavlingFilter(isMobile)` untuk relokasi single-DOM Select2 antara `.poskon-tabs-bar` (desktop) dan `#modal-filter-lanjutan` (mobile `<= 767.98px`), auto-filter di desktop, tombol Terapkan di mobile, serta menyesuaikan `initPoskonTable()`, `applyPoskonFilters()`, `resetPoskonFilterFields()`, `removeFilterByKey()`, dan `renderActiveFilterChips()` (kolom 9 `TGL AKAD` tampil saat selain `booking`; endpoint selalu `list-kavling/ambil` dengan `status_kavling`).
    - `app/Views/siteplan/modal/mkdt-isi_data_konsumen.php`:
      - Menambahkan class `.idk-pasangan-field` pada `#idk-nama_pasangan`, `#idk-nik_pasangan`, `#idk-hp_pasangan`, `#idk-status_pekerjaan_pasangan`, dan `#idk-instansi_pasangan` beserta CSS scoped `:disabled` / `[readonly]` (termasuk `.dark-layout`).
    - `public/assets/js/siteplan/mkdt.js`:
      - Menambahkan `normalizeIdkMaritalStatus(value)` (normalisasi nilai NUP `"Belum Menikah"` / `"Menikah"` ke `"Belum Kawin"` / `"Kawin"`) dan `syncIdkMaritalStatusFields(options)` untuk mengunci field pasangan saat `"Belum Kawin"` (`disabled` & `readonly` pada 4 text input, `disabled` & lepas `required` pada `#idk-status_pekerjaan_pasangan`, pembersihan nilai saat user mengganti ke `"Belum Kawin"`, dan tetap menjaga kunci form bila form/select dalam kondisi `disabled` seperti `status_mkdt === "Batal"`), terhubung ke `change.idkMarital`, `shown.bs.modal.idkMarital`, `bindKavlingContext()`, `fillMkdt()`, `prepareConsumerReplacementForm()`, dan `#refresh-btn-idk_keu`.
  - **Deprecations:** Tidak ada.
- **`2026-11-15` [`API-BRIDGE`] — Penyesuaian JSON Bridge `Api\Mkdt\NupController` untuk SPA Siteplan Fase 3.3 (Sub-Fase 3.3.1):**
  - **Controller & Contracts (`app/Controllers/Api/Mkdt/NupController.php`):**
    - `list()`, `detail()`, `kavlingOptions()`, dan `kavlingHistory()` kini membaca parameter melalui `$this->readRequestData()` (mendukung JSON body, query, POST, & fallback `ActiveProyekService`), menggunakan `$this->validateData($input, ...)` (`errors` map pada HTTP `422`), dan mengembalikan envelope JSON konsisten (`status`, `success`, `messages`, `data`, `token`).
  - **View / CSS / JS & Verification:** Tidak ada perubahan view legacy `sigapp.dev`; terverifikasi QA `PASS` bersama `php spark module:sync MKDT`.
- **`2026-11-13` [`REFACTOR COMPLETE`] — Fase 6 Final Cross-Module QA PASS & Penyelesaian Migrasi MKDT:**
  - **Routes & Public Contracts:**
    - Seluruh 29 rute eksplisit Web/API MKDT (`\App\Controllers\Web\Mkdt\*`, `\App\Controllers\Api\Mkdt\*`), kontrak dual-mode `/api/mkdt/*?format=raw`, `/api/nup/*`, `/api/laporan/booking-akad/*`, serta redirect `/list-batal` -> `/list-kavling/batal` terverifikasi aktif dan konsisten.
  - **Controller / Service / Repo / Model:**
    - Inventori final modul `MKDT` terverifikasi lengkap dan sinkron: `REFACTORED | 100% | Ctrl: 9 | Serv: 12 | Repo: 9 | Model: 3 | Route: 29 | Tables: 7` (ditambah 19 Zero-Downtime Shims di `ModuleCatalog`).
  - **View / CSS / JS:**
    - Tidak ada perubahan kode aplikasi pada Fase 6; seluruh penanda `TODO(follow-up)` pada view legacy tetap terdokumentasi di `## Notes` sebagai backlog non-blocking.
  - **Deprecations:**
    - Status `@deprecated` in-place (Opsi A) pada `App\Controllers\Mkdt` terverifikasi zero runtime hit (`0 DEPRECATED_MKDT_HIT` pada log harian `log-2026-11-13.log`).
  - **Testing & Verification:**
    - Final Cross-Module QA `PASS`: `php spark module:status` (`MKDT = REFACTORED 100%`; global `14/17` refactored, rata-rata `91.2%`), `php spark module:sync MKDT --check-only` (`[OK]`), `tests/bin/run_booking_akad_suite.php` (`39/39 PASS`), PHPUnit unit (`76/80 PASS`; 4 fail pre-existing di `BookingAkadReportM2ChallengerTest.php` dari `bc174ee`) & DB (`42/43 PASS`; 1 fail pre-existing di `BookingAkadReportProyek13MetricsTest.php` dari `bc174ee`; seluruh unit & DB test `MkdtOperationServicesTest`, `MkdtFinancialBreakdownServiceTest`, `MkdtConsumerReplacementHistoryTest`, `BookingAkadReportService*Test`, dan 9 DB test lainnya `100% PASS`), Playwright E2E departemen MKDT (`citra`: `/list-kavling` + `#modal_detail`, `/list-kavling/akad`, `/list-kavling/batal`, `/list-batal` 302, `/list-stock`, `/promo`, `/laporan/booking-akad`, `/api/mkdt/*?format=raw`, `api/nup/list`), regresi lintas-modul Siteplan/Planning (`purnama` + `citra` di `/siteplan/view?id_proyek=13`), serta audit `writable/logs/log-2026-11-13.log` (`0 ERROR`, `0 CRITICAL`, `0 DEPRECATED_MKDT_HIT`).
    - Global ledger `docs/MIGRATION_PROGRESS.md` diperbarui: baris **#15 MKDT** -> `COMPLETED` (`15 Selesai | 0 Sedang Dikerjakan | 1 Antre (Pending)`).
- **`2026-11-13` [`REFACTOR & DEPRECATE`] — Fase 5 Migrasi MKDT (Deprecate Legacy Dead Methods di `Mkdt.php` — Opsi A, Pindah `Mkdt.php` ke `'shims'`, & Redirect `/list-batal`):**
  - **Routes & Public Contracts:**
    - `app/Config/Routes.php` L52: Mengganti rute broken `GET /list-batal` (`Mkdt::list_batal`) menjadi `$routes->addRedirect('/list-batal', '/list-kavling/batal')` (HTTP 302 redirect ke halaman Posisi Konsumen Batal).
    - Kontrak `/api/mkdt/*`, `/api/nup/*`, dan `/api/laporan/booking-akad/*` tetap tidak berubah.
  - **Controller / Service / Repo / Model:**
    - `app/Controllers/Mkdt.php`: Menambahkan anotasi kelas `@deprecated Zero-Downtime legacy shim`, menghapus dead code yatim (`$lpModel`, `$username`, `$mkdtHistoryService`, `get_kavling()`, `get_kavling_konsumen()`), serta menandai `@deprecated` + logging `log_message('warning', 'DEPRECATED_MKDT_HIT: ...')` pada 4 method Opsi A (`get_data_by_id()`, `save()`, `set_harga()`, `export_xlsx()`) dan 3 orphan public helper (`if_where()`, `format_tgl()`, `is_active()`), serta `@deprecated` pada helper internal `num()`.
    - `app/Libraries/ModuleManager/ModuleCatalog.php`: Memindahkan `app/Controllers/Mkdt.php` dari `'controllers'` ke `'shims'` pada definisi modul `MKDT` (`REFACTORED | 100% | Ctrl: 9 | Serv: 12 | Repo: 9 | Model: 3 | Route: 29 | Tables: 7`).
  - **View / CSS / JS:** Tidak ada perubahan.
  - **Deprecations:**
    - `App\Controllers\Mkdt` sepenuhnya berstatus Zero-Downtime shim (`@deprecated`) dengan observasi log `DEPRECATED_MKDT_HIT:` untuk `get_data_by_id()`, `save()`, `set_harga()`, `export_xlsx()`, `if_where()`, `format_tgl()`, dan `is_active()`, serta `@deprecated` pada `num()`.
    - Rute broken `Mkdt::list_batal` dihapus/diganti redirect `/list-batal` -> `/list-kavling/batal`.
  - **Testing & Verification:**
    - Diverifikasi `PASS` oleh `sigapp-qa`: Playwright (`/list-batal` -> 302 `/list-kavling/batal`, `/list-stock`), verifikasi log `DEPRECATED_MKDT_HIT: App\Controllers\Mkdt::format_tgl called by user 17`, `php spark module:status` (`MKDT: REFACTORED 100%`), `php spark module:deadcode MKDT`, PHPUnit `MkdtOperationServicesTest` (6/6, 55 assertions), dan `tests/bin/run_booking_akad_suite.php` (39/39 PASS).
- **`2026-11-13` [`REFACTOR & BUGFIX`] — Fase 4 Migrasi MKDT (Dekomposisi Stock, Standing Instruction, & Batal Booking; Dual-Mode `/api/mkdt/*`; Perbaikan `surat_batal` Upload-Before-Update & `surat_batal_access_url`):**
  - **Routes & Public Contracts:**
    - Web: `GET /list-stock` -> `\App\Controllers\Web\Mkdt\StockController::index`.
    - API Dual-Mode (`/api/mkdt/*`, `?format=raw` = Full JSON via `isRawFormat()` dengan penanda `// TODO(full-json)` pada `MkdtOperationController`):
      - `GET|POST /api/mkdt/operations/meta` -> `MkdtOperationController::meta`
      - `GET|POST /api/mkdt/stock/list` -> `MkdtOperationController::getListStock`
      - `GET|POST /api/mkdt/si` -> `MkdtOperationController::getSi`
      - `POST /api/mkdt/si/save` -> `MkdtOperationController::saveSi`
      - `GET|POST /api/mkdt/batal/detail` -> `MkdtOperationController::getBatal`
      - `POST /api/mkdt/batal/simpan` -> `MkdtOperationController::simpanBatal`
    - Legacy Zero-Downtime Routes (`/mkdt/{getListStock,getliststock,getsi,saveSI,savesi,batal_mkdt,simpan_batal}`) -> langsung ke `App\Controllers\Api\Mkdt\MkdtOperationController`.
  - **Controller / Service / Repo / Model:**
    - `app/Repositories/Mkdt/StockRepository.php`, `StandingInstructionRepository.php`, `BatalBookingRepository.php`: Ekstraksi query kavling stock, `list_si`/`si`, dan `mkdt`/`log_pembayaran` pembatalan booking.
    - `app/Services/Mkdt/StockService.php`, `StandingInstructionService.php`, `BatalBookingService.php`: Business logic stock dual-mode, transaksi SI + `FileAccessService` + `MkdtHistoryService::log()`, serta pembatalan booking (perbaikan bug upload `surat_batal` via `FileAccessService::storeAs()` **sebelum** `updateMkdtBatal()`, penambahan `surat_batal_access_url` pada `batal_mkdt`/`getDetail()` dan hasil `cancelBooking()`, serta notifikasi `NotificationEvent::BATAL_BOOKING`).
    - `app/Controllers/Web/Mkdt/StockController.php` & `app/Controllers/Api/Mkdt/MkdtOperationController.php`: Thin Web & API Controllers.
    - `app/Controllers/Mkdt.php`: Menambahkan `initController()` forwarding serta shim `@deprecated` untuk `list_stock()`, `getListStock()`, `getsi()`, `saveSI()`, `batal_mkdt()`, `simpan_batal()`.
    - `app/Config/Routes.php` & `app/Libraries/ModuleManager/ModuleCatalog.php`: Registrasi rute Fase 4 dan penambahan `si`, `list_si` ke `owner_tables`.
  - **View / CSS / JS:**
    - `app/Views/kavling/list-stock.php`: Penambahan penanda `<!-- TODO(follow-up): migrate /mkdt/getListStock AJAX call to /api/mkdt/stock/list?format=raw -->` di baris 1.
  - **Deprecations:**
    - Method `Mkdt::{list_stock,getListStock,getsi,saveSI,batal_mkdt,simpan_batal}` dan rute legacy `/mkdt/*` terkait berstatus `@deprecated` Zero-Downtime.
  - **Testing & Verification:**
    - Diverifikasi `PASS` oleh `sigapp-qa`: Playwright E2E (`/list-stock`, `#modals-si`, `#modal-batal`, `/api/mkdt/*?format=raw`), PHPUnit (`tests/unit/MkdtOperationServicesTest.php` 6 tests / 55 assertions; gabungan MKDT 19 tests / 86 assertions), `tests/bin/run_booking_akad_suite.php` (39/39 PASS), DB transaction rollback check (`FILE_STORED_BEFORE_UPDATE: YES`), dan `php spark module:status` (MKDT `80%` `MAPPED`).
- **`2026-11-13` [`REFACTOR & BUGFIX`] — Fase 3 Migrasi MKDT (Pemisahan Web & API Controller PosisiKonsumen, Explicit Routes `/api/mkdt/posisi-konsumen/*`, Zero-Downtime Shim, & Bugfix Double-Nesting `list-kavling.php`):**
  - **Routes & Public Contracts:**
    - Web: `GET /list-kavling`, `GET /list-kavling/(:segment)` -> `\App\Controllers\Web\Mkdt\PosisiKonsumenController::index`.
    - Legacy Zero-Downtime AJAX Routes (langsung ke API Controller default mode):
      - `POST /list-kavling/ambil` -> `\App\Controllers\Api\Mkdt\PosisiKonsumenController::getDataTables`
      - `POST /list-kavling/akad/ambil` -> `\App\Controllers\Api\Mkdt\PosisiKonsumenController::getDataTablesAkad`
      - `POST /list-kavling/batal/ambil` -> `\App\Controllers\Api\Mkdt\PosisiKonsumenController::getDataTablesBatal`
      - `POST /export/poskon/(:segment)/(:segment)` -> `\App\Controllers\Api\Mkdt\PosisiKonsumenController::exportPoskon/$1/$2`
      - `POST /riwayat/poskon/(:segment)` -> `\App\Controllers\Api\Mkdt\PosisiKonsumenController::getRiwayatExport/$1`
    - API Dual-Mode (`/api/mkdt/posisi-konsumen/*`, `?format=raw` = `RAW_JSON_READY` dengan penanda `// TODO(full-json)` pada `PosisiKonsumenController::isRawRequest()`):
      - `GET|POST /api/mkdt/posisi-konsumen/meta`
      - `GET|POST /api/mkdt/posisi-konsumen/datatable`, `/datatable/(:segment)`, `/datatable-akad`, `/datatable-batal`
      - `POST /api/mkdt/posisi-konsumen/export/(:segment)/(:segment)`
      - `GET|POST /api/mkdt/posisi-konsumen/riwayat/(:segment)`
  - **Controller / Service / Repo / Model:**
    - `app/Repositories/Mkdt/PosisiKonsumenRepository.php`: Tambah `getFirstProyek`, `getPphList`, `getPpnList`, `getLiKeu`, `getConfigShapeMap`, `getChecklistSubItemsWithGroup`, `getHakAksesByUser`, `getRawDataTables`, `getRawDataTablesBatal`.
    - `app/Services/Mkdt/PosisiKonsumenService.php`: Tambah `getIndexData`, `userHasProjectAccess`, `getRawDataTables`, `getRawDataTablesBatal`, `exportPoskon` (pakai `ActiveProyekService::resolveAndGet()` dengan fallback `getFirstProyek()`).
    - `app/Controllers/Web/Mkdt/PosisiKonsumenController.php`: Thin Web Controller (`index`).
    - `app/Controllers/Api/Mkdt/PosisiKonsumenController.php`: Thin API Controller (`extends BaseApiController`, dual-mode `?format=raw`, `meta`, DataTables, `exportPoskon`, `getRiwayatExport`).
    - `app/Controllers/PosisiKonsumen.php`: Zero-Downtime delegator shim (`initController()`, 0 layer violations; memperbaiki `exportPoskonPdf`/`exportPoskonXlsx` legacy yang sebelumnya memanggil method `PrintService` yang tidak ada).
    - `app/Config/Routes.php` & `app/Libraries/ModuleManager/ModuleCatalog.php`: Registrasi rute Web/API/Legacy PosisiKonsumen, penambahan `riwayat_export_poskon` ke `owner_tables`, serta pembaruan `controllers` dan `shims`.
  - **View / CSS / JS:**
    - `app/Views/kavling/list-kavling.php`, `list-kavling-akad.php`, `list-kavling-batal.php`: Penanda `<!-- TODO(follow-up) -->` pada L1 untuk migrasi endpoint AJAX & asset ke `/api/mkdt/posisi-konsumen/*?format=raw`.
    - `app/Views/kavling/list-kavling.php` L716–721 & L1634 (Fase 3B): Memperbaiki bug pembacaan double-nesting `$data['data'][...]` menjadi variabel langsung `$has_akses`, `$pph`, `$ppn`, `$li_keu`, `$conf`, `$proyek` dengan fallback aman dan passing data yang tepat ke partial `siteplan/partials/modal_detail`.
  - **Deprecations:**
    - `App\Controllers\PosisiKonsumen` (beserta `exportPoskonPdf()`, `exportPoskonXlsx()`, `format_tgl()`, `is_active()`) serta AutoRoute `/posisi_konsumen/*` dan endpoint AJAX legacy `/list-kavling/*/ambil`, `/export/poskon/*`, `/riwayat/poskon/*` berstatus `@deprecated` Zero-Downtime.
  - **Testing & Verification:**
    - Diverifikasi `PASS` oleh `sigapp-qa` (`2026-11-13 12:22`): `php -l` bersih, `php spark module:status` (`MKDT: MAPPED 80%`, 0 layer violations di `PosisiKonsumen.php`), `php spark module:deadcode MKDT`, PHPUnit (`10/10` pass), dan Playwright E2E + verifikasi dual-mode `?format=raw` pasca-perbaikan bug double-nesting `list-kavling.php` (`PASS`, 0 console error).
- **`2026-11-13` [`REFACTOR & BUGFIX`] — Fase 2 Migrasi MKDT (Dekomposisi Subdomain Promo: Web & API Controller, Service, Repository, Zero-Downtime Shim, & Bugfix UI Promo):**
  - **Routes & Public Contracts:**
    - Web: `GET /promo` -> `\App\Controllers\Web\Mkdt\PromoController::index`.
    - API Dual-Mode (`?format=raw` = Full JSON `RAW_JSON_READY` dengan penanda `// TODO(full-json)` pada `PromoController::isRawRequest()`):
      - `GET|POST /api/mkdt/promo/meta`
      - `GET|POST /api/mkdt/promo/{datatable,getdatatable,getDataTable}`
      - `GET|POST /api/mkdt/promo/{all,getall,getAll}`
      - `GET|POST /api/mkdt/promo/{getone,getOne}` & `/{getone,getOne}/(:num)`
      - `POST /api/mkdt/promo/add`, `POST /api/mkdt/promo/edit` & `/edit/(:num)`, `POST /api/mkdt/promo/remove` & `/remove/(:num)`
    - Legacy Zero-Downtime Routes: `GET /promo/index`, `GET|POST /promo/{getDataTable,getdatatable,getAll,getall,getOne,getone,getOne/(:num),getone/(:num)}`, `POST /promo/{add,edit,edit/(:num),remove}` -> `App\Controllers\Promo::*`.
  - **Controller / Service / Repo / Model:**
    - `app/Repositories/Mkdt/PromoRepository.php`: Query builder tabel `promo` join `proyek` + `users` (`getProyekList`, `getDataTables`, `getAll`, `getById`, `insert`, `updateById`, `deactivate`); menghapus anomali legacy `ClusterModel` pada `getAll()`.
    - `app/Services/Mkdt/PromoService.php`: Business logic Promo, validasi CI4, `cleanNumeric()`, `formatDate()` safe zero-date, `statusBadge()`, dan dual-mode DataTables/`getAll`.
    - `app/Controllers/Web/Mkdt/PromoController.php`: Thin Web Controller (`index()`).
    - `app/Controllers/Api/Mkdt/PromoController.php`: Thin API Controller (`extends BaseApiController`, `meta`, `getDataTable`, `getAll`, `getOne`, `add`, `edit`, `remove`), mengembalikan JSON 404/422 tanpa HTML exception.
    - `app/Controllers/Promo.php`: Zero-Downtime legacy delegator shim (`initController()` meneruskan request/response/logger, 0 layer violations).
    - `app/Config/Routes.php` & `app/Libraries/ModuleManager/ModuleCatalog.php`: Registrasi rute Promo Web/API/Legacy dan pembaruan inventori file MKDT (termasuk `App\Controllers\Promo` pada `'shims'`).
  - **View / CSS / JS:**
    - `app/Views/promo/index.php`: Penanda `// TODO(follow-up)` di L9 untuk migrasi AJAX `/promo/*` ke `/api/mkdt/promo/*?format=raw` + ekstraksi inline JS/CSS ke aset eksternal, serta perbaikan Fase 3B untuk 3 bug JS eksisting: (1) hapus re-deklarasi `const base_url` (bentrok `template/menu.php`), (2) inisialisasi tunggal `$('#add-form').validate(...)` + `resetPromoForm()` agar `Add -> Edit` mengirim `POST /promo/edit` (bukan duplikat ke `/promo/add`), dan (3) isi `$("#idProyek").val(r.id_proyek).trigger('change')` pada `edit()` + guard null-safe `promoDateFields`.
  - **Deprecations:**
    - `App\Controllers\Promo` (dan method `if_where()`, `is_active()`, `format_tgl()`) serta rute `/promo/*` (selain `GET /promo`) berstatus `@deprecated` Zero-Downtime shim.
  - **Testing & Verification:**
    - Diverifikasi `PASS` oleh `sigapp-qa` (`2026-11-13 12:01`): `php -l` bersih, `php spark module:status` (`MKDT: MAPPED 80%`, 0 layer violations di `Promo.php`), `php spark module:deadcode MKDT`, PHPUnit (`10/10` pass), dan Playwright E2E ulang pasca-perbaikan 3 bug JS di `/promo` (`PASS`, 0 console error).
- **`2026-11-13` [`REFACTOR`] — Fase 0 & 1 Migrasi MKDT (Baseline, Pembersihan Dead Code, Pemindahan Modern Layer ke Subfolder `Mkdt/`, & Bugfix `/list-stock`):**
  - **Routes & Public Contracts:**
    - `app/Config/Routes.php`: Memperbarui namespace eksplisit menjadi `\App\Controllers\Web\Mkdt\BookingAkadReportController::index` (`GET /laporan/booking-akad`), grup `api/laporan/booking-akad` ke namespace `App\Controllers\Api\Mkdt`, dan grup `api/nup` ke namespace `App\Controllers\Api\Mkdt`.
    - Kontrak JSON dan public PHP service antar-modul tetap identik (Zero-Downtime).
  - **Controller / Service / Repo / Model:**
    - `app/Controllers/Mkdt.php`: Menghapus dead commented code pada L801–1515 (file menyusut menjadi 1257 baris) serta bugfix Fase 3B pada `Mkdt::list_stock()` mengisi `$data['data']['proyek']` via `(new \App\Services\Proyek\ActiveProyekService())->resolveAndGet()` dengan fallback objek aman (`id_proyek => null, nama_proyek => ''`).
    - Memindahkan 3 modern controllers ke subfolder `Mkdt/`: `App\Controllers\Api\Mkdt\NupController`, `App\Controllers\Web\Mkdt\BookingAkadReportController`, dan `App\Controllers\Api\Mkdt\BookingAkadReportController`.
    - Memindahkan 8 services ke subfolder `Mkdt/`: `App\Services\Mkdt\{MkdtHistoryService, MkdtSettlementService, MkdtFinancialBreakdownService, MkdtFinancialReconciliationService, PosisiKonsumenService, KonsumenService, NupService, BookingAkadReportService}`.
    - Memindahkan 5 repositories ke subfolder `Mkdt/`: `App\Repositories\Mkdt\{MkdtHistoryRepository, PosisiKonsumenRepository, KonsumenRepository, NupRepository, BookingAkadReportRepository}`.
    - `app/Libraries/ModuleManager/ModuleCatalog.php`: Memperbarui inventori MKDT termasuk mendaftarkan 16 file Zero-Downtime Shims pada kunci `'shims'`.
  - **View / CSS / JS:**
    - `app/Views/siteplan/mkdt.php` (L1693, 1709, 1778, 1797 — Bugfix Fase 3B): Menambahkan guard null-safe + `esc($data['proyek']->nama_proyek ?? ...)` pada modal Turun Pembangunan dan Set Harga.
    - Belum ada pengalihan frontend JS/View ke `/api/mkdt/*` (ditandai sebagai follow-up pasca-migrasi).
  - **Deprecations:**
    - Penambahan 16 Zero-Downtime namespace shims pada `App\Controllers\{Api,Web}\*`, `App\Services\*`, dan `App\Repositories\*` yang mewarisi kelas kanonik `*\Mkdt\*`.
    - Keputusan Fase 0 (Opsi A): `Mkdt::save`, `Mkdt::set_harga`, `Mkdt::get_data_by_id`, `Mkdt::export_xlsx` akan di-deprecate in place + log warning pada Fase 5.
  - **Testing & Verification:**
    - Diverifikasi `PASS` oleh `sigapp-qa` (2026-11-13 11:40): `php spark module:status` (`MKDT: MAPPED 80%`), `php spark module:deadcode MKDT`, `php -l` bersih, `tests/bin/run_booking_akad_suite.php` (39/39 pass), PHPUnit (82 tests / 882 assertions pass), dan Playwright E2E (termasuk verifikasi `/list-stock` pasca-perbaikan HTTP 200 OK tanpa error).
- **`2026-11-05` [`BUGFIX`] — Penyelarasan Perhitungan 5 Kolom Status (Booking, Wawancara, SP3K, Akad Indent, Akad AJB) pada Laporan Booking & Akad:**
  - **Routes & Public Contracts:**
    - Tidak ada rute baru; kontrak endpoint `/laporan/booking-akad`, `/api/laporan/booking-akad/summary`, dan `/api/laporan/booking-akad/detail` tetap.
  - **Controller / Service / Repo / Model:**
    - `App\Repositories\BookingAkadReportRepository`:
      - Penyelarasan perhitungan 5 kolom status pada `getAvailableYearBounds()`, `getMonthlyStatusTotals()`, dan `compileDetailQuery()` menggunakan helper kondisi kualifikasi dan fallback tanggal efektif (`stageDateSql()`):
        1. `booking`: dihitung dari `m.booking_tgl` (`m.booking_tgl IS NOT NULL AND m.booking_tgl > '1970-01-01'`), dan sub-metrik konversi `booking_converted_akad` menggunakan `akadAjbConditionSql() OR akadIndentConditionSql()`.
        2. `wawancara`: dihitung dari `wawancaraConditionSql()` (`COALESCE(m.wawancara, 0) = 1 OR (m.wawancara_tgl IS NOT NULL AND m.wawancara_tgl > '1970-01-01')`) dengan `stageDateSql('m.wawancara_tgl')`.
        3. `sp3k`: dihitung dari `sp3kConditionSql()` (`COALESCE(m.sp3k, 0) = 1 OR (m.sp3k_tgl IS NOT NULL AND m.sp3k_tgl > '1970-01-01') OR (m.sp3k_no IS NOT NULL AND TRIM(m.sp3k_no) != '' AND TRIM(m.sp3k_no) != '-')`) dengan `stageDateSql('m.sp3k_tgl')`.
        4. `akad_indent`: dihitung dari `akadIndentConditionSql()` (`COALESCE(m.akad_indent, 0) = 1 OR (m.akad_indent_tgl IS NOT NULL AND m.akad_indent_tgl > '1970-01-01')`) dengan `stageDateSql('m.akad_indent_tgl')`.
        5. `akad_ajb`: dihitung dari `akadAjbConditionSql()` (`COALESCE(m.akad, 0) = 1 OR (m.akad_tgl IS NOT NULL AND m.akad_tgl > '1970-01-01')`) dengan `stageDateSql('m.akad_tgl')`.
    - `App\Services\BookingAkadReportService`:
      - Penyelarasan `resolveStatusTerakhir()` dan `resolveTanggalStatusTerakhir()` (termasuk penambahan helper `isValidDate()`, `hasValidSp3kNo()`, `firstValidDate()`, serta dukungan alias `tgl_akad`/`akad_tgl`).
  - **View / CSS / JS:** Tidak ada perubahan.
  - **Testing & Verification:**
    - `tests/database/BookingAkadReportLiveDbTest.php` (9 tests, termasuk `TC-R09` verifikasi kesesuaian total 5 kolom dengan kondisi database Proyek 13).
    - `tests/unit/BookingAkadReportServiceOverhaulTest.php` (memperluas `TC-B07` untuk aturan berbasis tanggal dan nomor SP3K).
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-11-04` [`UI_REPORT & BUGFIX`] — Pembaruan Laporan Booking & Akad: Matriks 6 Kolom, Konversi di Kolom Booking, Event-Based Monthly Totals, Modal Detail 7 Kolom (Status Terakhir & Catatan), serta Perbaikan Stacked Modal Detail:**
  - **Routes & Public Contracts:**
    - Kontrak payload API `/api/laporan/booking-akad/summary` dan `/api/laporan/booking-akad/detail` tetap konsisten.
    - Sorting server-side DataTables mendukung kolom ke-6 (index 5) yang dipetakan ke `booking_akad.catatan_mkdt`.
  - **Controller / Service / Repo / Model:**
    - `App\Repositories\BookingAkadReportRepository`:
      - `getAvailableYears(int $idProyek)` & `getAvailableYearBounds(int $idProyek)`: Memperluas pemindaian batas tahun mencakup seluruh tanggal milestone aktivitas (`booking_tgl`, `wawancara_tgl`, `sp3k_tgl`, `akad_indent_tgl`, `akad_tgl`, dan tanggal batal efektif via `batalDateSql()`) dengan filter aman `> '1970-01-01'`.
      - `getMonthlyStatusTotals(int $idProyek, array $years)`: Menghitung agregasi event-based bulanan per kolom sesuai tanggal terjadinya masing-masing status pada bulan bersangkutan (`booking`, `wawancara`, `sp3k`, `batal`, `akad_indent`, `akad_ajb`) ditambah metrik konversi kohort booking (`total_booking_cohort`, `booking_converted_akad`).
      - `compileDetailQuery(...)`: Menyelaraskan filter kategori modal detail dengan rentang bulan tanggal aktivitas kategori terkait, sehingga `recordsTotal` modal detail identik 100% dengan angka pada sel matriks.
    - `App\Services\BookingAkadReportService`:
      - `normalizeDataTableRequest(array $request)`: Memperbarui pemetaan index dan nama kolom sorting DataTables (kolom index 5 memetakan ke `booking_akad.catatan_mkdt`).
  - **View / CSS / JS:**
    - `app/Views/laporan/booking-akad.php`:
      - Restrukturisasi thead modal detail `#booking_akad_detail_table`: kolom ke-5 `Status Terakhir` (`text-left`), kolom ke-6 `Catatan / Keterangan` (`text-left`).
      - Menjadikan pemuatan vendor jQuery kondisional (`if (typeof window.jQuery === 'undefined')`).
      - Menghapus deklarasi global `var loaded = [];` yang bentrok dengan `let loaded = [];` di `scripts.js:346` (memperbaiki fatal SyntaxError).
      - Menambahkan fallback objek `dt_proyek.id_perumahan_sikumbang`.
    - `public/assets/js/laporan-booking-akad.js`:
      - Menghapus kolom mandiri `Konversi (%)` pada tabel matriks (menjadi tepat 6 kolom per tahun).
      - Menggabungkan persentase konversi kohort ke dalam kolom `Booking` (pada baris bulanan dan Total Tahun via `.booking-cell-wrapper` & `.booking-konversi-sub`).
      - Memperbarui DataTables modal detail: kolom 5 menampilkan tanggal status terakhir + badge status; kolom 6 menampilkan teks catatan MKDT.
      - Integrasi stacked modal `openKavlingDetailModal()` dengan helper global `window.initSigappModalStacking()` di `scripts.js` (z-index 1070 di atas modal laporan 1050).
    - `public/assets/css/laporan-booking-akad.css`: Styling scoped untuk sel booking (`.booking-cell-wrapper`, `.booking-konversi-sub`), sel status (`.booking-akad-status-cell`, `.booking-akad-status-date`), dan teks catatan (`.booking-akad-catatan-text`).
  - **Testing & Verification:**
    - `tests/database/BookingAkadReportLiveDbTest.php` (8 tests, 556 assertions).
    - `tests/unit/BookingAkadReportServiceTest.php` (17 tests, 89 assertions).
    - `tests/bin/run_booking_akad_suite.php` (38 tests, 100% pass).
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-11-04` [`FEATURE / UI_REPORT`] — Overhaul Laporan Perhitungan Booking & Akad (6 Status Transaksi, Konversi Real Uniq ID, Modal Detail 7 Kolom & Siteplan Integration, Perataan Teks):**
  - **Routes & Public Contracts:**
    - Mengonfirmasi endpoint terstruktur: `GET /laporan/booking-akad` (Web View), `POST /api/laporan/booking-akad/summary` (JSON Matriks), dan `POST /api/laporan/booking-akad/detail` (JSON DataTables).
    - Memperbarui payload response JSON `summary` dengan 6 kategori status transaksi (`booking`, `wawancara`, `sp3k`, `batal`, `akad_indent`, `akad_ajb`) dan metrik konversi cohort riil `konversi` pada level bulanan dan baris total tahunan.
    - Menetapkan skema data terstruktur 7 kolom pada payload response JSON `detail`: `id_mkdt`, `id_kavling`, objek `kavling` (`nama_jalan`, `no_kavling`, `sales`), objek `konsumen` (`nama_konsumen`, `tipe_rumah`, `is_subsidi`), `tanggal_booking`, `status_terakhir`, `status_terakhir_badge`, `tanggal_status_terakhir`, `catatan_mkdt`, dengan tetap menyertakan kompatibilitas field flat (`alamat_kavling`, `sales`, `nama_konsumen`, `tipe_rumah`, `nominal`).
  - **Controller / Service / Repo / Model:**
    - `App\Controllers\Web\BookingAkadReportController`: Pemisahan Web Controller dengan verifikasi hak akses URL via `MenuAccessService::canAccessUrl()` dan penyediaan data tahun transaksi aktif.
    - `App\Controllers\Api\BookingAkadReportController`: Pemisahan API Controller dengan sanitasi request komparasi 2 tahun, output respon JSON terstruktur, dan penanganan exception `InvalidArgumentException`.
    - `App\Services\BookingAkadReportService`: Implementasi 6 status transaksi resmi (`CATEGORIES`), perhitungan rasio konversi cohort riil per bulan dan total tertimbang tahunan berbasis `mkdt.uniq_id`, pembatasan nilai $[0.0\%, 100.0\%]$ untuk eliminasi anomali 1400%, penentuan hierarki status terakhir (`Batal` > `Akad AJB` > `Akad Indent` > `SP3K` > `Wawancara` > `Booking`), fallback catatan transaksi bertingkat, dan normalisasi DataTables 7 kolom.
    - `App\Repositories\BookingAkadReportRepository`: Implementasi method `getMonthlyStatusTotals()` dan `getSummary()` dengan single-pass conditional aggregation SQL (`SUM(CASE ...)` dan `COUNT(DISTINCT ...)`), penanganan safe zero-date filtering (`> '1970-01-01'`), join tabel `hargajual` & `tipe` untuk akurasi tipe pricelist, serta pagination dan filter pencarian DataTables pada `getDetailRows()`.
  - **View / CSS / JS:**
    - `app/Views/laporan/booking-akad.php`: Restrukturisasi thead modal detail `#booking_akad_detail_table` menjadi tepat 7 kolom terstruktur, eliminasi kolom legacy `Jenis Laporan` dan `Nominal`, include modal detail styles `siteplan/partials/modal_detail_styles`, include vendor Flatpickr (`flatpickr.min.js`), dan inisialisasi variabel global pelindung `window.base_url` serta `window.loaded`.
    - `public/assets/js/laporan-booking-akad.js`: Pembaruan rendering header matriks bulanan (`colspan="7"`), DataTables modal detail 7 kolom dengan mapping custom renderer (muted sales, subsidi badge, status badge + catatan, tanggal format), tombol aksi pemanggil modal unit kavling `#modal_detail`, dan konfigurasi Chart.js 6 status.
    - `public/assets/css/laporan-booking-akad.css`: Penambahan kelas badge semantik untuk 6 status transaksi (`.booking-akad-badge-*`), penyesuaian min-width matriks (1200px single year, 2200px comparison mode), dan penegakan aturan perataan teks tegas (rata kiri teks, rata kanan nominal/angka, rata tengah tanggal/persentase).
  - **Testing & Verification:**
    - Pembuatan dan pembaruan suite pengujian: `tests/unit/BookingAkadReportServiceOverhaulTest.php` (25 tests, 83 assertions), `tests/unit/BookingAkadReportServiceTest.php` (17 tests, 89 assertions), `tests/database/BookingAkadReportLiveDbTest.php` (7 tests, 330 assertions pada Proyek 13 "Sanggar Indah Palastri"), dan standalone suite runner `tests/bin/run_booking_akad_suite.php` (38 tests, 100% pass rate).
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-11-03` [`UI_REPORT`] — Sinkronisasi Otomatis Switch Akad Indent (`#akad_indent`) dan Akad AJB (`#akad`) dengan Tipe Akad (`#is_ajb` PPJB/AJB) pada Modal Form MKDT:**
  - **Routes & Public Contracts:** Tidak ada perubahan rute atau kontrak backend (100% frontend interaktivitas).
  - **Controller / Service / Repo / Model:** Tidak ada perubahan backend.
  - **View / CSS / JS:**
    - `public/assets/js/siteplan/mkdt.js`: Memperbarui event listener `change` pada switch `#akad_indent` dan `#akad` di `#modal_divisi4`. Menambahkan sinkronisasi status dua arah untuk `#is_ajb`: jika `#akad_indent` aktif dan `#akad` nonaktif, `#is_ajb` otomatis diset `'PPJB'`; jika `#akad` aktif, `#is_ajb` otomatis diset `'AJB'`; jika `#akad` dinonaktifkan saat `#akad_indent` masih aktif, `#is_ajb` kembali ke `'PPJB'`; jika kedua switch nonaktif, `#is_ajb` di-reset ke string kosong `''`. Serta mereset tanggal `#akad_indent_tgl` atau `#akad_tgl` saat masing-masing switch dinonaktifkan.
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-11-03` [`UI_REPORT`] — Sinkronisasi Otomatis Switch Status Akad AJB (`#akad`) dengan Dropdown Tipe Akad (`#is_ajb`) dan Reset Tanggal Akad (`#akad_tgl`) pada Modal Form MKDT:**
  - **Routes & Public Contracts:** Tidak ada perubahan rute atau kontrak backend (100% frontend interaktivitas).
  - **Controller / Service / Repo / Model:** Tidak ada perubahan backend.
  - **View / CSS / JS:**
    - `public/assets/js/siteplan/mkdt.js`: Menambahkan event listener `change` pada switch `#akad` (Status Akad AJB) di modal form MKDT (`#modal_divisi4` / `#fm-mkdt`). Saat `#akad` dicentang (checked), nilai dropdown `#is_ajb` otomatis diubah menjadi `'AJB'`. Saat uncheck, field tanggal `#akad_tgl` dikosongkan via `setDatePicker(null, ...)` dan nilai `#is_ajb` di-reset kembali menjadi string kosong (`''`).
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-11-03` [`BUGFIX/UI_REPORT`] — Penyaringan Eksklusif Status Akad Indent pada Filter Sidebar Posisi Konsumen (`akad_indent == 1` & `akad == 0`):**
  - **Frontend:**
    - `app/Views/kavling/list-kavling.php`: Menambahkan payload AJAX DataTables `data.akad = ($("#filter_status_kavling").val() === 'indent') ? 0 : ''` saat filter status kavling dipilih "Akad Indent".
  - **Backend (Service):**
    - `App\Services\PosisiKonsumenService`: Memperbarui query filter `akad` dan `akad_indent` menggunakan pengecekan eksplisit `!== null && !== ''`. Ketika filter `akad_indent == 1` aktif, builder otomatis mengunci kriteria `mkdt.akad = 0` sehingga unit yang sudah mencapai Akad AJB (`akad = 1`) tidak muncul pada list Akad Indent.
    - `App\Services\TransaksiService`: Memperbarui sinkronisasi status pada `saveStatus` agar penandaan `status_mkdt = 'Akad'` tidak memaksa `akad = 1` bila unit kavling hanya melakukan Akad Indent.
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-11-03` [`BUGFIX/UI_REPORT`] — Penyesuaian Kondisi Tampilan Badge "Akad Indent" pada Kolom Nama Blok (BLOK) DataTables Posisi Konsumen:**
  - **Backend (Repository & Service):**
    - `App\Repositories\PosisiKonsumenRepository`: Menambahkan seleksi `mkdt.akad` pada `getBaseQuery()` SELECT fields agar status Akad AJB tersedia di row data transformer.
    - `App\Services\PosisiKonsumenService`: Memperbarui transformer kolom `nama_jalan` sehingga badge biru `"Akad Indent"` hanya dirender jika unit berstatus Akad Indent aktif dan belum Akad AJB (`$isAkadIndent && !$isAkadAjb` / `akad_indent == 1 && akad == 0`). Jika unit sudah mencapai tahap Akad AJB (`akad == 1`), badge `"Akad Indent"` otomatis disembunyikan.
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-11-02` [`UI_REPORT`] — Penyesuaian Tampilan Kolom TGL AKAD DataTables Posisi Konsumen (Eksklusif AJB jika sudah AJB, atau Indent jika belum AJB):**
  - **Backend (Service):**
    - `App\Services\PosisiKonsumenService`: Memperbarui transformer kolom `akad_tgl` pada `getDataTable()`. Jika unit kavling sudah mencapai tahap Akad AJB (`!empty(akad_tgl)`), kolom secara eksklusif hanya menampilkan badge hijau (`AJB: <tgl>`). Jika unit belum mencapai tahap AJB namun sudah Akad Indent (`!empty(akad_indent_tgl)`), kolom menampilkan badge biru (`Indent: <tgl>`). Jika belum keduanya, kolom menampilkan `-`.
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-11-02` [`FEATURE / MIGRATION`] — Migrasi Backfill Data Pemisahan State Akad Indent & Akad AJB pada Tabel mkdt Terintegrasi Modul Legal:**
  - **Database Migration:**
    - `app/Database/Migrations/2026-11-02-000001_BackfillMkdtAkadIndentAndAjb.php`: Eksekusi backfill pemisahan data transaksi historis pada tabel `mkdt`:
      - 44 transaksi Akad Indent (`akad_indent = 1`): diset `akad = 0`, `akad_tgl = NULL`, `akad_indent_tgl` terisi dari `legal.ppjb_tanggal` (atau fallback `mkdt.akad_tgl` lama), dan `is_ajb = 'PPJB'`.
      - 207 transaksi Akad AJB (`(akad_indent = 0 OR akad_indent IS NULL) AND akad = 1`): diset `akad = 1`, `akad_tgl` terisi resmi (diutamakan dari `legal.ajb_tanggal`), `is_ajb = 'AJB'`, dan `akad_indent_tgl` terisi dari `legal.ppjb_tanggal` jika memiliki riwayat PPJB.
  - **Cross-Module Integration (MKDT <-> Legal):**
    - Modul MKDT kini mereferensikan tabel `legal` (`legal.ppjb_tanggal` dan `legal.ajb_tanggal`) melalui relasi `kavling.id_legal` sebagai *source of truth* tanggal akta hukum resmi.
    - Menyiapkan cetak biru integrasi data berkelanjutan antara Modul Legal dan Modul MKDT.
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-10-29` [`FEATURE`] — Pemisahan Tanggal Akad Indent (akad_indent_tgl) dan Akad AJB (akad_tgl), Penataan Urutan Form MKDT, Modal Detail, List Kavling, & Ekspor Posisi Konsumen:**
  - **Routes & Public Contracts:**
    - Perluasan skema data tabel `mkdt` dengan kolom `akad_indent_tgl` (DATE, Nullable).
    - `PosisiKonsumenService::getDataTable()` mendukung parameter filter `bulan_field = 'indent'` untuk filtering berdasarkan tanggal akad indent.
  - **Database & Model:**
    - `app/Database/Migrations/2026-10-28-000002_AddAkadIndentTglToMkdtTable.php`: Migrasi penambahan kolom `akad_indent_tgl` setelah `akad_tgl` pada tabel `mkdt`.
    - `App\Models\MkdtModel`: Mendaftarkan `akad_indent_tgl` ke dalam `$allowedFields`.
  - **Backend (Service & Repository):**
    - `App\Services\MkdtHistoryService`: Penambahan pencatatan audit trail untuk `akad_indent_tgl` ("Tgl Akad Indent") serta pembaruan label `akad` menjadi "Akad AJB".
    - `App\Repositories\PosisiKonsumenRepository`: Penambahan seleksi kolom `mkdt.akad_indent_tgl` pada `getBaseQuery()`.
    - `App\Services\PosisiKonsumenService`: Penanganan filter `bulan_field == 'indent'` dan rendering multi-badge pada kolom `akad_tgl` (badge "Indent: <tgl>" dan "AJB: <tgl>").
    - Modul Transaksi (`App\Services\TransaksiService`, `App\Controllers\Api\TransaksiController`, `App\Controllers\Transaksi`): Validasi mandatory `akad_indent_tgl` saat `akad_indent == 1`, normalisasi payload, dan reset `null` jika nonaktif.
    - Modul Siteplan (`App\Services\SiteplanVisualStatusService`): Penentuan marker visual kavling `Akad Indent` mendukung pengecekan flag `akad_indent` maupun tanggal `akad_indent_tgl`.
    - Modul Keuangan (`App\Services\PrintService`): Penyesuaian layout ekspor Excel `exportPoskonXlsx` dengan menyisipkan kolom terpisah `TGL AKAD INDENT` (Kolom I) dan `TGL AKAD` (Kolom J).
  - **Frontend & UI:**
    - `app/Views/siteplan/mkdt.php`: Penataan ulang form alur transaksi menjadi sekuensial: Persiapan -> Akad Indent (Switch + Tgl) -> Akad AJB (Switch + Tgl) -> Debitur & BAST.
    - `app/Views/siteplan/partials/modal_detail.php`: Summary header menampilkan `Tgl Akad Indent` dan `Tgl Akad (AJB)`; section status menampilkan card Akad Indent kemudian Akad AJB.
    - `app/Views/kavling/list-kavling.php`: Penambahan opsi filter "Tgl. Akad Indent" (`indent`) pada dropdown acuan bulan/tahun posisi konsumen.
    - `public/assets/js/siteplan/mkdt.js`: Inisialisasi Flatpickr `akad_indent_tgl`, event listener auto-clear saat switch dimatikan, dan validasi client-side mandatory.
    - `public/assets/js/siteplan-detail-modal.js`: Binding data `s-akad_indent_tgl` serta switch/input detail `dt-st_akad_indent` dan `dt-st_akad_indent_tgl`.
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-10-28` [`FEATURE`] — Penambahan Laporan Perhitungan Jumlah Booking & Akad Per Bulan Selama 1 Tahun:**
  - **Routes & Public Contracts:**
    - `GET /laporan/booking-akad` -> `App\Controllers\Web\BookingAkadReportController::index`
    - `POST /api/laporan/booking-akad/summary` -> `App\Controllers\Api\BookingAkadReportController::summary`
    - `POST /api/laporan/booking-akad/detail` -> `App\Controllers\Api\BookingAkadReportController::detail`
  - **Backend:**
    - `App\Controllers\Web\BookingAkadReportController`: Controller Web untuk antarmuka laporan booking & akad dengan proteksi auth dan filter proyek aktif.
    - `App\Controllers\Api\BookingAkadReportController`: Controller API JSON untuk ringkasan matriks agregasi bulanan dan server-side DataTables detail transaksi.
    - `App\Services\BookingAkadReportService`: Service kalkulasi tahunan, agregasi 12 bulan matriks (Booking Total, Booking Aktif, Booking Batal, Akad, Rasio Akad/Booking %), dan normalisasi server-side DataTables.
    - `App\Repositories\BookingAkadReportRepository`: Repository query agregasi bulanan DB (`mkdt`, `konsumen`, `kavling`, `cluster`, `tipe`) dan rincian transaksi unit per kategori.
    - `app/Database/Migrations/2026-10-28-000001_AddBookingAkadReport.php`: Migrasi registrasi menu navigasi MKDT dan indeks performa DB (`idx_mkdt_booking_tgl_status`, `idx_mkdt_akad_tgl_status`).
  - **Frontend:**
    - `app/Views/laporan/booking-akad.php`: View antarmuka laporan lengkap dengan filter proyek, selector tahun & mode komparasi 2 tahun, KPI cards ringkasan, tabel matriks 12 bulan, dan modal detail transaksi DataTables.
    - `public/assets/css/laporan-booking-akad.css`: Styling kustom kartu ringkasan KPI, pill badge kategori, dan responsivitas tabel matriks.
    - `public/assets/js/laporan-booking-akad.js`: Interaktivitas AJAX summary, render komparasi 2 tahun, dan inisialisasi DataTables detail transaksi dengan filter kategori.
  - **Testing:**
    - `tests/unit/BookingAkadReportServiceTest.php`: Unit test service validasi range tahun, matriks agregasi bulanan, rasio persentase, dan normalisasi detail DataTables.
  - **Deprecations:** Tidak ada fungsi atau rute yang di-deprecate.
- **`2026-10-28` [`SYNC`] — Sinkronisasi status & inventori modul melalui `module:sync`.**
