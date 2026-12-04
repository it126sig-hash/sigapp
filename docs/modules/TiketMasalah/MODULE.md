# Module: TiketMasalah

**Status:** `REFACTORED`  
**Readiness Score:** `100/100`  
**Last Synced:** `2026-12-04 21:42:18` @ `676604a`  

## Purpose
Pelaporan kendala lintas divisi, delegasi PIC perbaikan lapangan, foto bukti, dan tracking progres penyelesaian.

## Out of scope
- Hal-hal di luar tanggung jawab domain TiketMasalah.

## Invariants
- Modul lain tidak boleh memanipulasi tabel pemilik secara langsung.
- Perubahan finansial/status harus diverifikasi di level Service.

## Database Tables
### Owner Table(s)
- `tiket_masalah` *(akses tulis eksklusif hanya untuk modul TiketMasalah)*
- `tiket_masalah_progress` *(akses tulis eksklusif hanya untuk modul TiketMasalah)*
- `tiket_masalah_foto` *(akses tulis eksklusif hanya untuk modul TiketMasalah)*
- `tiket_masalah_user` *(akses tulis eksklusif hanya untuk modul TiketMasalah)*

### Shared Tables (Dibaca dari modul lain)
- `kavling`
- `proyek`
- `users`

## Contracts
### A. Public HTTP Endpoints & Routes Inventory
| Method | URI / Pattern | Tipe | Handler | Status Migrasi | Target API / Catatan |
|---|---|---|---|---|---|
| `GET` | `/tiket-masalah` | `Explicit` | `\App\Controllers\Web\TiketMasalah\TiketMasalahController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET\|POST` | `/api/tiket-masalah/meta` | `Explicit` | `TiketMasalahController::meta` | 🟢 MIGRATED | Metadata opsi filter/form (`clusters`, `kavlings`, `divisions`, `creators`, `users`, `permissions`, `status_options`, `prioritas_options`) |
| `GET\|POST` | `/api/tiket-masalah/list` | `Explicit` | `TiketMasalahController::list` | 🟢 MIGRATED | Daftar tiket per `ref_type` + `ref_id` JSON murni |
| `GET\|POST` | `/api/tiket-masalah/detail` | `Explicit` | `TiketMasalahController::detail` | 🟢 MIGRATED | Detail tiket, foto Signed URL, & `permissions` (`can_edit`, `can_change_status`, `can_comment`, `can_pin`) |
| `GET\|POST` | `/api/tiket-masalah/progress` | `Explicit` | `TiketMasalahController::progress` | 🟢 MIGRATED | Mendukung `?format=raw` (`items`, `total`, `has_more`, `next_offset`) & legacy `html` |
| `POST` | `/api/tiket-masalah/store` | `Explicit` | `TiketMasalahController::store` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tiket-masalah/update` | `Explicit` | `TiketMasalahController::update` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tiket-masalah/add-progress` | `Explicit` | `TiketMasalahController::addProgress` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web (komentar terbuka untuk semua user login pada tiket aktif) |
| `GET\|POST` | `/api/tiket-masalah/ref-info` | `Explicit` | `TiketMasalahController::refInfo` | 🟢 MIGRATED | Info referensi `kavling` / `others` beserta proyeksi Pakem 5.1/5.2 |
| `GET` | `/api/tiket-masalah/users` | `Explicit` | `TiketMasalahController::users` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/tiket-masalah/divisions` | `Explicit` | `TiketMasalahController::divisions` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/tiket-masalah/creators` | `Explicit` | `TiketMasalahController::creators` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tiket-masalah/create-others-area` | `Explicit` | `TiketMasalahController::createOthersArea` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET\|POST` | `/api/tiket-masalah/datatable` | `Explicit` | `TiketMasalahController::datatable` | 🟢 MIGRATED | Mendukung `?format=raw` (`rows`, `pagination`, `summary`), `filter_cluster`, `filter_kavling`, & mode DataTables legacy |
| `POST` | `/api/tiket-masalah/toggle-pin` | `Explicit` | `TiketMasalahController::togglePin` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |

