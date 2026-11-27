# Module: Auth

**Status:** `REFACTORED`  
**Readiness Score:** `100/100`  
**Last Synced:** `2026-11-27 22:49:20` @ `c415eb4`  

## Purpose
Autentikasi sesi multi-device, revocations, proteksi login, dan audit sesi pengguna.

## Out of scope
- Hal-hal di luar tanggung jawab domain Auth.

## Invariants
- Modul lain tidak boleh memanipulasi tabel pemilik secara langsung.
- Perubahan finansial/status harus diverifikasi di level Service.

## Database Tables
### Owner Table(s)
- `auth_device_sessions` *(akses tulis eksklusif hanya untuk modul Auth)*

### Shared Tables (Dibaca dari modul lain)
- `users`

## Contracts
### A. Public HTTP Endpoints & Routes Inventory
| Method | URI / Pattern | Tipe | Handler | Status Migrasi | Target API / Catatan |
|---|---|---|---|---|---|
| `GET` | `/login` | `Explicit` | `\App\Controllers\Web\Auth\DeviceAuthController::login` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/login` | `Explicit` | `\App\Controllers\Web\Auth\DeviceAuthController::attemptLogin` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/logout` | `Explicit` | `\App\Controllers\Web\Auth\DeviceAuthController::logout` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/landing` | `Explicit` | `\App\Controllers\Web\Auth\LandingController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/auth/login` | `Explicit` | `Api\Auth\AuthController::login` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/auth/me` | `Explicit` | `AuthController::me` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/auth/logout` | `Explicit` | `AuthController::logout` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/auth/devices` | `Explicit` | `AuthDeviceController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/auth/devices/(:num)/revoke` | `Explicit` | `AuthDeviceController::revoke/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/auth/devices/revoke-others` | `Explicit` | `AuthDeviceController::revokeOthers` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/admin/users/(:num)/devices` | `Explicit` | `AdminAuthDeviceController::index/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/admin/users/(:num)/devices/(:num)/revoke` | `Explicit` | `AdminAuthDeviceController::revoke/$1/$2` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/admin/users/(:num)/devices/revoke-all` | `Explicit` | `AdminAuthDeviceController::revokeAll/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |

### B. Public PHP Services (Backend Contract Antar-Modul)
#### `DeviceSessionService.php`
- `registerOrRotate(int $userId, string $rawToken, ?string $rememberSelector, ?string $userAgent, ?string $ipAddress, ?string $previousRawToken = null,)`
- `resolveActive(int $userId, string $rawToken)`
- `resolveActiveByToken(string $rawToken)`
- `verifyDeviceBinding(array $device, ?string $currentUserAgent)`
- `revokeByToken(string $rawToken, ?string $reason = 'user_logout')`
- `resolveActiveForRemember(string $rawToken, string $rememberSelector)`
- `listActive(int $userId, string $currentRawToken)`
- `listActiveForUser(int $userId)`
- `touchLastSeen(int $userId, int $deviceId)`
- `revokeOne(int $userId, int $deviceId, int $revokedBy, ?string $reason = null)`
- `revokeOthers(int $userId, string $currentRawToken, int $revokedBy, ?string $reason = null,)`
- `revokeAll(int $userId, int $revokedBy, ?string $reason = null)`
- `deleteRememberSelector(string $selector, ?int $userId = null)`
#### `DeviceManagementService.php`
- `listOwn(int $userId, string $currentRawToken)`
- `revokeOwn(int $userId, int $deviceId, string $password, string $currentRawToken)`
- `revokeOthers(int $userId, string $currentRawToken, string $password)`
- `listForAdmin(int $adminUserId, int $targetUserId)`
- `revokeForAdmin(int $adminUserId, int $targetUserId, int $deviceId, string $reason,)`
- `revokeAllForAdmin(int $adminUserId, int $targetUserId, string $reason)`
#### `UserAgentDeviceParser.php`
- `parse(?string $userAgent)`
#### `DeviceManagementException.php`
- `statusCode()`

## File Inventory
### Controllers (5)
- `app/Controllers/Web/Auth/DeviceAuthController.php` (192 baris, 2 public methods: `attemptLogin()`, `logout()`)
- `app/Controllers/Web/Auth/LandingController.php` (16 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Auth/AuthController.php` (311 baris, 3 public methods: `login()`, `logout()`, `me()`)
- `app/Controllers/Api/Auth/AuthDeviceController.php` (175 baris, 3 public methods: `index()`, `revoke(int $deviceId)`, `revokeOthers()`)
- `app/Controllers/Api/Auth/AdminAuthDeviceController.php` (125 baris, 3 public methods: `index(int $userId = 0)`, `revoke(int $userId, int $deviceId)`, `revokeAll(int $userId)`)

