# 2026-11-29 — Log Progres & Debugging: Alokasi Otomatis Pembayaran ke Tagihan (Opsi A)

- **Tanggal Mulai:** 2026-11-29
- **Modul Terkait:** `Keuangan`
- **Mode Tugas:** `FEATURE`
- **Status Keseluruhan:** `COMPLETED`

---

## 1. Tujuan & Keputusan yang Disetujui User
1. **Tabel Pivot `log_pembayaran_tagihan` (Opsi A):** Menyimpan rincian alokasi per `id_pembayaran` × `id_keuangan` (`nominal_alokasi`, `is_auto`, `urutan`) agar pelunasan parsial, Auto-FIFO (`jatuh_tempo_tgl ASC, id_keuangan ASC`), manual override prioritas biaya lain (`Turun KPR`, `Biaya Kavling Strategis`, `Kelebihan Tanah`), dan rollback saat `removeLP` berjalan akurat dan persisten.
2. **Penghapusan Toggle Manual `save_sb` di UI:** Switch manual `#sb_btn{id}` di `#tb-data-tagihan` diganti menjadi badge status otomatis (`LUNAS`, `PARSIAL`, `BELUM LUNAS`, `VOID`). Endpoint legacy `/keuangan/save_sb` dipertahankan sebagai compatibility shim.
3. **Validasi Ketat Alokasi Tagihan:** Total `SUM(nominal_alokasi)` pada `log_pembayaran_tagihan` harus sama dengan `nominalBayar` (toleransi `0.01`) selama sisa tagihan aktif mencukupi, dan alokasi per baris tidak boleh melebihi `sisa_tagihan` baris tersebut (dihitung ulang dari DB).
4. **Proteksi Hapus / Void Tagihan:** `deleteTagihan()`, `hapusTurunKPR()`, `voidTagihan()`, dan penghapusan baris pada `syncTagihan()` menolak aksi jika `id_keuangan` terkait sudah memiliki alokasi pembayaran aktif.
5. **Backfill Data Pembayaran Lama:** Migration mem-backfill `log_pembayaran` aktif (non-`Refund`, non-separate-`Booking`) secara kronologis dengan memprioritaskan `log_pembayaran.id_keuangan` lalu FIFO ke tagihan aktif, dan menyinkronkan ulang `keuangan.sudah_dibayar`.
6. **UX Form Bayar Bersama (`modal_bayar_tagihan.php`):** Memindahkan `#tb-data-tagihan` interaktif ke dalam Form Bayar (otomatis berlaku untuk `list-tagihan.php` dan `siteplan/keuangan.php`), dengan ekstraksi CSS ke `public/assets/css/tagihan-bayar-modal.css` sesuai `sigapp-ui-acuan`.

---

## 2. Pelacak Progres per Fase

| Fase | Lingkup | Agen | Status | Catatan Ringkas |
|---|---|---|---|---|
| **Fase A** | Inisialisasi Work Doc, Migration `log_pembayaran_tagihan` + Backfill, Model, Repository, `TagihanAllocationService`, & DB Test | `Orchestrator` + `sigapp-engineer` | `DONE` | `php spark migrate` (batch 52, backfill 802 baris, sync `keuangan`: 570 lunas / 384 belum lunas), `php -l` & `PembayaranTagihanAllocationTest` (6 tests, 73 assertions) PASS |
| **Fase B** | Integrasi `PembayaranService`, `PembayaranController`, `KeuanganService`, `KeuanganRepository`, & `LogPembayaranRepository` | `sigapp-engineer` | `DONE` | `php -l` bersih (6 file), PHPUnit 46 tests (303 assertions) PASS, kontrak JSON `?format=raw` & field additive (`nominal_terbayar`, `sisa_tagihan`, `status_bayar`, `tagihan_allocations`) siap |
| **Fase C** | Ekstraksi CSS eksternal + Redesign Form Bayar (`#tb-data-tagihan` interaktif) + Update `list-tagihan.php` | `sigapp-frontend` | `DONE` | CSS diekstrak ke `public/assets/css/tagihan-bayar-modal.css`, `#tb-data-tagihan` dipindah ke Form Bayar (Auto FIFO + Manual Override, tanpa `save_sb`), `list-tagihan.php` diperbarui (`PARSIAL`, 8 kolom selaras); `php -l`, `node --check`, `git diff --check` bersih |
| **Fase D1** | Inspeksi QA Independen (Codegraph, Playwright E2E, UI Audit, CLI Spark) | `sigapp-qa` | `DONE` | Sertifikat QA `PASS` (0 broken callers, E2E `/tagihan/list` & `/siteplan/view` 0 console/HTTP errors, Auto-FIFO + Manual Override + Simpan + Auto-Lunas + Rollback lulus, `sigapp-ui-acuan` OK, 46 PHPUnit tests PASS) |
| **Fase D2** | Sinkronisasi `MODULE.md`, `ModuleCatalog.php`, & Finalisasi Work Doc | `sigapp-docs` | `DONE` | `php -l ModuleCatalog.php` bersih, `php spark module:sync Keuangan` sukses, `MODULE.md` (Key Functions, Deprecated & Legacy Shims, Change Log) diperbarui, `MIGRATION_PROGRESS.md` & `modul-notifikasi.md` tidak diubah, work doc difinalisasi (`COMPLETED`) sinkron 100% dengan `git status --short` |