### B. Public PHP Services (Backend Contract Antar-Modul)
#### `TiketMasalahService.php`
- `getMetaPayload(?int $projectId = null, ?int $actorId = null)`
- `getListByRef(string $refType, int $refId, ?int $actorId = null)`
- `getDetail(int $idTiket, ?int $actorId = null)`
- `getProgress(int $idTiket, int $limit = 10, int $offset = 0, ?int $actorId = null)`
- `getDatatableData(array $params, ?int $actorId = null)`
- `getRawDatatableData(array $params, ?int $actorId = null)`
- `createTiket(array $data, array $files, ?int $actorId = null)`
- `updateTiket(int $idTiket, array $data, array $files, ?int $actorId = null)`
- `addProgress(int $idTiket, array $data, array $files, ?int $actorId = null)`
- `togglePinProgress(int $idProgress, ?int $actorId = null)`
- `getRefInfo(string $refType, int $refId)`
- `getUserList()`
- `getCreatorList()`
- `getDivisionList()`
- `createOthersArea(array $params, int $userId)`

## File Inventory
### Controllers (2)
- `app/Controllers/Web/TiketMasalah/TiketMasalahController.php` (19 baris, 1 public methods: `index()`)
- `app/Controllers/Api/TiketMasalah/TiketMasalahController.php` (450 baris, 15 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `meta()`, `list()`, `detail()`, `progress()`, `store()`, `update($id = null)`, `addProgress()`, `togglePin()`, `refInfo()`, `users()`, `creators()`, `divisions()`, `datatable()`, `createOthersArea()`)

### Services (1)
- `app/Services/TiketMasalah/TiketMasalahService.php` (1017 baris, 15 public methods)

### Repositories (1)
- `app/Repositories/TiketMasalah/TiketMasalahRepository.php` (639 baris, 15 public methods: `getListWithSummary(string $refType, int $refId)`, `getDetailFull(int $idTiket)`, `getProgressPaginated(int $idTiket, int $limit, int $offset)`, `countProgress(int $idTiket)`, `getDatatables(array $params)`, `countDatatables(array $params)`, `countAll()`, `insertOthersArea(array $fields)`, `getUserPrimaryGroupId(int $userId)`, `getRefInfo(string $refType, int $refId)`, `getClustersByProyek(?int $idProyek)`, `getKavlingsByProyek(?int $idProyek)`, `getActiveUsers()`, `getCreators()`, `getDivisions()`)

### Models (4)
- `app/Models/TiketMasalahModel.php`
- `app/Models/TiketMasalahProgressModel.php`
- `app/Models/TiketMasalahFotoModel.php`
- `app/Models/TiketMasalahUserModel.php`

### Views (1 folder)
- `app/Views/tiket_masalah` (1 file: `index.php`)

### JavaScript (2 file)
- `public/assets/js/tiket_masalah/index.js` (313 baris)
- `public/assets/js/siteplan/tiket-masalah.js` (1943 baris)

### Zero-Downtime Shims (4 file)
- `app/Controllers/Web/TiketMasalahController.php`
- `app/Controllers/Api/TiketMasalahController.php`
- `app/Services/TiketMasalahService.php`
- `app/Repositories/TiketMasalahRepository.php`

## Key Functions
- **Web Controller (`App\Controllers\Web\TiketMasalah\TiketMasalahController`):**
  - `index()`: Merender view utama `tiket_masalah/index` melalui `template`.
- **API Controller (`App\Controllers\Api\TiketMasalah\TiketMasalahController`, extends `BaseApiController`):**
  - Menggunakan helper `['auth', 'active_proyek']`, `readRequestData()` (dukungan JSON body, query GET, form POST, & resolusi header `X-Project-Id`), dan melayani seluruh 14 endpoint JSON (`/api/tiket-masalah/*`): `meta()`, `list()`, `detail()`, `progress()` (mendukung `?format=raw` JSON murni dan fallback HTML legacy), `store()`, `update($id = null)` (kompatibel dengan signature `ResourceController::update($id = null)` sambil mempertahankan format payload & respons JSON untuk `tiket-masalah.js` dan `index.js`), `addProgress()`, `togglePin()`, `refInfo()`, `users()`, `creators()`, `divisions()`, `datatable()` (mendukung `?format=raw` berpaginasi `rows`/`pagination` + `filter_cluster`/`filter_kavling` dan fallback DataTables legacy), serta `createOthersArea()`.