### Services (4)
- `app/Services/Auth/DeviceSessionService.php` (322 baris, 13 public methods)
- `app/Services/Auth/DeviceManagementService.php` (147 baris, 6 public methods)
- `app/Services/Auth/UserAgentDeviceParser.php` (64 baris, 1 public methods)
- `app/Services/Auth/DeviceManagementException.php` (24 baris, 1 public methods)

### Repositories (2)
- `app/Repositories/Auth/DeviceSessionRepository.php` (439 baris, 10 public methods: `registerOrRotate(array $data, ?string $previousTokenHash)`, `findActiveByTokenHash(int $userId, string $tokenHash, string $now)`, `findActiveByTokenHashOnly(string $tokenHash, string $now)`, `findActiveByTokenHashAndSelector(string $tokenHash, string $selector, string $now)`, `listActive(int $userId, string $now)`, `touchIfStale(int $userId, int $deviceId, string $threshold, string $now, string $expiresAt)`, `revokeOne(int $userId, int $deviceId, int $revokedBy, ?string $reason, string $now)`, `revokeOthers(int $userId, int $currentDeviceId, int $revokedBy, ?string $reason, string $now)`, `revokeAll(int $userId, int $revokedBy, ?string $reason, string $now)`, `deleteRememberSelector(string $selector, ?int $userId = null)`)
- `app/Repositories/Auth/AuthUserRepository.php` (88 baris, 5 public methods: `findProfileByUserId(int $userId)`, `getRolesByUserId(int $userId)`, `findPasswordHash(int $userId)`, `existsUser(int $userId)`, `findAuthUser(int $userId)`)

### Models (1)
- `app/Models/DeviceSessionModel.php`

### Views (0 folder)

### JavaScript (2 file)
- `public/assets/js/auth-devices.js` (122 baris)
- `public/assets/js/admin-auth-devices.js` (95 baris)

### Zero-Downtime Shims (9 file)
- `app/Controllers/Web/DeviceAuthController.php`
- `app/Controllers/Web/LandingController.php`
- `app/Controllers/Api/AuthDeviceController.php`
- `app/Controllers/Api/AdminAuthDeviceController.php`
- `app/Services/DeviceSessionService.php`
- `app/Services/DeviceManagementService.php`
- `app/Services/UserAgentDeviceParser.php`
- `app/Services/DeviceManagementException.php`
- `app/Repositories/DeviceSessionRepository.php`

## Key Functions
- **Service (`app/Services/DeviceSessionService.php`):** `registerOrRotate(int $userId, string $rawToken, ?string $rememberSelector, ?string $userAgent, ?string $ipAddress, ?string $previousRawToken = null,)`, `resolveActive(int $userId, string $rawToken)`, `resolveActiveByToken(string $rawToken)`, `revokeByToken(string $rawToken, ?string $reason = 'user_logout')`, `resolveActiveForRemember(string $rawToken, string $rememberSelector)`
- **Service (`app/Services/DeviceManagementService.php`):** `listOwn(int $userId, string $currentRawToken)`, `revokeOwn(int $userId, int $deviceId, string $password, string $currentRawToken)`, `revokeOthers(int $userId, string $currentRawToken, string $password)`, `listForAdmin(int $adminUserId, int $targetUserId)`, `revokeForAdmin(int $adminUserId, int $targetUserId, int $deviceId, string $reason,)`
- **Service (`app/Services/UserAgentDeviceParser.php`):** `parse(?string $userAgent)`
- **Service (`app/Services/DeviceManagementException.php`):** `statusCode()`
- **Repository (`app/Repositories/DeviceSessionRepository.php`):** `registerOrRotate(array $data, ?string $previousTokenHash)`, `findActiveByTokenHash(int $userId, string $tokenHash, string $now)`, `findActiveByTokenHashOnly(string $tokenHash, string $now)`, `findActiveByTokenHashAndSelector(string $tokenHash, string $selector, string $now)`, `listActive(int $userId, string $now)`

