# 2026-11-25 — Log Progres & Debugging: Sistem Memory Agent AI Copilot (`copilot_memories`) & Pembatasan Hak Akses

- **Tanggal Mulai:** 2026-11-25
- **Modul Terkait:** `Copilot` (lintas-baca: `Proyek`, `Settings`, `AuditTrail`)
- **Mode Tugas:** `FEATURE`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen & Sinkronisasi Docs`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. **Batas Tegas Memory vs Tool:** Data operasional real-time (cicilan jatuh tempo, jumlah booking, konversi akad) tetap diambil via Tool dan tidak disimpan ke tabel memory.
2. **4 Scope & Pembatasan Hak Akses:**
   - `global`: dikelola Admin (group 1), dapat di-recall semua user yang memiliki akses menu `copilot`.
   - `group`: dikelola Admin, hanya di-recall user pada `target_group_id` terkait (Admin selalu lolos).
   - `project`: dikelola Admin, hanya di-recall user yang memiliki akses `id_proyek` di `CopilotAuthorizer::getAccessibleProjects()`.
   - `user`: diisolasi ketat per `owner_user_id` — hanya pemiliknya yang dapat melihat/mengelola/recall (Admin tidak melihat isi preferensi pribadi user lain).
3. **Extensibility (`required_tool`):** Kolom opsional `required_tool` memastikan memory bertema sensitif otomatis mengikuti izin `CopilotAuthorizer::canUseTool()` sehingga mudah dikembangkan saat modul/tool baru ditambahkan.
4. **Tool `save_user_memory` & Summarization:** User dapat menyimpan preferensi pribadi (`scope = 'user'`, kuota maksimal 30 aktif per user) lewat tool chat atau UI. Ringkasan percakapan lama dijalankan periodik lewat CLI `php spark copilot:summarize` agar chat tetap cepat.
5. **Proteksi PII & Budget Recall:** Semua teks melewati `PiiGuard::redactText()`, dibatasi maks 500 karakter/item, maks 8 item (2.500 karakter) per recall, dan diisolasi di system prompt sebagai data referensi.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Migrasi `copilot_memories`, `Config\Copilot`, `MemoryRepository`, perluasan `CopilotAuthorizer`, `MemoryService` + unit test otorisasi | Orchestrator + `sigapp-engineer` | `DONE` | Migrasi Batch 53 OK, `php -l` bersih, 28/28 unit test (616 assertions) PASS |
| **Fase B** | Integrasi `recallForPrompt` di `CopilotOrchestrator`, `SaveUserMemoryTool`, `MemoryController` + `Routes.php`, `CopilotSummarize`, `MemoryAndAccessTest` | `sigapp-engineer` | `DONE` | 3 file baru + 7 diubah, `php -l` bersih, `routes` OK, `copilot:summarize --dry-run` OK, 31/31 test (674 assertions) PASS |
| **Fase C** | UI panel/tab Memori Agent di `copilot/index.php`, `copilot.css`, `copilot.js` (`sigapp-ui-acuan`) | `sigapp-frontend` | `DONE` | 3 file frontend diperbarui, `php -l`, `node --check`, `git diff --check` bersih |
| **Fase D1** | QA Independen (`codegraph`, PHPUnit, Playwright E2E multi-role, `php spark routes`) | `sigapp-qa` | `DONE` | Sertifikat `PASS` (0 console error di Keuangan/MKDT/Legal, isolasi & PII lulus, 31/31 test PASS) |
| **Fase D2** | `module:sync Copilot`, update `docs/modules/Copilot/MODULE.md`, finalisasi work doc | `sigapp-docs` | `DONE` | Katalog & `MODULE.md` disinkronkan (`module:sync Copilot`), work doc difinalisasi (`COMPLETED`) |

---

## 3. Log Progres & Debugging

### [2026-11-25 15:36] Fase 1 — Plan Disetujui User (Orchestrator)
- **Temuan Awal:** `CopilotAuthorizer`, `PiiGuard`, `ToolRegistry`, `CopilotOrchestrator` (termasuk fitur NARA & formatter Web/Telegram yang sudah aktif di workspace) siap diperluas tanpa mengubah rute lama maupun memecah arsitektur modular Copilot.

### [2026-11-25 15:42] Fase A — Skema `copilot_memories`, `MemoryRepository`, `CopilotAuthorizer`, & `MemoryService` (`sigapp-engineer`)
- **Perubahan:** Memperbarui `app/Config/Copilot.php` (kebijakan memory) & `CopilotAuthorizer.php` (`isAdmin`, `canRecallMemory`, `canManageMemory`); membuat migrasi `2026-11-26-000001_CreateCopilotMemoriesTable.php`, `MemoryRepository.php`, `MemoryService.php`, dan `tests/unit/Copilot/MemoryAndAccessTest.php`.
- **Verifikasi:** `php -l` 0 error pada 6 file; `php spark migrate` & `migrate:status` Batch 53 applied; `vendor/bin/phpunit --no-coverage tests/unit/Copilot` PASS 28/28 (616 assertions).

### [2026-11-25 15:49] Fase B — Integrasi Orchestrator, `SaveUserMemoryTool`, `MemoryController`, & `CopilotSummarize` (`sigapp-engineer`)
- **Perubahan:** Membuat `SaveUserMemoryTool.php`, `MemoryController.php`, dan `CopilotSummarize.php`; memperbarui `Config/Copilot.php`, `ToolRegistry.php`, `CopilotOrchestrator.php`, `MemoryService.php`, `Routes.php`, `MemoryAndAccessTest.php`, dan `ToolsAndSecurityTest.php`.
- **Debugging / Temuan:** `MemoryService::getAdminReferenceOptions()` diselaraskan agar membaca daftar proyek lewat `CopilotAuthorizer::getAccessibleProjects()` sehingga konsisten dengan DI/unit test; `ToolsAndSecurityTest` diperbarui untuk mencakup `save_user_memory` di tool default.
- **Verifikasi:** `php -l` 0 error pada 10 file; `php spark routes` menampilkan 5 rute `/api/copilot/memories*`; `php spark copilot:summarize --dry-run` exit 0; `vendor/bin/phpunit --no-coverage tests/unit/Copilot` PASS 31/31 (674 assertions).

### [2026-11-25 15:54] Fase C — UI Panel & Tab Memori Agent (`sigapp-frontend`)
- **Perubahan:** Memperbarui `app/Views/copilot/index.php` (tab mobile `#copilot-tab-memory`, kartu `#copilot-memory-card`, filter `#copilot-memory-filter`, form kondisional `#copilot-memory-form`, list `#copilot-memory-list`), `public/assets/css/copilot.css` (scoped `.copilot-memory-*` + dark mode), dan `public/assets/js/copilot.js` (`TOOL_LABELS['save_user_memory']`, CRUD memori via `/api/copilot/memories*`, auto-refresh setelah tool call, anti-XSS DOM rendering).
- **Verifikasi:** `php -l app/Views/copilot/index.php` 0 error, `node --check public/assets/js/copilot.js` exit 0, `git diff --check` bersih.

