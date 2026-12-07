# 2026-11-25 — Log Progres & Debugging: Soul & Behaviour Agent ("NARA") + Perbaikan Rendering Web & Telegram

- **Tanggal Mulai:** 2026-11-25
- **Modul Terkait:** `Copilot`
- **Mode Tugas:** `FEATURE` + `BUGFIX`
- **Status Keseluruhan:** `COMPLETED` (`DONE — Lulus QA Independen & Sinkronisasi Docs`)

---

## 1. Tujuan & Keputusan yang Disetujui User
1. **Setting Soul & Behaviour Dinamis (`NARA`):** Menambahkan `agent_name` (default `"NARA"`) dan `agent_soul` (default gaya bahasa santai, hangat, ramah, tidak kaku) ke `copilot_settings` sehingga Admin dapat mengubahnya langsung dari Tab Copilot tanpa edit kode. Aturan keamanan inti (anti-PII, tool-only facts, RBAC, anti-prompt-injection) tetap terkunci di backend.
2. **Perbaikan Rendering Web Chat (`copilot.js` / `copilot.css`):** Memperluas parser DOM aman anti-XSS agar mendukung tabel Markdown (`| ... |`), heading (`#`), `*italic*`/`_italic_`, blockquote (`>`), dan fenced code block (```` ``` ````).
3. **Perbaikan Rendering Telegram (`TelegramService` & `TelegramMarkdownFormatter`):** Menambahkan channel-aware prompt di `CopilotOrchestrator` (melarang tabel pipa di Telegram) serta konverter Markdown + tabel pipa ke `parse_mode: 'HTML'` (`<b>`, `<i>`, `<code>`, `<pre>`) dengan chunking aman dan fallback otomatis ke plain text bila Telegram menolak parse HTML.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Backend: `Config/Copilot`, `SettingRepository`, `CopilotOrchestrator` (soul + channel-aware prompt), `SettingController`, `TelegramMarkdownFormatter` + `TelegramService` (`parse_mode: HTML` + fallback), & unit tests | Orchestrator + `sigapp-engineer` | `DONE` | 9 file PHP dibuat/diubah, `php -l` 0 error, 25/25 unit test (547 assertions) PASS |
| **Fase B** | Frontend: parser tabel & Markdown aman di `copilot.js` + styling `copilot.css` + form Admin `Nama Agent` & `Soul/Behaviour` di `copilot/index.php` | `sigapp-frontend` | `DONE` | 3 file frontend diperbarui, `php -l`, `node --check`, `git diff --check` bersih |
| **Fase C1** | QA Independen: codegraph, PHPUnit, Playwright E2E Web Chat (verifikasi rendering tabel, formatting, nama agent `NARA`, 0 console error) | `sigapp-qa` | `DONE` | `PASS` (25/25 unit test, Playwright Keuangan & MKDT 0 console error, tabel/XSS/mobile OK) |
| **Fase C2** | `php spark module:sync Copilot`, update `docs/modules/Copilot/MODULE.md`, finalisasi work doc | `sigapp-docs` | `DONE` | Katalog & `MODULE.md` disinkronkan (`module:sync`), work doc difinalisasi (`COMPLETED`) |

---

## 3. Log Progres & Debugging

### [2026-11-25 13:36] Fase 1 — Analisis & Plan Disetujui (Orchestrator)
- **Temuan:** `CopilotOrchestrator::buildSystemPrompt()` masih hardcoded tanpa soul yang dapat diedit; `renderSafeFormattedText()` di `public/assets/js/copilot.js` belum mendukung Markdown table/heading/italic/blockquote; `TelegramService::sendMessage()` mengirim plain text tanpa `parse_mode`.
- **Keputusan User:** Plan di `implementation_plan.md` disetujui untuk dieksekusi bertahap (Fase A → Fase B → Fase C1 → Fase C2).

### [2026-11-25 13:42] Fase A — Soul/Behaviour NARA & Telegram HTML/Table Formatter (`sigapp-engineer`)
- **Perubahan:** Menambah `$defaultAgentName = 'NARA'` & `$defaultAgentSoul` di `Config\Copilot`; memperluas `SettingRepository::ALLOWED_KEYS` (`agent_name`, `agent_soul`); memperbarui `CopilotOrchestrator` (persona dinamis, aturan format `web` vs `telegram`, `meta.agent_config` tanpa membocorkan `agent_soul` ke non-Admin) & `SettingController::update()`; membuat `TelegramMarkdownFormatter` & memperbarui `TelegramService` (`parse_mode: 'HTML'`, konversi tabel pipa ke list, chunking aman, fallback plain text pada HTTP 400); serta menambah/memperbarui unit tests (`TelegramMarkdownFormatterTest`, `OrchestratorAndApiTest`, `TelegramIntegrationTest`).
- **Verifikasi:** `php -l` 0 error pada 9 file; `vendor\bin\phpunit --no-coverage tests\unit\Copilot` PASS `25/25` (547 assertions).

### [2026-11-25 13:47] Fase B — Parser Tabel Web & Form Soul Admin (`sigapp-frontend`)
- **Perubahan:** Memperbarui `app/Views/copilot/index.php` (identitas dinamis `NARA`, seksi form Admin `Nama Agent` & `Soul & Gaya Bahasa`), `public/assets/css/copilot.css` (styling `.copilot-msg-table-wrap`, `.copilot-msg-table`, heading, blockquote, code block, soul textarea di bawah `.copilot-page`), dan `public/assets/js/copilot.js` (parser DOM anti-XSS untuk tabel Markdown dengan alignment, heading, blockquote, fenced code, `*italic*`/`_italic_` aman snake_case, serta binding form soul Admin).
- **Verifikasi:** `php -l app/Views/copilot/index.php` bersih, `node --check public/assets/js/copilot.js` exit 0, `git diff --check` bersih, 0 `innerHTML`, smoke test DOM parser lulus.

### [2026-11-25 13:52] Fase C1 — QA Independen (`sigapp-qa`) → `PASS`
- **Verifikasi:** Codegraph 0 broken callers; `php -l` 10 file PHP & `node --check` bersih; `vendor\bin\phpunit --no-coverage tests\unit\Copilot` PASS `25/25` (547 assertions); Playwright E2E (`nisalis` Keuangan & `citra` MKDT) lulus dengan **0 console errors** — `NARA` tampil di UI, `agent_soul` tidak bocor ke non-Admin, tabel Markdown `<table>` + heading + blockquote + italic + snake_case `get_booking_per_bulan` + XSS `<img ...>` aman ter-render tanpa overflow pada `1280x800` & `375x812`, dan `php spark module:deadcode Copilot` bersih.

### [2026-11-25 13:54] Fase 4 / C2 — Sinkronisasi Dokumentasi & Katalog Modul (`sigapp-docs`) — `DONE`
- **Perubahan:** Mendaftarkan `Copilot/TelegramMarkdownFormatter.php` ke `app/Libraries/ModuleManager/ModuleCatalog.php` (array `services` modul `Copilot`), menjalankan `php spark module:sync Copilot`, serta memperbarui `docs/modules/Copilot/MODULE.md` (kontrak `GET /api/copilot/meta` & `GET/POST /api/copilot/settings`, inventori `TelegramMarkdownFormatter`, `Key Functions`, `Notes`, & entri `Change Log` `2026-11-25`).
- **Ledger Lain:** `docs/MIGRATION_PROGRESS.md` & `docs/modul-notifikasi.md` tidak diubah karena mode tugas adalah `FEATURE + BUGFIX` dan tidak menyentuh modul notifikasi.

---

## 4. Ringkasan File Final

### File Lingkup Tugas Copilot (sesuai `git status --short`)
- `M  app/Controllers/Api/Copilot/SettingController.php`
- `M  app/Libraries/ModuleManager/ModuleCatalog.php`
- `M  app/Repositories/Copilot/SettingRepository.php`
- `M  app/Services/Copilot/CopilotOrchestrator.php`
- `M  app/Services/Copilot/TelegramService.php`
- `?? app/Services/Copilot/TelegramMarkdownFormatter.php`
- `M  app/Views/copilot/index.php`
- `M  public/assets/css/copilot.css`
- `M  public/assets/js/copilot.js`
- `M  tests/unit/Copilot/OrchestratorAndApiTest.php`
- `M  tests/unit/Copilot/TelegramIntegrationTest.php`
- `?? tests/unit/Copilot/TelegramMarkdownFormatterTest.php`
- `M  docs/modules/Copilot/MODULE.md`
- `?? docs/2026-11-25-copilot-soul-dan-format-rendering.md`
- `?? writable/modules/deadcode_Copilot.json` *(artefak audit `php spark module:deadcode Copilot` pada Fase C1)*

### Catatan File Terkait & Isolasi Workspace
- `app/Config/Copilot.php` turut dimodifikasi pada Fase A (`$defaultAgentName = 'NARA'` & `$defaultAgentSoul`), namun tidak muncul pada `git status --short` karena aturan `.gitignore` (`/app/Config/*`).
- Pada working tree saat ini juga terdapat file perubahan tugas terpisah modul Siteplan (`app/Services/Settings/SiteplanMenuService.php`, `app/Database/Migrations/2026-11-25-000004_UpdateSiteplanMenuDirectOpenHandlers.php`, `public/assets/js/siteplan/*.js`, `public/assets/js/tagihan-bayar-modal.js`, `docs/2026-11-25-refactor-siteplan-menu-open-functions.md`) yang bukan bagian dari pekerjaan ini dan tidak disentuh.