- **Service (`App\Services\TiketMasalah\TiketMasalahService`):**
  - `getMetaPayload(?int $projectId = null, ?int $actorId = null)`: Mengembalikan paket metadata master proyek aktif (`clusters`, `kavlings`, `divisions`, `creators`, `users`, `permissions`, `status_options`, `prioritas_options`).
  - `getListByRef(string $refType, int $refId, ?int $actorId = null)`, `getDetail(int $idTiket, ?int $actorId = null)`, `getProgress(int $idTiket, int $limit = 10, int $offset = 0, ?int $actorId = null)`, `getDatatableData(array $params, ?int $actorId = null)`, `getRawDatatableData(array $params, ?int $actorId = null)`: Pengambilan data tiket/progres terstruktur bebas HTML, penyertaan `permissions` detail (`can_edit`, `can_change_status`, `can_comment`, `can_pin`), dan generasi URL foto aman (`signedPathUrl()`) via `FileAccessService` termasuk fallback `$actorId` / `group_id` mode Bearer.
  - `createTiket(array $data, array $files, ?int $actorId = null)`, `updateTiket(int $idTiket, array $data, array $files, ?int $actorId = null)`, `addProgress(int $idTiket, array $data, array $files, ?int $actorId = null)`, `togglePinProgress(int $idProgress, ?int $actorId = null)`: Logika bisnis utama, otorisasi PIC/assignee (dengan akses komentar/progres terbuka untuk semua user login pada tiket aktif), transaksi DB (`transStart`/`transComplete`/`transStatus`), kompresi & unggah foto via `FileAccessService`, dan pengiriman notifikasi lintas divisi via `NotifikasiService`.
  - `getRefInfo(string $refType, int $refId)`, `getUserList()`, `getCreatorList()`, `getDivisionList()`, `createOthersArea(array $params, int $userId)`: Orkestrasi lookup referensi/master melalui `TiketMasalahRepository` dan pembuatan area `others` scope `masalah`.
- **Repository (`App\Repositories\TiketMasalah\TiketMasalahRepository`):**
  - `getListWithSummary(string $refType, int $refId)`, `getDetailFull(int $idTiket)`, `getProgressPaginated(int $idTiket, int $limit, int $offset)`, `countProgress(int $idTiket)`, `getDatatables(array $params)`, `countDatatables(array $params)`, `countAll()`, `insertOthersArea(array $fields)`: Query JOIN kompleks, filter server-side (`filter_cluster`, `filter_kavling`, divisi, pembuat, periode, status, prioritas), dan proyeksi Pakem 5.1/5.2 (`nama_jalan`, `no_kavling`, `nama_cluster`, serta tipe prioritas `hargajual -> kavling -> tipe_manual`).
  - `getClustersByProyek(?int $idProyek): array`, `getKavlingsByProyek(?int $idProyek): array`: Lookup daftar cluster dan kavling aktif per proyek untuk filter & form SPA.
  - `getUserPrimaryGroupId(int $userId): ?int`: Lookup `group_id` utama user pada `auth_groups_users`.
  - `getRefInfo(string $refType, int $refId): ?object`: Lookup detail referensi `kavling` atau `others` beserta join `jalan`, `cluster`, `proyek`, `produksi`, dan `tipe`.
  - `getActiveUsers(): array`, `getCreators(): array`, `getDivisions(): array`: Query daftar user aktif (`users`), pembuat tiket masalah, dan daftar divisi (`auth_groups`).
- **Models (`TiketMasalahModel`, `TiketMasalahProgressModel`, `TiketMasalahFotoModel`, `TiketMasalahUserModel`):**
  - Definisi entitas dan akses tulis eksklusif ke tabel pemilik (`tiket_masalah`, `tiket_masalah_progress`, `tiket_masalah_foto`, `tiket_masalah_user`).

