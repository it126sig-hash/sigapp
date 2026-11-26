<?php

use App\Repositories\Keuangan\Cashout\CashoutKavlingRepo;
use App\Repositories\Keuangan\CashoutAlokasiRepository;
use App\Repositories\Keuangan\CashoutReportRepository;
use App\Repositories\Keuangan\CashOutRepository;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Keuangan\CoaRepository;
use App\Services\Keuangan\Cashout\CashoutKavlingService;
use App\Services\Keuangan\CashoutReportService;
use App\Services\Keuangan\CashOutService;
use App\Services\Keuangan\FinanceLedgerService;
use App\Services\Keuangan\SumberPembayaran\ProduksiSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class CashoutReportAndRecapTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private CashoutKavlingRepo $kavlingRepo;
    private CashOutRepository $cashoutRepo;
    private CashoutAlokasiRepository $alokasiRepo;
    private CashoutSourceRepository $sourceRepo;
    private CoaRepository $coaRepo;
    private FinanceLedgerService $ledgerService;
    private SumberPembayaranService $sumberService;
    private CashOutService $cashoutService;
    private CashoutReportRepository $reportRepo;
    private CashoutReportService $reportService;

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

        $this->kavlingRepo   = new CashoutKavlingRepo($this->testDb);
        $this->cashoutRepo   = new CashOutRepository($this->testDb);
        $this->alokasiRepo   = new CashoutAlokasiRepository($this->testDb);
        $this->sourceRepo    = new CashoutSourceRepository($this->testDb);
        $this->coaRepo       = new CoaRepository($this->testDb);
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
        $this->reportRepo = new CashoutReportRepository($this->testDb);

        $stubActiveProyek = $this->createMock(ActiveProyekService::class);
        $stubActiveProyek->method('resolveAndGet')->willReturn((object) [
            'id_proyek'   => 10,
            'nama_proyek' => 'Proyek Alpha',
        ]);

        $this->reportService = new CashoutReportService(
            $this->reportRepo,
            $this->coaRepo,
            $this->cashoutRepo,
            $this->sumberService,
            $stubActiveProyek,
            $this->testDb
        );
    }

    protected function tearDown(): void
    {
        $this->testDb->close();
        parent::tearDown();
    }

    public function testKavlingRepoReflectsAllocationsExcludesUmumVoidAndAvoidsDoubleCounting(): void
    {
        // 1. Direct 1 kavling: 500.000 ke kavling 101
        $resDirect = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-10',
            'total'           => 500000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'penerima'        => 'PLN',
            'keterangan'      => 'Direct KWH Kav 1',
        ], null, 9);
        $this->assertTrue($resDirect['success']);

        // 2. Multi-kavling: 900.000 dibagi rata ke 3 kavling (101, 102, 103) -> masing-masing 300.000
        $resMulti = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 102,
            'tanggal_bayar'   => '2026-11-12',
            'total'           => 900000,
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 102, 103],
            'penerima'        => 'PDAM',
            'keterangan'      => 'Bagi rata 3 kavling',
        ], null, 9);
        $this->assertTrue($resMulti['success']);

        // 3. Biaya Umum proyek: 400.000 -> TIDAK boleh masuk rekap per kavling!
        $resUmum = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 3,
            'id_coa'          => 102,
            'tanggal_bayar'   => '2026-11-15',
            'total'           => 400000,
            'target_type'     => 'umum',
            'penerima'        => 'Kantor Proyek',
            'keterangan'      => 'Biaya Umum',
        ], null, 9);
        $this->assertTrue($resUmum['success']);

        // 4. Cashout yang di-void -> TIDAK boleh masuk rekap maupun detail!
        $resVoid = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-16',
            'total'           => 750000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [102],
            'keterangan'      => 'Akan di-void',
        ], null, 9);
        $this->assertTrue($resVoid['success']);
        $voidExec = $this->cashoutService->voidCashOut((int) $resVoid['data']['id'], 'Salah input', 9);
        $this->assertTrue($voidExec['success']);

        // 5. Tambahkan expense historis Produksi, Subkon, Pajak, dan MGM untuk memastikan tidak double-counting
        $this->testDb->table('finance_ledger')->insertBatch([
            [
                'direction'         => 'expense',
                'source_type'       => 'bayar_produksi',
                'source_id'         => 9001,
                'source_detail_id'  => null,
                'id_mkdt'           => 1,
                'id_kavling'        => 101,
                'id_proyek'         => 10,
                'nominal'           => 100000,
                'tanggal_transaksi' => '2026-11-05',
                'label'             => 'Pembayaran Produksi - LPA',
                'keterangan'        => 'Historis produksi',
                'status'            => 'active',
                'is_deleted'        => 0,
            ],
            [
                'direction'         => 'expense',
                'source_type'       => 'cashout_subkon_allocation',
                'source_id'         => 9002,
                'source_detail_id'  => null,
                'id_mkdt'           => null,
                'id_kavling'        => 102,
                'id_proyek'         => 10,
                'nominal'           => 200000,
                'tanggal_transaksi' => '2026-11-06',
                'label'             => 'Cashout Subkon - Termin 1',
                'keterangan'        => 'Subkon',
                'status'            => 'active',
                'is_deleted'        => 0,
            ],
            [
                'direction'         => 'expense',
                'source_type'       => 'pajak_pph42',
                'source_id'         => 9003,
                'source_detail_id'  => null,
                'id_mkdt'           => 1,
                'id_kavling'        => 101,
                'id_proyek'         => 10,
                'nominal'           => 50000,
                'tanggal_transaksi' => '2026-11-07',
                'label'             => 'Pajak PPh4(2)',
                'keterangan'        => 'Pajak',
                'status'            => 'active',
                'is_deleted'        => 0,
            ],
        ]);

        // Cek getDataTables()
        $dt = $this->kavlingRepo->getDataTables(['id_proyek' => 10, 'draw' => 1, 'start' => 0, 'length' => 10]);
        $byNo = [];
        foreach ($dt['rows'] as $r) {
            $byNo[$r->no_kavling] = $r;
        }

        // Kavling 101: 500k (direct) + 300k (alokasi 1/3 dari 900k) = 800k, produksi 100k, pajak 50k
        $this->assertSame(800000.0, (float) $byNo['1']->total_cashout_keu);
        $this->assertSame(100000.0, (float) $byNo['1']->total_produksi);
        $this->assertSame(50000.0, (float) $byNo['1']->total_pajak);

        // Kavling 102: 300k (alokasi 1/3 dari 900k, bukan 900k!), void 750k tidak masuk, subkon 200k
        $this->assertSame(300000.0, (float) $byNo['2']->total_cashout_keu);
        $this->assertSame(200000.0, (float) $byNo['2']->total_subkon);

        // Kavling 103: 300k (alokasi 1/3 dari 900k)
        $this->assertSame(300000.0, (float) $byNo['3']->total_cashout_keu);

        // Cek CashoutKavlingService::getDataTablesRaw() juga nol double-counting
        $kavlingService = new CashoutKavlingService($this->kavlingRepo, $this->testDb);
        $raw            = $kavlingService->getDataTablesRaw(['id_proyek' => 10, 'draw' => 1, 'start' => 0, 'length' => 10]);
        $rawById        = [];
        foreach ($raw['items'] as $item) {
            $rawById[$item['id_kavling']] = $item;
        }
        $this->assertSame(800000.0, $rawById[101]['total_cashout_keu']);
        $this->assertSame(900000.0, $rawById[101]['grand_total']); // 800k + 100k produksi (pajak tidak masuk grand_total)
        $this->assertSame(300000.0, $rawById[102]['total_cashout_keu']);
        $this->assertSame(500000.0, $rawById[102]['grand_total']); // 300k + 200k subkon
        $this->assertSame(300000.0, $rawById[103]['total_cashout_keu']);

        // Cek getCashoutRowsByKavling() -> hanya 1 baris keuangan di kavling 102 senilai 300k + 1 baris subkon
        $rows102 = $this->kavlingRepo->getCashoutRowsByKavling(102);
        $keu102  = array_values(array_filter($rows102, static fn ($r): bool => $r->source_type === 'cashout_keuangan'));
        $this->assertCount(1, $keu102);
        $this->assertSame(300000.0, (float) $keu102[0]->nominal);
        $this->assertSame('Keuangan', $keu102[0]->departemen);
        $this->assertSame('auto_equal', $keu102[0]->allocation_type);
        $this->assertNotEmpty($keu102[0]->no_voucher);
        $this->assertSame('6102', $keu102[0]->coa_no_akun);
        $this->assertSame('Biaya Air & Infrastruktur', $keu102[0]->coa_nama_akun);
        $this->assertSame($keu102[0]->tanggal_bayar, $keu102[0]->tanggal_transaksi);

        // Pastikan baris cashout Keuangan untuk kavling 101 tidak duplikat dengan finance_ledger(cashout_alokasi)
        $rows101 = $this->kavlingRepo->getCashoutRowsByKavling(101);
        $this->assertCount(3, $rows101); // 2 cashout_keuangan (500k + 300k) + 1 bayar_produksi (100k)
        $this->assertSame(900000.0, array_sum(array_map(static fn ($r): float => (float) $r->nominal, $rows101)));
    }

    public function testPerCoaAndKavlingVsUmumReportsAndLedgerReconciliation(): void
    {
        // Cashout 1: Direct kavling 101 (COA 101 - 6101)
        $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-10',
            'total'           => 500000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'penerima'        => 'PLN',
        ], null, 9);

        // Cashout 2: Multi-kavling 101, 102, 103 (COA 102 - 6102)
        $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 102,
            'tanggal_bayar'   => '2026-11-12',
            'total'           => 900000,
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 102, 103],
            'penerima'        => 'PDAM',
        ], null, 9);

        // Cashout 3: Biaya umum proyek (COA 102 - 6102)
        $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 3,
            'id_coa'          => 102,
            'tanggal_bayar'   => '2026-11-15',
            'total'           => 250000,
            'target_type'     => 'umum',
            'penerima'        => 'Kantor Pemasaran',
            'keterangan'      => 'ATK & Konsumsi',
        ], null, 9);

        // Cashout 4: Historis tanpa COA (direct backfill simulation)
        $this->testDb->table('cashout')->insert([
            'id_kavling'      => 101,
            'id_item_cashout' => 1,
            'nominal'         => 150000,
            'tanggal_bayar'   => '2026-11-01',
            'keterangan'      => 'Data historis tanpa COA',
            'is_deleted'      => 0,
            'no_voucher'      => 'CO/2026/11/0099',
            'id_proyek'       => 10,
            'total'           => 150000,
            'id_coa'          => null,
            'coa_no_akun'     => null,
            'coa_nama_akun'   => null,
            'status'          => 'paid',
            'add_by'          => 9,
        ]);
        $histCashoutId = (int) $this->testDb->insertID();
        $this->testDb->table('cashout_alokasi')->insert([
            'id_cashout'      => $histCashoutId,
            'target_type'     => 'kavling',
            'id_kavling'      => 101,
            'nominal'         => 150000,
            'allocation_type' => 'direct',
        ]);
        $histAllocId = (int) $this->testDb->insertID();
        $this->testDb->table('finance_ledger')->insert([
            'direction'         => 'expense',
            'source_type'       => 'cashout_alokasi',
            'source_id'         => $histAllocId,
            'source_detail_id'  => $histCashoutId,
            'id_kavling'        => 101,
            'id_proyek'         => 10,
            'nominal'           => 150000,
            'tanggal_transaksi' => '2026-11-01',
            'label'             => 'Cashout Keuangan',
            'status'            => 'active',
            'is_deleted'        => 0,
        ]);

        // Cashout 5: Void -> harus dikecualikan dari semua laporan!
        $voidRes = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-18',
            'total'           => 999000,
            'target_type'     => 'umum',
            'penerima'        => 'Batal',
        ], null, 9);
        $this->cashoutService->voidCashOut((int) $voidRes['data']['id'], 'Void test', 9);

        // A. Uji Per COA Report
        $perCoa = $this->reportService->getPerCoaReport(['id_proyek' => 10]);
        $this->assertCount(3, $perCoa['rows']);

        // Urutan: 6101, 6102, lalu Tanpa COA (Historis) di akhir!
        $this->assertSame('6101', $perCoa['rows'][0]['coa_no_akun']);
        $this->assertSame(500000.0, $perCoa['rows'][0]['kavling_nominal']);
        $this->assertSame(0.0, $perCoa['rows'][0]['umum_nominal']);
        $this->assertSame(500000.0, $perCoa['rows'][0]['total_nominal']);

        $this->assertSame('6102', $perCoa['rows'][1]['coa_no_akun']);
        $this->assertSame(2, $perCoa['rows'][1]['transaksi_count']);
        $this->assertSame(4, $perCoa['rows'][1]['alokasi_count']); // 3 kavling + 1 umum
        $this->assertSame(900000.0, $perCoa['rows'][1]['kavling_nominal']);
        $this->assertSame(250000.0, $perCoa['rows'][1]['umum_nominal']);
        $this->assertSame(1150000.0, $perCoa['rows'][1]['total_nominal']);

        $this->assertSame(0, $perCoa['rows'][2]['id_coa']);
        $this->assertSame('-', $perCoa['rows'][2]['coa_no_akun']);
        $this->assertSame('Tanpa COA (Historis)', $perCoa['rows'][2]['coa_nama_akun']);
        $this->assertSame(150000.0, $perCoa['rows'][2]['kavling_nominal']);
        $this->assertSame(150000.0, $perCoa['rows'][2]['total_nominal']);

        $this->assertSame(3, $perCoa['summary']['coa_count']);
        $this->assertSame(4, $perCoa['summary']['total_transaksi']);
        $this->assertSame(1550000.0, $perCoa['summary']['total_kavling']);
        $this->assertSame(250000.0, $perCoa['summary']['total_umum']);
        $this->assertSame(1800000.0, $perCoa['summary']['grand_total']);

        // Filter target_type = umum
        $perCoaUmum = $this->reportService->getPerCoaReport(['id_proyek' => 10, 'target_type' => 'umum']);
        $this->assertCount(1, $perCoaUmum['rows']);
        $this->assertSame('6102', $perCoaUmum['rows'][0]['coa_no_akun']);
        $this->assertSame(250000.0, $perCoaUmum['summary']['grand_total']);

        // B. Uji Kavling vs Umum Report & Cross-Check Ledger
        $kv = $this->reportService->getKavlingVsUmumReport(['id_proyek' => 10]);

        $this->assertSame(3, $kv['summary']['kavling_count']); // kavling 101, 102, 103
        $this->assertSame(1550000.0, $kv['summary']['total_kavling']); // 500k + 300k + 150k (kav 101=950k) + 300k + 300k
        $this->assertSame(1, $kv['summary']['umum_count']);
        $this->assertSame(250000.0, $kv['summary']['total_umum']);
        $this->assertSame(1800000.0, $kv['summary']['grand_total']);
        $this->assertSame(1800000.0, $kv['summary']['ledger_cashout_total']);
        $this->assertSame(0.0, $kv['summary']['ledger_selisih']);
        $this->assertSame(round((1550000.0 / 1800000.0) * 100, 2), $kv['summary']['persen_kavling']);
        $this->assertSame(round((250000.0 / 1800000.0) * 100, 2), $kv['summary']['persen_umum']);

        // Cek detail baris kavling 101 (teratas karena 950k)
        $this->assertSame(101, $kv['kavling_rows'][0]['id_kavling']);
        $this->assertSame('Blok A No 1', $kv['kavling_rows'][0]['kavling_label']);
        $this->assertSame('Andi', $kv['kavling_rows'][0]['nama_konsumen']);
        $this->assertSame(3, $kv['kavling_rows'][0]['transaksi_count']);
        $this->assertSame(950000.0, $kv['kavling_rows'][0]['total_nominal']);

        // Cek detail baris umum
        $this->assertSame('Operasional Proyek', $kv['umum_rows'][0]['item']);
        $this->assertSame('Kantor Pemasaran', $kv['umum_rows'][0]['penerima']);
        $this->assertSame(250000.0, $kv['umum_rows'][0]['nominal']);
        $this->assertSame('Staf Keuangan', $kv['umum_rows'][0]['add_by_name']);
    }

    public function testBelumDicashoutReportFiltersAndRecomputesSummary(): void
    {
        // Seed 3 pembayaran produksi: 1 belum_dicashout (500k), 1 sebagian (1jt covered 400k -> sisa 600k), 1 sudah_dicashout (750k covered 750k)
        $this->testDb->table('bayar_produksi')->insertBatch([
            ['id' => 1, 'id_kavling' => 101, 'id_item_produksi' => 1, 'nominal' => 500000, 'tanggal_bayar' => '2026-11-01', 'keterangan' => 'Belum bayar keu', 'add_by' => 7, 'created_at' => '2026-11-01 08:00:00'],
            ['id' => 2, 'id_kavling' => 102, 'id_item_produksi' => 2, 'nominal' => 1000000, 'tanggal_bayar' => '2026-11-05', 'keterangan' => 'Termin 1', 'add_by' => 7, 'created_at' => '2026-11-05 09:00:00'],
            ['id' => 3, 'id_kavling' => 103, 'id_item_produksi' => 3, 'nominal' => 750000, 'tanggal_bayar' => '2026-11-10', 'keterangan' => 'Lunas', 'add_by' => 7, 'created_at' => '2026-11-10 10:00:00'],
        ]);

        // Tautkan sumber #2 sebagian (400k) dan sumber #3 penuh (750k) via cashout aktif
        $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-11',
            'total'           => 400000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [102],
            'sources'         => [
                ['source_type' => 'bayar_produksi', 'source_id' => 2, 'nominal_covered' => 400000],
            ],
        ], null, 9);

        $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-12',
            'total'           => 750000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [103],
            'sources'         => [
                ['source_type' => 'bayar_produksi', 'source_id' => 3, 'nominal_covered' => 750000],
            ],
        ], null, 9);

        // Default mode = belum_tuntas -> hanya id 1 & id 2 (id 3 sudah_dicashout harus dikecualikan!)
        $defaultReport = $this->reportService->getBelumDicashoutReport(['id_proyek' => 10]);
        $this->assertCount(2, $defaultReport['rows']);
        $sourceIds = array_column($defaultReport['rows'], 'source_id');
        sort($sourceIds);
        $this->assertSame([1, 2], $sourceIds);

        $this->assertSame('belum_tuntas', $defaultReport['summary']['status_mode']);
        $this->assertSame(2, $defaultReport['summary']['total_count']);
        $this->assertSame(1500000.0, $defaultReport['summary']['total_nominal']);
        $this->assertSame(400000.0, $defaultReport['summary']['total_covered']);
        $this->assertSame(1100000.0, $defaultReport['summary']['total_sisa']);
        $this->assertSame(1, $defaultReport['summary']['belum_count']);
        $this->assertSame(1, $defaultReport['summary']['sebagian_count']);
        $this->assertSame(0, $defaultReport['summary']['sudah_count']);

        // Mode = belum_dicashout
        $onlyBelum = $this->reportService->getBelumDicashoutReport([
            'id_proyek'   => 10,
            'status_mode' => 'belum_dicashout',
        ]);
        $this->assertCount(1, $onlyBelum['rows']);
        $this->assertSame(1, $onlyBelum['rows'][0]['source_id']);
        $this->assertSame(500000.0, $onlyBelum['summary']['total_sisa']);

        // Mode = sebagian
        $onlySebagian = $this->reportService->getBelumDicashoutReport([
            'id_proyek'   => 10,
            'status_mode' => 'sebagian',
        ]);
        $this->assertCount(1, $onlySebagian['rows']);
        $this->assertSame(2, $onlySebagian['rows'][0]['source_id']);
        $this->assertSame(600000.0, $onlySebagian['summary']['total_sisa']);

        // Mode = all
        $all = $this->reportService->getBelumDicashoutReport([
            'id_proyek'   => 10,
            'status_mode' => 'all',
        ]);
        $this->assertCount(3, $all['rows']);
        $this->assertSame(1, $all['summary']['sudah_count']);
    }

    public function testMetaPayloadReturnsOptionsForReportFilters(): void
    {
        $meta = $this->reportService->getMetaPayload(10);

        $this->assertSame(['id' => 10, 'name' => 'Proyek Alpha'], $meta['active_project']);
        $this->assertCount(1, $meta['proyek_list']);
        $this->assertCount(2, $meta['coa_options']); // hanya leaf aktif
        $this->assertCount(1, $meta['cluster_options']);
        $this->assertCount(1, $meta['jalan_options']);
        $this->assertNotEmpty($meta['departemen_list']);
        $this->assertSame('produksi', $meta['departemen_list'][0]['code']);
        $this->assertArrayHasKey('permissions', $meta);
    }

    public function testLocationFiltersClusterAndJalanAcrossPerCoaKavlingVsUmumAndBelumDicashout(): void
    {
        // Tambah lokasi kedua pada Proyek Alpha (id_proyek = 10):
        // - Cluster 1: Jalan 1 (Blok A -> kav 101,102,103) & Jalan 2 (Blok A2 -> kav 104)
        // - Cluster 2: Jalan 3 (Blok B -> kav 105)
        $this->testDb->table('cluster')->insert([
            'id_cluster'   => 2,
            'id_proyek'    => 10,
            'nama_cluster' => 'Cluster Beta',
            'is_active'    => 1,
            'deleted_at'   => null,
        ]);
        $this->testDb->table('jalan')->insertBatch([
            ['id_jalan' => 2, 'id_cluster' => 1, 'nama_jalan' => 'Blok A2', 'deleted_at' => null],
            ['id_jalan' => 3, 'id_cluster' => 2, 'nama_jalan' => 'Blok B', 'deleted_at' => null],
        ]);
        $this->testDb->table('konsumen')->insertBatch([
            ['id_konsumen' => 4, 'nama_konsumen' => 'Dedi'],
            ['id_konsumen' => 5, 'nama_konsumen' => 'Eka'],
        ]);
        $this->testDb->table('mkdt')->insertBatch([
            ['id_mkdt' => 4, 'id_konsumen' => 4, 'status_mkdt' => 'Akad'],
            ['id_mkdt' => 5, 'id_konsumen' => 5, 'status_mkdt' => 'Akad'],
        ]);
        $this->testDb->table('kavling')->insertBatch([
            ['id_kavling' => 104, 'id_mkdt' => 4, 'id_jalan' => 2, 'id_tipe' => 1, 'no_kavling' => '4'],
            ['id_kavling' => 105, 'id_mkdt' => 5, 'id_jalan' => 3, 'id_tipe' => 1, 'no_kavling' => '5'],
        ]);

        // Cashout 1: Direct kavling 101 (Cluster 1, Jalan 1) = 500k (COA 101)
        $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-10',
            'total'           => 500000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'penerima'        => 'PLN',
        ], null, 9);

        // Cashout 2: Multi-kavling 101 (C1/J1), 104 (C1/J2), 105 (C2/J3) = 900k (300k per kavling, COA 102)
        $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 102,
            'tanggal_bayar'   => '2026-11-12',
            'total'           => 900000,
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 104, 105],
            'penerima'        => 'PDAM',
        ], null, 9);

        // Cashout 3: Biaya Umum Proyek = 250k (COA 102) -> harus tidak masuk saat filter lokasi aktif
        $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 3,
            'id_coa'          => 102,
            'tanggal_bayar'   => '2026-11-15',
            'total'           => 250000,
            'target_type'     => 'umum',
            'penerima'        => 'Kantor Proyek',
        ], null, 9);

        // A. Per-COA dengan filter Cluster 1 (kav 101 = 500k+300k, kav 104 = 300k; umum & kav 105 excluded)
        $perCoaC1 = $this->reportService->getPerCoaReport(['id_proyek' => 10, 'id_cluster' => 1]);
        $this->assertCount(2, $perCoaC1['rows']);
        $this->assertSame('6101', $perCoaC1['rows'][0]['coa_no_akun']);
        $this->assertSame(500000.0, $perCoaC1['rows'][0]['total_nominal']);
        $this->assertSame('6102', $perCoaC1['rows'][1]['coa_no_akun']);
        $this->assertSame(600000.0, $perCoaC1['rows'][1]['kavling_nominal']);
        $this->assertSame(0.0, $perCoaC1['rows'][1]['umum_nominal']);
        $this->assertSame(1100000.0, $perCoaC1['summary']['grand_total']);
        $this->assertSame(0.0, $perCoaC1['summary']['total_umum']);

        // Per-COA dengan filter Jalan 2 (hanya kav 104 = 300k pada COA 102)
        $perCoaJ2 = $this->reportService->getPerCoaReport(['id_proyek' => 10, 'id_jalan' => 2]);
        $this->assertCount(1, $perCoaJ2['rows']);
        $this->assertSame('6102', $perCoaJ2['rows'][0]['coa_no_akun']);
        $this->assertSame(300000.0, $perCoaJ2['summary']['grand_total']);

        // B. Kavling vs Umum dengan filter Cluster 1 -> umum = [], ledger_selisih = 0
        $kvC1 = $this->reportService->getKavlingVsUmumReport(['id_proyek' => 10, 'id_cluster' => 1]);
        $this->assertSame(2, $kvC1['summary']['kavling_count']); // kav 101 & 104
        $this->assertSame(1100000.0, $kvC1['summary']['total_kavling']);
        $this->assertSame([], $kvC1['umum_rows']);
        $this->assertSame(0.0, $kvC1['summary']['total_umum']);
        $this->assertSame(1100000.0, $kvC1['summary']['grand_total']);
        $this->assertSame(1100000.0, $kvC1['summary']['ledger_cashout_total']);
        $this->assertSame(0.0, $kvC1['summary']['ledger_selisih']);

        // Kavling vs Umum dengan filter Jalan 1 -> kav 101 (800k), ledger_selisih = 0
        $kvJ1 = $this->reportService->getKavlingVsUmumReport(['id_proyek' => 10, 'id_jalan' => 1]);
        $this->assertSame(1, $kvJ1['summary']['kavling_count']);
        $this->assertSame(800000.0, $kvJ1['summary']['total_kavling']);
        $this->assertSame(800000.0, $kvJ1['summary']['ledger_cashout_total']);
        $this->assertSame(0.0, $kvJ1['summary']['ledger_selisih']);

        // Kavling vs Umum dengan filter Cluster 2 -> kav 105 (300k), ledger_selisih = 0
        $kvC2 = $this->reportService->getKavlingVsUmumReport(['id_proyek' => 10, 'id_cluster' => 2]);
        $this->assertSame(1, $kvC2['summary']['kavling_count']);
        $this->assertSame(105, $kvC2['kavling_rows'][0]['id_kavling']);
        $this->assertSame(300000.0, $kvC2['summary']['total_kavling']);
        $this->assertSame(300000.0, $kvC2['summary']['ledger_cashout_total']);
        $this->assertSame(0.0, $kvC2['summary']['ledger_selisih']);

        // C. Belum Dicashout dengan filter Cluster / Jalan
        $this->testDb->table('bayar_produksi')->insertBatch([
            ['id' => 11, 'id_kavling' => 101, 'id_item_produksi' => 1, 'nominal' => 100000, 'tanggal_bayar' => '2026-11-01', 'keterangan' => 'C1 J1', 'add_by' => 7, 'created_at' => '2026-11-01 08:00:00'],
            ['id' => 12, 'id_kavling' => 104, 'id_item_produksi' => 2, 'nominal' => 200000, 'tanggal_bayar' => '2026-11-02', 'keterangan' => 'C1 J2', 'add_by' => 7, 'created_at' => '2026-11-02 08:00:00'],
            ['id' => 13, 'id_kavling' => 105, 'id_item_produksi' => 3, 'nominal' => 350000, 'tanggal_bayar' => '2026-11-03', 'keterangan' => 'C2 J3', 'add_by' => 7, 'created_at' => '2026-11-03 08:00:00'],
        ]);

        $belumC1 = $this->reportService->getBelumDicashoutReport(['id_proyek' => 10, 'id_cluster' => 1]);
        $this->assertSame(2, $belumC1['summary']['total_count']);
        $this->assertSame(300000.0, $belumC1['summary']['total_sisa']);

        $belumJ2 = $this->reportService->getBelumDicashoutReport(['id_proyek' => 10, 'id_jalan' => 2]);
        $this->assertSame(1, $belumJ2['summary']['total_count']);
        $this->assertSame(12, $belumJ2['rows'][0]['source_id']);
        $this->assertSame(200000.0, $belumJ2['summary']['total_sisa']);

        $belumC2 = $this->reportService->getBelumDicashoutReport(['id_proyek' => 10, 'id_cluster' => 2]);
        $this->assertSame(1, $belumC2['summary']['total_count']);
        $this->assertSame(13, $belumC2['rows'][0]['source_id']);
        $this->assertSame(350000.0, $belumC2['summary']['total_sisa']);
    }

    public function testTransaksiListPaginatedDrilldownFiltersAndLampiranUrl(): void
    {
        // Seed 7 transaksi aktif (untuk uji paginasi per_page=5 -> hal 1: 5 baris, hal 2: 2 baris) + 1 transaksi void
        $co1 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-02',
            'total'           => 100000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'penerima'        => 'Vendor Satu',
            'keterangan'      => 'Tagihan PLN 1',
        ], null, 9);
        $this->assertTrue($co1['success']);

        // Pasang lampiran pada transaksi #1 untuk uji signed URL
        $co1Id = (int) $co1['data']['id'];
        $this->testDb->table('cashout')->where('id', $co1Id)->update([
            'lampiran_path' => 'uploads/cashout/20261102/bukti-pln.pdf',
            'lampiran_name' => 'bukti-pln.pdf',
        ]);

        // #2: Multi-kavling 101, 102, 103 (900k -> 300k/kavling, COA 102)
        $co2 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 102,
            'tanggal_bayar'   => '2026-11-03',
            'total'           => 900000,
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 102, 103],
            'penerima'        => 'PDAM Bekasi',
            'keterangan'      => 'Sambungan PDAM 3 unit',
        ], null, 9);
        $this->assertTrue($co2['success']);

        // #3: Umum (COA 102, 250k)
        $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 3,
            'id_coa'          => 102,
            'tanggal_bayar'   => '2026-11-04',
            'total'           => 250000,
            'target_type'     => 'umum',
            'penerima'        => 'Toko ATK',
            'keterangan'      => 'Konsumsi & ATK Proyek',
        ], null, 9);

        // #4, #5, #6: 3 transaksi tambahan pada COA 101 (kav 101, 102, 103)
        foreach ([
            ['tgl' => '2026-11-05', 'kav' => 101, 'tot' => 120000, 'pen' => 'Vendor Empat'],
            ['tgl' => '2026-11-06', 'kav' => 102, 'tot' => 130000, 'pen' => 'Vendor Lima'],
            ['tgl' => '2026-11-07', 'kav' => 103, 'tot' => 140000, 'pen' => 'Vendor Enam'],
        ] as $tx) {
            $res = $this->cashoutService->saveCashOutV2([
                'id_proyek'       => 10,
                'id_item_cashout' => 1,
                'id_coa'          => 101,
                'tanggal_bayar'   => $tx['tgl'],
                'total'           => $tx['tot'],
                'target_type'     => 'kavling',
                'kavling_ids'     => [$tx['kav']],
                'penerima'        => $tx['pen'],
            ], null, 9);
            $this->assertTrue($res['success']);
        }

        // #7: Transaksi historis tanpa COA (150k, kav 101)
        $this->testDb->table('cashout')->insert([
            'id_kavling'      => 101,
            'id_item_cashout' => 1,
            'nominal'         => 150000,
            'tanggal_bayar'   => '2026-11-01',
            'keterangan'      => 'Historis tanpa akun COA',
            'is_deleted'      => 0,
            'no_voucher'      => 'CO/2026/11/0099',
            'id_proyek'       => 10,
            'total'           => 150000,
            'id_coa'          => null,
            'coa_no_akun'     => null,
            'coa_nama_akun'   => null,
            'penerima'        => 'Penerima Historis',
            'status'          => 'paid',
            'add_by'          => 9,
        ]);
        $histId = (int) $this->testDb->insertID();
        $this->testDb->table('cashout_alokasi')->insert([
            'id_cashout'      => $histId,
            'target_type'     => 'kavling',
            'id_kavling'      => 101,
            'nominal'         => 150000,
            'allocation_type' => 'direct',
        ]);

        // #8: Transaksi Void -> tidak boleh masuk daftar!
        $voidRes = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-08',
            'total'           => 888000,
            'target_type'     => 'umum',
            'penerima'        => 'Harus Void',
        ], null, 9);
        $this->cashoutService->voidCashOut((int) $voidRes['data']['id'], 'Void paginasi test', 9);

        // Total aktif = 100k + 900k + 250k + 120k + 130k + 140k + 150k = 1.790.000 (7 transaksi)
        $page1 = $this->reportService->getTransaksiListPaginated(['id_proyek' => 10], 1, 5, 9);
        $this->assertCount(5, $page1['rows']);
        $this->assertSame(1, $page1['pagination']['page']);
        $this->assertSame(5, $page1['pagination']['per_page']);
        $this->assertSame(7, $page1['pagination']['total_items']);
        $this->assertSame(2, $page1['pagination']['total_pages']);
        $this->assertSame(1, $page1['pagination']['from']);
        $this->assertSame(5, $page1['pagination']['to']);
        $this->assertSame(7, $page1['summary']['total_transaksi']);
        $this->assertSame(1790000.0, $page1['summary']['total_nominal']);
        // Urutan DESC tanggal_bayar: teratas 2026-11-07
        $this->assertSame('2026-11-07', $page1['rows'][0]['tanggal_bayar']);

        // Halaman 2 -> 2 transaksi terakhir (2026-11-02 & 2026-11-01)
        $page2 = $this->reportService->getTransaksiListPaginated(['id_proyek' => 10], 2, 5, 9);
        $this->assertCount(2, $page2['rows']);
        $this->assertSame(2, $page2['pagination']['page']);
        $this->assertSame(6, $page2['pagination']['from']);
        $this->assertSame(7, $page2['pagination']['to']);
        $this->assertSame(7, $page2['summary']['total_transaksi']);
        $this->assertSame(1790000.0, $page2['summary']['total_nominal']);

        // Cek lampiran_access_url pada transaksi #1 (muncul di hal 2 indeks 0)
        $rowWithLampiran = $page2['rows'][0];
        $this->assertSame($co1Id, $rowWithLampiran['id_cashout']);
        $this->assertTrue($rowWithLampiran['has_lampiran']);
        $this->assertSame('bukti-pln.pdf', $rowWithLampiran['lampiran_name']);
        $this->assertStringContainsString('files/cashout_lampiran/' . $co1Id, (string) $rowWithLampiran['lampiran_access_url']);
        $this->assertStringContainsString('sig=', (string) $rowWithLampiran['lampiran_access_url']);

        // Clamp page melebihi total_pages & per_page < 5 -> clamp ke 5
        $clamped = $this->reportService->getTransaksiListPaginated(['id_proyek' => 10], 99, 2, 9);
        $this->assertSame(5, $clamped['pagination']['per_page']);
        $this->assertSame(2, $clamped['pagination']['page']);
        $this->assertCount(2, $clamped['rows']);

        // Drill-down by id_coa = 102 (2 transaksi: multi-kavling 900k + umum 250k = 1.150.000)
        $byCoa102 = $this->reportService->getTransaksiListPaginated(['id_proyek' => 10, 'id_coa' => 102], 1, 10, 9);
        $this->assertSame(2, $byCoa102['summary']['total_transaksi']);
        $this->assertSame(1150000.0, $byCoa102['summary']['total_nominal']);

        // Drill-down by id_coa = 'none' (historis tanpa COA -> 1 transaksi 150k)
        $byNoCoa = $this->reportService->getTransaksiListPaginated(['id_proyek' => 10, 'id_coa' => 'none'], 1, 10, 9);
        $this->assertSame(1, $byNoCoa['summary']['total_transaksi']);
        $this->assertSame(150000.0, $byNoCoa['summary']['total_nominal']);
        $this->assertSame($histId, $byNoCoa['rows'][0]['id_cashout']);
        $this->assertNull($byNoCoa['rows'][0]['id_coa']);

        // Drill-down by id_kavling = 102 (multi-kavling porsi 300k dari total 900k + direct 130k = 430k!)
        $byKav102 = $this->reportService->getTransaksiListPaginated(['id_proyek' => 10, 'id_kavling' => 102], 1, 10, 9);
        $this->assertSame(2, $byKav102['summary']['total_transaksi']);
        $this->assertSame(430000.0, $byKav102['summary']['total_nominal']);

        $multiRow = null;
        foreach ($byKav102['rows'] as $r) {
            if ($r['id_cashout'] === (int) $co2['data']['id']) {
                $multiRow = $r;
                break;
            }
        }
        $this->assertNotNull($multiRow);
        $this->assertSame(300000.0, $multiRow['nominal_filtered']);
        $this->assertSame(900000.0, $multiRow['total_cashout']);
        $this->assertSame(3, $multiRow['kavling_count']);
        $this->assertStringContainsString('kavling lainnya', $multiRow['kavling_summary']);

        // Filter search
        $bySearch = $this->reportService->getTransaksiListPaginated(['id_proyek' => 10, 'search' => 'PDAM Bekasi'], 1, 10, 9);
        $this->assertSame(1, $bySearch['summary']['total_transaksi']);
        $this->assertSame(900000.0, $bySearch['summary']['total_nominal']);
    }

    private function createSchema(): void
    {
        $this->testDb->query('CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY, nama_proyek TEXT, kode_keuangan TEXT, order_by INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER, nama_cluster TEXT, is_active INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE tipe (id_tipe INTEGER PRIMARY KEY, tipe_rumah TEXT, no_tipe_rumah TEXT)');
        $this->testDb->query('CREATE TABLE konsumen (id_konsumen INTEGER PRIMARY KEY, nama_konsumen TEXT)');
        $this->testDb->query('CREATE TABLE mkdt (id_mkdt INTEGER PRIMARY KEY, id_konsumen INTEGER, status_mkdt TEXT)');
        $this->testDb->query('CREATE TABLE kavling (id_kavling INTEGER PRIMARY KEY, id_mkdt INTEGER, id_jalan INTEGER, id_tipe INTEGER, no_kavling TEXT)');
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
        $this->testDb->query('CREATE TABLE referrals (id INTEGER PRIMARY KEY, id_mkdt_referred INTEGER, id_konsumen_referrer INTEGER, status TEXT)');
        $this->testDb->query('CREATE TABLE referral_bonus_stages (id INTEGER PRIMARY KEY, nama_tahapan TEXT)');
        $this->testDb->query('CREATE TABLE referral_bonuses (id INTEGER PRIMARY KEY, id_referral INTEGER, id_stage INTEGER, status TEXT, nominal_cair_keuangan REAL, tanggal_cair_keuangan TEXT, cair_keuangan_at TEXT, keterangan TEXT)');
    }

    private function seedBaselineData(): void
    {
        $this->testDb->table('proyek')->insert([
            'id_proyek'     => 10,
            'nama_proyek'   => 'Proyek Alpha',
            'kode_keuangan' => 'ALP',
            'order_by'      => 1,
            'deleted_at'    => null,
        ]);
        $this->testDb->table('cluster')->insert([
            'id_cluster'   => 1,
            'id_proyek'    => 10,
            'nama_cluster' => 'Cluster Alpha',
            'is_active'    => 1,
            'deleted_at'   => null,
        ]);
        $this->testDb->table('jalan')->insert([
            'id_jalan'   => 1,
            'id_cluster' => 1,
            'nama_jalan' => 'Blok A',
            'deleted_at' => null,
        ]);
        $this->testDb->table('tipe')->insert([
            'id_tipe'       => 1,
            'tipe_rumah'    => '36/72',
            'no_tipe_rumah' => '36',
        ]);
        $this->testDb->table('konsumen')->insertBatch([
            ['id_konsumen' => 1, 'nama_konsumen' => 'Andi'],
            ['id_konsumen' => 2, 'nama_konsumen' => 'Budi'],
            ['id_konsumen' => 3, 'nama_konsumen' => 'Citra'],
        ]);
        $this->testDb->table('mkdt')->insertBatch([
            ['id_mkdt' => 1, 'id_konsumen' => 1, 'status_mkdt' => 'Akad'],
            ['id_mkdt' => 2, 'id_konsumen' => 2, 'status_mkdt' => 'Akad'],
            ['id_mkdt' => 3, 'id_konsumen' => 3, 'status_mkdt' => 'Proses'],
        ]);
        $this->testDb->table('kavling')->insertBatch([
            ['id_kavling' => 101, 'id_mkdt' => 1, 'id_jalan' => 1, 'id_tipe' => 1, 'no_kavling' => '1'],
            ['id_kavling' => 102, 'id_mkdt' => 2, 'id_jalan' => 1, 'id_tipe' => 1, 'no_kavling' => '2'],
            ['id_kavling' => 103, 'id_mkdt' => 3, 'id_jalan' => 1, 'id_tipe' => 1, 'no_kavling' => '3'],
        ]);
        $this->testDb->table('users')->insertBatch([
            ['id' => 7, 'username' => 'produksi_u', 'name' => 'Staf Produksi'],
            ['id' => 9, 'username' => 'keu_u', 'name' => 'Staf Keuangan'],
        ]);
        $this->testDb->table('list_cashout')->insertBatch([
            ['id' => 1, 'item' => 'Listrik / PLN', 'sort' => 1, 'deleted_at' => null],
            ['id' => 2, 'item' => 'Air & Infrastruktur', 'sort' => 2, 'deleted_at' => null],
            ['id' => 3, 'item' => 'Operasional Proyek', 'sort' => 3, 'deleted_at' => null],
        ]);
        $this->testDb->table('list_bayar_produksi')->insertBatch([
            ['id' => 1, 'item' => 'SLO & NIDI', 'sort' => 1, 'deleted_at' => null],
            ['id' => 2, 'item' => 'KWH', 'sort' => 2, 'deleted_at' => null],
            ['id' => 3, 'item' => 'LPA', 'sort' => 3, 'deleted_at' => null],
        ]);
        $this->testDb->table('coa')->insertBatch([
            ['id' => 100, 'id_proyek' => 10, 'no_akun' => '6000', 'nama_akun' => 'Beban Proyek Header', 'tipe_akun' => 'Beban', 'parent_id' => null, 'level' => 0, 'is_header' => 1, 'is_active' => 1, 'sort_order' => 1],
            ['id' => 101, 'id_proyek' => 10, 'no_akun' => '6101', 'nama_akun' => 'Biaya Listrik PLN', 'tipe_akun' => 'Beban', 'parent_id' => 100, 'level' => 1, 'is_header' => 0, 'is_active' => 1, 'sort_order' => 2],
            ['id' => 102, 'id_proyek' => 10, 'no_akun' => '6102', 'nama_akun' => 'Biaya Air & Infrastruktur', 'tipe_akun' => 'Beban', 'parent_id' => 100, 'level' => 1, 'is_header' => 0, 'is_active' => 1, 'sort_order' => 3],
        ]);
    }
}
