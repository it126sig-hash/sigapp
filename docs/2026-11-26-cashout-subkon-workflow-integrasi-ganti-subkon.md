# 2026-11-26 — Log Progres & Debugging: Perbaikan Workflow Cashout Subkon, Integrasi Cashout V2, & Fitur Ganti Subkon Tengah Pekerjaan

- **Tanggal Mulai:** 2026-11-26
- **Modul Terkait:** `Keuangan` *(sentuhan sinkronisasi lintas modul minimal di `Siteplan` & `Transaksi`)*
- **Mode Tugas:** `FEATURE` *(Workflow Simplification + Integrasi Cashout V2 + Lifecycle Penggantian Subkon)*
- **Status Keseluruhan:** `COMPLETED` *(DONE — Lulus QA Independen & Sinkronisasi Docs, termasuk Fase I1–I3 & Fase J1–J4)*

---

## 1. Tujuan & Keputusan yang Disetujui User
1. **Konfirmasi Istilah:** Istilah "sub-fund" merujuk ke **Subkon** (`cashout_subkon*`).
2. **Alur 5 Milestone Bisnis Esensial dengan UX Ringkas:**
   - `0: SPK Terbit (Menunggu Kontrabon)` (Produksi — form termin dinamis: tambah/edit/hapus baris + preset cepat 6 termin)
   - `1: Kontrabon / Jatuh Tempo` (Keuangan — catat Tgl Jatuh Tempo kontrabon, satuan/batch)
   - `2: SPP Diajukan` (Produksi — ajukan No. SPP & Tgl SPP, satuan/batch)
   - `3: Diajukan ke Direksi / Siap Cair` (Keuangan — ajukan ke Direksi tanpa ketik ulang No./Tgl SPP, satuan/batch; otomatis masuk antrean `/keuangan/sumber-pembayaran` & Tab 3 Laporan Cashout)
   - `4: Lunas via Cashout V2` (Keuangan — cairkan lewat Cashout V2 dengan prefill multi-kavling, penerima, item `Pembayaran Subkon` & COA default; sinkron balik otomatis saat bayar/void)
   - Didukung **Action Queue Pills**, aksi langsung & batch di baris termin, dan **Undo 1 langkah** (`1→0`, `2→1`, `3→2`) sebelum terhubung `cashout_source` aktif.
3. **Pencairan Terpusat di Cashout V2 (Cut-off Opsi A):**
   - Aksi bayar di UI `/cashout/subkon` diarahkan ke Cashout V2 (**"Cairkan di Cashout"**) dan penulisan langsung `cashout_subkon_allocation` baru ke `finance_ledger` dihentikan agar **0 double-counting**. Data historis lama `is_paid = 1` sebelum cut-off tetap utuh dan dikecualikan dari antrean belum dicashout.
4. **Klasifikasi Kolom di Rekap `/cashout/kavling`:**
   - Pembayaran Cashout V2 yang bersumber dari `cashout_subkon_detail` tetap dikelompokkan ke kolom **Cashout Subkon** di `/cashout/kavling` (digabung dengan historis lama, 0 double-counting dengan kolom **Cashout Keuangan**), sedangkan di **Laporan Cashout** semuanya terekonsiliasi (`selisih = Rp 0`).
5. **Fitur Penghentian Kontrak Lebih Awal (`Void` / `Selesai Sebagian`) & Ganti Subkon Tengah Pekerjaan:**
   - Status kontrak `cashout_subkon.status`: `0` (Berjalan), `1` (Selesai Penuh), `2` (Selesai Sebagian / Ganti Subkon), `3` (Void / Dibatalkan). Status termin baru `5` (Void / Dibatalkan).
   - Tutup kontrak otomatis menentukan `Void (3)` jika total terbayar = `0`, atau `Selesai Sebagian (2)` jika total terbayar > `0` (termin parsial ditutup sebesar `nominal_covered`, sisa termin di-void ke `5`, kavling terbuka kembali, hutang & urgent alert kontrak lama hilang). Tersedia transaksi atomik **Ganti Subkon** (`replaced_from_id`).
