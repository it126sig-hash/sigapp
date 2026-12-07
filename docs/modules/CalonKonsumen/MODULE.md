# Module: CalonKonsumen

**Status:** `MAPPED`  
**Readiness Score:** `90/100`  
**Last Synced:** `2026-12-06` @ `92cd7bcc` *(catatan: belum terdaftar di `ModuleCatalog.php`)*  

## Purpose
Modul pengelolaan data prospek / calon konsumen oleh Sales Internal (`auth_groups.id = 8`), Sales External (`auth_groups.id = 12`), MKDT (`4`), dan Administrator (`1`), mencakup pencatatan log follow-up *append-only*, pengelolaan status prospek (`follow_up`, `confirm`, `batal`), serta pengajuan dan penarikan data calon konsumen ke NUP atau Form Isi Data Konsumen (`mkdt`).

## Out of scope
- Pembuatan akun/komisi agen Sales External (`SalesExternal`), pengelolaan transaksi akad/cicilan aktif (`MKDT`, `Transaksi`, `Keuangan`), serta konfigurasi master proyek dan kavling (`Proyek`, `Siteplan`).

## Invariants
- **Exclusive Write Ownership:** Tabel `calon_konsumen`, `calon_konsumen_catatan_log`, dan `calon_konsumen_requests` hanya dimutasi melalui `CalonKonsumenService` / `CalonKonsumenRepository`.
- **Append-Only Catatan Log:** Riwayat follow-up di `calon_konsumen_catatan_log` bersifat *append-only* (tidak dapat diubah/dihapus) dan otomatis mencatat entri awal saat create atau perubahan minat kavling.
- **Role Scope & RBAC:** Role `Sales External` (`id = 12`) default scope-nya `mine` (`created_by = user_id`), hanya dapat mengubah/mengajukan data yang diinput sendiri, dan tidak dapat melakukan penarikan langsung (`can_tarik` eksklusif MKDT & Admin).
- **Atomic Pull Integration:** `CalonKonsumenService::markPulled()` berjalan di dalam transaksi DB pemanggil (`NupService::saveNup()` / `TransaksiService`) tanpa membuka transaksi DB baru dan otomatis menyetujui request `pending` terkait.

## Database Tables
### Owner Table(s)
- `calon_konsumen` *(akses tulis eksklusif hanya untuk modul CalonKonsumen)*
- `calon_konsumen_catatan_log` *(akses tulis eksklusif hanya untuk modul CalonKonsumen)*
- `calon_konsumen_requests` *(akses tulis eksklusif hanya untuk modul CalonKonsumen)*

### Shared Tables (Dibaca dari modul lain)
- `auth_groups`
- `auth_groups_users`
- `proyek`
- `kavling`
- `jalan`
- `cluster`
- `sales`
- `mkdt`
- `users`
- `karyawan`

