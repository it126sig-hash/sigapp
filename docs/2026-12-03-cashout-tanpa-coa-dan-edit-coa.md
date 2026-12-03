## 1. Tujuan & Keputusan yang Disetujui User
1. Menampilkan seluruh transaksi Cashout lama (`id_coa IS NULL`) di `/keuangan/cashout` dengan badge **`Tanpa COA`** dan dukungan filter **`Tanpa COA`** (`id_coa = none|0|tanpa_coa`).
2. Menyediakan fitur **Lengkapi / Edit COA** (`id_coa` wajib, `id_coa_kas` opsional) untuk transaksi Cashout aktif (`status != 'void'`) tanpa mengubah nominal, alokasi, tautan sumber, maupun nilai transaksi di `finance_ledger`.
3. Resolusi proyek otomatis untuk data lama (`cashout.id_proyek` → fallback kavling `kavling -> jalan -> cluster.id_proyek` → pilihan proyek di modal jika biaya umum lama tanpa `id_proyek`), plus melengkapi `finance_ledger.id_proyek` bila sebelumnya `NULL`.
4. Periode default `/keuangan/cashout` tetap `1m` (bulan berjalan) dengan kemudahan akses menampilkan seluruh periode untuk transaksi historis.

## 2. Pelacak Progres per Fase
| Fase | Lingkup | Agen | Status | Catatan |
|---|---|---|---|---|
| **Fase A** | Backend: Filter `Tanpa COA`, Resolusi Proyek, & Endpoint `update-coa` + DB Tests | `sigapp-engineer` | `DONE` | 5 file; 16 tests (383 assertions) PASS |
| **Fase B** | Frontend: Label/Filter `Tanpa COA` & Modal Edit/Lengkapi COA | `sigapp-frontend` | `DONE` | 5 file (`edit_coa_modal.php` baru); `php -l`, `node --check`, `git diff --check` bersih |
| **Fase C** | QA Independen & Playwright E2E | `sigapp-qa` | `DONE` | Sertifikat `PASS` (22 tests / 556 assertions, 0 broken callers, Playwright 5 skenario & 0 console error) |
| **Fase D** | Sinkronisasi `MODULE.md`, Katalog, & Finalisasi Work Doc | `sigapp-docs` | `DONE` | `php spark module:sync Keuangan` sukses, `MODULE.md` diperbarui, work doc difinalisasi |

## 3. Log Progres & Debugging

### [2026-12-03 09:24] Fase A — Backend Filter Tanpa COA & Endpoint `update-coa` (`sigapp-engineer`)
- **File:** `app/Config/Routes.php`, `app/Controllers/Api/Keuangan/Cashout/CashoutV2Controller.php`, `app/Services/Keuangan/CashOutService.php`, `app/Repositories/Keuangan/CashOutRepository.php`, `tests/database/CashoutMultiKavlingAndUmumTest.php`.
- **Temuan/Debug:** Menambahkan rute `POST api/keuangan/cashout-v2/update-coa/(:num)`, resolusi fallback `id_proyek` dari kavling/alokasi, filter `id_coa = none|0|tanpa_coa`, flag `has_coa` & `permissions.can_edit_coa`, serta sinkronisasi `finance_ledger.id_proyek` bila sebelumnya `NULL`.
- **Verifikasi:** `php -l` (5/5 bersih), `php spark routes` (9 rute `cashout-v2/*` valid), `phpunit` 16 tests / 383 assertions PASS.