6. **Disiplin Eksekusi:** 8 fase kecil (`Fase A`–`Fase H`), setiap fase diverifikasi lulus *exit criteria*, direkam di dokumen ini, lalu langsung di-**`git commit`** secara terisolasi.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen (Model) | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi Work Doc + Migration DB (`cashout_subkon` lifecycle + seed `list_cashout`) + Models | `Orchestrator` + `sigapp-engineer` (`flash`) | `DONE` | Migration `2026-11-27-000001` (batch 57) + Models lulus `php -l`, migrate/rollback/re-migrate, & SQLite3 smoke test |
| **Fase B** | Backend Workflow Subkon (Kontrabon/SPP/Direksi single & batch, Zero Re-typing, Undo 1 langkah, Queue Filter, RBAC, Notif) | `sigapp-engineer` (`inherit`) | `DONE` | 4 API Full JSON baru + RBAC + Queue Filter + Zero Re-typing + Undo; PHPUnit 4 tests / 92 assertions PASS |
| **Fase C** | Backend Tutup Kontrak (`Void`/`Selesai Sebagian`), Ganti Subkon Atomik, Unlock Kavling, & Filter Hutang/Urgent | `sigapp-engineer` (`inherit`) | `DONE` | 2 API baru (`close`, `replace-subkon`), unlock kavling, proteksi alokasi, filter Siteplan/Urgent; PHPUnit 11 tests / 205 assertions PASS |
| **Fase D** | Backend Integrasi Cashout V2 (`SubkonSourceAdapter`, Multi-Kavling, Sync Paid/Void di `CashOutService`, `CashoutKavlingRepo`, 0 Double-Counting) | `sigapp-engineer` (`inherit`) | `DONE` | `SubkonSourceAdapter` + sync bayar/void + klasifikasi `/cashout/kavling`; 41 tests / 799 assertions PASS; MySQL ledger `selisih = 0` |
| **Fase E** | Frontend Redesign `/cashout/subkon` (CSS/JS Eksternal, Action Queue Pills, Progress Stepper, Inline & Batch Aksi) | `sigapp-frontend` (`inherit`) | `DONE` | 3 file (`index.php`, CSS, JS); Action Queue Pills, stepper 5-tahap, batch & undo; `php -l`, `node --check`, `sigapp-ui-acuan` bersih |
| **Fase F** | Frontend Modal SPK Dinamis, Tab Riwayat, Switcher Kontrak Historis, & Modal Hentikan/Void/Ganti Subkon | `sigapp-frontend` (`inherit`) | `DONE` | 4 file (`close_replace_modal.php`, `siteplan/cashout_subkon.php`, JS, CSS); termin dinamis, tab riwayat, switcher, modal close/replace; 0 error |
| **Fase G** | Frontend Integrasi Multi-Kavling Subkon di Sumber Pembayaran, Cashout V2 Prefill/Picker, Laporan Cashout, & Modal Siteplan | `sigapp-frontend` (`flash`) | `DONE` | 5 file (`form_modal.php` + 4 JS); prefill multi-kavling + penerima + item/COA + detail alokasi + guard `#modal-cashout-keu`; 0 error |
| **Fase H** | QA Independen (`H1`: Playwright E2E, Codegraph, Spark) & Sinkronisasi Docs (`H2`: `MODULE.md`, `ModuleCatalog.php`, Finalisasi Work Doc) | `sigapp-qa` (`flash`) + `sigapp-docs` (`flash_lite`) | `DONE` | Fase H1 PASS (Sertifikat Putaran 2) & Fase H2 Sinkronisasi Dokumen selesai |
| **Fase I1** | Surgical Backend Fix `ORDER BY` + `sortDetailsByTermin()` & Regression Test | `sigapp-engineer` (`flash`) | `DONE` | `ORDER BY id_cashout_subkon_detail ASC` + `sortDetailsByTermin()` + DB test; 17 tests / 342 assertions PASS |
| **Fase I2** | QA Independen & Playwright E2E (`$sigapp-local-testing`) urutan termin modal subkon | `sigapp-qa` (`flash`) | `DONE` | Sertifikat QA `PASS` (11/11 kontrak child row & `#modal-cashout-subkon` urut `Termin 1..6`, 0 error, 17 tests PASS) |
| **Fase I3** | Sinkronisasi `MODULE.md` & Finalisasi Work Doc | `sigapp-docs` (`flash`) | `DONE` | `php spark module:sync Keuangan` + kurasi `MODULE.md` & finalisasi work doc (`COMPLETED`) |
| **Fase J1** | Backend: Perhitungan `Sudah Cair` & `Sisa` Parsial (`dataTablesBaseQuery` + `cashoutSubkonResponse`) & DB Test | `sigapp-engineer` (`inherit`) | `DONE` | ANSI SQL coverage parsial + `cashoutSubkonResponse` (`total_sudah_cair`, `total_sisa_belum_bayar`, `nominal_covered`); 18 tests / 375 assertions PASS; MySQL 8 smoke check OK |
| **Fase J2** | Frontend: Subkon Picker (Readonly + Edit Inline + Tambah Baru), Ringkasan Parsial Modal, & Validasi Alert SweetAlert2 | `sigapp-frontend` (`inherit`) | `DONE` | 4 file (`siteplan/cashout_subkon.php`, `close_replace_modal.php`, CSS, JS); subkon state machine, partial sync, SweetAlert2 Toast + `.is-invalid`; 0 error |
| **Fase J3** | Frontend: Loading Progress pada Seluruh Tombol Aksi & Submit (`/cashout/subkon` & Modal) | `sigapp-frontend` (`flash`) | `DONE` | 2 file JS (`keuangan-cashout-subkon.js`, `siteplan/cashout_subkon.js`); `showLoaderOnConfirm` + `preConfirm` async + `showBlockingProgress` + `setButtonBusy`; 0 error |
| **Fase J4** | QA Independen (`J4A`: Playwright E2E, Codegraph, PHPUnit) & Sinkronisasi Docs (`J4B`: `MODULE.md`, Finalisasi Work Doc) | `sigapp-qa` (`flash`) + `sigapp-docs` (`flash`) | `DONE` | Fase J4A (QA Independen) & Fase J4B (Sinkronisasi Docs) Lulus `PASS` |

---

## 3. Log Progres & Debugging

### [2026-11-27 13:04] Fase 1 — Eksplorasi Read-Only (`sigapp-explorer` 1A & 1B) & Plan Disetujui
- **Temuan & Blast Radius:**
  - `cashout_subkon.status` dan `cashout_subkon_detail.status` bertipe `smallint` (default `0`). `list_cashout` berisi 14 item dan belum memiliki `'Pembayaran Subkon'`.
  - `FinanceLedgerService::recordExpenseFromCashoutSubkonDetail()` hanya memiliki 1 caller di `CashoutSubkonService::pembayaran()` (`L633`); perlu dihentikan untuk alur baru agar tidak double-count dengan `cashout_alokasi`.
  - `KavlingRepository::getKavlingList()` (`L107–120`), `SiteplanRepository::getDetailHutangSubkon()` (`L826–844`), dan `SiteplanUrgentRepository::cashoutSubkonBaseBuilder()` (`L379–407`) belum memfilter `cashout_subkon.status = 0` & `csd.status != 5`.
  - `SumberPembayaranService::__construct()` dipanggil oleh `CashOutService`, `CashoutReportService`, dan `SumberPembayaranController`; mendaftarkan `SubkonSourceAdapter` di sini mengaktifkan Subkon di seluruh ekosistem Cashout V2.
  - `openCOSubkon()` dipanggil lintas modul dari `siteplan/master.js` (`L4751`) dan `scripts.js` (`L1333`, `L1425`) sehingga signature wajib dipertahankan.
- **Persetujuan:** `implementation_plan.md` (v2 — 5 milestone esensial dengan UX ringkas + 8 fase kecil dengan per-fase commit) disetujui User. Memulai eksekusi **Fase A**.

### [2026-11-27 13:09] Fase A — Migration DB & Models Cashout Subkon (`sigapp-engineer`, `flash`) — DONE
- **Perubahan:**
  - Membuat migration `app/Database/Migrations/2026-11-27-000001_AddCashoutSubkonLifecycleColumnsAndItem.php` (memakai timestamp `2026-11-27-000001` karena `2026-11-26-000003` sudah dipakai file lain di working tree): menambah kolom `closed_reason`, `closed_at`, `closed_by`, `replaced_from_id` + index `idx_cashout_subkon_status` & `idx_cashout_subkon_replaced_from` di `cashout_subkon`, serta seed idempoten `'Pembayaran Subkon'` (`id=16`) di `list_cashout`.
  - Memperbarui `app/Models/CashoutSubkonModel.php` (konstanta `STATUS_BERJALAN=0`, `STATUS_SELESAI=1`, `STATUS_SELESAI_SEBAGIAN=2`, `STATUS_VOID=3` + `$allowedFields`) dan `app/Models/CashoutSubkonDetailModel.php` (konstanta `STATUS_TERBIT_SPK=0` s/d `STATUS_VOID=5`).
- **Debugging / Temuan:** Tidak ada kendala. Kompatibel penuh MySQLi & SQLite3.
- **Verifikasi:** `php -l` 3/3 file bersih; `php spark migrate` (batch 57) → `migrate:rollback -b 56 -f` → `php spark migrate` ulang sukses; metadata kolom, index, item `list_cashout`, & SQLite3 smoke test lulus. Commit `d043d8df`.

