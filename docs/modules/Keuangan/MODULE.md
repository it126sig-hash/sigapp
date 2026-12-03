# Module: Keuangan

**Status:** `REFACTORED`  
**Readiness Score:** `100/100`  
**Last Synced:** `2026-12-03 09:47:19` @ `6a3d481`  

## Purpose
Sentralisasi finansial: Cash-In penagihan & pembayaran, Cash-Out subkon & operasional, SPP, bank KPR, pajak, dan ledger kas.

## Out of scope
- Hal-hal di luar tanggung jawab domain Keuangan.

## Invariants
- Modul lain tidak boleh memanipulasi tabel pemilik secara langsung.
- Perubahan finansial/status harus diverifikasi di level Service.

## Database Tables
### Owner Table(s)
- `keuangan` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `log_pembayaran` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `log_pembayaran_tagihan` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `finance_ledger` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `bank_kpr_disbursement` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `list_bank` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `cashout` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `cashout_alokasi` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `cashout_source` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `coa` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `coa_item_default` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `cashout_subkon` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `cashout_subkon_detail` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `cashout_subkon_detail_allocation` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `cashout_subkon_history` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `cashout_subkon_kavling` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `cashout_subkon_payment` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `list_cashout` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `riwayat_pencairan_jaminan` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `riwayat_pencairan_jaminan_detail` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `dana_jaminan_history` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `dana_akad` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `pencairan_akad_plan` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `pencairan_akad_item` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `pencairan_akad_batch` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `pencairan_akad_pengajuan` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `pencairan_akad_pengajuan_detail` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `pencairan_akad_payment` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `pencairan_akad_payment_detail` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `invoice_log` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `invoice_status_log` *(akses tulis eksklusif hanya untuk modul Keuangan)*
- `mkdt_booking_payment` *(akses tulis eksklusif hanya untuk modul Keuangan)*

### Shared Tables (Dibaca dari modul lain)
- `mkdt`
- `kavling`

## Contracts
### A. Public HTTP Endpoints & Routes Inventory
| Method | URI / Pattern | Tipe | Handler | Status Migrasi | Target API / Catatan |
|---|---|---|---|---|---|
| `GET` | `/riwayat-bayar` | `Explicit` | `\App\Controllers\Web\Keuangan\TagihanController::riwayatBayarIndex` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/tagihan/list` | `Explicit` | `\App\Controllers\Web\Keuangan\TagihanController::listTagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/ambilsatu` | `Explicit` | `TagihanController::getByID` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/riwayat/ambilsatu` | `Explicit` | `TagihanController::getRiwayatByID` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/turunkpr` | `Explicit` | `TagihanController::tambahTurunKPR` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/hapusturunkpr` | `Explicit` | `TagihanController::hapusTurunKPR` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/hapus` | `Explicit` | `TagihanController::hapus` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/void` | `Explicit` | `TagihanController::voidTagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/unvoid` | `Explicit` | `TagihanController::unvoidTagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/save` | `Explicit` | `TagihanController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/jatuhtempo` | `Explicit` | `TagihanController::getAllJatuhTempo` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/riwayat-bayar/ambil` | `Explicit` | `TagihanController::getRiwayatBayar` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/list/ambil` | `Explicit` | `TagihanController::getListTagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/list/ambil-grouped` | `Explicit` | `TagihanController::getListTagihanGrouped` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/list/detail` | `Explicit` | `TagihanController::getListTagihanDetail` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/list/export-excel` | `Explicit` | `TagihanController::exportExcelTagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/tagihan/list/ambil-riwayat-surat` | `Explicit` | `TagihanController::getListRiwayatSurat` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/tagihan/meta` | `Explicit` | `TagihanController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tagihan/export-excel` | `Explicit` | `TagihanController::exportExcelTagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tagihan/save` | `Explicit` | `TagihanController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tagihan/hapus` | `Explicit` | `TagihanController::hapus` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tagihan/turunkpr` | `Explicit` | `TagihanController::tambahTurunKPR` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tagihan/hapusturunkpr` | `Explicit` | `TagihanController::hapusTurunKPR` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tagihan/void` | `Explicit` | `TagihanController::voidTagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tagihan/unvoid` | `Explicit` | `TagihanController::unvoidTagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/danaakad/list/ambilsatu` | `Explicit` | `\App\Controllers\Api\Keuangan\TagihanController::getListTagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/tagihan/meta` | `Explicit` | `TagihanController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/pembayaran/meta` | `Explicit` | `PembayaranController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/pembayaran/simpan` | `Explicit` | `PembayaranController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/pembayaran/hapus` | `Explicit` | `PembayaranController::removeLP` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/pembayaran/recalculate/(:num)` | `Explicit` | `PembayaranController::recalculateSummary/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/pembayaran/recalculate` | `Explicit` | `PembayaranController::recalculateSummary` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/pembayaran/simpan` | `Explicit` | `\App\Controllers\Api\Keuangan\PembayaranController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/pembayaran/hapus` | `Explicit` | `\App\Controllers\Api\Keuangan\PembayaranController::removeLP` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/pembayaran/meta` | `Explicit` | `PembayaranController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/pembayaran/hitungulang` | `Explicit` | `\App\Controllers\Api\Keuangan\PembayaranController::recalculateSummary` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/print/spptb` | `Explicit` | `PrintController::printSpptb` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/print/kuitansi` | `Explicit` | `PrintController::printKuitansi` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/pembayaran/kuitansi/cetak` | `Explicit` | `\App\Controllers\Web\Keuangan\PrintController::printPembayaran` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/pembayaran/kuitansi-um/cetak` | `Explicit` | `\App\Controllers\Web\Keuangan\PrintController::printPembayaranUm` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/print_tagihan` | `Explicit` | `\App\Controllers\Web\Keuangan\PrintController::printTagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/hasil-akad/export-template` | `Explicit` | `PrintController::exportTemplateHasilAkad` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/jatuhtempo/get` | `Explicit` | `\App\Controllers\Api\Keuangan\BankKprDisbursementController::getJatuhTempo` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-bank/get` | `Explicit` | `\App\Controllers\Api\Keuangan\BankKprDisbursementController::getData` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-bank/save` | `Explicit` | `\App\Controllers\Api\Keuangan\BankKprDisbursementController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-bank/void/(:num)` | `Explicit` | `\App\Controllers\Api\Keuangan\BankKprDisbursementController::void/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/pencairan-bank/meta` | `Explicit` | `BankKprDisbursementController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/hasil-akad/list` | `Explicit` | `\App\Controllers\Web\Keuangan\PencairanAkadController::listHasilAkad` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/hasil-akad/export-template` | `Explicit` | `\App\Controllers\Web\Keuangan\PencairanAkadController::exportTemplate` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/hasil-akad/import` | `Explicit` | `\App\Controllers\Web\Keuangan\PencairanAkadController::importForm` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/pencairan-akad/meta` | `Explicit` | `PencairanAkadController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/hasil-akad/import` | `Explicit` | `PencairanAkadController::import` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pencairan-akad/plan/save-retensi` | `Explicit` | `PencairanAkadController::saveRetensi` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pencairan-akad/plan/save-tenor` | `Explicit` | `PencairanAkadController::saveTenor` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pencairan-akad/pengajuan/store` | `Explicit` | `PencairanAkadController::storePengajuan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pencairan-akad/pencairan/store` | `Explicit` | `PencairanAkadController::cairkan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pencairan-akad/payment/void` | `Explicit` | `PencairanAkadController::voidPayment` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pencairan-akad/void` | `Explicit` | `PencairanAkadController::void` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/pencairan-akad/history/(:num)` | `Explicit` | `PencairanAkadController::history/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pencairan-akad/batch/pengajuan/store` | `Explicit` | `PencairanAkadController::postStoreBatchPengajuan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pencairan-akad/batch/pencairan/store` | `Explicit` | `PencairanAkadController::postCairkanBatch` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/pencairan-akad/batch/void` | `Explicit` | `PencairanAkadController::postVoidBatch` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/pencairan-akad/batch/history/(:num)` | `Explicit` | `PencairanAkadController::getBatchHistory/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/get` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::get` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/plan/save-retensi` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::saveRetensi` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/plan/save-tenor` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::saveTenor` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/pengajuan/store` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::storePengajuan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/pencairan/store` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::cairkan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/payment/list` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::listPayment` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/payment/void` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::voidPayment` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/void` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::void` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/pencairan-akad/history/(:num)` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::history/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/batch/list` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::postBatchList` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/batch/eligible-kavling` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::postEligibleKavling` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/batch/pengajuan/store` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::postStoreBatchPengajuan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/batch/detail` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::postBatchDetail` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/batch/pencairan/store` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::postCairkanBatch` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/pencairan-akad/batch/void` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::postVoidBatch` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/pencairan-akad/batch/history/(:num)` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::getBatchHistory/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/hasil-akad/list/ambil-grouped` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::getListGrouped` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/hasil-akad/list/detail` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::getListDetail` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/hasil-akad/import` | `Explicit` | `\App\Controllers\Api\Keuangan\PencairanAkadController::import` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/danaakad/getbyid` | `Explicit` | `\App\Controllers\Api\Keuangan\DanaJaminanController::getByID` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/getDanaAkad` | `Explicit` | `\App\Controllers\Api\Keuangan\DanaJaminanController::getDanaAkad` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/saveDanaAkad` | `Explicit` | `\App\Controllers\Api\Keuangan\DanaJaminanController::saveDanaAkad` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/dana-jaminan/meta` | `Explicit` | `DanaJaminanController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/pencairan` | `Explicit` | `DanaJaminanController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/pencairan/list/(:num)` | `Explicit` | `DanaJaminanController::list/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/pencairan/store` | `Explicit` | `DanaJaminanController::store` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/pencairan/cairkan/(:num)` | `Explicit` | `DanaJaminanController::cairkan/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/pencairan/history/(:num)` | `Explicit` | `DanaJaminanController::history/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/pencairan/toggle/(:num)` | `Explicit` | `DanaJaminanController::toggleStatus/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/pencairan/download/(:num)` | `Explicit` | `DanaJaminanController::download/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/cashout/ambil` | `Explicit` | `\App\Controllers\Api\Keuangan\CashOutController::getByIDKavling` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/cashout/listitem/ambil` | `Explicit` | `\App\Controllers\Api\Keuangan\CashOutController::getListItem` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/cashout/delete` | `Explicit` | `\App\Controllers\Api\Keuangan\CashOutController::delete` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/cashout/save` | `Explicit` | `\App\Controllers\Api\Keuangan\CashOutController::insert` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/cashout/meta` | `Explicit` | `CashOutController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/cashout/kavling` | `Explicit` | `\App\Controllers\Web\Keuangan\Cashout\CashoutKavlingController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/cashout-kavling/meta` | `Explicit` | `Cashout\CashoutKavlingController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/kavling/list` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutKavlingController::getDataTables` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/kavling/detail-list` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutKavlingController::getDetailList` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/cashout/subkon` | `Explicit` | `\App\Controllers\Web\Keuangan\Cashout\CashoutSubkonController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/cashout-subkon/meta` | `Explicit` | `Cashout\CashoutSubkonController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/cashout-subkon/save` | `Explicit` | `Cashout\CashoutSubkonController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/cashout-subkon/kontrabon` | `Explicit` | `Cashout\CashoutSubkonController::catatKontrabon` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/cashout-subkon/ajukan-spp` | `Explicit` | `Cashout\CashoutSubkonController::ajukanSppBatch` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/cashout-subkon/ajukan-direksi` | `Explicit` | `Cashout\CashoutSubkonController::ajukanDireksi` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/cashout-subkon/revert-status` | `Explicit` | `Cashout\CashoutSubkonController::revertStatus` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/cashout-subkon/close` | `Explicit` | `Cashout\CashoutSubkonController::closeContract` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/cashout-subkon/replace-subkon` | `Explicit` | `Cashout\CashoutSubkonController::replaceSubkon` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/subkon/list` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutSubkonController::getDataTables` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/subkon/detail-list` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutSubkonController::getDetailList` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/subkon/ambil` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutSubkonController::get` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/subkon/save` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutSubkonController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/subkon/turun-jatuh-tempo` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutSubkonController::turunJatuhTempo` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/subkon/ajukan-spp` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutSubkonController::ajukanSPP` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/subkon/history` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutSubkonController::getHistory` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/subkon/ajukan-pencairan` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutSubkonController::ajukanPencairan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/cashout/subkon/pembayaran` | `Explicit` | `\App\Controllers\Api\Keuangan\Cashout\CashoutSubkonController::pembayaran` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/list_bank/index` | `Explicit` | `\App\Controllers\Web\Keuangan\BankController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/list_bank` | `Explicit` | `\App\Controllers\Web\Keuangan\BankController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/listbank` | `Explicit` | `\App\Controllers\Web\Keuangan\BankController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/bank/meta` | `Explicit` | `BankController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/bank/ambil` | `Explicit` | `BankController::ambil` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/bank/list` | `Explicit` | `BankController::list` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/bank/ambilsatu` | `Explicit` | `BankController::ambilSatu` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/bank/simpan` | `Explicit` | `BankController::simpan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/bank/hapus` | `Explicit` | `BankController::hapus` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/booking/verifikasi` | `Explicit` | `BookingPaymentController::verify` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/booking/batal-verifikasi` | `Explicit` | `BookingPaymentController::unverify` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tagihan/booking/verifikasi` | `Explicit` | `BookingPaymentController::verify` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tagihan/booking/batal-verifikasi` | `Explicit` | `BookingPaymentController::unverify` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/tagihan/booking/terverifikasi` | `Explicit` | `BookingPaymentController::verifiedList` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/laporan/cash-in` | `Explicit` | `\App\Controllers\Web\Keuangan\CashInReportController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/laporan/cash-in/meta` | `Explicit` | `CashInReportController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/laporan/cash-in/summary` | `Explicit` | `CashInReportController::summary` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/laporan/cash-in/detail` | `Explicit` | `CashInReportController::detail` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/laporan/hasil-akad` | `Explicit` | `\App\Controllers\Web\Keuangan\HasilAkadReportController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/laporan/hasil-akad/meta` | `Explicit` | `HasilAkadReportController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/laporan/hasil-akad/summary` | `Explicit` | `HasilAkadReportController::summary` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/laporan/hasil-akad/detail` | `Explicit` | `HasilAkadReportController::detail` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/direksi/tagihan` | `Explicit` | `\App\Controllers\Web\Keuangan\DireksiController::tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/direksi/export_xlsx` | `Explicit` | `\App\Controllers\Web\Keuangan\DireksiController::export_xlsx` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/direksi/export_xlsx` | `Explicit` | `\App\Controllers\Web\Keuangan\DireksiController::export_xlsx` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/direksi/meta` | `Explicit` | `DireksiController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/direksi/get_data_by_id` | `Explicit` | `\App\Controllers\Api\Keuangan\DireksiController::get_data_by_id` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/direksi/save` | `Explicit` | `\App\Controllers\Api\Keuangan\DireksiController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/direksi/get_pending_tagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\DireksiController::get_pending_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/direksi/get_pending_tagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\DireksiController::get_pending_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/direksi/get_my_signature` | `Explicit` | `\App\Controllers\Api\Keuangan\DireksiController::get_my_signature` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/direksi/get_my_signature` | `Explicit` | `\App\Controllers\Api\Keuangan\DireksiController::get_my_signature` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/direksi/sign_tagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\DireksiController::sign_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/direksi/get_history_tagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\DireksiController::get_history_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/direksi/get_history_tagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\DireksiController::get_history_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/direksi/reject_tagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\DireksiController::reject_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/download_penagihan` | `Explicit` | `\App\Controllers\Web\Keuangan\PenagihanController::download_penagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/doPrint` | `Explicit` | `\App\Controllers\Web\Keuangan\PenagihanController::doPrint` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/doPrint` | `Explicit` | `\App\Controllers\Web\Keuangan\PenagihanController::doPrint` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/penagihan/meta` | `Explicit` | `PenagihanController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/penagihan/isi-tagihan` | `Explicit` | `PenagihanController::isi_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/penagihan/save-sb` | `Explicit` | `PenagihanController::save_sb` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/penagihan/save` | `Explicit` | `PenagihanController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/penagihan/simpan` | `Explicit` | `PenagihanController::simpan_penagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/penagihan/update-status` | `Explicit` | `PenagihanController::update_status_penagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/kopsurat/simpan` | `Explicit` | `PenagihanController::simpan_kopsurat` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/kopsurat/hapus` | `Explicit` | `PenagihanController::hapus_kopsurat` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/isi_tagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::isi_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/save_sb` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::save_sb` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/save` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/get_tagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::get_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/get_tagihan/(:segment)` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::get_tagihan/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/get_riwayat_tagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::get_riwayat_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/get_riwayat_tagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::get_riwayat_tagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/simpan_penagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::simpan_penagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/update_status_penagihan` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::update_status_penagihan` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/get_kopsurat_list` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::get_kopsurat_list` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/get_kopsurat_list` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::get_kopsurat_list` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/get_kopsurat_detail` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::get_kopsurat_detail` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/get_kopsurat_detail` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::get_kopsurat_detail` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/simpan_kopsurat` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::simpan_kopsurat` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/keuangan/hapus_kopsurat` | `Explicit` | `\App\Controllers\Api\Keuangan\PenagihanController::hapus_kopsurat` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/coa` | `Explicit` | `\App\Controllers\Web\Keuangan\CoaController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/coa/meta` | `Explicit` | `CoaController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/coa/list` | `Explicit` | `CoaController::list` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/coa/save` | `Explicit` | `CoaController::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/coa/toggle-active` | `Explicit` | `CoaController::toggleActive` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/coa/import-preview` | `Explicit` | `CoaController::importPreview` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/coa/import-commit` | `Explicit` | `CoaController::importCommit` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/coa/item-default/save` | `Explicit` | `CoaController::saveItemDefault` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/sumber-pembayaran` | `Explicit` | `\App\Controllers\Web\Keuangan\SumberPembayaranController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/sumber-pembayaran/meta` | `Explicit` | `SumberPembayaranController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/sumber-pembayaran/detail` | `Explicit` | `SumberPembayaranController::detail` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/cashout` | `Explicit` | `\App\Controllers\Web\Keuangan\Cashout\CashoutController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/cashout-v2/meta` | `Explicit` | `Cashout\CashoutV2Controller::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/cashout-v2/detail/(:num)` | `Explicit` | `Cashout\CashoutV2Controller::detail/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/cashout-v2/save` | `Explicit` | `Cashout\CashoutV2Controller::save` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/cashout-v2/update-coa/(:num)` | `Explicit` | `Cashout\CashoutV2Controller::updateCoa/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `POST` | `/api/keuangan/cashout-v2/void/(:num)` | `Explicit` | `Cashout\CashoutV2Controller::void/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/cashout-v2/kavling-options` | `Explicit` | `Cashout\CashoutV2Controller::kavlingOptions` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/cashout-v2/kavling/(:num)` | `Explicit` | `Cashout\CashoutV2Controller::kavlingContext/$1` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/keuangan/laporan-cashout` | `Explicit` | `\App\Controllers\Web\Keuangan\CashoutReportController::index` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |
| `GET` | `/api/keuangan/laporan-cashout/meta` | `Explicit` | `CashoutReportController::meta` | 🟢 MIGRATED | Endpoint terstruktur di Api/Web |

### B. Public PHP Services (Backend Contract Antar-Modul)
#### `KeuanganService.php`
- `simpanIsiTagihan($request, int $actorId)`
- `simpanDanaAkad($request, int $actorId)`
- `simpanInvoice($request, int $actorId)`
- `updateSudahDibayar($request)`
- `syncTagihan(int $idMkdt, array $um, int $actorId)`
- `synchronizeLunasStatus(int $idMkdt)`
- `getListTagihan($request, $status = null)`
- `getListTagihanJatuhTempoGrouped($request)`
- `getListTagihanGrouped($request)`
- `getListTagihanJatuhTempoDetail(int $idMkdt)`
- `getListTagihanDetail(int $idMkdt, $statusLunas = null)`
- `getTagihanById($id_mkdt, $isTurunKPR = false)`
- `getRiwayatBayarById($id_mkdt)`
- `getTotalBayarById($id_mkdt)`
- `getPaidItemSummaryById($id_mkdt)`
- `getRiwayatBayarWithDetailById($id_mkdt)`
- `getRiwayatBayar($request)`
- `getListRiwayatSurat($request)`
- `getAllJatuhTempo($id_proyek)`
- `deleteTagihan(int $idKeuangan, int $actorId)`
- `voidTagihan(int $idKeuangan, string $reason, int $actorId)`
- `unvoidTagihan(int $idKeuangan, int $actorId)`
- `insert($data)`
- `delete($id)`
- `hapusTurunKPR($id)`
- `tambahTurunKPR($data)`
- `hasTurunKPR(int $id_mkdt)`
- `format_tgl($tgl)`
- `is_active($id, $texts, $textf)`
- `exportExcelTagihan($request)`
- `getRiwayatTagihan($request)`
- `simpanPenagihan($request, int $actorId)`
- `updateStatusPenagihan($request, int $actorId)`
- `getListItemKeuangan()`
- `getClusterJalanOptions(?int $idProyek)`
- `getTagihanBundle(int $idMkdt, bool $includeLog = true)`
- `formatBiayaMkdt($mkdt)`
- `saveTagihan($request, int $actorId)`
- `getJatuhTempoByProyek(?int $idProyek = null)`
- `getListTagihanRaw($request, $status = null, ?array $input = null)`
- `getListTagihanGroupedRaw($request, ?array $input = null)`
- `getRiwayatBayarRaw($request, ?array $input = null)`
- `getListRiwayatSuratRaw($request, ?array $input = null)`
- `setTanggalKirim($no_inv)`
#### `PembayaranService.php`
- `findProjectIdByMkdt(int $idMkdt)`
- `findProjectIdByPembayaran(int $idPembayaran)`
- `simpan($data)`
- `recalculateSummary($id_mkdt)`
- `recalculateAllSummaries()`
- `removeLP($request)`
- `getNotificationContextByMkdt(int $idMkdt)`
#### `TagihanAllocationService.php`
- `cleanNumeric(mixed $value)`
- `getTagihanWithBalances(int $idMkdt)`
- `resolveAllocations(int $idMkdt, float $nominalBayar, array $manualAllocations = [], array $preferredIds = [], string $mode = 'auto')`
- `persistAllocations(int $idPembayaran, int $idMkdt, array $allocations, ?int $actorId = null)`
- `removeAllocationsByPembayaran(int $idPembayaran, int $idMkdt)`
- `syncSudahDibayar(int $idMkdt)`
- `assertKeuanganMutable(int $idKeuangan)`
#### `FinanceLedgerService.php`
- `recordIncomeFromLogPembayaran(int $idPembayaran, ?int $actorId = null)`
- `voidByLogPembayaran(int $idPembayaran, ?int $actorId = null)`
- `recordIncomeFromDanaJaminan(int $idDanaAkad, int $idMkdt, ?int $actorId = null)`
- `voidByDanaJaminan(int $idDanaAkad, ?int $actorId = null)`
- `recordIncomeFromBankKprDisbursement(int $idDisbursement, ?int $actorId = null)`
- `voidByBankKprDisbursement(int $idDisbursement, ?int $actorId = null)`
- `recordIncomeFromPencairanAkadPaymentDetail(int $idPaymentDetail, ?int $actorId = null)`
- `voidByPencairanAkadPaymentDetail(int $idPaymentDetail, ?int $actorId = null)`
- `recordExpenseFromCashoutSubkonDetail(int $idCashoutSubkonDetail, ?int $actorId = null)`
- `recordExpenseFromBayarProduksi(int $idBayarProduksi, ?int $actorId = null)`
- `voidByBayarProduksi(int $idBayarProduksi, ?int $actorId = null)`
- `recordExpenseFromCashout(int $idCashout, ?int $actorId = null)`
- `voidByCashout(int $idCashout, ?int $actorId = null)`
- `syncExpensesFromPajak(int $idPajak, ?int $actorId = null)`
- `getTotalIncome(array $filters = [])`
- `getTotalExpense(array $filters = [])`
- `getTotalIncomeByMkdt(int $idMkdt)`
- `getTotalIncomeByKavling(int $idKavling)`
- `getTotalIncomeByDateRange(string $dateFrom, string $dateTo)`
#### `BankKprDisbursementService.php`
- `getData(int $idMkdt, int $idKavling)`
- `save($request, int $actorId)`
- `void(int $id, $request, int $actorId)`
- `getBanksList()`
- `canUserManage()`
#### `BankService.php`
- `getAllActive()`
- `getList(?string $search = null)`
- `getOne(int $id)`
- `simpan(array $data, ?int $id = null)`
- `hapus(int $id)`
#### `BookingPaymentService.php`
- `findProjectIdByMkdt(int $idMkdt)`
- `assertEditable(int $idMkdt, float $nominal, ?string $tanggal)`
- `synchronize(int $idMkdt, ?int $actorId = null)`
- `verify(int $idMkdt, int $actorId, ?float $nominal = null, ?string $tanggal = null)`
- `unverify(int $idMkdt, int $actorId, string $reason)`
- `getVerifiedList(int $idProyek, array $filters, bool $canManage)`
- `assertMayDelete(int $paymentId)`
- `assertManualAllocationAllowed(int $idMkdt, array $allocations)`
- `getBooking(int $idMkdt)`
- `getInstallment(int $idMkdt)`
#### `BookingFeeMigrationService.php`
- `run()`
- `snapshot()`
#### `PencairanAkadService.php`
- `getData(int $idMkdt, int $idKavling)`
- `saveRetensi(array $post, int $actorId)`
- `saveTenor(array $post, int $actorId)`
- `storePengajuan($request, int $actorId, $lampiranFile = null)`
- `cairkan($request, int $actorId)`
- `listPayment(int $idPengajuan)`
- `voidPayment(int $idPayment, string $reason, int $actorId)`
- `void(int $idPengajuan, string $reason, int $actorId)`
- `exportTemplate(array $filter)`
- `templateColumns()`
- `importTanggalCair(string $csvPath, $lampiranFile, int $actorId)`
- `getListGrouped($request)`
- `getListGroupedRaw($request)`
- `getListDetail(int $idMkdt)`
- `getHistory(int $idKavling)`
- `findLockedMismatch(array $row, object $item)`
- `getListDajam()`
- `getClusterJalanOptions(int $idProyek)`
- `getMetaPayload(int $idProyek = 0)`
- `generateBatchNumber()`
- `syncBatchStatus(?int $idBatch, int $actorId)`
- `syncPlanStatus(?int $idPlan, int $actorId)`
- `getEligibleBatchKavling(array $idKavlings = [], int $idProyek = 0)`
- `storeBatchPengajuan(array $data, $lampiranFile, int $actorId)`
- `getBatchList($request)`
- `getBatchListRaw($request)`
- `getBatchDetail(int $idBatch)`
- `cairkanBatch(array $post, int $actorId)`
- `voidBatch(int $idBatch, string $reason, int $actorId)`
- `getBatchHistory(int $idBatch)`
#### `CashOutService.php`
- `getListItem(string $search = '')`
- `getListItemSelect2(string $search = '')`
- `getMetaPayload()`
- `getMetaV2(?int $idProyek = null)`
- `getListV2(array $filters = [], ?int $actorId = null)`
- `getDetailV2(int $id, ?int $actorId = null)`
- `getKavlingOptions(int $idProyek, array $filters = [])`
- `getKavlingContext(int $idKavling, ?int $actorId = null, ?bool $canAccessLampiran = null)`
- `getByIDKavling(int $idKavling)`
- `konsumenExistsForKavling(int|string $idKavling)`
- `formatBiayaMkdt(?object $mkdt)`
- `saveCashOutV2(array $input, ?UploadedFile $lampiranFile = null, ?int $userId = null)`
- `saveCashOut(array $input, ?int $userId = null)`
- `updateCashOutCoa(int $id, array $input, ?int $userId = null)`
- `voidCashOut(int $id, string $reason, ?int $userId = null)`
- `deleteCashOut(int $id, ?int $userId = null, string $reason = 'Dihapus melalui modal Cashout')`
#### `CashoutKavlingService.php`
- `getIndexData(?int $idProyek)`
- `getMetaPayload(?int $idProyek)`
- `getDataTables(array $var)`
- `getDataTablesRaw(array $var)`
- `getDetailList(int $idKavling, ?int $actorId = null, ?bool $canAccessLampiran = null)`
#### `CashoutSubkonService.php`
- `getIndexData()`
- `getMetaPayload(?int $idProyek = null)`
- `getDataTables(array $var)`
- `getDataTablesRaw(array $var, ?int $actorId = null)`
- `getDetailList(int $id_cashout_subkon, ?int $actorId = null)`
- `getCashoutSubkon(array $id_kavlings, ?int $id_cashout_subkon = null, ?int $actorId = null)`
- `saveCashoutSubkon($post, bool $requireFile = true, ?int $actorId = null)`
- `catatKontrabon(array $detailIds, ?string $tanggalJatuhTempo, ?string $beritaAcara = null, ?string $keterangan = null)`
- `turunJatuhTempo($id_detail, $tanggal_jatuh_tempo, $berita_acara = null)`
- `ajukanSppBatch(array $detailIds, ?string $sppNo, ?string $sppTgl = null)`
- `ajukanSPP($id_detail, $spp_no, $spp_tgl = null)`
- `ajukanDireksi(array $detailIds, ?string $pengajuanCairTgl = null, ?string $tglRencanaCair = null, ?string $sppNo = null, ?string $sppTgl = null)`
- `ajukanPencairan($id_detail, $spp_no = null, $spp_tgl = null, $pencairan_tgl = null, $tgl_rencana_cair = null)`
- `revertStatus(array $detailIds, ?string $alasan = null, ?array $userGroupIds = null)`
- `pembayaran($id_detail, $cek_no = null, $cek_tgl = null)`
- `syncDetailPaymentFromCashout(int $detailId, array $cashoutHeader, ?int $actorId = null)`
- `syncDetailRevertFromVoidCashout(int $detailId, array $cashoutHeader, string $reason = '', ?int $actorId = null)`
- `closeContract(int $idCashoutSubkon, string $alasan, ?int $actorId = null)`
- `replaceSubkon(int $idOldContract, array $post, ?int $actorId = null, $file = null)`
- `getHistory($id_cashout_subkon)`
- `cleanNumeric(mixed $value)`
- `num($number)`
#### `CashInReportService.php`
- `getAvailableYears(int $idProyek)`
- `getSummary(int $idProyek, int $yearA, ?int $yearB = null)`
- `getDetail(int $idProyek, array $request)`
- `monthLabel(int $month)`
#### `HasilAkadReportService.php`
- `getAvailableYears(int $idProyek)`
- `getSummary(int $idProyek, int $yearA, ?int $yearB = null)`
- `getDetail(int $idProyek, array $request)`
#### `PrintService.php`
- `printSpptb(int $idKavling, int $idMkdt, int $idProyek)`
- `printKuitansi($var)`
- `printKuitansiUm($var)`
- `printTagihan(string $noInv, int $actorId)`
- `renderKuitansiBinary(int $idPembayaran, ?int $idMkdt = null, ?int $idProyek = null)`
- `renderKuitansiUmBinary(int $idPembayaran, ?int $idMkdt = null, ?int $idProyek = null)`
- `renderTagihanBinary(string $noInv, int $actorId, ?int $idMkdt = null)`
- `exportPBataloskonPdf($id_proyek, $id_cluster, $id_jalan, ?string $progressToken = null)`
- `exportPoskonPdf($id_proyek, $id_cluster, $id_jalan, $status, array $filters = [], ?string $progressToken = null)`
- `exportPoskonXlsx($id_proyek, $id_cluster, $id_jalan, $status, array $filters = [], ?string $progressToken = null)`
#### `DanaJaminanService.php`
- `getData(int $idMkdt, int $idKavling)`
- `saveDanaAkad($request, int $actorId)`
- `listPengajuan(int $idKavling)`
- `storePengajuan($request, int $actorId)`
- `cairkanPengajuan(int $idPengajuan, $request, int $actorId)`
- `getHistory(int $idKavling)`
- `rejectLegacyToggle()`
- `getListDajam()`
- `getMetaPayload()`
- `getDownloadFile(int $idPengajuan)`
- `getDanaAkadDetail(int $idMkdt, int $idKavling = 0)`
#### `DireksiService.php`
- `getMetaPayload(?int $activeProjectId = null)`
- `getDiskresiData(int $idKavling, ?int $actorId = null)`
- `saveDiskresi(int $idKavling, array $postData, int $actorId)`
- `exportXlsx(string $tableHtml)`
- `getPendingTagihan()`
- `getHistoryTagihan()`
- `getMySignature(int $userId)`
- `signTagihan(string $noInv, string $password, string $signatureMethod, string $signatureData, int $userId)`
- `rejectTagihan(string $noInv, string $alasan, string $password, int $userId)`
#### `PenagihanService.php`
- `getMetaPayload(?int $activeProjectId = null)`
- `isiTagihan($request, ?int $actorId)`
- `saveSudahDibayar($request)`
- `saveLegacyPayment(array $input, ?int $actorId)`
- `getTagihanBundle(int $idMkdt, ?string $mode = null)`
- `getRiwayatTagihan(?int $idMkdt = null, ?string $noInv = null)`
- `simpanPenagihan(array $input, int $actorId)`
- `updateStatusPenagihan(array $input, int $actorId)`
- `getKopsuratList()`
- `getKopsuratDetail(int $id)`
- `simpanKopsurat(array $postData, $fileKop = null)`
- `hapusKopsurat(int $id)`
- `streamDownloadPenagihan(string $noInv)`
- `renderPenagihanBinary(string $noInv)`
- `streamDoPrintPdf(array $input, int $actorId)`
- `getPost(?string $index = null)`
- `getGet(?string $index = null)`
- `getVar(?string $index = null)`
#### `CoaService.php`
- `getMetaPayload(?int $idProyek = null)`
- `listCoa(int $idProyek, array $filters = [])`
- `saveCoa(array $input, int $actorId)`
- `toggleActive(int $id, int $actorId)`
- `saveItemDefault(int $idProyek, int $idItemCashout, ?int $idCoa)`
- `parseExcelFile(string $filePath)`
- `commitImport(int $idProyek, string $filePath, int $actorId)`
#### `CashoutReportService.php`
- `getMetaPayload(?int $idProyek = null)`
- `getPerCoaReport(array $filters = [])`
- `getKavlingVsUmumReport(array $filters = [])`
- `getBelumDicashoutReport(array $filters = [])`
- `getTransaksiListPaginated(array $filters = [], int $page = 1, int $perPage = 10, ?int $actorId = null)`
#### `SourceAdapterInterface.php`
- `getSourceType()`
- `getDepartmentCode()`
- `getDepartmentLabel()`
- `fetchList(array $filters = [])`
- `findOne(int $sourceId)`
- `findMany(array $sourceIds)`
#### `ProduksiSourceAdapter.php`
- `getSourceType()`
- `getDepartmentCode()`
- `getDepartmentLabel()`
- `fetchList(array $filters = [])`
- `findOne(int $sourceId)`
- `findMany(array $sourceIds)`
#### `SubkonSourceAdapter.php`
- `getSourceType()`
- `getDepartmentCode()`
- `getDepartmentLabel()`
- `fetchList(array $filters = [])`
- `findOne(int $sourceId)`
- `findMany(array $sourceIds)`
#### `PajakSourceAdapter.php`
- `getSourceType()`
- `getDepartmentCode()`
- `getDepartmentLabel()`
- `getSourceLabel()`
- `fetchList(array $filters = [])`
- `findOne(int $sourceId)`
- `findMany(array $sourceIds)`
#### `SumberPembayaranService.php`
- `getAdapter(string $sourceType)`
- `getMetaPayload(?int $idProyek = null)`
- `listSources(array $filters = [])`
- `getSourceDetail(string $sourceType, int $sourceId)`
- `hasActiveCashoutLink(string $sourceType, int $sourceId)`