## Contracts
### A. Public HTTP Endpoints & Routes Inventory
| Method | URI / Pattern | Tipe | Handler | Status Migrasi | Target API / Catatan |
|---|---|---|---|---|---|
| `GET` | `/calon-konsumen` | `Explicit` | `\App\Controllers\Web\Sales\CalonKonsumenController::index` | 🟢 MIGRATED | Web view (`sales/calon_konsumen`) |
| `GET` | `/api/calon-konsumen/meta` | `Explicit` | `\App\Controllers\Api\Sales\CalonKonsumenController::meta` | 🟢 MIGRATED | Metadata proyek (termasuk `logo_thumbnail_url`), permissions, options |
| `POST` | `/api/calon-konsumen/list` | `Explicit` | `\App\Controllers\Api\Sales\CalonKonsumenController::list` | 🟢 MIGRATED | DataTables legacy / JSON raw (`?format=raw` mendukung `page`/`per_page` + `meta: { page, per_page, total, last_page, draw, recordsTotal, recordsFiltered }`), `proyek_logo_url`, & field kavling terpisah (`nama_jalan`/`no_kavling`, `tujuan_nama_jalan`/`tujuan_no_kavling`) |
| `GET` | `/api/calon-konsumen/detail/(:num)` | `Explicit` | `\App\Controllers\Api\Sales\CalonKonsumenController::detail/$1` | 🟢 MIGRATED | Detail calon konsumen + `catatan_logs` + `latest_request` |
| `POST` | `/api/calon-konsumen/save` | `Explicit` | `\App\Controllers\Api\Sales\CalonKonsumenController::save` | 🟢 MIGRATED | Create (`201`) / Update (`200`) calon konsumen |
| `POST` | `/api/calon-konsumen/status/(:num)` | `Explicit` | `\App\Controllers\Api\Sales\CalonKonsumenController::updateStatus/$1` | 🟢 MIGRATED | Update cepat status (`follow_up` / `confirm` / `batal`) |
| `GET` | `/api/calon-konsumen/catatan/(:num)` | `Explicit` | `\App\Controllers\Api\Sales\CalonKonsumenController::getCatatan/$1` | 🟢 MIGRATED | Daftar paginated riwayat catatan follow-up |
| `POST` | `/api/calon-konsumen/catatan/(:num)` | `Explicit` | `\App\Controllers\Api\Sales\CalonKonsumenController::addCatatan/$1` | 🟢 MIGRATED | Tambah catatan follow-up *append-only* |
| `POST` | `/api/calon-konsumen/request-tarik/(:num)` | `Explicit` | `\App\Controllers\Api\Sales\CalonKonsumenController::requestTarik/$1` | 🟢 MIGRATED | Pengajuan request tarik data ke MKDT (wajib status `confirm`) |
| `POST` | `/api/calon-konsumen/request-respond/(:num)` | `Explicit` | `\App\Controllers\Api\Sales\CalonKonsumenController::requestRespond/$1` | 🟢 MIGRATED | Respon MKDT/Admin (`approve` / `reject`) atas request tarik data |
| `GET` | `/api/calon-konsumen/kavling-options` | `Explicit` | `\App\Controllers\Api\Sales\CalonKonsumenController::kavlingOptions` | 🟢 MIGRATED | Opsi kavling pada proyek terkait |

*Endpoint Lintas Modul Terkait:*
- `POST /api/sales-external/quick-create` -> `\App\Controllers\Api\SalesExternal\SalesExternalController::quickCreateSales` (dipakai oleh `sales-select2-helper.js` pada form Calon Konsumen, NUP, dan Isi Data Konsumen).
- `GET /files/proyek_logo/(:num)/thumbnail?w=64&h=64&v=...` -> `\App\Controllers\FileController::thumbnail` (dipakai untuk thumbnail logo proyek dengan header cache `private, max-age=2592000, immutable` saat query `?v=` dikirim).

### B. Public PHP Services (Backend Contract Antar-Modul)
#### `CalonKonsumenService.php` (`App\Services\Sales\CalonKonsumenService`)
- `resolveUserContext(int $userId)`
- `getMeta(int $userId)`
- `getList(int $userId, array $params)`
- `getDetail(int $id, int $userId)`
- `save(array $payload, int $userId)`
- `updateStatus(int $id, string $status, int $userId)`
- `getCatatan(int $id, int $userId, int $page = 1, int $perPage = 20)`
- `appendCatatan(int $id, string $catatan, int $userId, ?int $idKavling = null)`
- `requestTarik(int $id, array $payload, int $userId)`
- `respondRequest(int $idRequest, array $payload, int $userId)`
- `getKavlingOptions(int $idProyek, ?string $search, int $userId)`
- `markPulled(int $idCalonKonsumen, string $targetMode, int $idMkdt, int $actorId)`
- `getSalesNotesByKavlingAndMkdt(int $idKavling, ?int $idMkdt = null)`

## File Inventory
### Controllers (2)
- `app/Controllers/Web/Sales/CalonKonsumenController.php` (42 baris, 1 public method: `index()`)
- `app/Controllers/Api/Sales/CalonKonsumenController.php` (302 baris, 10 public methods: `meta()`, `list()`, `detail(int $id = 0)`, `save()`, `updateStatus(int $id = 0)`, `getCatatan(int $id = 0)`, `addCatatan(int $id = 0)`, `requestTarik(int $id = 0)`, `requestRespond(int $idRequest = 0)`, `kavlingOptions()`)

### Services (1)
- `app/Services/Sales/CalonKonsumenService.php` (1006 baris, 13 public methods)