### [2026-11-27 13:22] Fase B — Backend Workflow Subkon Ringkas & RBAC (`sigapp-engineer`, `inherit`) — DONE
- **Perubahan:**
  - `CashoutSubkonRepo.php`: menambahkan `getQueueCounts()`, `getDetailsByIds()`, `hasActiveCashoutLink()`, filter `queue_filter`/`termin_status` (`0|1|2|3|overdue`) via subquery `EXISTS` anti-duplikasi, proyek (`id_proyek`/`nama_proyek`), pengecualian termin `status=5` dari `total_hutang`, serta coverage `cashout_source` & `cashout_vouchers` di `getDetailList()`.
  - `CashoutSubkonService.php`: menambahkan `catatKontrabon()` (`0→1`), `ajukanSppBatch()` (`1→2`), `ajukanDireksi()` (`2→3` Zero Re-Typing), `revertStatus()` (Undo 1 langkah dengan RBAC per tahap & guard `cashout_source`), `cleanNumeric()`, perluasan `getMetaPayload()`, termin dinamis ≥ 1 pada `saveCashoutSubkon()`, serta migrasi notifikasi ke `NotifikasiService` (hapus legacy `\App\Controllers\Notif`).
  - `Web/Keuangan/Cashout/CashoutSubkonController.php`, `Api/Keuangan/Cashout/CashoutSubkonController.php`, & `Routes.php`: menambahkan RBAC guard `[1, 3, 7]` + 4 endpoint Full JSON (`RAW_JSON_READY`) di `/api/keuangan/cashout-subkon/{kontrabon,ajukan-spp,ajukan-direksi,revert-status}` sambil mempertahankan Zero-Downtime rute legacy `/cashout/subkon/*`.
  - `tests/database/CashoutSubkonWorkflowTest.php`: DB test komprehensif workflow single/batch, Zero Re-Typing, Undo & guard `cashout_source`, queue filter & counts.
- **Debugging / Temuan:** Tidak ada kendala; query kompatibel MySQLi & SQLite3.
- **Verifikasi:** `php -l` 6/6 file bersih; `phpunit tests/database/CashoutSubkonWorkflowTest.php` OK (4 tests, 92 assertions); `php spark routes` valid. Commit `994bc77b`.

### [2026-11-27 13:34] Fase C — Backend Tutup Kontrak Awal (`Void`/`Selesai Sebagian`), Ganti Subkon Atomik, Unlock Kavling, & Filter Hutang/Urgent (`sigapp-engineer`, `inherit`) — DONE
- **Perubahan:**
  - `Routes.php` & `Api/Keuangan/Cashout/CashoutSubkonController.php`: mendaftarkan 2 endpoint Full JSON baru `POST /api/keuangan/cashout-subkon/close` (`closeContract`) & `POST /api/keuangan/cashout-subkon/replace-subkon` (`replaceSubkon`) dengan RBAC grup `[1, 3, 7]`.
  - `CashoutSubkonService.php` & `CashoutSubkonRepo.php`: mengimplementasikan `closeContract()` (hitung ulang dari DB via `CashoutSourceRepository::getCoveredSummaryBySources()`, otomatis set `STATUS_VOID=3` jika terbayar 0 atau `STATUS_SELESAI_SEBAGIAN=2` jika terbayar > 0, void sisa termin ke `5`, tutup termin parsial sesuai `nominal_covered` + rebalance alokasi aman), `replaceSubkon()` dalam 1 transaksi atomik (`replaced_from_id`), validasi konflik kavling aktif (`status = 0`), proteksi `syncAutomaticDetailAllocations()` dari orphan ledger/source, serta enrichment `related_contracts`, `replaced_from`, & `replaced_by` pada `getCashoutSubkon()` & `getDataTablesRaw()`.
  - `KavlingRepository.php`: mengubah `getKavlingList()` (`is_cashout_subkon=1`) memakai subquery agregasi `cs.status = 0` agar kavling kontrak non-Berjalan terbuka kembali tanpa duplikasi baris.
  - `SiteplanRepository.php` (`getDetailHutangSubkon`) & `SiteplanUrgentRepository.php` (`cashoutSubkonBaseBuilder`): menambahkan filter `cs.status = 0` & `csd.status != 5` agar hutang/urgent kontrak non-Berjalan hilang.
  - `tests/database/CashoutSubkonLifecycleAndReplaceTest.php`: 7 DB test mencakup void 0-bayar, tutup sebagian, tutup parsial via `cashout_source`, `replaceSubkon` atomik, konflik kavling aktif, filter hutang/urgent Siteplan, dan proteksi alokasi.
- **Debugging / Temuan:** `CashoutSourceRepository` memakai method kanonis `getCoveredSummaryBySources()` (bukan `getActiveCoverageBySourceIds`); langsung menggunakan method kanonis tersebut tanpa perlu ubah repo.
- **Verifikasi:** `php -l` 8/8 file bersih; `phpunit CashoutSubkonLifecycleAndReplaceTest.php CashoutSubkonWorkflowTest.php` OK (11 tests, 205 assertions); `php spark routes` valid. Commit `362a99a4`.

### [2026-11-27 13:55] Fase D — Backend Integrasi Cashout V2, Sumber Pembayaran, Ledger, & Rekap Kavling (`sigapp-engineer`, `inherit`) — DONE
- **Perubahan:**
  - `SubkonSourceAdapter.php` (BARU) & `SumberPembayaranService.php`: mengimplementasikan & mendaftarkan adapter `cashout_subkon_detail` (`subkon` / `Subkon / Kontraktor`) dengan cut-off historis (mengecualikan termin paid lama tanpa `cashout_source`), filter lokasi via `EXISTS` anti-duplikasi multi-kavling, payload `allocations[]`, `is_multi_kavling`, `penerima`, `suggested_item_cashout_id` (`Pembayaran Subkon`), `can_select_single_kavling`, & `prefill_url`.
  - `CashoutSourceRepository.php`, `CashOutService.php`, & `CashoutSubkonService.php`: menambahkan validasi source subkon di `prepareSourceLinks()` (wajib kontrak `Berjalan` & termin `status=3`, blokir multi-kavling pada direct single-kavling), sinkronisasi atomik dua arah `syncDetailPaymentFromCashout()` (lunas → `status=4, is_paid=1, cek_no=no_voucher`, kontrak `status=1`) & `syncDetailRevertFromVoidCashout()` saat void Cashout V2, serta menghentikan auto-ledger langsung pada legacy `pembayaran()` (mengembalikan HTTP 422 + `redirect_url` prefill Cashout V2).
  - `CashoutKavlingRepo.php`: memisahkan `cashout_alokasi` bersumber `cashout_subkon_detail` ke kolom `total_subkon` (`departemen='Subkon'`, `source_type='cashout_subkon_v2'`) digabung dengan historis `cashout_subkon_allocation` (0 double-counting dengan `total_cashout_keu`).
  - `tests/database/SumberPembayaranSubkonAndCashoutV2Test.php` (BARU): 5 skenario DB test integrasi end-to-end.
