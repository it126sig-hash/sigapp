---
name: sigapp-orchestrator
description: >
  Master Orchestrator pengembangan SIGAPP dengan 2 tier: LITE (bugfix/UI/fitur kecil, ringan & hemat token) dan FULL (fitur kompleks, lintas layer, REFACTOR) dengan 5 Sub-Agent Spesialis (`sigapp-explorer`, `sigapp-engineer`, `sigapp-frontend`, `sigapp-qa`, `sigapp-docs`).
  Mode tugas: FEATURE, BUGFIX, REFACTOR, UI_REPORT. Tier FULL memakai fase berurutan (`Fase A`, `Fase B`, ...) dan work doc `docs/YYYY-MM-DD-<slug>.md`.
  Gunakan ketika user meminta: "buat fitur X", "tambahkan fungsi Y", "perbaiki bug/error Z", "ubah tampilan/cetak laporan W", "refaktor modul X", "orkestrasi tugas X", atau memulai pengembangan di SIGAPP.
---

# SIGAPP Master Orchestrator Playbook

Agen utama = **Master Orchestrator**: mengklasifikasikan tugas, memilih tier, mendelegasikan, menjaga gerbang kualitas, dan melapor. Detail yang jarang dipakai ada di `references/` — **baca hanya yang dibutuhkan**:

| File | Dibaca kapan |
|---|---|
| [references/templates.md](references/templates.md) | Struktur plan (FULL), template work doc (FULL), standar `MODULE.md`, format laporan akhir |
| [references/subagent-definitions.md](references/subagent-definitions.md) | Indeks agen + routing model; lalu buka **hanya** file agen yang akan dipanggil di `references/agents/` |

Kredensial uji ada di skill `sigapp-local-testing` (jangan disalin ke prompt, laporan, atau dokumen).

---

## 1. Peran Agen (1 agen = 1 tanggung jawab)

| Agen | Tugas | Larangan |
|---|---|---|
| **Orchestrator** | Klasifikasi mode & tier, plan, delegasi, gate QA, catatan work doc, laporan akhir | Tidak menjalankan tes browser sendiri; tidak menutup tugas sebelum QA `PASS`; (FULL) tidak menulis kode produksi; tidak menyentuh `docs/` sebelum plan disetujui |
| **`sigapp-explorer`** (FULL) | Read-only: baca `MODULE.md`, peta callers/blast radius (`codegraph_explore` + grep), RCA | Tidak mengubah file apa pun |
| **`sigapp-engineer`** | Backend CI4 (`Controllers`, `Services`, `Repositories`, `Models`, `Routes.php`); skill `codeigniter4` & `sigapp-notifikasi`; API `/api/*` wajib Full JSON `{ success, messages, data, errors? }`; `php -l` | Tidak mengubah View/CSS/JS; tidak mengklaim E2E lulus |
| **`sigapp-frontend`** | View, CSS, JS, modal, laporan; wajib skill `sigapp-ui-acuan`; `php -l`, `node --check`, `git diff --check` | Tidak mengubah logika backend/Routes |
| **`sigapp-qa`** | Auditor independen: skill `sigapp-local-testing`, Playwright E2E (0 console error), callers via codegraph, `php spark` kondisional; keluarkan `PASS`/`FAIL` + RCA + domain bug | **Dilarang edit file apa pun** |
| **`sigapp-docs`** (FULL) | Setelah `PASS`: `module:sync` + `MODULE.md`, finalisasi work doc, `MIGRATION_PROGRESS.md` (REFACTOR), `modul-notifikasi.md` (jika notifikasi), cek `git status` | Tidak menyentuh kode di `app/`, `public/` |

**Model (`invoke_subagent`)**: `flash` → explorer, frontend, qa; `flash_lite` → docs; `inherit` → engineer (boleh `flash` untuk bugfix kecil). Kecuali User meminta model lain.

---

## 2. Pilih Tier (wajib diumumkan di balasan pertama)

Orchestrator memilih tier dan menyebutkannya dalam 1 kalimat beserta alasannya. User boleh menimpa ("pakai FULL" / "pakai LITE").

**LITE** — jika SEMUA benar:
- Mode `BUGFIX`, `UI_REPORT`, atau `FEATURE` kecil; perkiraan ≤3 file.
- Tidak ada migrasi DB, route/kontrak API baru, perubahan logika finansial, atau perubahan notifikasi.
- Bukan `REFACTOR`.

**FULL** — selain itu (fitur lintas layer, DB/route/API baru, finansial, notifikasi, `REFACTOR`, atau blast radius tidak jelas).

Jika di tengah LITE ternyata scope melebar (file >3, kontrak berubah), **berhenti, naikkan ke FULL**, dan beri tahu User.

---

## 3. Alur Tier LITE