### Repositories (1)
- `app/Repositories/Sales/CalonKonsumenRepository.php` (634 baris, 20 public methods: `hasTables()`, `getUserGroupIds(int $userId)`, `getAccessibleProjects(int $userId, bool $isAdmin)`, `findRawById(int $id, bool $lock = false)`, `findDetailById(int $id)`, `getDatatableList(array $params)`, `insertCalonKonsumen(array $data)`, `updateCalonKonsumen(int $id, array $data)`, `insertCatatanLog(array $data)`, `getCatatanPaginated(int $idCalonKonsumen, int $page = 1, int $perPage = 20)`, `getAllCatatan(int $idCalonKonsumen)`, `findPendingRequest(int $idCalonKonsumen)`, `findRequestById(int $idRequest, bool $lock = false)`, `getLatestRequestByCalon(int $idCalonKonsumen)`, `insertRequest(array $data)`, `updateRequest(int $idRequest, array $data)`, `approvePendingRequestsByCalon(int $idCalonKonsumen, int $actorId, string $now, string $catatanRespon)`, `findKavlingInProyek(int $idKavling, int $idProyek)`, `getKavlingOptions(int $idProyek, ?string $search = null)`, `getSalesNotesByKavlingAndMkdt(int $idKavling, ?int $idMkdt = null)`)

### Models (3)
- `app/Models/CalonKonsumenModel.php` (38 baris)
- `app/Models/CalonKonsumenCatatanLogModel.php` (25 baris)
- `app/Models/CalonKonsumenRequestModel.php` (31 baris)

### Views (1 file)
- `app/Views/sales/calon_konsumen.php` (464 baris)

### CSS & JavaScript (3 file)
- `public/assets/css/calon-konsumen.css` (679 baris)
- `public/assets/js/sales/calon_konsumen.js` (1234 baris)
- `public/assets/js/sales/sales-select2-helper.js` (637 baris — helper reusable Select2 Sales + Quick-Create lintas modul)

### Zero-Downtime Shims
- Tidak ada (modul baru sejak awal memakai struktur terpisah `Web\Sales` & `Api\Sales`).

## Key Functions
- **Web Controller (`App\Controllers\Web\Sales\CalonKonsumenController`):**
  - `index()`: Guard RBAC group `[1, 4, 8, 12]`, memuat metadata awal dari `CalonKonsumenService::getMeta()`, dan merender `sales/calon_konsumen`.
- **API Controller (`App\Controllers\Api\Sales\CalonKonsumenController` — `extends BaseApiController`):**
  - `meta()`, `list()`, `detail()`, `save()`, `updateStatus()`, `getCatatan()`, `addCatatan()`, `requestTarik()`, `requestRespond()`, `kavlingOptions()`: Endpoint Full JSON yang meneruskan seluruh validasi, otorisasi, dan transaksi ke `CalonKonsumenService`. `list()` mendukung dual envelope: pada `?format=raw` mengirim flag `raw_format = true` dan mengembalikan `{ items, meta }` dengan `meta` pagination SPA (`page`, `per_page`, `total`, `last_page`, `draw`, `recordsTotal`, `recordsFiltered`), sedangkan tanpa `?format=raw` tetap mempertahankan format DataTables + token CSRF untuk view legacy.
