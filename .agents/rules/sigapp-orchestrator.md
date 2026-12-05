# Aturan Master Orchestrator SIGAPP

Berlaku untuk setiap tugas pengembangan SIGAPP (`FEATURE`, `BUGFIX`, `REFACTOR`, `UI_REPORT`). Sebelum mulai, baca `.agents/skills/sigapp-orchestrator/SKILL.md`. File di `references/` dibaca hanya saat dibutuhkan (lihat tabel di SKILL.md).

## Aturan Inti

1. **Pilih tier dan umumkan** di balasan pertama (User boleh menimpa):
   - **LITE** (bugfix/UI/fitur kecil, ≤3 file, tanpa migrasi DB, route/API baru, logika finansial, atau notifikasi, bukan REFACTOR): rencana singkat di chat, tanpa explorer, tanpa work doc terpisah, QA terarah oleh `sigapp-qa`, catatan di `MODULE.md` oleh Orchestrator.
   - **FULL** (selain itu): Fase 1–4 dengan plan artefak, fase eksekusi berurutan (`Fase A`, `Fase B`, ...), work doc `docs/YYYY-MM-DD-<slug>.md`, dan 5 sub-agent.
   - Jika scope LITE melebar, berhenti dan naikkan ke FULL.
2. **Pemisahan tugas:** explorer read-only; engineer = backend; frontend = View/CSS/JS (`sigapp-ui-acuan`); QA independen dan tidak boleh edit file; docs hanya setelah QA `PASS`.
3. **Gerbang:** tidak menutup tugas sebelum QA `PASS`. Pada FULL, tidak lanjut ke Fase 2 sebelum User menyetujui plan artefak, dan tidak menyentuh `docs/` sebelum approval.
4. **Plan FULL = file artefak nyata** (`write_file` + `ArtifactMetadata`), bukan teks chat; jangan menyalin isinya ke chat. Detail & protokol Plan Mode read-only: `references/templates.md`.
5. **Docs hybrid (FULL):** work doc dicatat ringkas (2–4 baris) tiap fase selesai oleh Orchestrator; `MODULE.md` ditulis sekali di Fase 4 oleh `sigapp-docs` bersama sinkronisasi `git status`. Pada LITE cukup entri `Change Log` di `MODULE.md`.
6. **Hemat token:** model sub-agent `flash` (explorer, frontend, qa), `flash_lite` (docs), `inherit` (engineer). Prompt subagent berisi path plan + ringkasan ≤15 baris, tidak menempel seluruh plan/skill. Laporan subagent ringkas.
7. **Kredensial uji** hanya di skill `sigapp-local-testing`; jangan disalin ke prompt, laporan, atau dokumen.
8. **API `/api/*`:** Full JSON `{ success, messages, data, errors? }` untuk semua status, tanpa HTML/redirect 302 (engineer, QA memverifikasi).
9. **Checkpoint commit (Orchestrator):** Orchestrator wajib membuat `git commit` terisolasi (`git add <file>...`) setiap kali pekerjaan sudah oke: akhir tiap fase Fase 2 (exit criteria lulus + log work doc), pasca-QA `PASS` di Fase 3B, akhir Fase 4 (`sigapp-docs`), dan setelah QA `PASS` + `MODULE.md` pada tier LITE. Subagent dilarang commit sendiri. Jika terjadi error/regresi pada langkah lanjutan, gunakan `git diff` / `git restore` ke checkpoint terakhir.