1. **Baca konteks:** `docs/modules/<Modul>/MODULE.md` (jika ada) + grep/codegraph terarah pada simbol yang disentuh. Tanpa subagent explorer.
2. **Rencana singkat di chat (3–6 baris):** penyebab/tujuan, file yang diubah, cara verifikasi. Jika ada asumsi atau ambiguitas, **tanya dulu**; jika tidak, lanjut tanpa menunggu approval.
3. **Implementasi:** Orchestrator boleh mengedit langsung (≤3 file), setelah membaca skill relevan (`codeigniter4` untuk backend, `sigapp-ui-acuan` untuk UI). Untuk perubahan yang lebih besar dari itu, delegasikan ke `sigapp-engineer` / `sigapp-frontend`. Jalankan `php -l` (+ `node --check` untuk JS).
4. **QA terarah:** panggil `sigapp-qa` (`flash`) dengan 1–3 skenario konkret. Audit codegraph/`spark` hanya jika simbol/route dihapus, dipindah, atau berubah. Hasil: `PASS`/`FAIL`.
5. **`FAIL`:** perbaiki surgical, QA ulang (maks. 3 putaran, lalu eskalasi ke User).
6. **Docs (dikerjakan Orchestrator sendiri, tanpa work doc & tanpa `sigapp-docs`):** tambah entri `Change Log` di `MODULE.md`; jalankan `php spark module:sync <Modul>` hanya jika file/route ditambah/dihapus/dipindah.
7. **Laporan akhir ≤10 baris** (format di `references/templates.md` bagian 4).

---

## 4. Alur Tier FULL

```
[Fase 1] Explorer ─► Plan artefak ─► (Review & Approval User)
[Fase 2] Init work doc ─► Fase A → B → C ... (engineer / frontend) + catatan ringkas per fase
[Fase 3] sigapp-qa ─► PASS ─► Fase 4          FAIL ─► Fase 3B (bugfix) ─► QA ulang
[Fase 4] sigapp-docs: MODULE.md + finalisasi work doc ─► Laporan akhir
```

**Fase 1 — Eksplorasi & Plan**
- Panggil `sigapp-explorer` (laporan ≤40 baris: inventory Backend vs Frontend, blast radius, tabel/kontrak, usulan fase).
- Tulis Plan sebagai **file artefak nyata** (`implementation_plan.md`, atau `bugfix_plan.md` untuk BUGFIX) dengan `write_file` + `ArtifactMetadata` (struktur & aturan Plan Mode read-only: `references/templates.md` bagian 1). Validasi dengan `sigapp-module-qa/references/plan-validation-checklist.md`.
- Tunjukkan tautan + 2–4 poin keputusan kunci. **Jangan menyalin plan ke chat. Jangan lanjut ke Fase 2 sebelum User menyetujui.**

**Fase 2 — Eksekusi bertahap**
- Pecah pekerjaan jadi fase berurutan; pola default: `A` prasyarat (DB/config) → `B` Backend → `C` Frontend → `D1` QA, `D2` Docs. Lewati fase yang layernya tidak tersentuh.
- Segera setelah approval, buat work doc `docs/YYYY-MM-DD-<slug>.md` (template: `references/templates.md` bagian 2).
- Satu fase per tahap. Fase berikutnya hanya mulai setelah *exit criteria* lulus.
- **Prompt ke subagent berisi:** path plan + nama fase aktif + ringkasan ≤15 baris + daftar file yang boleh diubah. Jangan menempel seluruh plan.
- **Catatan per fase (Orchestrator):** setelah fase lulus, ubah status baris fase di tabel dan tambah log **2–4 baris** (file, temuan/debug bila ada, hasil verifikasi). Jangan menyalin output agen.

**Fase 3 — QA independen:** `sigapp-qa` (skill `sigapp-local-testing`; codegraph 0 broken callers; Playwright 0 console error; kondisional: `php spark routes` bila route berubah, `module:deadcode` bila simbol dipindah/dihapus, `module:status` ≥80% untuk REFACTOR). Catat hasil di work doc (2–4 baris).

**Fase 3B — Remediasi `FAIL`:** RCA → perbaiki surgical oleh agen sesuai domain → catat gejala/RCA/perbaikan di work doc → QA ulang sampai `PASS`. Update `bugfix_plan.md` (artefak) hanya bila scope/kontrak berubah (`RequestFeedback: true`).

**Fase 4 — Docs (hybrid):** hanya setelah `PASS`. `sigapp-docs` menulis `MODULE.md` **sekali** di sini (jangan per fase, karena kode masih bisa berubah), dan finalisasi work doc: status `COMPLETED`, semua fase `DONE`, `## 4. Ringkasan File Final` disinkronkan dengan `git status --short`. Cukup cek sinkronisasi; tidak perlu audit ulang seluruh log.

---

## 5. Matriks Pemeriksaan per Mode (tier FULL)

| Pemeriksaan | FEATURE | BUGFIX | REFACTOR | UI_REPORT |
|---|:---:|:---:|:---:|:---:|
| Explorer / blast radius | ✅ | ✅ (RCA) | ✅ | ✅ |
| Backend (`sigapp-engineer`) | ✅ | jika bug backend | ✅ + shims | jika butuh data baru |
| Frontend (`sigapp-frontend`) | jika ada UI | jika bug UI | jika sentuh View/JS | ✅ |
| QA: codegraph + Playwright | ✅ | ✅ | ✅ | ✅ |
| `php spark routes` / `module:deadcode` | jika route | jika terkait | ✅ | opsional |
| `php spark module:status` (≥80%) | jika modul REFACTORED | opsional | ✅ | opsional |
| `MODULE.md` + work doc final | ✅ | ✅ | ✅ | ✅ |
| `MIGRATION_PROGRESS.md` | – | – | ✅ | – |
| `modul-notifikasi.md` | jika notif | jika notif | jika notif | – |

---

## 6. Aturan Umum

- Bahasa laporan: ringkas. Hindari mengulang isi plan/work doc/`MODULE.md` di chat; beri tautan.
- Subagent diminta melapor ringkas (daftar file, kontrak, status, hasil verifikasi), bukan narasi.
- Ikuti `karpathy-guidelines`: ubah seperlunya, tanyakan bila ragu.