## Deprecated & Legacy Shims
- **Deprecated Routes / Endpoints:**
  - Tidak ada rute legacy/deprecated; seluruh 15 rute di `app/Config/Routes.php` (1 rute Web + 14 rute API `/api/tiket-masalah/*`) eksplisit mengarah ke controller modular (`\App\Controllers\Web\TiketMasalah\TiketMasalahController` & `\App\Controllers\Api\TiketMasalah\TiketMasalahController`).
- **Deprecated Classes / Shims (Zero-Downtime Shims):**
  - `app/Controllers/Web/TiketMasalahController.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan `App\Controllers\Web\TiketMasalah\TiketMasalahController`.
  - `app/Controllers/Api/TiketMasalahController.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan `App\Controllers\Api\TiketMasalah\TiketMasalahController`.
  - `app/Services/TiketMasalahService.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan `App\Services\TiketMasalah\TiketMasalahService`.
  - `app/Repositories/TiketMasalahRepository.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan `App\Repositories\TiketMasalah\TiketMasalahRepository`.
- **Deprecated Methods:**
  - Tidak ada.

## Readiness Checklist
- [x] Has Service Layer
- [x] Has Repository Layer
- [x] Web & API Controllers Separated
- [x] Explicit Routes Defined
- [x] Zero Controller Layer Violations
- [x] MODULE.md Initialized

## Dead Code Candidates
_Jalankan `php spark module:deadcode TiketMasalah` untuk mengaudit dead code kandidat._

## Notes
- Modul diinisialisasi melalui tooling otomatis.
- **Cross-Module Callers & Consumers:**
  - `Siteplan` & `Transaksi` (`KavlingRepository::addActiveTiketSelect` dan `OthersRepository::addActiveTiketSelect`): Membaca data agregasi tabel `tiket_masalah` (`ref_type = 'kavling'` dan `ref_type = 'others'`, `status NOT IN ('selesai', 'batal', 'hold')`) untuk menampilkan indikator denyut spasial masalah per kavling maupun per aset fasum/penunjang pada antarmuka peta Siteplan interaktif. Representasi spasial di modul `Siteplan` (`public/assets/js/siteplan/tiket-overlay.js` & `master.js` di legacy, serta `sigapp-vue/src/modules/siteplan/utils/tiket-overlay.ts` di SPA Vue) didukung dengan frame rate capping 30 FPS, pulsing high-contrast stroke, centroid warning badge `!`, safe centroid calculation untuk poligon fasum, dan eliminasi race condition via agregasi atomik.
  - **Unit Test Bridge SPA:** `tests/unit/TiketMasalahApiBridgeTest.php` (`4 tests, 102 assertions` PASS) memverifikasi kontrak API Bridge SPA (`/meta`, `?format=raw`, proyeksi Pakem 5.1/5.2, `signedPathUrl`, fallback `group_id` Bearer, `permissions` detail, serta non-regresi DataTables legacy).

### Audit Verifikasi Migrasi (2026-11-22)
- **Status Ledger:** `COMPLETED` (Status modul `REFACTORED`, Readiness Score `100/100`, `0` temuan).
- **Terverifikasi Bersih:**
  - Keempat zero-downtime shims (`app/Controllers/Web/TiketMasalahController.php`, `app/Controllers/Api/TiketMasalahController.php`, `app/Services/TiketMasalahService.php`, `app/Repositories/TiketMasalahRepository.php`) adalah `thin_shim` murni (7 baris).
  - Seluruh 14 rute di `app/Config/Routes.php` (baris 1005–1018 dan 1022) eksplisit mengarah ke controller modular (`0` legacy route, `0` autoroute).
  - Web controller (`app/Controllers/Web/TiketMasalah/TiketMasalahController.php`, 18 baris) bersih dari response JSON dan akses repository langsung.
  - API controller (`app/Controllers/Api/TiketMasalah/TiketMasalahController.php`, 217 baris) mewarisi `App\Controllers\Api\BaseApiController`, bebas dari `view()`, `redirect()`, dan string HTML, serta kompatibel dengan `ResourceController::update($id = null)`.
  - Service (`app/Services/TiketMasalah/TiketMasalahService.php`, 675 baris) bersih dari query `$this->db->table()` langsung (seluruh 7 query dipindahkan ke `TiketMasalahRepository`; `$this->db` dipertahankan khusus untuk manajemen transaksi `transStart`/`transComplete`/`transStatus`).