- **Service (`App\Services\Sales\CalonKonsumenService`):**
  - `getList(int $userId, array $params)`: Mendukung parameter `page` dan `per_page` (clamp `1..100`, default `25`, fallback kompatibel `start`/`length` DataTables) pada mode `?format=raw`, serta mengembalikan blok `meta` pagination terstruktur.
  - `formatListRow()`, `formatCatatanRow()`, & `formatRequestRow()` *(private)*: Selain `nama_kavling` / `nama_kavling_tujuan`, menyertakan field kavling terpisah `nama_jalan` & `no_kavling` (serta `tujuan_nama_jalan` & `tujuan_no_kavling` pada request tarik) untuk format label standar di SPA Vue tanpa memutus consumer legacy.
  - `resolveUserContext(int $userId)` & `getMeta(int $userId)`: Menentukan izin per role (`is_sales_external`, `default_scope`, `can_tarik`, `can_request_tarik`, `can_manage_all`), proyek berizin, serta menyisipkan `logo_thumbnail_url` untuk setiap proyek melalui `buildProyekLogoThumbnailUrl()`.
  - `buildProyekLogoThumbnailUrl(int $idProyek, ?string $logoPath)` *(private)*: Menghasilkan URL thumbnail `files/proyek_logo/{id}/thumbnail?w=64&h=64&v={hash12}` dari `FileAccessService::thumbnailUrl()` ketika proyek memiliki `logo`, serta digunakan pada `getMeta()` dan `formatListRow()` (`proyek_logo_url`).
  - `save(array $payload, int $userId)`: Validasi & transaksi DB atomik untuk membuat/memperbarui prospek calon konsumen, memetakan `id_sales`/`nama_sales`, mencatat log awal atau perubahan minat kavling ke `calon_konsumen_catatan_log`.
  - `requestTarik(int $id, array $payload, int $userId)` & `respondRequest(int $idRequest, array $payload, int $userId)`: Pengajuan tarik data (`nup` / `isi_data_konsumen`) ke `calon_konsumen_requests` (`tarik_status = 'diajukan'`) beserta persetujuan/penolakan oleh MKDT/Admin dan notifikasi via `NotifikasiService`.
  - `markPulled(int $idCalonKonsumen, string $targetMode, int $idMkdt, int $actorId)`: Menandai `tarik_status` menjadi `'ditarik_nup'` atau `'ditarik_konsumen'`, mengaitkan `id_mkdt_terkait`, serta menyetujui otomatis request `pending` terkait di dalam transaksi pemanggil.
  - `getSalesNotesByKavlingAndMkdt(int $idKavling, ?int $idMkdt = null)`: Mengembalikan riwayat catatan follow-up calon konsumen untuk ditampilkan pada Modal Detail Kavling (`SiteplanDetailService::getDetail()`).
- **Repository (`App\Repositories\Sales\CalonKonsumenRepository`):**
  - `getAccessibleProjects()`, `findDetailById()`, `getDatatableList()`: Mengambil kolom `proyek.logo` (alias `proyek_logo` pada detail/list) bersama relasi proyek, kavling, sales, MKDT, catatan terakhir, dan status request terbaru.
  - `getSalesNotesByKavlingAndMkdt()`: Mengambil riwayat catatan log follow-up berdasarkan `id_kavling` dan/atau `id_mkdt_terkait`.
- **Shared Infrastructure Terkait (`App\Controllers\FileController`):**
  - `streamThumbnail(array $file)`: Mengaktifkan cache HTTP `private, max-age=2592000, immutable` apabila parameter query `?v=` terisi (dipakai untuk `proyek_logo` thumbnail).
- **Frontend (`app/Views/sales/calon_konsumen.php`, `public/assets/css/calon-konsumen.css`, `public/assets/js/sales/calon_konsumen.js`, `public/assets/js/sales/sales-select2-helper.js`):**
  - Perataan kiri seluruh kolom `#ck-table` (termasuk header/sel `No` dan `Aksi`), tata letak tombol aksi 2 baris rata kiri (`.ck-actions-wrap` + `.ck-actions-row`), dan thumbnail logo proyek `.ck-proyek-thumb` di samping nama konsumen & mobile card.
  - Client-side Blob cache (`proyekThumbCache`, `preloadProyekThumbs()`, `cacheProyekThumb()`) dengan `fetch(..., { cache: 'force-cache' })` dan fallback inisial proyek (`.ck-proyek-thumb--fallback`) agar thumbnail tidak di-fetch ulang saat datatable reload atau gagal muat.
  - Guard penutupan modal menggunakan `window.initModalListener` (`initCkModalListeners()`, `syncDetailModalCloseGuard()`, dan flag `isConfirmedClose` saat submit sukses).

## Deprecated & Legacy Shims
- Tidak ada fungsi, method, route, atau shim *deprecated* pada modul `CalonKonsumen`.

## Notes
- **Cross-Module Callers (PHP Services):**
  - `App\Services\Mkdt\NupService::saveNup()` -> `CalonKonsumenService::markPulled(..., 'nup', ...)`
  - `App\Services\Transaksi\TransaksiService` -> `CalonKonsumenService::markPulled(..., 'isi_data_konsumen', ...)`
  - `App\Services\Siteplan\SiteplanDetailService::getDetail()` -> `CalonKonsumenService::getSalesNotesByKavlingAndMkdt()`
  - `App\Repositories\Permohonan\PermohonanRepository` & `App\Services\Permohonan\PermohonanService` -> membaca & merespon `calon_konsumen_requests` pada Pusat Permohonan (`/permohonan`).