- **Debugging / Temuan:** Menjaga kompatibilitas MySQL 8 strict mode (tanpa `NULLIF(date_col, '')` pada MySQLi).
- **Verifikasi:** `php -l` 7/7 file bersih; PHPUnit 7 file suite Cashout/Subkon OK (41 tests, 799 assertions); smoke check MySQL 8 lokal `SubkonSourceAdapter::fetchList()` = 18 termin siap cair & `CashoutReportService::getKavlingVsUmumReport()` `ledger_selisih = 0`. Commit `1f4ea7a3`.

### [2026-11-27 14:05] Fase E — Frontend Redesign Halaman `/cashout/subkon` (`sigapp-frontend`, `inherit`) — DONE
- **Perubahan:**
  - Membuat `public/assets/css/keuangan-cashout-subkon.css` (ter-scope `.cashout-subkon-page`, `#2057a3`, mobile Action Queue Pills 1 baris, progress stepper 5-tahap, badge status kontrak `0..3` & overdue, dark-mode support).
  - Membuat `public/assets/js/keuangan-cashout-subkon.js` (server-driven `permissions` & live `queue_counts` dari `GET /api/keuangan/cashout-subkon/meta`, DataTables `?format=raw` Full JSON, Action Queue Pills, expandable child row termin dengan progress stepper 5-step, checkbox + batch toolbar Kontrabon/SPP/Direksi/Cairkan ke Cashout, Zero Re-Typing Direksi, Undo 1 langkah, hook `window.openSubkonCloseReplaceModal` & `window.reloadCashoutSubkonPage`, sinkronisasi CSRF token otomatis).
  - Memperbarui `app/Views/cashout_subkon/index.php` (menghapus seluruh inline `<style>` & `<script>` panjang, memuat CSS/JS dengan `?v=<?= filemtime(...) ?>`, hanya menyisipkan `window.KEUANGAN_CASHOUT_SUBKON_CONFIG`).
- **Debugging / Temuan:** Tidak ada kendala; 0 temuan `<style|time\(\)|uploads/`.
- **Verifikasi:** `php -l`, `node --check`, dan `git diff --check` lulus 0 error. Commit `d7e4ca08`.

### [2026-11-27 14:20] Fase F — Frontend Modal SPK Dinamis, Tab Riwayat, Switcher Kontrak, & Modal Hentikan/Void/Ganti Subkon (`sigapp-frontend`, `inherit`) — DONE
- **Perubahan:**
  - Membuat `app/Views/cashout_subkon/partials/close_replace_modal.php` (`#modal-subkon-close-replace` dengan 2 mode: Hentikan/Void Kontrak & Ganti Subkon atomik + ringkasan terbayar/sisa + prediksi status akhir + Select2 subkon baru + tabel termin dinamis + preset 6 termin).
  - Memperbarui `app/Views/siteplan/cashout_subkon.php` & `public/assets/css/keuangan-cashout-subkon.css`: menghapus seluruh inline `<style>` (~370 baris) ke CSS eksternal (`filemtime`), menambahkan banner status kontrak & switcher kontrak historis (`related_contracts`, `replaced_from`/`replaced_by`), toolbar termin dinamis, dropzone `.bpb-dropzone`, Signed URL `FileAccessService`, dan include modal `close_replace_modal`.
  - Memperbarui `public/assets/js/siteplan/cashout_subkon.js`: mempertahankan Zero-Downtime `window.openCOSubkon(...)`, memakai `permissions` dari `/api/keuangan/cashout-subkon/meta` (0 hardcode `roleid`), menghubungkan tab *Riwayat Perubahan Status* (`shown.bs.tab`), mengganti tombol legacy "Sudah Cair" menjadi handoff **"Cairkan di Cashout"**, menambahkan form termin dinamis & handler `window.openSubkonCloseReplaceModal()`, serta `window.initModalListener`.
- **Debugging / Temuan:** Tidak ada kendala; 0 pelanggaran `<style`, `time()`, `uploads/`, maupun `roleid ==`.
- **Verifikasi:** `php -l` (2/2 View), `node --check`, dan `git diff --check` lulus 0 error. Commit `69921471`.

### [2026-11-27 14:31] Fase G — Frontend Integrasi Multi-Kavling Subkon di Cashout V2, Sumber Pembayaran, Laporan, & Modal Siteplan (`sigapp-frontend`, `flash`) — DONE
- **Perubahan:**
  - `app/Views/keuangan/cashout/partials/form_modal.php` & `public/assets/js/keuangan-cashout.js`: menambahkan auto-prefill multi-kavling (`computeSourceKavlingBreakdown`, `applySourcesPrefillMetadataAndAllocations`) pada URL `?prefill_sources=` maupun Source Picker (auto-select kavling, mode `manual` sesuai `allocations[]` dengan selisih Rp 0, auto-isi Penerima, Item `Pembayaran Subkon` + auto-COA default, & keterangan), serta badge `Multi-Kavling` + info SPK/Subkon pada picker, linked sources, & detail modal.
  - `public/assets/js/keuangan-sumber-pembayaran.js`: menampilkan badge `Subkon / Kontraktor`, info SPK/Subkon, badge `Multi-Kavling`, dan kartu `#ksmb-detail-alloc-card` (tabel **Rincian Alokasi Kavling**) di modal detail.
  - `public/assets/js/keuangan-laporan-cashout.js`: menambahkan info SPK/Subkon & badge `Multi-Kavling` pada Tab 3 (`Belum Dicashout`) serta tautan `prefill_url`.
  - `public/assets/js/siteplan/keuangan.js`: menonaktifkan checkbox sumber multi-kavling di `#modal-cashout-keu` + badge `Multi-Kavling` + tautan **"Cairkan di Cashout V2"** (`prefill_url`) & defensive guard di `save_cashout()`.
- **Debugging / Temuan:** Tidak ada kendala; 0 inline `<style>`, 0 `uploads/`, 0 `time()`.
- **Verifikasi:** `php -l` (`form_modal.php`), `node --check` (4/4 JS), dan `git diff --check` lulus 0 error. Commit `dd37325a`.

### [2026-11-27 14:46] Fase H1 (Putaran 1) — Inspeksi QA Independen (`sigapp-qa`, `flash`) — FAIL (2 Bug MySQL 8 Strict Mode)
- **Hasil Sertifikat QA Putaran 1:** `FAIL` (domain: **Backend — `sigapp-engineer`**).
- **Yang Lulus:**
  - `codegraph` & grep: 0 broken callers.
  - CLI: `php spark routes` OK, `php spark module:deadcode Keuangan` OK, PHPUnit 7 suite OK (41 tests, 799 assertions).
  - Playwright E2E (`nisalis`): alur penuh `/keuangan/sumber-pembayaran` (Subkon Multi-Kavling + Detail Alokasi) → `/keuangan/cashout` (prefill multi-kavling, mode manual Selisih Rp 0, auto penerima/item/keterangan, save `CO/2026/11/0013`) → `/keuangan/laporan-cashout` (`Selisih Rp 0`) → `/cashout/kavling` (0 double-counting + guard `#modal-cashout-keu`) → Void cleanup revert lulus penuh (0 console error).
  - RBAC Negatif (`purnama`): HTTP 403 di `/cashout/subkon` & `/api/keuangan/cashout-subkon/meta` lulus. *(Catatan non-blokir: password lokal akun `alika` berbeda dari daftar uji).*