## Change Log
- `2026-12-04` [`SYNC`] — Sinkronisasi status, inventori metode, & pemulihan daftar 15 rute eksplisit (`GET|POST`) pasca `php spark module:sync TiketMasalah` + API Bridge SPA (`e5090d7a`, `676604a0`).
- **`2026-12-04` [`FEATURE`] — API Bridge SPA (`sigapp-vue` Wave 1) & Filter Cluster/Kavling (`e5090d7a`, `676604a0`):**
  - **Routes & Public Contracts:** Menambah rute `GET|POST /api/tiket-masalah/meta` serta dukungan metode `GET|POST` untuk `list`, `detail`, `progress`, `ref-info`, & `datatable`; menambah mode `?format=raw` pada `datatable` & `progress` secara *backward-compatible* (Zero-Downtime DataTables legacy tetap utuh).
  - **Controller / Service / Repo / Model:** `TiketMasalahController` (`readRequestData()`, `meta()`, `datatable?format=raw`, `progress?format=raw`, resolusi header `X-Project-Id`); `TiketMasalahService` (`getMetaPayload()`, `getRawDatatableData()`, `signedPathUrl()`, fallback `group_id` mode Bearer via `$actorId`, serta `permissions` detail di `getDetail()`); `TiketMasalahRepository` (`filter_cluster`, `filter_kavling`, proyeksi Pakem 5.1/5.2 `nama_jalan`/`no_kavling`/`nama_cluster`/tipe prioritas `hargajual -> kavling -> tipe_manual`, `countProgress()`, `getClustersByProyek()`, `getKavlingsByProyek()`).
  - **Tests:** Penambahan `tests/unit/TiketMasalahApiBridgeTest.php` (`4 tests, 102 assertions` PASS).
  - **Deprecations:** Tidak ada.
- **`2026-12-04` [`FEATURE`] — Pembukaan Akses Komentar / Progres Tiket Masalah untuk Semua User:**
  - **Routes & Public Contracts:** Tidak ada perubahan rute atau kontrak endpoint `/api/tiket-masalah/*`.
  - **Controller / Service / Repo / Model:** `app/Services/TiketMasalah/TiketMasalahService.php` (`addProgress`) menghapus pembatasan akses `assigned_users` sehingga seluruh user yang login dapat menambahkan komentar/progres pada tiket yang belum berstatus `selesai`/`batal` (perubahan status tiket tetap dibatasi hanya untuk PIC/Admin).
  - **View / CSS / JS:** `public/assets/js/siteplan/tiket-masalah.js` menghapus blokir UI `Tidak Punya Akses` pada tombol/form tambah progres & aksi mobile sehingga semua user dapat berkomentar dan footer menampilkan `Akses Komentar / Progres Terbuka` untuk non-PIC; `app/Views/siteplan/partials/modal_tiket_masalah.php` menyesuaikan keterangan input `assigned_users`.
  - **Deprecations:** Tidak ada.
- **`2026-11-22` [`REFACTOR`] — Remediasi Temuan Minor Audit Migrasi Modular (BaseApiController & Isolasi Query Repository):**
  - **Routes & Public Contracts:** Tidak ada perubahan rute atau kontrak JSON endpoint `/api/tiket-masalah/*` (Zero-Downtime 100%).
  - **Controller / Service / Repo / Model:**
    - `app/Controllers/Api/TiketMasalah/TiketMasalahController.php`: Bermigrasi dari `extends BaseController` (+ `use ResponseTrait`) ke `extends BaseApiController` (tanpa `ResponseTrait` duplikat), menambahkan `protected $helpers = ['auth', 'active_proyek'];` dan `helper(['auth', 'active_proyek'])` di `__construct()`, serta mengubah `update()` menjadi `update($id = null)` agar kompatibel dengan `ResourceController::update($id = null)` sambil mempertahankan format payload JSON untuk JS frontend (`tiket-masalah.js` & `index.js`).
    - `app/Repositories/TiketMasalah/TiketMasalahRepository.php`: Menambahkan 5 method read-only (`getUserPrimaryGroupId`, `getRefInfo`, `getActiveUsers`, `getCreators`, `getDivisions`).
    - `app/Services/TiketMasalah/TiketMasalahService.php`: Memindahkan 7 pemanggilan `$this->db->table()` langsung ke 5 method `TiketMasalahRepository`; `$this->db` dipertahankan khusus manajemen transaksi DB (`transStart`/`transComplete`/`transStatus`).
  - **View / CSS / JS:** Tidak ada perubahan.
  - **Deprecations:** Tidak ada.
