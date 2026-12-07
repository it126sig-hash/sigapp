# Module: Produksi

**Status:** `REFACTORED`  
**Readiness Score:** `100/100`  
**Last Synced:** `2026-12-05 13:51:27` @ `f887c52`  

## Purpose
Manajemen konstruksi lapangan perumahan, monitoring tahapan serah terima fisik (ST 0%, 25%, 50%, 75%, 100%), pelaporan komplain paska serah terima, pengawasan sub-kontraktor (subkon), pengelolaan gambar kerja & SLF, serta sistem checklist inspeksi lapangan berbasis hierarki grup, item, dan sub-item.

## Out of scope
- Pencatatan transaksi pemesanan unit kavling oleh konsumen (Domain `MKDT`).
- Pembayaran kasbon, pengajuan SPP, dan pencairan termin subkon secara akuntansi (Domain `Keuangan` / `Cashout`).
- Pengurusan perizinan legalitas tanah, HGB, dan PBG (Domain `Legal`).
- Master data perumahan, cluster kavling, dan tipe bangunan (Domain `Proyek`).

## Invariants
- Modul lain tidak boleh memanipulasi tabel pemilik (`owner_tables`) secara langsung.
- Perubahan progres fisik (ST 0% s/d 100%) dan pengajuan pembayaran subkon wajib divalidasi di level Service.
- Seluruh input nominal rupiah pada pembayaran produksi subkon wajib dibersihkan menggunakan `cleanNumeric()` sebelum masuk operasi database untuk mencegah kegagalan kalkulasi finansial.
- Semua mutasi data multi-tabel (seperti unggah foto lapangan, pembayaran produksi, pembaruan status kavling) wajib dibungkus dalam DB Transaction (`transStart()` / `transComplete()`).

## Database Tables
### Owner Table(s)
- `produksi` *(akses tulis eksklusif hanya untuk modul Produksi)*
- `subkon` *(akses tulis eksklusif hanya untuk modul Produksi)*
- `gambar_kerja` *(akses tulis eksklusif hanya untuk modul Produksi)*

### Shared Tables (Dibaca dari modul lain)
- `kavling`
- `jalan`

