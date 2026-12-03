# Module: Pajak

**Status:** `REFACTORED`  
**Readiness Score:** `100/100`  
**Last Synced:** `2026-12-03 14:33:41` @ `d786816`  

## Purpose
Pengelolaan perpajakan properti (PPh Final 4(2) & PPN): perhitungan tarif, faktur, NTPN/billing, sinkronisasi siteplan, dan integrasi pengajuan cashout pajak.

## Out of scope
- Hal-hal di luar tanggung jawab domain Pajak.

## Invariants
- Modul lain tidak boleh memanipulasi tabel pemilik secara langsung.
- Perubahan finansial/status harus diverifikasi di level Service.

## Database Tables
### Owner Table(s)
- `pajak` *(akses tulis eksklusif hanya untuk modul Pajak)*
- `pph` *(akses tulis eksklusif hanya untuk modul Pajak)*
- `ppn` *(akses tulis eksklusif hanya untuk modul Pajak)*

### Shared Tables (Dibaca dari modul lain)
- `kavling`
- `mkdt`
- `konsumen`
- `proyek`
- `cluster`
- `jalan`
- `cashout`
- `cashout_source`
- `list_cashout`

## Contracts
### A. Public HTTP Endpoints & Routes Inventory
| Method | URI / Pattern | Tipe | Handler | Status Migrasi | Target API / Catatan |
|---|---|---|---|---|---|
| `GET` | `/keuangan/pajak` | `Explicit` | `\App\Controllers\Web\Pajak\PajakController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/pajak` | `Explicit` | `\App\Controllers\Web\Pajak\PajakController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/pajak/meta` | `Explicit` | `\App\Controllers\Api\Pajak\PajakController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/pajak/list` | `Explicit` | `\App\Controllers\Api\Pajak\PajakController::list` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pajak/list` | `Explicit` | `\App\Controllers\Api\Pajak\PajakController::list` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pajak/get-one` | `Explicit` | `\App\Controllers\Api\Pajak\PajakController::getOne` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pajak/save` | `Explicit` | `\App\Controllers\Api\Pajak\PajakController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pajak/create-cashout` | `Explicit` | `\App\Controllers\Api\Pajak\PajakController::createCashout` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/pajak/getOne` | `Explicit` | `\App\Controllers\Api\Pajak\PajakController::getOne` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/pajak/save` | `Explicit` | `\App\Controllers\Api\Pajak\PajakController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/pajak/meta` | `Explicit` | `PajakController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/pajak/list` | `Explicit` | `PajakController::list` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/pajak/list` | `Explicit` | `PajakController::list` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/pajak/get-one` | `Explicit` | `PajakController::getOne` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/pajak/save` | `Explicit` | `PajakController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/pajak/create-cashout` | `Explicit` | `PajakController::createCashout` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |

### B. Public PHP Services (Backend Contract Antar-Modul)
#### `PajakService.php`
- `getMetaPayload(?int $activeProjectId = null)`
- `getKelolaPajakMeta(?int $proyekId = null)`
- `getTarifList()`
- `getKelolaPajakList(array $filters = [])`
- `getPajakData(int $idKavling, ?int $actorId = null)`
- `getKavlingDetailBundle(int $idKavling, ?int $actorId = null)`
- `getOneBundle(int $idKavling, ?int $actorId = null)`
- `createCashoutFromPajak(array $postData, int $actorId)`
- `savePajakData(array $postData, array $uploadedFiles, int $actorId)`
- `insertPajak(array $fields, int $idKavling, int $actorId)`
- `updatePajak(int $idPajak, array $fields, int $actorId, ?int $idKavling = null)`
- `cleanNumeric(mixed $value)`
- `normalizeDate(mixed $value)`
- `normalizeNullableInt(mixed $value)`
- `normalizeNullableString(mixed $value)`

