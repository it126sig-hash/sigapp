<?php

use App\Models\KonsumenModel;
use App\Repositories\Keuangan\CashoutAlokasiRepository;
use App\Repositories\Keuangan\CashOutRepository;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Keuangan\CoaRepository;
use App\Repositories\Keuangan\FinanceLedgerRepository;
use App\Repositories\Mkdt\KonsumenRepository;
use App\Repositories\Produksi\ProduksiRepository;
use App\Repositories\Transaksi\KavlingRepository;
use App\Services\FileAccessService;
use App\Services\FinanceLedgerService as LegacyFinanceLedgerServiceShim;
use App\Services\Keuangan\CashOutService;
use App\Services\Keuangan\FinanceLedgerService;
use App\Services\Keuangan\SumberPembayaran\ProduksiSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use App\Services\Mkdt\KonsumenService as MkdtKonsumenService;
use App\Services\NotifikasiService;
use App\Services\Produksi\ProduksiFileService;
use App\Services\Produksi\ProduksiService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class CashoutMultiKavlingAndUmumTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private CashOutRepository $cashoutRepo;
    private CashoutAlokasiRepository $alokasiRepo;
    private CashoutSourceRepository $sourceRepo;
    private CoaRepository $coaRepo;
    private FinanceLedgerRepository $ledgerRepo;
    private FinanceLedgerService $ledgerService;
    private SumberPembayaranService $sumberService;
    private CashOutService $cashoutService;
    private ProduksiService $produksiService;

    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('site_url')) {
            helper('url');
        }

        $this->testDb = Database::connect([
            'DBDriver'    => 'SQLite3',
            'database'    => ':memory:',
            'DBPrefix'    => '',
            'DBDebug'     => true,
            'foreignKeys' => false,
        ], false);

        $this->createSchema();
        $this->seedBaselineData();

        $this->cashoutRepo   = new CashOutRepository($this->testDb);
        $this->alokasiRepo   = new CashoutAlokasiRepository($this->testDb);
        $this->sourceRepo    = new CashoutSourceRepository($this->testDb);
        $this->coaRepo       = new CoaRepository($this->testDb);
        $this->ledgerRepo    = new FinanceLedgerRepository($this->testDb);
        $this->ledgerService = new FinanceLedgerService($this->testDb);
        $this->sumberService = new SumberPembayaranService(
            [new ProduksiSourceAdapter($this->testDb)],
            $this->sourceRepo,
            null,
            $this->testDb
        );

        $this->cashoutService = new CashOutService(
            $this->cashoutRepo,
            null,
            $this->testDb,
            null,
            $this->alokasiRepo,
            $this->sourceRepo,
            $this->coaRepo,
            $this->ledgerService,
            $this->sumberService
        );

        $testProduksiRepo = new class($this->testDb) extends ProduksiRepository {
            public function __construct(BaseConnection $db)
            {
                $this->db = $db;
            }
        };

        $mockFileService = $this->createMock(ProduksiFileService::class);
        $mockNotif       = $this->createMock(NotifikasiService::class);
        $mockFileAccess  = $this->createMock(FileAccessService::class);
        $mockKonsumen    = $this->createMock(\App\Services\KonsumenService::class);

        $this->produksiService = new ProduksiService(
            $testProduksiRepo,
            $mockFileService,
            $mockNotif,
            $mockFileAccess,
            new LegacyFinanceLedgerServiceShim($this->testDb),
            $mockKonsumen,
            $this->sourceRepo,
            $this->testDb
        );
    }

    protected function tearDown(): void
    {
        $this->testDb->close();
        parent::tearDown();
    }

    public function testDirectSingleKavlingCreatesOneAllocationAndOneLedgerWithProyek(): void
    {
        $result = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'id_coa_kas'      => 102,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => '500,000',
            'penerima'        => 'PLN Cabang Bekasi',
            'keterangan'      => 'Pembayaran KWH Kavling 1',
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
        ], null, 9);

        $this->assertTrue($result['success']);
        $this->assertSame(201, $result['status_code']);
        $data = $result['data'];

        $this->assertSame('CO/2026/11/0001', $data['no_voucher']);
        $this->assertSame(10, $data['id_proyek']);
        $this->assertSame(101, $data['id_kavling']);
        $this->assertSame(500000.0, $data['total']);
        $this->assertSame('6101', $data['coa_no_akun']);
        $this->assertSame('Biaya Listrik PLN', $data['coa_nama_akun']);
        $this->assertSame('kavling', $data['target_type']);
        $this->assertSame('direct', $data['allocation_type']);
        $this->assertCount(1, $data['allocations']);
        $this->assertSame(101, $data['allocations'][0]['id_kavling']);
        $this->assertSame(500000.0, $data['allocations'][0]['nominal']);

        $ledgerRows = $this->testDb->table('finance_ledger')->get()->getResultArray();
        $this->assertCount(1, $ledgerRows);
        $this->assertSame('expense', $ledgerRows[0]['direction']);
        $this->assertSame(FinanceLedgerService::SOURCE_CASHOUT_ALOKASI, $ledgerRows[0]['source_type']);
        $this->assertSame((int) $data['allocations'][0]['id'], (int) $ledgerRows[0]['source_id']);
        $this->assertSame((int) $data['id'], (int) $ledgerRows[0]['source_detail_id']);
        $this->assertSame(10, (int) $ledgerRows[0]['id_proyek']);
        $this->assertSame(101, (int) $ledgerRows[0]['id_kavling']);
        $this->assertNull($ledgerRows[0]['id_mkdt']);
        $this->assertSame(500000.0, (float) $ledgerRows[0]['nominal']);
        $this->assertSame('active', $ledgerRows[0]['status']);

        $riwayat = $this->cashoutRepo->getRiwayatBayarCashOutByIDKavling(101);
        $this->assertCount(1, $riwayat);
        $this->assertSame(500000.0, (float) $riwayat[0]->nominal);
        $this->assertSame('direct', $riwayat[0]->allocation_type);
        $this->assertSame('CO/2026/11/0001', $riwayat[0]->no_voucher);
        $this->assertSame('Listrik / PLN', $riwayat[0]->item);
    }

    public function testMultiKavlingAutoEqualSplitsFloorAndRemainderToLastRow(): void
    {
        $result = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 102, 103],
            'keterangan'      => 'Bagi rata 3 kavling',
        ], null, 9);

        $this->assertTrue($result['success']);
        $data = $result['data'];
        $this->assertNull($data['id_kavling']);
        $this->assertSame('auto_equal', $data['allocation_type']);
        $this->assertSame(3, $data['kavling_count']);

        $allocs = $data['allocations'];
        $this->assertCount(3, $allocs);
        $this->assertSame(33333.33, $allocs[0]['nominal']);
        $this->assertSame(33333.33, $allocs[1]['nominal']);
        $this->assertSame(33333.34, $allocs[2]['nominal']);
        $this->assertSame(100000.0, round(array_sum(array_column($allocs, 'nominal')), 2));

        $ledgerRows = $this->testDb->table('finance_ledger')->orderBy('id', 'ASC')->get()->getResultArray();
        $this->assertCount(3, $ledgerRows);
        $this->assertSame(33333.33, (float) $ledgerRows[0]['nominal']);
        $this->assertSame(33333.33, (float) $ledgerRows[1]['nominal']);
        $this->assertSame(33333.34, (float) $ledgerRows[2]['nominal']);

        // Pastikan riwayat per kavling menampilkan porsi alokasi masing-masing
        $riwayat101 = $this->cashoutRepo->getRiwayatBayarCashOutByIDKavling(101);
        $riwayat103 = $this->cashoutRepo->getRiwayatBayarCashOutByIDKavling(103);
        $this->assertCount(1, $riwayat101);
        $this->assertSame(33333.33, (float) $riwayat101[0]->nominal);
        $this->assertCount(1, $riwayat103);
        $this->assertSame(33333.34, (float) $riwayat103[0]->nominal);
    }

    public function testMultiKavlingManualValidAndMismatchRejected(): void
    {
        $bad = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'kavling',
            'allocation_mode' => 'manual',
            'allocations'     => [
                ['id_kavling' => 101, 'nominal' => 50000],
                ['id_kavling' => 102, 'nominal' => 30000],
                ['id_kavling' => 103, 'nominal' => 15000],
            ],
        ], null, 9);

        $this->assertFalse($bad['success']);
        $this->assertSame(422, $bad['status_code']);
        $this->assertStringContainsString('selisih', strtolower($bad['messages']));
        $this->assertSame(0, $this->testDb->table('cashout')->countAllResults());
        $this->assertSame(0, $this->testDb->table('cashout_alokasi')->countAllResults());
        $this->assertSame(0, $this->testDb->table('finance_ledger')->countAllResults());

        $good = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'kavling',
            'allocation_mode' => 'manual',
            'allocations'     => json_encode([
                ['id_kavling' => 101, 'nominal' => '50,000'],
                ['id_kavling' => 102, 'nominal' => '30,000'],
                ['id_kavling' => 103, 'nominal' => '20,000'],
            ]),
        ], null, 9);

        $this->assertTrue($good['success']);
        $this->assertSame('manual', $good['data']['allocation_type']);
        $this->assertSame(50000.0, $good['data']['allocations'][0]['nominal']);
        $this->assertSame(30000.0, $good['data']['allocations'][1]['nominal']);
        $this->assertSame(20000.0, $good['data']['allocations'][2]['nominal']);
        $this->assertSame(3, $this->testDb->table('finance_ledger')->countAllResults());
    }

    public function testCashoutUmumWithoutKavlingAndWithoutKonsumenCheck(): void
    {
        $result = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 250000,
            'target_type'     => 'umum',
            'penerima'        => 'PDAM Proyek',
            'keterangan'      => 'Biaya umum kantor pemasaran',
        ], null, 9);

        $this->assertTrue($result['success']);
        $data = $result['data'];

        $this->assertNull($data['id_kavling']);
        $this->assertSame('umum', $data['target_type']);
        $this->assertSame('umum', $data['allocation_type']);
        $this->assertSame(0, $data['kavling_count']);
        $this->assertCount(1, $data['allocations']);
        $this->assertNull($data['allocations'][0]['id_kavling']);
        $this->assertSame('umum', $data['allocations'][0]['target_type']);
        $this->assertSame(250000.0, $data['allocations'][0]['nominal']);

        $ledger = $this->testDb->table('finance_ledger')->get()->getRowArray();
        $this->assertNotNull($ledger);
        $this->assertNull($ledger['id_kavling']);
        $this->assertSame(10, (int) $ledger['id_proyek']);
        $this->assertSame(250000.0, (float) $ledger['nominal']);

        $this->assertSame(250000.0, $this->ledgerService->getTotalExpense(['id_proyek' => 10]));
    }

    public function testValidationRejectsMixedTargetsCrossProjectInvalidCoaAndNonExistentKavling(): void
    {
        // 1. Campuran umum + kavling
        $mixed1 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'umum',
            'kavling_ids'     => [101],
        ]);
        $this->assertFalse($mixed1['success']);
        $this->assertSame(422, $mixed1['status_code']);

        // 2. Campuran dalam allocations array
        $mixed2 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'kavling',
            'allocation_mode' => 'manual',
            'allocations'     => [
                ['target_type' => 'kavling', 'id_kavling' => 101, 'nominal' => 50000],
                ['target_type' => 'umum', 'id_kavling' => null, 'nominal' => 50000],
            ],
        ]);
        $this->assertFalse($mixed2['success']);
        $this->assertSame(422, $mixed2['status_code']);

        // 3. Kavling beda proyek (201 ada di proyek 20)
        $crossProject = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101, 201],
        ]);
        $this->assertFalse($crossProject['success']);
        $this->assertSame(422, $crossProject['status_code']);

        // 4. COA header ditolak (100 = header)
        $headerCoa = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 100,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'umum',
        ]);
        $this->assertFalse($headerCoa['success']);
        $this->assertSame(422, $headerCoa['status_code']);

        // 5. COA nonaktif ditolak (103 = nonaktif)
        $inactiveCoa = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 103,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'umum',
        ]);
        $this->assertFalse($inactiveCoa['success']);
        $this->assertSame(422, $inactiveCoa['status_code']);

        // 6. COA beda proyek ditolak (201 = milik proyek 20)
        $otherProjectCoa = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 201,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'umum',
        ]);
        $this->assertFalse($otherProjectCoa['success']);
        $this->assertSame(422, $otherProjectCoa['status_code']);

        // 7. Kavling tidak ditemukan ditolak (9999 tidak eksis)
        $missingKavling = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [9999],
        ]);
        $this->assertFalse($missingKavling['success']);
        $this->assertSame(422, $missingKavling['status_code']);

        // 8. Duplikat kavling_ids ditolak
        $dupKavling = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101, 101],
        ]);
        $this->assertFalse($dupKavling['success']);
        $this->assertSame(422, $dupKavling['status_code']);

        // 9. COA kas header / nonaktif / beda proyek ditolak
        $badCoaKas = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'id_coa_kas'      => 100,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 100000,
            'target_type'     => 'umum',
        ]);
        $this->assertFalse($badCoaKas['success']);
        $this->assertSame(422, $badCoaKas['status_code']);

        // Pastikan tidak ada data kotor tersimpan
        $this->assertSame(0, $this->testDb->table('cashout')->countAllResults());
        $this->assertSame(0, $this->testDb->table('cashout_alokasi')->countAllResults());
        $this->assertSame(0, $this->testDb->table('finance_ledger')->countAllResults());
    }

    public function testKavlingWithoutKonsumenAllowedInV2DirectMultiAndLegacySaveCashOut(): void
    {
        // 1. saveCashOutV2 direct: 1 kavling tanpa konsumen (kavling 104)
        $direct = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 300000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [104],
            'keterangan'      => 'Biaya bangun kavling stok belum terjual',
        ], null, 9);

        $this->assertTrue($direct['success']);
        $this->assertSame(201, $direct['status_code']);
        $directData = $direct['data'];
        $this->assertSame(104, $directData['id_kavling']);
        $this->assertSame('kavling', $directData['target_type']);
        $this->assertSame('direct', $directData['allocation_type']);
        $this->assertCount(1, $directData['allocations']);
        $this->assertSame(104, $directData['allocations'][0]['id_kavling']);
        $this->assertSame(300000.0, $directData['allocations'][0]['nominal']);

        $directAllocId = (int) $directData['allocations'][0]['id'];
        $directLedger  = $this->testDb->table('finance_ledger')
            ->where('source_type', FinanceLedgerService::SOURCE_CASHOUT_ALOKASI)
            ->where('source_id', $directAllocId)
            ->get()
            ->getRowArray();
        $this->assertNotNull($directLedger);
        $this->assertSame(10, (int) $directLedger['id_proyek']);
        $this->assertSame(104, (int) $directLedger['id_kavling']);
        $this->assertNull($directLedger['id_mkdt']);
        $this->assertSame(300000.0, (float) $directLedger['nominal']);
        $this->assertSame('active', $directLedger['status']);

        // 2. saveCashOutV2 auto_equal multi-kavling: campuran kavling berkonsumen (101) + tanpa konsumen (104)
        $multi = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 300000,
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 104],
            'keterangan'      => 'Bagi rata kavling berkonsumen dan tanpa konsumen',
        ], null, 9);

        $this->assertTrue($multi['success']);
        $this->assertSame(201, $multi['status_code']);
        $multiData = $multi['data'];
        $this->assertNull($multiData['id_kavling']);
        $this->assertSame('auto_equal', $multiData['allocation_type']);
        $this->assertSame(2, $multiData['kavling_count']);
        $this->assertCount(2, $multiData['allocations']);
        $this->assertSame(101, $multiData['allocations'][0]['id_kavling']);
        $this->assertSame(150000.0, $multiData['allocations'][0]['nominal']);
        $this->assertSame(104, $multiData['allocations'][1]['id_kavling']);
        $this->assertSame(150000.0, $multiData['allocations'][1]['nominal']);

        $multiAllocIds = array_map(static fn (array $row): int => (int) $row['id'], $multiData['allocations']);
        $multiLedgers  = $this->testDb->table('finance_ledger')
            ->where('source_type', FinanceLedgerService::SOURCE_CASHOUT_ALOKASI)
            ->whereIn('source_id', $multiAllocIds)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $this->assertCount(2, $multiLedgers);
        $this->assertSame(101, (int) $multiLedgers[0]['id_kavling']);
        $this->assertSame(150000.0, (float) $multiLedgers[0]['nominal']);
        $this->assertSame(104, (int) $multiLedgers[1]['id_kavling']);
        $this->assertSame(150000.0, (float) $multiLedgers[1]['nominal']);

        // 3. Legacy saveCashOut() dengan kavling tanpa konsumen (104) berhasil
        $legacyNoKonsumen = $this->cashoutService->saveCashOut([
            'id_kavling'          => 104,
            'co-untuk_pembayaran' => 1,
            'co-tanggal_bayar'    => '2026-11-26',
            'co-nominal'          => '125,000',
            'co-keterangan'       => 'Legacy modal kavling tanpa konsumen',
        ], 9);

        $this->assertTrue($legacyNoKonsumen['success']);
        $legacyId = (int) $legacyNoKonsumen['id_cashout'];
        $this->assertGreaterThan(0, $legacyId);

        $legacyAllocs = $this->alokasiRepo->getByCashoutId($legacyId);
        $this->assertCount(1, $legacyAllocs);
        $this->assertSame(104, (int) $legacyAllocs[0]['id_kavling']);
        $this->assertSame(125000.0, (float) $legacyAllocs[0]['nominal']);

        $legacyLedger = $this->testDb->table('finance_ledger')
            ->where('source_type', FinanceLedgerService::SOURCE_CASHOUT_ALOKASI)
            ->where('source_id', (int) $legacyAllocs[0]['id'])
            ->get()
            ->getRowArray();
        $this->assertNotNull($legacyLedger);
        $this->assertSame(10, (int) $legacyLedger['id_proyek']);
        $this->assertSame(104, (int) $legacyLedger['id_kavling']);
        $this->assertSame(125000.0, (float) $legacyLedger['nominal']);

        // 4. Legacy saveCashOut() dengan kavling ID tidak eksis (9999) tetap ditolak 422
        $legacyMissing = $this->cashoutService->saveCashOut([
            'id_kavling'          => 9999,
            'co-untuk_pembayaran' => 1,
            'co-tanggal_bayar'    => '2026-11-26',
            'co-nominal'          => '125,000',
            'co-keterangan'       => 'Kavling tidak ada',
        ], 9);

        $this->assertFalse($legacyMissing['success']);
        $this->assertSame(422, $legacyMissing['status_code']);
        $this->assertSame('Kavling tidak ditemukan', $legacyMissing['messages']);
    }

    public function testProduksiStopAutoLedgerSourceLinkingOverCoverProtectionAndVoidRevertsCoverage(): void
    {
        // 1. Produksi input bayar_produksi -> 0 baris finance_ledger!
        $prodSave = $this->produksiService->saveBayarProduksi(101, 1, '1,000,000', '2026-11-20', 'KWH Tahap 1', 7);
        $this->assertTrue($prodSave['success']);
        $idBayarProduksi = (int) $prodSave['id'];
        $this->assertGreaterThan(0, $idBayarProduksi);
        $this->assertSame(0, $this->testDb->table('finance_ledger')->countAllResults());

        // 2. Tautkan cashout parsial 400.000 ke bayar_produksi
        $co1 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-22',
            'total'           => 400000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'sources'         => [
                ['source_type' => 'bayar_produksi', 'source_id' => $idBayarProduksi, 'nominal_covered' => 400000],
            ],
        ], null, 9);
        $this->assertTrue($co1['success']);
        $idCo1 = (int) $co1['data']['id'];

        $srcAfterCo1 = $this->sumberService->getSourceDetail('bayar_produksi', $idBayarProduksi);
        $this->assertSame('sebagian', $srcAfterCo1['status_cashout']);
        $this->assertSame(400000.0, $srcAfterCo1['nominal_covered']);
        $this->assertSame(600000.0, $srcAfterCo1['nominal_sisa']);

        // 3. Tolak over-cover (sisa 600.000, coba 650.000)
        $overCover = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-23',
            'total'           => 650000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'sources'         => [
                ['source_type' => 'bayar_produksi', 'source_id' => $idBayarProduksi, 'nominal_covered' => 650000],
            ],
        ], null, 9);
        $this->assertFalse($overCover['success']);
        $this->assertSame(422, $overCover['status_code']);

        // 3b. Tolak duplikat (source_type, source_id) & total covered melebihi total cashout
        $dupSource = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-23',
            'total'           => 500000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'sources'         => [
                ['source_type' => 'bayar_produksi', 'source_id' => $idBayarProduksi, 'nominal_covered' => 200000],
                ['source_type' => 'bayar_produksi', 'source_id' => $idBayarProduksi, 'nominal_covered' => 100000],
            ],
        ], null, 9);
        $this->assertFalse($dupSource['success']);
        $this->assertSame(422, $dupSource['status_code']);

        $exceedTotal = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-23',
            'total'           => 300000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'sources'         => [
                ['source_type' => 'bayar_produksi', 'source_id' => $idBayarProduksi, 'nominal_covered' => 400000],
            ],
        ], null, 9);
        $this->assertFalse($exceedTotal['success']);
        $this->assertSame(422, $exceedTotal['status_code']);

        // 4. Tautkan sisa 600.000 hingga sudah_dicashout
        $co2 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-24',
            'total'           => 600000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'sources'         => [
                ['source_type' => 'bayar_produksi', 'source_id' => $idBayarProduksi, 'nominal_covered' => 600000],
            ],
        ], null, 9);
        $this->assertTrue($co2['success']);
        $idCo2 = (int) $co2['data']['id'];

        $srcFull = $this->sumberService->getSourceDetail('bayar_produksi', $idBayarProduksi);
        $this->assertSame('sudah_dicashout', $srcFull['status_cashout']);
        $this->assertSame(0.0, $srcFull['nominal_sisa']);
        $this->assertSame(1000000.0, $this->ledgerService->getTotalExpense(['id_proyek' => 10]));

        // 5. ProduksiService::deleteBayarProduksi() ditolak saat tertaut cashout aktif
        $delBlocked = $this->produksiService->deleteBayarProduksi($idBayarProduksi, 7);
        $this->assertFalse($delBlocked['success']);
        $this->assertStringContainsString('Void Cashout', $delBlocked['messages']);
        $this->assertSame(1, $this->testDb->table('bayar_produksi')->where('id', $idBayarProduksi)->countAllResults());

        // 6. Void kedua cashout -> seluruh ledger void, status coverage kembali ke belum_dicashout, deleteBayarProduksi diizinkan
        $void1 = $this->cashoutService->voidCashOut($idCo1, 'Salah nominal termin', 9);
        $this->assertTrue($void1['success']);
        $this->assertSame('void', $void1['data']['status']);
        $this->assertSame(600000.0, $this->ledgerService->getTotalExpense(['id_proyek' => 10]));

        $srcPartialAfterVoid1 = $this->sumberService->getSourceDetail('bayar_produksi', $idBayarProduksi);
        $this->assertSame('sebagian', $srcPartialAfterVoid1['status_cashout']);
        $this->assertSame(600000.0, $srcPartialAfterVoid1['nominal_covered']);

        $void2 = $this->cashoutService->voidCashOut($idCo2, 'Batalkan sisa', 9);
        $this->assertTrue($void2['success']);
        $this->assertSame(0.0, $this->ledgerService->getTotalExpense(['id_proyek' => 10]));

        $activeLedgers = $this->testDb->table('finance_ledger')->where('is_deleted', 0)->countAllResults();
        $this->assertSame(0, $activeLedgers);

        $srcReset = $this->sumberService->getSourceDetail('bayar_produksi', $idBayarProduksi);
        $this->assertSame('belum_dicashout', $srcReset['status_cashout']);
        $this->assertSame(0.0, $srcReset['nominal_covered']);
        $this->assertSame(1000000.0, $srcReset['nominal_sisa']);

        // 7. Sekarang hapus bayar_produksi diizinkan
        $delAllowed = $this->produksiService->deleteBayarProduksi($idBayarProduksi, 7);
        $this->assertTrue($delAllowed['success']);
        $this->assertSame(0, $this->testDb->table('bayar_produksi')->where('id', $idBayarProduksi)->countAllResults());
    }

    public function testLegacySaveCashOutAndListFiltersAndKavlingOptionsAndLampiranUrl(): void
    {
        // Legacy modal saveCashOut (memanfaatkan coa_item_default untuk item 1 di proyek 10)
        $legacySave = $this->cashoutService->saveCashOut([
            'id_kavling'          => 101,
            'co-untuk_pembayaran' => 1,
            'co-tanggal_bayar'    => '2026-11-25',
            'co-nominal'          => '150,000',
            'co-keterangan'       => 'Legacy modal input',
        ], 9);
        $this->assertTrue($legacySave['success']);
        $idLegacy = (int) $legacySave['id_cashout'];
        $this->assertSame('CO/2026/11/0001', $legacySave['no_voucher']);

        // Simulasikan lampiran_path pada row tersebut dan cek signed URL di getDetailV2
        $this->testDb->table('cashout')->where('id', $idLegacy)->update([
            'lampiran_path' => 'uploads/cashout/20261125/bukti.pdf',
            'lampiran_name' => 'bukti.pdf',
        ]);

        $detail = $this->cashoutService->getDetailV2($idLegacy, 9);
        $this->assertNotNull($detail);
        $this->assertSame(101, $detail['id_coa']);
        $this->assertStringContainsString('files/cashout_lampiran/' . $idLegacy, (string) $detail['lampiran_access_url']);
        $this->assertStringContainsString('sig=', (string) $detail['lampiran_access_url']);

        // Cek FileAccessService untuk source key cashout_lampiran (role 1,2,3,9 diizinkan, role 7 ditolak)
        $this->testDb->query('CREATE TABLE auth_groups_users (group_id INTEGER, user_id INTEGER)');
        $this->testDb->table('auth_groups_users')->insertBatch([
            ['group_id' => 3, 'user_id' => 9],
            ['group_id' => 7, 'user_id' => 7],
        ]);
        $fileAccess = new FileAccessService($this->testDb);
        $this->assertTrue($fileAccess->canAccessForUser(9, [1, 2, 3, 9]));
        $refMethod = new \ReflectionMethod(FileAccessService::class, 'resolveMetadata');
        $refMethod->setAccessible(true);
        $meta = $refMethod->invoke($fileAccess, 'cashout_lampiran', $idLegacy, false, 9);
        $this->assertSame('uploads/cashout/20261125/bukti.pdf', $meta['logical_path']);
        $this->assertSame('bukti.pdf', $meta['file_name']);
        $this->assertSame([1, 2, 3, 9], $meta['roles']);
        $this->assertTrue($fileAccess->canAccessForUser(9, $meta['roles']));
        $this->assertFalse($fileAccess->canAccessForUser(7, $meta['roles']));

        // Tambah cashout umum di bulan sama -> sequence nomor voucher berlanjut ke 0002
        $umum = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 200000,
            'target_type'     => 'umum',
            'penerima'        => 'Toko Bangunan',
        ], null, 9);
        $this->assertTrue($umum['success']);
        $this->assertSame('CO/2026/11/0002', $umum['data']['no_voucher']);

        // Filter list: target_type = umum vs kavling
        $listUmum = $this->cashoutService->getListV2(['id_proyek' => 10, 'target_type' => 'umum'], 9);
        $this->assertSame(1, $listUmum['summary']['total_count']);
        $this->assertSame(200000.0, $listUmum['summary']['total_nominal']);

        $listKav = $this->cashoutService->getListV2(['id_proyek' => 10, 'target_type' => 'kavling'], 9);
        $this->assertSame(1, $listKav['summary']['total_count']);
        $this->assertSame(150000.0, $listKav['summary']['total_nominal']);

        // Legacy deleteCashOut -> void + ledger void
        $delLegacy = $this->cashoutService->deleteCashOut($idLegacy, 9);
        $this->assertTrue($delLegacy['success']);

        $listVoid = $this->cashoutService->getListV2(['id_proyek' => 10, 'status' => 'void'], 9);
        $this->assertSame(1, $listVoid['summary']['void_count']);
        $this->assertSame(150000.0, $listVoid['summary']['total_nominal_void']);

        // Cek kavling options (proyek 10 punya 4 kavling: 101,102,103 has_konsumen=true; 104 has_konsumen=false)
        $options = $this->cashoutService->getKavlingOptions(10);
        $this->assertCount(4, $options['kavlings']);
        $byId = [];
        foreach ($options['kavlings'] as $opt) {
            $byId[$opt['id_kavling']] = $opt;
        }
        $this->assertTrue($byId[101]['has_konsumen']);
        $this->assertFalse($byId[104]['has_konsumen']);
    }

    public function testListV2FiltersByClusterAndJalan(): void
    {
        // Tambah Cluster 3 & Jalan 3 pada Proyek 10 beserta kavling 105
        $this->testDb->table('cluster')->insert([
            'id_cluster'   => 3,
            'id_proyek'    => 10,
            'nama_cluster' => 'Cluster 3',
            'is_active'    => 1,
            'deleted_at'   => null,
        ]);
        $this->testDb->table('jalan')->insert([
            'id_jalan'   => 3,
            'id_cluster' => 3,
            'nama_jalan' => 'Blok C',
            'deleted_at' => null,
        ]);
        $this->testDb->table('kavling')->insert([
            'id_kavling' => 105,
            'id_mkdt'    => 1,
            'id_jalan'   => 3,
            'no_kavling' => '5',
        ]);

        // 1. Direct kavling 101 (Cluster 1, Jalan 1)
        $co1 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-20',
            'total'           => 200000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
        ], null, 9);
        $this->assertTrue($co1['success']);

        // 2. Direct kavling 105 (Cluster 3, Jalan 3)
        $co2 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-21',
            'total'           => 300000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [105],
        ], null, 9);
        $this->assertTrue($co2['success']);

        // 3. Multi-kavling 101 (C1/J1) & 105 (C3/J3)
        $co3 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-22',
            'total'           => 400000,
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 105],
        ], null, 9);
        $this->assertTrue($co3['success']);

        // 4. Biaya Umum proyek -> harus tidak muncul saat filter cluster/jalan aktif
        $co4 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-23',
            'total'           => 150000,
            'target_type'     => 'umum',
        ], null, 9);
        $this->assertTrue($co4['success']);

        $byC1 = $this->cashoutService->getListV2(['id_proyek' => 10, 'id_cluster' => 1], 9);
        $c1Ids = array_column($byC1['rows'], 'id');
        sort($c1Ids);
        $this->assertSame([(int) $co1['data']['id'], (int) $co3['data']['id']], $c1Ids);

        $byJ3 = $this->cashoutService->getListV2(['id_proyek' => 10, 'id_jalan' => 3], 9);
        $j3Ids = array_column($byJ3['rows'], 'id');
        sort($j3Ids);
        $this->assertSame([(int) $co2['data']['id'], (int) $co3['data']['id']], $j3Ids);

        $umumWithCluster = $this->cashoutService->getListV2([
            'id_proyek'   => 10,
            'target_type' => 'umum',
            'id_cluster'  => 1,
        ], 9);
        $this->assertSame(0, $umumWithCluster['summary']['total_count']);
    }

    public function testGetByIDKavlingWithoutKonsumenAndKonsumenServiceNullGuard(): void
    {
        $testKavlingRepo = new class($this->testDb) extends KavlingRepository {
            public function __construct(BaseConnection $db)
            {
                $this->db = $db;
            }

            public function getKavlingById(int $idKavling): ?object
            {
                $row = $this->db->table('kavling')
                    ->select('kavling.id_kavling, kavling.id_mkdt, kavling.no_kavling, jalan.nama_jalan')
                    ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
                    ->join('cluster', 'cluster.id_cluster = jalan.id_cluster')
                    ->join('proyek', 'proyek.id_proyek = cluster.id_proyek')
                    ->where('kavling.id_kavling', $idKavling)
                    ->get()
                    ->getRow();

                return $row ?: null;
            }
        };

        $konsumenService = new MkdtKonsumenService(
            new KonsumenModel($this->testDb),
            new KonsumenRepository($this->testDb),
            $testKavlingRepo
        );

        // 1. Pengujian langsung guard KonsumenService::getKonsumenTransaksi() dan getByIDKavling() tanpa TypeError
        $this->assertNull($konsumenService->getKonsumenTransaksi(null));
        $this->assertNull($konsumenService->getKonsumenTransaksi(0));
        $this->assertNull($konsumenService->getKonsumenTransaksi(''));
        $this->assertNull($konsumenService->getByIDKavling(null));
        $this->assertNull($konsumenService->getByIDKavling(104));

        // 2. Pengujian CashOutService::getByIDKavling(104) untuk kavling tanpa konsumen (id_mkdt = null)
        $cashoutService = new CashOutService(
            $this->cashoutRepo,
            $konsumenService,
            $this->testDb,
            null,
            $this->alokasiRepo,
            $this->sourceRepo,
            $this->coaRepo,
            $this->ledgerService,
            $this->sumberService
        );

        $beforeSave = $cashoutService->getByIDKavling(104);
        $this->assertTrue($beforeSave['success']);
        $this->assertNull($beforeSave['konsumen']);
        $this->assertSame([], $beforeSave['biaya_mkdt']);
        $this->assertSame([], $beforeSave['riwayat_bayar']);

        // 3. Simpan cashout di kavling tanpa konsumen -> getByIDKavling(104) tetap mengembalikan riwayat tanpa TypeError
        $saved = $cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 225000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [104],
            'keterangan'      => 'Cashout kavling tanpa konsumen',
        ], null, 9);
        $this->assertTrue($saved['success']);

        $afterSave = $cashoutService->getByIDKavling(104);
        $this->assertTrue($afterSave['success']);
        $this->assertNull($afterSave['konsumen']);
        $this->assertSame([], $afterSave['biaya_mkdt']);
        $this->assertCount(1, $afterSave['riwayat_bayar']);
        $this->assertSame(225000.0, (float) $afterSave['riwayat_bayar'][0]->nominal);
    }

    public function testFilterTanpaCoaAndLegacyNullProyekKavlingVisibility(): void
    {
        // 1. Transaksi baru dengan COA lengkap pada Proyek 10
        $withCoa = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 300000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'keterangan'      => 'Sudah punya COA',
        ], null, 9);
        $this->assertTrue($withCoa['success']);

        // 2. Transaksi lama tanpa id_proyek & tanpa id_coa, namun punya id_kavling (Proyek 10)
        $this->testDb->table('cashout')->insert([
            'id_kavling'      => 102,
            'id_item_cashout' => 1,
            'nominal'         => 175000,
            'total'           => 175000,
            'tanggal_bayar'   => '2026-11-25',
            'keterangan'      => 'Transaksi lama kavling tanpa proyek dan COA',
            'no_voucher'      => 'CO/2026/11/9001',
            'id_proyek'       => null,
            'id_coa'          => null,
            'coa_no_akun'     => null,
            'coa_nama_akun'   => null,
            'status'          => 'paid',
            'is_deleted'      => 0,
            'add_by'          => 9,
            'created_at'      => '2026-11-25 10:00:00',
        ]);
        $legacyKavlingId = (int) $this->testDb->insertID();

        // 3. Transaksi lama proyek 20 tanpa COA -> tidak boleh muncul di filter Proyek 10
        $this->testDb->table('cashout')->insert([
            'id_kavling'      => 201,
            'id_item_cashout' => 1,
            'nominal'         => 99000,
            'total'           => 99000,
            'tanggal_bayar'   => '2026-11-25',
            'keterangan'      => 'Transaksi lama proyek Beta',
            'no_voucher'      => 'CO/2026/11/9002',
            'id_proyek'       => null,
            'id_coa'          => null,
            'status'          => 'paid',
            'is_deleted'      => 0,
            'add_by'          => 9,
            'created_at'      => '2026-11-25 10:00:00',
        ]);

        // 4. Transaksi dengan id_coa terisi namun snapshot nama/no kosong -> fallback ke master coa
        $this->testDb->table('cashout')->insert([
            'id_kavling'      => 103,
            'id_item_cashout' => 1,
            'nominal'         => 125000,
            'total'           => 125000,
            'tanggal_bayar'   => '2026-11-24',
            'keterangan'      => 'COA tanpa snapshot',
            'no_voucher'      => 'CO/2026/11/9003',
            'id_proyek'       => 10,
            'id_coa'          => 101,
            'coa_no_akun'     => null,
            'coa_nama_akun'   => null,
            'status'          => 'paid',
            'is_deleted'      => 0,
            'add_by'          => 9,
            'created_at'      => '2026-11-24 10:00:00',
        ]);
        $snapshotMissingId = (int) $this->testDb->insertID();

        // Filter Proyek 10 tanpa filter COA: transaksi lama kavling 102 harus ikut tampil dengan has_coa=false
        $allProyek10 = $this->cashoutService->getListV2(['id_proyek' => 10], 9);
        $this->assertCount(3, $allProyek10['rows']);

        $byId = [];
        foreach ($allProyek10['rows'] as $row) {
            $byId[(int) $row['id']] = $row;
        }
        $this->assertTrue($byId[(int) $withCoa['data']['id']]['has_coa']);
        $this->assertFalse($byId[$legacyKavlingId]['has_coa']);
        $this->assertSame(10, $byId[$legacyKavlingId]['id_proyek']);
        $this->assertSame('Proyek Alpha', $byId[$legacyKavlingId]['nama_proyek']);
        $this->assertNull($byId[$legacyKavlingId]['coa_no_akun']);

        // Fallback master COA saat snapshot kosong
        $this->assertTrue($byId[$snapshotMissingId]['has_coa']);
        $this->assertSame('6101', $byId[$snapshotMissingId]['coa_no_akun']);
        $this->assertSame('Biaya Listrik PLN', $byId[$snapshotMissingId]['coa_nama_akun']);

        // Filter id_coa = 'none', '0', 'tanpa_coa'
        foreach (['none', '0', 'tanpa_coa'] as $filterVal) {
            $tanpaCoa = $this->cashoutService->getListV2([
                'id_proyek' => 10,
                'id_coa'    => $filterVal,
            ], 9);
            $this->assertCount(1, $tanpaCoa['rows']);
            $this->assertSame($legacyKavlingId, $tanpaCoa['rows'][0]['id']);
            $this->assertFalse($tanpaCoa['rows'][0]['has_coa']);
        }

        // Detail untuk transaksi lama tetap resolve id_proyek
        $detail = $this->cashoutService->getDetailV2($legacyKavlingId, 9);
        $this->assertNotNull($detail);
        $this->assertSame(10, $detail['id_proyek']);
        $this->assertFalse($detail['has_coa']);
    }

    public function testUpdateCashOutCoaValidationsProjectResolutionAndInvariants(): void
    {
        $meta = $this->cashoutService->getMetaV2(10);
        $this->assertArrayHasKey('can_edit_coa', $meta['permissions']);
        $this->assertIsBool($meta['permissions']['can_edit_coa']);

        // 1. Siapkan transaksi lama (id_proyek = null, id_coa = null) dengan alokasi kavling & ledger (id_proyek = null)
        $this->testDb->table('cashout')->insert([
            'id_kavling'      => 101,
            'id_item_cashout' => 1,
            'nominal'         => 450000,
            'total'           => 450000,
            'tanggal_bayar'   => '2026-11-20',
            'keterangan'      => 'Cashout lama perlu dilengkapi COA',
            'no_voucher'      => 'CO/2026/11/9100',
            'id_proyek'       => null,
            'id_coa'          => null,
            'status'          => 'paid',
            'is_deleted'      => 0,
            'add_by'          => 9,
            'created_at'      => '2026-11-20 08:00:00',
        ]);
        $legacyId = (int) $this->testDb->insertID();

        // Sebelum cashout_alokasi diisi, getListV2 & getDetailV2 tetap harus me-resolve label kavling spesifik
        $preList = $this->cashoutService->getListV2(['id_proyek' => 10, 'id_coa' => 'none'], 9);
        $this->assertCount(1, $preList['rows']);
        $this->assertSame('Blok A No 1', $preList['rows'][0]['kavling_summary']);
        $preDetail = $this->cashoutService->getDetailV2($legacyId, 9);
        $this->assertSame('Blok A No 1', $preDetail['kavling_summary']);

        $this->testDb->table('cashout_alokasi')->insert([
            'id_cashout'      => $legacyId,
            'target_type'     => 'kavling',
            'id_kavling'      => 101,
            'nominal'         => 450000,
            'allocation_type' => 'direct',
            'created_at'      => '2026-11-20 08:00:00',
            'updated_at'      => '2026-11-20 08:00:00',
        ]);
        $alokasiId = (int) $this->testDb->insertID();

        $this->testDb->table('finance_ledger')->insert([
            'direction'         => 'expense',
            'source_type'       => FinanceLedgerService::SOURCE_CASHOUT_ALOKASI,
            'source_id'         => $alokasiId,
            'source_detail_id'  => $legacyId,
            'id_kavling'        => 101,
            'id_proyek'         => null,
            'nominal'           => 450000,
            'tanggal_transaksi' => '2026-11-20',
            'label'             => 'Cashout Keuangan',
            'status'            => 'active',
            'is_deleted'        => 0,
            'add_by'            => 9,
            'created_at'        => '2026-11-20 08:00:00',
        ]);

        // Validasi penolakan: header COA (100), nonaktif COA (103), beda proyek (201), dan kas non-leaf (100)
        $errHeader = $this->cashoutService->updateCashOutCoa($legacyId, ['id_coa' => 100], 9);
        $this->assertFalse($errHeader['success']);
        $this->assertSame(422, $errHeader['status_code']);

        $errInactive = $this->cashoutService->updateCashOutCoa($legacyId, ['id_coa' => 103], 9);
        $this->assertFalse($errInactive['success']);
        $this->assertSame(422, $errInactive['status_code']);

        $errCrossProject = $this->cashoutService->updateCashOutCoa($legacyId, ['id_coa' => 201], 9);
        $this->assertFalse($errCrossProject['success']);
        $this->assertSame(422, $errCrossProject['status_code']);

        $errKasHeader = $this->cashoutService->updateCashOutCoa($legacyId, [
            'id_coa'     => 101,
            'id_coa_kas' => 100,
        ], 9);
        $this->assertFalse($errKasHeader['success']);
        $this->assertSame(422, $errKasHeader['status_code']);

        // Sukses update COA biaya + kas pada transaksi lama -> proyek otomatis terisi 10, nominal/alokasi/ledger tetap utuh
        $updated = $this->cashoutService->updateCashOutCoa($legacyId, [
            'id_coa'     => 101,
            'id_coa_kas' => 102,
        ], 7);
        $this->assertTrue($updated['success']);
        $this->assertSame(200, $updated['status_code']);
        $this->assertSame(10, $updated['data']['id_proyek']);
        $this->assertSame(101, $updated['data']['id_coa']);
        $this->assertTrue($updated['data']['has_coa']);
        $this->assertSame('6101', $updated['data']['coa_no_akun']);
        $this->assertSame('Biaya Listrik PLN', $updated['data']['coa_nama_akun']);
        $this->assertSame(102, $updated['data']['id_coa_kas']);
        $this->assertSame('1101', $updated['data']['coa_kas_no_akun']);
        $this->assertSame(450000.0, $updated['data']['total']);
        $this->assertSame(7, $updated['data']['edit_by']);

        $ledgerRow = $this->testDb->table('finance_ledger')->where('source_detail_id', $legacyId)->get()->getRowArray();
        $this->assertSame(10, (int) $ledgerRow['id_proyek']);
        $this->assertSame(450000.0, (float) $ledgerRow['nominal']);
        $this->assertSame('active', $ledgerRow['status']);

        $alokasiRows = $this->testDb->table('cashout_alokasi')->where('id_cashout', $legacyId)->get()->getResultArray();
        $this->assertCount(1, $alokasiRows);
        $this->assertSame(450000.0, (float) $alokasiRows[0]['nominal']);

        // Tidak lagi muncul di filter Tanpa COA
        $afterNone = $this->cashoutService->getListV2(['id_proyek' => 10, 'id_coa' => 'none'], 9);
        $this->assertCount(0, $afterNone['rows']);

        // 2. Transaksi umum lama tanpa id_proyek & tanpa kavling -> wajib kirim id_proyek
        $this->testDb->table('cashout')->insert([
            'id_kavling'      => null,
            'id_item_cashout' => 2,
            'nominal'         => 80000,
            'total'           => 80000,
            'tanggal_bayar'   => '2026-11-21',
            'keterangan'      => 'Biaya umum lama tanpa proyek',
            'no_voucher'      => 'CO/2026/11/9101',
            'id_proyek'       => null,
            'id_coa'          => null,
            'status'          => 'paid',
            'is_deleted'      => 0,
            'add_by'          => 9,
            'created_at'      => '2026-11-21 08:00:00',
        ]);
        $legacyUmumId = (int) $this->testDb->insertID();

        $missingProyek = $this->cashoutService->updateCashOutCoa($legacyUmumId, ['id_coa' => 101], 9);
        $this->assertFalse($missingProyek['success']);
        $this->assertSame(422, $missingProyek['status_code']);

        $umumOk = $this->cashoutService->updateCashOutCoa($legacyUmumId, [
            'id_proyek' => 10,
            'id_coa'    => 101,
        ], 9);
        $this->assertTrue($umumOk['success']);
        $this->assertSame(10, $umumOk['data']['id_proyek']);
        $this->assertSame(101, $umumOk['data']['id_coa']);

        // 3. Tolak transaksi yang sudah void & transaksi tidak ditemukan
        $voidRes = $this->cashoutService->voidCashOut($legacyId, 'Uji void', 9);
        $this->assertTrue($voidRes['success']);

        $errVoid = $this->cashoutService->updateCashOutCoa($legacyId, ['id_coa' => 101], 9);
        $this->assertFalse($errVoid['success']);
        $this->assertSame(422, $errVoid['status_code']);

        $errNotFound = $this->cashoutService->updateCashOutCoa(999999, ['id_coa' => 101], 9);
        $this->assertFalse($errNotFound['success']);
        $this->assertSame(404, $errNotFound['status_code']);
    }

    private function createSchema(): void
    {
        $this->testDb->query('CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY, nama_proyek TEXT, kode_keuangan TEXT, order_by INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER, nama_cluster TEXT, is_active INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE konsumen (id_konsumen INTEGER PRIMARY KEY, nama_konsumen TEXT)');
        $this->testDb->query('CREATE TABLE mkdt (id_mkdt INTEGER PRIMARY KEY, id_konsumen INTEGER)');
        $this->testDb->query('CREATE TABLE kavling (id_kavling INTEGER PRIMARY KEY, id_mkdt INTEGER, id_jalan INTEGER, no_kavling TEXT)');
        $this->testDb->query('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, name TEXT)');
        $this->testDb->query('CREATE TABLE list_cashout (id INTEGER PRIMARY KEY, item TEXT, sort INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE coa (id INTEGER PRIMARY KEY AUTOINCREMENT, id_proyek INTEGER, no_akun TEXT, nama_akun TEXT, tipe_akun TEXT, parent_id INTEGER, level INTEGER, is_header INTEGER, is_active INTEGER, sort_order INTEGER, add_by INTEGER, edit_by INTEGER, created_at TEXT, updated_at TEXT)');
        $this->testDb->query('CREATE TABLE coa_item_default (id INTEGER PRIMARY KEY AUTOINCREMENT, id_proyek INTEGER, id_item_cashout INTEGER, id_coa INTEGER, created_at TEXT, updated_at TEXT)');
        $this->testDb->query('CREATE TABLE cashout (id INTEGER PRIMARY KEY AUTOINCREMENT, id_kavling INTEGER, id_item_cashout INTEGER, nominal REAL, tanggal_bayar TEXT, keterangan TEXT, is_deleted INTEGER DEFAULT 0, deleted_at TEXT, deleted_by INTEGER, add_by INTEGER, created_at TEXT, edit_by INTEGER, updated_at TEXT, no_voucher TEXT UNIQUE, id_proyek INTEGER, total REAL DEFAULT 0, id_coa INTEGER, coa_no_akun TEXT, coa_nama_akun TEXT, id_coa_kas INTEGER, penerima TEXT, lampiran_path TEXT, lampiran_name TEXT, status TEXT DEFAULT "paid", void_reason TEXT, void_at TEXT, void_by INTEGER)');
        $this->testDb->query('CREATE TABLE cashout_alokasi (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout INTEGER, target_type TEXT, id_kavling INTEGER, nominal REAL, allocation_type TEXT, created_at TEXT, updated_at TEXT)');
        $this->testDb->query('CREATE TABLE cashout_source (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout INTEGER, source_type TEXT, source_id INTEGER, nominal_covered REAL, nominal_snapshot REAL, id_spp INTEGER, add_by INTEGER, created_at TEXT)');
        $this->testDb->query('CREATE TABLE finance_ledger (id INTEGER PRIMARY KEY AUTOINCREMENT, direction TEXT, source_type TEXT, source_id INTEGER, source_detail_id INTEGER, id_mkdt INTEGER, id_kavling INTEGER, id_proyek INTEGER, nominal REAL, tanggal_transaksi TEXT, label TEXT, keterangan TEXT, status TEXT DEFAULT "active", is_deleted INTEGER DEFAULT 0, deleted_at TEXT, deleted_by INTEGER, add_by INTEGER, created_at TEXT, edit_by INTEGER, updated_at TEXT, UNIQUE(source_type, source_id))');
        $this->testDb->query('CREATE TABLE list_bayar_produksi (id INTEGER PRIMARY KEY, item TEXT, sort INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE bayar_produksi (id INTEGER PRIMARY KEY AUTOINCREMENT, id_kavling INTEGER, id_item_produksi INTEGER, nominal REAL, tanggal_bayar TEXT, keterangan TEXT, add_by INTEGER, created_at TEXT)');
    }

    private function seedBaselineData(): void
    {
        $this->testDb->table('proyek')->insertBatch([
            ['id_proyek' => 10, 'nama_proyek' => 'Proyek Alpha', 'kode_keuangan' => 'ALP', 'order_by' => 1, 'deleted_at' => null],
            ['id_proyek' => 20, 'nama_proyek' => 'Proyek Beta', 'kode_keuangan' => 'BET', 'order_by' => 2, 'deleted_at' => null],
        ]);
        $this->testDb->table('cluster')->insertBatch([
            ['id_cluster' => 1, 'id_proyek' => 10, 'nama_cluster' => 'Cluster 1', 'is_active' => 1, 'deleted_at' => null],
            ['id_cluster' => 2, 'id_proyek' => 20, 'nama_cluster' => 'Cluster 2', 'is_active' => 1, 'deleted_at' => null],
        ]);
        $this->testDb->table('jalan')->insertBatch([
            ['id_jalan' => 1, 'id_cluster' => 1, 'nama_jalan' => 'Blok A', 'deleted_at' => null],
            ['id_jalan' => 2, 'id_cluster' => 2, 'nama_jalan' => 'Blok B', 'deleted_at' => null],
        ]);
        $this->testDb->table('konsumen')->insertBatch([
            ['id_konsumen' => 1, 'nama_konsumen' => 'Andi'],
            ['id_konsumen' => 2, 'nama_konsumen' => 'Budi'],
            ['id_konsumen' => 3, 'nama_konsumen' => 'Citra'],
            ['id_konsumen' => 4, 'nama_konsumen' => 'Dewi'],
        ]);
        $this->testDb->table('mkdt')->insertBatch([
            ['id_mkdt' => 1, 'id_konsumen' => 1],
            ['id_mkdt' => 2, 'id_konsumen' => 2],
            ['id_mkdt' => 3, 'id_konsumen' => 3],
            ['id_mkdt' => 4, 'id_konsumen' => 4],
        ]);
        $this->testDb->table('kavling')->insertBatch([
            ['id_kavling' => 101, 'id_mkdt' => 1, 'id_jalan' => 1, 'no_kavling' => '1'],
            ['id_kavling' => 102, 'id_mkdt' => 2, 'id_jalan' => 1, 'no_kavling' => '2'],
            ['id_kavling' => 103, 'id_mkdt' => 3, 'id_jalan' => 1, 'no_kavling' => '3'],
            ['id_kavling' => 104, 'id_mkdt' => null, 'id_jalan' => 1, 'no_kavling' => '4'],
            ['id_kavling' => 201, 'id_mkdt' => 4, 'id_jalan' => 2, 'no_kavling' => '5'],
        ]);
        $this->testDb->table('users')->insertBatch([
            ['id' => 7, 'username' => 'produksi_u', 'name' => 'Staf Produksi'],
            ['id' => 9, 'username' => 'keu_u', 'name' => 'Staf Keuangan'],
        ]);
        $this->testDb->table('list_cashout')->insertBatch([
            ['id' => 1, 'item' => 'Listrik / PLN', 'sort' => 1, 'deleted_at' => null],
            ['id' => 2, 'item' => 'Operasional Proyek', 'sort' => 2, 'deleted_at' => null],
        ]);
        $this->testDb->table('list_bayar_produksi')->insert([
            'id'         => 1,
            'item'       => 'KWH',
            'sort'       => 1,
            'deleted_at' => null,
        ]);
        $this->testDb->table('coa')->insertBatch([
            ['id' => 100, 'id_proyek' => 10, 'no_akun' => '6000', 'nama_akun' => 'Beban Proyek Header', 'tipe_akun' => 'Beban', 'parent_id' => null, 'level' => 0, 'is_header' => 1, 'is_active' => 1, 'sort_order' => 1],
            ['id' => 101, 'id_proyek' => 10, 'no_akun' => '6101', 'nama_akun' => 'Biaya Listrik PLN', 'tipe_akun' => 'Beban', 'parent_id' => 100, 'level' => 1, 'is_header' => 0, 'is_active' => 1, 'sort_order' => 2],
            ['id' => 102, 'id_proyek' => 10, 'no_akun' => '1101', 'nama_akun' => 'Kas Proyek Alpha', 'tipe_akun' => 'Kas & Bank', 'parent_id' => null, 'level' => 0, 'is_header' => 0, 'is_active' => 1, 'sort_order' => 3],
            ['id' => 103, 'id_proyek' => 10, 'no_akun' => '6199', 'nama_akun' => 'Biaya Nonaktif', 'tipe_akun' => 'Beban', 'parent_id' => 100, 'level' => 1, 'is_header' => 0, 'is_active' => 0, 'sort_order' => 4],
            ['id' => 201, 'id_proyek' => 20, 'no_akun' => '6101', 'nama_akun' => 'Biaya Listrik Proyek Beta', 'tipe_akun' => 'Beban', 'parent_id' => null, 'level' => 0, 'is_header' => 0, 'is_active' => 1, 'sort_order' => 1],
        ]);
        $this->testDb->table('coa_item_default')->insert([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
        ]);
    }
}