---

## 3. Log Progres & Debugging

### [2026-11-29 18:28] Fase 1 — Eksplorasi & Plan Disetujui (`sigapp-explorer`)
- **Temuan & Blast Radius:**
  - Owner Tables modul `Keuangan`: `keuangan`, `keuangan_item_list`, `log_pembayaran`, `log_pembayaran_detail`, `mkdt_payment_summary`, `mkdt_booking_payment`, + baru `log_pembayaran_tagihan`.
  - PDF Kuitansi (`app/Views/pdf/kuitansi_pembayaran-uangmuka.php`) membaca `log_pembayaran.payment_type` dengan format `;`-delimited, sehingga `PembayaranService::simpan()` wajib tetap mengisi `log_pembayaran.id_keuangan` & `payment_type` dari hasil alokasi.
  - Booking fee terpisah (`kategori = 'BO'`, `booking_is_installment = 0`) tidak boleh mengonsumsi tagihan `keuangan`.
  - Test SQLite3 eksisting tidak menjalankan seluruh migration MySQL; semua query ke `log_pembayaran_tagihan` wajib memiliki guard `$this->db->tableExists('log_pembayaran_tagihan')`.
  - `modal_bayar_tagihan.php` dan `tagihan-bayar-modal.js` hanya dipakai oleh `app/Views/keuangan/list-tagihan.php` dan `app/Views/siteplan/keuangan.php`.
  - `formatTagihanChild()` di `list-tagihan.php` memiliki mismatch kolom `<thead>` vs `<tbody>` yang akan ikut dirapikan pada Fase C.

### [2026-11-29 18:56] Fase A — Migration, Model, Repository, & Allocation Engine (`sigapp-engineer`)
- **Perubahan:**
  - `app/Database/Migrations/2026-11-29-000001_CreateLogPembayaranTagihanTable.php`
  - `app/Models/LogPembayaranTagihanModel.php`
  - `app/Repositories/Keuangan/LogPembayaranTagihanRepository.php`
  - `app/Services/Keuangan/TagihanAllocationService.php`
  - `tests/database/PembayaranTagihanAllocationTest.php`
- **Debugging / Temuan:** Tidak ada error; migration berjalan idempoten di DB lokal (`sigapp`) dan compatibility guard `tableExists('log_pembayaran_tagihan')` menjaga test SQLite eksisting tetap hijau.
- **Verifikasi:**
  - `php -l`: seluruh 5 file baru bersih.
  - `php spark migrate` & `php spark migrate:status`: batch 52 sukses (backfill 802 baris alokasi, `keuangan` non-void tersinkronisasi 570 lunas / 384 belum lunas).
  - `vendor/bin/phpunit --no-coverage tests/database/PembayaranTagihanAllocationTest.php`: `OK (6 tests, 73 assertions)`.
  - Regresi `MkdtSettlementServiceTest` + `BookingInstallmentSeparationTest` + `PembayaranTagihanAllocationTest`: `OK (25 tests, 173 assertions)`.

### [2026-11-29 19:05] Fase B — Integrasi Backend & API Contract (`sigapp-engineer`)
- **Perubahan:**
  - `app/Services/Keuangan/PembayaranService.php` (`simpan`, `removeLP`, `recalculateSummary`)
  - `app/Controllers/Api/Keuangan/PembayaranController.php` (`save`, `removeLP` dengan dukungan `?format=raw` 200/422/403/404)
  - `app/Services/Keuangan/KeuanganService.php` (`getTagihanBundle`, `getTagihanById`, `getListTagihanDetail`, `getListTagihanJatuhTempoDetail`, `getRiwayatBayarWithDetailById`, `getRiwayatBayarRaw`, `exportExcelTagihan`, lifecycle guard `assertKeuanganMutable` pada `voidTagihan`/`deleteTagihan`/`hapusTurunKPR`/`syncTagihan`, auto-sync pada `unvoidTagihan`/`tambahTurunKPR`/`simpanIsiTagihan`/`syncTagihanStatus`)
  - `app/Repositories/Keuangan/KeuanganRepository.php` (`getTagihanById` LEFT JOIN users + order deterministik)
  - `app/Repositories/Keuangan/LogPembayaranRepository.php` (`getRiwayatBayarById` LEFT JOIN users + order deterministik)
  - `tests/database/PembayaranTagihanAllocationTest.php` (penambahan test integrasi end-to-end `PembayaranService::simpan`/`removeLP` & lifecycle guard)