- `2026-11-22` [`AUDIT`] — Audit verifikasi migrasi modular: status ledger `COMPLETED (Catatan Minor)` — Api `TiketMasalahController` masih extends `BaseController` (belum `BaseApiController`) dan `TiketMasalahService` masih memanggil `$this->db->table()` langsung pada beberapa query.
- **2026-11-04 [`FEATURE`] — Perluasan Konsumsi Tiket Masalah Spasial untuk Entitas Others/Fasum di Siteplan:**
  - **Routes & Public Contracts:** Tidak berubah. Rute API `/api/tiket-masalah` tetap stabil.
  - **Controller / Service / Repo / Model:** `OthersRepository::addActiveTiketSelect` pada modul Siteplan kini mengonsumsi tabel `tiket_masalah` dengan filter `ref_type = 'others'` dan `status NOT IN ('selesai', 'batal', 'hold')` untuk memetakan tiket aktif berprioritas tertinggi pada aset fasum/penunjang non-kavling. Pengujian unit diverifikasi pada `tests/unit/KavlingCompositeQueryTest.php`.
  - **View / CSS / JS:** Visualisasi spasial tiket masalah pada peta Siteplan (`public/assets/js/siteplan/tiket-overlay.js` dan `master.js`) kini mendukung multi-tipe kavling dan others secara atomik dengan safe centroid calculation dan evaluasi visibilitas node `#others{id}` (25 unit tests Jest passing).
  - **Deprecations:** Tidak ada.
- **2026-11-04 [`FEATURE`] — Penyempurnaan Visualisasi Spasial Tiket Masalah pada Siteplan (30 FPS Cap, High-Contrast Stroke, Centroid Badge):**
  - **Routes & Public Contracts:** Tidak berubah.
  - **Controller / Service / Repo / Model:** Tidak berubah.
  - **View / CSS / JS:** Visualisasi spasial tiket masalah aktif pada peta Siteplan (`public/assets/js/siteplan/tiket-overlay.js`) dioptimalkan dengan frame rate cap 30 FPS (`TARGET_FPS = 30`, interval 33.33ms), kontur stroke putih berdenyut (1.0px s.d. 3.5px), serta penambahan warning badge tanda seru `!` di centroid poligon kavling dengan animasi skala dinamis (0.85x s.d. 1.15x). Suite pengujian diperluas menjadi 21 unit tests Jest (`tests/js/siteplan-tiket-overlay.test.js`).
  - **Deprecations:** Tidak ada.
- **2026-11-04 [`FEATURE`] — Integrasi Spasial Tiket Masalah Aktif ke Siteplan Overlay:**
  - **Routes & Public Contracts:** Tidak ada perubahan rute API `/api/tiket-masalah`. Data tiket aktif kavling diintegrasikan ke payload query composite kavling (`POST /siteplan/get/all`).
  - **Controller / Service / Repo / Model:** Konsumsi tabel `tiket_masalah` melalui query builder agregat `KavlingRepository::addActiveTiketSelect` memetakan kavling ke tiket aktif berprioritas tertinggi (`urgent`, `medium`, `normal`, `low`).
  - **View / CSS / JS:** Data tiket masalah aktif divisualisasikan oleh layer `SiteplanTiketOverlay` (`public/assets/js/siteplan/tiket-overlay.js`) pada modul Siteplan.
  - **Deprecations:** Tidak ada.
- `2026-11-04` [`SYNC`] — Sinkronisasi status & inventori modul melalui `module:sync`.