## Deprecated & Legacy Shims
- *(Tidak ada fungsi, route, atau class shim yang berstatus deprecated saat ini).*

## Readiness Checklist
- [x] Has Service Layer
- [x] Has Repository Layer
- [x] Web & API Controllers Separated
- [x] Explicit Routes Defined
- [x] Zero Controller Layer Violations
- [x] MODULE.md Initialized

## Dead Code Candidates
_Jalankan `php spark module:deadcode Auth` untuk mengaudit dead code kandidat._

## Notes
- Modul diinisialisasi melalui tooling otomatis.

### Penyelesaian Refaktor Modular & Sinkronisasi Auth (2026-11-27)
- **Status Akhir:** `REFACTORED` (Readiness Score: `100/100`, `13` rute eksplisit, `0` controller/service layer violations).
- **Arsitektur Modular:** 5 controller (`Web\Auth\{DeviceAuthController,LandingController}` & `Api\Auth\{AuthController,AuthDeviceController,AdminAuthDeviceController}`), 4 service (`Services\Auth\{DeviceSessionService,DeviceManagementService,UserAgentDeviceParser,DeviceManagementException}`), 2 repository (`Repositories\Auth\{DeviceSessionRepository,AuthUserRepository}`), & 9 Zero-Downtime Shims di namespace lama.
- **Unified Web SSO & Kebijakan Device Binding:** `DeviceAuthController::logout()` & `Api\Auth\AuthController::logout()` menyinkronkan pencabutan/penghapusan `sigapp_spa_token`, `sigapp_device`, & `remember`; `AuthController::me()` memprioritaskan token aktif sebelum fallback sesi; `DeviceLoginFilter` menerapkan **Opsi 2a** (cookie `HttpOnly` `sigapp_spa_token` memvalidasi hash token + status aktif DB tanpa `401` saat pergantian `User-Agent` browser/DevTools, sedangkan `Authorization: Bearer` & `?token=` tetap memverifikasi `verifyDeviceBinding()`).
- **Standardisasi Device API:** `Api\Auth\AuthDeviceController` & `Api\Auth\AdminAuthDeviceController` mewarisi `BaseApiController` (`{ success, messages, data, token }`, `readRequestData()`) dengan penyesuaian `auth-devices.js`, `admin-auth-devices.js`, `Routes.php`, dan test PHPUnit (`33 tests, 233 assertions` + `3 migration tests` `PASS`).

### Audit Verifikasi Migrasi (2026-11-22)
- **Status Audit Ledger:** `INCOMPLETE` (Status modul: `MAPPED`, Readiness Score: `60/100`).
- **Struktur Non-Modular (9 file flat):** `DeviceAuthController`, `LandingController`, `AuthDeviceController`, `AdminAuthDeviceController`, `DeviceSessionService`, `DeviceManagementService`, `UserAgentDeviceParser`, `DeviceManagementException`, dan `DeviceSessionRepository` belum berada di namespace/subfolder `*\Auth\*` (hanya `Api\Auth\AuthController` yang sudah modular).
- **Pelanggaran Controller Layer:** `app/Controllers/Api/Auth/AuthController.php` masih menggunakan `db_connect()` (L38) serta query langsung `$this->db->table('users')` dan `auth_groups_users` pada `login()` (L101-106) dan `me()` (L162-167, L178-183).
- **Konvensi API Controller:** `app/Controllers/Api/AuthDeviceController.php` (L11, L122) dan `app/Controllers/Api/AdminAuthDeviceController.php` (L11, L74) masih mewarisi `BaseController` (bukan `BaseApiController`).
- **Pelanggaran Service Layer:** `app/Services/DeviceManagementService.php` masih memanggil `db_connect()` (L23) dan `$this->db->table('users')` langsung pada `verifyPassword()` (L111-115) dan `requireUser()` (L131) tanpa Repository.
- **Bersih / Terverifikasi:** Seluruh 13 rute di `app/Config/Routes.php` sudah eksplisit (`0` legacy/AutoRoute), dan kedua Web controller (`DeviceAuthController`, `LandingController`) sudah bersih.