### [2026-11-25 16:05] Fase D1 — QA Independen (`sigapp-qa`) → `PASS`
- **Verifikasi:** Codegraph 0 broken callers; `php spark routes` lengkap; `migrate:status` Batch 53 applied; `php spark copilot:summarize --dry-run` exit 0; `vendor/bin/phpunit --no-coverage tests/unit/Copilot` PASS 31/31 (674 assertions). Playwright E2E pada Keuangan (`nisalis`), MKDT (`citra`), dan Legal (`marlina`) mencatat **0 console errors**, CRUD memori `scope = 'user'` berjalan bersih, penolakan NIK `422` tampil ramah, isolasi lintas-user & non-Admin `403` terverifikasi, tab mobile 1 baris horizontal, dan data uji sudah dibersihkan kembali.
- **Catatan untuk `sigapp-docs`:** Daftarkan `MemoryRepository.php`, `MemoryService.php`, `SaveUserMemoryTool.php`, `MemoryController.php`, dan owner table `copilot_memories` ke `ModuleCatalog.php` sebelum `php spark module:sync Copilot`.

### [2026-11-25 16:08] Fase 4 / D2 — Sinkronisasi Dokumentasi & Katalog Modul (`sigapp-docs`) — `DONE`
- **Pembaruan Katalog & `module:sync`:** Mendaftarkan `Api/Copilot/MemoryController.php`, `Copilot/MemoryService.php`, `Copilot/Tools/SaveUserMemoryTool.php`, `Copilot/MemoryRepository.php`, owner table `copilot_memories`, dan shared table `auth_groups` ke `app/Libraries/ModuleManager/ModuleCatalog.php` (`php -l` 0 error), lalu menjalankan `php spark module:sync Copilot` (`[SYNCED] Copilot -> docs\modules\Copilot\MODULE.md`) dan `php spark module:sync Copilot --check-only` (`[OK]`).
- **Pembaruan `docs/modules/Copilot/MODULE.md`:** Memperbarui `## Purpose`, `## Out of scope`, `## Invariants`, `## Key Functions`, `## Notes` (migrasi `2026-11-26-000001_CreateCopilotMemoriesTable.php`, CLI `CopilotSummarize.php`, CSS 1203 baris, unit test `MemoryAndAccessTest.php` 906 baris / 31 test 674 assertions PASS, serta catatan `.gitignore` untuk `app/Config/Copilot.php`), dan menambahkan entri teratas `## Change Log` (`2026-11-25 [FEATURE]`). `## Deprecated & Legacy Shims` tetap eksplisit: tidak ada.
- **Ledger Global & Notifikasi:** `docs/MIGRATION_PROGRESS.md` dan `docs/modul-notifikasi.md` tidak diubah karena mode tugas adalah `FEATURE` dan tidak menambah/mengubah notifikasi.
- **Finalisasi Work Doc:** `Status Keseluruhan` diubah ke `COMPLETED`, seluruh fase bertanda `DONE`, dan `## 4. Ringkasan File Final` disinkronkan dengan `git status --short`.