- **Debugging / Temuan:** Tidak ada regresi; kompatibilitas PDF kuitansi (`id_keuangan` & `payment_type` berformat `;`-terminated) tetap dijaga dari hasil `$allocations`, dan batch query menghindari N+1.
- **Verifikasi:**
  - `php -l`: seluruh 6 file bersih.
  - `vendor/bin/phpunit --no-coverage tests/database/PembayaranTagihanAllocationTest.php tests/unit/Keuangan/KeuanganCashInApiBridgeTest.php tests/database/MkdtSettlementServiceTest.php tests/database/MkdtFinancialPaymentValidationTest.php tests/database/BookingInstallmentSeparationTest.php`: `OK (46 tests, 303 assertions)`.

### [2026-11-29 19:14] Fase C — Frontend, CSS Eksternal, Modal Bayar Interaktif, & List Tagihan (`sigapp-frontend`)
- **Perubahan:**
  - `public/assets/css/tagihan-bayar-modal.css` (baru — ekstraksi CSS dari `modal_bayar_tagihan.php`, scoping `#modal_divisi3`, styling alokasi interaktif)
  - `app/Views/keuangan/partials/modal_bayar_tagihan.php` (ringkasan dipindah ke `#keu-payment-summary-section` kolom kiri, `#tb-data-tagihan` & `#keu-alloc-toolbar` dipindah ke dalam Form Bayar kolom kanan, `#bt-for` hidden sinkron)
  - `public/assets/js/tagihan-bayar-modal.js` (dual-mode Auto FIFO + Manual Override urutan klik & edit nominal baris, hapus `save_sb()`, validasi & kirim `allocation_mode` + `tagihan_allocations`)
  - `app/Views/keuangan/list-tagihan.php` (fix mismatch 9→8 kolom `formatTagihanChild()`, tampilkan `nominal_terbayar`/`sisa_tagihan`/badge `PARSIAL` di child row & detail drawer, refresh cache saat hapus riwayat bayar)
- **Debugging / Temuan:** Tidak ada; guard `$GLOBALS['__sigapp_tagihan_bayar_modal_css_loaded']` ditambahkan untuk mencegah double-load CSS.
- **Verifikasi:**
  - `php -l app/Views/keuangan/partials/modal_bayar_tagihan.php` & `app/Views/keuangan/list-tagihan.php`: bersih.
  - `node --check public/assets/js/tagihan-bayar-modal.js`: bersih.
  - `git diff --check`: bersih.

### [2026-11-29 19:24] Fase D1 — Inspeksi QA Independen (`sigapp-qa`)
- **Sertifikat QA:** `PASS`
- **Temuan & Verifikasi:**
  - Codegraph & grep audit: 0 broken callers.
  - Playwright E2E (`nisalis` pada `http://localhost/sigapp.dev`, 0 console errors, 0 HTTP 404/500):
    - `/tagihan/list` & Detail Drawer (`#detailDrawerModal`): termuat bersih, menampilkan status/nominal/terbayar/sisa.
    - Modal `#modal_divisi3`: `#keu-payment-summary-section` di kolom kiri, `#keu-alloc-toolbar` & `#tb-data-tagihan` di dalam Form Bayar kolom kanan, 0 elemen `#sb_btn*`.
    - Auto-FIFO (`Rp 60,000,000`): `Angsuran 2` otomatis `AKAN LUNAS` (`52,650,000`) & sisa `7,350,000` ke `Angsuran 3` (`PARSIAL`).
    - Manual Override & `Reset Otomatis`: uncheck `Angsuran 2` menggeser ke mode `MANUAL OVERRIDE`, `#btn-keu-reset-auto` mengembalikan FIFO.
    - Simpan & Rollback: `POST /pembayaran/simpan` (`200 OK`) membuat `Angsuran 2` otomatis `LUNAS` & `Angsuran 3` `PARSIAL` (`Terbayar 7,350,000`); hapus pembayaran uji (`POST /pembayaran/hapus` `200 OK`) mengembalikan `Angsuran 2` & `Angsuran 3` ke `BELUM LUNAS` (`40%` awal).
    - `/siteplan/view` (`open_keuangan`) & responsif mobile `375x812`: bersih tanpa konflik CSS/DOM.
  - CLI: `php spark migrate:status` (Batch 52), `php spark routes`, `php -l` (11 file PHP), `git diff --check`, & PHPUnit `46 tests, 303 assertions` PASS.