- **Temuan Debugging & RCA (Fase 3B):**
  1. `GET /api/keuangan/cashout-subkon/meta?id_proyek=13` HTTP 500 (`Incorrect DATE value: ''`) akibat perbandingan `tanggal_jatuh_tempo != ''` / `!= '0000-00-00'` di `CashoutSubkonRepo.php` L223–226 & L260–263.
  2. `POST /cashout/subkon/list?format=raw` HTTP 500 (`ONLY_FULL_GROUP_BY` pada `cs_next.id_cashout_subkon` & kolom non-agregat join lain) di `CashoutSubkonRepo.php` L130–194.
- **Tindak Lanjut:** Membuat `bugfix_plan.md` dan mendelegasikan perbaikan bedah ke `sigapp-engineer` (Fase 3B).

### [2026-11-27 14:50] Fase 3B — Surgical Bugfix MySQL 8 Strict Mode di `CashoutSubkonRepo` (`sigapp-engineer`, `flash`) — DONE
- **Perubahan:**
  - `app/Repositories/Keuangan/Cashout/CashoutSubkonRepo.php`: mengganti perbandingan kolom `DATE` (`tanggal_jatuh_tempo != '' AND != '0000-00-00'`) menjadi `tanggal_jatuh_tempo > '1000-01-01'` di `dataTablesBaseQuery()` & `getQueueCounts()`; membungkus kolom non-agregat join (`s.*`, `cs_prev.*`, `cs_next.*`, `csds.*`) dengan `MAX(...)` dan memperluas `groupBy` ke seluruh kolom `cs.*` agar 100% patuh `ONLY_FULL_GROUP_BY`.
- **Verifikasi:** `php -l` bersih; PHPUnit 3 file Subkon OK (16 tests, 330 assertions); smoke check langsung MySQL 8 lokal (`sigapp`, strict mode) pada `getQueueCounts(13/null)` & `getDataTables` (`status=0`, `queue_filter=overdue`, `queue_filter=3`) lulus 0 `DatabaseException`. Commit `2767220d`.

### [2026-11-27 15:04] Fase H1 (Putaran 2) — Re-Verifikasi QA Independen (`sigapp-qa`, `flash`) — PASS
- **Hasil Sertifikat QA:** **`PASS`** (0 console error, 0 broken callers, 0 dead code).
- **Verifikasi:**
  - CLI & PHPUnit: `php -l` bersih, `php spark routes` OK, `php spark module:deadcode Keuangan` OK, 7 file PHPUnit Cashout/Subkon OK (**41 tests, 799 assertions**).
  - Playwright E2E (`http://localhost/sigapp.dev`, Keuangan `nisalis`):
    - `/cashout/subkon`: `GET /api/keuangan/cashout-subkon/meta` & `POST /cashout/subkon/list?format=raw` keduanya `200 OK`; Action Queue Pills live counters (`31 / 0 / 0 / 17 / 17`), filter status & chips, expand baris SPK (`200 OK`), progress stepper 5-tahap, batch toolbar (`2 termin dipilih`), `#modal-cashout-subkon` (dokumen SPK via `FileAccessService` & tab *Riwayat Perubahan Status*), serta `#modal-subkon-close-replace` (prediksi `Void` vs `Selesai Sebagian` + auto-fill sisa nominal `56,488,000` + preset 6 termin) seluruhnya lulus 0 console error.
    - `/siteplan/view`: `GET /api/keuangan/cashout-subkon/meta` & `POST /siteplan/urgent/summary` keduanya `200 OK` (0 console error).
    - Integrasi `/keuangan/sumber-pembayaran` → `/keuangan/cashout` (prefill multi-kavling, Selisih Rp 0, save `201`) → `/keuangan/laporan-cashout` (`Selisih Rp 0`) → `/cashout/kavling` (0 double-counting + guard `#modal-cashout-keu`) → Void cleanup revert lulus penuh.
    - RBAC Negatif (`purnama` Planning): HTTP `403` pada `/cashout/subkon` & `/api/keuangan/cashout-subkon/meta`. *(Catatan non-blokir: kredensial lokal akun `alika` berbeda).*
  - Kepatuhan `sigapp-ui-acuan`: lulus penuh (`filemtime`, CSS scoping, `#2057a3`, `divider-left`, `FileAccessService`).
- **Tindak Lanjut:** Melanjutkan ke **Fase H2** (`sigapp-docs`) untuk sinkronisasi `ModuleCatalog.php`, `MODULE.md`, `docs/modul-notifikasi.md` (cek perubahan notif `NotifikasiService`), dan finalisasi dokumen kerja.

---

### [2026-11-27 15:18] Fase H2 — Sinkronisasi Katalog Modul, `MODULE.md`, `modul-notifikasi.md`, & Finalisasi Work Doc (`sigapp-docs`) — DONE
- **Perubahan & Sinkronisasi:**
  - `app/Libraries/ModuleManager/ModuleCatalog.php`: mendaftarkan file baru modul `Keuangan` (`Keuangan/SumberPembayaran/SubkonSourceAdapter.php` pada `services`, `cashout_subkon/partials` pada `views`, `keuangan-cashout-subkon.js` pada `assets_js`, dan `keuangan-cashout-subkon.css` pada `assets_css`) serta lulus `php -l`.
  - Menjalankan `php spark module:sync Keuangan` (`[SYNCED] Keuangan -> docs\modules\Keuangan\MODULE.md`).
  - Mengkurasi `docs/modules/Keuangan/MODULE.md`: memulihkan status `🟡 DEPRECATED / SHIM` pada 5 rute legacy V1 `/keuangan/cashout/*` & `/api/keuangan/cashout/meta`, menandai `POST /cashout/subkon/pembayaran` sebagai `🟡 DEPRECATED / SHIM` (HTTP 422 redirect ke Cashout V2), melengkapi catatan 6 endpoint baru `/api/keuangan/cashout-subkon/{kontrabon,ajukan-spp,ajukan-direksi,revert-status,close,replace-subkon}`, memperbarui `## Key Functions`, `## Deprecated & Legacy Shims`, `## Notes`, menambahkan entri `### [2026-11-27] [FEATURE]` di `## Change Log`, serta memulihkan entri `Change Log` historis (`2026-11-13` s/d `2026-11-04`) yang sempat terpotong.
  - Memperbarui `docs/modul-notifikasi.md`: memperbarui baris event `cashout_subkon` agar mencerminkan seluruh trigger workflow/lifecycle `CashoutSubkonService` (`saveCashoutSubkon`, `catatKontrabon`/`turunJatuhTempo`, `ajukanSppBatch`/`ajukanSPP`, `ajukanDireksi`/`ajukanPencairan`, `closeContract`, `replaceSubkon`) melalui `NotifikasiService::tambah_notif()` (`NotificationEvent::CASHOUT_SUBKON`) tanpa shim `\App\Controllers\Notif` serta status Cut-off `pembayaran()`.
  - Memfinalisasi `docs/2026-11-26-cashout-subkon-workflow-integrasi-ganti-subkon.md` (`Status Keseluruhan: COMPLETED`, seluruh baris tabel progres `DONE`, dan memulihkan `## 4. Ringkasan File Final` sinkron dengan `git status --short` serta riwayat 8 commit Fase A–3B).
  - Tidak menyentuh `docs/MIGRATION_PROGRESS.md` (mode `FEATURE`) dan tidak mengubah logika bisnis.