## Contracts
### A. Public HTTP Endpoints & Routes Inventory
| Method | URI / Pattern | Tipe | Handler | Status Migrasi | Target API / Catatan |
|---|---|---|---|---|---|
| `GET` | `/produksi/mobile` | `Explicit` | `ProduksiController::produksiMobile` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/get_data_by_id` | `Explicit` | `ProduksiController::get_data_by_id` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/getBayarProduksi` | `Explicit` | `ProduksiController::getBayarProduksi` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/getBayarProduksiListItem` | `Explicit` | `ProduksiController::getBayarProduksiListItem` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/saveBayarProduksi` | `Explicit` | `ProduksiController::saveBayarProduksi` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/deleteBayarProduksi` | `Explicit` | `ProduksiController::deleteBayarProduksi` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/save` | `Explicit` | `ProduksiController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/upload-mobile` | `Explicit` | `ProduksiController::uploadMobile` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/history` | `Explicit` | `ProduksiController::history` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/saveSLF` | `Explicit` | `ProduksiController::saveSLf` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/produksi/getSlf` | `Explicit` | `ProduksiController::getSlf` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/hapusSLF` | `Explicit` | `ProduksiController::hapusSLF` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/produksi/getSLFPDF/(:num)` | `Explicit` | `ProduksiController::getSLFPDF/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/getKavling` | `Explicit` | `ProduksiController::getKavling` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/hapus_foto` | `Explicit` | `ProduksiController::hapus_foto` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/get_gambarkerja` | `Explicit` | `ProduksiController::get_gambarkerja` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/add_jalan` | `Explicit` | `ProduksiController::add_jalan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/edit_others` | `Explicit` | `ProduksiController::edit_others` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/produksi/jalan/list` | `Explicit` | `ProduksiController::jalanList` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/produksi/jalan/(:num)/segments` | `Explicit` | `ProduksiController::jalanSegments/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/jalan/segment/save` | `Explicit` | `ProduksiController::saveJalanSegment` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/produksi/jalan/segment/delete` | `Explicit` | `ProduksiController::deleteJalanSegment` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |

### B. Public PHP Services (Backend Contract Antar-Modul)
#### `ProduksiService.php`
- `cleanNumeric(mixed $value)`
- `save(array $var, array $uploadedFiles, int $userId)`
- `saveMobileUpload(int $idKavling, ?int $idProduksi, array $files, array $vars, int $userId)`
- `saveBayarProduksi(int $idKavling, int $idItemProduksi, mixed $nominal, string $tanggalBayar, string $keterangan, int $userId)`
- `deleteBayarProduksi(int $id, int $userId)`
- `getBayarProduksiData(int $idKavling)`
- `getDetailByKavling(int $idKavling, ?int $idProduksi)`
- `getHistory(int $idKavling, int $limit = 10, int $offset = 0)`
- `deleteFoto(int $id, int $userId)`
- `getJalanListForProduksi(int $idProyek)`
- `getJalanSegments(int $idOthers, ?int $userId = null, int $historyLimit = 50, ?int $idSegmen = null)`
- `saveJalanSegment(array $postVars, array $uploadedFiles, int $userId)`
- `deleteJalanSegment(int $idSegmen, int $userId)`
- `addJalan(array $postVars, int $userId)`
- `editOthers(int $id, array $postVars, array $uploadedFiles, int $userId)`
- `saveSlf(array $postVars, int $userId)`
- `deleteSlf(int $id)`
#### `ProduksiFileService.php`
- `uploadFotoGroups(array $requestFiles, array $requestVars, int $idKavling)`
- `moveFotoToTrash(object $file)`
#### `PhotoGpsMetadataService.php`
- `prepareDownload(array $file)`
- `cleanup(?string $temporaryPath)`

## File Inventory
### Controllers (3)
- `app/Controllers/Web/Produksi/ProduksiController.php` (101 baris, 4 public methods: `index()`, `produksiMobile()`, `getSLFPDF($id)`, `direksi()`)
- `app/Controllers/Api/Produksi/ProduksiController.php` (533 baris, 22 public methods: `meta()`, `get_data_by_id()`, `history()`, `getBayarProduksiListItem()`, `getBayarProduksi()`, `saveBayarProduksi()`, `deleteBayarProduksi()`, `save()`, `uploadMobile()`, `saveSLf()`, `getSlf()`, `hapusSLF()`, `getSLFPDF($id)`, `getKavling()`, `hapus_foto()`, `get_gambarkerja()`, `jalanList()`, `jalanSegments(int $idOthers = 0)`, `saveJalanSegment()`, `deleteJalanSegment()`, `add_jalan()`, `edit_others()`)
- `app/Controllers/Api/Produksi/SubkonController.php` (37 baris, 1 public methods: `getList()`)

### Services (3)
- `app/Services/Produksi/ProduksiService.php` (1111 baris, 17 public methods)
- `app/Services/Produksi/ProduksiFileService.php` (238 baris, 2 public methods)
- `app/Services/Produksi/PhotoGpsMetadataService.php` (191 baris, 2 public methods)

### Repositories (1)
- `app/Repositories/Produksi/ProduksiRepository.php` (729 baris, 47 public methods: `getFilesByKavling(int $idKavling)`, `insertFiles(array $files)`, `hasProduksiChangeHistoryTable()`, `insertProduksiChangeHistory(array $fields)`, `countProduksiChangeHistory(int $idKavling)`, `getProduksiChangeHistory(int $idKavling, int $limit, int $offset)`, `getFileById(int $id)`, `deleteFileById(int $id)`, `getBayarList(int $idKavling)`, `getBayarItemList(string $search)`, `getRiwayatBayarByKavling(int $idKavling)`, `insertBayarSingle(array $data)`, `deleteBayar(int $id)`, `getByIdWithUsers(int $idProduksi)`, `getSlfList(?int $idProyek = null)`, `getSlfById(int $id)`, `getSlfKavlingData(array $idKavlingList)`, `insertSlf(array $data)`, `deleteSlfById(int $id)`, `getKavlingByProyek(int $idProyek, string $search, ?int $idKavling = null)`, `getKavlingProduksiById(int $idKavling)`, `createOther(array $fields)`, `getOtherById(int $id)`, `updateOthers(int $id, array $fields)`, `hasJalanProgressHistoryTable()`, `hasJalanSegmenTable()`, `insertJalanProgressHistory(array $fields)`, `getJalanListForProduksi(int $idProyek)`, `getJalanOtherDetail(int $idOthers)`, `getJalanSegmentsByOthersId(int $idOthers)`, `getJalanSegmentsByOthersIds(array $othersIds)`, `getJalanSegmentById(int $idSegmen)`, `findOverlappingJalanSegments(int $idOthers, int $titikAwal, int $titikAkhir, ?int $excludeSegmentId = null)`, `insertJalanSegment(array $data)`, `updateJalanSegment(int $idSegmen, array $data)`, `softDeleteJalanSegment(int $idSegmen, int $userId)`, `getJalanProgressHistory(int $idOthers, ?int $idSegmen = null, int $limit = 50, int $offset = 0)`, `recalculateOthersProgres(int $idOthers, ?int $userId = null)`, `getSubkonList(string $search)`, `getGambarKerjaById(int $id)`, `getKavlingById(int $idKavling)`, `updateKavling(int $idKavling, array $data)`, `getProduksiRaw(int $idProduksi)`, `insertProduksi(array $data)`, `updateProduksi(int $idProduksi, array $data)`, `getProyekDetailForSlf(int $idProyek)`, `hasUpdateTanggalPembangunanAccess(int $userId)`)

### Models (4)
- `app/Models/ProduksiModel.php`
- `app/Models/SubkonModel.php`
- `app/Models/GambarkerjaModel.php`
- `app/Models/ProduksiJalanSegmenModel.php`

### Views (1 folder)
- `app/Views/direksi` (1 file: `list-tagihan-pending.php`)

### JavaScript (3 file)
- `public/assets/js/siteplan/produksi.js` (3447 baris)
- `public/assets/js/siteplan/produksi_mobile.js` (639 baris)
- `public/assets/js/siteplan/direksi.js` (131 baris)

### Zero-Downtime Shims (7 file)
- `app/Controllers/Produksi.php`
- `app/Controllers/Api/ProduksiController.php`
- `app/Controllers/Subkon.php`
- `app/Services/ProduksiService.php`
- `app/Services/ProduksiFileService.php`
- `app/Services/PhotoGpsMetadataService.php`
- `app/Repositories/ProduksiRepository.php`

## Key Functions
- **Controller (`App\Controllers\Api\Produksi\ProduksiController`):**
  - `jalanList()`: Mengambil daftar jalan untuk picker modul produksi.
  - `jalanSegments(int $othersId)`: Mengambil daftar segmen progres jalan berdasarkan ID others/jalan.
  - `saveJalanSegment()`: Menyimpan segmen progres jalan (titik awal, titik akhir, jenis pekerjaan) dengan validasi overlap.
  - `deleteJalanSegment()`: Menghapus segmen progres jalan secara soft delete.
  - `edit_others()`: Menyimpan data others/jalan termasuk field `arah_points`.
- **Service (`App\Services\Produksi\ProduksiService`):**
  - `saveJalanSegment(array $data)`: Logika bisnis penyimpanan segmen jalan dengan pengecekan overlap (`findOverlappingJalanSegments`) dan kalkulasi ulang progres others (`recalculateOthersProgres`).
  - `getJalanSegments(int $othersId)`: Mengambil daftar segmen progres jalan untuk ditampilkan di UI.
- **Repository (`App\Repositories\Produksi\ProduksiRepository`):**
  - `findOverlappingJalanSegments()`: Memeriksa tumpang tindih titik segmen jalan (A–B).
  - `recalculateOthersProgres()`: Menghitung ulang progres jalan berdasarkan panjang segmen/bobot.
  - `getJalanListForProduksi()`, `getJalanSegmentsByOthersId()`: Query data relasional jalan dan segmen.
- **Model (`App\Models\ProduksiJalanSegmenModel`):**
  - Akses tulis eksklusif ke tabel `produksi_jalan_segmen`.

## Deprecated & Legacy Shims
- **Deprecated Routes / Endpoints:**
  - `POST /api/produksi/add_jalan` (`ProduksiController::add_jalan()`, `ProduksiService::addJalan()`) -> **DEPRECATED / 410 GONE**, digantikan oleh manajemen segmen jalan berbasis segmen titik awal & akhir (`POST /api/produksi/jalan/segment/save`).
- **Deprecated UI / Modals:**
  - `#modal_produksi_add_jalan` dan menu `produksi_tambah_jalan*` dinonaktifkan (dialihkan ke menu `produksi_progress_jalan` group `7`).