### [2026-12-03 09:30] Fase B — Frontend Label/Filter Tanpa COA & Modal Edit COA (`sigapp-frontend`)
- **File:** `app/Views/keuangan/cashout/index.php`, `app/Views/keuangan/cashout/partials/edit_coa_modal.php` *(NEW)*, `app/Views/keuangan/cashout/partials/detail_modal.php`, `public/assets/js/keuangan-cashout.js`, `public/assets/css/keuangan-cashout.css`.
- **Temuan/Debug:** Menambahkan pintasan `Semua Periode` (`data-preset="all"`), opsi filter `Tanpa COA` (`value="none"`), badge `.kco-badge-tanpa-coa`, tombol `Lengkapi COA`/`Edit COA` di baris & detail modal, serta modal `#modal-cashout-edit-coa` (Select2 `dropdownParent`, fallback proyek, `window.initModalListener`).
- **Verifikasi:** `php -l` (3/3 View bersih), `node --check public/assets/js/keuangan-cashout.js` exit `0`, `git diff --check` bersih.

### [2026-12-03 09:46] Fase C — QA Independen & Playwright E2E (`sigapp-qa`)
- **Hasil Sertifikat QA:** `PASS` (0 broken callers di codegraph/grep, 0 console error pada desktop & mobile `375x812`).
- **Verifikasi:** `php spark routes` (9 rute `cashout-v2/*` valid), `phpunit` (22 tests, 556 assertions PASS), Playwright E2E (`Semua Periode` menampilkan 136 data historis `Tanpa COA`, filter `none`, detail `#166` -> modal `#modal-cashout-edit-coa` -> simpan COA & cek laporan `/keuangan/laporan-cashout`, dan status `void` tanpa tombol edit COA).

### [2026-12-03 09:47] Fase D — Sinkronisasi Dokumentasi & Katalog Modul (`sigapp-docs`) — DONE
- **File:** `docs/modules/Keuangan/MODULE.md`, `docs/2026-12-03-cashout-tanpa-coa-dan-edit-coa.md`.
- **Temuan/Debug:** Menjalankan `php spark module:sync Keuangan`, memperbarui seksi `## Change Log` di `docs/modules/Keuangan/MODULE.md`, serta memfinalisasi `docs/2026-12-03-cashout-tanpa-coa-dan-edit-coa.md` (`Status Keseluruhan` menjadi `COMPLETED`, seluruh fase `DONE`, pencatatan log Fase D, dan peremajaan ringkasan file final sesuai `git status --short`).

## 4. Ringkasan File Final
- `app/Config/Routes.php`
- `app/Controllers/Api/Keuangan/Cashout/CashoutV2Controller.php`
- `app/Repositories/Keuangan/CashOutRepository.php`
- `app/Services/AuditTrail/HistoryService.php`
- `app/Services/Keuangan/CashOutService.php`
- `app/Services/Produksi/ProduksiService.php`
- `app/Services/Siteplan/SiteplanDetailService.php`
- `app/Services/Transaksi/TransaksiService.php`
- `app/Views/keuangan/cashout/index.php`
- `app/Views/keuangan/cashout/partials/detail_modal.php`
- `app/Views/keuangan/cashout/partials/edit_coa_modal.php` *(NEW)*
- `app/Views/siteplan/keuangan.php`
- `app/Views/siteplan/master.php`
- `app/Views/siteplan/mkdt.php`
- `app/Views/siteplan/partials/modal_detail.php`
- `app/Views/siteplan/produksi.php`
- `app/Views/siteplan/produksi_mobile.php`
- `docs/modules/Keuangan/MODULE.md`
- `docs/modules/Produksi/MODULE.md`
- `docs/modules/Siteplan/MODULE.md`
- `docs/modules/Transaksi/MODULE.md`
- `public/assets/css/keuangan-cashout.css`
- `public/assets/js/keuangan-cashout.js`
- `public/assets/js/siteplan-detail-modal.js`
- `public/assets/js/siteplan/keuangan.js`
- `public/assets/js/siteplan/master.js`
- `public/assets/js/siteplan/mkdt.js`
- `public/assets/js/siteplan/produksi.js`
- `public/assets/js/siteplan/produksi_mobile.js`
- `public/assets/js/siteplan/quick-detail.js`
- `tests/database/CashoutMultiKavlingAndUmumTest.php`