- **Verifikasi Git Status:** `git status --short` diverifikasi bersih untuk target Fase H2; commit `dec24845`.

### [2026-11-27 23:13] Fase I1 — Surgical Bugfix Pengurutan Tetap Per Termin Modal Subkon (`sigapp-engineer`, `flash`) — DONE
- **RCA:** `CashoutSubkonRepo::getListItemDetailByIDCashoutsubkon()` (L602–607) dan `getDetailByCashoutSubkonID()` (L731–736) tidak memiliki klausa `ORDER BY`, sehingga urutan baris termin di `#modal-cashout-subkon` bisa bergeser setelah mutasi status/update di MySQL.
- **Perubahan:**
  - `app/Repositories/Keuangan/Cashout/CashoutSubkonRepo.php`: menambahkan `sortDetailsByTermin(array $rows): array` (natural numeric sort pada pola `/\btermin\s*(\d+)/i` lalu tie-breaker `id_cashout_subkon_detail ASC` untuk nama termin bebas) serta `->orderBy('...id_cashout_subkon_detail', 'ASC')` + `sortDetailsByTermin()` pada `getListItemDetailByIDCashoutsubkon()`, `getDetailByCashoutSubkonID()`, dan `getDetailsByCashoutSubkonIds()` sehingga `#modal-cashout-subkon` dan child row `/cashout/subkon` selalu 100% terurut tetap per termin.
  - `tests/database/CashoutSubkonWorkflowTest.php`: menambahkan `testModalAndDetailListKeepDeterministicPerTerminOrder()` (menguji termin `Termin 1, 2, 10` termasuk kasus ID out-of-order & pasca mutasi status, serta nama termin bebas `Pondasi, Struktur, Finishing`).
- **Verifikasi:** `php -l` 2/2 file bersih; PHPUnit 3 file Subkon OK (`17 tests, 342 assertions`). Commit `4d98bd68`.

### [2026-11-27 23:29] Fase I2 — QA Independen & Playwright E2E Pengurutan Termin (`sigapp-qa`, `flash`) — PASS
- **Hasil Sertifikat QA:** **`PASS`** (0 broken callers, 0 console error, 0 failed request).
- **Verifikasi:**
  - `codegraph_explore` & grep: 0 broken callers pada `getListItemDetailByIDCashoutsubkon`, `getDetailByCashoutSubkonID`, `getDetailsByCashoutSubkonIds`, dan `sortDetailsByTermin`.
  - PHPUnit 3 suite Subkon: OK (`17 tests, 342 assertions`).
  - Playwright E2E (`http://localhost/sigapp.dev`, Keuangan `nisalis`): seluruh **11 kontrak** (termasuk kontrak status campuran `Lunas`, `Cairkan di Cashout`, `Menunggu Produksi`, `Catat Kontrabon`) menampilkan urutan identik & konsisten `Termin 1..6` baik di child row maupun `#modal-cashout-subkon` (`#fm-cashout-subkon-termin`), plus responsif mobile `375x812` & kepatuhan `sigapp-ui-acuan` lulus penuh.

### [2026-11-27 23:31] Fase I3 — Sinkronisasi `MODULE.md` & Finalisasi Work Doc (`sigapp-docs`) — DONE
- **Perubahan & Sinkronisasi:**
  - Menjalankan `php spark module:sync Keuangan` (`[SYNCED] Keuangan -> docs\modules\Keuangan\MODULE.md`, `Last Synced: 2026-11-27 23:30:50 @ 4d98bd6`): `CashoutSubkonRepo.php` terdeteksi dengan `1128 baris, 29 public methods` termasuk `sortDetailsByTermin(array $rows)`.
  - Mengkurasi kembali `docs/modules/Keuangan/MODULE.md` pasca `module:sync`: memulihkan status `🟡 DEPRECATED / SHIM` pada 5 rute legacy `/keuangan/cashout/*` + `/api/keuangan/cashout/meta` dan pada `POST /cashout/subkon/pembayaran` (serta catatan 7 endpoint `/api/keuangan/cashout-subkon/*` & delegator Zero-Downtime), menambahkan peran `sortDetailsByTermin()` di `## Key Functions` (`CashoutSubkonRepo`), serta menambahkan entri teratas `### [2026-11-27] [BUGFIX] — Pengurutan Tetap Per Termin pada Modal Subkon (#modal-cashout-subkon)` di `## Change Log` (merujuk commit `4d98bd68` & hasil QA Fase I2 `PASS`).
  - Memfinalisasi `docs/2026-11-26-cashout-subkon-workflow-integrasi-ganti-subkon.md` (`Status Keseluruhan: COMPLETED`, `Fase I3` = `DONE`, melengkapi `## 4. Ringkasan File Final` dengan commit `dec24845` & `4d98bd68` serta output aktual `git status --short`).
  - Tidak mengubah `docs/MIGRATION_PROGRESS.md`, `docs/modul-notifikasi.md` (tidak ada perubahan notifikasi pada Fase I1–I3), maupun file kode aplikasi. Commit `3835fa81`.