- **Cross-Module Frontend Consumers:**
  - `public/assets/js/siteplan/nup.js` (`openRequestCalonKonsumenModal`, `loadRequestCalonKonsumen`, `rejectRequestCalonKonsumen`, `handleTarikCalonKonsumenFromUrl`) mengonsumsi `/api/calon-konsumen/list`, `/api/calon-konsumen/detail/{id}`, dan `/api/calon-konsumen/request-respond/{id}` di `/siteplan/view`.
  - `public/assets/js/permohonan.js` mengonsumsi `/api/calon-konsumen/request-respond/{id}` untuk respon permintaan tarik data dari Pusat Permohonan.

## Change Log
- **`2026-12-06` [`API_BRIDGE`] — Pagination `page`/`per_page` & Field Kavling Terpisah pada Mode `?format=raw` (`92cd7bcc`):**
  - **Routes & Public Contracts:** Tidak ada rute baru; `POST /api/calon-konsumen/list?format=raw` kini menerima parameter `page` & `per_page` (clamp `1..100`) dan mengembalikan `meta: { page, per_page, total, last_page, draw, recordsTotal, recordsFiltered }`, serta menyertakan field kavling terpisah `nama_jalan`/`no_kavling` & `tujuan_nama_jalan`/`tujuan_no_kavling` pada payload list, detail, catatan, dan request tarik secara *Zero-Downtime* bagi DataTables legacy.
  - **Controller / Service:** `App\Controllers\Api\Sales\CalonKonsumenController::list()` & `App\Services\Sales\CalonKonsumenService::{getList,formatListRow,formatCatatanRow,formatRequestRow}()`.
  - **Deprecations:** Tidak ada.
- **`2026-12-03` [`FEATURE`] — Thumbnail Logo Proyek, Cache Immutable, Perataan Tabel, Modal Close Guard, & Integrasi Panel Request di Siteplan:**
  - **Routes & Public Contracts:** Tidak ada rute baru; `GET /api/calon-konsumen/meta` dan `POST /api/calon-konsumen/list` kini mengembalikan `logo_thumbnail_url` & `proyek_logo_url`, serta `FileController::streamThumbnail()` mengaktifkan header `Cache-Control: private, max-age=2592000, immutable` ketika query `?v=` tersedia.
  - **Controller / Service / Repo / Model:** `App\Controllers\FileController` (`streamThumbnail()`), `App\Repositories\Sales\CalonKonsumenRepository` (`getAccessibleProjects()`, `findDetailById()`, `getDatatableList()` memilih kolom `logo`), dan `App\Services\Sales\CalonKonsumenService` (`buildProyekLogoThumbnailUrl()`).
  - **View / CSS / JS:** `app/Views/sales/calon_konsumen.php`, `public/assets/css/calon-konsumen.css`, `public/assets/js/sales/calon_konsumen.js` (seluruh kolom rata kiri, `.ck-actions-wrap` 2 baris rata kiri, guard `initModalListener` + `isConfirmedClose`, serta `.ck-proyek-thumb` dengan client-side Blob cache).
  - **Deprecations:** Tidak ada.
- **`2026-12-03` [`FEATURE`] — Inisialisasi Modul CalonKonsumen, Pemecahan Role Sales External, & Integrasi NUP/MKDT/Permohonan:**
  - **Routes & Public Contracts:** Menambahkan route `GET /calon-konsumen` dan grup `api/calon-konsumen/*` (`meta`, `list`, `detail`, `save`, `status`, `catatan`, `request-tarik`, `request-respond`, `kavling-options`), serta kontrak `CalonKonsumenService::markPulled()` & `getSalesNotesByKavlingAndMkdt()`.
  - **Controller / Service / Repo / Model:** Migrasi `auth_groups` (`Sales External` `id = 12`), menu `Calon Konsumen`, 3 tabel `calon_konsumen*`, Models (`CalonKonsumenModel`, `CalonKonsumenCatatanLogModel`, `CalonKonsumenRequestModel`), `CalonKonsumenRepository`, `CalonKonsumenService`, `Web\Sales\CalonKonsumenController`, dan `Api\Sales\CalonKonsumenController`.
  - **View / CSS / JS:** Menambahkan `app/Views/sales/calon_konsumen.php`, `public/assets/css/calon-konsumen.css`, `public/assets/js/sales/calon_konsumen.js`, dan helper reusable `public/assets/js/sales/sales-select2-helper.js`.
  - **Deprecations:** Tidak ada.