## File Inventory
### Controllers (2)
- `app/Controllers/Web/Pajak/PajakController.php` (104 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Pajak/PajakController.php` (306 baris, 6 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `meta()`, `list()`, `getOne()`, `save()`, `createCashout()`)

### Services (1)
- `app/Services/Pajak/PajakService.php` (1146 baris, 15 public methods)

### Repositories (1)
- `app/Repositories/Pajak/PajakRepository.php` (920 baris, 14 public methods: `linkKavling(int $idKavling, int $idPajak)`, `updateTglBayarIfEmpty(int $idPajak, string $column, string $tanggalBayar, ?int $actorId = null)`, `getPajakBundleByKavling(int $idKavling)`, `getLatestFilesByCategories(int $idKavling, array $categories, ?int $idGroup = null)`, `insertFileUpload(array $data)`, `getTarifPph()`, `getTarifPpn()`, `getProyekList()`, `getClustersByProyek(int $proyekId)`, `getJalanByCluster(int $clusterId)`, `getJalanByProyek(int $proyekId)`, `getDefaultPajakCashoutItems()`, `getPajakWithKavlingById(int $idPajak)`, `getKelolaPajakRows(array $filters = [])`)

### Models (0)

### Views (1 folder)
- `app/Views/pajak` (1 file: `index.php`)

### JavaScript (2 file)
- `public/assets/js/pajak.js` (933 baris)
- `public/assets/js/siteplan/pajak.js` (525 baris)

### Zero-Downtime Shims (7 file)
- `app/Controllers/Web/Keuangan/PajakController.php`
- `app/Controllers/Api/Keuangan/PajakController.php`
- `app/Controllers/Pajak.php`
- `app/Services/Keuangan/PajakService.php`
- `app/Services/PajakService.php`
- `app/Repositories/Keuangan/PajakRepository.php`
- `app/Repositories/PajakRepository.php`

## Key Functions
- **Service (`app/Services/Pajak/PajakService.php`):** `getMetaPayload(?int $activeProjectId = null)`, `getKelolaPajakMeta(?int $proyekId = null)`, `getTarifList()`, `getKelolaPajakList(array $filters = [])`, `getPajakData(int $idKavling, ?int $actorId = null)`
- **Repository (`app/Repositories/Pajak/PajakRepository.php`):** `linkKavling(int $idKavling, int $idPajak)`, `updateTglBayarIfEmpty(int $idPajak, string $column, string $tanggalBayar, ?int $actorId = null)`, `getPajakBundleByKavling(int $idKavling)`, `getLatestFilesByCategories(int $idKavling, array $categories, ?int $idGroup = null)`, `insertFileUpload(array $data)`

## Deprecated & Legacy Shims
- `app/Controllers/Web/Keuangan/PajakController.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan class modular di namespace `Pajak`.
- `app/Controllers/Api/Keuangan/PajakController.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan class modular di namespace `Pajak`.
- `app/Controllers/Pajak.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan class modular di namespace `Pajak`.
- `app/Services/Keuangan/PajakService.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan class modular di namespace `Pajak`.
- `app/Services/PajakService.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan class modular di namespace `Pajak`.
- `app/Repositories/Keuangan/PajakRepository.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan class modular di namespace `Pajak`.
- `app/Repositories/PajakRepository.php` — **DEPRECATED (Zero-Downtime Shim)**: Dipertahankan untuk kompatibilitas mundur; gunakan class modular di namespace `Pajak`.

## Readiness Checklist
- [x] Has Service Layer
- [x] Has Repository Layer
- [x] Web & API Controllers Separated
- [x] Explicit Routes Defined
- [x] Zero Controller Layer Violations
- [x] MODULE.md Initialized

## Dead Code Candidates
_Jalankan `php spark module:deadcode Pajak` untuk mengaudit dead code kandidat._

## Notes
- Modul diinisialisasi melalui tooling otomatis.

## Change Log
- `[2026-11-29] [REFACTOR]` — Pemisahan Modul Pajak dari Keuangan menjadi modul mandiri (`Pajak`), promosi menu `id=64` ke top-level `/pajak` untuk role `1, 3, 10`, pembuatan kelas kanonik `App\Controllers\Web\Pajak\PajakController`, `App\Controllers\Api\Pajak\PajakController`, `App\Services\Pajak\PajakService`, dan `App\Repositories\Pajak\PajakRepository`, serta penyediaan 7 Zero-Downtime Shims untuk kompatibilitas mundur.
- `[2026-11-29] [SYNC]` — Sinkronisasi status & inventori modul melalui `module:sync`.
- `[2026-12-03] [API_BRIDGE]` (`cc7b61b5`) — Penambahan pagination server-side opsional (`page`, `per_page`, `format=raw`, `pagination`) pada `/api/pajak/list` (`PajakController::list()`, `PajakService::getKelolaPajakList()`, `PajakRepository::getKelolaPajakRows()`) dengan `summary` tetap full-dataset; penyelarasan proyeksi tipe kavling prioritas Harga Jual $\rightarrow$ Kavling $\rightarrow$ `tipe_manual`; serta pengayaan konteks kavling/proyek/tipe lengkap pada `PajakService::getOneBundle()` & `PajakRepository::getPajakBundleByKavling()` (terverifikasi `PajakServiceTest` `14/14` PASS).
- `[2026-12-03] [SYNC]` — Sinkronisasi inventori modul melalui `php spark module:sync Pajak`.