### [2026-11-28 07:30] Fase J1 — Backend Perhitungan Pencairan Parsial pada Ringkasan Sudah Cair & Modal Ganti Subkon (`sigapp-engineer`, `inherit`) — DONE
- **Perubahan:**
  - `app/Repositories/Keuangan/Cashout/CashoutSubkonRepo.php` (`dataTablesBaseQuery()`): menambahkan `LEFT JOIN` agregat coverage aktif `cashout_source` + `cashout` pada subquery `csds` dengan ekspresi ANSI SQL `CASE WHEN` (aman MySQL 8 `ONLY_FULL_GROUP_BY` & SQLite3, lengkap dengan fallback `!$hasCashoutSource`) sehingga `total_sudah_cair` menghitung nominal parsial yang sudah cair, `total_hutang` berkurang sebesar nominal parsial, dan `tanggal_hutang_list` hanya memuat termin yang masih memiliki sisa hutang > 0.
  - `app/Services/Keuangan/Cashout/CashoutSubkonService.php` (`cashoutSubkonResponse()`): memperkaya setiap item `cashout_subkon_detail` dengan `nominal_covered`, `nominal_sisa`, `has_active_cashout_link`, `cashout_vouchers`, & `linked_cashouts`, serta menghitung ringkasan kontrak `total_sudah_cair`, `total_sisa_belum_bayar`, & `total_sisa_kontrak` pada `cashout_subkon` (100% identik dengan rumus `$totalTerbayar` pada `executeCloseContract()`).
  - `tests/database/SumberPembayaranSubkonAndCashoutV2Test.php`: menambahkan `testPartialDisbursementReflectedInDataTablesAndContractDetail()`.
- **Verifikasi:** `php -l` 3/3 file bersih; PHPUnit 3 file Subkon OK (`18 tests, 375 assertions`); smoke check MySQL 8 strict mode lokal (`sigapp`) pada `getDataTables` & `getCashoutSubkon([], 16)` lulus 0 error (terverifikasi termin parsial `10.000.000` dari `CO/2026/11/0019` kini terhitung pada `total_sudah_cair = 235.952.000`). Commit `e4217e8a`.

### [2026-11-28 07:37] Fase J2 — Frontend Subkon Picker (Readonly + Edit Inline + Tambah Baru), Sinkron Parsial Modal, & Validasi SweetAlert2 (`sigapp-frontend`, `inherit`) — DONE
- **Perubahan:**
  - `app/Views/siteplan/cashout_subkon.php` & `app/Views/cashout_subkon/partials/close_replace_modal.php`: menambahkan `novalidate` pada form serta toolbar Subkon Picker (`#cos-subkon-toolbar` / `#cr-subkon-toolbar`, badge mode, tombol **Edit Subkon**, **Batal Edit**, dan **Tambah Subkon Baru**).
  - `public/assets/css/keuangan-cashout-subkon.css`: menambahkan styling ter-scope untuk `.cos-subkon-toolbar`, `.cos-subkon-mode-badge`, `.cos-input-readonly` (dark-mode aware), highlight `.is-invalid` / `.select2-container--invalid`, serta badge coverage parsial & voucher di `#modal-cashout-subkon`.
  - `public/assets/js/siteplan/cashout_subkon.js`: mengimplementasikan state machine Subkon Picker (`applySubkonPickerState`, `syncSubkonPickerUI`) pada kedua modal, sinkronisasi nominal parsial dari backend (`computeDetailPaidAmount`, `computeContractFinancialSummary`, progress bar coverage parsial pada `#modal-cashout-subkon`), serta validasi wajib via SweetAlert2 Toast (`notifyValidationToast`) + `.is-invalid` + auto-scroll/fokus dan error server via SweetAlert2 Error Dialog.
- **Verifikasi:** `php -l` (2/2 View), `node --check`, dan `git diff --check` lulus 0 error. Commit `000c7879`.

### [2026-11-28 07:43] Fase J3 — Frontend Loading Progress pada Seluruh Tombol Aksi & Submit (`sigapp-frontend`, `flash`) — DONE
- **Perubahan:**
  - `public/assets/js/keuangan-cashout-subkon.js`: memindahkan seluruh dialog aksi SweetAlert2 (`openKontrabonDialog`, `openSppDialog`, `openDireksiDialog`, `openRevertDialog`, `openFallbackCloseDialog`) ke pola `preConfirm` async + `showLoaderOnConfirm: true` (`executeWorkflowAjax` + `handleWorkflowSuccess`), menambahkan `setButtonBusy` (spinner tombol `#btn-refresh-cashout-subkon` & `.btn-termin-cairkan`/batch cairkan + pemulihan `pageshow`), serta menghilangkan silent fail error di luar `preConfirm`.
  - `public/assets/js/siteplan/cashout_subkon.js`: memindahkan dialog aksi modal (`.cos-modal-btn-kontrabon`, `.cos-modal-btn-spp`, `.cos-modal-btn-direksi`, `.cos-modal-btn-revert`) ke pola `preConfirm` async + `showLoaderOnConfirm: true` (`executeModalWorkflowAjax`), menambahkan `showBlockingProgress` / `hideBlockingProgress` pada submit Simpan SPK, Tutup/Void Kontrak, Ganti Subkon, fetch `/ambil` (`openCOSubkon` & fallback `openSubkonCloseReplaceModal`), serta tombol `.cos-modal-btn-cairkan`.
- **Verifikasi:** `node --check` (2/2 JS) & `git diff --check` lulus 0 error. Commit `7c0dd4c9`.

### [2026-11-28 07:55] Fase J4A — Inspeksi QA Independen & Browser E2E Fase J1–J3 (`sigapp-qa`, `flash`) — PASS
- **Hasil Sertifikat QA:** **`PASS`** (0 broken callers, 0 console error, 0 HTTP 404/500).
- **Verifikasi:**
  - `codegraph_explore` & grep: 0 broken callers pada `dataTablesBaseQuery`, `cashoutSubkonResponse`, `openCOSubkon`, `openCashoutSubkonCreate`, & `openSubkonCloseReplaceModal`.
  - PHPUnit 3 suite Subkon: OK (`18 tests, 375 assertions`); `php spark routes` & `module:deadcode Keuangan` (0 dead code pada simbol baru).
  - Browser E2E (`http://localhost/sigapp.dev`, Keuangan `nisalis`):
    - Pencairan parsial (`id=16`): tabel `/cashout/subkon` `Sudah Cair Rp 235.952.000`, `#modal-subkon-close-replace` `#cr-old-total-paid = Rp 235.952.000`, `#cr-old-total-remaining = Rp 46.488.000` (0 selisih), prefill Nilai Kontrak Baru `46,488,000`.
    - Subkon Picker (`#modal-subkon-close-replace`): pilih subkon → `readonly` + badge `Subkon Terpilih (Read-only)` → **Edit Subkon** → **Batal Edit** (revert snapshot) → **Tambah Subkon Baru** (clear Select2 + input editable) seluruhnya lulus; implementasi identik di `#modal-cashout-subkon` terverifikasi lewat audit statis (`can_create_spk = false` untuk Keuangan sesuai RBAC; catatan non-blokir: kredensial lokal `alika` berbeda).
    - Validasi `required`: `.swal2-toast` tampil di atas modal (`z-index: 12000`) + highlight `.is-invalid` di mode Close & Replace.
    - Loading progress: `#btn-refresh-cashout-subkon`, dialog aksi `showLoaderOnConfirm: true` + `preConfirm` + `#swal2-validation-message` (0 loading stuck).
    - Responsif mobile `< 768px` & kepatuhan `sigapp-ui-acuan`: lulus penuh.