## Change Log
- `2026-11-27` [`WAVE0-AUTH-REFACTOR-100`] — Penyelesaian refaktor modular penuh modul `Auth` (`REFACTORED 100/100`, commit `ce692a3f`, `c3c75af5`, `2412e95b`, `8b230e00`) & sinkronisasi via `php spark module:sync Auth`: penambahan `AuthUserRepository` (0 query DB di `AuthController` & `DeviceManagementService`), pemindahan service/repository/controller ke namespace `*\Auth\*` dengan 9 Zero-Downtime Shims, implementasi Unified Web SSO + sinkronisasi logout `sigapp_spa_token` ↔ `sigapp_device`, kebijakan Device Binding Opsi 2a pada `DeviceLoginFilter` untuk cookie `HttpOnly` Web SPA, serta standardisasi `AuthDeviceController` & `AdminAuthDeviceController` mewarisi `BaseApiController` (`{ success, messages, data, token }`, penyesuaian `auth-devices.js`, `admin-auth-devices.js`, `Routes.php`, & PHPUnit `33` Auth + `3` migration tests `PASS`).
- `2026-11-23` [`BUGFIX-HTTPS-PROXY-COOKIE`] — Penambahan helper `isHttpsRequest()` pada `app/Controllers/Api/Auth/AuthController.php` (`isSecure()` atau `HTTP_X_FORWARDED_PROTO === 'https'`) agar `setSpaCookie()` dan `expireSpaCookie()` menerbitkan atribut `Secure` secara konsisten di balik reverse proxy SSL subdomain cross-origin (`https://app.sigapp.site` $\leftrightarrow$ `https://sigapp.site`), disinkronkan via `php spark module:sync Auth`.
- `2026-11-22` [`AUDIT`] — Audit verifikasi migrasi modular: status `INCOMPLETE` (Score `60/100`, `MAPPED`); temuan 9 file flat non-modular, pelanggaran DB di `AuthController` & `DeviceManagementService`, serta 2 API controller belum mewarisi `BaseApiController`.
- `2026-11-14` [`AVATAR-API-BRIDGE`] — Penambahan field `avatar_url` (`/files/profile_photo/{id}/thumbnail` atau `null`) pada response `AuthController::login()` & `AuthController::me()`, didukung oleh `case 'profile_photo':` di `FileAccessService::resolveMetadata()`.
- `2026-11-12` [`SECURITY-AUTH`] — Penguatan arsitektur autentikasi Hybrid Dual-Mode: Implementasi `HttpOnly` Cookie `sigapp_spa_token` untuk Web SPA (`X-Client-Platform: web-spa`) dengan response `access_token: null`, penambahan validasi Device Binding (`DeviceSessionService::verifyDeviceBinding()`) berdasarkan `User-Agent` (`browser` & `platform`) untuk mitigasi session hijacking, pemeliharaan Bearer token untuk Native Capacitor, dan dukungan cookie fallback di `AuthController`, `DeviceLoginFilter`, serta `AuthDeviceController`.
- `2026-11-12` [`SYNC`] — Sinkronisasi status & inventori modul melalui `module:sync`.
- `2026-11-10` [`WAVE0-AUTH`] — Penambahan endpoint REST API JSON `POST /api/auth/login`, `GET /api/auth/me`, dan `POST /api/auth/logout` untuk autentikasi Bearer Token SPA Vue 3 / Capacitor, integrasi Dual-Mode Bearer Token di `DeviceLoginFilter`, serta rotasi sesi multi-device `DeviceSessionService`.