## Readiness Checklist
- [x] Has Service Layer
- [x] Has Repository Layer
- [x] Web & API Controllers Separated
- [x] Explicit Routes Defined
- [x] Zero Controller Layer Violations
- [x] MODULE.md Initialized

## Dead Code Candidates
_Jalankan `php spark module:deadcode Produksi` untuk mengaudit dead code kandidat._

## Notes
- **Cross-Module Callers:**
  - Modul `Siteplan`: Memanggil modal `app/Views/siteplan/produksi.php` (`#modal_divisi7`) dan skrip `public/assets/js/siteplan/produksi.js`, `public/assets/js/siteplan/produksi_mobile.js` yang berinteraksi intensif dengan API `/api/produksi/*` dan `ProduksiService`, serta `SiteplanService::getViewSiteplanData()` / `SiteplanService::getMeta()` untuk `has_akses.update_tanggal_pembangunan`.
  - Shared UI Helper (`public/assets/js/scripts.js`): `showFoto()` & `hapusFoto()` dipanggil oleh `produksi.js` (`#modal_divisi7`, mode editable `del = true`) maupun `siteplan-detail-modal.js` (`#modal_detail`, mode read-only `del = "false"`).
  - Modul `Keuangan` / `Cashout`: Mengakses data master subkon dan riwayat pembayaran fisik kavling untuk verifikasi SPP serta pencairan kasbon termin subkon.
  - Modul `MKDT` / `Sales`: Mengakses endpoint `/api/produksi/sales/*` untuk berita acara serah terima fisik unit (BAST), pengisian checklist kelayakan bangunan, dan tiket komplain paska-huni.
  - Modul `Direksi`: Mengakses view `app/Views/direksi/list-tagihan-pending.php` dan endpoint produksi untuk pengawasan tagihan konstruksi berjalan.