---

## 4. Ringkasan File Final
Sinkron dengan `git status --short`:
- **Diubah (`M`):**
  - `app/Config/Routes.php` — 5 rute API `/api/copilot/memories*` (`GET`, `POST`, `PUT`, `POST /(:num)`, `DELETE`) dalam grup `api/copilot` berfilter `login`
  - `app/Libraries/ModuleManager/ModuleCatalog.php` — registrasi `MemoryController`, `MemoryService`, `SaveUserMemoryTool`, `MemoryRepository`, owner table `copilot_memories`, dan shared table `auth_groups` pada modul `Copilot`
  - `app/Services/Copilot/CopilotAuthorizer.php` — penambahan `isAdmin()`, `canRecallMemory()`, `canManageMemory()`
  - `app/Services/Copilot/CopilotOrchestrator.php` — integrasi auto-recall di `handleUserMessage()`, locked rule #7 + blok `[KONTEKS MEMORI — REFERENSI SAJA]` di `buildSystemPrompt()`, serta `data.memory` di `getMetaForUser()`
  - `app/Services/Copilot/ToolRegistry.php` — registrasi `SaveUserMemoryTool`
  - `app/Views/copilot/index.php` — tab mobile `#copilot-tab-memory`, kartu `#copilot-memory-card`, filter `#copilot-memory-filter`, form kondisional `#copilot-memory-form`, list `#copilot-memory-list`
  - `docs/modules/Copilot/MODULE.md` — sinkronisasi otomatis `module:sync Copilot` + kurasi kontrak, `Key Functions`, `Notes`, dan `Change Log`
  - `public/assets/css/copilot.css` — styling scoped `.copilot-memory-*` & dark mode
  - `public/assets/js/copilot.js` — `TOOL_LABELS['save_user_memory']`, CRUD `/api/copilot/memories*`, auto-refresh pasca-tool call, DOM rendering anti-XSS
  - `tests/unit/Copilot/ToolsAndSecurityTest.php` — penyesuaian daftar tool default mencakup `save_user_memory`
- **Baru (`??`):**
  - `app/Commands/CopilotSummarize.php` — Spark command `copilot:summarize [--user=<id>] [--min-messages=20] [--dry-run]`
  - `app/Controllers/Api/Copilot/MemoryController.php` — API CRUD `/api/copilot/memories*` (`index`, `create`, `update`, `delete`)
  - `app/Database/Migrations/2026-11-26-000001_CreateCopilotMemoriesTable.php` — skema tabel `copilot_memories`
  - `app/Repositories/Copilot/MemoryRepository.php` — akses query & normalisasi tabel `copilot_memories` serta `auth_groups`
  - `app/Services/Copilot/MemoryService.php` — recall scoring/budget, CRUD terotorisasi, kuota 30/user, validasi PII, audit trail
  - `app/Services/Copilot/Tools/SaveUserMemoryTool.php` — tool AI untuk menyimpan memori pribadi `scope = 'user'`
  - `docs/2026-11-25-copilot-memory-dan-rbac.md` — dokumen log progres & debugging pekerjaan ini
  - `tests/unit/Copilot/MemoryAndAccessTest.php` — unit test otorisasi, recall budget, kuota, PII, & API memori
- **Catatan File Ter-ignore Git (`.gitignore`):**
  - `app/Config/Copilot.php` turut dimodifikasi (`memoryMaxRecallItems = 8`, `memoryMaxRecallChars = 2500`, `memoryMaxPerUser = 30`, `memoryMaxContentLength = 500`, `memoryAllowedScopes`, `memoryAllowedCategories`, `'save_user_memory' => []`), namun tidak muncul di `git status --short` karena aturan `/app/Config/*` di `.gitignore` (perlu `git add -f app/Config/Copilot.php` bila ikut di-commit).