## File Inventory
### Controllers (33)
- `app/Controllers/Web/Keuangan/TagihanController.php` (36 baris, 2 public methods: `listTagihan()`, `riwayatBayarIndex()`)
- `app/Controllers/Api/Keuangan/TagihanController.php` (386 baris, 16 public methods: `meta()`, `getByID()`, `getRiwayatByID()`, `hapusTurunKPR()`, `tambahTurunKPR()`, `hapus()`, `voidTagihan()`, `unvoidTagihan()`, `save()`, `getListTagihan($status = null)`, `getListTagihanGrouped()`, `exportExcelTagihan()`, `getListTagihanDetail()`, `getRiwayatBayar()`, `getListRiwayatSurat()`, `getAllJatuhTempo()`)
- `app/Controllers/Api/Keuangan/PembayaranController.php` (309 baris, 5 public methods: `meta()`, `getByID($idMkdt = null)`, `save()`, `removeLP()`, `recalculateSummary($idMkdt = null)`)
- `app/Controllers/Web/Keuangan/PrintController.php` (124 baris, 5 public methods: `printSpptb()`, `printKuitansi()`, `printPembayaran()`, `printPembayaranUm()`, `printTagihan()`)
- `app/Controllers/Api/Keuangan/PrintController.php` (265 baris, 5 public methods: `kuitansi($id = null)`, `kuitansiUm($id = null)`, `tagihan($id = null)`, `penagihan(...$segments)`, `exportTemplateHasilAkad()`)
- `app/Controllers/Api/Keuangan/BankKprDisbursementController.php` (121 baris, 5 public methods: `meta()`, `getJatuhTempo()`, `getData()`, `save()`, `void($id = null)`)
- `app/Controllers/Web/Keuangan/PencairanAkadController.php` (60 baris, 3 public methods: `listHasilAkad()`, `importForm()`, `exportTemplate()`)
- `app/Controllers/Api/Keuangan/PencairanAkadController.php` (348 baris, 20 public methods: `meta()`, `get()`, `saveRetensi()`, `saveTenor()`, `storePengajuan()`, `cairkan()`, `listPayment()`, `voidPayment()`, `void()`, `history($id_kavling = null)`, `getListGrouped()`, `getListDetail()`, `import()`, `postBatchList()`, `postEligibleKavling()`, `postStoreBatchPengajuan()`, `postBatchDetail()`, `postCairkanBatch()`, `postVoidBatch()`, `getBatchHistory($id = null)`)
- `app/Controllers/Api/Keuangan/DanaJaminanController.php` (172 baris, 11 public methods: `meta()`, `index()`, `list($id_kavling = null)`, `store()`, `cairkan($id_pengajuan = null)`, `history($id_kavling = null)`, `toggleStatus($id_pengajuan = null)`, `download($id_pengajuan = null)`, `getByID()`, `getDanaAkad()`, `saveDanaAkad()`)
- `app/Controllers/Api/Keuangan/CashOutController.php` (221 baris, 6 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `meta()`, `getListItem()`, `getByIDKavling()`, `insert()`, `delete($id = null)`)
- `app/Controllers/Web/Keuangan/Cashout/CashoutKavlingController.php` (49 baris, 2 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `index()`)
- `app/Controllers/Api/Keuangan/Cashout/CashoutKavlingController.php` (196 baris, 4 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `meta()`, `getDataTables()`, `getDetailList()`)
- `app/Controllers/Web/Keuangan/Cashout/CashoutSubkonController.php` (69 baris, 2 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `index()`)
- `app/Controllers/Api/Keuangan/Cashout/CashoutSubkonController.php` (560 baris, 17 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `meta()`, `getDataTables()`, `getDetailList()`, `get()`, `save()`, `catatKontrabon()`, `ajukanSppBatch()`, `ajukanDireksi()`, `revertStatus()`, `closeContract()`, `replaceSubkon()`, `turunJatuhTempo()`, `ajukanSPP()`, `ajukanPencairan()`, `pembayaran()`, `getHistory()`)
- `app/Controllers/Web/Keuangan/BankController.php` (28 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Keuangan/BankController.php` (165 baris, 6 public methods: `meta()`, `list()`, `ambil()`, `ambilSatu()`, `simpan()`, `hapus()`)
- `app/Controllers/Api/Keuangan/BookingPaymentController.php` (202 baris, 3 public methods: `verify()`, `unverify()`, `verifiedList()`)
- `app/Controllers/Web/Keuangan/CashInReportController.php` (51 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Keuangan/CashInReportController.php` (131 baris, 3 public methods: `meta()`, `summary()`, `detail()`)
- `app/Controllers/Web/Keuangan/HasilAkadReportController.php` (49 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Keuangan/HasilAkadReportController.php` (125 baris, 3 public methods: `meta()`, `summary()`, `detail()`)
- `app/Controllers/Web/Keuangan/DireksiController.php` (35 baris, 2 public methods: `tagihan()`, `export_xlsx()`)
- `app/Controllers/Api/Keuangan/DireksiController.php` (174 baris, 8 public methods: `meta()`, `get_data_by_id($st = null)`, `save()`, `get_pending_tagihan()`, `get_my_signature()`, `sign_tagihan()`, `get_history_tagihan()`, `reject_tagihan()`)
- `app/Controllers/Web/Keuangan/PenagihanController.php` (56 baris, 3 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `download_penagihan()`, `doPrint()`)
- `app/Controllers/Api/Keuangan/PenagihanController.php` (285 baris, 13 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `meta()`, `isi_tagihan()`, `save_sb()`, `save()`, `get_tagihan($id = null)`, `get_riwayat_tagihan()`, `simpan_penagihan()`, `update_status_penagihan()`, `get_kopsurat_list()`, `get_kopsurat_detail()`, `simpan_kopsurat()`, `hapus_kopsurat()`)
- `app/Controllers/Web/Keuangan/CoaController.php` (48 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Keuangan/CoaController.php` (236 baris, 7 public methods: `meta()`, `list()`, `save()`, `toggleActive()`, `importPreview()`, `importCommit()`, `saveItemDefault()`)
- `app/Controllers/Web/Keuangan/SumberPembayaranController.php` (48 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Keuangan/SumberPembayaranController.php` (131 baris, 3 public methods: `meta()`, `list()`, `detail()`)
- `app/Controllers/Web/Keuangan/Cashout/CashoutController.php` (51 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Keuangan/Cashout/CashoutV2Controller.php` (350 baris, 9 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `meta()`, `list()`, `detail($id = null)`, `save()`, `updateCoa($id = null)`, `void($id = null)`, `kavlingOptions()`, `kavlingContext($idKavling = null)`)
- `app/Controllers/Web/Keuangan/CashoutReportController.php` (51 baris, 1 public methods: `index()`)
- `app/Controllers/Api/Keuangan/CashoutReportController.php` (210 baris, 6 public methods: `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)`, `meta()`, `perCoa()`, `kavlingVsUmum()`, `belumDicashout()`, `transaksi()`)

### Services (25)
- `app/Services/Keuangan/KeuanganService.php` (2812 baris, 44 public methods)
- `app/Services/Keuangan/PembayaranService.php` (810 baris, 7 public methods)
- `app/Services/Keuangan/TagihanAllocationService.php` (343 baris, 7 public methods)
- `app/Services/Keuangan/FinanceLedgerService.php` (719 baris, 19 public methods)
- `app/Services/Keuangan/BankKprDisbursementService.php` (419 baris, 5 public methods)
- `app/Services/Keuangan/BankService.php` (52 baris, 5 public methods)
- `app/Services/Keuangan/BookingPaymentService.php` (483 baris, 10 public methods)
- `app/Services/Keuangan/BookingFeeMigrationService.php` (234 baris, 2 public methods)
- `app/Services/Keuangan/PencairanAkadService.php` (2677 baris, 30 public methods)
- `app/Services/Keuangan/CashOutService.php` (1864 baris, 16 public methods)
- `app/Services/Keuangan/Cashout/CashoutKavlingService.php` (422 baris, 5 public methods)
- `app/Services/Keuangan/Cashout/CashoutSubkonService.php` (2535 baris, 22 public methods)
- `app/Services/Keuangan/CashInReportService.php` (212 baris, 4 public methods)
- `app/Services/Keuangan/HasilAkadReportService.php` (199 baris, 3 public methods)
- `app/Services/Keuangan/PrintService.php` (1165 baris, 10 public methods)
- `app/Services/Keuangan/DanaJaminanService.php` (776 baris, 11 public methods)
- `app/Services/Keuangan/DireksiService.php` (393 baris, 9 public methods)
- `app/Services/Keuangan/PenagihanService.php` (1353 baris, 18 public methods)
- `app/Services/Keuangan/CoaService.php` (744 baris, 7 public methods)
- `app/Services/Keuangan/CashoutReportService.php` (375 baris, 5 public methods)
- `app/Services/Keuangan/SumberPembayaran/SourceAdapterInterface.php` (19 baris, 6 public methods)
- `app/Services/Keuangan/SumberPembayaran/ProduksiSourceAdapter.php` (205 baris, 6 public methods)
- `app/Services/Keuangan/SumberPembayaran/SubkonSourceAdapter.php` (720 baris, 6 public methods)
- `app/Services/Keuangan/SumberPembayaran/PajakSourceAdapter.php` (392 baris, 7 public methods)
- `app/Services/Keuangan/SumberPembayaran/SumberPembayaranService.php` (428 baris, 5 public methods)

### Repositories (20)
- `app/Repositories/Keuangan/KeuanganRepository.php` (678 baris, 14 public methods: `getTagihanById(int $idMkdt)`, `getTagihanTurunKPRById(int $idMkdt)`, `getAllJatuhTempo($id_proyek)`, `getLIKeu()`, `getClusterJalanOptions(int $idProyek)`, `getBelumLunasQuery()`, `getBelumLunasGroupedQuery()`, `getAllGroupedQuery()`, `getLunasGroupedQuery()`, `getListTagihanJatuhTempoDetailById(int $idMkdt)`, `getListTagihanDetailById(int $idMkdt)`, `getTagihanOnlyByID(int $idMkdt)`, `getJatuhTempoByProyek(?int $idProyek = null)`, `getRiwayatSuratQuery(int $idProyek, $idCluster = null, $idJalan = null, $statusTagihan = null)`)
- `app/Repositories/Keuangan/LogPembayaranRepository.php` (345 baris, 13 public methods: `getRiwayatBayarById(int $idMkdt)`, `getRiwayatBayarQuery($id_proyek, $id_cluster = null, $id_jalan = null)`, `getRiwayatBayarRawQuery($id_proyek, $id_cluster = null, $id_jalan = null, $tanggal_mulai = null, $tanggal_selesai = null)`, `getDetailsByPaymentIds(array $paymentIds)`, `softDeleteAndReturnIdMkdt($idPembayaran)`, `getRiwayatBayarByIdPembayran($id)`, `getDetailRiwayatBayarById(int $id_Pembayaran)`, `getTotalBayarByIdMkdt(int $id_Mkdt)`, `getPaidItemSummaryByIdMkdt(int $id_Mkdt)`, `getDetailRiwayatBayarByIdMkdt(int $id_Mkdt)`, `insertDetail($data)`, `hasRecentDuplicate(int $idMkdt, string $idKeuangan, $nominal, string $tanggalBayar, string $paymentType, int $seconds = 30)`, `getDistinctActiveMkdtIds()`)
- `app/Repositories/Keuangan/LogPembayaranTagihanRepository.php` (317 baris, 10 public methods: `getDb()`, `getPaidByKeuanganMapByMkdt(int $idMkdt)`, `getPaidByKeuanganIds(array $keuanganIds)`, `getActiveTagihanByMkdt(int $idMkdt)`, `getAllTagihanByMkdt(int $idMkdt)`, `getAllocationsByPaymentIds(array $paymentIds)`, `hasAllocationsForKeuangan(int $idKeuangan)`, `insertBatchAllocations(array $rows)`, `deleteByPembayaran(int $idPembayaran)`, `recalculateSudahDibayarByMkdt(int $idMkdt)`)
- `app/Repositories/Keuangan/PaymentSummaryRepository.php` (74 baris, 3 public methods: `updateCategory(int $idMkdt, string $kategori, float $amount)`, `setToZero(int $id_mkdt)`, `setCategory(int $idMkdt, string $kategori, float $value)`)
- `app/Repositories/Keuangan/FinanceLedgerRepository.php` (137 baris, 6 public methods: `findBySource(string $sourceType, int $sourceId)`, `upsertBySource(array $payload)`, `voidBySource(string $sourceType, int $sourceId, ?int $actorId = null)`, `voidBySourceDetail(string $sourceType, int $sourceDetailId, ?int $actorId = null)`, `sumIncome(array $filters = [])`, `sumExpense(array $filters = [])`)
- `app/Repositories/Keuangan/BookingPaymentRepository.php` (306 baris, 17 public methods: `findProjectIdByMkdt(int $idMkdt)`, `clearVerification(int $idMkdt)`, `findUsernameById(?int $userId)`, `getVerifiedList(int $idProyek, array $filters = [])`, `mkdt(int $id, bool $lock = false)`, `link(int $id, bool $lock = false)`, `owners(int $payment)`, `payment(int $id)`, `details(int $payment)`, `bookingRows(int $id, bool $deleted = false)`, `item(string $category, ?string $name = null)`, `write(string $table, array $data, array $where = [])`, `saveLink(int $id, ?int $payment, array $extra = [])`, `separateBookingSql(string $detail = 'lpd', string $item = 'kl')`, `effectiveCategorySql(string $detail = 'lpd', string $item = 'kl')`, `installmentSummary(int $id)`, `recalculate(int $id)`)
- `app/Repositories/Keuangan/PencairanAkadListRepository.php` (183 baris, 2 public methods: `buildListQuery(array $filters)`, `getSummary(array $filters, string $search = '')`)
- `app/Repositories/Keuangan/CashOutRepository.php` (1174 baris, 21 public methods: `getDb()`, `getListItem(string $search = '')`, `getListItemSelect2(string $search = '')`, `getKavlingDetail(int $idKavling)`, `hasKonsumenForKavling(int $idKavling)`, `getRiwayatBayarCashOutByIDKavling(int $id_kavling)`, `insertHeader(array $payload)`, `findRawById(int $id)`, `markVoid(int $id, array $payload)`, `updateCoaFields(int $id, array $payload)`, `syncLedgerProyekIfNull(int $idCashout, int $idProyek, ?int $actorId = null, ?string $updatedAt = null)`, `getListV2(array $filters = [])`, `getKavlingMetaMapByIds(array $kavlingIds)`, `findHeaderDetail(int $id)`, `getSourcesSummaryByCashoutIds(array $idCashouts)`, `getKavlingOptions(int $idProyek, array $filters = [])`, `getClusterJalanOptions(int $idProyek)`, `generateNextVoucherNumber(string $tanggalBayar)`, `resolveProjectIdByKavling(int $idKavling)`, `resolveProjectIdsByKavlings(array $idKavlings)`, `resolveProjectIdForCashout(int $idCashout)`)
- `app/Repositories/Keuangan/Cashout/CashoutKavlingRepo.php` (691 baris, 4 public methods: `getDataTables(array $var)`, `getClusterJalanOptions(?int $idProyek)`, `getDetailList(int $idKavling)`, `getCashoutRowsByKavling(int $idKavling)`)
- `app/Repositories/Keuangan/Cashout/CashoutSubkonRepo.php` (1442 baris, 32 public methods: `getSubkonByID(int $id_subkon)`, `getDataTables(array $var)`, `getQueueCounts(?int $idProyek = null)`, `getClusterJalanOptions(?int $idProyek)`, `getSubkonOptions()`, `getKavlingMetaMapByIds(array $kavlingIds)`, `getDetailsByCashoutSubkonIds(array $ids)`, `getDetailsByIds(array $detailIds)`, `hasActiveCashoutLink(int $idDetail)`, `getListCashoutKavling(array $id_kavlings, ?int $statusFilter = null)`, `findActiveContractConflictsByKavlings(array $idKavlings, ?int $excludeContractId = null)`, `getRelatedContractsByKavlings(array $idKavlings)`, `getContractChainInfo(int $idCashoutSubkon, ?int $replacedFromId = null)`, `getCashoutSubkonByID(int $id_cashout_subkon)`, `getKavlingSubkonByID(int $id_cashout_subkon)`, `getListItemDetailByIDCashoutsubkon(int $id_cashout_subkon)`, `upsertSubkon($id_subkon, array $data)`, `saveCashoutSubkon(array $data)`, `updateContract(int $id_cashout_subkon, array $data)`, `saveCashoutSubkonDetail(array $data, ?int $syncContractId = null)`, `getKavlingBySubkonId(int $id_cashout_subkon)`, `getDetailByID(int $id_detail)`, `updateDetail(int $id_detail, array $data)`, `saveHistory(int $id_cashout_subkon, string $keterangan, int $status, ?string $action = null, array $extraMetadata = [], ?int $actorId = null)`, `getDetailByCashoutSubkonID(int $id_cashout_subkon)`, `sortDetailsByTermin(array $rows)`, `syncAutomaticDetailAllocations(int $id_cashout_subkon, array $id_kavlings)`, `rebalanceDetailAllocationsForNominal(int $idDetail, float $newNominal, array $fallbackKavlingIds = [], ?int $actorId = null)`, `getAllocationsByDetailID(int $id_cashout_subkon_detail)`, `updateCashoutSubkonStatus(int $id_cashout_subkon, int $status)`, `saveCashoutSubkonKavling(array $data)`, `getHistoryByIDCashoutSubkon($id_cashout_subkon)`)
- `app/Repositories/Keuangan/CashInReportRepository.php` (233 baris, 4 public methods: `getAvailableYearBounds(int $idProyek)`, `getMonthlyPaymentTotals(int $idProyek, array $years)`, `getMonthlyAkadTotals(int $idProyek, array $years)`, `getDetailRows(int $idProyek, int $year, int $month, string $category, array $dataTable)`)
- `app/Repositories/Keuangan/HasilAkadReportRepository.php` (366 baris, 5 public methods: `getAvailableYearBounds(int $idProyek)`, `getMonthlyAkadTotals(int $idProyek, array $years)`, `getMonthlyPengajuanTotals(int $idProyek, array $years)`, `getMonthlyPaymentTotals(int $idProyek, array $years)`, `getDetailRows(int $idProyek, int $year, int $month, string $category, array $dataTable)`)
- `app/Repositories/Keuangan/SpptbRepository.php` (35 baris, 2 public methods: `getLatestByMkdtId(int $idMkdt, int $limit = 3)`, `insertFile(int $idMkdt, string $lokasi, int $actorId)`)
- `app/Repositories/Keuangan/BankRepository.php` (47 baris, 6 public methods: `getAllBanks(?string $search = null)`, `getActiveBanks()`, `getBankById(int $id)`, `insertBank(array $data)`, `updateBank(int $id, array $data)`, `deleteBank(int $id)`)
- `app/Repositories/Keuangan/DireksiRepository.php` (127 baris, 8 public methods: `getDiskresiByKavling(int $idKavling)`, `updateDiskresiKavling(int $idKavling, array $data)`, `getPendingTagihan()`, `getHistoryTagihan()`, `findUserById(int $userId)`, `findInvoiceByNoInv(string $noInv)`, `updateInvoiceSignature(string $noInv, array $data)`, `insertInvoiceStatusLog(array $data)`)
- `app/Repositories/Keuangan/PenagihanRepository.php` (383 baris, 32 public methods: `getDb()`, `getKavlingForPayment(int $idKavling)`, `getMkdtRow(int $idMkdt)`, `isMkdtBookingPaid(int $idMkdt)`, `updateMkdt(int $idMkdt, array $data)`, `insertLogPembayaran(array $data)`, `getProfilePerusahaan()`, `getMkdtWithKonsumen(int $idMkdt)`, `getKeuanganByMkdt(int $idMkdt)`, `getLogPembayaranWithUserByMkdt(int $idMkdt)`, `getInvoicesByMkdt(int $idMkdt)`, `getKodeKeuanganByMkdt(int $idMkdt)`, `getRiwayatTagihan(?int $idMkdt = null, ?string $noInv = null)`, `findDuplicateNomorSurat(string $nomorSurat, ?string $excludeNoInv = null)`, `findInvoiceByNoInv(string $noInv)`, `findLastInvoiceByPrefix(string $prefix)`, `insertInvoice(array $data)`, `updateInvoice(string $noInv, array $data)`, `insertInvoiceStatusLog(array $data)`, `getProyekInfoForInvoice(int $idKavling)`, `getKonsumenSummary(int $idKonsumen)`, `getKavlingLocationSummary(int $idKavling)`, `getKaryawanNameByUserId(int $userId)`, `getFirstKopsuratLokasi()`, `getKopsuratListObjects()`, `getKopsuratListArrays()`, `findKopsuratObject(int $id)`, `findKopsuratArray(int $id)`, `insertKopsurat(array $data)`, `updateKopsurat(int $id, array $data)`, `deleteKopsurat(int $id)`, `countInvoicesUsingKopsurat(int $idKopsurat)`)
- `app/Repositories/Keuangan/CoaRepository.php` (265 baris, 17 public methods: `getDb()`, `getByProject(int $idProyek, array $filters = [])`, `getActiveLeafOptions(int $idProyek)`, `findById(int $id)`, `findByProjectAndNoAkun(int $idProyek, string $noAkun)`, `hasActiveChildren(int $id)`, `hasChildren(int $id)`, `countCashoutUsage(int $idCoa)`, `getItemDefaults(int $idProyek)`, `upsertItemDefault(int $idProyek, int $idItemCashout, ?int $idCoa)`, `getDefaultCoaForItem(int $idProyek, int $idItemCashout)`, `getProyekList()`, `itemCashoutExists(int $idItemCashout)`, `proyekExists(int $idProyek)`, `insertCoa(array $data)`, `updateCoa(int $id, array $data)`, `getChildrenByParent(int $parentId)`)
- `app/Repositories/Keuangan/CashoutSourceRepository.php` (263 baris, 8 public methods: `getDb()`, `getCoveredSummaryBySources(string $sourceType, array $sourceIds)`, `getByCashoutId(int $idCashout)`, `getByCashoutIdAndSourceType(int $idCashout, string $sourceType)`, `getCashoutIdsBySourceType(string $sourceType, array $cashoutIds)`, `getActiveLinksForSource(string $sourceType, int $sourceId)`, `hasActiveLinks(string $sourceType, int $sourceId)`, `insertLinks(int $idCashout, array $links, ?int $actorId = null)`)
- `app/Repositories/Keuangan/CashoutAlokasiRepository.php` (212 baris, 5 public methods: `getDb()`, `insertAllocations(int $idCashout, array $allocations)`, `getByCashoutId(int $idCashout)`, `getByCashoutIds(array $idCashouts)`, `getAllocationIdsByCashoutId(int $idCashout)`)
- `app/Repositories/Keuangan/CashoutReportRepository.php` (755 baris, 6 public methods: `getDb()`, `getSummaryPerCoa(array $filters = [])`, `getKavlingRecap(array $filters = [])`, `getUmumList(array $filters = [])`, `getLedgerCashoutTotal(array $filters = [])`, `getTransaksiListPaginated(array $filters = [], int $page = 1, int $perPage = 10)`)

### Models (21)
- `app/Models/KeuanganModel.php`
- `app/Models/LogPembayaranModel.php`
- `app/Models/LogPembayaranTagihanModel.php`
- `app/Models/FinanceLedgerModel.php`
- `app/Models/BankKprDisbursementModel.php`
- `app/Models/ListBankModel.php`
- `app/Models/CashoutModel.php`
- `app/Models/CashoutSubkonModel.php`
- `app/Models/CashoutSubkonDetailModel.php`
- `app/Models/CashoutSubkonDetailAllocationModel.php`
- `app/Models/CashoutSubkonHistoryModel.php`
- `app/Models/CashoutSubkonKavlingModel.php`
- `app/Models/CashoutSubkonPaymentModel.php`
- `app/Models/ListCashoutModel.php`
- `app/Models/RiwayatPencairanJaminanModel.php`
- `app/Models/RiwayatPencairanJaminanDetailModel.php`
- `app/Models/DanaJaminanHistoryModel.php`
- `app/Models/CoaModel.php`
- `app/Models/CoaItemDefaultModel.php`
- `app/Models/CashoutAlokasiModel.php`
- `app/Models/CashoutSourceModel.php`

### Views (13 folder)
- `app/Views/keuangan` (4 file: `list-hasil-akad.php`, `list-tagihan.php`, `pencairan-akad-import.php`, `riwayat-bayar.php`)
- `app/Views/keuangan/partials` (6 file: `modal_batch_history.php`, `modal_batch_pencairan.php`, `modal_batch_pengajuan.php`, `modal_bayar_tagihan.php`, `modal_penagihan.php`, `modal_pencairan_akad.php`)
- `app/Views/keuangan/coa` (1 file: `index.php`)
- `app/Views/keuangan/sumber_pembayaran` (1 file: `index.php`)
- `app/Views/keuangan/cashout` (1 file: `index.php`)
- `app/Views/keuangan/cashout/partials` (3 file: `detail_modal.php`, `edit_coa_modal.php`, `form_modal.php`)
- `app/Views/keuangan/laporan_cashout` (1 file: `index.php`)
- `app/Views/keuangan/laporan_cashout/partials` (1 file: `transaksi_modal.php`)
- `app/Views/cashout_kavling` (1 file: `index.php`)
- `app/Views/cashout_subkon` (1 file: `index.php`)
- `app/Views/cashout_subkon/partials` (1 file: `close_replace_modal.php`)
- `app/Views/laporan` (3 file: `booking-akad.php`, `cash-in.php`, `hasil-akad.php`)
- `app/Views/pdf` (17 file: `invoice.php`, `kuitansi_pembayaran-uangmuka.php`, `kuitansi_pembayaran.bak.php`, `kuitansi_pembayaran.php`, `penagihan.php`, `poskon-batal.php`, `poskon.php`, `slf.php`, `slf_page3.php`, `spptb-memo.php`, `spptb-new-page2.php`, `spptb-new-page3.php`, `spptb-new.php`, `spptb-page-next.php`, `spptb-page1.php`, `tagihan_keuangan.php`, `testpdf.php`)

### JavaScript (15 file)
- `public/assets/js/siteplan/keuangan.js` (4035 baris)
- `public/assets/js/siteplan/cashout_subkon.js` (3441 baris)
- `public/assets/js/tagihan-bayar-modal.js` (2256 baris)
- `public/assets/js/pencairan-akad-modal.js` (1576 baris)
- `public/assets/js/hasil-akad.js` (1485 baris)
- `public/assets/js/keuangan/penagihan.js` (1041 baris)
- `public/assets/js/keuangan/booking-verified.js` (410 baris)
- `public/assets/js/keuangan-coa.js` (1163 baris)
- `public/assets/js/keuangan-sumber-pembayaran.js` (1016 baris)
- `public/assets/js/keuangan-cashout.js` (3245 baris)
- `public/assets/js/keuangan-cashout-subkon.js` (1990 baris)
- `public/assets/js/keuangan-laporan-cashout.js` (1524 baris)
- `public/assets/js/cashout_kavling/index.js` (273 baris)
- `public/assets/js/laporan-cash-in.js` (473 baris)
- `public/assets/js/laporan-hasil-akad.js` (721 baris)

### Zero-Downtime Shims (41 file)
- `app/Controllers/Keuangan.php`
- `app/Controllers/Direksi.php`
- `app/Controllers/Tagihan.php`
- `app/Controllers/Pembayaran.php`
- `app/Controllers/PrintController.php`
- `app/Controllers/PencairanAkad.php`
- `app/Controllers/PencairanJaminan.php`
- `app/Controllers/DanaAkad.php`
- `app/Controllers/CashOut.php`
- `app/Controllers/Keuangan/Cashout/CashoutKavling.php`
- `app/Controllers/Keuangan/Cashout/CashoutSubkon.php`
- `app/Controllers/ListBank.php`
- `app/Controllers/Api/BankController.php`
- `app/Controllers/Api/BookingPaymentController.php`
- `app/Controllers/Web/CashInReportController.php`
- `app/Controllers/Api/CashInReportController.php`
- `app/Controllers/Web/HasilAkadReportController.php`
- `app/Controllers/Api/HasilAkadReportController.php`
- `app/Services/KeuanganService.php`
- `app/Services/PembayaranService.php`
- `app/Services/FinanceLedgerService.php`
- `app/Services/BankKprDisbursementService.php`
- `app/Services/BankService.php`
- `app/Services/BookingPaymentService.php`
- `app/Services/BookingFeeMigrationService.php`
- `app/Services/PencairanAkadService.php`
- `app/Services/CashOutService.php`
- `app/Services/CashInReportService.php`
- `app/Services/HasilAkadReportService.php`
- `app/Services/PrintService.php`
- `app/Services/DanaJaminanService.php`
- `app/Repositories/KeuanganRepository.php`
- `app/Repositories/LogPembayaranRepository.php`
- `app/Repositories/PaymentSummaryRepository.php`
- `app/Repositories/FinanceLedgerRepository.php`
- `app/Repositories/BookingPaymentRepository.php`
- `app/Repositories/PencairanAkadListRepository.php`
- `app/Repositories/CashOutRepository.php`
- `app/Repositories/CashInReportRepository.php`
- `app/Repositories/HasilAkadReportRepository.php`
- `app/Repositories/SpptbRepository.php`

## Key Functions
- **Controller (`app/Controllers/Web/Keuangan/TagihanController.php`):**
  - `listTagihan()`: Merender halaman utama daftar tagihan (`keuangan/list-tagihan`) dengan preload daftar item keuangan (`li_keu`) dari `KeuanganService::getListItemKeuangan()`.
  - `riwayatBayarIndex()`: Merender halaman riwayat pembayaran (`keuangan/riwayat-bayar`).
- **Controller (`app/Controllers/Api/Keuangan/TagihanController.php`):**
  - `meta()`: Mengembalikan metadata `active_project`, `list_item_keuangan`, `cluster_options`, `jalan_options` (dengan `id_cluster`), dan `permissions` (`can_view`, `can_create_tagihan`, `can_pay`, `can_void`, `can_delete`, `can_verify_booking`, `can_unverify_booking`).
  - `getByID()`, `getRiwayatByID()`: Mengambil bundle lengkap tagihan MKDT (`getTagihanBundle()`) dan detail log pembayaran (`getRiwayatBayarWithDetailById()`), mendukung dual-mode `?format=raw`.
  - `tambahTurunKPR()`, `hapusTurunKPR()`, `hapus()`, `voidTagihan()`, `unvoidTagihan()`, `save()`: Mutasi tagihan MKDT dan item Turun KPR yang didelegasikan ke `KeuanganService` (termasuk `saveTagihan()`), mendukung dual-mode `?format=raw`.
  - `getListTagihan()`, `getListTagihanGrouped()`, `getListTagihanDetail()`, `getRiwayatBayar()`, `getListRiwayatSurat()`, `exportExcelTagihan()`, `getAllJatuhTempo()`: Query DataTables/daftar tagihan, riwayat bayar, riwayat surat penagihan, export Excel, dan jatuh tempo proyek dengan dukungan dual-mode `?format=raw` (meneruskan `$this->readRequestData()`).
- **Controller (`app/Controllers/Api/Keuangan/PembayaranController.php`):**
  - `meta()`: Mengembalikan metadata `active_project`, `list_item_keuangan`, dan `permissions` (`can_view`, `can_pay`, `can_delete`, `can_recalculate`).
  - `getByID($idMkdt = null)`: Endpoint `?format=raw` untuk mengambil bundle pembayaran unit (`mkdt`, `biaya_mkdt`, `tagihan`, `log_pembayaran`, `booking`, `angsuran`, `list_item_keuangan`, `permissions`).
  - `save()`, `removeLP()`, `recalculateSummary($idMkdt = null)`: Menyimpan pembayaran (`PembayaranService::simpan()`), menghapus/void pembayaran (`PembayaranService::removeLP()`), dan menghitung ulang summary pembayaran (`recalculateSummary($idMkdt)` / `recalculateAllSummaries()`), dilengkapi guard RBAC `authorizeMutation()` (`403` JSON) dan dukungan dual-mode `?format=raw` (mengembalikan HTTP `200`/`403`/`404`/`422` beserta `id_pembayaran`, `pembayaran`, dan `tagihan_allocations` pada mode raw).
- **Controller (`app/Controllers/Web/Keuangan/PrintController.php`):**
  - `printSpptb()`, `printKuitansi()`, `printPembayaran()`, `printPembayaranUm()`, `printTagihan()`: Merender PDF SPPTB, kuitansi pembayaran, kuitansi uang muka, dan surat tagihan/invoice via `PrintService`, dengan penanganan `\DomainException` (`403`/`404`) pada `handleKuitansiPrint()` dan `printTagihan()`.
- **Controller (`app/Controllers/Api/Keuangan/PrintController.php`):**
  - `kuitansi($id = null)`, `kuitansiUm($id = null)`, `tagihan($id = null)`, `penagihan(...$segments)`, `exportTemplateHasilAkad()`: Endpoint cetak PDF & export template CSV CORS-safe untuk SPA/Mobile (0 `exit;`, seluruh output via `ResponseInterface` berbasis `Mpdf_lib::renderBinary()` dan error via JSON `422`/`403`/`404`/`500`; `penagihan` mendukung `no_inv` berslash via `(:any)` + `rawurldecode` & fallback query/body).
- **Controller (`app/Controllers/Api/Keuangan/BankKprDisbursementController.php`):**
  - `meta()`: Mengembalikan metadata `active_project`, daftar `banks`, `statuses` (`draft`, `cair`, `void`), dan `permissions.can_manage`.
  - `getJatuhTempo()`, `getData()`, `save()`, `void($id = null)`: Mengambil data jatuh tempo per proyek (`KeuanganService::getJatuhTempoByProyek()`) serta orkestrasi CRUD/void pencairan bank KPR via `BankKprDisbursementService` dengan dukungan dual-mode `?format=raw`.
- **Controller (`app/Controllers/Web/Keuangan/PencairanAkadController.php`):**
  - `listHasilAkad()`, `importForm()`, `exportTemplate()`: Merender halaman list hasil akad (`keuangan/list-hasil-akad`), form import pencairan (`keuangan/pencairan-akad-import` dengan pembatasan grup `[1, 3]`), serta mengunduh template CSV dari `PencairanAkadService::exportTemplate()`.
- **Controller (`app/Controllers/Api/Keuangan/PencairanAkadController.php`):**
  - `meta()`: Mengembalikan metadata `active_project`, `cluster_options`, `jalan_options` (dengan `id_cluster`), `list_dajam`, `template_columns`, `statuses`, dan `permissions` (`can_view`, `can_manage`, `can_import`, `can_export`, `can_cairkan`, `can_void`).
  - `get()`, `saveRetensi()`, `saveTenor()`, `storePengajuan()`, `cairkan()`, `listPayment()`, `voidPayment()`, `void()`, `history($id_kavling = null)`: Orkestrasi pencairan akad per kavling dengan RBAC `checkKeuanganAccess()`, unifikasi input `$this->readRequestData()`, dan dukungan dual-mode `?format=raw` via `respondDual()`.
  - `getListGrouped()`, `getListDetail()`, `import()`: Daftar grouped hasil akad (dual-mode `getListGroupedRaw()` vs DataTables), detail per `id_mkdt`, dan import tanggal cair CSV + lampiran surat.
  - `postBatchList()`, `postEligibleKavling()`, `postStoreBatchPengajuan()`, `postBatchDetail()`, `postCairkanBatch()`, `postVoidBatch()`, `getBatchHistory($id = null)`: Manajemen pencairan akad berbasis batch (dual-mode `getBatchListRaw()` vs DataTables).
- **Controller (`app/Controllers/Api/Keuangan/DanaJaminanController.php`):**
  - `meta()`: Mengembalikan metadata `active_project`, `list_dajam`, `statuses`, dan `permissions` (`can_view`, `can_manage`, `can_cairkan`).
  - `index()`, `list($id_kavling = null)`, `store()`, `cairkan($id_pengajuan = null)`, `history($id_kavling = null)`, `toggleStatus($id_pengajuan = null)`, `download($id_pengajuan = null)`: Endpoint konsolidasi dari legacy `PencairanJaminan` ke `DanaJaminanService` (termasuk `getDownloadFile()` pada mode `?format=raw` maupun redirect signed URL legacy).
  - `getByID()`, `getDanaAkad()`, `saveDanaAkad()`: Endpoint konsolidasi dari legacy `DanaAkad` dan `Keuangan` untuk detail (`getDanaAkadDetail()`) serta pembacaan/penyimpanan dana akad (`getData()`, `saveDanaAkad()`), mendukung dual-mode `?format=raw`.
- **Controller (`app/Controllers/Web/Keuangan/BankController.php`):** `index()` (Merender halaman master List Bank via `BankService::getList()`).
- **Controller (`app/Controllers/Api/Keuangan/BankController.php`):** `meta()` (Metadata daftar bank, bank aktif, dan izin akses), `list()` (Dual-mode JSON `?format=raw` dan DataTables HTML legacy), `ambil()`, `ambilSatu()` (Dual-mode `?format=raw`), `simpan()`, `hapus()`.
- **Controller (`app/Controllers/Web/Keuangan/CashInReportController.php`):** `index()` (Merender halaman Laporan Cash In dengan validasi akses menu & proyek aktif).
- **Controller (`app/Controllers/Api/Keuangan/CashInReportController.php`):** `meta()` (Metadata proyek aktif, tahun tersedia, kategori, dan permissions), `summary()`, `detail()` (Dual-mode `?format=raw` dan DataTables payload).
- **Controller (`app/Controllers/Web/Keuangan/HasilAkadReportController.php`):** `index()` (Merender halaman Laporan Hasil Akad dengan validasi akses menu & proyek aktif).
- **Controller (`app/Controllers/Api/Keuangan/HasilAkadReportController.php`):** `meta()` (Metadata proyek aktif, tahun tersedia, kategori, dan permissions), `summary()`, `detail()` (Dual-mode `?format=raw` dan DataTables payload).
- **Controller (`app/Controllers/Api/Keuangan/BookingPaymentController.php`):**
  - `verify()`: Validasi role `[1, 3]`, validasi nominal/tanggal, cek kepemilikan proyek via `findProjectIdByMkdt()` + `ActiveProyekService::userCanAccess()`, dan verifikasi booking fee melalui `BookingPaymentService::verify()`.
  - `unverify()`: Validasi role `[1, 3]`, validasi `id_mkdt` dan alasan `reason` wajib (3–500 karakter), verifikasi akses proyek aktif via `findProjectIdByMkdt()` + `ActiveProyekService::userCanAccess()`, serta pembatalan verifikasi booking fee melalui `BookingPaymentService::unverify()` (mengembalikan `200`/`403`/`409`/`422`/`500` + `token` CSRF).
  - `verifiedList()`: Mengambil daftar booking fee terverifikasi proyek aktif (`BookingPaymentService::getVerifiedList()`) termasuk status `Lunas`, `Akad`, `Promo Rp 0`, dan `NUP` tanpa kavling; mendukung format DataTables server-side dan `?format=raw` (`items` + `meta`), Pure JSON tanpa HTML.
- **Controller (`app/Controllers/Api/Keuangan/CashOutController.php` — `@deprecated` Zero-Downtime V1 Shim):**
  - `checkCashoutAccess()` *(private)*: Guard RBAC `logged_in()` + `in_groups(['1', '3'])` (mengembalikan HTTP `403` Full JSON untuk `?format=raw` maupun respons legacy + `token` CSRF) yang diterapkan pada `getListItem()`, `getByIDKavling()`, `insert()`, dan `delete()`.
  - `meta()`, `getListItem()`, `getByIDKavling()`, `insert()`, `delete($id = null)`: Endpoint shim V1 (`@deprecated`, gunakan `CashoutV2Controller` `/api/keuangan/cashout-v2/*`) dengan dukungan dual-mode `?format=raw` (`403`/`404`/`422`).
- **Controller (`app/Controllers/Api/Keuangan/Cashout/CashoutV2Controller.php`):**
  - `meta()`, `list()`, `detail($id = null)`, `save()`, `void($id = null)`, `kavlingOptions()`: Endpoint Full JSON V2 untuk modul Cashout dengan guard `ensureMenuAccess` (`keuangan/cashout` / `keuangan/laporan-cashout`).
  - `kavlingContext($idKavling = null)`: Endpoint `GET /api/keuangan/cashout-v2/kavling/(:num)` dengan guard `ensureMenuAccess(['keuangan/cashout'])` yang mendelegasikan pemuatan konteks penuh modal `#modal-cashout-keu` ke `CashOutService::getKavlingContext()` (`200`/`403`/`404`/`422`).
- **Controller (`app/Controllers/Web/Keuangan/Cashout/CashoutKavlingController.php`):** `index()` (Merender `cashout_kavling/index` dengan preload `CashoutKavlingService::getIndexData()`, redirect ke `/dashboard` jika proyek aktif belum dipilih).
- **Controller (`app/Controllers/Api/Keuangan/Cashout/CashoutKavlingController.php`):**
  - `meta()`: Mengembalikan metadata `active_project`, `pph`, `ppn`, `checklist_subitems`, dan `permissions` (`can_view`, `can_keuangan`, `can_produksi`, `can_pajak`).
  - `getDataTables()`, `getDetailList()`: Rekap cashout per kavling (dual-mode `getDataTablesRaw()` vs DataTables HTML) dan rincian per `id_kavling` (`422` pada mode raw jika tidak valid).
- **Controller (`app/Controllers/Web/Keuangan/Cashout/CashoutSubkonController.php`):** `index()` (Merender `cashout_subkon/index` dengan data dari `CashoutSubkonService::getIndexData()`).
- **Controller (`app/Controllers/Api/Keuangan/Cashout/CashoutSubkonController.php`):**
  - `meta()`: Mengembalikan metadata `active_project`, `statuses`, `termin_statuses`, `queue_counts` (antrean per tahap & overdue per proyek), serta `permissions` (`can_view`, `can_manage`, `can_create_spk`, `can_kontrabon`, `can_turun_jatuh_tempo`, `can_ajukan_spp`, `can_ajukan_direksi`, `can_ajukan_pencairan`, `can_pembayaran`, `can_revert`, `can_close_contract`, `can_replace_subkon`).
  - `catatKontrabon()`, `ajukanSppBatch()`, `ajukanDireksi()`, `revertStatus()`, `closeContract()`, `replaceSubkon()`: 6 endpoint Full JSON (`respondFullJson()`) untuk alur kerja ringkas 5-milestone (`0→1→2→3`), Undo 1 langkah, penutupan kontrak awal (`Void`/`Selesai Sebagian`), dan penggantian subkon atomik dengan guard RBAC per tahap (`[1, 3]` Keuangan, `[1, 7]` Produksi, `[1, 3, 7]` bersama).
  - `getDataTables()`, `getDetailList()`, `get()`, `save()`, `getHistory()`: Query DataTables (`getDataTablesRaw()`), rincian termin, muat/simpan SPK dinamis, dan riwayat perubahan status dengan dukungan dual-mode `?format=raw` (`respondSubkonDual()`).
  - `turunJatuhTempo()`, `ajukanSPP()`, `ajukanPencairan()`, `pembayaran()` *(`@deprecated` Cut-off Opsi A)*: Delegator Zero-Downtime legacy dan endpoint blokir pembayaran langsung (`422` + `redirect_url` prefill ke Cashout V2).
- **Controller (`app/Controllers/Api/Keuangan/PajakController.php`):**
  - `meta()`: Mengembalikan metadata `active_project`, `tarif_pph`, `tarif_ppn`, `file_categories`, dan `permissions` (`can_view`, `can_manage`).
  - `getOne()`, `save()`: Pengambilan bundel pajak per kavling (`PajakService::getOneBundle()`) serta penyimpanan pajak & unggah berkas PPh 4(2) & PPN (`PajakService::savePajakData()`), mendukung dual-mode `?format=raw` (`404`/`422` pada mode raw, preservasi key `'messages'` pada mode legacy).
- **Controller (`app/Controllers/Web/Keuangan/DireksiController.php`):**
  - `tagihan()`: Merender halaman persetujuan surat tagihan Direksi (`direksi/list-tagihan-pending`).
  - `export_xlsx()`: Mengekspor tabel HTML ke XLSX base64 via `DireksiService::exportXlsx()`.
- **Controller (`app/Controllers/Api/Keuangan/DireksiController.php`):**
  - `meta()`: Mengembalikan metadata `active_project`, `signature_methods`, `approval_statuses`, dan `permissions` (`can_view`, `can_diskresi`, `can_sign`, `can_reject`).
  - `get_data_by_id($st = null)`, `save()`, `get_pending_tagihan()`, `get_my_signature()`, `sign_tagihan()`, `get_history_tagihan()`, `reject_tagihan()`: Pengelolaan diskresi harga kavling dan persetujuan/tanda tangan/penolakan surat tagihan Direksi via `DireksiService`, mendukung dual-mode `?format=raw` (preservasi `'messages'` pada `save()` dan singular `'message'` pada `sign_tagihan()`/`reject_tagihan()`).
- **Controller (`app/Controllers/Web/Keuangan/PenagihanController.php`):**
  - `download_penagihan()`: Mengunduh PDF surat tagihan (`PenagihanService::streamDownloadPenagihan()`), mengembalikan **`HTTP 404`** jika parameter `id` kosong atau surat tagihan tidak ditemukan.
  - `doPrint()`: Menerima payload JSON maupun form/query input (`getJSON(true)` / `getVar()`) dan men-stream PDF surat tagihan via `PenagihanService::streamDoPrintPdf()`.
- **Controller (`app/Controllers/Api/Keuangan/PenagihanController.php`):**
  - `meta()`: Mengembalikan metadata `active_project_id`, `status_tagihan_options`, `ukuran_kertas_options`, `kopsurat_options`, dan `permissions`.
  - `isi_tagihan()`, `save_sb()`, `save()`, `get_tagihan($id = null)`, `get_riwayat_tagihan()`, `simpan_penagihan()`, `update_status_penagihan()`, `get_kopsurat_list()`, `get_kopsurat_detail()`, `simpan_kopsurat()`, `hapus_kopsurat()`: Orkestrasi penagihan, pembayaran legacy/refund, riwayat surat, dan master kop surat via `PenagihanService`, membaca payload melalui `$this->readRequestData()`, `respondMutationResult()` (perbaikan envelope error 3-arg), pagination/search/filter pada mode `?format=raw` (`get_riwayat_tagihan`, `get_kopsurat_list`), HTTP `422`/`404` pada `get_kopsurat_detail()`, dan preservasi singular `'message'` vs plural `'messages'` pada mode legacy.
- **Controller Shim Helper (`app/Controllers/Keuangan.php`):**
  - `initDelegate(\CodeIgniter\Controller $controller): \CodeIgniter\Controller`: Menginisialisasi controller delegasi lintas `Web\Keuangan\*` dan `Api\Keuangan\*` (yang mewarisi `BaseApiController` / `CodeIgniter\Controller`) tanpa `TypeError`.
- **Service (`app/Services/Keuangan/KeuanganService.php`):**
  - `saveTagihan($request, int $actorId)`: Orkestrasi transaksional simpan/perbarui data konsumen & MKDT, sinkronisasi rincian tagihan (`syncTagihan()`), unggah berkas SPPTB & surat kuasa via `SpptbRepository::insertFile()`, serta pengiriman notifikasi booking/perubahan data konsumen.
  - `getTagihanBundle(int $idMkdt, bool $includeLog = true)` & `formatBiayaMkdt($mkdt)`: Menyusun bundel lengkap transaksi MKDT (diperkaya `enrichMkdtKavlingInfo($mkdt, $idMkdt)`: `nama_jalan`, `no_kavling`, `nama_cluster`, `tipe_pricelist`, `tipe_rumah` prioritas Harga Jual), komponen biaya, daftar tagihan (`id_keuangan` beserta field additive `nominal_terbayar`, `sisa_tagihan`, `status_bayar`), ringkasan angsuran/booking, serta riwayat pembayaran beserta `tagihan_allocations`.
  - `getListItemKeuangan()` & `getJatuhTempoByProyek(?int $idProyek = null)`: Mengambil daftar item keuangan aktif (`KeuanganRepository::getLIKeu()`) dan daftar jatuh tempo konsumen per proyek (`KeuanganRepository::getJatuhTempoByProyek()`).
  - `getListTagihanRaw($request, $status = null)`, `getListTagihanGroupedRaw($request)`, `getRiwayatBayarRaw($request)`, `getListRiwayatSuratRaw($request)`: Varian JSON terstruktur (`items` + `meta` paginasi) untuk kontrak Dual-Mode `?format=raw` via `readRawInput()`, mencakup `detail_items` array + `detail_items_text` + `tagihan_allocations` + `permissions` pada `getRiwayatBayarRaw()` (memakai `LogPembayaranRepository::getRiwayatBayarRawQuery()`, `getDetailsByPaymentIds()`, & `LogPembayaranTagihanRepository::getAllocationsByPaymentIds()`) serta `is_signed_direktur_status` (`0|1|2`), `tagihan_nominal`/`total_nominal`, & `download_api_url` pada `getListRiwayatSuratRaw()`, dilengkapi guard internal `ensureDataTableRequestDefaults($request)`.
  - `simpanIsiTagihan($request, int $actorId)`, `simpanDanaAkad($request, int $actorId)`, `simpanInvoice($request, int $actorId)`, `updateSudahDibayar($request)`, `syncTagihan(int $idMkdt, array $um, int $actorId)`, `voidTagihan(int $idKeuangan, string $reason, int $actorId)`, `unvoidTagihan(int $idKeuangan, int $actorId)`, `deleteTagihan(int $idKeuangan, int $actorId)`, `tambahTurunKPR($data)`, `hapusTurunKPR($id)`, `getTagihanById($id_mkdt, $isTurunKPR = false)`, `getListTagihanDetail(int $idMkdt, $statusLunas = null)`, `getListTagihanJatuhTempoDetail(int $idMkdt)`, `getRiwayatBayarWithDetailById($id_mkdt)`, `exportExcelTagihan($request)`, `simpanPenagihan($request, int $actorId)` (Validasi kop surat, item tagihan, nomor surat duplikat, dan persistensi invoice log berstatus draft/publish), `updateStatusPenagihan($request, int $actorId)` (Transisi status tagihan dan pencatatan audit trail status log), `setTanggalKirim($no_inv)`: Dilengkapi `computeTagihanBalance()` & `formatTagihanDetailRows()` (field additive `nominal_terbayar`, `sisa_tagihan`, `status_bayar`, `tagihan_allocations`), lifecycle guard `TagihanAllocationService::assertKeuanganMutable()` pada `voidTagihan()`, `deleteTagihan()`, `hapusTurunKPR()`, `syncTagihan()`, dan `simpanIsiTagihan()`, serta auto-sinkronisasi `syncSudahDibayar()` pada `unvoidTagihan()`, `tambahTurunKPR()`, `simpanIsiTagihan()`, `syncTagihan()`, dan `syncTagihanStatus()`.
- **Service (`app/Services/Keuangan/PembayaranService.php`):**
  - `__construct(?ActiveProyekService $activeProyekService = null, ?BaseConnection $db = null, ?NotifikasiService $notif = null)`: Injeksi dependensi opsional untuk isolasi DB/test & mocking `NotifikasiService` (dengan guard `$this->usingDefaultNotif` untuk test SQLite minimal tanpa tabel `notification`).
  - `simpan($data)`: Guard RBAC `in_groups(['1', '3'])` + `ActiveProyekService::userCanAccess()`, validasi nominal pembayaran (`> 0`), validasi kecocokan total alokasi per item (`abs($total - $nominalBayar) <= 0.001`), dukungan `allocation_mode` (`auto`|`manual`) & `tagihan_allocations` melalui `TagihanAllocationService::resolveAllocations()` dan `persistAllocations()`, penjagaan backward-compatibility `log_pembayaran.id_keuangan` & `payment_type` (`;`-delimited untuk PDF Kuitansi), deteksi duplikat terbaru, validasi alokasi booking/breakdown MKDT, persistensi `log_pembayaran` + detail, pencatatan income di `FinanceLedgerService`, hitung ulang summary, sinkronisasi lunas, memanggil `dispatchPembayaranNotification()` secara non-blocking pasca-commit, serta mengembalikan `id_pembayaran` dan `tagihan_allocations`.
  - `getNotificationContextByMkdt(int $idMkdt): ?array`: Query konteks MKDT/konsumen/kavling/jalan/cluster/NUP dengan guard `tableExists()` & `fieldExists()` untuk transaksi berkavling maupun NUP tanpa kavling (tanpa mengubah `KavlingRepository::getKavlingByIdMkdt()` yang dipakai `PrintService`).
  - `dispatchPembayaranNotification(...)`: Dispatch non-blocking pasca-commit (`try/catch`) mengirim `NotificationEvent::PEMBAYARAN_TAGIHAN` (`'pembayaran_tagihan'`) ke grup `'4;9'` (MKDT & Direksi) dengan `action_url` `siteplan/view?id_kavling={$idKavling}&tab=tagihan` (berkavling) atau `list-kavling` (NUP tanpa kavling), format pesan nominal/unit/alokasi/status lunas-sisa, sekaligus memperbaiki lookup konteks pada `NotificationEvent::REKONSILIASI_KEUANGAN` (grup `'4'`).
  - `recalculateAllSummaries()`: Menghitung ulang ringkasan pembayaran seluruh `id_mkdt` aktif dari `LogPembayaranRepository::getDistinctActiveMkdtIds()` (dengan guard RBAC `[1, 3]`).
  - `recalculateSummary($id_mkdt)`, `removeLP($request)` (dengan guard RBAC `[1, 3]` + akses proyek, rollback alokasi via `TagihanAllocationService::removeAllocationsByPembayaran()`, serta sinkronisasi `syncSudahDibayar()`).
- **Integrasi Notifikasi & Deep-Link (`App\Enums\NotificationEvent`, `App\Support\NotificationTaxonomy`, `NotificationEventTypeSeeder`, `public/assets/js/siteplan/master.js`, `public/assets/js/siteplan-detail-modal.js`):**
  - `NotificationEvent::PEMBAYARAN_TAGIHAN` (`'pembayaran_tagihan'`) & `2026-11-29-000002_RegisterPembayaranTagihanNotificationEvent.php`: Registrasi event ke kategori `'keuangan'` (`relevant_groups = '4;9'`, `default_in_app=1, default_email=1, default_web_push=1, is_mandatory=0, sort_order=26`), dengan pemetaan `NotificationTaxonomy::resolve()` (`category = 'keuangan'`, `intent = 'operational_info'`, `target_module = 'keuangan'`, serta pengenalan `tab=tagihan` di `resolveCategory()` & `resolveTargetModule()`).
  - `window.handlePendingNotificationDeepLink()` (`public/assets/js/siteplan/master.js`) & `$warnTagihan` click handler (`public/assets/js/siteplan-detail-modal.js`): Saat `#detailFinanceAccordion` redesign aktif pada `#modal_detail`, `tab=tagihan|keuangan|cashout` diarahkan ke tab `#dtt-hj` (`#dtt-hj-tab`) lalu membuka accordion `#detail-finance-tagihan` (`tab=tagihan|keuangan` & `#warn-tagihan`) atau `#detail-finance-flow` (`tab=cashout`).
- **Service (`app/Services/Keuangan/TagihanAllocationService.php`):**
  - `cleanNumeric(mixed $value)`: Sanitasi angka format lokal/string sebelum validasi finansial.
  - `getTagihanWithBalances(int $idMkdt)`: Mengambil seluruh tagihan MKDT dengan kalkulasi `nominal_terbayar`, `sisa_tagihan`, dan `status_bayar` (`void`/`lunas`/`parsial`/`belum`).
  - `resolveAllocations(int $idMkdt, float $nominalBayar, array $manualAllocations = [], array $preferredIds = [], string $mode = 'auto')`: Menghitung alokasi pembayaran secara Auto-FIFO (`jatuh_tempo_tgl ASC, id_keuangan ASC`, dengan prioritas `$preferredIds` opsional) maupun Manual Override dengan validasi ketat (tagihan aktif milik `id_mkdt`, tanpa duplikasi, `nominal_alokasi <= sisa_tagihan`, dan total `SUM(nominal_alokasi)` sama dengan `nominalBayar` toleransi `0.01`).
  - `persistAllocations(int $idPembayaran, int $idMkdt, array $allocations, ?int $actorId = null)` & `removeAllocationsByPembayaran(int $idPembayaran, int $idMkdt)`: Menulis atau menghapus baris pivot `log_pembayaran_tagihan` lalu langsung menyinkronkan `keuangan.sudah_dibayar`.
  - `syncSudahDibayar(int $idMkdt)` & `assertKeuanganMutable(int $idKeuangan)`: Sinkronisasi `keuangan.sudah_dibayar` dari agregasi `log_pembayaran_tagihan` serta pemblokiran hapus/void/overwrite tagihan yang sudah memiliki alokasi pembayaran aktif.
- **Service (`app/Services/Keuangan/PajakService.php`):** `getMetaPayload(?int $activeProjectId = null)`, `getOneBundle(int $idKavling, ?int $actorId = null)`, `savePajakData(array $postData, array $uploadedFiles, int $actorId)` (transaksi DB simpan pajak, unggah 5 kategori berkas via `FileAccessService`, sinkronisasi `FinanceLedgerService::syncExpensesFromPajak()`, dan notifikasi `NotificationEvent::PAJAK_PPH`/`PAJAK_PPN`), `insertPajak(array $fields, int $idKavling, int $actorId)`, `updatePajak(int $idPajak, array $fields, int $actorId)`.
- **Service (`app/Services/Keuangan/DireksiService.php`):** `getMetaPayload(?int $activeProjectId = null)`, `getDiskresiData(int $idKavling, ?int $actorId = null)`, `saveDiskresi(int $idKavling, array $postData, int $actorId)` (simpan diskresi harga kavling + notifikasi `NotificationEvent::DISKRESI_HARGA`), `exportXlsx(string $tableHtml)`, `getPendingTagihan()`, `getHistoryTagihan()`, `getMySignature(int $userId)`, `signTagihan(...)` (verifikasi password Myth/Auth + signature profile/canvas via `ProfileSignatureService`), `rejectTagihan(...)` (transaksi DB penolakan + audit trail `invoice_status_log` + notifikasi ke Keuangan).
- **Service (`app/Services/Keuangan/PenagihanService.php`):** `getMetaPayload(?int $activeProjectId = null)`, `isiTagihan($request, ?int $actorId)` & `saveSudahDibayar($request)` (menerima `array` JSON maupun `RequestInterface`), `saveLegacyPayment(array $input, ?int $actorId)`, `getTagihanBundle(int $idMkdt, ?string $mode = null)`, `getRiwayatTagihan(?int $idMkdt = null, ?string $noInv = null)`, `simpanPenagihan(array $input, int $actorId)`, `updateStatusPenagihan(array $input, int $actorId)`, `getKopsuratList()`, `getKopsuratDetail(int $id)`, `simpanKopsurat(array $postData, $fileKop = null)`, `hapusKopsurat(int $id)`, `streamDownloadPenagihan(string $noInv)`, `renderPenagihanBinary(string $noInv)` (render PDF binary murni bebas `exit;`), `streamDoPrintPdf(array $input, int $actorId)`, plus upgrade URL kop surat ke `FileAccessService::signedUrl('kop_surat', ...)` & injeksi `download_api_url` (`/api/keuangan/print/penagihan/{no_inv}`).
- **Service (`app/Services/Keuangan/FinanceLedgerService.php`):** `recordIncomeFromLogPembayaran(int $idPembayaran, ?int $actorId = null)`, `voidByLogPembayaran(int $idPembayaran, ?int $actorId = null)`, `recordIncomeFromDanaJaminan(int $idDanaAkad, int $idMkdt, ?int $actorId = null)`, `voidByDanaJaminan(int $idDanaAkad, ?int $actorId = null)`, `recordIncomeFromBankKprDisbursement(int $idDisbursement, ?int $actorId = null)`, `recordExpenseFromCashout(int $idCashout, ?int $actorId = null)` (mencatat expense ke `finance_ledger` dengan `source_type = 'cashout_alokasi'`, 1 baris per alokasi beserta `id_proyek`), `voidByCashout(int $idCashout, ?int $actorId = null)`.
- **Service (`app/Services/Keuangan/BankKprDisbursementService.php`):** `getData(int $idMkdt, int $idKavling)`, `save($request, int $actorId)`, `void(int $id, $request, int $actorId)`, `getBanksList()` (ekspos daftar bank untuk endpoint `/meta`), `canUserManage()` (validasi hak akses kelola pencairan bank untuk endpoint `/meta`).
- **Service (`app/Services/Keuangan/BankService.php`):** `getAllActive()`, `getList(?string $search = null)`, `getOne(int $id)`, `simpan(array $data, ?int $id = null)`, `hapus(int $id)`
- **Service (`app/Services/Keuangan/BookingPaymentService.php`):**
  - `findProjectIdByMkdt(int $idMkdt)`, `assertEditable(int $idMkdt, float $nominal, ?string $tanggal)`, `synchronize(int $idMkdt, ?int $actorId = null)`, `verify(int $idMkdt, int $actorId, ?float $nominal = null, ?string $tanggal = null)`, `assertMayDelete(int $paymentId)`, `assertManualAllocationAllowed(int $idMkdt, array $allocations)`.
  - `unverify(int $idMkdt, int $actorId, string $reason)`: Membuka kunci verifikasi (`verified_by = null`, `verified_at = null`) dalam transaksi DB atomik + row lock `FOR UPDATE`, memvalidasi panjang alasan 3–500 karakter (`mb_strlen`), memblokir unit yang sudah `Batal` (`status_mkdt === 'Batal'`, `is_batal === 1`) atau `refund_paid === 1` via `isUnverifyBlocked()`, mengizinkan status aktif lain termasuk `Akad` dan `is_lunas = 1`, serta merekam audit trail ke `history_log` melalui `HistoryService::log('keuangan', ...)` (`action: 'batal_verifikasi_booking'`) tanpa menghapus `log_pembayaran`, `finance_ledger`, maupun `mkdt_payment_summary`.
  - `getVerifiedList(int $idProyek, array $filters, bool $canManage)`: Mengembalikan daftar booking terverifikasi Pure JSON (`items`, `recordsTotal`, `recordsFiltered`, `meta`) beserta flag `is_promo`, `shared_owners_count`, `can_unverify`, dan `unverify_blocked_reason`.
  - `getBooking(int $idMkdt)` & `getInstallment(int $idMkdt)`: Ringkasan booking (diperkaya `verified_by_name`, `can_unverify`, `unverify_blocked_reason`) dan summary angsuran terpisah.
- **Service (`app/Services/Keuangan/BookingFeeMigrationService.php`):** `run()`, `snapshot()`
- **Service (`app/Services/Keuangan/PencairanAkadService.php`):**
  - `getData(int $idMkdt, int $idKavling)`: Mengembalikan bundle kelola hasil akad; memperkaya payload secara additive dengan `nama_konsumen` (top-level, `mkdt`, `plan` via `getMkdtContext()`) serta `nomor_batch`, `access_url`, dan `download_url` (`FileAccessService`) pada setiap baris `list_pengajuan[]` (`listPengajuan()`).
  - `getEligibleBatchKavling(array $idKavlings = [], int $idProyek = 0)`: 100% **read-only** (tidak lagi melakukan auto-`INSERT` termin 100% yang memblokir langkah retensi), mengembalikan `kavlings` (dengan flag `needs_setup`), `needs_setup_kavlings`, `total_needs_setup`, `grand_total_available`, dan `suggested_nomor_batch`.
  - `syncPlanStatus(?int $idPlan, int $actorId)`: Menyelaraskan status `pencairan_akad_plan` (`draft`/`diajukan`/`partial`/`paid`) setiap kali pengajuan/pencairan/void terjadi (`storePengajuanCore`, `storeBatchPengajuan`, `cairkanCore`, `voidCore`, `voidPayment`).
  - `cairkanBatch(array $post, int $actorId)` & `voidBatch(int $idBatch, string $reason, int $actorId)`: Eksekusi pencairan/void batch dalam **single outer atomic transaction** tanpa nested `transStart()` (melalui flag `$manageTransaction` pada `cairkanCore()` & `voidCore()`).
  - `cleanNumeric()`: Sanitasi nilai nominal finansial dari format lokal/string sebelum validasi dan kalkulasi DB.
  - Operasi inti & query lainnya: `saveRetensi(array $post, int $actorId)`, `saveTenor(array $post, int $actorId)`, `storePengajuan($request, int $actorId)`, `cairkan($request, int $actorId)`, `listPayment(int $idPengajuan)`, `voidPayment(int $idPayment, string $reason, int $actorId)`, `void(int $idPengajuan, string $reason, int $actorId)`, `syncBatchStatus(?int $idBatch, int $actorId)`, `getListDajam()`, `getMetaPayload()`, `getListGrouped($request)`, `getListGroupedRaw($request)`, `buildBatchListQuery($request)`, `getBatchList($request)`, `getBatchListRaw($request)`, `exportTemplate(array $filter)`, `importTanggalCair(string $csvPath, $lampiranFile, int $actorId)`, `storeBatchPengajuan(array $data, $lampiranFile, int $actorId)`, `getBatchDetail(int $idBatch)`, `getBatchHistory(int $idBatch)` *(seluruh endpoint/method Cash In kini mendukung `readRawInput()` JSON+POST+GET serta Signed URL `signedUrl()` pada `listPengajuan()` & `signedPathUrl()` pada `getBatchListRaw()` / `getBatchDetail()`)*.
- **Service (`app/Services/Keuangan/CashOutService.php`):** `getMetaV2(?int $idProyek = null)`, `getListV2(array $filters = [], ?int $actorId = null)`, `getDetailV2(int $id, ?int $actorId = null)`, `getKavlingOptions(int $idProyek, array $filters = [])`, `getKavlingContext(int $idKavling, ?int $actorId = null, ?bool $canAccessLampiran = null)` (mengembalikan `{ kavling, konsumen, biaya_mkdt, riwayat_bayar, sumber_tersedia, can_manage }` dengan Signed URL `cashout_lampiran` ber-guard role `[1, 2, 3, 9]` via private `canCurrentUserAccessLampiran(?int $actorId = null)` dan daftar sumber departemen `sumber_tersedia` terfilter `id_kavling` dengan `nominal_sisa > 0`), `saveCashOutV2(array $input, ?UploadedFile $lampiranFile = null, ?int $userId = null)` (orkestrasi transaksional `direct`/`auto_equal`/`manual`/`umum`, validasi sumber subkon di `prepareSourceLinks()` wajib kontrak `Berjalan` & termin `status=3` serta blokir sumber multi-kavling pada direct single-kavling, validasi keberadaan & kepemilikan proyek kavling via `getKavlingDetail()`, auto-split pembulatan baris akhir, snapshot sumber departemen & lampiran `FileAccessService`, pencatatan expense per alokasi ke `FinanceLedgerService`, serta sinkronisasi lunas termin subkon via `CashoutSubkonService::syncDetailPaymentFromCashout()`), `voidCashOut(int $id, string $reason, ?int $userId = null)` (void transaksi, alokasi, tautan sumber, ledger, serta sinkronisasi balik termin/kontrak subkon via `CashoutSubkonService::syncDetailRevertFromVoidCashout()`), serta 7 method shim V1 `@deprecated` (`getListItem`, `getListItemSelect2`, `getMetaPayload`, `getByIDKavling`, `konsumenExistsForKavling`, `saveCashOut`, `deleteCashOut`) dan `formatBiayaMkdt(?object $mkdt)`. *(Orphan dead methods `insert`, `delete`, `num`, `format_tgl`, `is_active` telah dihapus pada Fase A `2026-11-26`).*
- **Service (`app/Services/Keuangan/Cashout/CashoutKavlingService.php`):** `getIndexData(?int $idProyek)` (data halaman rekap termasuk `proyek`, `pph`, `ppn`, dan checklist subitems terotorisasi), `getMetaPayload(?int $idProyek)`, `getDataTables(array $var)`, `getDataTablesRaw(array $var)` (payload JSON terstruktur + paginasi & permissions untuk `?format=raw`), `getDetailList(int $idKavling, ?int $actorId = null, ?bool $canAccessLampiran = null)` (diperkaya metadata Cashout V2 `no_voucher`, `coa_*`, `coa_kas_*`, `penerima`, `allocation_type`, `total_header`, `kavling_count`, serta Signed URL `cashout_lampiran` kondisional dengan guard role `[1, 2, 3, 9]` melalui private `canCurrentUserAccessLampiran(?int $actorId = null)`).
- **Service Adapter (`app/Services/Keuangan/SumberPembayaran/ProduksiSourceAdapter.php`):** `fetchList(array $filters = [])` (mendukung filter `id_proyek`, `id_cluster`, `id_jalan`, `id_kavling`, rentang tanggal, & `search`), `findOne(int $sourceId)`, `findMany(array $sourceIds)`.
- **Service Adapter (`app/Services/Keuangan/SumberPembayaran/SubkonSourceAdapter.php`):** Implementasi `SourceAdapterInterface` untuk `source_type = 'cashout_subkon_detail'` (`subkon` / `Subkon / Kontraktor`): `fetchList()`, `findOne()`, `findMany()` dengan cut-off Opsi A (hanya kontrak `Berjalan` & termin `status=3` belum lunas atau termin `status=4` yang terhubung `cashout_source` aktif, mengecualikan historis lama `is_paid=1` & kontrak/termin `Void`/`Selesai Sebagian`), filter lokasi anti-duplikasi multi-kavling via `EXISTS`, serta payload `allocations[]`, `is_multi_kavling`, `penerima`, `suggested_item_cashout_id` (`Pembayaran Subkon`), `can_select_single_kavling`, & `prefill_url`.
- **Service (`app/Services/Keuangan/Cashout/CashoutSubkonService.php`):**
  - `getIndexData()`, `getMetaPayload(?int $idProyek = null)` (status, termin status, permissions berbasis grup, & `queue_counts` live), `getDataTables()`, `getDataTablesRaw()`, `getDetailList()`, `getCashoutSubkon()` (enrichment `related_contracts`, `replaced_from`, `replaced_by`, serta kalkulasi parsial melalui `cashoutSubkonResponse()`), `cashoutSubkonResponse()` (memperkaya setiap detail termin dengan `nominal_covered`, `nominal_sisa`, `has_active_cashout_link`, `cashout_vouchers`, & `linked_cashouts` dari `CashoutSourceRepository::getCoveredSummaryBySources()`, serta ringkasan kontrak `total_sudah_cair`, `total_sisa_belum_bayar`, & `total_sisa_kontrak` yang identik dengan rumus `$totalTerbayar` pada `executeCloseContract()`), `saveCashoutSubkon($post, bool $requireFile = true)` (termin dinamis ≥ 1 + proteksi SPK/konflik kavling aktif).
  - `catatKontrabon()` (`0→1`), `ajukanSppBatch()` (`1→2`), `ajukanDireksi()` (`2→3` Zero Re-Typing tanpa menimpa `spp_no`/`spp_tgl`), `revertStatus()` (Undo 1 langkah `1→0`/`2→1`/`3→2` dengan RBAC per tahap & guard `hasActiveCashoutLink()`).
  - `closeContract()` (hitung ulang coverage dari DB via `CashoutSourceRepository::getCoveredSummaryBySources()`, otomatis tetapkan `STATUS_VOID=3` bila terbayar 0 atau `STATUS_SELESAI_SEBAGIAN=2` bila terbayar > 0, void sisa termin ke `5`, tutup termin parsial sesuai `nominal_covered` + rebalance alokasi), `replaceSubkon()` (transaksi atomik tutup kontrak lama & terbitkan SPK subkon baru berantai `replaced_from_id`), `syncDetailPaymentFromCashout()` (lunas → `status=4, is_paid=1, cek_no=no_voucher`, kontrak `status=1`), `syncDetailRevertFromVoidCashout()` (revert lunas saat Cashout V2 di-void → `status=3, is_paid=0`, kontrak kembali `status=0`), `getHistory()`, `cleanNumeric()`, serta notifikasi via `NotifikasiService` (`NotificationEvent::CASHOUT_SUBKON`).
  - Delegator & method `@deprecated`: `pembayaran()` (Cut-off Opsi A: HTTP 422 + `redirect_url` prefill Cashout V2), `turunJatuhTempo()`, `ajukanSPP()`, `ajukanPencairan()`, `num()`.
- **Service (`app/Services/Keuangan/CashInReportService.php`):** `getAvailableYears(int $idProyek)`, `getSummary(int $idProyek, int $yearA, ?int $yearB = null)`, `getDetail(int $idProyek, array $request)`, `monthLabel(int $month)`
- **Service (`app/Services/Keuangan/HasilAkadReportService.php`):** `getAvailableYears(int $idProyek)`, `getSummary(int $idProyek, int $yearA, ?int $yearB = null)`, `getDetail(int $idProyek, array $request)`. Mendukung kategori aktif `'akad'` berdampingan dengan backward-compatibility `'penjualan'`, `'pengajuan'`, dan `'cair'`; kalkulasi key finansial `total_hasil_akad` (akumulasi `m.harga_kpr_acc` dari `mkdt`), `total_akad`, dan `total_penjualan` pada payload summary bulanan & total tahunan via helper `assignAkadRow()` dan `emptyAmounts()`; normalisasi parameter request dan whitelist ordering column DataTables detail (`konsumen`, `kavling`, `tipe_rumah`, `total_hasil_akad`, `nominal`, `booking_tgl`, `akad_tgl`, `harga_jual`, `total_sudah_cair`, `tanggal_pengajuan`, `tanggal_cair`) via `normalizeDataTableRequest()`.
- **Service (`app/Services/Keuangan/PrintService.php`):** `printSpptb(int $idKavling, int $idMkdt, int $idProyek)` (merender PDF `pdf/spptb-new` menggunakan `TransaksiRepository::getSpptbData()`, termasuk kolom `konsumen.status_pernikahan`), `printKuitansi($var)`, `printKuitansiUm($var)`, `printTagihan(string $noInv, int $actorId)` (Render PDF invoice/surat penagihan via mPDF dengan validasi `invoice_log` dan `kopsurat`, melempar `\DomainException` jika data tidak ditemukan), `renderKuitansiBinary($var)`, `renderKuitansiUmBinary($var)`, `renderTagihanBinary(string $noInv, int $actorId)`, `preparePenagihanPdfPayload(string $noInv, int $actorId)` (render PDF binary murni via `Mpdf_lib::renderBinary()` tanpa `exit;` untuk `Api\Keuangan\PrintController`), `exportPBataloskonPdf($id_proyek, $id_cluster, $id_jalan, ?string $progressToken = null)`, `exportPoskonPdf($id_proyek, $id_cluster, $id_jalan, $status, array $filters = [], ?string $progressToken = null)`, `exportPoskonXlsx($id_proyek, $id_cluster, $id_jalan, $status, array $filters = [], ?string $progressToken = null)` (orkestrasi ekspor PDF/XLSX Posisi Konsumen menggunakan filter penuh via `buildPoskonExportRows()`, resolusi judul proyek aman `resolvePoskonProjectName()`, pelaporan progress batch per baris `reportRowIterationProgress()`, dan guard `0` baris).
- **Service (`app/Services/Keuangan/DanaJaminanService.php`):** `getData(int $idMkdt, int $idKavling)`, `saveDanaAkad($request, int $actorId)`, `listPengajuan(int $idKavling)`, `storePengajuan($request, int $actorId)`, `cairkanPengajuan(int $idPengajuan, $request, int $actorId)`, `getHistory(int $idKavling)`, `rejectLegacyToggle()`, `getListDajam()`, `getMetaPayload()`, `getDownloadFile(int $idPengajuan)` (resolusi path lampiran dan signed download URL via `FileAccessService`), `getDanaAkadDetail(int $idMkdt, int $idKavling = 0)` (konsolidasi detail MKDT, konsumen, `list_dajam`, `dana_akad`, dan `list_pengajuan`).
- **Repository (`app/Repositories/Keuangan/BankRepository.php`):** `getAllBanks(?string $search = null)`, `getActiveBanks()`, `getBankById(int $id)`, `insertBank(array $data)`, `updateBank(int $id, array $data)`, `deleteBank(int $id)`
- **Repository (`app/Repositories/Keuangan/KeuanganRepository.php`):** `getTagihanById(int $idMkdt)`, `getTagihanTurunKPRById(int $idMkdt)`, `getAllJatuhTempo($id_proyek)`, `getLIKeu()`, `getClusterJalanOptions(int $idProyek)` (opsi filter cluster & jalan dengan `id_cluster`), `getBelumLunasQuery()`, `getBelumLunasGroupedQuery()`, `getAllGroupedQuery()`, `getLunasGroupedQuery()` (`cl.nama_cluster` + proyeksi `tipe_rumah` prioritas Harga Jual via `CAST` join `hargajual.id_tipe` + `k.tipe_manual`), `getListTagihanDetailById(int $idMkdt)` (`id_keuangan`), `getJatuhTempoByProyek(?int $idProyek = null)` (query daftar konsumen/kavling belum lunas per proyek untuk jatuh tempo KPR), `getRiwayatSuratQuery(int $idProyek, $idCluster = null, $idJalan = null, $statusTagihan = null)` (builder query riwayat surat penagihan `invoice_log` per proyek/cluster/jalan + filter `status_tagihan`)
- **Repository (`app/Repositories/Keuangan/LogPembayaranRepository.php`):** `getRiwayatBayarById(int $idMkdt)`, `getRiwayatBayarQuery($id_proyek, $id_cluster = null, $id_jalan = null)` (14-kolom DataTables legacy utuh untuk `Hermawan\DataTables`), `getRiwayatBayarRawQuery($id_proyek, $id_cluster = null, $id_jalan = null, $tanggal_mulai = null, $tanggal_selesai = null)` (query khusus SPA `?format=raw` dengan `nama_cluster`, `tipe_pricelist`, `tipe_rumah` prioritas Harga Jual, & filter tanggal), `getDetailsByPaymentIds(array $paymentIds)` (batch anti-N+1), `softDeleteAndReturnIdMkdt($idPembayaran)`, `getRiwayatBayarByIdPembayran($id)`, `getDetailRiwayatBayarById(int $id_Pembayaran)`, `getDistinctActiveMkdtIds()` (daftar unik `id_mkdt` aktif dari `log_pembayaran` untuk batch recalculation summary)
- **Repository (`app/Repositories/Keuangan/LogPembayaranTagihanRepository.php`):** `getDb()`, `getPaidByKeuanganMapByMkdt(int $idMkdt)`, `getPaidByKeuanganIds(array $keuanganIds)`, `getActiveTagihanByMkdt(int $idMkdt)`, `getAllTagihanByMkdt(int $idMkdt)`, `getAllocationsByPaymentIds(array $paymentIds)`, `hasAllocationsForKeuangan(int $idKeuangan)`, `insertBatchAllocations(array $rows)`, `deleteByPembayaran(int $idPembayaran)`, `recalculateSudahDibayarByMkdt(int $idMkdt)` (query pivot `log_pembayaran_tagihan` dengan guard `tableExists('log_pembayaran_tagihan')` untuk kompatibilitas test SQLite).
- **Model (`app/Models/LogPembayaranTagihanModel.php`):** Entitas CI4 untuk tabel pemilik `log_pembayaran_tagihan` (`id_pembayaran`, `id_keuangan`, `id_mkdt`, `nominal_alokasi`, `is_auto`, `urutan`, `add_by`).
- **Repository (`app/Repositories/Keuangan/PaymentSummaryRepository.php`):** `updateCategory(int $idMkdt, string $kategori, float $amount)`, `setToZero(int $id_mkdt)`, `setCategory(int $idMkdt, string $kategori, float $value)`
- **Repository (`app/Repositories/Keuangan/FinanceLedgerRepository.php`):** `findBySource(string $sourceType, int $sourceId)`, `upsertBySource(array $payload)`, `voidBySource(string $sourceType, int $sourceId, ?int $actorId = null)`, `sumIncome(array $filters = [])`
- **Repository (`app/Repositories/Keuangan/PajakRepository.php`):** `linkKavling(int $idKavling, int $idPajak)`, `getPajakBundleByKavling(int $idKavling)` (join `kavling`, `mkdt`, `konsumen`, `legal`, `pajak`, `users` + `file_ajb`/`file`/`file_ppn`), `getLatestFilesByCategories(int $idKavling, array $categories, ?int $idGroup = null)`, `insertFileUpload(array $data)`, `getTarifPph()`, `getTarifPpn()`.
- **Repository (`app/Repositories/Keuangan/DireksiRepository.php`):** `getDiskresiByKavling(int $idKavling)`, `updateDiskresiKavling(int $idKavling, array $data)`, `getPendingTagihan()`, `getHistoryTagihan()`, `findUserById(int $userId)`, `findInvoiceByNoInv(string $noInv)`, `updateInvoiceSignature(string $noInv, array $data)`, `insertInvoiceStatusLog(array $data)`.
- **Repository (`app/Repositories/Keuangan/PenagihanRepository.php`):** `getDb()`, `getKavlingForPayment()`, `getMkdtRow()`, `isMkdtBookingPaid()`, `updateMkdt()`, `insertLogPembayaran()`, `getProfilePerusahaan()`, `getMkdtWithKonsumen()`, `getKeuanganByMkdt()`, `getLogPembayaranWithUserByMkdt()`, `getInvoicesByMkdt()`, `getKodeKeuanganByMkdt()`, `getRiwayatTagihan()`, `findDuplicateNomorSurat()`, `findInvoiceByNoInv()`, `findLastInvoiceByPrefix()`, `insertInvoice()`, `updateInvoice()`, `insertInvoiceStatusLog()`, `getProyekInfoForInvoice()`, `getKonsumenSummary()`, `getKavlingLocationSummary()`, `getKaryawanNameByUserId()`, `getFirstKopsuratLokasi()`, CRUD `kopsurat` (`getKopsuratListObjects()`, `getKopsuratListArrays()`, `findKopsuratObject()`, `findKopsuratArray()`, `insertKopsurat()`, `updateKopsurat()`, `deleteKopsurat()`, `countInvoicesUsingKopsurat()`).
- **Repository (`app/Repositories/Keuangan/BookingPaymentRepository.php`):**
  - `findProjectIdByMkdt(int $idMkdt)`: Resolusi `id_proyek` menggunakan `LEFT JOIN` (`kavling`, `jalan`, `cluster`) + `COALESCE(c.id_proyek, m.id_proyek)` (beserta fallback aman bila tabel `kavling` tidak ada pada skema minimal SQLite) sehingga transaksi NUP tanpa kavling tidak gagal `409`.
  - `clearVerification(int $idMkdt)`: Mengosongkan `verified_by = null`, `verified_at = null`, dan memperbarui `updated_at` pada `mkdt_booking_payment`.
  - `findUsernameById(?int $userId)`: Lookup nama pengguna (`users.username`) untuk metadata verifier booking.
  - `getVerifiedList(int $idProyek, array $filters = [])`: Query paginasi daftar booking fee terverifikasi (`verified_at IS NOT NULL`, `COALESCE(cl.id_proyek, m.id_proyek) = $idProyek`) termasuk NUP tanpa kavling, promo Rp 0, `Lunas`, `Akad`, serta jumlah `shared_owners_count` lewat helper privat `buildVerifiedQuery()`.
  - Operasi inti booking & rekonsiliasi: `mkdt(int $id, bool $lock = false)`, `link(int $id, bool $lock = false)`, `owners(int $payment)`, `payment(int $id)`, `details(int $payment)`, `bookingRows(int $id, bool $deleted = false)`, `item(string $category, ?string $name = null)`, `write(string $table, array $data, array $where = [])`, `saveLink(int $id, ?int $payment, array $extra = [])`, `separateBookingSql()`, `effectiveCategorySql()`, `installmentSummary(int $id)`, `recalculate(int $id)`.
- **Repository (`app/Repositories/Keuangan/PencairanAkadListRepository.php`):** `buildListQuery(array $filters)` (`nama_cluster` & proyeksi `tipe_rumah` prioritas Harga Jual via `CAST` join `hargajual.id_tipe` + `k.tipe_manual`), `getSummary(array $filters, string $search = '')`
- **Repository (`app/Repositories/Keuangan/CashOutRepository.php`):** `getListItem(string $search = '')`, `getListItemSelect2(string $search = '')`, `getKavlingDetail(int $idKavling)` (mengambil detail kavling beserta `id_proyek`, `nama_proyek`, `id_cluster`, `nama_cluster`, `kavling_label`, `luas_kavling`, `nama_tipe`, dan `id_mkdt`), `getRiwayatBayarCashOutByIDKavling(int $id_kavling)` (diperkaya metadata V2: `id_coa`, `coa_no_akun`, `coa_nama_akun`, `id_coa_kas`, `coa_kas_no_akun`, `coa_kas_nama_akun`, `penerima`, `lampiran_path`/`name`, `total_header`, `allocation_type`, `target_scope`, serta ringkasan batch `kavling_count` & `sources_count`). *(Orphan dead method `softDelete()` telah dihapus pada Fase A `2026-11-26`).*
- **Repository (`app/Repositories/Keuangan/Cashout/CashoutKavlingRepo.php`):** `getDataTables(array $var)` (memisahkan `cashout_alokasi` yang terhubung sumber `cashout_subkon_detail` ke kolom `total_subkon` bersama historis `cashout_subkon_allocation` agar 0 double-counting dengan `total_cashout_keu`), `getDetailList(int $idKavling)` (gabungan cashout keuangan + subkon V2 + pajak terurut tanggal terbaru dengan metadata V2 lengkap), `getCashoutRowsByKavling(int $idKavling)` (query `cashout_alokasi` + `cashout` + `coa` biaya/kas + `cashout_source` penanda `departemen='Subkon'`, `source_type='cashout_subkon_v2'`).
- **Repository (`app/Repositories/Keuangan/Cashout/CashoutSubkonRepo.php`):** `getSubkonByID()`, `dataTablesBaseQuery()` / `getDataTables()` & `getQueueCounts(?int $idProyek)` (kompatibel penuh MySQL 8 strict mode `tanggal_jatuh_tempo > '1000-01-01'` & `MAX(...)` + full `groupBy` `ONLY_FULL_GROUP_BY`, agregat coverage aktif `cashout_source` + `cashout` memakai ANSI `CASE WHEN` untuk menghitung pencairan parsial Cashout V2 ke `total_sudah_cair`, mengurangi `total_hutang`, dan menyaring `tanggal_hutang_list` hanya untuk termin bersisa > 0, filter `queue_filter`/`termin_status`/`overdue` via `EXISTS` anti-duplikasi, serta pengecualian termin `status=5`), `sortDetailsByTermin(array $rows)` (pengurutan deterministik natural numeric pada pola `/\btermin\s*(\d+)/i` lalu tie-breaker `id_cashout_subkon_detail ASC` untuk nama termin bebas; diterapkan bersama `orderBy('id_cashout_subkon_detail', 'ASC')` pada `getListItemDetailByIDCashoutsubkon()`, `getDetailByCashoutSubkonID()`, & `getDetailsByCashoutSubkonIds()` agar urutan termin di `#modal-cashout-subkon` & child row selalu konsisten pasca mutasi status), `getDetailsByIds()`, `hasActiveCashoutLink()`, `findActiveContractConflictsByKavlings()` (`status = 0`), `getRelatedContractsByKavlings()` & `getContractChainInfo()` (`related_contracts`, `replaced_from`, `replaced_by`), `rebalanceDetailAllocationsForNominal()`, `syncAutomaticDetailAllocations()` (dilindungi dari penimpaan bila kontrak memiliki `cashout_source`/ledger aktif), `saveHistory()`, `getListCashoutKavling()`, `getCashoutSubkonByID()`.
- **Repository (`app/Repositories/Keuangan/CashInReportRepository.php`):** `getAvailableYearBounds(int $idProyek)`, `getMonthlyPaymentTotals(int $idProyek, array $years)`, `getMonthlyAkadTotals(int $idProyek, array $years)`, `getDetailRows(int $idProyek, int $year, int $month, string $category, array $dataTable)`
- **Repository (`app/Repositories/Keuangan/HasilAkadReportRepository.php`):** `getAvailableYearBounds(int $idProyek)`, `getMonthlyAkadTotals(int $idProyek, array $years)` (mengakumulasikan `m.harga_kpr_acc` sebagai `total_hasil_akad`), `getMonthlyPengajuanTotals(int $idProyek, array $years)`, `getMonthlyPaymentTotals(int $idProyek, array $years)`, `getDetailRows(int $idProyek, int $year, int $month, string $category, array $dataTable)`. Dilengkapi builder kueri detail modular `compileDetailQuery()` dengan helper SQL builder: `tipeRumahSql()`, `isSubsidiSql()`, dan `totalSudahCairSql()` untuk join ke tabel `tipe` dan `hargajual` serta subquery agregasi pencairan; perluasan multi-column search builder untuk DataTables server-side (`tipe_rumah`, `alamat_kavling`, `nama_konsumen`, `jenis_laporan`, `tanggal_transaksi`).
- **Repository (`app/Repositories/Keuangan/SpptbRepository.php`):** `getLatestByMkdtId(int $idMkdt, int $limit = 3)`, `insertFile(int $idMkdt, string $lokasi, int $actorId)` (Menyimpan metadata unggahan file SPPTB dan surat kuasa ke tabel `file_spptb`)
- **Frontend Assets (`public/assets/js/laporan-hasil-akad.js`):** Menangani rendering matriks komparasi 3 kolom (`Total Hasil Akad`, `Total Pengajuan`, `Total Cair`), chart bulanan berlabel `Total Hasil Akad <Tahun>`, dan modal detail dinamis server-side DataTables:
  - Detail `Total Hasil Akad` (6 kolom): `Nama Konsumen / Kavling` (gabungan nama konsumen, alamat kavling, tipe rumah + badge Subsidi/Komersil rata kiri), `Tgl Booking`, `Tgl Akad`, `Total Hasil Akad` (nominal `m.harga_kpr_acc` tebal), `Total Sudah Cair` (nominal pencairan hijau tebal + pill badge persentase ketercairan), dan `Aksi` (Detail Kavling Siteplan & Kelola Pencairan Akad).
  - Detail `Total Pengajuan` & `Total Cair` (5 kolom): `Nama Konsumen / Kavling` (gabungan rata kiri), `Tgl Pengajuan`, `Status & Rincian` (teks rincian item termin/retensi di baris 1, horizontal flexbox badge status di kiri dan tanggal pencairan di kanan pada baris 2), `Nominal` (tebal rata kanan), dan `Aksi`.
  - Helper rendering modular: `renderKonsumenKavling(row)`, `renderStatusRincian(row, category)`, dan `renderActionButtons(row)`.
- **View & Modal Detail Integration (`app/Views/laporan/hasil-akad.php`):** Mengintegrasikan partial stylesheet `<style><?= view('siteplan/partials/modal_detail_styles') ?></style>`, vendor assets Flatpickr (CSS/JS) & Select2 (CSS/JS), serta inisialisasi lingkungan JS yang tahan redeklarasi (`window.base_url` dan `window.loaded = window.loaded || []`) untuk menjamin render modal detail kavling (`siteplan-detail-modal.js`) berjalan mulus tanpa error JS/CSS.
- **Service Dependency (`app/Services/FileAccessService.php`):** Otorisasi whitelist kategori berkas `'gambar_kerja'` dibuka untuk role Keuangan (`3`) bersama seluruh peran operasional (`[1, 2, 3, 4, 5, 6, 7, 8, 9, 10]`), memastikan denah arsitektur kavling dapat diakses dan ditampilkan di modal detail kavling tanpa HTTP 403 Forbidden.
- **Frontend Assets (`public/assets/js/siteplan/keuangan.js`):**
  - Guard inisialisasi plugin `.richText()` (`if ($.fn && typeof $.fn.richText === "function")`) untuk elemen `#idk-rincian`, `#snk`, dan `#status_keterangan` agar aman di halaman tanpa richText seperti `/cashout/kavling`.
  - **Blok Cashout V2 (`#modal-cashout-keu`):** Migrasi penuh fungsi `isi_cashout()`, `save_cashout()`, `void_cashout()`, dan alias `hapus_cashout()` ke endpoint Full JSON V2 (`/api/keuangan/cashout-v2/kavling/{id}`, `/api/keuangan/cashout-v2/meta`, `/api/keuangan/cashout-v2/save`, `/api/keuangan/cashout-v2/void/{id}`) dengan 0 panggilan ke route legacy `/keuangan/cashout/*`. Dilengkapi cache meta proyek, Select2 COA Biaya (wajib) + auto-default `coa_item_default`, Select2 COA Kas/Bank (opsional), field Penerima, Dropzone unggah lampiran (`FormData`), panel sumber pembayaran departemen (`#co-sumber-wrapper`) dengan auto-fill nominal opsional, tabel riwayat 6 kolom (Voucher, COA, Kas, Penerima, badge Multi-Kavling, Signed URL `FileAccessService`), dialog Void wajib `void_reason` + peringatan multi-kavling/sumber, perbaikan bug `#fm-co-label_bookingfee` (`konsumen.booking_fee`), `initModalListener` dengan bypass pasca-submit, auto-inisialisasi Flatpickr `#co-tgl_bayar`, serta broadcast event `sigapp:cashout-updated` & refresh otomatis `#cashout-kavling-table`.
- **Frontend Assets (`public/assets/js/cashout_kavling/index.js`):**
  - Tabel rekap `/cashout/kavling` (`#cashout-kavling-table`) beserta child row detail `.ck-detail-table` yang diselaraskan ke metadata Cashout V2 (`no_voucher`, `departemen`, COA Biaya/Kas, `penerima`, badge `Multi-Kavling` + `Total Voucher`, & kolom Lampiran Signed URL kondisional) serta auto-refresh child row terbuka saat event `sigapp:cashout-updated` terpicu dari modal `#modal-cashout-keu`.
- **View PDF (`app/Views/pdf/tagihan_keuangan.php`):** Helper `format_date($d)` (menggantikan typo lama `foramt_date()` dan mencegah kegagalan render/PCRE Dompdf pada input tanggal kosong/non-ISO).
- **View PDF (`app/Views/pdf/spptb-new.php`):** Blok data pasangan (baris 357–430) menggunakan closure lokal `$formatPasanganField` untuk menampilkan `"-"` secara null-safe ketika `status_pernikahan` bernilai `'belum kawin'` (case-insensitive & trimmed) atau ketika `nama_pasangan`, `nik_pasangan`, `hp_pasangan`, maupun `instansi_pasangan` bernilai `null` / `""` / spasi kosong, serta melindungi akses `status_pekerjaan_pasangan` dengan `?? ''`.
- **View (`app/Views/keuangan/list-tagihan.php`):** Menambahkan Tab ke-4 `#tab_booking_terverifikasi-tab` (`BOOKING FEE TERVERIFIKASI`) dan panel `#tab_booking_terverifikasi` (`#table_booking_terverifikasi`, `#btn_refresh_booking_terverifikasi`); memuat `public/assets/css/booking-fee.css` dan `public/assets/js/keuangan/booking-verified.js` dengan cache-busting `filemtime()`; menginisialisasi lazy tab via `shown.bs.tab` (`BookingVerifiedTab.init()` / `adjust()`) dan reload filter; mengisolasi listener search Tab 1 menjadi `#data_table_filter input`; mengangkat `riwayatBayarTable` ke scope bersama `listTagihanTable`; menyelaraskan `formatTagihanChild()` (9→8 kolom), menampilkan `nominal_terbayar`, `sisa_tagihan`, dan badge status `PARSIAL` pada child row maupun `#detailDrawerModal`, serta me-refresh cache saat riwayat pembayaran dihapus; serta mengekspor `window.refreshTagihanList(keepModalOpen = false)` sebagai wrapper aman untuk `isi_data()`.
- **View & Frontend Assets Modal Bayar Tagihan (`app/Views/keuangan/partials/modal_bayar_tagihan.php`, `public/assets/css/tagihan-bayar-modal.css`, `public/assets/js/tagihan-bayar-modal.js`):**
  - `modal_bayar_tagihan.php`: Memuat `public/assets/css/tagihan-bayar-modal.css` (`?v=<?= filemtime(...) ?>` dengan guard `$GLOBALS['__sigapp_tagihan_bayar_modal_css_loaded']`), memindahkan ringkasan ke `#keu-payment-summary-section` kolom kiri, memindahkan `#keu-alloc-toolbar` & `#tb-data-tagihan` interaktif ke dalam Form Bayar kolom kanan (berlaku bersama di `list-tagihan.php` dan `siteplan/keuangan.php`), serta menyinkronkan `#bt-for` hidden.
  - `public/assets/css/tagihan-bayar-modal.css`: Stylesheet eksternal hasil ekstraksi CSS `modal_bayar_tagihan.php` ter-scope `#modal_divisi3` (layout alokasi interaktif, `#keu-alloc-toolbar`, `#tb-data-tagihan`, status badge `LUNAS`/`PARSIAL`/`BELUM LUNAS`/`VOID`, responsif mobile).
  - `public/assets/js/tagihan-bayar-modal.js`: Mesin alokasi tagihan dual-mode **Auto-FIFO** (`jatuh_tempo_tgl ASC`) dan **Manual Override** (urutan klik checkbox, edit nominal per baris, serta tombol `#btn-keu-reset-auto`), validasi & pengiriman `allocation_mode` + `tagihan_allocations` ke `/pembayaran/simpan`, penghapusan toggle manual `save_sb()`, serta mempertahankan fitur booking fee (`window.confirmUnverifyBookingFee`, `unverifyBookingFee()`, `syncTagihanViewsAfterBookingChange()`, `keuFormatDate()`, `keuFormatDateTime()`, `renderBookingFee()`, `verifyBookingFee()`, `printBookingReceipt()`).
- **Frontend Assets (`public/assets/js/keuangan/booking-verified.js`):** Modul IIFE `window.BookingVerifiedTab = { init, reload, adjust }` untuk lazy DataTable server-side ke `POST /api/tagihan/booking/terverifikasi`, rotasi CSRF `csrfHash` pada `dataSrc`/`error`, rendering client-side 5 kolom Pure JSON ter-escape (`renderUnitCell()`, `renderBookingFeeCell()`, `renderVerifikasiCell()`, `renderAksiCell()`, `renderStatusMkdtBadge()`), serta event delegation aksi `.btn-unverify-booking` (ke `window.confirmUnverifyBookingFee`), `.btn-print-booking-verified`, `.btn-open-booking-modal`, `#btn_refresh_booking_terverifikasi`, dan Enter-search `#table_booking_terverifikasi_filter input`.
- **Frontend Assets (`public/assets/js/tagihan-bayar-modal.js`):** Lihat rincian integrasi penuh pada poin *View & Frontend Assets Modal Bayar Tagihan* di atas (`confirmUnverifyBookingFee`, `syncTagihanViewsAfterBookingChange`, serta dual-mode Auto-FIFO / Manual Override alokasi tagihan).
- **Frontend Stylesheet (`public/assets/css/booking-fee.css`):** Styling ter-scope `#modal_divisi3` (`box-sizing` & `overflow` containment pada `.booking-fee-card`, wrap penuh `.booking-fee-history-row` & `.booking-fee-history-actions .btn`, stack vertikal `.booking-fee-verified-meta`, `.booking-fee-lock-note`) dan `.list-tagihan-page` (`.booking-verified-header`, `.booking-verified-subtitle`, `#table_booking_terverifikasi` `#eef5ff`/`#2057a3`, soft tinted badges `.booking-verified-badge-*`, `.booking-verified-actions`, mobile tabs 1 baris horizontal scroll `@media (max-width: 767.98px)`, serta `.swal2-container { z-index: 12000 !important; }`).
- **Cashout V2, Master COA, Sumber Pembayaran, & Laporan Cashout (`2026-11-26`):**
  - **Controllers (`Web/Api` `CoaController`, `SumberPembayaranController`, `CashoutController` / `CashoutV2Controller`, `CashoutReportController`):** Endpoint halaman Web & Pure JSON API untuk hierarki COA per proyek + import Excel, daftar sumber pembayaran departemen (`Produksi`, mendukung filter `id_cluster`/`id_jalan` serta `cluster_options`/`jalan_options` di `meta`), transaksi Cashout V2 (`direct`/`auto_equal`/`manual`/`umum` + filter `id_cluster`/`id_jalan` + void + lampiran `cashout_lampiran`), dan laporan Cashout (per COA, Kavling vs Umum + rekonsiliasi ledger di level proyek/cluster/jalan, Belum Dicashout, serta endpoint drill-down berpaginasi `GET|POST /api/keuangan/laporan-cashout/transaksi` via `CashoutReportController::transaksi()`).
  - **Services (`CoaService`, `SumberPembayaranService`, `ProduksiSourceAdapter` via `SourceAdapterInterface`, `CashoutReportService`):** Parser Excel export Accurate (auto-skip header halaman berulang) & template 4-kolom, mapping default item -> COA, adapter sumber departemen (`bayar_produksi`) dengan status coverage, deteksi selisih snapshot, & filter lokasi (`id_cluster`/`id_jalan`), serta agregasi laporan + rekonsiliasi ledger (`selisih = 0`) dan `CashoutReportService::getTransaksiListPaginated()` (server-side pagination `page`/`per_page` + Signed URL `lampiran_access_url` via `FileAccessService`).
  - **Repositories & Models (`CoaRepository`, `CashoutSourceRepository`, `CashoutAlokasiRepository`, `CashoutReportRepository`; `CoaModel`, `CoaItemDefaultModel`, `CashoutAlokasiModel`, `CashoutSourceModel`):** Pengelolaan master `coa`, `coa_item_default`, alokasi per kavling/umum (`cashout_alokasi`), tautan sumber departemen (`cashout_source`), filter lokasi `id_cluster`/`id_jalan` (`CashOutRepository::getListV2()`, `CashoutReportRepository::{getSummaryPerCoa,getUmumList,getLedgerCashoutTotal}`), serta `CashoutReportRepository::getTransaksiListPaginated()`.
  - **Views & Assets:** `app/Views/keuangan/{coa,sumber_pembayaran,cashout,laporan_cashout}/` (termasuk `app/Views/keuangan/laporan_cashout/partials/transaksi_modal.php` untuk `#modal-laporan-cashout-list`) beserta CSS & JS (`keuangan-coa.{css,js}`, `keuangan-sumber-pembayaran.{css,js}`, `keuangan-cashout.{css,js}`, `keuangan-laporan-cashout.{css,js}`), mencakup perbaikan flexbox footer `#modal-cashout-form` + `window.initModalListener('#modal-cashout-form')` (bypass `isConfirmedClose` saat submit sukses), opsi & auto-prefill kavling tanpa konsumen (`'Belum ada konsumen'`), pembukaan kunci form `#modal-cashout-keu` (`public/assets/js/siteplan/keuangan.js`) untuk kavling tanpa konsumen, default filter tanggal 1–akhir bulan berjalan + pintasan (`7 Hari`, `1 Bulan`, `Tahun Berjalan`), dan cascading filter global `Cluster` & `Jalan`.
- **Workflow Cashout Subkon, Integrasi Cashout V2 Multi-Kavling, & Ganti/Void Subkon (`2026-11-27`):**
  - **CSS (`public/assets/css/keuangan-cashout-subkon.css`):** Stylesheet eksternal ter-scope `.cashout-subkon-page` dan `#modal-cashout-subkon` / `#modal-subkon-close-replace` (`#2057a3`, Action Queue Pills mobile 1-baris, progress stepper 5-tahap, badge status kontrak `0..3` & overdue, dropzone `.bpb-dropzone`, dark-mode).
  - **JS (`public/assets/js/keuangan-cashout-subkon.js` & `public/assets/js/siteplan/cashout_subkon.js`):** Halaman `/cashout/subkon` memakai `permissions` & live `queue_counts` dari `GET /api/keuangan/cashout-subkon/meta`, DataTables `?format=raw`, Action Queue Pills, progress stepper 5-step, batch toolbar Kontrabon/SPP/Direksi/Cairkan ke Cashout V2, Zero Re-Typing Direksi, & Undo 1 langkah. Modal `#modal-cashout-subkon` (`siteplan/cashout_subkon.js`, mempertahankan signature global `window.openCOSubkon(...)`) mendukung form termin dinamis (tambah/edit/hapus + preset 6 termin), tab *Riwayat Perubahan Status*, switcher kontrak historis (`related_contracts`, `replaced_from`, `replaced_by`), dokumen SPK via `FileAccessService`, handoff *"Cairkan di Cashout"*, dan modal `#modal-subkon-close-replace` (`window.openSubkonCloseReplaceModal()`).
  - **Views (`app/Views/cashout_subkon/index.php`, `app/Views/cashout_subkon/partials/close_replace_modal.php`, & `app/Views/siteplan/cashout_subkon.php`):** Bebas inline `<style>`/`<script>` panjang (memakai `filemtime()`), mencakup modal Hentikan/Void Kontrak & Ganti Subkon atomik (`#modal-subkon-close-replace` dengan prediksi otomatis `Void` vs `Selesai Sebagian`, auto-fill sisa nominal, & preset 6 termin).
  - **Integrasi Multi-Kavling Subkon (`app/Views/keuangan/cashout/partials/form_modal.php`, `public/assets/js/keuangan-cashout.js`, `keuangan-sumber-pembayaran.js`, `keuangan-laporan-cashout.js`, `siteplan/keuangan.js`):** Auto-prefill multi-kavling dari `?prefill_sources=` maupun Source Picker (`computeSourceKavlingBreakdown`, `applySourcesPrefillMetadataAndAllocations`, auto-isi Penerima & Item `Pembayaran Subkon` + COA default, mode `manual` selisih Rp 0), badge `Subkon / Kontraktor` & `Multi-Kavling`, rincian alokasi kavling `#ksmb-detail-alloc-card` di Sumber Pembayaran, serta guard blokir pencairan subkon multi-kavling di `#modal-cashout-keu` (`siteplan/keuangan.js`).
- **Hasil Akad / Pencairan Akad — Modal Batch & Workflow 4-Langkah (`2026-11-28`):**
  - **Views (`app/Views/keuangan/list-hasil-akad.php`, `app/Views/keuangan/partials/modal_batch_pengajuan.php`, `modal_batch_pencairan.php`, `modal_pencairan_akad.php`):** Bebas inline `<style>` & `<script>` (memuat `assets/css/hasil-akad.css` & `assets/js/hasil-akad.js` dengan `?v=<?= filemtime(...) ?>` serta guard PHP `$GLOBALS['sigapp_hasil_akad_css_loaded']` pada partial `modal_pencairan_akad.php` untuk pemanggil lintas halaman `siteplan/keuangan.php` & `laporan/hasil-akad.php`). Modal batch memakai `<form class="modal-content">` (direct flex children `.modal-header`/`.modal-body`/`.modal-footer` untuk `.modal-dialog-scrollable`), standar header modal `sigapp-ui-acuan`, kontras `#batch-modal-grand-total` (`#163f78` tanpa `text-white`), dan kotak collapsible `#batch-needs-setup-box`. Modal kelola single dilengkapi stepper 4-langkah `#pa-workflow-stepper`, 3 tombol cepat Termin (`#pa-btn-preset-100`, `#pa-btn-preset-306010`, `#pa-btn-add-tenor-manual`), input `tanggal_rencana_cair` & dropzone `lampiran_surat`, serta 9 kolom `#tbl-pencairan-akad-pengajuan`.
  - **CSS (`public/assets/css/hasil-akad.css`):** Stylesheet eksternal ter-scope penuh (`.list-hasil-akad-page`, `#modal-filter`, `#modal_batch_pengajuan`, `#modal_batch_pencairan`, `#pencairan_akad_modal`, `.swal2-container { z-index: 12000 !important; }`).
  - **JS (`public/assets/js/hasil-akad.js` & `public/assets/js/pencairan-akad-modal.js`):** Script halaman `/keuangan/hasil-akad/list` dengan `window.initModalListener` + bypass `.data('isConfirmedClose', true)` pada `#modal_batch_pengajuan` & `#modal_batch_pencairan`, handler `needs_setup_kavlings` (pintas *"Atur Retensi/Termin"*), serta listener `$(document).on('pencairanAkad:updated', ...)`. Script modal single menangani stepper 4 langkah, preset Termin tanpa popup/overwrite baris terkunci, auto-fill tanggal hari ini, validasi nominal cair client-side, resolusi `#pa-label-konsumen`, rendering `nomor_batch` & Signed URL `access_url`, serta broadcast event `pencairanAkad:updated`.

## Deprecated & Legacy Shims
### Zero-Downtime Class Shims (44 file — Fase 1 s/d Fase 5 `2026-11-13`)
Seluruh kelas shim di bawah ini dipertahankan sementara di namespace/lokasi asal sebagai *Zero-Downtime Shims* (`extends` / delegasi ke kelas modular di `*\Keuangan\*`) dan berstatus `@deprecated`:
- **Controller Shims — Fase 5 (Opsi A — 3 file):**
  - `app/Controllers/Keuangan.php` (`App\Controllers\Keuangan`) -> Delegasi ke controller modular `\App\Controllers\{Web,Api}\Keuangan\{PenagihanController,TagihanController,PembayaranController,PrintController,DanaJaminanController,BankKprDisbursementController}` melalui `initDelegate(\CodeIgniter\Controller $controller): \CodeIgniter\Controller` (mencatat `DEPRECATED_KEUANGAN_HIT` warning log pada `initController()` serta pada 4 orphan legacy methods: `getCashOut()`, `saveCashOut()`, `get_riwayat_gantinama()`, `isSudahBayar($id)`).
  - `app/Controllers/Pajak.php` (`App\Controllers\Pajak`) -> Extends `\App\Controllers\Api\Keuangan\PajakController` (mencatat `DEPRECATED_KEUANGAN_HIT` warning log pada `initController()`).
  - `app/Controllers/Direksi.php` (`App\Controllers\Direksi`) -> Extends `\App\Controllers\Api\Keuangan\DireksiController` dengan delegasi Web `tagihan()` dan `export_xlsx()` ke `\App\Controllers\Web\Keuangan\DireksiController` (mencatat `DEPRECATED_KEUANGAN_HIT` warning log pada `initController()`).
- **Controller Shims — Fase 4 (3 file):**
  - `app/Controllers/CashOut.php` (`App\Controllers\CashOut`) -> Gunakan `\App\Controllers\Api\Keuangan\CashOutController` (mencatat `DEPRECATED_KEUANGAN_HIT` warning log pada `initController()`)
  - `app/Controllers/Keuangan/Cashout/CashoutKavling.php` (`App\Controllers\Keuangan\Cashout\CashoutKavling`) -> Gunakan `\App\Controllers\Web\Keuangan\Cashout\CashoutKavlingController` atau `\App\Controllers\Api\Keuangan\Cashout\CashoutKavlingController` (mencatat `DEPRECATED_KEUANGAN_HIT` warning log pada `initController()`)
  - `app/Controllers/Keuangan/Cashout/CashoutSubkon.php` (`App\Controllers\Keuangan\Cashout\CashoutSubkon`) -> Gunakan `\App\Controllers\Web\Keuangan\Cashout\CashoutSubkonController` atau `\App\Controllers\Api\Keuangan\Cashout\CashoutSubkonController` (mencatat `DEPRECATED_KEUANGAN_HIT` warning log pada `initController()`)
- **Controller Shims — Fase 3 (3 file):**
  - `app/Controllers/PencairanAkad.php` (`App\Controllers\PencairanAkad`) -> Gunakan `\App\Controllers\Api\Keuangan\PencairanAkadController` (API) atau `\App\Controllers\Web\Keuangan\PencairanAkadController` (Web: `listHasilAkad()`, `importForm()`, `exportTemplate()`)
  - `app/Controllers/PencairanJaminan.php` (`App\Controllers\PencairanJaminan`) -> Gunakan `\App\Controllers\Api\Keuangan\DanaJaminanController` (mencatat `DEPRECATED_KEUANGAN_HIT` warning log pada `initController()`)
  - `app/Controllers/DanaAkad.php` (`App\Controllers\DanaAkad`) -> Gunakan `\App\Controllers\Api\Keuangan\DanaJaminanController` (mencatat `DEPRECATED_KEUANGAN_HIT` warning log pada `initController()`)
- **Controller Shims — Fase 2 (3 file):**
  - `app/Controllers/Tagihan.php` (`App\Controllers\Tagihan`) -> Gunakan `\App\Controllers\Api\Keuangan\TagihanController` (API) atau `\App\Controllers\Web\Keuangan\TagihanController` (Web: `listTagihan()`, `riwayatBayarIndex()`)
  - `app/Controllers/Pembayaran.php` (`App\Controllers\Pembayaran`) -> Gunakan `\App\Controllers\Api\Keuangan\PembayaranController` (API) atau `\App\Controllers\Web\Keuangan\PrintController` (Web: `printPembayaran()`, `printPembayaranUm()`)
  - `app/Controllers/PrintController.php` (`App\Controllers\PrintController`) -> Gunakan `\App\Controllers\Web\Keuangan\PrintController`
- **Controller Shims — Fase 1 (7 file):**
  - `app/Controllers/ListBank.php` (`App\Controllers\ListBank`) -> Gunakan `\App\Controllers\Web\Keuangan\BankController`
  - `app/Controllers/Api/BankController.php` (`App\Controllers\Api\BankController`) -> Gunakan `\App\Controllers\Api\Keuangan\BankController`
  - `app/Controllers/Api/BookingPaymentController.php` (`App\Controllers\Api\BookingPaymentController`) -> Gunakan `\App\Controllers\Api\Keuangan\BookingPaymentController`
  - `app/Controllers/Web/CashInReportController.php` (`App\Controllers\Web\CashInReportController`) -> Gunakan `\App\Controllers\Web\Keuangan\CashInReportController`
  - `app/Controllers/Api/CashInReportController.php` (`App\Controllers\Api\CashInReportController`) -> Gunakan `\App\Controllers\Api\Keuangan\CashInReportController`
  - `app/Controllers/Web/HasilAkadReportController.php` (`App\Controllers\Web\HasilAkadReportController`) -> Gunakan `\App\Controllers\Web\Keuangan\HasilAkadReportController`
  - `app/Controllers/Api/HasilAkadReportController.php` (`App\Controllers\Api\HasilAkadReportController`) -> Gunakan `\App\Controllers\Api\Keuangan\HasilAkadReportController`
- **Service Shims (14 file):**
  - `app/Services/KeuanganService.php` -> Gunakan `\App\Services\Keuangan\KeuanganService`
  - `app/Services/PembayaranService.php` -> Gunakan `\App\Services\Keuangan\PembayaranService`
  - `app/Services/PajakService.php` -> Gunakan `\App\Services\Keuangan\PajakService`
  - `app/Services/FinanceLedgerService.php` -> Gunakan `\App\Services\Keuangan\FinanceLedgerService`
  - `app/Services/BankKprDisbursementService.php` -> Gunakan `\App\Services\Keuangan\BankKprDisbursementService`
  - `app/Services/BankService.php` -> Gunakan `\App\Services\Keuangan\BankService`
  - `app/Services/BookingPaymentService.php` -> Gunakan `\App\Services\Keuangan\BookingPaymentService`
  - `app/Services/BookingFeeMigrationService.php` -> Gunakan `\App\Services\Keuangan\BookingFeeMigrationService`
  - `app/Services/PencairanAkadService.php` -> Gunakan `\App\Services\Keuangan\PencairanAkadService`
  - `app/Services/CashOutService.php` -> Gunakan `\App\Services\Keuangan\CashOutService`
  - `app/Services/CashInReportService.php` -> Gunakan `\App\Services\Keuangan\CashInReportService`
  - `app/Services/HasilAkadReportService.php` -> Gunakan `\App\Services\Keuangan\HasilAkadReportService`
  - `app/Services/PrintService.php` -> Gunakan `\App\Services\Keuangan\PrintService`
  - `app/Services/DanaJaminanService.php` -> Gunakan `\App\Services\Keuangan\DanaJaminanService`
- **Repository Shims (11 file):**
  - `app/Repositories/KeuanganRepository.php` -> Gunakan `\App\Repositories\Keuangan\KeuanganRepository`
  - `app/Repositories/LogPembayaranRepository.php` -> Gunakan `\App\Repositories\Keuangan\LogPembayaranRepository`
  - `app/Repositories/PaymentSummaryRepository.php` -> Gunakan `\App\Repositories\Keuangan\PaymentSummaryRepository`
  - `app/Repositories/FinanceLedgerRepository.php` -> Gunakan `\App\Repositories\Keuangan\FinanceLedgerRepository`
  - `app/Repositories/PajakRepository.php` -> Gunakan `\App\Repositories\Keuangan\PajakRepository`
  - `app/Repositories/BookingPaymentRepository.php` -> Gunakan `\App\Repositories\Keuangan\BookingPaymentRepository`
  - `app/Repositories/PencairanAkadListRepository.php` -> Gunakan `\App\Repositories\Keuangan\PencairanAkadListRepository`
  - `app/Repositories/CashOutRepository.php` -> Gunakan `\App\Repositories\Keuangan\CashOutRepository`
  - `app/Repositories/CashInReportRepository.php` -> Gunakan `\App\Repositories\Keuangan\CashInReportRepository`
  - `app/Repositories/HasilAkadReportRepository.php` -> Gunakan `\App\Repositories\Keuangan\HasilAkadReportRepository`
  - `app/Repositories/SpptbRepository.php` -> Gunakan `\App\Repositories\Keuangan\SpptbRepository`

### Legacy Methods & Routes (Status Pasca-Fase 5 — Opsi A Deprecation In-Place)
- **Rute Pajak, Direksi & Penagihan/KopSurat/DoPrint (Dimigrasikan ke Controller Modular pada Fase 5):** Seluruh rute aktif `/pajak/{getOne,save}`, `/direksi/{tagihan,export_xlsx,get_data_by_id,save,get_pending_tagihan,get_my_signature,sign_tagihan,get_history_tagihan,reject_tagihan}`, dan `/keuangan/{download_penagihan,doPrint,isi_tagihan,save_sb,save,get_tagihan,get_riwayat_tagihan,simpan_penagihan,update_status_penagihan,get_kopsurat_list,get_kopsurat_detail,simpan_kopsurat,hapus_kopsurat}` telah terdaftar secara eksplisit di `app/Config/Routes.php` menuju `\App\Controllers\Api\Keuangan\{PajakController,DireksiController,PenagihanController}` dan `\App\Controllers\Web\Keuangan\{DireksiController,PenagihanController}`.
- **Opsi A Deprecation Shims (`Keuangan.php`, `Pajak.php`, `Direksi.php`):** Dipertahankan di lokasi legacy sebagai `@deprecated` Zero-Downtime Shims yang mencatat `DEPRECATED_KEUANGAN_HIT` warning log jika masih terpanggil langsung via AutoRoute fallback atau legacy callers. Method helper legacy `if_where()`, `format_tgl()`, `is_active()` pada `Keuangan.php`, `Pajak.php`, dan `Direksi.php` telah dihapus/digantikan oleh Service & Repository modular; 2 orphan legacy methods pada `Keuangan.php` (`get_riwayat_gantinama`, `isSudahBayar`) dipertahankan `@deprecated` + warning log, sedangkan 2 orphan legacy methods berbahaya (`getCashOut`, `saveCashOut`) telah **REMOVED** pada Fase A (`2026-11-26`).
- **Perbaikan Helper PDF:** `foramt_date()` (typo legacy di `app/Views/pdf/tagihan_keuangan.php`) digantikan oleh `format_date()`.
- **Inventarisasi Route & Shim Cashout V1 (`2026-11-26` — `@deprecated`, RBAC `[1, 3]`, Zero-Downtime):**
  - **5 Route Eksplisit V1 (`@deprecated`, tetap aktif untuk Zero-Downtime, kini diproteksi RBAC `checkCashoutAccess()` `[1, 3]`):**
    - `POST /keuangan/cashout/ambil` (`Api\Keuangan\CashOutController::getByIDKavling`) -> gunakan `GET /api/keuangan/cashout-v2/kavling/(:num)` atau `GET|POST /api/keuangan/cashout-v2/list`.
    - `POST /keuangan/cashout/listitem/ambil` (`Api\Keuangan\CashOutController::getListItem`) -> gunakan `GET /api/keuangan/cashout-v2/meta`.
    - `POST /keuangan/cashout/save` (`Api\Keuangan\CashOutController::insert`) -> gunakan `POST /api/keuangan/cashout-v2/save`.
    - `POST /keuangan/cashout/delete` (`Api\Keuangan\CashOutController::delete`) -> gunakan `POST /api/keuangan/cashout-v2/void/(:num)`.
    - `GET /api/keuangan/cashout/meta` (`Api\Keuangan\CashOutController::meta`) -> gunakan `GET /api/keuangan/cashout-v2/meta`.
  - **Controller & AutoRoute Shims (`@deprecated`):** `App\Controllers\Api\Keuangan\CashOutController` (`meta`, `getListItem`, `getByIDKavling`, `insert`, `delete`), `App\Controllers\CashOut` (AutoRoute shim yang mencatat `DEPRECATED_KEUANGAN_HIT`), serta `App\Controllers\Keuangan\Cashout\CashoutKavling` (AutoRoute shim ke `Web/Api\Keuangan\Cashout\CashoutKavlingController`, mencatat `DEPRECATED_KEUANGAN_HIT`).
  - **Service & Repository Shims (`@deprecated`):**
    - `App\Services\CashOutService` (root namespace shim) -> gunakan `App\Services\Keuangan\CashOutService`.
    - 7 method shim V1 di `App\Services\Keuangan\CashOutService` (`getListItem`, `getListItemSelect2`, `getMetaPayload`, `getByIDKavling`, `konsumenExistsForKavling`, `saveCashOut`, `deleteCashOut`) -> dipertahankan `@deprecated` demi Zero-Downtime; gunakan `getMetaV2()`, `getListV2()`, `getDetailV2()`, `getKavlingContext()`, `saveCashOutV2()`, `voidCashOut()`.
    - `App\Repositories\CashOutRepository` (root namespace shim) -> gunakan `App\Repositories\Keuangan\CashOutRepository` (pemanggil lintas modul `SiteplanDetailService` telah dimigrasikan ke namespace kanonis).
  - **Orphan Dead Code yang Dihapus (`REMOVED` pada Fase A `2026-11-26`, 0 callers):**
    - `App\Controllers\Keuangan::getCashOut()` & `App\Controllers\Keuangan::saveCashOut()`.
    - `App\Services\Keuangan\CashOutService::{insert, delete, num, format_tgl, is_active}`.
    - `App\Repositories\Keuangan\CashOutRepository::softDelete()`.
- **Rute Cashout Kavling & Cashout Subkon (Dimigrasikan ke Controller Modular pada Fase 4, Diperbarui 2026-11-27):** Seluruh rute `/cashout/kavling{,/list,/detail-list}` dan `/cashout/subkon{,/list,/detail-list,/ambil,/save,/turun-jatuh-tempo,/ajukan-spp,/history,/ajukan-pencairan,/pembayaran}` telah diarahkan ke `\App\Controllers\{Web,Api}\Keuangan\Cashout\CashoutKavlingController` dan `\App\Controllers\{Web,Api}\Keuangan\Cashout\CashoutSubkonController`. Pemanggilan langsung melalui kelas shim lama `CashoutKavling` atau `CashoutSubkon` mencatat warning `DEPRECATED_KEUANGAN_HIT`.
  - **Endpoint & Method Deprecated Cashout Subkon (`2026-11-27` — Cut-off Opsi A & Zero-Downtime):**
    - `POST /cashout/subkon/pembayaran` / `CashoutSubkonService::pembayaran()` -> **`@deprecated` (Cut-off Opsi A)**: Pencairan langsung subkon dengan penulisan ledger mandiri dinonaktifkan untuk mencegah double-counting; endpoint mengembalikan HTTP `422` beserta `redirect_url` prefill ke Cashout V2 (`/keuangan/cashout?prefill_sources=cashout_subkon_detail:{id}` / `POST /api/keuangan/cashout-v2/save`).
    - **4 Delegator / Helper Zero-Downtime pada `CashoutSubkonService`:** `turunJatuhTempo()` (delegasi ke `catatKontrabon()`), `ajukanSPP()` (delegasi ke `ajukanSppBatch()`), `ajukanPencairan()` (delegasi ke `ajukanDireksi()`), dan `num()` (delegasi ke `cleanNumeric()`). Pertahankan endpoint baru `/api/keuangan/cashout-subkon/*` sebagai kontrak kanonis.
- Route `GET /pencairan` s/d `GET /pencairan/download/(:num)` (sekarang ditangani `\App\Controllers\Api\Keuangan\DanaJaminanController` sejak Fase 3; shim `PencairanJaminan` mencatat `DEPRECATED_KEUANGAN_HIT`) — **LEGACY / DEPRECATED** secara fungsional: seluruh fitur pencairan jaminan diarahkan ke `/keuangan/pencairan-akad/*`.
- **AutoRoute Legacy Fallbacks (Keuangan, Pajak, Direksi, Tagihan, DanaAkad, ListBank):**
  - `ANY /keuangan/{get_riwayat_gantinama,isSudahBayar}` (`Keuangan::*`) — **DEPRECATED (Orphan Legacy Methods)**: dipertahankan pada shim `App\Controllers\Keuangan` dengan anotasi `@deprecated` + warning log `DEPRECATED_KEUANGAN_HIT` (`getCashOut` & `saveCashOut` telah dihapus pada Fase A `2026-11-26`).
  - `ANY /keuangan/{getDanaAkad,saveDanaAkad,getBankKprDisbursement,saveBankKprDisbursement,voidBankKprDisbursement,getJatuhTempo,isi_tagihan,save_sb,save,list_tagihan,getListTagihan,riwayat_bayar,getRiwayatBayar,get_tagihan,removeLP,doPrint,print_tagihan,get_riwayat_tagihan,simpan_penagihan,update_status_penagihan,download_penagihan,get_kopsurat_list,get_kopsurat_detail,simpan_kopsurat,hapus_kopsurat}` — **DEPRECATED AutoRoute Fallback**: seluruh rute aktif telah terdaftar eksplisit ke controller modular; panggilan via nama method legacy di `Keuangan.php` didelegasikan via `initDelegate(\CodeIgniter\Controller $controller)` dan mencatat `DEPRECATED_KEUANGAN_HIT`.
  - `ANY /pajak/{getOne,save}` (`Pajak::*`) — **DEPRECATED AutoRoute Fallback**: rute eksplisit diarahkan ke `\App\Controllers\Api\Keuangan\PajakController`; panggilan via `App\Controllers\Pajak` mencatat `DEPRECATED_KEUANGAN_HIT`.
  - `ANY /direksi/{tagihan,export_xlsx,get_data_by_id,save,get_pending_tagihan,get_my_signature,sign_tagihan,get_history_tagihan,reject_tagihan}` (`Direksi::*`) — **DEPRECATED AutoRoute Fallback**: rute eksplisit diarahkan ke `\App\Controllers\{Web,Api}\Keuangan\DireksiController`; panggilan via `App\Controllers\Direksi` mencatat `DEPRECATED_KEUANGAN_HIT`.
  - `ANY /tagihan/save` (`Tagihan::save`), `ANY /dana_akad/getbyid` (`DanaAkad::getByID`), dan `ANY /list_bank/index` (`ListBank::index`) — **DEPRECATED AutoRoute Fallback**: gunakan rute eksplisit pada `Api\Keuangan\TagihanController`, `Api\Keuangan\DanaJaminanController`, dan `Web\Keuangan\BankController`.
- **UI Toggle Manual `save_sb` (`2026-11-29`):**
  - Switch manual `#sb_btn{id}` dan handler JS `save_sb()` telah **dihapus dari UI** (`public/assets/js/tagihan-bayar-modal.js` & `app/Views/keuangan/partials/modal_bayar_tagihan.php`), digantikan badge status otomatis (`LUNAS`, `PARSIAL`, `BELUM LUNAS`, `VOID`) yang dihitung dari tabel pivot `log_pembayaran_tagihan`.
  - Endpoint backend `POST /keuangan/save_sb` dan `POST /api/keuangan/penagihan/save-sb` (`Api\Keuangan\PenagihanController::save_sb` / `PenagihanService::saveSudahDibayar`) **tetap dijaga** sebagai backward-compatible shim.

## Readiness Checklist
- [x] Has Service Layer
- [x] Has Repository Layer
- [x] Web & API Controllers Separated
- [x] Explicit Routes Defined
- [x] Zero Controller Layer Violations
- [x] MODULE.md Initialized

## Dead Code Candidates
_Jalankan `php spark module:deadcode Keuangan` untuk mengaudit dead code kandidat._

## Notes
- Modul diinisialisasi melalui tooling otomatis.
- **Cross-Module Callers (Pemanggil Lintas Modul terhadap Public PHP Services & Repositories):**
  - `KeuanganService`: `App\Services\Transaksi\TransaksiService` (via shim `App\Services\KeuanganService`).
  - `BookingPaymentService`: `App\Controllers\Mkdt`, `App\Services\Mkdt\NupService`, `App\Services\Transaksi\TransaksiService` (via shim `App\Services\BookingPaymentService`).
  - `FinanceLedgerService`: `App\Services\Produksi\ProduksiService` (via shim), serta CLI command `App\Commands\FinanceLedgerBackfillIncome`.
  - `PencairanAkadService`: `App\Services\Siteplan\SiteplanDetailService` (via shim); partial modal `keuangan/partials/modal_pencairan_akad` & `pencairan-akad-modal.js` turut dikonsumsi oleh `app/Views/siteplan/keuangan.php` dan `app/Views/laporan/hasil-akad.php`.
  - `PrintService`: `App\Services\Mkdt\PosisiKonsumenService` (via shim).
  - `BookingFeeMigrationService`: CLI command `App\Commands\MigrateBookingFee`.
  - **Repository Kanonis & Shims Lintas Modul:** `App\Services\Mkdt\MkdtFinancialBreakdownService`, `App\Services\Mkdt\MkdtFinancialReconciliationService`, `App\Services\Mkdt\MkdtSettlementService` (`BookingPaymentRepository`); `App\Services\Siteplan\SiteplanDetailService` (`App\Repositories\Keuangan\CashOutRepository` kanonis & `App\Repositories\Keuangan\Cashout\CashoutKavlingRepo`); `App\Services\Siteplan\SiteplanService` (`KeuanganRepository`); `App\Services\Transaksi\TransaksiService` (`KeuanganRepository`, `LogPembayaranRepository`, `SpptbRepository`).
- **Kontrak Dual-Mode & Metadata API (Fase 1 s/d Fase 5 `2026-11-13`):**
  - **Fase 1:** Endpoint `GET /api/bank/list`, `POST /api/bank/ambilsatu`, `POST /api/laporan/cash-in/detail`, dan `POST /api/laporan/hasil-akad/detail` mendukung `?format=raw` untuk payload JSON standar `{ success, message, data: { items, meta } }`. Ditambahkan endpoint metadata `GET /api/bank/meta`, `GET /api/laporan/cash-in/meta`, dan `GET /api/laporan/hasil-akad/meta`.
  - **Fase 2:** Ditambahkan endpoint metadata baru:
    - `GET /api/keuangan/tagihan/meta` (`Api\Keuangan\TagihanController::meta`) — mengembalikan `active_project`, `list_item_keuangan`, dan `permissions`.
    - `GET /api/keuangan/pembayaran/meta` (`Api\Keuangan\PembayaranController::meta`) — mengembalikan `active_project`, `list_item_keuangan`, dan `permissions`.
    - `GET /api/keuangan/pencairan-bank/meta` (`Api\Keuangan\BankKprDisbursementController::meta`) — mengembalikan `active_project`, `banks`, `statuses`, dan `permissions`.
  - **Kontrak Dual-Mode `?format=raw` (Fase 2):** Seluruh endpoint JSON pada `Api\Keuangan\TagihanController`, `Api\Keuangan\PembayaranController`, dan `Api\Keuangan\BankKprDisbursementController` mendukung parameter `?format=raw` untuk mengembalikan envelope standar `BaseApiController` (`{ success, message, data }`), sementara panggilan tanpa `?format=raw` mempertahankan format DataTables/legacy + `token` CSRF demi kompatibilitas penuh view CI4 eksisting.
  - **Fase 3:** Ditambahkan endpoint metadata baru:
    - `GET /api/keuangan/pencairan-akad/meta` (`Api\Keuangan\PencairanAkadController::meta`) — mengembalikan `active_project`, `list_dajam`, `template_columns`, `statuses`, dan `permissions` (`can_view`, `can_manage`, `can_import`, `can_export`, `can_cairkan`, `can_void`).
    - `GET /api/keuangan/dana-jaminan/meta` (`Api\Keuangan\DanaJaminanController::meta`) — mengembalikan `active_project`, `list_dajam`, `statuses`, dan `permissions` (`can_view`, `can_manage`, `can_cairkan`).
  - **Kontrak Dual-Mode `?format=raw` (Fase 3):** Seluruh endpoint JSON pada `Api\Keuangan\PencairanAkadController` (termasuk `getListGrouped` -> `getListGroupedRaw()`, `postBatchList` -> `getBatchListRaw()`, `import()`, dan endpoint mutasi/query via `respondDual()`) dan `Api\Keuangan\DanaJaminanController` (`index`, `list`, `store`, `cairkan`, `history`, `toggleStatus`, `download`, `getByID`, `getDanaAkad`, `saveDanaAkad`) mendukung `?format=raw` untuk mengembalikan envelope `BaseApiController` (`{ success, message, data }`), sedangkan panggilan tanpa `?format=raw` mempertahankan format DataTables/redirect/legacy + `token` CSRF.
  - **Fase 4:** Ditambahkan 3 endpoint metadata baru:
    - `GET /api/keuangan/cashout/meta` (`Api\Keuangan\CashOutController::meta`) — mengembalikan `active_project`, `list_item`, `items`, dan `permissions` (`can_view`, `can_manage`, `can_create`, `can_delete`).
    - `GET /api/keuangan/cashout-kavling/meta` (`Api\Keuangan\Cashout\CashoutKavlingController::meta`) — mengembalikan `active_project`, `pph`, `ppn`, `checklist_subitems`, dan `permissions` (`can_view`, `can_keuangan`, `can_produksi`, `can_pajak`).
    - `GET /api/keuangan/cashout-subkon/meta` (`Api\Keuangan\Cashout\CashoutSubkonController::meta`) — mengembalikan `active_project`, `statuses`, `termin_statuses`, `queue_counts` (live counter per tahap & overdue), dan `permissions` (`can_view`, `can_manage`, `can_create_spk`, `can_kontrabon`, `can_turun_jatuh_tempo`, `can_ajukan_spp`, `can_ajukan_direksi`, `can_ajukan_pencairan`, `can_pembayaran`, `can_revert`, `can_close_contract`, `can_replace_subkon`). Sejak `2026-11-27`, ditambahkan 6 endpoint Full JSON baru `/api/keuangan/cashout-subkon/{kontrabon,ajukan-spp,ajukan-direksi,revert-status,close,replace-subkon}`.
    - **Dampak Lintas Modul Cashout Subkon (`2026-11-27`):** `App\Repositories\Transaksi\KavlingRepository::getKavlingList()` (unlock kavling saat kontrak non-`Berjalan`), `App\Repositories\Siteplan\SiteplanRepository::getDetailHutangSubkon()`, dan `App\Repositories\Siteplan\SiteplanUrgentRepository::cashoutSubkonBaseBuilder()` (memfilter `cs.status = 0` & `csd.status != 5`), serta pemanggil JS `openCOSubkon()` dari `siteplan/master.js` & `scripts.js`.
  - **Kontrak Dual-Mode `?format=raw` (Fase 4):** Seluruh endpoint JSON pada `Api\Keuangan\CashOutController` (`getListItem`, `getByIDKavling`, `insert`, `delete`), `Api\Keuangan\Cashout\CashoutKavlingController` (`getDataTables` -> `getDataTablesRaw()`, `getDetailList`), dan `Api\Keuangan\Cashout\CashoutSubkonController` (`getDataTables` -> `getDataTablesRaw()`, serta `getDetailList`, `get`, `save`, `turunJatuhTempo`, `ajukanSPP`, `ajukanPencairan`, `pembayaran`, `getHistory` via `respondSubkonDual()`) mendukung `?format=raw` untuk mengembalikan envelope standar `BaseApiController` (`{ success, message, data }`) dengan HTTP status `404`/`422` pada kegagalan validasi/data tidak ditemukan, sedangkan panggilan tanpa `?format=raw` tetap mempertahankan format DataTables/legacy + `token` CSRF.
  - **Fase 5:** Ditambahkan 3 endpoint metadata baru:
    - `GET /api/keuangan/pajak/meta` (`Api\Keuangan\PajakController::meta`) — mengembalikan `active_project`, `tarif_pph`, `tarif_ppn`, `file_categories`, dan `permissions`.
    - `GET /api/keuangan/direksi/meta` (`Api\Keuangan\DireksiController::meta`) — mengembalikan `active_project`, `signature_methods`, `approval_statuses`, dan `permissions`.
    - `GET /api/keuangan/penagihan/meta` (`Api\Keuangan\PenagihanController::meta`) — mengembalikan `active_project_id`, `status_tagihan_options`, `ukuran_kertas_options`, `kopsurat_options`, dan `permissions`.
  - **Kontrak Dual-Mode `?format=raw` & Response Preservation (Fase 5 & 5B):**
    - Seluruh endpoint API pada `Api\Keuangan\PajakController` (`getOne`, `save`), `Api\Keuangan\DireksiController` (`get_data_by_id`, `save`, `get_pending_tagihan`, `get_my_signature`, `sign_tagihan`, `get_history_tagihan`, `reject_tagihan`), dan `Api\Keuangan\PenagihanController` (`isi_tagihan`, `save_sb`, `save`, `get_tagihan`, `get_riwayat_tagihan`, `simpan_penagihan`, `update_status_penagihan`, `get_kopsurat_list`, `get_kopsurat_detail`, `simpan_kopsurat`, `hapus_kopsurat`) mendukung `?format=raw` untuk mengembalikan envelope standar `BaseApiController` (`{ success, message, data }`) dengan status `404`/`422` pada kegagalan.
    - Tanpa `?format=raw`, kontrak legacy dipertahankan penuh termasuk preservasi key singular `'message'` (`DireksiController::{sign_tagihan,reject_tagihan}`, `PenagihanController::{simpan_kopsurat,hapus_kopsurat}`) versus plural `'messages'` (`PajakController::save`, `DireksiController::save`, `PenagihanController::{isi_tagihan,save_sb,save,simpan_penagihan,update_status_penagihan}`).
    - `GET /keuangan/download_penagihan` (`Web\Keuangan\PenagihanController::download_penagihan`) mengembalikan **`HTTP 404`** jika parameter `id` kosong atau surat tagihan tidak ditemukan.
    - `PenagihanService::streamDoPrintPdf()` + `app/Views/pdf/tagihan_keuangan.php` (`format_date()`) melakukan deteksi MIME kop surat dinamis serta normalisasi `tanggal_surat_tagihan` (`Y-m-d` atau `'-'`) agar Dompdf merender PDF surat tagihan dengan aman tanpa `PREG_JIT_STACKLIMIT_ERROR`.
- **Guard Inisialisasi Plugin `.richText()` di `public/assets/js/siteplan/keuangan.js` (Fase 4B `2026-11-13`):**
  - Pemanggilan `.richText()` pada `#idk-rincian`, `#snk`, dan `#status_keterangan` di `public/assets/js/siteplan/keuangan.js` (baris 72–116) dibungkus dengan guard `if ($.fn && typeof $.fn.richText === "function")` agar halaman yang memuat `keuangan.js` tanpa library richText (seperti `/cashout/kavling` saat membuka modal cashout `.ck-open-cashout`) tidak melempar `TypeError: $(...).richText is not a function`.
- **Perbaikan CSRF & DataTables pada `app/Views/keuangan/riwayat-bayar.php` (Fase 2B `2026-11-13`):**
  - Menambahkan definisi eksplisit `columns` DataTables (`No`, `nominal`, `tanggal_bayar`, `keterangan`, `username`, `created_at`) dengan rendering aman (`escapeHtml()`) agar kompatibel dengan format object rows dari `DataTable::of()->toJson(true)` di `KeuanganService::getRiwayatBayar()`.
  - Menambahkan rotasi token CSRF (`if (r && r.token) csrfHash = r.token;`) pada callback `ajax.dataSrc` DataTables dan `processResults` Select2 (`#id_cluster`, `#id_jalan`) untuk mencegah error `DataTables warning` dan penolakan token CSRF stale saat filter/pagination.
- **Catatan Skema & Integrasi `invoice_log` (Pembaruan Migrasi 2026-11-04):**
  - Tabel `invoice_log` diperkaya dengan kolom `status_tagihan` (`VARCHAR(50)`, NOT NULL, DEFAULT `'draft'`), `tanggal_ubah_status` (`DATE`, NULL), `keterangan_status` (`TEXT`, NULL), dan `tanggal_kirim` (`DATETIME`, NULL).
  - Index `idx_invoice_log_status_tagihan` (`status_tagihan`) ditambahkan untuk mempercepat kueri filter tagihan aktif dan riwayat status.
  - Seluruh data legacy yang belum memiliki status tagihan telah di-backfill menjadi `'draft'`.
- **Deprecation Notice (PencairanJaminan, DanaAkad & DanaJaminanService):**
  - Sejak Fase 3 (`2026-11-13`), rute `/pencairan/*`, `/danaakad/getbyid`, `/keuangan/getDanaAkad`, dan `/keuangan/saveDanaAkad` telah dikonsolidasikan ke `Api\Keuangan\DanaJaminanController`, sementara `PencairanJaminan.php` dan `DanaAkad.php` dipertahankan sebagai Zero-Downtime Shims `@deprecated` yang mencatat warning log `DEPRECATED_KEUANGAN_HIT` pada `initController()`.
  - Secara fungsional, rute `/pencairan/*` tetap berstatus **DEPRECATED**; seluruh fungsionalitas retensi jaminan perbankan telah digantikan oleh sub-modul terpadu `PencairanAkad` (`pencairan_akad_*`) dengan rute `/keuangan/pencairan-akad/*`.
  - Tidak ada modul lain (MKDT, Legal, Produksi, Promosi, dsb.) yang mengakses controller maupun service `DanaJaminan` ini.
- **Integrasi Modal Detail Kavling & Autorisasi File Gambar Kerja (Pembaruan 2026-11-09):**
  - Tampilan laporan Hasil Akad (`app/Views/laporan/hasil-akad.php`) mengintegrasikan modal detail kavling lintas modul (`siteplan/partials/modal_detail` & `siteplan-detail-modal.js`).
  - Dependensi visual modal (Flatpickr CSS/JS, Select2 CSS/JS, dan `modal_detail_styles`) diinisialisasi secara eksplisit pada view laporan bersama runtime environment tahan redeklarasi (`window.base_url` dan `window.loaded = window.loaded || []`).
  - Whitelist otorisasi kategori berkas `'gambar_kerja'` pada `FileAccessService` mencakup role Keuangan (3), memastikan gambar denah arsitektur kavling tampil dengan aman saat dibuka oleh staf Keuangan tanpa HTTP 403 Forbidden.
- **Kontrak Pembatalan Verifikasi & Daftar Booking Fee Terverifikasi (`2026-11-19`):**
  - `GET /api/keuangan/tagihan/meta` (`Api\Keuangan\TagihanController::meta`) menyertakan permission flags `can_verify_booking` dan `can_unverify_booking` (`in_groups(['1', '3'])`).
  - `POST /api/tagihan/booking/terverifikasi` (`Api\Keuangan\BookingPaymentController::verifiedList`) mengembalikan Pure JSON tanpa HTML untuk seluruh booking terverifikasi di proyek aktif (termasuk `Lunas`, `Akad`, `Promo Rp 0`, dan `NUP` tanpa kavling), mendukung payload DataTables server-side default maupun `?format=raw` (`{ success, messages, data: { items, meta }, token }`).
  - `POST /api/tagihan/booking/batal-verifikasi` (`Api\Keuangan\BookingPaymentController::unverify`) mensyaratkan group `['1', '3']`, akses proyek via `ActiveProyekService::userCanAccess()`, dan `reason` 3–500 karakter; memblokir transaksi `Batal` (`status_mkdt === 'Batal'`, `is_batal == 1`, atau `refund_paid == 1`); mengosongkan `verified_by` dan `verified_at` pada `mkdt_booking_payment` tanpa menghapus `log_pembayaran`, `finance_ledger`, maupun `mkdt_payment_summary`; serta mencatat audit trail ke `history_log` melalui `App\Services\AuditTrail\HistoryService::log('keuangan', ...)` (`action: 'batal_verifikasi_booking'`, didukung `HistoryRepository::__construct(?BaseConnection $db = null)`).
  - Rincian alur bisnis dan debugging terekam pada [docs/modul-booking-fee.md](../../modul-booking-fee.md) dan [docs/debug-batal-verifikasi-booking-fee.md](../../debug-batal-verifikasi-booking-fee.md).
- **Kontrak Additive & Workflow Pencairan Akad (`2026-11-28`):**
  - `POST /keuangan/pencairan-akad/batch/eligible-kavling` (`PencairanAkadService::getEligibleBatchKavling`) kini 100% **read-only** (menghapus auto-`INSERT` termin 100%) dan menambahkan field additive `needs_setup_kavlings`, `total_needs_setup`, `grand_total_available`, `suggested_nomor_batch`, dan `needs_setup` per kavling.
  - `POST /keuangan/pencairan-akad/get` (`PencairanAkadService::getData`) menambahkan `nama_konsumen` (top-level, `mkdt`, `plan`) serta `nomor_batch`, `access_url`, dan `download_url` (`FileAccessService`) pada setiap baris `list_pengajuan[]`.
  - Tabel `pencairan_akad_batch` resmi didaftarkan pada `owner_tables` di `ModuleCatalog.php` dan `MODULE.md` (menutup temuan poin 5 audit `2026-11-22`).
- **Kontrak SPA/Mobile Cash In API Bridge (`2026-11-28` — `a9a00a7f`..`93007a48`):**
  - **Alias Rute `/api/*` CSRF-Free SPA (`filter: login`):** `/api/tagihan/*`, `/api/pembayaran/*` (termasuk `unit/(:num)` & `get-by-id` -> `PembayaranController::getByID`), `/api/keuangan/booking/{verifikasi,batal-verifikasi,terverifikasi}`, `/api/keuangan/penagihan/*`, `/api/keuangan/kopsurat/*`, `/api/keuangan/hasil-akad/*`, `/api/keuangan/pencairan-akad/*`, serta `/api/keuangan/print/*` & `hasil-akad/export-template`.
  - **Cetak PDF & CSV CORS-Safe (`Api\Keuangan\PrintController`):** `kuitansi`, `kuitansiUm`, `tagihan`, `penagihan` (`(:any)` + `rawurldecode` untuk `no_inv` berslash), dan `exportTemplateHasilAkad()` seluruhnya merespons via `ResponseInterface` bebas `exit;` berbasis `Mpdf_lib::renderBinary()` dan Full JSON error (`422`/`403`/`404`/`500`).
  - **RBAC, Signed URL, & Kompatibilitas Legacy:** Guard RBAC `[1, 3]` + `ActiveProyekService::userCanAccess()` pada `PembayaranController`/`PembayaranService`; Signed URL kop surat (`signedUrl('kop_surat', ...)`) & lampiran pengajuan/batch akad (`signedUrl()`/`signedPathUrl()`); `LogPembayaranRepository::getRiwayatBayarRawQuery()` dipisah dari `getRiwayatBayarQuery()` agar DataTables 14-kolom legacy bebas regresi; `KeuanganService::enrichMkdtKavlingInfo()` memperkaya `getTagihanBundle()`; serta proyeksi `tipe_rumah` prioritas Harga Jual via `CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)` + `k.tipe_manual`.
- **Kontrak SPA/Mobile Cash Out API Bridge (`2026-12-01` — `e6823861`..`35bacfd5`):**
    - `CashoutKavling`: `GET|POST /api/keuangan/cashout-kavling/{list,detail-list}` dengan guard `ensureMenuAccess(['/cashout/kavling', '/siteplan'])`, `$actorId` Signed URL `FileAccessService`, filter `id_cluster`/`id_jalan`/`search`, pagination `meta.{page,per_page,total,total_pages}`, lokasi terpisah (`nama_jalan`, `no_kavling`, `kavling_label`), & proyeksi tipe Harga Jual $\rightarrow$ `kavling.id_tipe` $\rightarrow$ `kavling.tipe_manual`.
    - `CashoutSubkon`: `GET|POST /api/keuangan/cashout-subkon/{list,detail-list,get,history}` & `POST /api/keuangan/cashout-subkon/save` (JSON & multipart `FormData`), Signed URL `FileAccessService::signedUrl('cashout_subkon', ...)` pada `cashoutSubkonResponse()`, `cluster_options`/`jalan_options`/`subkon_options` di `meta()`, filter multi-kavling via `EXISTS`, & pagination `meta.{page,per_page,total,total_pages}`.
    - `CashoutV2` & `SumberPembayaran`: pagination server-side opsional (`page` & `per_page`) pada `GET|POST /api/keuangan/cashout-v2/list` & `GET|POST /api/keuangan/sumber-pembayaran/list` (mengembalikan `rows`, `summary` agregat penuh sebelum slicing, `pagination`, & `meta`; caller legacy tanpa parameter paginasi tetap utuh), plus `CashOutRepository::getKavlingMetaMapByIds()` untuk memperkaya `allocations`.

### Audit Verifikasi Migrasi (2026-11-22)
- **Ringkasan Status:** `REFACTORED` (Readiness Score `100/100`, `147` rute eksplisit modular di `app/Config/Routes.php`, `0` autoroutes, `0` non-modular/missing files, `0` controller violations). Ledger ditetapkan ke **`COMPLETED (Catatan Minor)`**.
- **Temuan Terverifikasi:**
  1. **Orphan Legacy Methods di Shim `app/Controllers/Keuangan.php`:** Selain method delegator `initDelegate()`, shim masih menyimpan 4 orphan legacy methods (`getCashOut` L248–268, `saveCashOut` L273–313, `get_riwayat_gantinama` L318–344, `isSudahBayar` L349–368) yang memanggil `db_connect()` serta query/mutasi langsung (`list_cashout`, `cashout`, `mkdt`, `log_pembayaran`), meski tidak terikat rute aktif di `Routes.php`.
  2. **JSON Response di Web Controller:** `App\Controllers\Web\Keuangan\DireksiController::export_xlsx()` (L26–33) mengembalikan `$this->response->setJSON(...)` di dalam Web controller.
  3. **Direct Query Builder / SQL di Layer Service (9 dari 18 Service):**
     - `KeuanganService.php` (L76, L191, L196, L246, L343, L816, L963, L990, L1524–1851, L2465–2467).
     - `PencairanAkadService.php` (L109–2257 `->table(...)` langsung serta raw SQL `SELECT COUNT(*) AS total FROM (...)` di L1985).
     - `DanaJaminanService.php` (L166–690 `->table(...)` langsung).
     - `FinanceLedgerService.php` (L381–479 `->table(...)` langsung).
     - `BankKprDisbursementService.php` (L76–352 `->table(...)` langsung).
     - `BookingPaymentService.php` (L156 `finance_ledger`, L352 `log_pembayaran`).
     - `BookingFeeMigrationService.php` (L66–226 `->table(...)` langsung).
     - `Cashout\CashoutKavlingService.php` (L34–35, L54–55 `->table('pph')` / `->table('ppn')`).
     - `PrintService.php` (L219–257 `->table(...)` langsung).
  4. **Mutasi Tabel Asing Modul `MKDT` (`mkdt`) di Layer Service:** `DanaJaminanService.php` (`$db->table('mkdt')->where('id_mkdt', $idMkdt)->update(...)` L74–78) dan `KeuanganService.php` (`$this->mkdtModel->update(...)` L92, L152, L1223).
  5. **Inventori `owner_tables` Belum Lengkap:** Tabel `pencairan_akad_batch` (di-insert/update oleh `PencairanAkadService.php` L374, L1578, L1749, L1847, L2257) belum tercatat pada `owner_tables` di `ModuleCatalog.php` dan `MODULE.md`.
- **Verifikasi False-Positive Pre-Scan:**
  - `app/Controllers/Keuangan/Cashout/CashoutSubkon.php` (81 baris) adalah thin delegator murni ke `Web\Keuangan\Cashout\CashoutSubkonController` dan `Api\Keuangan\Cashout\CashoutSubkonController` tanpa query/DB logic.
  - `Api\Keuangan\BankController::list()` (L36–50) dan `Api\Keuangan\DanaJaminanController::download()` (L100–111) sudah mendukung `?format=raw` Pure JSON; HTML/redirect hanya pada fallback legacy.
  - `Web\Keuangan\PrintController` hanya menggunakan `setJSON()` untuk error response pada endpoint cetak PDF.
  - 6 Service lain (`PembayaranService`, `PajakService`, `CashOutService`, `CashoutSubkonService`, `DireksiService`, `PenagihanService`) hanya memakai `db_connect()` untuk transaksi DB tanpa `->table()`/`->query()` langsung.

## Change Log
- **2026-12-03 [`BUGFIX`] — Resolusi Target Kavling Spesifik & Pembersihan Label Mode pada Daftar Cashout:**
  - `app/Services/Keuangan/CashOutService.php`: Memperluas `loadKavlingMetaMapForAllocationMap()` dan `summarizeTargets()` pada `getListV2()` dan `getDetailV2()` agar tetap me-resolve `kavling_label` spesifik (`nama_jalan No no_kavling`) dari `cashout.id_kavling` meskipun `cashout_alokasi` belum terisi.
  - `public/assets/js/keuangan-cashout.js`: Menghapus suffix `· Bagi Rata` / `· Manual` pada `renderTargetCell()` dan menampilkan `- (Data Historis)` pada kolom pembuat / `#kco-detail-creator` saat `add_by_name` historis kosong.
  - `tests/database/CashoutMultiKavlingAndUmumTest.php`: Menambahkan assertion resolusi `kavling_summary` spesifik sebelum `cashout_alokasi` terisi (`22 tests, 559 assertions` PASS).
- **2026-12-01 [`API_BRIDGE`] — API Bridge Cash Out (`CashoutKavling`, `CashoutSubkon`, `CashoutV2`, & `SumberPembayaran`) (`e6823861`, `0abd1fd0`, `35bacfd5`):**
  - **Routes & Public Contracts (`app/Config/Routes.php`):**
    - Menambahkan 2 rute JSON bersih `GET|POST /api/keuangan/cashout-kavling/{list,detail-list}` (Fase A1) dengan guard `ensureAuthorized()` + `ensureMenuAccess(['/cashout/kavling', '/siteplan'])` serta mode raw envelope otomatis pada `/api/*` (`shouldReturnRawEnvelope`).
    - Menambahkan 5 rute JSON bersih `GET|POST /api/keuangan/cashout-subkon/{list,detail-list,get,history}` dan `POST /api/keuangan/cashout-subkon/save` (Fase A2) yang menerima JSON body & multipart `FormData`.
    - Memperluas `GET|POST /api/keuangan/cashout-v2/list` dan `GET|POST /api/keuangan/sumber-pembayaran/list` (Fase A3) dengan dukungan pagination server-side opsional (`page` & `per_page`, mengembalikan `rows`, `summary` agregat penuh, `pagination`, & `meta`) tanpa mengubah caller legacy saat tanpa parameter paginasi.
  - **Controller / Service / Repo / Test:**
    - `Cashout\CashoutKavlingController`, `CashoutKavlingService`, & `CashoutKavlingRepo` (`e6823861`): meneruskan `$actorId` (`resolveActorId()`) ke `getDetailList()`, menambah `cluster_options`/`jalan_options` di `meta()`, filter `id_cluster`/`id_jalan`/`search`, pagination `meta.{page,per_page,total,total_pages}`, lokasi terpisah, & proyeksi tipe Harga Jual -> `kavling.id_tipe` -> `kavling.tipe_manual`.
    - `Cashout\CashoutSubkonController`, `CashoutSubkonService`, & `CashoutSubkonRepo` (`0abd1fd0`): meneruskan `$actorId` ke `getDataTablesRaw`/`getDetailList`/`getCashoutSubkon`/`saveCashoutSubkon`, Signed URL `FileAccessService::signedUrl('cashout_subkon', ...)` pada `cashoutSubkonResponse()`, `cluster_options`/`jalan_options`/`subkon_options` di `meta()`, filter multi-kavling `EXISTS`, & pagination `meta.{page,per_page,total,total_pages}`.
    - `Cashout\CashoutV2Controller`, `CashOutService`, `CashOutRepository`, `SumberPembayaranController`, & `SumberPembayaranService` (`35bacfd5`): dukungan opsional `page`/`per_page`, `CashOutRepository::getKavlingMetaMapByIds()` untuk memperkaya `allocations` (`kavling_label`, `nama_tipe`, `tipe_rumah`, `no_tipe_rumah`) tanpa N+1, serta penghitungan `summary` penuh sebelum `array_slice` pada `SumberPembayaranService::listSources()`.
    - `tests/database/KeuanganCashoutApiBridgeTest.php` *(NEW, `926` baris)*: suite kontrak Fase A1–A3 (`4/4` PASS, `112` assertions; 8 suite Cashout gabungan `48/48` PASS, `991` assertions).
  - **View / CSS / JS:** Tidak ada perubahan pada view legacy CI4 (100% Zero-Downtime).
  - **Deprecations:** Tidak ada.
- **2026-12-01 [`BUGFIX`] — Perbaikan Resolusi Logo PDF Kuitansi di `PrintService` & View mPDF (`85c48381`):**
  - **Routes & Public Contracts:** Tidak ada perubahan rute HTTP (`/api/keuangan/print/kuitansi*` & `/pembayaran/kuitansi*/cetak` tetap Zero-Downtime); `KeuanganCashInApiBridgeTest` `11/11` PASS dan PDF menghasilkan `/Subtype /Image` tertanam baik di endpoint API maupun web legacy.
  - **Controller / Service / Repo / Model:**
    - `app/Services/Keuangan/PrintService.php` (`1165` baris): Menambahkan helper privat `resolveProjectLogoForPdf(?object $proyek): ?array` dengan prioritas `logo_pt` lalu fallback `logo`, resolusi path aman via `FileAccessService::existingPath()` + fallback `FCPATH`, pembacaan dimensi proporsional `@getimagesize()`, serta konversi ke Base64 Data URI (termasuk konversi `webp` melalui GD ke PNG agar kompatibel penuh dengan mPDF; mengembalikan `null` jika berkas kosong/tidak ada di disk), dan meneruskan `$data['logo']` pada `printKuitansi()`, `printKuitansiUm()`, `renderKuitansiBinary()`, dan `renderKuitansiUmBinary()`.
  - **View / CSS / JS:**
    - `app/Views/pdf/kuitansi_pembayaran.php` & `app/Views/pdf/kuitansi_pembayaran-uangmuka.php`: Merender tag `<img>` proporsional hanya ketika `! empty($logo['src'])`, mencegah broken image `[x]` saat file logo tidak tersedia.
  - **Deprecations:** Tidak ada.
- **2026-11-30 [`FEATURE`] — Trigger Notifikasi Pembayaran Tagihan (`PEMBAYARAN_TAGIHAN`) & Fix Deep-Link `?tab=tagihan`:**
  - **Routes & Public Contracts:** Tidak ada perubahan rute HTTP. `PembayaranService::__construct()` diperluas dengan parameter opsional ketiga `?NotifikasiService $notif = null` dan method public `getNotificationContextByMkdt(int $idMkdt): ?array`; `NotificationEvent::PEMBAYARAN_TAGIHAN` (`'pembayaran_tagihan'`) terdaftar sebagai kontrak event resmi ke MKDT & Direksi (`'4;9'`).
  - **Controller / Service / Repo / Model / Migration / Seeder / Tests:**
    - `app/Enums/NotificationEvent.php`: Menambahkan konstanta `PEMBAYARAN_TAGIHAN = 'pembayaran_tagihan'` (total `NotificationEvent` menjadi 51 konstanta).
    - `app/Support/NotificationTaxonomy.php`: Mendaftarkan `PEMBAYARAN_TAGIHAN => 'keuangan'` di `CATEGORY_MAP` & `resolveTargetModule()`, serta mengenali `tab=tagihan` di `resolveCategory()` & `resolveTargetModule()`.
    - `app/Database/Seeds/NotificationEventTypeSeeder.php` & `app/Database/Migrations/2026-11-29-000002_RegisterPembayaranTagihanNotificationEvent.php`: Seeder & migration idempoten event `pembayaran_tagihan` (`category='keuangan'`, `default_in_app=1, default_email=1, default_web_push=1, is_mandatory=0, relevant_groups='4;9', sort_order=26`).
    - `app/Services/Keuangan/PembayaranService.php`: Menambahkan `__construct(?ActiveProyekService, ?BaseConnection, ?NotifikasiService)`, `getNotificationContextByMkdt()`, dan `dispatchPembayaranNotification()` (non-blocking pasca-commit mengirim `PEMBAYARAN_TAGIHAN` ke `'4;9'` dengan `action_url` `siteplan/view?id_kavling={id}&tab=tagihan` atau `list-kavling` untuk NUP tanpa kavling, serta memperbaiki lookup konteks `REKONSILIASI_KEUANGAN`).
    - `tests/unit/Notifikasi/PembayaranTagihanNotificationTest.php` *(NEW)* & `tests/database/PembayaranTagihanAllocationTest.php`: Verifikasi taxonomy, seeder/preferensi grup `4;9` vs `3`, payload kavling/NUP, & non-blocking dispatch (17 tests, 229 assertions PASS; E2E Playwright `nisalis` bayar → `citra` MKDT klik notif `#list-notif` → `#dtt-hj-tab` + `#detail-finance-tagihan` terbuka `PASS`).
  - **View / CSS / JS:**
    - `public/assets/js/siteplan/master.js`: Memperbaiki `window.handlePendingNotificationDeepLink()` agar `tab=tagihan|keuangan|cashout` mengaktifkan tab `#dtt-hj` dan membuka accordion `#detail-finance-tagihan` / `#detail-finance-flow` saat `#detailFinanceAccordion` redesign aktif.
    - `public/assets/js/siteplan-detail-modal.js`: Memperbarui handler klik `$warnTagihan` agar mengarah ke `#dtt-hj-tab` + `#detail-finance-tagihan` saat `#detailFinanceAccordion` ada.
  - **Deprecations:** Tidak ada.
- **2026-11-29 [`FEATURE`] — Alokasi Otomatis Pembayaran ke Tagihan (Opsi A):**
  - **Database & Backfill (`app/Database/Migrations/2026-11-29-000001_CreateLogPembayaranTagihanTable.php`):** Menambahkan tabel pemilik `log_pembayaran_tagihan` (pivot `id_pembayaran` × `id_keuangan` dengan `nominal_alokasi`, `is_auto`, `urutan`) serta backfill kronologis data `log_pembayaran` aktif dan sinkronisasi ulang `keuangan.sudah_dibayar`.
  - **Routes & Public Contracts:** Menjaga seluruh endpoint eksisting tanpa breaking change; memperluas `POST /pembayaran/simpan` & `POST /api/pembayaran/simpan` (`PembayaranController::save()`) dengan input opsional `allocation_mode` (`auto`|`manual`) dan `tagihan_allocations`, serta mengembalikan `id_pembayaran`, `pembayaran`, dan `tagihan_allocations` pada envelope `?format=raw` (HTTP `200`/`403`/`404`/`422`).
  - **Controller / Service / Repository / Model / Test:**
    - `App\Services\Keuangan\TagihanAllocationService` *(NEW)*, `App\Repositories\Keuangan\LogPembayaranTagihanRepository` *(NEW)*, & `App\Models\LogPembayaranTagihanModel` *(NEW)*: Engine alokasi Auto-FIFO (`jatuh_tempo_tgl ASC, id_keuangan ASC`) + Manual Override (validasi `nominal_alokasi <= sisa_tagihan` & kecocokan total terhadap `nominalBayar`), sinkronisasi `keuangan.sudah_dibayar`, guard kompatibilitas `tableExists('log_pembayaran_tagihan')`, dan `assertKeuanganMutable()`.
    - `App\Services\Keuangan\PembayaranService` & `App\Controllers\Api\Keuangan\PembayaranController`: Integrasi `resolveAllocations()` & `persistAllocations()` pada `simpan()`, rollback pivot via `removeAllocationsByPembayaran()` pada `removeLP()`, `syncSudahDibayar()` pada `recalculateSummary()`, serta kompatibilitas `log_pembayaran.id_keuangan` & `;`-delimited `payment_type` untuk cetak PDF kuitansi.
    - `App\Services\Keuangan\KeuanganService`, `KeuanganRepository`, & `LogPembayaranRepository`: Penambahan field additive `nominal_terbayar`, `sisa_tagihan`, `status_bayar`, dan `tagihan_allocations` pada `getTagihanBundle()`, `getTagihanById()`, `getListTagihanDetail()`, `getListTagihanJatuhTempoDetail()`, `getRiwayatBayarWithDetailById()`, `getRiwayatBayarRaw()`, & `exportExcelTagihan()`; lifecycle guard `assertKeuanganMutable()` pada `voidTagihan()`, `deleteTagihan()`, `hapusTurunKPR()`, `syncTagihan()`, & `simpanIsiTagihan()`; serta auto-sinkronisasi pada `unvoidTagihan()` & `tambahTurunKPR()`.
    - `tests/database/PembayaranTagihanAllocationTest.php` *(NEW)*: Verifikasi engine alokasi FIFO, manual override, rollback `removeLP`, dan lifecycle guard (bagian dari 46 tests / 303 assertions PHPUnit PASS).
  - **View / CSS / JS:**
    - `public/assets/css/tagihan-bayar-modal.css` *(NEW)*: Ekstraksi stylesheet `#modal_divisi3` dari `modal_bayar_tagihan.php` dengan scoping penuh dan styling tabel alokasi interaktif.
    - `app/Views/keuangan/partials/modal_bayar_tagihan.php` & `public/assets/js/tagihan-bayar-modal.js`: Redesign Form Bayar dengan pemindahan ringkasan ke `#keu-payment-summary-section` (kiri) dan `#keu-alloc-toolbar` + `#tb-data-tagihan` interaktif ke dalam Form Bayar (kanan), dual-mode Auto FIFO & Manual Override, serta tombol `#btn-keu-reset-auto`.
    - `app/Views/keuangan/list-tagihan.php`: Perbaikan `formatTagihanChild()` (9→8 kolom selaras `<thead>`), tampilan `nominal_terbayar`, `sisa_tagihan`, dan badge `PARSIAL` pada child row & `#detailDrawerModal`, serta refresh cache saat riwayat pembayaran dihapus.
  - **Deprecations:** Switch manual UI `#sb_btn{id}` (`save_sb()`) dihapus dari `public/assets/js/tagihan-bayar-modal.js` & `modal_bayar_tagihan.php` (digantikan status otomatis); endpoint backend `/keuangan/save_sb` & `/api/keuangan/penagihan/save-sb` tetap dijaga untuk backward-compatibility.
### [2026-11-28] [API_BRIDGE/FEATURE/BUGFIX] — Cash In API Bridge (Tagihan, Riwayat Bayar, Penagihan, Hasil Akad, & Print CORS-Safe)
- **Ringkasan Fase (Fase A1–A5 + Fase 3B-1, Commits `a9a00a7f`, `50994cf1`, `73ac066a`, `8ba5a012`, `d7bdc874`, `93007a48`, QA Independen `PASS`):**
  - **Routes & Public Contracts (`app/Config/Routes.php`, `app/Libraries/ModuleManager/ModuleCatalog.php`):**
    - Menambahkan grup alias Zero-Downtime CSRF-free (`filter: login`) untuk SPA/Mobile (`sigapp-vue`): `/api/tagihan/*`, `/api/pembayaran/*` (`meta`, `unit/(:num)`, `get-by-id`, `simpan`, `hapus`, `recalculate/*`), `/api/keuangan/booking/*` (`verifikasi`, `batal-verifikasi`, `terverifikasi`), `/api/keuangan/penagihan/*`, `/api/keuangan/kopsurat/*`, `/api/keuangan/hasil-akad/{list,detail,export-template,import}`, `/api/keuangan/pencairan-akad/*`, serta `/api/keuangan/print/{kuitansi,kuitansi-um,tagihan,penagihan}`.
    - Mendaftarkan `app/Controllers/Api/Keuangan/PrintController.php` di `ModuleCatalog.php`.
  - **Controller / Service / Repository / Test:**
    - `Api\Keuangan\PrintController` *(NEW)*, `PrintService` (`renderKuitansiBinary`, `renderKuitansiUmBinary`, `renderTagihanBinary`, `preparePenagihanPdfPayload`), & `PenagihanService::renderPenagihanBinary`: Cetak PDF kuitansi, tagihan, penagihan (`no_inv` berslash via `(:any)` + `rawurldecode`), dan export CSV template hasil akad secara CORS-safe melalui `ResponseInterface` berbasis `Mpdf_lib::renderBinary()` (0 `exit;`, error JSON `422`/`403`/`404`/`500`).
    - `Api\Keuangan\TagihanController`, `KeuanganRepository`, `LogPembayaranRepository`, & `KeuanganService`: Menambah `cluster_options`/`jalan_options` di `meta()`, `readRawInput()`/`readRequestData()`, `id_keuangan` pada detail, `detail_items` array + `detail_items_text` + `permissions` pada `getRiwayatBayarRaw()`, status direksi `0|1|2` + `download_api_url` pada `getListRiwayatSuratRaw()`, proyeksi `tipe_rumah` prioritas Harga Jual via `CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)` + `k.tipe_manual`, pemisahan `LogPembayaranRepository::getRiwayatBayarRawQuery()` (menjaga `getRiwayatBayarQuery()` 14-kolom DataTables legacy bebas regresi), & `KeuanganService::enrichMkdtKavlingInfo()` pada `getTagihanBundle()`.
    - `Api\Keuangan\PembayaranController` & `PembayaranService`: Menambah `getByID($idMkdt = null)` (`?format=raw`), `authorizeMutation()`, serta guard RBAC `in_groups(['1', '3'])` + `ActiveProyekService::userCanAccess()`.
    - `Api\Keuangan\PenagihanController` & `PenagihanService`: Menambah `$this->readRequestData()`, `respondMutationResult()` (perbaikan error 3-arg), pagination/filter mode `?format=raw`, `422`/`404` pada `get_kopsurat_detail()`, serta Signed URL `FileAccessService::signedUrl('kop_surat', ...)`.
    - `Api\Keuangan\PencairanAkadController`, `PencairanAkadListRepository`, & `PencairanAkadService`: Menambah `cluster_options`/`jalan_options` di `meta()`, `readRawInput()`/`readRequestData()`, `nama_cluster` & proyeksi `tipe_rumah` prioritas Harga Jual, serta Signed URL `signedUrl()` & `signedPathUrl()` pada `listPengajuan()`, `getBatchListRaw()`, & `getBatchDetail()`.
    - `tests/unit/Keuangan/KeuanganCashInApiBridgeTest.php` *(NEW)*: 11 unit test / 54 assertions PASS (serta suite PHPUnit Tagihan/Booking/Pencairan Akad terkait PASS).
  - **View / CSS / JS:** Tidak ada perubahan pada view legacy CI4 (100% Zero-Downtime).
  - **Deprecations:** Tidak ada.
### [2026-11-28] [BUGFIX/FEATURE/UI_REPORT] — Perbaikan Modal Pengajuan Batch & Workflow 4-Langkah Kelola Hasil Akad
- **Ringkasan Fase (Fase A–D1 + QA Independen `PASS`, Work Doc `docs/2026-11-28-perbaikan-modal-dan-workflow-hasil-akad.md`):**
  - **Routes & Public Contracts:**
    - Tidak ada route baru/dihapus (seluruh 27 rute hasil-akad / pencairan-akad utuh).
    - Kontrak `POST /keuangan/pencairan-akad/batch/eligible-kavling` (`PencairanAkadService::getEligibleBatchKavling`) diubah menjadi 100% **read-only** (menghapus side-effect auto-`INSERT` termin 100%) serta menambahkan field additive `needs_setup_kavlings`, `total_needs_setup`, `grand_total_available`, `suggested_nomor_batch`, dan flag `needs_setup` per kavling.
    - Kontrak `POST /keuangan/pencairan-akad/get` (`PencairanAkadService::getData`) menambahkan `nama_konsumen` (top-level, `mkdt`, `plan`) serta `nomor_batch`, `access_url`, dan `download_url` (`FileAccessService`) pada setiap item `list_pengajuan[]`.
    - Public PHP Service Method baru: `PencairanAkadService::syncPlanStatus(?int $idPlan, int $actorId): void`.
  - **Controller / Service / Repo / Model / Test:**
    - `app/Services/Keuangan/PencairanAkadService.php`: `getEligibleBatchKavling()` read-only + `needs_setup_kavlings`, `getData()` & `getMkdtContext()` tambah `nama_konsumen`, `listPengajuan()` tambah `nomor_batch` & Signed URL `FileAccessService`, tambah `syncPlanStatus()` (`draft`/`diajukan`/`partial`/`paid`), sanitasi `cleanNumeric()`, serta single outer atomic transaction tanpa nested `transStart()` pada `cairkanBatch()`/`cairkanCore()` & `voidBatch()`/`voidCore()`.
    - `tests/unit/PencairanAkadBatchServiceTest.php`: Menambahkan unit test untuk read-only `getEligibleBatchKavling()`, additive payload `getData()`, single outer transaction (`transDepth === 1`) + atomic rollback pada `cairkanBatch()`, dan sinkronisasi status `pencairan_akad_plan` saat `voidBatch()` (19 tests, 76 assertions PASS).
    - Catalog & Sync: `app/Libraries/ModuleManager/ModuleCatalog.php` mendaftarkan `pencairan_akad_batch` pada `owner_tables`, `keuangan/partials` pada `views`, `hasil-akad.js` pada `assets_js`, dan `hasil-akad.css` pada `assets_css`, lalu disinkronkan via `php spark module:sync Keuangan`.
  - **View / CSS / JS:**
    - `app/Views/keuangan/partials/modal_batch_pengajuan.php` & `modal_batch_pencairan.php`: Struktur `<form class="modal-content">` direct flex children untuk `.modal-dialog-scrollable`, standar header modal `sigapp-ui-acuan`, hapus `text-white` pada `#batch-modal-grand-total` (kontras `#163f78`), serta kotak collapsible `#batch-needs-setup-box`.
    - `app/Views/keuangan/partials/modal_pencairan_akad.php`: Ekstraksi seluruh inline `<style>` ke `hasil-akad.css` dengan guard PHP `$GLOBALS['sigapp_hasil_akad_css_loaded']`, stepper interaktif 4 langkah (`#pa-workflow-stepper`), 3 tombol cepat Termin (`#pa-btn-preset-100`, `#pa-btn-preset-306010`, `#pa-btn-add-tenor-manual`), input `tanggal_rencana_cair` & dropzone `lampiran_surat`, serta 9 kolom `#tbl-pencairan-akad-pengajuan`.
    - `app/Views/keuangan/list-hasil-akad.php`: Menghapus seluruh inline `<style>` & `<script>` dan memuat `assets/css/hasil-akad.css` & `assets/js/hasil-akad.js` dengan `?v=<?= filemtime(...) ?>`.
    - `public/assets/css/hasil-akad.css` *(NEW)*: CSS scoped penuh (`.list-hasil-akad-page`, `#modal-filter`, `#modal_batch_pengajuan`, `#modal_batch_pencairan`, `#pencairan_akad_modal`, `.swal2-container { z-index: 12000 !important; }`).
    - `public/assets/js/hasil-akad.js` *(NEW)*: Script halaman hasil akad dengan `window.initModalListener` + bypass `isConfirmedClose` pada `#modal_batch_pengajuan` & `#modal_batch_pencairan`, handler `needs_setup_kavlings` (*"Atur Retensi/Termin"*), dan listener `pencairanAkad:updated`.
    - `public/assets/js/pencairan-akad-modal.js`: Stepper 4 langkah, preset 100% / 30-60-10 / tambah manual tanpa popup, auto-fill tanggal hari ini, validasi client-side nominal cair, rendering `nomor_batch` & `access_url` lampiran, resolusi `#pa-label-konsumen`, dan emit event `pencairanAkad:updated`.
  - **Deprecations:** Tidak ada.
### [2026-11-27] [BUGFIX] — Pengurutan Tetap Per Termin pada Modal Subkon (`#modal-cashout-subkon`)
- **Ringkasan Fase (Commit `4d98bd68` + QA Fase I2 `PASS`):**
  - **Routes & Public Contracts:** Tidak ada perubahan rute HTTP maupun kontrak API.
  - **Controller / Service / Repo / Model:**
    - `app/Repositories/Keuangan/Cashout/CashoutSubkonRepo.php`: Menambahkan method public `sortDetailsByTermin(array $rows): array` (natural numeric sort pada pola `/\btermin\s*(\d+)/i` lalu tie-breaker `id_cashout_subkon_detail ASC` untuk nama termin bebas) serta menambahkan `->orderBy('...id_cashout_subkon_detail', 'ASC')` + `sortDetailsByTermin()` pada `getListItemDetailByIDCashoutsubkon()`, `getDetailByCashoutSubkonID()`, dan `getDetailsByCashoutSubkonIds()` sehingga urutan termin di `#modal-cashout-subkon` (`#fm-cashout-subkon-termin`) dan child row `/cashout/subkon` selalu deterministik setelah mutasi status/update.
    - Pengujian: `tests/database/CashoutSubkonWorkflowTest.php` menambahkan `testModalAndDetailListKeepDeterministicPerTerminOrder()` (17 tests, 342 assertions pada 3 suite Subkon PASS; verifikasi Playwright E2E Fase I2 pada 11 kontrak & `#modal-cashout-subkon` `PASS`).
  - **View / CSS / JS:** Tidak ada perubahan.
  - **Deprecations:** Tidak ada.
### [2026-11-27] [FEATURE] — Perbaikan Workflow Cashout Subkon, Integrasi Cashout V2 Multi-Kavling, & Fitur Ganti/Void Subkon
- **Ringkasan Fase (Commit `d043d8df`..`2767220d`, 8 Commit Terisolasi + QA Putaran 2 PASS):**
  - **Routes & Public Contracts:**
    - Menambahkan 6 endpoint Full JSON baru di `/api/keuangan/cashout-subkon/*` (`kontrabon`, `ajukan-spp`, `ajukan-direksi`, `revert-status`, `close`, `replace-subkon`) dengan RBAC per tahap (`[1, 3]`, `[1, 7]`, `[1, 3, 7]`).
    - Memperluas `GET /api/keuangan/cashout-subkon/meta` dengan `queue_counts` (live counter per tahap & overdue) dan permission flags per tahap/lifecycle; mengintegrasikan `SubkonSourceAdapter` (`cashout_subkon_detail`) ke `GET /api/keuangan/sumber-pembayaran/{meta,list,detail}` dan `CashoutV2Controller` (prefill multi-kavling, penerima, item `Pembayaran Subkon` & COA default).
    - Menandai `POST /cashout/subkon/pembayaran` sebagai `🟡 DEPRECATED / SHIM` (Cut-off Opsi A: HTTP `422` + `redirect_url` prefill ke Cashout V2 `POST /api/keuangan/cashout-v2/save`).
  - **Database, Models, Services, & Repositories:**
    - Migration `2026-11-27-000001_AddCashoutSubkonLifecycleColumnsAndItem.php`: kolom `closed_reason`, `closed_at`, `closed_by`, `replaced_from_id` + index di `cashout_subkon`, serta seed idempoten item `'Pembayaran Subkon'` di `list_cashout`; pembaruan konstanta status di `CashoutSubkonModel` (`0..3`) & `CashoutSubkonDetailModel` (`0..5`).
    - `CashoutSubkonService` & `CashoutSubkonRepo` (`994bc77b`, `362a99a4`, `2767220d`): alur 5 milestone (`catatKontrabon`, `ajukanSppBatch`, `ajukanDireksi` Zero Re-Typing, `revertStatus` Undo 1 langkah), `closeContract()` (auto `Void (3)` / `Selesai Sebagian (2)` + rebalance alokasi), `replaceSubkon()` atomik, konflik kavling aktif, proteksi `syncAutomaticDetailAllocations()`, kompatibilitas MySQL 8 strict mode (`tanggal_jatuh_tempo > '1000-01-01'`, `MAX(...)` + full `groupBy`), & notifikasi `NotifikasiService` (`NotificationEvent::CASHOUT_SUBKON`).
    - `SubkonSourceAdapter` *(NEW)*, `SumberPembayaranService`, `CashOutService`, `CashoutSourceRepository`, & `CashoutKavlingRepo` (`1f4ea7a3`): validasi & sync balik bayar/void subkon dua arah, cut-off ledger tanpa double-counting, & klasifikasi `cashout_subkon_v2` ke kolom `total_subkon` di `/cashout/kavling`.
    - Lintas modul (`362a99a4`): `KavlingRepository::getKavlingList()`, `SiteplanRepository::getDetailHutangSubkon()`, & `SiteplanUrgentRepository::cashoutSubkonBaseBuilder()` (unlock kavling & filter hutang/urgent `cs.status = 0` & `csd.status != 5`).
    - Pengujian: `CashoutSubkonWorkflowTest.php`, `CashoutSubkonLifecycleAndReplaceTest.php`, & `SumberPembayaranSubkonAndCashoutV2Test.php` (41 tests, 799 assertions suite Cashout/Subkon PASS).
  - **View / CSS / JS:**
    - `app/Views/cashout_subkon/index.php`, `app/Views/cashout_subkon/partials/close_replace_modal.php` *(NEW)*, `app/Views/siteplan/cashout_subkon.php`, `public/assets/css/keuangan-cashout-subkon.css` *(NEW)*, `public/assets/js/keuangan-cashout-subkon.js` *(NEW)*, & `public/assets/js/siteplan/cashout_subkon.js` (`d7e4ca08`, `69921471`): Action Queue Pills, progress stepper 5-tahap, batch toolbar, form termin dinamis + preset 6 termin, tab riwayat, switcher kontrak historis, & modal tutup/ganti subkon.
    - `app/Views/keuangan/cashout/partials/form_modal.php`, `public/assets/js/keuangan-cashout.js`, `keuangan-sumber-pembayaran.js`, `keuangan-laporan-cashout.js`, & `siteplan/keuangan.js` (`dd37325a`): prefill multi-kavling subkon, detail alokasi `#ksmb-detail-alloc-card`, & guard `#modal-cashout-keu`.
  - **Catalog & Docs:** `ModuleCatalog.php` mendaftarkan `SubkonSourceAdapter.php`, `cashout_subkon/partials`, `keuangan-cashout-subkon.css`, & `keuangan-cashout-subkon.js`, lalu disinkronkan via `php spark module:sync Keuangan`.
  - **Deprecations:** `CashoutSubkonService::pembayaran()` (`POST /cashout/subkon/pembayaran`) `@deprecated` Cut-off Opsi A (`422` redirect ke Cashout V2); 4 delegator/helper `turunJatuhTempo()`, `ajukanSPP()`, `ajukanPencairan()`, `num()` dipertahankan Zero-Downtime.
- **`2026-11-26` [`FEATURE + REFACTOR`] — Penyelarasan Cashout Siteplan ke Modul Cashout V2, Hardening RBAC Shim, & Inventarisasi API/Routes Lama:**
  - **Routes & Public Contracts:**
    - Menambahkan endpoint baru Full JSON V2: `GET /api/keuangan/cashout-v2/kavling/(:num)` (`Api\Keuangan\Cashout\CashoutV2Controller::kavlingContext/$1`) dengan guard `ensureMenuAccess(['keuangan/cashout'])`.
    - Memperluas `GET|POST /api/keuangan/sumber-pembayaran/list` (`SumberPembayaranController::list` -> `ProduksiSourceAdapter::fetchList`) untuk mendukung filter `id_kavling`.
    - Memperkaya payload `CashOutRepository::getRiwayatBayarCashOutByIDKavling()`, `CashoutKavlingRepo::{getCashoutRowsByKavling,getDetailList}`, `CashoutKavlingService::getDetailList()`, dan `CashOutService::getKavlingContext()` dengan metadata V2 (`no_voucher`, `id_coa`/`coa_*`, `id_coa_kas`/`coa_kas_*`, `penerima`, `allocation_type`, `target_scope`, `total_header`, `kavling_count`, `sources_count`) serta Signed URL `cashout_lampiran` ber-guard role `[1, 2, 3, 9]`.
    - Menandai 5 route V1 (`POST /keuangan/cashout/{ambil,listitem/ambil,save,delete}` dan `GET /api/keuangan/cashout/meta`) sebagai `🟡 DEPRECATED / SHIM` dengan guard RBAC `[1, 3]` (`checkCashoutAccess()`).
  - **Controller / Service / Repo / Model / Test:**
    - `app/Controllers/Api/Keuangan/CashOutController.php`: Menambahkan guard RBAC `checkCashoutAccess()` (`logged_in()` + `in_groups(['1', '3'])`, HTTP `403` Full JSON / legacy + `token`) pada `getListItem`, `getByIDKavling`, `insert`, `delete`, serta anotasi `@deprecated` menuju `CashoutV2Controller`.
    - `app/Controllers/Api/Keuangan/Cashout/CashoutV2Controller.php`: Menambahkan `kavlingContext($idKavling = null)`.
    - `app/Controllers/Api/Keuangan/SumberPembayaranController.php` & `app/Services/Keuangan/SumberPembayaran/ProduksiSourceAdapter.php`: Menambahkan filter `id_kavling`.
    - `app/Services/Keuangan/CashOutService.php`: Menambahkan `getKavlingContext()` & private `canCurrentUserAccessLampiran()`, menandai 7 method shim V1 `@deprecated`, dan menghapus 5 orphan dead methods (`insert`, `delete`, `num`, `format_tgl`, `is_active`).
    - `app/Repositories/Keuangan/CashOutRepository.php`: Memperkaya `getKavlingDetail()` & `getRiwayatBayarCashOutByIDKavling()` dan menghapus orphan dead method `softDelete()`.
    - `app/Controllers/Keuangan.php`: Menghapus 2 orphan legacy methods berbahaya (`getCashOut`, `saveCashOut`).
    - `app/Repositories/Keuangan/Cashout/CashoutKavlingRepo.php` & `app/Services/Keuangan/Cashout/CashoutKavlingService.php`: Enrichment metadata Cashout V2 + Signed URL `cashout_lampiran` ber-guard role `[1, 2, 3, 9]`.
    - `tests/database/CashoutSiteplanAlignmentTest.php` *(NEW)*: 3 DB test cases (34/34 PHPUnit, 642 assertions PASS).
  - **View / CSS / JS:**
    - `public/assets/js/siteplan/keuangan.js`: Migrasi penuh blok Cashout (`isi_cashout`, `save_cashout`, `void_cashout`, alias `hapus_cashout`) ke `/api/keuangan/cashout-v2/{kavling,meta,save,void}` (0 panggilan legacy `/keuangan/cashout/*`), perbaikan bug `#fm-co-label_bookingfee` (`konsumen.booking_fee`), Select2 COA/Kas + auto-default, panel sumber departemen, dropzone lampiran, dialog Void wajib `void_reason`, & event `sigapp:cashout-updated` (untuk markup `#modal-cashout-keu` dan CSS `public/assets/css/siteplan-cashout-modal.css`, lihat juga modul `Siteplan`).
    - `public/assets/js/cashout_kavling/index.js`: Penyelarasan child row detail `.ck-detail-table` dengan Voucher, COA Biaya/Kas, Penerima, badge Multi-Kavling, Lampiran Signed URL kondisional, & auto-refresh `sigapp:cashout-updated`.
  - **Deprecations:** 5 route V1 Cashout, `Api\Keuangan\CashOutController`, AutoRoute shims (`CashOut`, `CashoutKavling`), 7 method shim V1 `CashOutService` ditandai `@deprecated` (Zero-Downtime); orphan dead code (`Keuangan::{getCashOut,saveCashOut}`, `CashOutService::{insert,delete,num,format_tgl,is_active}`, `CashOutRepository::softDelete`) dihapus permanen.
- **`2026-11-26` [`FEATURE + BUGFIX`] — Penghapusan Restriksi Cashout Kavling Tanpa Konsumen & Fix Null Guard KonsumenService:**
  - **Routes & Public Contracts:** Tidak ada perubahan rute HTTP. Kontrak `CashOutService::saveCashOutV2()` dan `CashOutService::saveCashOut()` kini mengizinkan kavling tanpa konsumen selama kavling terdaftar & sesuai proyek; `CashOutService::konsumenExistsForKavling()` tetap dipertahankan demi backward-compatibility.
  - **Controller / Service / Repo / Model:**
    - `app/Services/Keuangan/CashOutService.php`: Menghapus guard wajib konsumen (`konsumenExistsForKavling`) pada `saveCashOutV2()` / `prepareTargetAllocations()` & `saveCashOut()` dan menggantinya dengan validasi keberadaan kavling via `CashOutRepository::getKavlingDetail()` serta kepemilikan proyek.
    - `app/Services/Mkdt/KonsumenService.php` *(lintas modul `MKDT` — bugfix Fase 3B)*: Menambahkan null/non-positive guard pada `getKonsumenTransaksi()` dan pengecekan `! empty($kaVling->id_mkdt)` pada `getByIDKavling()` (plus constructor DI opsional) untuk mencegah HTTP 500 `TypeError` saat membuka modal cashout legacy untuk kavling dengan `id_mkdt = null`.
    - `tests/database/CashoutMultiKavlingAndUmumTest.php`: Memperbarui & menambah regression tests (31 tests / 508 assertions PASS).
  - **View / CSS / JS:**
    - `app/Views/keuangan/cashout/partials/form_modal.php` & `public/assets/js/keuangan-cashout.js`: Mengaktifkan opsi kavling tanpa konsumen (menghapus `disabled`), memperbarui teks bantuan, menambahkan fallback `'Belum ada konsumen'` di tabel alokasi, dan mengizinkan auto-preselect kavling tanpa konsumen saat prefill sumber departemen.
    - `public/assets/js/siteplan/keuangan.js`: Membuka kunci form `#modal-cashout-keu` (`disabled = false`) saat membuka kavling tanpa konsumen.
  - **Deprecations:** Tidak ada (`CashOutService::konsumenExistsForKavling()` tetap dipertahankan).
- **`2026-11-26` [`FEATURE + BUGFIX`] — Perbaikan Modal Cashout, Filter Periode/Lokasi, & Drill-Down Laporan Berpaginasi:**
  - **Routes & Public Contracts:**
    - Menambahkan endpoint baru `GET|POST /api/keuangan/laporan-cashout/transaksi` -> `Api\Keuangan\CashoutReportController::transaksi` (Full JSON `RAW_JSON_READY`, server-side pagination `page`/`per_page`, filter drill-down COA/Kavling/Search + Signed URL `lampiran_access_url`).
    - Memperluas parameter filter lokasi `id_cluster` & `id_jalan` pada `GET|POST /api/keuangan/cashout-v2/list`, `GET|POST /api/keuangan/sumber-pembayaran/list`, dan `GET|POST /api/keuangan/laporan-cashout/{per-coa,kavling-vs-umum,belum-dicashout}`, serta menambahkan `cluster_options` & `jalan_options` pada `GET /api/keuangan/sumber-pembayaran/meta`.
  - **Controller / Service / Repo / Model:**
    - `app/Controllers/Api/Keuangan/CashoutReportController.php`: Menambahkan `transaksi()` dan meneruskan filter `id_cluster`/`id_jalan` ke seluruh endpoint laporan.
    - `app/Controllers/Api/Keuangan/Cashout/CashoutV2Controller.php` & `app/Controllers/Api/Keuangan/SumberPembayaranController.php`: Meneruskan filter `id_cluster`/`id_jalan` pada endpoint daftar.
    - `app/Services/Keuangan/CashoutReportService.php` & `app/Repositories/Keuangan/CashoutReportRepository.php`: Menambahkan `getTransaksiListPaginated()` (beserta Signed URL `FileAccessService`) dan dukungan filter `id_cluster`/`id_jalan` pada `getSummaryPerCoa()`, `getUmumList()`, dan `getLedgerCashoutTotal()` (rekonsiliasi ledger `selisih = 0` di level cluster/jalan).
    - `app/Services/Keuangan/CashOutService.php`, `app/Repositories/Keuangan/CashOutRepository.php`, `app/Services/Keuangan/SumberPembayaran/SumberPembayaranService.php`, & `app/Services/Keuangan/SumberPembayaran/ProduksiSourceAdapter.php`: Menambahkan filter `id_cluster`/`id_jalan` serta opsi `cluster_options`/`jalan_options` pada metadata Sumber Pembayaran.
    - Catalog & Sync: Menambahkan `'keuangan/laporan_cashout/partials'` ke `views` modul `Keuangan` di `app/Libraries/ModuleManager/ModuleCatalog.php` dan menjalankan `php spark module:sync Keuangan`.
  - **View / CSS / JS:**
    - `app/Views/keuangan/laporan_cashout/partials/transaksi_modal.php` *(NEW)*: Modal drill-down daftar transaksi laporan cashout (`#modal-laporan-cashout-list`) berpaginasi server-side + search + `per_page` + Signed URL lampiran.
    - `app/Views/keuangan/cashout/partials/form_modal.php`, `public/assets/css/keuangan-cashout.css`, & `public/assets/js/keuangan-cashout.js`: Fix flexbox `#modal-cashout-form` (`<form class="modal-content" id="kco-form">` agar tombol footer selalu terlihat), integrasi `window.initModalListener('#modal-cashout-form')` dengan bypass `isConfirmedClose` saat submit sukses.
    - `app/Views/keuangan/{cashout,sumber_pembayaran,laporan_cashout}/index.php` beserta `public/assets/css/keuangan-{cashout,sumber-pembayaran,laporan-cashout}.css` & `public/assets/js/keuangan-{cashout,sumber-pembayaran,laporan-cashout}.js`: Default filter tanggal 1–akhir bulan berjalan + pintasan (`7 Hari`, `1 Bulan`, `Tahun Berjalan`), cascading filter global `Cluster` & `Jalan` (menghapus duplikat `#klc-kvu-cluster`/`#klc-kvu-jalan` di Tab 2 Laporan Cashout).
  - **Deprecations:** Tidak ada.
- **`2026-11-26` [`FEATURE`] — Cashout Redesign, Master COA per Proyek, & Sumber Pembayaran Departemen (Keuangan V2):**
  - **Routes & Public Contracts:**
    - Web: `GET /keuangan/coa`, `GET /keuangan/sumber-pembayaran`, `GET /keuangan/cashout`, `GET /keuangan/laporan-cashout`
    - API COA: `GET /api/keuangan/coa/{meta,list}`, `POST /api/keuangan/coa/{save,toggle-active,import-preview,import-commit,item-default/save}`
    - API Sumber Pembayaran: `GET /api/keuangan/sumber-pembayaran/{meta,detail}`, `GET|POST /api/keuangan/sumber-pembayaran/list`
    - API Cashout V2: `GET /api/keuangan/cashout-v2/{meta,detail/(:num),kavling-options}`, `GET|POST /api/keuangan/cashout-v2/list`, `POST /api/keuangan/cashout-v2/{save,void/(:num)}`
    - API Laporan Cashout: `GET /api/keuangan/laporan-cashout/meta`, `GET|POST /api/keuangan/laporan-cashout/{per-coa,kavling-vs-umum,belum-dicashout}`
  - **Controller / Service / Repo / Model:**
    - Models: `CoaModel`, `CoaItemDefaultModel`, `CashoutAlokasiModel`, `CashoutSourceModel` (+ update `CashoutModel`, `FinanceLedgerModel`)
    - Repositories: `CoaRepository`, `CashoutSourceRepository`, `CashoutAlokasiRepository`, `CashoutReportRepository` (+ update `CashOutRepository`, `CashoutKavlingRepo`, `FinanceLedgerRepository`)
    - Services: `CoaService`, `SumberPembayaranService` (`ProduksiSourceAdapter` + `SourceAdapterInterface`), `CashoutReportService` (+ update `CashOutService`, `FinanceLedgerService`, `ProduksiService` [stop auto-ledger & blokir hapus sumber tertaut], `FileAccessService` [`cashout_lampiran`])
    - Controllers: Web & Api `CoaController`, `SumberPembayaranController`, `CashoutController` / `CashoutV2Controller`, `CashoutReportController`
    - Catalog & Sync: Didaftarkan di `app/Libraries/ModuleManager/ModuleCatalog.php` (4 Owner Tables baru: `coa`, `coa_item_default`, `cashout_alokasi`, `cashout_source`; 8 Controllers; 5 Services; 4 Repositories; 4 Models; 5 View folders; 4 JS & 4 CSS assets) & disinkronkan via `php spark module:sync Keuangan`.
  - **View / CSS / JS:**
    - `app/Views/keuangan/coa/index.php`, `public/assets/css/keuangan-coa.css`, `public/assets/js/keuangan-coa.js`
    - `app/Views/keuangan/sumber_pembayaran/index.php`, `public/assets/css/keuangan-sumber-pembayaran.css`, `public/assets/js/keuangan-sumber-pembayaran.js`
    - `app/Views/keuangan/cashout/index.php`, `partials/form_modal.php`, `partials/detail_modal.php`, `public/assets/css/keuangan-cashout.css`, `public/assets/js/keuangan-cashout.js`
    - `app/Views/keuangan/laporan_cashout/index.php`, `public/assets/css/keuangan-laporan-cashout.css`, `public/assets/js/keuangan-laporan-cashout.js`
  - **Deprecations:** Rute legacy `/keuangan/cashout/*` & `CashOutService::insert/delete` dipertahankan Zero-Downtime; `FinanceLedgerService::recordExpenseFromBayarProduksi()` dipertahankan untuk data historis pre-cutoff.
## Change Log
- **2026-12-03 [`FEATURE`] — Cashout Tanpa COA & Fitur Edit COA Cashout:**
  - **Routes & Public Contracts:**
    - Tambah rute eksplisit `POST /api/keuangan/cashout-v2/update-coa/(:num)` (`\App\Controllers\Api\Keuangan\Cashout\CashoutV2Controller::updateCoa/$1`).
    - Perluas parameter & filter pada `GET /api/keuangan/cashout-v2/meta` (menambahkan permission `can_edit_coa`) dan `GET|POST /api/keuangan/cashout-v2/list` (mendukung filter `id_coa='none'|'0'|'tanpa_coa'`, fallback proyek kavling, serta field `has_coa`).
  - **Controller / Service / Repo / Model:**
    - `App\Controllers\Api\Keuangan\Cashout\CashoutV2Controller`: Menambahkan method `updateCoa($id)`.
    - `App\Services\Keuangan\CashOutService`: Menambahkan method `updateCashOutCoa(int $id, array $input, ?int $userId = null): array`, `validateCoaSelection()`, serta memperluas `getMetaV2()`, `getListV2()`, dan `getDetailV2()`.
    - `App\Repositories\Keuangan\CashOutRepository`: Menambahkan method `getListV2()`, `findHeaderDetail()`, `updateCoaFields()`, `syncLedgerProyekIfNull()`, `resolveProjectIdForCashout()`, dan `resolveProjectMetaFromAllocations()`.
    - Unit / Database Test: `tests/database/CashoutMultiKavlingAndUmumTest.php`.
  - **View / CSS / JS:**
    - `app/Views/keuangan/cashout/index.php`: Penyesuaian tombol dan filter tabel cashout.
    - `app/Views/keuangan/cashout/partials/edit_coa_modal.php` (NEW): Modal dialog interaktif untuk memilih/mengubah COA cashout.
    - `app/Views/keuangan/cashout/partials/detail_modal.php`: Integrasi tombol edit COA dan informasi status COA.
    - `public/assets/js/keuangan-cashout.js`: Penanganan interaksi modal edit COA, reload DataTables, dan pemfilteran tanpa COA.
    - `public/assets/css/keuangan-cashout.css`: Styling tambahan untuk badge status COA dan modal edit COA.
  - **Deprecations:** Tidak ada.

- **`2026-11-24` [`FEATURE`] — Sinkronisasi Filter Aktif & Progress Tracking pada `PrintService` Export Posisi Konsumen (Caller Lintas Modul: `MKDT`):**
  - **Routes & Public Contracts:** Tidak ada perubahan rute HTTP di modul `Keuangan`. Memperluas parameter opsional pada `PrintService::exportPoskonPdf()`, `PrintService::exportPoskonXlsx()`, `PrintService::exportPBataloskonPdf()`, dan `PrintService::exportBatalPoskonXlsx()` dengan `array $filters = []` dan `?string $progressToken = null` (kompatibel penuh dengan pemanggil lama).
  - **Controller / Service / Repo / Model:**
    - `app/Services/Keuangan/PrintService.php`: Menambahkan helper `buildPoskonExportRows()` (memakai ulang `PosisiKonsumenRepository::getBaseQuery(null)`, `applyBaseFilters()`, dan `applyBaseSearch()`), `resolvePoskonProjectName()` (guard nama proyek aman untuk `0` baris), dan `reportRowIterationProgress()` (lapor progress batch ke `PosisiKonsumenService::writeExportProgress()`), serta menghapus raw `header(...)` attachment pada `exportPoskonXlsx()` yang sebelumnya berisiko bentrok dengan respon JSON.
  - **View / CSS / JS:**
    - `app/Views/pdf/poskon.php`: Menambahkan guard array `$poskon` kosong agar tidak memicu `Undefined array key 0` saat hasil filter export bernilai `0` baris.
  - **Deprecations:** Tidak ada.
- `2026-11-22` [`AUDIT`] — Audit verifikasi migrasi modular: status ledger `COMPLETED (Catatan Minor)` (Score 100/100, 147 rute eksplisit modular); temuan minor meliputi 4 orphan methods `db_connect()` di shim `Keuangan.php` (L248–368), `setJSON()` pada `Web\Keuangan\DireksiController::export_xlsx()` (L26–33), query `->table()`/`->query()` langsung di 9 Service, mutasi tabel `mkdt` di `DanaJaminanService` & `KeuanganService`, serta tabel `pencairan_akad_batch` yang belum tercatat di `owner_tables`.
- **2026-11-28 [`FEATURE` + `BUGFIX`] — Subkon Picker Readonly/Edit/Baru, Loading Progress Aksi, Perhitungan Parsial Sudah Cair, & Toast Validasi:**
  - **Routes & Public Contracts:**
    - `POST /cashout/subkon/pembayaran` dan rute terkait di `CashoutSubkonController` tetap dipertahankan dengan zero-downtime shims dan dukungan payload subkon lengkap.
  - **Controller / Service / Repo / Model:**
    - `CashoutSubkonRepo` & `CashoutSubkonService`: Integrasi perhitungan parsial `total_sudah_cair`, `total_sisa_belum_bayar`, dan `nominal_covered` untuk validasi pembayaran subkon.
  - **View / CSS / JS:**
    - Subkon Picker (`readonly` + Edit inline + Tambah Baru), integrasi SweetAlert2 Toast untuk validasi form, serta penambahan loading progress (`showLoaderOnConfirm`/`preConfirm`/`showBlockingProgress`) pada aksi pembayaran/pencairan.
  - **Deprecations:** Rute legacy `/keuangan/cashout/*` dan `POST /cashout/subkon/pembayaran` tetap aktif via shims dengan log `DEPRECATED_KEUANGAN_HIT`.
- **`2026-11-19` [`BUGFIX`] — Perbaikan Overflow Tombol & Metadata Verifier Card Booking Fee (`#modal_divisi3`):**
  - **Routes & Public Contracts:** Tidak berubah.
  - **Controller / Service / Repo / Model:** Tidak berubah.
  - **View / CSS / JS:**
    - `public/assets/css/booking-fee.css`: Menambah `box-sizing: border-box; max-width: 100%; overflow: hidden;` pada `#modal_divisi3 .booking-fee-card`; menata `#modal_divisi3 .booking-fee-history-row`, `> span`, dan `.booking-fee-history-actions` agar membungkus penuh (`flex: 1 1 100%; flex-wrap: wrap; justify-content: flex-start; min-width: 0;`) serta menambah `#modal_divisi3 .booking-fee-history-actions .btn` (`inline-flex; flex: 1 1 auto; gap: 0.3rem; white-space: normal;`); dan menumpuk `#modal_divisi3 .booking-fee-verified-meta` & `> span` secara vertikal (`flex-direction: column; align-items: flex-start; gap: 0.2rem; overflow-wrap: anywhere;`).
    - `public/assets/js/tagihan-bayar-modal.js`: Menghapus class `mr-25` pada ikon di `verifyButton` & `unverifyButton` serta menghapus `<span>&middot;</span>` pada `verifiedMeta` di `renderBookingFee(booking)` agar bebas overflow pada viewport `1440x900`, `1280x720`, dan `375x812` (beserta regresi `/public/siteplan/view`).
  - **Deprecations:** Tidak ada.
- **`2026-11-19` [`FEATURE`] — Tab Booking Fee Terverifikasi & Pembatalan Verifikasi Booking Fee:**
  - **Routes & Public Contracts:**
    - Menambahkan rute eksplisit pada grup `api/tagihan/booking` (`filter: login, csrf` di `app/Config/Routes.php`): `POST /api/tagihan/booking/batal-verifikasi` -> `Api\Keuangan\BookingPaymentController::unverify` dan `POST /api/tagihan/booking/terverifikasi` -> `Api\Keuangan\BookingPaymentController::verifiedList` (mendukung DataTables server-side dan `?format=raw`, Pure JSON tanpa HTML).
    - Memperluas `GET /api/keuangan/tagihan/meta` (`Api\Keuangan\TagihanController::meta()`) dengan `permissions.can_verify_booking` dan `permissions.can_unverify_booking`.
  - **Controller / Service / Repo / Model:**
    - `app/Controllers/Api/Keuangan/BookingPaymentController.php`: Menambahkan `unverify()` (RBAC `['1', '3']`, validasi `id_mkdt` & `reason` 3–500 karakter, cek akses proyek aktif) dan `verifiedList()`.
    - `app/Controllers/Api/Keuangan/TagihanController.php`: Menambahkan `can_verify_booking` & `can_unverify_booking` di `meta()`.
    - `app/Services/Keuangan/BookingPaymentService.php`: Menambahkan `unverify(int $idMkdt, int $actorId, string $reason)` (transaksi DB + `FOR UPDATE`, `isUnverifyBlocked()` untuk status `Batal`/`is_batal = 1`/`refund_paid = 1`, audit trail `history_log` via `HistoryService::log('keuangan', ...)` dengan action `batal_verifikasi_booking` tanpa menghapus kas/ledger/summary) dan `getVerifiedList(int $idProyek, array $filters, bool $canManage)`; memperluas `getBooking()` dengan `verified_by_name`, `can_unverify`, dan `unverify_blocked_reason`.
    - `app/Repositories/Keuangan/BookingPaymentRepository.php`: Memperbaiki `findProjectIdByMkdt(int $idMkdt)` memakai `LEFT JOIN` + `COALESCE(c.id_proyek, m.id_proyek)` untuk transaksi NUP tanpa kavling; menambahkan `clearVerification()`, `findUsernameById()`, `getVerifiedList()`, dan `buildVerifiedQuery()`.
    - Integrasi AuditTrail lintas modul: `app/Repositories/AuditTrail/HistoryRepository.php` (`__construct(?BaseConnection $db = null)`) & `app/Services/AuditTrail/HistoryService.php` (`MODULE_LABELS['keuangan']` & `'batal_verifikasi_booking' => 'Batal Verifikasi Booking Fee'`), plus 5 unit test baru di `tests/database/BookingInstallmentSeparationTest.php` (`15 tests, 86 assertions` PASS).
  - **View / CSS / JS:**
    - `app/Views/keuangan/list-tagihan.php`: Menambahkan Tab ke-4 `#tab_booking_terverifikasi-tab` (`BOOKING FEE TERVERIFIKASI`) & `#table_booking_terverifikasi`, load `booking-fee.css` & `keuangan/booking-verified.js` via `filemtime()`, isolasi search input Tab 1 (`#data_table_filter input`), scope bersama `riwayatBayarTable`, dan ekspor `window.refreshTagihanList`.
    - `public/assets/js/keuangan/booking-verified.js` *(NEW)*: Modul `window.BookingVerifiedTab = { init, reload, adjust }` untuk lazy DataTable server-side Tab 4, rotasi CSRF, rendering 5 kolom Pure JSON ter-escape, dan event delegation aksi.
    - `public/assets/js/tagihan-bayar-modal.js`: Menambahkan `window.confirmUnverifyBookingFee(options)`, `unverifyBookingFee()`, `syncTagihanViewsAfterBookingChange()`, `keuFormatDate()`, dan `keuFormatDateTime()`; memperbarui `renderBookingFee()`, `verifyBookingFee()`, dan `printBookingReceipt()`; serta mengalihkan 4 pemanggil sinkronisasi (`confirmUnverifyBookingFee`, `verifyBookingFee`, `removeRiwayatBayar`, `save_keuangan`) dari `isi_data(true)` ke `syncTagihanViewsAfterBookingChange()`.
    - `public/assets/css/booking-fee.css`: Style ter-scope `#modal_divisi3` (`.booking-fee-verified-meta`, `.booking-fee-lock-note`) dan `.list-tagihan-page` (`.booking-verified-*`, `#table_booking_terverifikasi`, mobile tabs 1-baris horizontal scroll, `.swal2-container { z-index: 12000 !important; }`).
  - **Deprecations:** Tidak ada.
- **`2026-11-16` [`BUGFIX`] — Perbaikan Null-Safe Data Pasangan pada View Cetak SPPTB (`spptb-new.php`):**
  - **Routes & Public Contracts:** Tidak berubah; `PrintService::printSpptb()` mengonsumsi `TransaksiRepository::getSpptbData(int $idKavling, int $idMkdt): ?object` yang kini menyertakan `konsumen.status_pernikahan`.
  - **Controller / Service / Repo / Model:** Tidak ada perubahan langsung pada file backend modul `Keuangan` (`TransaksiRepository::getSpptbData()` diperbarui pada modul `Transaksi`).
  - **View / CSS / JS:**
    - `app/Views/pdf/spptb-new.php`: Memperbarui blok data pasangan (baris 357–430) dengan closure lokal `$formatPasanganField` agar menampilkan `"-"` secara null-safe saat `status_pernikahan` bernilai `'belum kawin'` (case-insensitive & trimmed) atau ketika `nama_pasangan`, `nik_pasangan`, `hp_pasangan`, maupun `instansi_pasangan` bernilai `null` / `""` / spasi kosong, serta melindungi akses `status_pekerjaan_pasangan` dengan `?? ''`.
  - **Deprecations:** Tidak ada.
- **2026-11-14 [`REFACTOR` — Fase 6 / `REFACTOR COMPLETE`] — Final Cross-Module Regression Audit & Global Migration Ledger Sync:**
  - **Routes & Public Contracts:** Tidak berubah (`141` rute eksplisit Keuangan terverifikasi pada commit Fase 5 `f21fc2b`; seluruh `11+2` endpoint `/meta` `200 OK`, `6` endpoint `?format=raw`, `5` legacy Opsi A shims mencatat `DEPRECATED_KEUANGAN_HIT`).
  - **Controller / Service / Repo / Model:** Tidak berubah (Fase 6 hanya audit regresi akhir dan sinkronisasi ledger; `25 Ctrl | 18 Serv | 16 Repo | 16 Model | 25 Tables`, `0` controller violations).
  - **View / CSS / JS:** Tidak berubah; Playwright E2E multi-role (`Keuangan`/`nisalis`, `MKDT`/`citra`, `Planning`/`purnama`) dan audit log `writable/logs/log-2026-11-14.log` (`0 ERROR / 0 CRITICAL`) lulus penuh.
  - **Documentation & Ledger:** `docs/modules/Keuangan/MODULE.md` disinkronkan pada `@ f21fc2b`, `docs/modules/Keuangan/MIGRATION_LOG.md` mencatat hasil QA Fase 6 `PASS`, dan `docs/MIGRATION_PROGRESS.md` memindahkan Modul #16 `Keuangan` menjadi `COMPLETED` (`16 Selesai | 0 Sedang Dikerjakan | 0 Antre`).
  - **Deprecations:** `44` Zero-Downtime Shims (`19` Controller shims termasuk Opsi A `Keuangan`, `Pajak`, `Direksi`; `14` Service shims; `11` Repository shims) tetap aktif untuk masa observasi log.
- **2026-11-13 [`REFACTOR` — Fase 5 & 5B] — Dekomposisi Pajak, Direksi, Penagihan/KopSurat/`doPrint`, & Opsi A Shim `Keuangan.php`:**
  - **Routes & Public Contracts:**
    - `app/Config/Routes.php` (`141` rute eksplisit Keuangan setelah konsolidasi): Mendaftarkan rute eksplisit `/pajak/{getOne,save}` -> `Api\Keuangan\PajakController`, `/direksi/{tagihan,export_xlsx}` -> `Web\Keuangan\DireksiController`, `/direksi/{get_data_by_id,save,get_pending_tagihan,get_my_signature,sign_tagihan,get_history_tagihan,reject_tagihan}` -> `Api\Keuangan\DireksiController`, `/keuangan/{download_penagihan,doPrint}` -> `Web\Keuangan\PenagihanController`, serta `/keuangan/{isi_tagihan,save_sb,save,get_tagihan,get_riwayat_tagihan,simpan_penagihan,update_status_penagihan,get_kopsurat_list,get_kopsurat_detail,simpan_kopsurat,hapus_kopsurat}` (termasuk `GET /keuangan/get_riwayat_tagihan` di Fase 5B) -> `Api\Keuangan\PenagihanController`.
    - Menambahkan 3 endpoint metadata baru: `GET /api/keuangan/pajak/meta`, `GET /api/keuangan/direksi/meta`, dan `GET /api/keuangan/penagihan/meta`, serta dukungan kontrak Dual-Mode `?format=raw`, preservasi singular `'message'` vs `'messages'`, dan `HTTP 404` pada `download_penagihan` saat `id` kosong/tidak ditemukan.
  - **Controller / Service / Repo / Model:**
    - **5 Modular Controllers Baru:** `Api\Keuangan\PajakController` (`meta`, `getOne`, `save`), `Web\Keuangan\DireksiController` (`tagihan`, `export_xlsx`), `Api\Keuangan\DireksiController` (`meta`, `get_data_by_id`, `save`, `get_pending_tagihan`, `get_my_signature`, `sign_tagihan`, `get_history_tagihan`, `reject_tagihan`), `Web\Keuangan\PenagihanController` (`download_penagihan`, `doPrint`), dan `Api\Keuangan\PenagihanController` (`meta`, `isi_tagihan`, `save_sb`, `save`, `get_tagihan`, `get_riwayat_tagihan`, `simpan_penagihan`, `update_status_penagihan`, `get_kopsurat_list`, `get_kopsurat_detail`, `simpan_kopsurat`, `hapus_kopsurat`).
    - **Service & Repository Enhancements:**
      - `DireksiService` & `DireksiRepository` (baru): Orkestrasi diskresi harga kavling, export XLSX, daftar pending/riwayat tagihan, serta sign/reject surat tagihan Direksi.
      - `PenagihanService` & `PenagihanRepository` (baru): Orkestrasi `isi_tagihan`, `save_sb`, legacy payment/refund, `get_tagihan`, `get_riwayat_tagihan`, `simpan_penagihan`, `update_status_penagihan`, master kop surat, `streamDownloadPenagihan()`, serta `streamDoPrintPdf()` (deteksi MIME dinamis + normalisasi tanggal `Y-m-d`/`'-'`).
      - `PajakService` & `PajakRepository` (diperkuat): Penambahan `getMetaPayload()`, `getOneBundle()`, `savePajakData()`, `getPajakBundleByKavling()`, `getLatestFilesByCategories()`, `insertFileUpload()`, `getTarifPph()`, dan `getTarifPpn()`.
    - **Opsi A Shims & `Keuangan::initDelegate()`:** `app/Controllers/Keuangan.php` diubah menjadi `@deprecated` Opsi A shim delegator (`initDelegate(\CodeIgniter\Controller $controller): \CodeIgniter\Controller`) dengan warning log `DEPRECATED_KEUANGAN_HIT` (serta pada 4 orphan legacy methods); `app/Controllers/Pajak.php` dan `app/Controllers/Direksi.php` diubah menjadi `@deprecated` shims.
    - `app/Libraries/ModuleManager/ModuleCatalog.php`: Mendaftarkan 5 controller modular baru (`Ctrl: 25`), 2 service baru (`Serv: 18`), 2 repository baru (`Repo: 16`), dan 3 shim Opsi A (`44` shims) sehingga status Keuangan mencapai **`REFACTORED | 100%`**.
  - **View / CSS / JS:**
    - `app/Views/pdf/tagihan_keuangan.php` (Fase 5B): Memperbaiki typo helper `foramt_date()` menjadi `format_date($d)` dan menormalkan parsing tanggal agar aman dirender oleh Dompdf tanpa `PREG_JIT_STACKLIMIT_ERROR`.
  - **Deprecations:** `App\Controllers\Keuangan`, `App\Controllers\Pajak`, dan `App\Controllers\Direksi` resmi berstatus `@deprecated` Zero-Downtime Shims (Opsi A); typo helper `foramt_date()` di `tagihan_keuangan.php` digantikan oleh `format_date()`.
- **2026-11-13 [`REFACTOR` — Fase 4] — Subdomain CashOut Umum, Cashout Kavling & Cashout Subkon (+ Fase 4B Remediation):**
  - **Routes & Public Contracts:**
    - `app/Config/Routes.php` (`154` rute eksplisit Keuangan): Memigrasikan rute `/keuangan/cashout/{ambil,listitem/ambil,delete,save}` ke `Api\Keuangan\CashOutController`, `/cashout/kavling` ke `Web\Keuangan\Cashout\CashoutKavlingController`, `/cashout/kavling/{list,detail-list}` ke `Api\Keuangan\Cashout\CashoutKavlingController`, `/cashout/subkon` ke `Web\Keuangan\Cashout\CashoutSubkonController`, dan `/cashout/subkon/{list,detail-list,ambil,save,turun-jatuh-tempo,ajukan-spp,history,ajukan-pencairan,pembayaran}` ke `Api\Keuangan\Cashout\CashoutSubkonController`.
    - Menambahkan 3 endpoint metadata baru: `GET /api/keuangan/cashout/meta`, `GET /api/keuangan/cashout-kavling/meta`, dan `GET /api/keuangan/cashout-subkon/meta`, serta dukungan kontrak Dual-Mode `?format=raw` di seluruh endpoint API CashOut, Cashout Kavling, dan Cashout Subkon.
  - **Controller / Service / Repo / Model:**
    - **5 Modular Controllers Baru (0 direct DB/Model access):** `Api\Keuangan\CashOutController` (`meta`, `getListItem`, `getByIDKavling`, `insert`, `delete`), `Web\Keuangan\Cashout\CashoutKavlingController` (`index`), `Api\Keuangan\Cashout\CashoutKavlingController` (`meta`, `getDataTables`, `getDetailList`), `Web\Keuangan\Cashout\CashoutSubkonController` (`index`), dan `Api\Keuangan\Cashout\CashoutSubkonController` (`meta`, `getDataTables`, `getDetailList`, `get`, `save`, `turunJatuhTempo`, `ajukanSPP`, `ajukanPencairan`, `pembayaran`, `getHistory`).
    - **Service & Repository Enhancements:**
      - `CashOutRepository`: Menambahkan `getListItemSelect2()` dan `getKavlingDetail()`.
      - `CashOutService`: Menambahkan `getListItemSelect2()`, `getMetaPayload()`, `getByIDKavling()`, `konsumenExistsForKavling()`, `formatBiayaMkdt()`, `saveCashOut()`, `deleteCashOut()`, serta sanitasi `cleanNumeric()`.
      - `CashoutKavlingService`: Menambahkan `getIndexData()`, `getMetaPayload()`, dan `getDataTablesRaw()`.
      - `CashoutSubkonService`: Menambahkan `getIndexData()`, `getMetaPayload()`, dan `getDataTablesRaw()` (delegasi langsung ke `CashoutSubkonRepo::getDataTables()`).
    - **3 Zero-Downtime Shims Baru:** `app/Controllers/CashOut.php`, `app/Controllers/Keuangan/Cashout/CashoutKavling.php`, dan `app/Controllers/Keuangan/Cashout/CashoutSubkon.php` (`@deprecated` + `DEPRECATED_KEUANGAN_HIT` warning log pada `initController()`).
    - `app/Libraries/ModuleManager/ModuleCatalog.php`: Mendaftarkan 5 controller modular baru (`Ctrl: 23`) dan 3 shims baru (total `41` shims di modul Keuangan).
  - **View / CSS / JS:**
    - `public/assets/js/siteplan/keuangan.js` (Fase 4B Remediation): Menambahkan guard `if ($.fn && typeof $.fn.richText === "function")` di baris 72–116 untuk inisialisasi `.richText()` pada `#idk-rincian`, `#snk`, dan `#status_keterangan` agar aman dimuat pada halaman tanpa library richText (seperti `/cashout/kavling`).
  - **Deprecations:** 3 controller lama (`CashOut`, `Keuangan\Cashout\CashoutKavling`, `Keuangan\Cashout\CashoutSubkon`) diubah menjadi `@deprecated` Zero-Downtime Shims; legacy methods di `Keuangan.php` dijadwalkan untuk diberi `@deprecated` pada Fase 5 (Opsi A).
- **2026-11-13 [`REFACTOR` — Fase 3] — Subdomain Pencairan Akad, Dana Akad & Konsolidasi `PencairanJaminan` -> `DanaJaminanController`:**
  - **Routes & Public Contracts:**
    - `app/Config/Routes.php` (`151` rute eksplisit Keuangan): Memigrasikan seluruh rute `/keuangan/hasil-akad/*` (`list`, `export-template`, `import` -> `Web\Keuangan\PencairanAkadController`; `list/ambil-grouped`, `list/detail`, `import` -> `Api\Keuangan\PencairanAkadController`), `/keuangan/pencairan-akad/*` (`16` endpoint single & batch -> `Api\Keuangan\PencairanAkadController`), `/danaakad/getbyid`, `/keuangan/getDanaAkad`, `/keuangan/saveDanaAkad`, serta konsolidasi grup `/pencairan/*` (`7` rute -> `Api\Keuangan\DanaJaminanController`).
    - Menambahkan 2 endpoint metadata baru: `GET /api/keuangan/pencairan-akad/meta` dan `GET /api/keuangan/dana-jaminan/meta`, serta dukungan kontrak Dual-Mode `?format=raw` di seluruh endpoint `Api\Keuangan\PencairanAkadController` dan `Api\Keuangan\DanaJaminanController`.
  - **Controller / Service / Repo / Model:**
    - **3 Modular Controllers Baru:** `Web\Keuangan\PencairanAkadController` (`listHasilAkad`, `importForm`, `exportTemplate`), `Api\Keuangan\PencairanAkadController` (`meta` + `19` endpoint single/batch/hasil-akad dengan `checkKeuanganAccess()` & `respondDual()`), dan `Api\Keuangan\DanaJaminanController` (`meta`, `index`, `list`, `store`, `cairkan`, `history`, `toggleStatus`, `download`, `getByID`, `getDanaAkad`, `saveDanaAkad`).
    - **Service Enhancements:**
      - `PencairanAkadService`: Memperkuat `void()` dengan DB transaction, serta menambahkan `getListDajam()` (public), `getMetaPayload()`, `getListGroupedRaw()`, `buildBatchListQuery()`, dan `getBatchListRaw()`.
      - `DanaJaminanService`: Menambahkan `getListDajam()`, `getMetaPayload()`, `getDownloadFile()`, dan `getDanaAkadDetail()`.
    - **3 Zero-Downtime Shims Baru:** `app/Controllers/PencairanAkad.php` (`@deprecated`), `app/Controllers/PencairanJaminan.php` (`@deprecated` + `DEPRECATED_KEUANGAN_HIT` warning log), dan `app/Controllers/DanaAkad.php` (`@deprecated` + `DEPRECATED_KEUANGAN_HIT` warning log).
    - `app/Libraries/ModuleManager/ModuleCatalog.php`: Mendaftarkan 3 controller modular baru dan 3 shims baru (total `38` shims di modul Keuangan).
  - **View / CSS / JS:** Tidak berubah (minimum diff; kompatibilitas UI eksisting terjaga).
  - **Deprecations:** 3 controller lama (`PencairanAkad`, `PencairanJaminan`, `DanaAkad`) diubah menjadi `@deprecated` Zero-Downtime Shims; legacy methods di `Keuangan.php` dijadwalkan untuk diberi `@deprecated` pada Fase 5 (Opsi A).
- **2026-11-13 [`REFACTOR` — Fase 2 & 2B] — Dekomposisi Subdomain Tagihan, Pembayaran, Print & Bank KPR Disbursement + Remediasi QA:**
  - **Routes & Public Contracts:**
    - `app/Config/Routes.php`: Memigrasikan seluruh rute subdomain **Tagihan** (`/riwayat-bayar`, `/tagihan/list` -> `Web\Keuangan\TagihanController`; `/tagihan/*`, `/danaakad/list/ambilsatu` -> `Api\Keuangan\TagihanController`), **Pembayaran** (`/pembayaran/simpan`, `/pembayaran/hapus`, `/pembayaran/hitungulang` -> `Api\Keuangan\PembayaranController`), **Print** (`/print/spptb`, `/print/kuitansi`, `/pembayaran/kuitansi/cetak`, `/pembayaran/kuitansi-um/cetak`, `/keuangan/print_tagihan` -> `Web\Keuangan\PrintController`), dan **Bank KPR Disbursement** (`/keuangan/jatuhtempo/get`, `/keuangan/pencairan-bank/*` -> `Api\Keuangan\BankKprDisbursementController`).
    - Menambahkan 3 endpoint metadata baru: `GET /api/keuangan/tagihan/meta`, `GET /api/keuangan/pembayaran/meta`, dan `GET /api/keuangan/pencairan-bank/meta` serta kontrak Dual-Mode `?format=raw` di seluruh endpoint API baru tersebut.
  - **Controller / Service / Repo / Model:**
    - **5 Modular Controllers Baru:** `Web\Keuangan\TagihanController` (`listTagihan`, `riwayatBayarIndex`), `Api\Keuangan\TagihanController` (`meta` + 15 endpoint tagihan/surat/jatuh tempo), `Api\Keuangan\PembayaranController` (`meta`, `save`, `removeLP`, `recalculateSummary`), `Web\Keuangan\PrintController` (`printSpptb`, `printKuitansi`, `printPembayaran`, `printPembayaranUm`, `printTagihan` dengan try/catch `\DomainException` `403`/`404` pada `handleKuitansiPrint()` & `printTagihan()`), dan `Api\Keuangan\BankKprDisbursementController` (`meta`, `getJatuhTempo`, `getData`, `save`, `void`).
    - **Service & Repository Enhancements:**
      - `KeuanganService`: Menambah `getListItemKeuangan()`, `getTagihanBundle()`, `formatBiayaMkdt()`, `saveTagihan()`, `getJatuhTempoByProyek()`, `getListTagihanRaw()`, `getListTagihanGroupedRaw()`, `getRiwayatBayarRaw()`, `getListRiwayatSuratRaw()`, serta guard `ensureDataTableRequestDefaults()` untuk proteksi array `columns`/`search`.
      - `PembayaranService`: Menambah `recalculateAllSummaries()` dan memperkuat validasi nominal/alokasi pada `simpan()`.
      - `PrintService`: Menambah `printTagihan()` serta membersihkan trailing whitespace.
      - `BankKprDisbursementService`: Menambah `getBanksList()` dan `canUserManage()`.
      - `SpptbRepository::insertFile()`, `LogPembayaranRepository::getDistinctActiveMkdtIds()`, dan `KeuanganRepository::{getJatuhTempoByProyek, getRiwayatSuratQuery}`.
    - **3 Zero-Downtime Shims Baru:** `app/Controllers/Tagihan.php`, `app/Controllers/Pembayaran.php`, dan `app/Controllers/PrintController.php`.
    - `app/Libraries/ModuleManager/ModuleCatalog.php`: Mendaftarkan 5 controller modular baru dan 3 shims baru.
  - **View / CSS / JS:**
    - `app/Views/keuangan/riwayat-bayar.php` (Fase 2B): Menambahkan konfigurasi eksplisit `columns` DataTables untuk object rows hasil `DataTable::of()->toJson(true)`, rendering aman dengan `escapeHtml()`, dan sinkronisasi `csrfHash = r.token` pada callback DataTables & Select2.
  - **Deprecations:** 3 controller lama (`Tagihan`, `Pembayaran`, `PrintController`) diubah menjadi `@deprecated` Zero-Downtime Shims; legacy methods di `Keuangan.php` dijadwalkan untuk diberi `@deprecated` pada Fase 5 (Opsi A).
- **2026-11-13 [`REFACTOR` — Fase 1] — Migrasi Layer Service & Repository ke Subfolder `Keuangan/` + Subdomain Laporan, Bank & BookingPayment:**
  - **Routes & Public Contracts:**
    - `app/Config/Routes.php`: Mengarahkan rute `/list_bank/index`, `/list_bank`, `/listbank` ke `\App\Controllers\Web\Keuangan\BankController::index`; grup `/api/bank/*` ke `App\Controllers\Api\Keuangan\BankController` (plus endpoint baru `GET /api/bank/meta` dan dukungan dual-mode `?format=raw` pada `list` & `ambilSatu`); `/laporan/cash-in` & `/laporan/hasil-akad` ke `Web\Keuangan\*`; grup `/api/laporan/cash-in/*` & `/api/laporan/hasil-akad/*` ke `Api\Keuangan\*` (plus `GET */meta` dan dual-mode `?format=raw` pada `detail`); serta `/api/tagihan/booking/verifikasi` ke `App\Controllers\Api\Keuangan\BookingPaymentController::verify`.
  - **Controller / Service / Repo / Model:**
    - **7 Modular Controllers Baru:** `Web/Keuangan/BankController` (`index`), `Api/Keuangan/BankController` (`meta`, `list`, `ambil`, `ambilSatu`, `simpan`, `hapus`), `Web/Keuangan/CashInReportController` (`index`), `Api/Keuangan/CashInReportController` (`meta`, `summary`, `detail`), `Web/Keuangan/HasilAkadReportController` (`index`), `Api/Keuangan/HasilAkadReportController` (`meta`, `summary`, `detail`), dan `Api/Keuangan/BookingPaymentController` (`verify`).
    - **14 Modular Services (`app/Services/Keuangan/`):** Memindahkan `KeuanganService`, `PembayaranService`, `PajakService`, `FinanceLedgerService`, `BankKprDisbursementService`, `BankService` (+ `getAllActive()`, `getList()`, `getOne()`), `BookingPaymentService` (+ `findProjectIdByMkdt()`), `BookingFeeMigrationService`, `PencairanAkadService`, `CashOutService`, `CashInReportService`, `HasilAkadReportService`, `PrintService`, dan `DanaJaminanService` ke namespace `App\Services\Keuangan`.
    - **12 Modular Repositories (`app/Repositories/Keuangan/`):** Membuat `BankRepository.php` baru dan memindahkan `KeuanganRepository`, `LogPembayaranRepository`, `PaymentSummaryRepository`, `FinanceLedgerRepository`, `PajakRepository`, `BookingPaymentRepository` (+ `findProjectIdByMkdt()`), `PencairanAkadListRepository`, `CashOutRepository`, `CashInReportRepository`, `HasilAkadReportRepository`, serta `SpptbRepository` ke namespace `App\Repositories\Keuangan`.
    - **32 Zero-Downtime Shims:** Mempertahankan 7 Controller shims, 14 Service shims (`App\Services\*`), dan 11 Repository shims (`App\Repositories\*`) bertanda `@deprecated` di lokasi asal.
    - `app/Libraries/ModuleManager/ModuleCatalog.php`: Mendaftarkan seluruh path modular baru dan 32 shims modul Keuangan (Readiness Score meningkat `60%` -> `80%`).
  - **View / CSS / JS:** Tidak ada perubahan (minimum diff; seluruh UI eksisting dan 9 file JS tetap berfungsi tanpa regresi).
  - **Deprecations:** 32 file kelas shim pada lokasi root `app/Controllers/`, `app/Controllers/Api/`, `app/Controllers/Web/`, `app/Services/`, dan `app/Repositories/` ditandai `@deprecated` dan digantikan oleh namespace `*\Keuangan\*`.
- **2026-11-09 [`BUGFIX`] — Penyempurnaan Asset & Autorisasi Render Modal Detail Kavling:**
  - **Routes & Public Contracts:**
    - `app/Services/FileAccessService.php`: Memperbarui whitelist role kategori `'gambar_kerja'` menjadi `[1, 2, 3, 4, 5, 6, 7, 8, 9, 10]` sehingga role Keuangan (3) dan seluruh peran operasional lainnya dapat memuat denah dan gambar arsitektural kavling tanpa terkena HTTP 403 Forbidden.
  - **Controller / Service / Repo / Model:**
    - Otorisasi akses berkas pada layer `FileAccessService` diperluas untuk kategori `'gambar_kerja'` mencakup role Keuangan.
  - **View / CSS / JS:**
    - `app/Views/laporan/hasil-akad.php`:
      - Menyertakan partial stylesheet `<style><?= view('siteplan/partials/modal_detail_styles') ?></style>` agar styling modal detail kavling seragam dan utuh.
      - Memuat vendor assets: Flatpickr CSS/JS dan Select2 CSS/JS untuk mendukung elemen form dan filter di dalam modal detail kavling.
      - Mengintegrasikan inisialisasi runtime `window.base_url = '<?= base_url() ?>/'` dan `window.loaded = window.loaded || []` dengan pola aman non-redeklarasi untuk mencegah `SyntaxError: Identifier has already been declared`.
  - **Deprecations:** Tidak ada.
- **2026-11-09 [`UI_REPORT` / `FEATURE`] — Refinement V2 Matriks Total Hasil Akad & Perampingan Modal Detail:**
  - **Routes & Public Contracts:**
    - `POST /api/laporan/hasil-akad/summary`: Mengembalikan key `total_hasil_akad` pada bulan dan total tahunan (mengakumulasikan `m.harga_kpr_acc` dari `mkdt`), tetap mempertahankan key `total_akad` dan `total_penjualan` untuk backward-compatibility.
    - `POST /api/laporan/hasil-akad/detail`: Whitelist parameter ordering diperkaya dengan `total_hasil_akad`. Payload baris kategori `akad` menyertakan `total_hasil_akad` (`m.harga_kpr_acc`) sebagai nominal utama.
  - **Controller / Service / Repo / Model:**
    - `app/Repositories/HasilAkadReportRepository.php`:
      - `getMonthlyAkadTotals()` menambahkan akumulasi `SUM(m.harga_kpr_acc)` dialiaskan sebagai `total_hasil_akad`.
      - `compileDetailQuery()` menyertakan kolom `m.harga_kpr_acc AS total_hasil_akad`, `tipe_rumah`, `is_subsidi`, `booking_tgl`, `akad_tgl`, `total_sudah_cair`, dan pencarian DataTables di kolom `tipe_rumah`.
    - `app/Services/HasilAkadReportService.php`:
      - `assignAkadRow()` dan `emptyAmounts()` memetakan `total_hasil_akad` secara konsisten pada summary payload.
      - `normalizeDataTableRequest()` mendaftarkan `total_hasil_akad` ke dalam whitelist kolom pengurutan orderable.
    - `tests/unit/HasilAkadReportServiceTest.php`: Memperbarui dan memverifikasi 6 test cases (38 assertions) lulus 100% untuk struktur summary V2, alias kategori akad/penjualan, dan format respon detail.
  - **View / CSS / JS:**
    - `app/Views/laporan/hasil-akad.php`: Pembaruan version query string asset JS modal dan laporan.
    - `public/assets/js/laporan-hasil-akad.js`:
      - Matriks & Summary: Kolom tabel dan series chart dari "Total Akad" diubah menjadi "Total Hasil Akad" yang membaca data dari `total_hasil_akad`.
      - Modal Detail "Total Hasil Akad" dirampingkan menjadi 6 kolom: Menggabungkan info konsumen, alamat kavling, tipe rumah + badge Subsidi/Komersil ke kolom "Nama Konsumen / Kavling" (rata kiri); Tgl Booking; Tgl Akad; Total Hasil Akad (tebal rata kanan); Total Sudah Cair (nominal hijau tebal + pill badge persentase cair); Aksi (Detail Siteplan & Kelola Modal).
      - Modal Detail "Total Pengajuan" & "Total Cair" dirampingkan menjadi 5 kolom: "Nama Konsumen / Kavling" gabungan rata kiri; Tgl Pengajuan; Status & Rincian (teks rincian baris 1, flexbox badge status di kiri dan tgl cair di kanan pada baris 2); Nominal (tebal rata kanan); Aksi.
    - `public/assets/css/laporan-hasil-akad.css`:
      - Penataan layout sel `.hasil-akad-consumer-cell` menyatu rata kiri.
      - Styling flexbox dua baris `.hasil-akad-rincian-status` dan `.hasil-akad-status-row` yang rapi dan ramping untuk menjaga kerapian vertikal baris tabel.
      - Styling pill badge persentase `.hasil-akad-percent-pill` (hijau/kuning) pada kolom pencairan.
  - **Deprecations:** Tidak ada. Zero-downtime kompatibel dengan seluruh parameter sebelumnya.
- **2026-11-09 [`UI_REPORT` / `FEATURE`] — Redesain Matriks, Modal Detail Dinamis, dan Standarisasi Hasil Akad:**
  - **Routes & Public Contracts:**
    - `POST /api/laporan/hasil-akad/summary`: Menambahkan key `total_akad` berdampingan dengan `total_penjualan` (backward-compatible).
    - `POST /api/laporan/hasil-akad/detail`: Mendukung category `'akad'` di samping `'penjualan'`, `'pengajuan'`, dan `'cair'`. Response detail menyertakan kolom `tipe_rumah`, `is_subsidi`, `booking_tgl`, `akad_tgl`, `harga_jual`, `total_sudah_cair`, `tanggal_pengajuan`, `tanggal_cair`.
  - **Controller / Service / Repo / Model:**
    - `app/Repositories/HasilAkadReportRepository.php`: Menambahkan query join ke tabel `tipe` dan `hargajual`; helper SQL `tipeRumahSql()`, `isSubsidiSql()`, `totalSudahCairSql()`; penanganan category `'akad'`; serta perluasan pencarian multi-kolom di `getDetailRows()`.
    - `app/Services/HasilAkadReportService.php`: Mendaftarkan `'akad'` pada `CATEGORIES`, mapping `total_akad` di `assignAkadRow` dan `emptyAmounts()`, serta menambahkan whitelist sorting/ordering columns baru pada DataTables request.
    - `tests/unit/HasilAkadReportServiceTest.php`: Unit test untuk validasi category baru `'akad'`, backward-compatibility `'penjualan'`, dan format response summary/detail.
  - **View / CSS / JS:**
    - `app/Views/laporan/hasil-akad.php`: Thead dinamis pada modal detail yang menyesuaikan struktur kolom berdasarkan kategori yang dipilih.
    - `public/assets/js/laporan-hasil-akad.js`: Mengeliminasi kolom redundant 'Total acc KPR' dari matriks dan chart; mengganti label 'Total Penjualan' menjadi 'Total Akad'; restrukturisasi modal detail dinamis (7 kolom untuk Total Akad, 6 kolom untuk Pengajuan & Pencairan); menambahkan helper modular `renderKonsumenKavling()`, `renderTipeRumah()`, `renderStatusRincian()`, dan `renderActionButtons()` (tombol aksi Detail Konsumen & Kelola Pencairan).
    - `public/assets/css/laporan-hasil-akad.css`: Penyesuaian layout responsive 3-kolom matriks per tahun, soft-tint badge status subsidi/komersil, rincian tanggal/nominal status, dan button group aksi.
  - **Deprecations:** Tidak ada (Zero-Downtime: parameter `penjualan` tetap didukung sebagai alias).
- **2026-11-04 [`BUGFIX`] — Penambahan Kolom status_tagihan dan Metadata Surat pada invoice_log:**
  - **Routes & Public Contracts:** Tidak berubah (endpoint `/keuangan/simpan_penagihan` dan `/keuangan/update_status_penagihan`).
  - **Controller / Service / Repo / Model:**
    - Pembuatan dan eksekusi migrasi database `app/Database/Migrations/2026-11-04-000001_AddStatusTagihanAndFieldsToInvoiceLog.php`.
    - Skema tabel `invoice_log` diperkaya dengan kolom `status_tagihan` (`VARCHAR(50)`, NOT NULL, DEFAULT `'draft'`), `tanggal_ubah_status` (`DATE`, NULL), `keterangan_status` (`TEXT`, NULL), dan `tanggal_kirim` (`DATETIME`, NULL) beserta index `idx_invoice_log_status_tagihan` (`status_tagihan`).
    - Backfill data legacy `invoice_log` ke status default `'draft'`.
    - Menyelesaikan runtime database error "Unknown column 'status_tagihan' in 'field list'" saat submit draft surat penagihan via `KeuanganService::simpanPenagihan`.
  - **View / CSS / JS:** Tidak berubah.
  - **Deprecations:** Tidak ada.

- **2026-11-29 [`REFACTOR`] — Pemisahan Modul Pajak dari Keuangan:**
  - **Routes & Public Contracts:** Sub-domain pajak (`/keuangan/pajak`, `/api/keuangan/pajak/*`) dipindahkan ke modul mandiri `Pajak` (dengan menyediakan 7 Zero-Downtime Shims dan rute alias kompatibilitas mundur).
  - **Database Tables:** Tabel `pajak`, `pph`, `ppn` dipindahkan kepemilikannya (Owner Tables) ke modul `Pajak`.
  - **Controller / Service / Repo:** Kelas-kelas `Pajak` lama di namespace `Keuangan` kini bertindak sebagai Zero-Downtime Shims, sementara logika bisnis dan data access utama dipusatkan di namespace `Pajak`.

- **2026-11-04** [`SYNC`]