### Audit Verifikasi Migrasi (2026-11-22)
- **Status Audit:** `COMPLETED (Catatan Minor)` (Actual: `REFACTORED`, Score `100/100`).
- **Struktur & Rute:** Rute eksplisit sudah modular (`App\Controllers\Api\Produksi\*` & `App\Controllers\Web\Produksi\*`) dengan 0 rute legacy/AutoRoute; 8 `thin_shim` + 3 `medium_shim` (`ChecklistGroup.php`, `ChecklistItem.php`, `ChecklistSubItem.php`) terverifikasi murni delegator Web/API tanpa logic/DB; `ProduksiService` hanya memakai `\Config\Database::connect()` untuk transaksi DB (`transStart`/`transBegin`/`transCommit`/`transRollback`/`transComplete`); dan API checklist/subkon sudah mendukung `?format=raw` / `X-Client-Platform`.
- **Temuan Minor:**
  1. `app/Controllers/Web/Produksi/ProduksiController.php:48` menginstansiasi `new \App\Models\HakaksesModel()` langsung di `produksiMobile()` serta memanggil `ProduksiRepository` langsung di `getSLFPDF()` (`L72,L81`).
  2. `app/Controllers/Web/Produksi/ChecklistItemController.php:19` dan `app/Controllers/Web/Produksi/ChecklistSubItemController.php:19` memanggil `ChecklistRepository` langsung alih-alih melalui `ChecklistService`.
  3. `app/Controllers/Api/Produksi/ProduksiController.php` memanggil `ProduksiRepository` langsung pada beberapa endpoint (`L51,L112,L222,L259,L271,L290,L308`) dan `getSLFPDF()` (`L276-279`) merender `view('pdf/slf', ...)` / `view('pdf/slf_page3', ...)` + `exit()`.
  4. `app/Services/Produksi/ProduksiFileService.php:36` memanggil `\Config\Database::connect()->getFieldNames('file_produksi')` langsung di `__construct()`.

## Change Log
- **`2026-12-05` [`API_BRIDGE`] — Signed URL `foto_urls`, `history_limit` 200, Filter `id_segmen`, & ACL `jalanList` (`4581a3f5`, `f887c52c`):**
  - **Routes & Public Contracts:** Tidak ada perubahan URI route (100% *Zero-Downtime* & *backward-compatible*):
    - `GET /api/produksi/jalan/list` (`ProduksiController::jalanList()`) kini memeriksa `user_id()` & `$this->activeProyekService->userCanAccess($idProyek, $userId)` (`403` lintas proyek).
    - `GET /api/produksi/jalan/(:num)/segments` (`ProduksiController::jalanSegments()`) kini menerima parameter opsional `history_limit` (maks `200`, default `50`) & `id_segmen`, serta mengembalikan `foto_urls` ber-Signed URL via `FileAccessService::pathUrlsFromDelimitedString()`.
  - **Controller / Service / Repo / Test:** `app/Controllers/Api/Produksi/ProduksiController.php`, `app/Services/Produksi/ProduksiService.php` (`getJalanSegments(int $idOthers, ?int $userId = null, int $historyLimit = 50, ?int $idSegmen = null)`), `app/Repositories/Produksi/ProduksiRepository.php` (`getJalanProgressHistory()` cap `min(200, $limit)`), `app/Services/FileAccessService.php` (`resolveSigningUserId()`), & `tests/unit/ProduksiJalanSegmenTest.php`.
  - **Deprecations & Verification:** Rute legacy `/api/produksi/add_jalan` (`410 Gone`) & menu `produksi_tambah_jalan*` tetap deprecated. PHPUnit `ProduksiJalanSegmenTest` + `SiteplanDataServiceTest` (`20 tests, 228 assertions`) & `php spark module:sync Produksi` `PASS`.