---

## 4. Ringkasan File Final

### A. Commit Terisolasi yang Sudah Tercatat (Fase A–I1)
1. **`d043d8df` — Fase A (Migration DB & Models):**
   - `app/Database/Migrations/2026-11-27-000001_AddCashoutSubkonLifecycleColumnsAndItem.php` *(NEW)*
   - `app/Models/CashoutSubkonModel.php` *(MODIFIED)*
   - `app/Models/CashoutSubkonDetailModel.php` *(MODIFIED)*
   - `docs/2026-11-26-cashout-subkon-workflow-integrasi-ganti-subkon.md` *(INIT)*
2. **`994bc77b` — Fase B (Backend Workflow Ringkas & RBAC):**
   - `app/Config/Routes.php` *(MODIFIED)*
   - `app/Controllers/Web/Keuangan/Cashout/CashoutSubkonController.php` *(MODIFIED)*
   - `app/Controllers/Api/Keuangan/Cashout/CashoutSubkonController.php` *(MODIFIED)*
   - `app/Repositories/Keuangan/Cashout/CashoutSubkonRepo.php` *(MODIFIED)*
   - `app/Services/Keuangan/Cashout/CashoutSubkonService.php` *(MODIFIED)*
   - `tests/database/CashoutSubkonWorkflowTest.php` *(NEW)*
3. **`362a99a4` — Fase C (Backend Tutup Kontrak, Ganti Subkon, Unlock Kavling, & Filter Siteplan):**
   - `app/Config/Routes.php` *(MODIFIED)*
   - `app/Controllers/Api/Keuangan/Cashout/CashoutSubkonController.php` *(MODIFIED)*
   - `app/Repositories/Keuangan/Cashout/CashoutSubkonRepo.php` *(MODIFIED)*
   - `app/Services/Keuangan/Cashout/CashoutSubkonService.php` *(MODIFIED)*
   - `app/Repositories/Siteplan/SiteplanRepository.php` *(MODIFIED)*
   - `app/Repositories/Siteplan/SiteplanUrgentRepository.php` *(MODIFIED)*
   - `app/Repositories/Transaksi/KavlingRepository.php` *(MODIFIED)*
   - `tests/database/CashoutSubkonLifecycleAndReplaceTest.php` *(NEW)*
4. **`1f4ea7a3` — Fase D (Backend Integrasi Cashout V2, Sumber Pembayaran, Ledger, & Rekap Kavling):**
   - `app/Services/Keuangan/SumberPembayaran/SubkonSourceAdapter.php` *(NEW)*
   - `app/Services/Keuangan/SumberPembayaran/SumberPembayaranService.php` *(MODIFIED)*
   - `app/Services/Keuangan/CashOutService.php` *(MODIFIED)*
   - `app/Services/Keuangan/Cashout/CashoutSubkonService.php` *(MODIFIED)*
   - `app/Repositories/Keuangan/CashoutSourceRepository.php` *(MODIFIED)*
   - `app/Repositories/Keuangan/Cashout/CashoutKavlingRepo.php` *(MODIFIED)*
   - `tests/database/SumberPembayaranSubkonAndCashoutV2Test.php` *(NEW)*
5. **`d7e4ca08` — Fase E (Frontend Redesign `/cashout/subkon`):**
   - `app/Views/cashout_subkon/index.php` *(MODIFIED)*
   - `public/assets/css/keuangan-cashout-subkon.css` *(NEW)*
   - `public/assets/js/keuangan-cashout-subkon.js` *(NEW)*
6. **`69921471` — Fase F (Frontend Modal SPK Dinamis, Tab Riwayat, Switcher, & Modal Ganti/Void Subkon):**
   - `app/Views/cashout_subkon/partials/close_replace_modal.php` *(NEW)*
   - `app/Views/siteplan/cashout_subkon.php` *(MODIFIED)*
   - `public/assets/css/keuangan-cashout-subkon.css` *(MODIFIED)*
   - `public/assets/js/siteplan/cashout_subkon.js` *(MODIFIED)*
7. **`dd37325a` — Fase G (Frontend Integrasi Multi-Kavling Subkon di Cashout V2, Sumber Pembayaran, Laporan, & Siteplan):**
   - `app/Views/keuangan/cashout/partials/form_modal.php` *(MODIFIED)*
   - `public/assets/js/keuangan-cashout.js` *(MODIFIED)*
   - `public/assets/js/keuangan-sumber-pembayaran.js` *(MODIFIED)*
   - `public/assets/js/keuangan-laporan-cashout.js` *(MODIFIED)*
   - `public/assets/js/siteplan/keuangan.js` *(MODIFIED)*
8. **`2767220d` — Fase 3B (Bugfix MySQL 8 Strict Mode pada `CashoutSubkonRepo`):**
   - `app/Repositories/Keuangan/Cashout/CashoutSubkonRepo.php` *(MODIFIED)*
9. **`dec24845` — Fase H2 (Sinkronisasi Katalog Modul, `MODULE.md`, `modul-notifikasi.md`, & Work Doc):**
   - `app/Libraries/ModuleManager/ModuleCatalog.php` *(MODIFIED)*
   - `docs/modules/Keuangan/MODULE.md` *(MODIFIED)*
   - `docs/modul-notifikasi.md` *(MODIFIED)*
   - `docs/2026-11-26-cashout-subkon-workflow-integrasi-ganti-subkon.md` *(MODIFIED)*
10. **`4d98bd68` — Fase I1 (Bugfix Urutan Tetap Per Termin pada `CashoutSubkonRepo` & Regression Test):**
    - `app/Repositories/Keuangan/Cashout/CashoutSubkonRepo.php` *(MODIFIED)*
    - `tests/database/CashoutSubkonWorkflowTest.php` *(MODIFIED)*
    - `docs/2026-11-26-cashout-subkon-workflow-integrasi-ganti-subkon.md` *(MODIFIED)*

### B. Perubahan Uncommitted Fase I3 (Siap Commit Terisolasi)
- `docs/modules/Keuangan/MODULE.md` *(MODIFIED — hasil `php spark module:sync Keuangan`, kurasi `sortDetailsByTermin()`, restorasi status `🟡 DEPRECATED / SHIM` & catatan rute, serta entri `Change Log` Bugfix `2026-11-27`)*
- `docs/2026-11-26-cashout-subkon-workflow-integrasi-ganti-subkon.md` *(MODIFIED — finalisasi `COMPLETED` & log Fase I3)*

### C. File Uncommitted Lain di Working Tree (Bukan Bagian Perubahan Fase I3 — Jangan Dicampur ke Commit)
- `writable/modules/deadcode_Keuangan.json` *(MODIFIED — artefak runtime `php spark module:deadcode Keuangan` dari QA sebelumnya)*