### [2026-11-29 19:42] Fase D2 — Sinkronisasi Dokumentasi & Finalisasi (sigapp-docs)
- **Verifikasi `ModuleCatalog.php` & `module:sync`:**
  - `app/Libraries/ModuleManager/ModuleCatalog.php` terverifikasi memuat `'Keuangan/TagihanAllocationService.php'` (`services`), `'Keuangan/LogPembayaranTagihanRepository.php'` (`repositories`), `'LogPembayaranTagihanModel.php'` (`models`), `'tagihan-bayar-modal.css'` (`assets_css`), dan `'log_pembayaran_tagihan'` (`owner_tables`); `php -l app/Libraries/ModuleManager/ModuleCatalog.php` bersih.
  - `php spark module:sync Keuangan` & `php spark module:sync Keuangan --check-only` sukses (`[SYNCED] Keuangan -> docs\modules\Keuangan\MODULE.md`, Readiness Score `100/100`).
- **Pembaruan `docs/modules/Keuangan/MODULE.md`:**
  - Inventori otomatis mencatat `log_pembayaran_tagihan`, `TagihanAllocationService.php` (7 public methods), `LogPembayaranTagihanRepository.php` (10 public methods), dan `LogPembayaranTagihanModel.php`.
  - Memperbarui seksi `## Key Functions` (`Api\Keuangan\PembayaranController`, `KeuanganService`, `PembayaranService`, `TagihanAllocationService`, `LogPembayaranTagihanRepository`, `LogPembayaranTagihanModel`, `list-tagihan.php`, `modal_bayar_tagihan.php`, `public/assets/css/tagihan-bayar-modal.css`, dan `public/assets/js/tagihan-bayar-modal.js`).
  - Memperbarui seksi `## Deprecated & Legacy Shims` (mencatat penghapusan switch manual UI `#sb_btn{id}` / `save_sb()` dari `tagihan-bayar-modal.js` & `modal_bayar_tagihan.php` sambil menjaga endpoint backend `/keuangan/save_sb` & `/api/keuangan/penagihan/save-sb` untuk backward-compatibility).
  - Menambahkan entri `- **2026-11-29 [\`FEATURE\`] — Alokasi Otomatis Pembayaran ke Tagihan (Opsi A):**` di bagian atas `## Change Log`.
- **Dokumen Global & Notifikasi:** `docs/MIGRATION_PROGRESS.md` dan `docs/modul-notifikasi.md` tidak diubah (sesuai aturan mode `FEATURE` dan tanpa perubahan trigger notifikasi).
- **Finalisasi Work Doc:** Status keseluruhan ditetapkan menjadi `COMPLETED`, seluruh fase berstatus `DONE`, dan Seksi 4 disinkronkan 100% dengan `git status --short`.

---

## 4. Ringkasan File Final
Sinkron 100% dengan output `git status --short`:
- **Modified (`M`):**
  - `app/Controllers/Api/Keuangan/PembayaranController.php`
  - `app/Libraries/ModuleManager/ModuleCatalog.php`
  - `app/Repositories/Keuangan/KeuanganRepository.php`
  - `app/Repositories/Keuangan/LogPembayaranRepository.php`
  - `app/Services/Keuangan/KeuanganService.php`
  - `app/Services/Keuangan/PembayaranService.php`
  - `app/Views/keuangan/list-tagihan.php`
  - `app/Views/keuangan/partials/modal_bayar_tagihan.php`
  - `docs/modules/Keuangan/MODULE.md`
  - `public/assets/js/tagihan-bayar-modal.js`
- **Untracked / New (`??`):**
  - `app/Database/Migrations/2026-11-29-000001_CreateLogPembayaranTagihanTable.php`
  - `app/Models/LogPembayaranTagihanModel.php`
  - `app/Repositories/Keuangan/LogPembayaranTagihanRepository.php`
  - `app/Services/Keuangan/TagihanAllocationService.php`
  - `docs/2026-11-29-alokasi-otomatis-pembayaran-tagihan.md`
  - `public/assets/css/tagihan-bayar-modal.css`
  - `tests/database/PembayaranTagihanAllocationTest.php`
