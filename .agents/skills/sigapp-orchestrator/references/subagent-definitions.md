# Indeks Sub-Agent SIGAPP

Definisi (`define_subagent`) dan template panggilan (`invoke_subagent`) dipisah per agen. **Buka hanya file agen yang akan dipanggil** pada tugas ini; jangan membaca semuanya.

| Agen | File | Dipakai di | Default `Model` | `EnableWriteTools` | `EnableMCPTools` |
|---|---|---|:---:|:---:|:---:|
| `sigapp-explorer` | [agents/explorer.md](agents/explorer.md) | FULL Fase 1 & RCA | `flash` (`inherit` jika RCA rumit) | `false` | `true` |
| `sigapp-engineer` | [agents/engineer.md](agents/engineer.md) | FULL Fase 2/3B; LITE jika >3 file | `inherit` (`flash` untuk bugfix kecil) | `true` | `true` |
| `sigapp-frontend` | [agents/frontend.md](agents/frontend.md) | FULL Fase 2/3B; LITE jika >3 file | `flash` (`inherit` jika UI/JS kompleks) | `true` | `true` |
| `sigapp-qa` | [agents/qa.md](agents/qa.md) | LITE & FULL Fase 3 | `flash` | `true` (hanya CLI, tanpa edit file) | `true` |
| `sigapp-docs` | [agents/docs.md](agents/docs.md) | FULL Fase 4 saja | `flash_lite` | `true` (hanya docs) | `false` |

## Kebijakan Hemat Token

1. Teruskan parameter `Model` sesuai tabel (kecuali User meminta model tertentu).
2. `define_subagent` hanya untuk agen yang benar-benar dipanggil di tugas ini.
3. Prompt `invoke_subagent` berisi: path plan, nama fase aktif, ringkasan ≤15 baris, dan daftar file yang boleh diubah. **Jangan menempel seluruh plan atau isi skill.** Subagent membaca sendiri file yang ditunjuk.
4. Minta laporan ringkas: daftar file, kontrak/endpoint, status, hasil verifikasi. Batas: explorer ≤40 baris, engineer/frontend ≤30 baris, qa ≤40 baris, docs ≤20 baris.
5. Tier LITE tidak memakai `sigapp-explorer` dan `sigapp-docs`.