- **`2026-12-02` [`FEATURE`] — Segmen Progress Jalan & Arah Points pada Modul Produksi & Siteplan:**
  - **Routes & Public Contracts:**
    - `GET /api/produksi/jalan/list` (`ProduksiController::jalanList`): Mengambil daftar jalan.
    - `GET /api/produksi/jalan/(:num)/segments` (`ProduksiController::jalanSegments/$1`): Mengambil daftar segmen jalan.
    - `POST /api/produksi/jalan/segment/save` (`ProduksiController::saveJalanSegment`): Menyimpan segmen jalan.
    - `POST /api/produksi/jalan/segment/delete` (`ProduksiController::deleteJalanSegment`): Menghapus segmen jalan.
    - `POST /api/produksi/edit_others` & `POST /api/siteplan/edit_others`: Guard role `[1, 7]` / `[1, 6]` + dukungan `arah_points`.
  - **Controller / Service / Repo / Model:**
    - `App\Models\ProduksiJalanSegmenModel`: Model baru untuk tabel `produksi_jalan_segmen`.
    - `App\Repositories\Produksi\ProduksiRepository`: Menambahkan method query segmen, overlap checking, dan kalkulasi progres jalan.
    - `App\Services\Produksi\ProduksiService`: Menambahkan business logic segmen jalan & manajemen others.
  - **View / CSS / JS:**
    - Pembaruan `app/Views/siteplan/planning.php`, `produksi.php`, `master.php` beserta asset CSS & JS terkait (picker jalan planning, noUiSlider rentang A–B, canvas arrow Konva, segmen progres independen).
  - **Deprecations:**
    - `POST /api/produksi/add_jalan` (`410 Gone`) dan menu lama `produksi_tambah_jalan*`.
- `2026-11-23` [`BUGFIX-CORS-SLF-PDF`]
  - `meta()`: Menyediakan metadata JSON murni (RAW_JSON_READY) untuk opsi dropdown filter subkon, cluster, dan tahapan ST tanpa coupling HTML, serta `permissions.update_tanggal_pembangunan` (`true` untuk role `1`, `7`, `8`).
  - `save()`: Validasi request input update progres ST kavling, delegasi mutasi multi-tabel ke `ProduksiService::save()`.
  - `hapus_foto()`: Endpoint `POST /api/produksi/hapus_foto` dengan guard login (`401`), guard role Admin (`1`) / Produksi (`7`) (`403`), validasi integer positif `id` (`400`), delegasi ke `ProduksiService::deleteFoto()`, dan respons JSON standar `{ success, messages, data: { id, id_kavling }, token }`.
  - `resolveUserRoleIds(int $userId)` *(private)*: Resolusi array integer role user aktif dengan fallback ke `FileAccessService::getUserRoles($userId)`.
  - `saveBayarProduksi()` & `deleteBayarProduksi()`: Endpoint mutasi finansial pembayaran subkon, membersihkan input nominal dan mendelegasikan transaksi ke Service.
  - `uploadMobile()`: Endpoint penerima multi-upload foto lapangan dengan stempel GPS.
  - `save_komplain_produksi()` & `get_data_komplain_by_id()`: Manajemen siklus perbaikan komplain unit.
- **Controller (`App\Controllers\Api\Produksi\SalesController`):**
  - `save_serah_terima()`: Pencatatan serah terima fisik bangunan kepada konsumen.
  - `save_checklist()`: Penyimpanan hasil audit checklist kelayakan fisik bangunan sebelum serah terima.
  - `save_komplain_sales()` & `batalkan_komplain()`: Pengajuan dan pembatalan komplain konsumen dari sisi Sales.
