# Templates & Standar Detail (dibaca HANYA saat dibutuhkan)

Dibaca oleh Master Orchestrator sesuai kebutuhan: bagian 1 saat menyusun Plan (tier FULL), bagian 2 saat menginisialisasi work doc (tier FULL), bagian 3 saat Fase 4 (`MODULE.md`).

---

## 1. Struktur Artefak Plan (`implementation_plan.md` / `bugfix_plan.md`) — Tier FULL

Metadata artefak: `ArtifactMetadata { UserFacing: true, RequestFeedback: true, Summary: "..." }`. Fase 3B internal yang masih dalam scope plan disetujui boleh `RequestFeedback: false`; set `true` bila kontrak publik/scope berubah.

Bagian bernomor agar mudah dikomentari:
1. **Header:** Modul, Mode (`FEATURE`/`BUGFIX`/`REFACTOR`/`UI_REPORT`), Tier, Departemen uji, path work doc `docs/YYYY-MM-DD-<slug>.md`.
2. **Tujuan & Masalah** (BUGFIX: gejala, reproduksi, root cause + nomor baris).
3. **Keputusan yang perlu review User** — blok `> [!IMPORTANT]`, daftar bernomor.
4. **Blast Radius** (ringkasan explorer: callers, Owner/Shared Tables).
5. **File Inventory** terpisah Backend vs Frontend (tautan `file:///`).
6. **Rencana Perubahan & Kontrak Publik** (routes, Full JSON `/api/*`, `cleanNumeric()`, transaksi DB, kepatuhan `sigapp-ui-acuan`).
7. **Fase Eksekusi** (`Fase A`…): Lingkup | Agen | Subset file | Exit criteria (`[Step] → verify: [check]`).
8. **Strategi QA & Docs:** skenario Playwright, departemen, perintah `php spark`, rencana `MODULE.md`.
9. **Checklist validasi plan:** `.agents/skills/sigapp-module-qa/references/plan-validation-checklist.md`.

Presentasi ke User: tautan artefak + 2–4 poin keputusan kunci. **Jangan** menyalin isi plan ke chat. Revisi komentar → edit artefak yang sama, minta konfirmasi ulang.

**Plan Mode read-only (hook menolak `write_file`):** jangan fallback ke teks chat. Panggil `exit_plan_mode` dengan satu instruksi: HANYA tulis/perbarui artefak plan, kirim tautan + 2–4 poin review, lalu BERHENTI. Jangan mengedit kode, menyentuh `docs/`, atau memanggil engineer/frontend pada turn itu.

---

## 2. Template Work Doc (`docs/YYYY-MM-DD-<slug>.md`) — Tier FULL

Penamaan: tanggal lokal mulai + slug kebab-case (`a-z0-9-`). Pekerjaan lanjutan lintas hari memakai file yang sama. Jangan buat file di `docs/` sebelum Plan disetujui.

```markdown
# YYYY-MM-DD — Log Progres & Debugging: [Nama Pekerjaan]

- **Tanggal Mulai:** YYYY-MM-DD
- **Base Commit:** `<short-hash>` *(diisi dari `git rev-parse --short HEAD` saat inisialisasi)*
- **Modul Terkait:** `[NamaModul]`
- **Mode Tugas:** `[FEATURE | BUGFIX | REFACTOR | UI_REPORT]`
- **Status Keseluruhan:** `IN_PROGRESS`

## 1. Tujuan & Keputusan yang Disetujui User
1. [keputusan / batasan / asumsi dari Plan]

## 2. Pelacak Progres per Fase
| Fase | Lingkup | Agen | Status | Catatan |
|---|---|---|---|---|
| **Fase A** | [..] | [..] | `TODO / IN_PROGRESS / DONE` | [..] |
| **Fase D** | QA (`D1`) & Docs (`D2`) | `sigapp-qa` + `sigapp-docs` | `TODO` | - |

## 3. Log Progres & Debugging
### [YYYY-MM-DD HH:mm] Fase A — [Judul] (`[Agen]`)
- **File:** [daftar ringkas]
- **Temuan/Debug:** [hanya jika ada, termasuk RCA singkat]
- **Verifikasi:** [hasil `php -l`, tes, dll] | **Commit:** `<short-hash>`

## 4. Ringkasan File Final
- *(diisi `sigapp-docs` di Fase 4, sinkron dengan `git diff --name-only <Base Commit>..HEAD` + `git status --short`)*
```

Aturan isi log per fase: **2–4 baris**. Jangan menyalin output agen; cukup file, temuan, dan hasil verifikasi.

---

## 3. Standar `docs/modules/<Modul>/MODULE.md` (ditulis `sigapp-docs` atau Orchestrator pada tier LITE)

1. **Status Modul & Tabel DB:** status (`REFACTORED`/`MAPPED`), Readiness Score, sync terakhir, Owner Tables, Shared Tables.
2. **Contracts:** (A) Public HTTP Endpoints/Routes (method, URI, handler, status); (B) Public PHP Services + Cross-Module Callers.
3. **File Inventory** per layer: Controllers (Web/Api/Legacy + method publik), Services, Repositories, Models, Views & asset CSS/JS.
4. **Key Functions & Core Business Logic:** method krusial (aturan bisnis, `cleanNumeric()`, mutasi status, transaksi DB).
5. **Deprecated & Legacy Shims:** fungsi/route/shim lama + penggantinya.
6. **Change Log:** `[YYYY-MM-DD] [MODE]` + ringkasan perubahan.

`php spark module:sync <Modul>` wajib bila ada file/route ditambah, dihapus, atau dipindah. Untuk perubahan isi saja, cukup tambah entri Change Log (dan Key Functions bila relevan).

---

## 4. Format Laporan Akhir

**LITE (≤10 baris):** hasil, file diubah, verifikasi QA (PASS + skenario), entri `MODULE.md`, commit hash.

**FULL:**
```markdown
**[Judul Tugas]** — `[Modul]` | `[MODE]` | SUKSES
- Fase: A DONE, B DONE, ... (sesuaikan)
- File Backend / Frontend: [daftar ringkas]
- QA: PASS — [skenario, departemen, console error 0, callers bersih, spark routes/status jika relevan]
- Bug diperbaiki di Fase 3B: [ringkas / tidak ada]
- Docs: work doc `docs/...md` COMPLETED; `MODULE.md` diperbarui; [MIGRATION_PROGRESS / modul-notifikasi: diperbarui / N/A]
- Commits: [daftar short hash checkpoint per fase & docs]
```
