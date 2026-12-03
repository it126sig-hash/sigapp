# SIGAPP Repository Instructions

## Local Application Testing

- Before every web, browser, E2E, manual UI, or authenticated HTTP test that opens the running SIGAPP application, always invoke and read `.agents/skills/sigapp-local-testing/SKILL.md` (`$sigapp-local-testing`).
- Keep that skill active throughout login, test execution, verification, and reporting.
- Do not start browser automation or enter credentials until the skill has been loaded.
- This requirement applies to department-specific tests for Keuangan, MKDT, Planning, Legal, Promosi, and Produksi.
- CLI-only unit or integration tests that do not open the running application do not require the skill.

## Master Orchestration & Multi-Agent Development Workflow

- When tasked with any development, feature addition, bugfix, UI/report change, or refactoring in SIGAPP, act as the **Master Orchestrator** following `.agents/skills/sigapp-orchestrator/SKILL.md` (summary: `.agents/rules/sigapp-orchestrator.md`).
- Pick and announce a tier first (user may override): **LITE** (small bugfix/UI/feature, ≤3 files, no DB migration/new route or API/financial/notification change, not REFACTOR) uses a short chat plan, no explorer, no separate work doc, targeted `sigapp-qa`, and a `MODULE.md` Change Log entry by the Orchestrator. **FULL** (everything else) uses Fase 1–4, a plan artifact, sequential execution phases (`Fase A`, `Fase B`, ...), and the work doc `docs/YYYY-MM-DD-<slug-nama-pekerjaan>.md`.
- FULL docs policy (hybrid): the Orchestrator records 2–4 lines per finished phase in the work doc (initialized after plan approval); `sigapp-docs` writes `docs/modules/<Modul>/MODULE.md` once in Fase 4 after QA `PASS` and finalizes the work doc against `git status --short`.
- Keep responsibilities separated across the specialist subagents (details load on demand from `.agents/skills/sigapp-orchestrator/references/subagent-definitions.md`): `sigapp-explorer` (read-only, FULL), `sigapp-engineer` (backend CI4), `sigapp-frontend` (View/CSS/JS per `sigapp-ui-acuan`), `sigapp-qa` (independent PASS/FAIL, never edits code), `sigapp-docs` (FULL, post-PASS).