- **Service (`App\Services\Produksi\ProduksiService`):**
  - `cleanNumeric(mixed $value)`: Pembersihan format input nominal mata uang (membuang `.` atau format ribuan rupiah) menjadi float/integer murni untuk mencegah kegagalan kalkulasi DB.
  - `saveBayarProduksi()`: Transaksi DB (`transStart`/`transComplete`) penyimpanan pembayaran termin subkon dengan validasi sanitasi nominal uang via `cleanNumeric()`.
  - `save(array $var, array $uploadedFiles, int $userId)`: Pengendali transaksi utama progres ST kavling; mengoordinasikan update status `kavling`, `produksi`, upload foto via `ProduksiFileService`, dan pencatatan audit log `insertProduksiChangeHistory()`.
  - `deleteFoto(int $id, int $userId)`: Validasi `$id > 0` (`400`), lookup record foto (`404`), pemindahan file & thumbnail ke trash via `ProduksiFileService::moveFotoToTrash()` (`500` bila gagal IO), serta transaksi DB (`transStart()`/`transComplete()`) untuk `deleteFileById()` + `insertProduksiChangeHistory('delete_file')`, mengembalikan `data: { id, id_kavling }`.
  - `saveKomplainProduksi()` & `saveKomplainSales()`: Penanganan tiket komplain unit dengan enkapsulasi DB transaction.
  - `saveSerahTerima()`: Penyimpanan dokumen BAST fisik unit ke tabel `serah_terima`.
- **Service (`App\Services\Produksi\ProduksiFileService`):**
  - `uploadFotoGroups()`: Validasi mime type, enkripsi nama file, resize/kompresi foto lapangan, dan penyimpanan ke storage folder per kavling.
  - `moveFotoToTrash(object $file)`: Soft delete foto fisik dan thumbnail (`thumbnails/`) ke `uploads/produksi/trash/YYYYMMDD/`; tetap mengembalikan `true` jika file fisik sudah hilang di disk agar pembersihan record yatim di DB tetap berjalan.
- **Service (`App\Services\Produksi\PhotoGpsMetadataService`):**
  - `prepareDownload()`: Membaca tag EXIF dari file foto, mengekstrak koordinat lintang/bujur (Latitude/Longitude), dan merender preview watermarked GPS untuk kebutuhan verifikasi lapangan.
  - `cleanup(?string $temporaryPath)`: Pembersihan berkas sementara pasca-unduh metadata foto.
- **Service (`App\Services\Produksi\ChecklistService`):**
  - Manajemen pohon hierarki checklist (`Group -> Item -> SubItem`) serta penyajian DataTables atau data murni untuk inspeksi lapangan.
- **Repository (`App\Repositories\Produksi\ProduksiRepository`):**
  - Mengelola seluruh query pembacaan dan penulisan ke tabel `produksi`, `komplain`, `subkon`, `gambar_kerja`, `serah_terima`, `checklist_work`, serta riwayat progres jalan.
  - Menghapus method mati/dead-code `upsertBayarItems()` yang memiliki 0 pemanggil lintas codebase.
- **Repository (`App\Repositories\Produksi\ChecklistRepository`):**
  - Query struktur checklist hierarkis dengan optimasi JOIN antar `checklist_group`, `checklist_item`, dan `checklist_subitem`.
- **Frontend JavaScript (`public/assets/js/siteplan/produksi.js` & `public/assets/js/scripts.js`):**
  - `open_fproduksi(sh, role, id_kavling)` (`produksi.js`): Membuka modal `#modal_divisi7`, menghapus restriction disable `.tgl_bangun` berbasis `has_akses.update_tanggal_pembangunan` maupun kondisi `!r.tanggal_pembangunan` (memastikan `.tgl_bangun` + Flatpickr `altInput` selalu aktif sementara validasi wajib-isi tetap berlaku), serta menambahkan `'listrik_disediakan_foto'` pada daftar reset kategori.
  - `showFoto(data, imbuhan, del, options)` (`scripts.js`): Merender tile file/foto tersimpan dengan guard ketat `allowDelete = del === true || del === "true"` sehingga modal read-only (`#modal_detail` dengan `del = "false"`) tidak merender tombol hapus, sedangkan `#modal_divisi7` merender tombol `.btn-hapus-foto` (`type="button"`) di `.detail-file-action` sejajar dengan tombol Lihat & Download.
  - `hapusFoto(id)` (`scripts.js`): Konfirmasi SweetAlert2, request `POST /api/produksi/hapus_foto`, refresh `csrfHash` pada `success`/`error`, menghapus elemen `#foto_produksi_<id>`, dan me-refresh `loadProduksiHistory()` saat `#modal_divisi7` sedang terbuka.
