# SIGAPP Modular Migration Progress Ledger

> **Dokumen ini adalah sumber kebenaran tunggal (Single Source of Truth) untuk melacak progres migrasi arsitektur modular Backend CI4 lintas percakapan.**
> Setiap kali selesai merefaktor satu modul di sesi chat baru, perbarui baris modul tersebut di dokumen ini dan lakukan git commit.
>
> **Keterkaitan dengan Migrasi Vue 3 (`shadcn-vue`) & Mobile App (Capacitor):**
> - Ruang lingkup produk, arsitektur repo Vue, dan target **80% Parity Cutover** didokumentasikan di [`sigapp-vue/docs/VUE_MOBILE_PRD.md`](file:///c:/Users/Salivs/Data/laragon/www/sigapp-vue/docs/VUE_MOBILE_PRD.md).
> - Progres kesiapan **Wave 0**, status **API Vue-Ready (`RAW_JSON_READY`)**, dan pembangunan UI Vue/Capacitor dilacak secara khusus di [`sigapp-vue/docs/VUE_MIGRATION_PROGRESS.md`](file:///c:/Users/Salivs/Data/laragon/www/sigapp-vue/docs/VUE_MIGRATION_PROGRESS.md).
> - Standar teknis endpoint REST API JSON murni (bebas string HTML DataTables), Bearer Token, dan Signed URL mengacu pada [`sigapp-vue/docs/API_SPA_CONTRACT.md`](file:///c:/Users/Salivs/Data/laragon/www/sigapp-vue/docs/API_SPA_CONTRACT.md).
> - Panduan scaffolding repo terpisah (`sigapp-vue`) mengacu pada [`sigapp-vue/docs/VUE_PROJECT_SCAFFOLDING.md`](file:///c:/Users/Salivs/Data/laragon/www/sigapp-vue/docs/VUE_PROJECT_SCAFFOLDING.md).

---

## 1. Rangkuman Progres Global

* **Total Modul:** 20 *(16 modul awal di ledger + `#17 Home`, `#18 Permohonan`, `#19 Copilot`, & `#20 Pajak` dari `ModuleCatalog.php`)*
* **Status (Update `2026-11-29` @ `93007a4`):** `9 COMPLETED` (Bersih) | `9 COMPLETED (Catatan Minor)` (Struktur Modular `REFACTORED`, ada catatan audit layering/shim/docs) | `2 INCOMPLETE / MAPPED` (`Copilot` `MAPPED 90%`, `Home` `MAPPED 40%`)
* **Rata-rata Skor Kesiapan (`php spark module:status`):** `96.5%` (`18 REFACTORED` dari `20` modul)
* **Strategi:** Migrasi modular bertahap (1 modul per sesi *fresh chat*) dengan jaminan **Zero-Downtime**.
* **Laporan Audit Terakhir:** `2026-11-22` — [`docs/2026-11-22-audit-verifikasi-migrasi-modular.md`](2026-11-22-audit-verifikasi-migrasi-modular.md) *(dilanjutkan update modul & fitur s/d `2026-11-27`)*

---

## 2. Papan Status Modul (Urutan Eksekusi yang Direkomendasikan)

Urutan di bawah ini disusun dari **Modul Daun (Leaf/Paling Terisolasi)** menuju **Modul Inti (Core/Tinggi Keterikatan)** untuk meminimalisasi risiko breaking changes.

> *Catatan Konsolidasi & Prioritas Akselerasi Wave 0 (Vue/Mobile):*
> - **Prioritas Wave 0 Vue/Capacitor:** Modul **#7 `Auth`** dan **#8 `Notifikasi`** diprioritaskan untuk dikerjakan lebih dulu sebagai fondasi infrastruktur **Wave 0** (Bearer Token `DeviceSessionService`, endpoint `/api/auth/me`, dan Push Notification FCM/WebPush) sebelum memulai pembangunan aplikasi di repo Vue. Lihat checklist lengkapnya di [`sigapp-vue/docs/VUE_MIGRATION_PROGRESS.md`](file:///c:/Users/Salivs/Data/laragon/www/sigapp-vue/docs/VUE_MIGRATION_PROGRESS.md).
> - Fitur Pencairan Jaminan (Retensi Perbankan) telah dikonsolidasikan langsung ke dalam sub-domain Pencairan Bank / Akad pada modul **Keuangan** sebagai bagian utuh dari Cash-In.
> - Fitur Master Sales External dan Pengelolaan/Pencairan Fee Sales dikonsolidasikan di bawah modul **SalesExternal**.

| No | Modul | Kategori | Tingkat Kesulitan | Status | Sesi / Commit Hash | Terakhir Diverifikasi | Keterangan / Temuan Audit |
|---|---|---|---|---|---|---|---|
| 1 | **BPB** | Leaf Module | Rendah (Sudah modern Web/Api) | `COMPLETED` | Session Refactor (100% Score) | 2026-11-22 | ✅ Bersih — migrasi modular terverifikasi (Score 100%, 0 temuan) |
| 2 | **TiketMasalah** | Leaf Module | Rendah (Sudah modular Web/Api) | `COMPLETED` | `80a0180` (100% Score) | 2026-11-22 | ✅ Bersih — migrasi modular terverifikasi (Score 100%, 0 temuan; Api\TiketMasalahController extends BaseApiController & 7 query service dipindah ke TiketMasalahRepository) |
| 3 | **MGM** | Leaf Module | Rendah (Sudah modular Web/Api) | `COMPLETED` | Layer Fix (100% Score) | 2026-11-22 | ✅ Bersih — migrasi modular terverifikasi (Score 100%, 0 temuan; query mkdt/konsumen dipindah ke ReferralRepository, write kode_referal delegasi ke MKDT\KonsumenService::upsert(); pengecualian resmi PublicReferralController extends ResourceController non-CSRF terverifikasi) |
| 4 | **SalesExternal** | Intermediate (Master Sales & Fee Sales) | Sedang (Modular Web/Api & Services) | `COMPLETED` | `e238e4a` (100% Score) | 2026-11-22 | ✅ Bersih — migrasi modular terverifikasi (Score 100%, 0 temuan; FeeSalesSettingController extends BaseApiController, Web\SalesExternalController delegasi ke Service, seluruh query & mutasi asing dipindah ke Repository + kontrak Settings\MenuAccessService & MKDT\MkdtPricingService) |
| 5 | **Legal** | Intermediate | Sedang | `COMPLETED` | `2b19370` (`100% Score`, `16` rute) | 2026-11-25 | ✅ Bersih — `Database::connect()` di `Api\Legal\LegalController::meta()` telah dipindahkan ke `LegalRepository`, `MODULE.md` disinkronkan (`100/100`), serta endpoint `/api/legal/*` (`RAW_JSON_READY` + pagination SPA + upload PDF/gambar) & `LEFT JOIN tipe` terverifikasi Zero-Downtime |
| 6 | **AuditTrail** | Intermediate | Rendah | `COMPLETED` | `af95026` (`100% Score`, `4` rute) | 2026-11-22 | ✅ Bersih — migrasi modular terverifikasi (Score 100%, 0 temuan; `HistoryService` mencakup label modul baru `copilot` & `target_siteplan`) |
| 7 | **Auth** | Infrastructure | Sedang | `COMPLETED` | `8b230e00` (`100% Score`, `13` rute) | 2026-11-27 | ✅ Bersih — migrasi modular terverifikasi (`Score 100%`, `0` temuan): `AuthUserRepository` + `Auth\DeviceSessionRepository`, 4 service `Services\Auth\*`, 5 controller `Web\Auth\*` & `Api\Auth\*` (`AuthDeviceController` & `AdminAuthDeviceController` `extends BaseApiController`), 9 Zero-Downtime Shims, Unified Web SSO + logout sync (`sigapp_spa_token` ↔ `sigapp_device`), Opsi 2a Device Binding Web SPA, & `33` PHPUnit Auth + `3` migration tests `PASS` |
| 8 | **Notifikasi** | Infrastructure | Sedang | `COMPLETED (Catatan Minor)` | `e156bb6` (`100% Score`, `26` rute) | 2026-11-27 | ⚠️ [Score 100%] Controllers, shims, & 26 rute bersih. Update `2026-11-24`–`2026-11-27`: upgrade Taksonomi 2-Dimensi (`NotificationTaxonomy::resolve()`), filter `intent`/`category`, dual-provider `web_push`/`fcm`, +8 event baru (termasuk `target_kerja_assign` & `target_kerja_komentar`), serta side modal `#list-notif`. *(Audit CI4 `2026-11-22`: 7 dari 8 Service masih query/mutasi `$this->db->table()` langsung)* |
| 9 | **Proyek** | Core Master Data | Sedang | `COMPLETED (Catatan Minor)` | `2b19370` (`100% Score`, `21` rute) | 2026-11-23 | ⚠️ [Score 100%] `ProyekService::edit()` mendukung `'logo'` dengan fallback `'logon'` untuk kompatibilitas Vue & legacy. *(Audit CI4 `2026-11-22`: JalanService query db_connect()->table() langsung; TipeService::remove() pakai new KavlingModel(); 5 shim fat_legacy + 3 rute legacy; Web controllers dual-mode wantsJson() setJSON())* |
| 10 | **Produksi** | Core Construction | Sedang - Tinggi | `COMPLETED (Catatan Minor)` | `2b19370` (`100% Score`, `64` rute) | 2026-11-23 | ⚠️ [Score 100%] Update `2026-11-23`: guard RBAC `[1, 7]` pada `/api/produksi/hapus_foto` + trash foto, unlock edit tanggal pembangunan di Siteplan (`/api/produksi/meta`), serta `getSLFPDF()` `renderBinary()` + `ResponseInterface` (CORS-safe). *(Audit CI4 `2026-11-22`: akses repo/model langsung di beberapa Web/Api controller, render view PDF di getSLFPDF, & `Database::connect()->getFieldNames()` di ProduksiFileService::__construct)* |
| 11 | **UserManagement** | Core Master Data | Sedang | `COMPLETED (Catatan Minor)` | `ad0c900` (`100% Score`, `37` rute) | 2026-11-22 | ⚠️ [Score 100%] 1 repo non-modular app/Repositories/DivisiRepository.php (unused); 2 shim fat_legacy (Pengguna.php L77-87 & Karyawan.php L72-82 panggil PenggunaRepository langsung); PenggunaService & KaryawanService getDatatable() kembalikan HTML tanpa ?format=raw |
| 12 | **Settings** | Core System | Sedang | `COMPLETED (Catatan Minor)` | `e2d2c44` (`100% Score`, `43` rute) | 2026-11-27 | ⚠️ [Score 100%] Update `2026-11-24`–`2026-11-27`: `SiteplanMenuService` menambah group `5 => 'Legal'` & `10 => 'Pajak'`, serta migrasi `SplitKeuanganMenuCashInOut` (`793c8c00`) memisahkan parent menu `Keuangan` menjadi `Keuangan Cash In` & `Keuangan Cash Out`. *(Audit CI4 `2026-11-22`: MenuAccessService & SiteplanMenuService masih query/mutasi `$this->db->table()` langsung; Api\Settings\MenuSettingController panggil MenuRepository langsung; tabel `siteplan_menu_*` belum tercatat di MODULE.md)* |
| 13 | **Siteplan** | Core Spasial UI | Tinggi (Multi-dept JS) | `COMPLETED (Catatan Minor)` | `de57d2d7` (`100% Score`, `63` rute, `10` owner tables) | 2026-11-27 | ⚠️ [Score 100%] Update `2026-11-25`–`2026-11-27`: direct handlers `open_<dept>()` (hapus `isi_data()`), kavling `id_tipe` opsional + `tipe_manual` & `untyped-overlay.js`, Cashout V2 Siteplan (`SiteplanDetailService` + `#modal-cashout-keu`), rename `"Target"` → `"Target Penjualan"`, fitur baru **`Target Kerja`** (6 endpoint `/api/target-kerja/*`, 4 tabel `target_kerja*`, warna urgensi `config_shape`, multi-overlay maks 3, & deep-link), serta redesign mobile bottom nav 5 tombol (`8f4d4865`). *(Audit CI4 `2026-11-22`: SiteplanService::resolvePrimaryRoleId() & TargetSiteplanService query `$this->db->table()` langsung)* |
| 14 | **Transaksi** | Core Domain | Tinggi | `COMPLETED (Catatan Minor)` | `394e56e` (`100% Score`, `61` rute) | 2026-11-26 | ⚠️ [Score 100%] Update `2026-11-23`–`2026-11-25`: `pa_tanggal_cair_last` pada `KavlingRepository::addPencairanAkadSelect()` serta kompatibilitas kavling `id_tipe = NULL` + `kavling.tipe_manual` (`LEFT JOIN tipe` & reset `tipe_manual = null` saat apply ubah tipe). *(Audit CI4 `2026-11-22`: Api\Transaksi\KavlingController & KavlingRequestController::kavlingList() panggil KavlingRepository langsung tanpa Service; TransaksiService query/mutasi `$db->table()` langsung)* |
| 15 | **MKDT** | Core Domain | Sangat Tinggi (Fat Controller) | `COMPLETED (Catatan Minor)` | `448ed7d` (`100% Score`, `30` rute) | 2026-11-26 | ⚠️ [Score 100%] Update `2026-11-24`–`2026-11-26`: aturan filter status & compact UI `/list-kavling`, `LEFT JOIN tipe`, serta null-guard `KonsumenService::{getKonsumenTransaksi,getByIDKavling}` untuk kavling tanpa konsumen. *(Audit CI4 `2026-11-22`: MkdtFinancialBreakdownService & MkdtFinancialReconciliationService query/mutasi `$db->table()`/SQL langsung; mutasi tabel asing; shim fat_legacy Mkdt.php Opsi A & 5 rute legacy `/promo/*`)* |
| 16 | **Keuangan** | Core Financial | Sangat Tinggi (Terbesar + Pencairan Akad/Jaminan) | `COMPLETED (Catatan Minor)` | `2767220` (`100% Score`, `201` rute, `31` owner tables) | 2026-11-29 | ⚠️ [Score 100%] Update `2026-11-26`–`2026-11-29`: sub-domain Pajak telah dipisahkan ke modul `#20 Pajak`; **Cashout V2** (`/api/keuangan/cashout-v2/*`), **COA Proyek** (`/api/keuangan/coa/*`), **Sumber Pembayaran** (`ProduksiSourceAdapter` & `SubkonSourceAdapter`), **Laporan Cashout** paginasi, revamp **Cashout Subkon** (6 endpoint Full JSON baru + `close`/`replace-subkon`). |
| 17 | **Home** | Core Dashboard | Sedang | `INCOMPLETE` | `84f8fcb` (`40% Score`, `12` rute) | 2026-11-24 | ❌ [Score 40%] Update `2026-11-24`: integrasi display scale CSS di `dashboard.css`; struktur backend masih MAPPED & 2 file flat (`Home.php` 623 baris, `DashboardService.php` 576 baris) tanpa Repository dengan query langsung + campur `view()`/`setJSON()` |
| 18 | **Permohonan** | Cross-Module Hub *(Pusat Permohonan & Approval)* | Sedang | `COMPLETED` | `daa88f2` (`100% Score`, `4` rute) | 2026-11-25 | ✅ Bersih — modul baru (`2026-11-24`–`2026-11-25`, Score 100%, 0 temuan): *aggregation & response hub* read-only lintas 7 modul (`BPB`, `Fee Sales`, `Request Kavling`, `Tagihan Direksi`, `Cashout Subkon`, `MGM`, `Tiket Masalah`) via `GET /permohonan` & `GET /api/permohonan/{meta,summary,list}` (`RAW_JSON_READY`), dengan 7 modal respon langsung yang mendelegasikan mutasi ke API modul sumber; [`MODULE.md`](modules/Permohonan/MODULE.md) |
| 19 | **Copilot** | Cross-Module AI *(AI Copilot NARA)* | Sedang - Tinggi | `INCOMPLETE` (`MAPPED`) | `ed11217` (`90% Score`, `14` rute, `4` owner tables) | 2026-11-25 | ⚠️ [Score 90% — `0` controller layer violations] Modul baru (`2026-11-24`–`2026-11-25`): AI Copilot internal read-only lintas channel (Web `/copilot` & Bot Telegram) berbasis Gemini & OpenAI-Compatible dengan tool calling, Memory Agent `copilot_memories`, persona `NARA`, & `PiiGuard`. Status `MAPPED 90%` di `ModuleScanner` hanya karena `Api\Public\CopilotTelegramController` berada di sub-namespace `Api\Public` sesuai konvensi webhook publik; [`MODULE.md`](modules/Copilot/MODULE.md) |
| 20 | **Pajak** | Core Financial Sub-Domain | Sedang (Pemisahan dari Keuangan) | `COMPLETED` | `93007a4` (`100% Score`, `16` rute, `3` owner tables) | 2026-11-29 | ✅ Bersih — Pemisahan Modul Pajak dari Keuangan menjadi modul mandiri ke-20 (`Pajak`), promosi menu `id=64` ke top-level `/pajak` (role 1,3,10), kelas kanonik Web/Api Controllers, Service, Repository, 7 Zero-Downtime Shims, view/CSS/JS mandiri, serta integrasi `PajakSourceAdapter` & CashOut V2; [`MODULE.md`](modules/Pajak/MODULE.md) |

---

## 3. Protokol Memulai di Fresh Chat (Untuk Agen AI)

Ketika memulai sesi percakapan baru untuk merefaktor satu modul:

1. **Langkah 1 (Baca Konteks Awal):**
   * Baca file ini: `docs/MIGRATION_PROGRESS.md` untuk konfirmasi status antrean.
   * Baca dokumen spesifik modul: `docs/modules/<NamaModul>/MODULE.md`.
   * Baca aturan migrasi: `.agents/rules/sigapp-modular-migration.md`.
2. **Langkah 2 (Fokus Wilayah):**
   * Agen **HANYA** diizinkan memodifikasi file yang terdaftar di `File Inventory` milik modul tersebut.
   * Dilarang mengubah file modul lain tanpa izin eksplisit.
   * **Aturan Shared Views/Modals & Routes:**
     * File rute global `app/Config/Routes.php` **boleh dimodifikasi** untuk mendaftarkan rute eksplisit modul target (dengan tetap mempertahankan rute lama sebagai shim/fallback).
     * Untuk folder view bersama (`app/Views/master/`, `app/Views/siteplan/partials/`, `app/Views/setting/`), agen hanya boleh mengubah partial/view yang spesifik milik modul target tanpa merusak partial departemen lain.
3. **Langkah 3 (Selesaikan & Verifikasi):**
   * Pisahkan controller ke `Web/<Modul>/` & `Api/<Modul>/`, serta pindahkan Service ke `Services/<Modul>/` dan Repository ke `Repositories/<Modul>/`.
   * Pastikan endpoint dan class lama tetap hidup sebagai fallback (*Zero-Downtime Shims*) dan terdaftar di `ModuleCatalog.php`.
   * Uji antarmuka modul menggunakan Playwright.
   * Jalankan `php spark module:sync <NamaModul>` untuk memperbarui `MODULE.md`.
   * Update status modul di tabel di atas menjadi `COMPLETED` beserta commit hash dan skor kesiapan.
