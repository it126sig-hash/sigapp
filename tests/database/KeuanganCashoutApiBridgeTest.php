<?php

use App\Controllers\Api\Keuangan\Cashout\CashoutV2Controller;
use App\Controllers\Api\Keuangan\SumberPembayaranController;
use App\Models\CashoutSubkonDetailModel;
use App\Models\CashoutSubkonModel;
use App\Repositories\AuditTrail\HistoryRepository;
use App\Repositories\Keuangan\Cashout\CashoutKavlingRepo;
use App\Repositories\Keuangan\Cashout\CashoutSubkonRepo;
use App\Repositories\Keuangan\CashoutAlokasiRepository;
use App\Repositories\Keuangan\CashOutRepository;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Keuangan\CoaRepository;
use App\Repositories\Transaksi\KavlingRepository;
use App\Services\AuditTrail\HistoryService;
use App\Services\FileAccessService;
use App\Services\Keuangan\Cashout\CashoutKavlingService;
use App\Services\Keuangan\Cashout\CashoutSubkonService;
use App\Services\Keuangan\CashOutService;
use App\Services\Keuangan\FinanceLedgerService;
use App\Services\Keuangan\SumberPembayaran\ProduksiSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SubkonSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use App\Services\Mkdt\KonsumenService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App as AppConfig;
use Config\Database;
use Config\Services;

final class KeuanganCashoutApiBridgeTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private CashOutRepository $cashoutRepo;
    private CashoutAlokasiRepository $alokasiRepo;
    private CashoutSourceRepository $sourceRepo;
    private CoaRepository $coaRepo;
    private FinanceLedgerService $ledgerService;
    private SumberPembayaranService $sumberService;
    private CashOutService $cashoutService;
    private CashoutKavlingService $kavlingService;
    private CashoutSubkonService $subkonService;

    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('site_url')) {
            helper('url');
        }

        Services::resetSingle('response');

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
        $this->ledgerService = new FinanceLedgerService($this->testDb);

        $this->sumberService = new SumberPembayaranService(
            [
                new ProduksiSourceAdapter($this->testDb),
                new SubkonSourceAdapter($this->testDb),
            ],
            $this->sourceRepo,
            null,
            $this->testDb
        );

        $notifMock = $this->createMock(NotifikasiService::class);
        $notifMock->method('tambah_notif')->willReturn(1);

        $historyService = new HistoryService(new HistoryRepository($this->testDb));
        $subkonRepo     = new CashoutSubkonRepo($this->testDb, $historyService, $this->sourceRepo);

        $this->subkonService = new CashoutSubkonService(
            $notifMock,
            $subkonRepo,
            new KavlingRepository($this->testDb),
            $this->testDb,
            $this->sourceRepo
        );

        $konsumenMock = $this->createMock(KonsumenService::class);
        $konsumenMock->method('getKonsumenTransaksi')->willReturn((object) [
            'id_mkdt'       => 1,
            'nama_konsumen' => 'Andi',
        ]);
        $konsumenMock->method('getByIDKavling')->willReturn(null);

        $this->cashoutService = new CashOutService(
            $this->cashoutRepo,
            $konsumenMock,
            $this->testDb,
            $notifMock,
            $this->alokasiRepo,
            $this->sourceRepo,
            $this->coaRepo,
            $this->ledgerService,
            $this->sumberService,
            new FileAccessService($this->testDb),
            null,
            $this->subkonService
        );

        $this->kavlingService = new CashoutKavlingService(
            new CashoutKavlingRepo($this->testDb),
            $this->testDb,
            null,
            null,
            new FileAccessService($this->testDb)
        );
    }

    protected function tearDown(): void
    {
        Services::resetSingle('response');
        $this->testDb->close();
        parent::tearDown();
    }

    public function testCashoutKavlingRawPaginationAndDomainProjectionWithLegacyCompat(): void
    {
        // Save a Cashout V2 with lampiran to verify detail-list Signed URL as well
        $saved = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'id_coa_kas'      => 102,
            'tanggal_bayar'   => '2026-11-28',
            'total'           => 250000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'penerima'        => 'PLN',
            'keterangan'      => 'Pasang KWH Kavling 101',
        ], null, 9);
        $this->assertTrue($saved['success']);
        $cashoutId = (int) $saved['data']['id'];
        $this->testDb->table('cashout')->where('id', $cashoutId)->update([
            'lampiran_path' => 'cashout/2026/11/kwh.pdf',
            'lampiran_name' => 'kwh.pdf',
        ]);

        // 1. Raw pagination page=1, per_page=2 over 3 kavlings
        $page1 = $this->kavlingService->getDataTablesRaw([
            'id_proyek' => 10,
            'page'      => 1,
            'per_page'  => 2,
        ]);

        $this->assertCount(2, $page1['items']);
        $this->assertSame(1, $page1['meta']['page']);
        $this->assertSame(2, $page1['meta']['per_page']);
        $this->assertSame(3, $page1['meta']['total']);
        $this->assertSame(2, $page1['meta']['total_pages']);

        // Domain formatting & tipe priority check:
        // Kavling 101: hargajual id_tipe=2 -> Tipe 45 (overrides kavling.id_tipe=1 & tipe_manual='Manual 1')
        // Kavling 102: no hargajual -> kavling.id_tipe=1 -> Tipe 36
        $this->assertSame('Blok A No 1', $page1['items'][0]['kavling_label']);
        $this->assertSame('Tipe 45', $page1['items'][0]['nama_tipe']);
        $this->assertSame('Blok A No 2', $page1['items'][1]['kavling_label']);
        $this->assertSame('Tipe 36', $page1['items'][1]['nama_tipe']);

        // Page 2 -> Kavling 103: fallback to tipe_manual='Custom 60'
        $page2 = $this->kavlingService->getDataTablesRaw([
            'id_proyek' => 10,
            'page'      => 2,
            'per_page'  => 2,
        ]);
        $this->assertCount(1, $page2['items']);
        $this->assertSame('Blok A No 3', $page2['items'][0]['kavling_label']);
        $this->assertSame('Custom 60', $page2['items'][0]['nama_tipe']);

        // 2. Detail list Signed URL check
        $detail = $this->kavlingService->getDetailList(101, 9, true);
        $this->assertSame('success', $detail['status']);
        $this->assertNotEmpty($detail['data']);
        $firstDetail = $detail['data'][0];
        $this->assertTrue($firstDetail['has_lampiran']);
        $this->assertStringContainsString('expires=', (string) $firstDetail['lampiran_access_url']);
        $this->assertStringContainsString('uid=9', (string) $firstDetail['lampiran_access_url']);
        $this->assertStringContainsString('sig=', (string) $firstDetail['lampiran_access_url']);

        // 3. Legacy DataTables output untouched (when called without format=raw)
        $legacy = $this->kavlingService->getDataTables([
            'id_proyek' => 10,
            'draw'      => 3,
            'start'     => 0,
            'length'    => 2,
        ]);
        $this->assertSame(3, $legacy['draw']);
        $this->assertSame(3, $legacy['recordsTotal']);
        $this->assertCount(2, $legacy['data']);
        $this->assertIsString($legacy['data'][0][0]);
        $this->assertStringContainsString('btn-ck-detail', $legacy['data'][0][0]);
    }

    public function testCashoutSubkonRawPaginationAndSignedUrlWithLegacyCompat(): void
    {
        $this->seedThreeSubkonContracts();

        // 1. Raw pagination page=1, per_page=2
        $page1 = $this->subkonService->getDataTablesRaw([
            'id_proyek' => 10,
            'page'      => 1,
            'per_page'  => 2,
        ], 9);

        $this->assertCount(2, $page1['items']);
        $this->assertSame(1, $page1['meta']['page']);
        $this->assertSame(2, $page1['meta']['per_page']);
        $this->assertSame(3, $page1['meta']['total']);
        $this->assertSame(2, $page1['meta']['total_pages']);

        // Signed URL verification on cashout_subkon
        $itemWithFile = null;
        foreach ($page1['items'] as $item) {
            if (! empty($item['has_file_surat'])) {
                $itemWithFile = $item;
                break;
            }
        }
        $this->assertNotNull($itemWithFile);
        $this->assertStringContainsString('/files/cashout_subkon/', (string) $itemWithFile['file_surat_access_url']);
        $this->assertStringContainsString('expires=', (string) $itemWithFile['file_surat_access_url']);
        $this->assertStringContainsString('uid=9', (string) $itemWithFile['file_surat_access_url']);
        $this->assertStringContainsString('sig=', (string) $itemWithFile['file_surat_access_url']);
        $this->assertStringContainsString('download=1', (string) $itemWithFile['file_surat_download_url']);

        // Kavling label & tipe priority on selected_kavlings
        $page2 = $this->subkonService->getDataTablesRaw([
            'id_proyek' => 10,
            'page'      => 2,
            'per_page'  => 2,
        ], 9);
        $this->assertCount(1, $page2['items']);

        $allItems = array_merge($page1['items'], $page2['items']);
        $byId     = [];
        foreach ($allItems as $it) {
            $byId[(int) $it['id_cashout_subkon']] = $it;
        }
        $this->assertSame('Blok A No 1', $byId[1]['selected_kavlings'][0]['kavling_label']);
        $this->assertSame('Tipe 45', $byId[1]['selected_kavlings'][0]['nama_tipe']);
        $this->assertSame('Blok A No 3', $byId[3]['selected_kavlings'][0]['kavling_label']);
        $this->assertSame('Custom 60', $byId[3]['selected_kavlings'][0]['nama_tipe']);

        // 2. Legacy DataTables remains intact
        $legacy = $this->subkonService->getDataTables([
            'id_proyek' => 10,
            'draw'      => 2,
            'start'     => 0,
            'length'    => 2,
        ]);
        $this->assertSame(2, $legacy['draw']);
        $this->assertSame(3, $legacy['recordsTotal']);
        $this->assertCount(2, $legacy['data']);
        $this->assertStringContainsString('btn-cashout-subkon-detail', $legacy['data'][0][0]);
    }

    public function testCashoutV2OptionalPaginationPreservesAggregateSummaryAllocationMetaAndLegacyBehavior(): void
    {
        $this->seedThreeCashoutV2Transactions();

        // 1. WITHOUT page/per_page -> full rows, full summary, NO pagination/meta keys (Zero-Downtime legacy compat)
        $unpaginated = $this->cashoutService->getListV2(['id_proyek' => 10, 'status' => 'paid'], 9);
        $this->assertCount(3, $unpaginated['rows']);
        $this->assertSame(3, $unpaginated['summary']['total_count']);
        $this->assertSame(3, $unpaginated['summary']['paid_count']);
        $this->assertSame(600000.0, $unpaginated['summary']['total_nominal_paid']);
        $this->assertArrayNotHasKey('pagination', $unpaginated);
        $this->assertArrayNotHasKey('meta', $unpaginated);

        // Verify allocations kavling projection & tipe priority on allocations:
        // Transactions ordered by tanggal_bayar DESC, id DESC -> tx3 (kav 103), tx2 (kav 102), tx1 (kav 101)
        $tx1 = $unpaginated['rows'][2];
        $tx2 = $unpaginated['rows'][1];
        $tx3 = $unpaginated['rows'][0];
        $this->assertSame('Blok A No 1', $tx1['allocations'][0]['kavling_label']);
        $this->assertSame('Tipe 45', $tx1['allocations'][0]['nama_tipe']);
        $this->assertSame('Blok A No 2', $tx2['allocations'][0]['kavling_label']);
        $this->assertSame('Tipe 36', $tx2['allocations'][0]['nama_tipe']);
        $this->assertSame('Blok A No 3', $tx3['allocations'][0]['kavling_label']);
        $this->assertSame('Custom 60', $tx3['allocations'][0]['nama_tipe']);

        // Detail V2 also includes enriched allocations
        $detail1 = $this->cashoutService->getDetailV2((int) $tx1['id'], 9);
        $this->assertNotNull($detail1);
        $this->assertSame('Blok A No 1', $detail1['allocations'][0]['kavling_label']);
        $this->assertSame('Tipe 45', $detail1['allocations'][0]['nama_tipe']);

        // 2. WITH page=1, per_page=2 -> 2 rows, FULL summary across all 3 rows, pagination + meta
        $page1 = $this->cashoutService->getListV2([
            'id_proyek' => 10,
            'status'    => 'paid',
            'page'      => 1,
            'per_page'  => 2,
        ], 9);

        $this->assertCount(2, $page1['rows']);
        $this->assertSame(3, $page1['summary']['total_count']);
        $this->assertSame(3, $page1['summary']['paid_count']);
        $this->assertSame(600000.0, $page1['summary']['total_nominal_paid']);
        $this->assertSame([
            'page'        => 1,
            'per_page'    => 2,
            'total'       => 3,
            'total_items' => 3,
            'total_pages' => 2,
            'from'        => 1,
            'to'          => 2,
        ], $page1['pagination']);
        $this->assertSame($page1['pagination'], $page1['meta']);

        // 3. Page 2 -> remaining 1 row, summary still 3 / 600000.0
        $page2 = $this->cashoutService->getListV2([
            'id_proyek' => 10,
            'status'    => 'paid',
            'page'      => 2,
            'per_page'  => 2,
        ], 9);
        $this->assertCount(1, $page2['rows']);
        $this->assertSame(3, $page2['summary']['total_count']);
        $this->assertSame(600000.0, $page2['summary']['total_nominal_paid']);
        $this->assertSame(2, $page2['pagination']['page']);
        $this->assertSame(3, $page2['pagination']['from']);
        $this->assertSame(3, $page2['pagination']['to']);

        // 4. Out-of-range page & clamping check (per_page=999 -> 200, page=0 -> 1)
        $clamped = $this->cashoutService->getListV2([
            'id_proyek' => 10,
            'status'    => 'paid',
            'page'      => 0,
            'per_page'  => 999,
        ], 9);
        $this->assertSame(1, $clamped['pagination']['page']);
        $this->assertSame(200, $clamped['pagination']['per_page']);
        $this->assertCount(3, $clamped['rows']);

        $emptyPage = $this->cashoutService->getListV2([
            'id_proyek' => 10,
            'status'    => 'paid',
            'page'      => 5,
            'per_page'  => 2,
        ], 9);
        $this->assertCount(0, $emptyPage['rows']);
        $this->assertSame(3, $emptyPage['summary']['total_count']);
        $this->assertSame(5, $emptyPage['pagination']['page']);
        $this->assertSame(0, $emptyPage['pagination']['from']);
        $this->assertSame(0, $emptyPage['pagination']['to']);
        $this->assertSame($emptyPage['pagination'], $emptyPage['meta']);

        // 5. Controller HTTP JSON contract test (CashoutV2Controller::list)
        $activeMock = $this->createMock(ActiveProyekService::class);
        $activeMock->method('resolveAndGet')->willReturn((object) ['id_proyek' => 10]);

        $controller = $this->makeCashoutV2Controller($this->cashoutService, $activeMock, [
            'id_proyek' => 10,
            'status'    => 'paid',
            'page'      => 1,
            'per_page'  => 2,
        ]);
        $res  = $controller->list();
        $json = json_decode((string) $res->getBody(), true);
        $this->assertTrue($json['success']);
        $this->assertCount(2, $json['data']['rows']);
        $this->assertSame(3, $json['data']['summary']['total_count']);
        $this->assertSame(2, $json['data']['pagination']['total_pages']);
    }

    public function testSumberPembayaranOptionalPaginationPreservesAggregateSummaryAndLegacyBehavior(): void
    {
        $this->seedThreeProduksiSources();

        // 1. WITHOUT page/per_page -> full rows, full summary, NO pagination/meta (CashoutReportService & JS legacy compat)
        $unpaginated = $this->sumberService->listSources(['id_proyek' => 10]);
        $this->assertCount(3, $unpaginated['rows']);
        $this->assertSame(3, $unpaginated['summary']['total_count']);
        $this->assertSame(6000000.0, $unpaginated['summary']['total_nominal']);
        $this->assertSame(3, $unpaginated['summary']['belum_count']);
        $this->assertArrayNotHasKey('pagination', $unpaginated);
        $this->assertArrayNotHasKey('meta', $unpaginated);

        // 2. WITH page=1, per_page=2 -> 2 rows, FULL summary across all 3 rows, pagination + meta
        $page1 = $this->sumberService->listSources([
            'id_proyek' => 10,
            'page'      => 1,
            'per_page'  => 2,
        ]);
        $this->assertCount(2, $page1['rows']);
        $this->assertSame(3, $page1['summary']['total_count']);
        $this->assertSame(6000000.0, $page1['summary']['total_nominal']);
        $this->assertSame(3, $page1['summary']['belum_count']);
        $this->assertSame([
            'page'        => 1,
            'per_page'    => 2,
            'total'       => 3,
            'total_items' => 3,
            'total_pages' => 2,
            'from'        => 1,
            'to'          => 2,
        ], $page1['pagination']);
        $this->assertSame($page1['pagination'], $page1['meta']);

        // 3. Page 2 -> 1 row, summary still reflects all 3 rows
        $page2 = $this->sumberService->listSources([
            'id_proyek' => 10,
            'page'      => 2,
            'per_page'  => 2,
        ]);
        $this->assertCount(1, $page2['rows']);
        $this->assertSame(3, $page2['summary']['total_count']);
        $this->assertSame(6000000.0, $page2['summary']['total_nominal']);
        $this->assertSame(2, $page2['pagination']['page']);
        $this->assertSame(3, $page2['pagination']['from']);
        $this->assertSame(3, $page2['pagination']['to']);

        // 4. Clamping check (page=-2 -> 1, per_page=500 -> 200)
        $clamped = $this->sumberService->listSources([
            'id_proyek' => 10,
            'page'      => -2,
            'per_page'  => 500,
        ]);
        $this->assertSame(1, $clamped['pagination']['page']);
        $this->assertSame(200, $clamped['pagination']['per_page']);
        $this->assertCount(3, $clamped['rows']);

        // 5. Controller HTTP JSON contract test (SumberPembayaranController::list)
        $activeMock = $this->createMock(ActiveProyekService::class);
        $activeMock->method('resolveAndGet')->willReturn((object) ['id_proyek' => 10]);

        $controller = $this->makeSumberController($this->sumberService, $activeMock, [
            'id_proyek' => 10,
            'page'      => 2,
            'per_page'  => 2,
        ]);
        $res  = $controller->list();
        $json = json_decode((string) $res->getBody(), true);
        $this->assertTrue($json['success']);
        $this->assertCount(1, $json['data']['rows']);
        $this->assertSame(3, $json['data']['summary']['total_count']);
        $this->assertSame(2, $json['data']['pagination']['page']);
    }

    private function makeCashoutV2Controller(
        CashOutService $service,
        ActiveProyekService $activeProyek,
        array $queryParams
    ): CashoutV2Controller {
        $controller = new class($service, $activeProyek) extends CashoutV2Controller {
            protected function ensureMenuAccess(string|array $menuUrls): ?ResponseInterface
            {
                return null;
            }
        };

        $request = new IncomingRequest(
            new AppConfig(),
            new URI('http://localhost/api/keuangan/cashout-v2/list?' . http_build_query($queryParams)),
            null,
            new UserAgent()
        );
        $request->setMethod('GET');
        $request->setGlobal('get', $queryParams);

        $controller->initController($request, Services::response(config('App'), false), Services::logger());

        return $controller;
    }

    private function makeSumberController(
        SumberPembayaranService $service,
        ActiveProyekService $activeProyek,
        array $queryParams
    ): SumberPembayaranController {
        $controller = new class($service, $activeProyek) extends SumberPembayaranController {
            protected function ensureMenuAccess(string|array $menuUrls): ?ResponseInterface
            {
                return null;
            }
        };

        $request = new IncomingRequest(
            new AppConfig(),
            new URI('http://localhost/api/keuangan/sumber-pembayaran/list?' . http_build_query($queryParams)),
            null,
            new UserAgent()
        );
        $request->setMethod('GET');
        $request->setGlobal('get', $queryParams);

        $controller->initController($request, Services::response(config('App'), false), Services::logger());

        return $controller;
    }

    private function seedThreeCashoutV2Transactions(): void
    {
        $items = [
            ['kavling' => 101, 'tanggal' => '2026-11-20', 'total' => 100000, 'ket' => 'Bayar 1'],
            ['kavling' => 102, 'tanggal' => '2026-11-21', 'total' => 200000, 'ket' => 'Bayar 2'],
            ['kavling' => 103, 'tanggal' => '2026-11-22', 'total' => 300000, 'ket' => 'Bayar 3'],
        ];

        foreach ($items as $item) {
            $res = $this->cashoutService->saveCashOutV2([
                'id_proyek'       => 10,
                'id_item_cashout' => 1,
                'id_coa'          => 101,
                'id_coa_kas'      => 102,
                'tanggal_bayar'   => $item['tanggal'],
                'total'           => $item['total'],
                'target_type'     => 'kavling',
                'kavling_ids'     => [$item['kavling']],
                'penerima'        => 'Vendor A',
                'keterangan'      => $item['ket'],
            ], null, 9);
            $this->assertTrue($res['success']);
        }
    }

    private function seedThreeProduksiSources(): void
    {
        $this->testDb->table('bayar_produksi')->insertBatch([
            [
                'id'               => 1001,
                'id_kavling'       => 101,
                'id_item_produksi' => 1,
                'nominal'          => 1000000,
                'tanggal_bayar'    => '2026-11-20',
                'keterangan'       => 'Prod 1',
                'add_by'           => 9,
                'created_at'       => '2026-11-20 10:00:00',
            ],
            [
                'id'               => 1002,
                'id_kavling'       => 102,
                'id_item_produksi' => 1,
                'nominal'          => 2000000,
                'tanggal_bayar'    => '2026-11-21',
                'keterangan'       => 'Prod 2',
                'add_by'           => 9,
                'created_at'       => '2026-11-21 10:00:00',
            ],
            [
                'id'               => 1003,
                'id_kavling'       => 103,
                'id_item_produksi' => 1,
                'nominal'          => 3000000,
                'tanggal_bayar'    => '2026-11-22',
                'keterangan'       => 'Prod 3',
                'add_by'           => 9,
                'created_at'       => '2026-11-22 10:00:00',
            ],
        ]);
    }

    private function seedThreeSubkonContracts(): void
    {
        $this->testDb->table('cashout_subkon')->insertBatch([
            [
                'id_cashout_subkon' => 1,
                'id_subkon'         => 1,
                'total_nominal'     => 5000000,
                'nomor_surat'       => 'SPK-001',
                'tanggal_surat'     => '2026-11-01',
                'file_surat'        => 'cashout_subkon/spk-001.pdf',
                'status'            => CashoutSubkonModel::STATUS_BERJALAN,
                'created_at'        => '2026-11-01 09:00:00',
            ],
            [
                'id_cashout_subkon' => 2,
                'id_subkon'         => 1,
                'total_nominal'     => 6000000,
                'nomor_surat'       => 'SPK-002',
                'tanggal_surat'     => '2026-11-02',
                'file_surat'        => null,
                'status'            => CashoutSubkonModel::STATUS_BERJALAN,
                'created_at'        => '2026-11-02 09:00:00',
            ],
            [
                'id_cashout_subkon' => 3,
                'id_subkon'         => 1,
                'total_nominal'     => 7000000,
                'nomor_surat'       => 'SPK-003',
                'tanggal_surat'     => '2026-11-03',
                'file_surat'        => 'cashout_subkon/spk-003.pdf',
                'status'            => CashoutSubkonModel::STATUS_BERJALAN,
                'created_at'        => '2026-11-03 09:00:00',
            ],
        ]);

        $this->testDb->table('cashout_subkon_kavling')->insertBatch([
            ['id_cashout_subkon' => 1, 'id_kavling' => 101],
            ['id_cashout_subkon' => 2, 'id_kavling' => 102],
            ['id_cashout_subkon' => 3, 'id_kavling' => 103],
        ]);

        $this->testDb->table('cashout_subkon_detail')->insertBatch([
            [
                'id_cashout_subkon_detail' => 11,
                'id_cashout_subkon'        => 1,
                'nominal'                  => 5000000,
                'status'                   => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'is_paid'                  => 0,
            ],
            [
                'id_cashout_subkon_detail' => 12,
                'id_cashout_subkon'        => 2,
                'nominal'                  => 6000000,
                'status'                   => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'is_paid'                  => 0,
            ],
            [
                'id_cashout_subkon_detail' => 13,
                'id_cashout_subkon'        => 3,
                'nominal'                  => 7000000,
                'status'                   => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'is_paid'                  => 0,
            ],
        ]);
    }

    private function createSchema(): void
    {
        $this->testDb->query('CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY, nama_proyek TEXT, kode_keuangan TEXT, order_by INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER, nama_cluster TEXT, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE tipe (id_tipe INTEGER PRIMARY KEY, tipe_rumah TEXT, no_tipe_rumah TEXT, lt REAL, lb REAL)');
        $this->testDb->query('CREATE TABLE hargajual (id INTEGER PRIMARY KEY, id_tipe TEXT)');
        $this->testDb->query('CREATE TABLE konsumen (id_konsumen INTEGER PRIMARY KEY, nama_konsumen TEXT)');
        $this->testDb->query('CREATE TABLE mkdt (id_mkdt INTEGER PRIMARY KEY, id_konsumen INTEGER, id_hargajual INTEGER, status_mkdt TEXT)');
        $this->testDb->query('CREATE TABLE kavling (id_kavling INTEGER PRIMARY KEY, id_mkdt INTEGER, id_jalan INTEGER, id_tipe INTEGER, harga_akhir INTEGER, tipe_manual TEXT, luas_tanah REAL, no_kavling TEXT)');
        $this->testDb->query('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, name TEXT)');
        $this->testDb->query('CREATE TABLE auth_groups_users (group_id INTEGER, user_id INTEGER)');
        $this->testDb->query('CREATE TABLE list_cashout (id INTEGER PRIMARY KEY, item TEXT, sort INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE coa (id INTEGER PRIMARY KEY, id_proyek INTEGER, no_akun TEXT, nama_akun TEXT, tipe_akun TEXT, parent_id INTEGER, level INTEGER, is_header INTEGER DEFAULT 0, is_active INTEGER DEFAULT 1, sort_order INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE coa_item_default (id INTEGER PRIMARY KEY AUTOINCREMENT, id_item_cashout INTEGER, id_proyek INTEGER, id_coa INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE cashout (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_item_cashout INTEGER,
            id_kavling INTEGER,
            nominal REAL,
            tanggal_bayar TEXT,
            keterangan TEXT,
            no_voucher TEXT,
            id_proyek INTEGER,
            total REAL,
            id_coa INTEGER,
            coa_no_akun TEXT,
            coa_nama_akun TEXT,
            id_coa_kas INTEGER,
            penerima TEXT,
            lampiran_path TEXT,
            lampiran_name TEXT,
            status TEXT,
            void_reason TEXT,
            void_at TEXT,
            void_by INTEGER,
            is_deleted INTEGER DEFAULT 0,
            deleted_at TEXT,
            deleted_by INTEGER,
            add_by INTEGER,
            edit_by INTEGER,
            created_at TEXT,
            updated_at TEXT
        )');
        $this->testDb->query('CREATE TABLE cashout_alokasi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_cashout INTEGER,
            target_type TEXT,
            id_kavling INTEGER,
            nominal REAL,
            allocation_type TEXT,
            created_at TEXT,
            updated_at TEXT
        )');
        $this->testDb->query('CREATE TABLE cashout_source (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_cashout INTEGER,
            source_type TEXT,
            source_id INTEGER,
            nominal_covered REAL,
            nominal_snapshot REAL,
            id_spp INTEGER,
            add_by INTEGER,
            created_at TEXT
        )');
        $this->testDb->query('CREATE TABLE finance_ledger (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_proyek INTEGER,
            id_mkdt INTEGER,
            id_kavling INTEGER,
            id_coa INTEGER,
            coa_no_akun TEXT,
            coa_nama_akun TEXT,
            direction TEXT,
            source_type TEXT,
            source_id INTEGER,
            source_detail_id INTEGER,
            nominal REAL,
            tanggal_transaksi TEXT,
            label TEXT,
            keterangan TEXT,
            status TEXT DEFAULT "active",
            is_deleted INTEGER DEFAULT 0,
            created_at TEXT,
            updated_at TEXT,
            deleted_at TEXT,
            add_by INTEGER,
            edit_by INTEGER,
            deleted_by INTEGER
        )');
        $this->testDb->query('CREATE TABLE list_bayar_produksi (id INTEGER PRIMARY KEY, item TEXT, sort INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE bayar_produksi (
            id INTEGER PRIMARY KEY,
            id_kavling INTEGER,
            id_item_produksi INTEGER,
            nominal REAL,
            tanggal_bayar TEXT,
            keterangan TEXT,
            add_by INTEGER,
            created_at TEXT
        )');
        $this->testDb->query('CREATE TABLE subkon (id INTEGER PRIMARY KEY, nama_subkon TEXT, hp1_subkon TEXT, hp2_subkon TEXT, alamat_subkon TEXT, is_deleted INTEGER DEFAULT 0)');
        $this->testDb->query('CREATE TABLE cashout_subkon (
            id_cashout_subkon INTEGER PRIMARY KEY AUTOINCREMENT,
            id_subkon INTEGER,
            total_nominal REAL,
            nomor_surat TEXT,
            file_surat TEXT,
            tanggal_surat TEXT,
            keterangan TEXT,
            status INTEGER DEFAULT 0,
            closed_reason TEXT,
            closed_at TEXT,
            closed_by INTEGER,
            replaced_from_id INTEGER,
            keuangan_diperiksa_by INTEGER,
            keuangan_diperiksa_at TEXT,
            add_by INTEGER,
            edit_by INTEGER,
            created_at TEXT,
            updated_at TEXT
        )');
        $this->testDb->query('CREATE TABLE cashout_subkon_kavling (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout_subkon INTEGER, id_kavling INTEGER)');
        $this->testDb->query('CREATE TABLE cashout_subkon_detail (
            id_cashout_subkon_detail INTEGER PRIMARY KEY AUTOINCREMENT,
            id_cashout_subkon INTEGER,
            berita_acara TEXT,
            persentase REAL,
            nominal REAL,
            tanggal_jatuh_tempo TEXT,
            status INTEGER DEFAULT 0,
            spp_no TEXT,
            spp_tgl TEXT,
            spp_add_by INTEGER,
            spp_created_at TEXT,
            pengajuan_cair_tgl TEXT,
            pengajuan_cari_add_by INTEGER,
            pengajuan_cari_tgl_rencana_cair TEXT,
            pengajuan_cair_created_at TEXT,
            cek_no TEXT,
            cek_tgl TEXT,
            cek_add_by INTEGER,
            cek_created_at TEXT,
            is_paid INTEGER DEFAULT 0,
            paid_at TEXT,
            paid_by INTEGER,
            keterangan TEXT,
            created_at TEXT,
            updated_at TEXT
        )');
        $this->testDb->query('CREATE TABLE cashout_subkon_detail_allocation (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout_subkon_detail INTEGER, id_cashout_subkon INTEGER, id_kavling INTEGER, nominal REAL, allocation_type TEXT, created_at TEXT, add_by INTEGER, updated_at TEXT, edit_by INTEGER)');
        $this->testDb->query('CREATE TABLE history_log (id INTEGER PRIMARY KEY AUTOINCREMENT, module TEXT, reference_type TEXT, reference_id INTEGER, id_proyek INTEGER, id_kavling INTEGER, action TEXT, summary TEXT, old_data TEXT, new_data TEXT, metadata TEXT, add_by INTEGER, created_at TEXT)');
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
            'deleted_at'   => null,
        ]);
        $this->testDb->table('jalan')->insert([
            'id_jalan'   => 1,
            'id_cluster' => 1,
            'nama_jalan' => 'Blok A',
            'deleted_at' => null,
        ]);
        $this->testDb->table('tipe')->insertBatch([
            ['id_tipe' => 1, 'tipe_rumah' => 'Tipe 36', 'no_tipe_rumah' => '36', 'lt' => 72, 'lb' => 36],
            ['id_tipe' => 2, 'tipe_rumah' => 'Tipe 45', 'no_tipe_rumah' => '45', 'lt' => 90, 'lb' => 45],
        ]);
        $this->testDb->table('hargajual')->insert([
            'id'      => 50,
            'id_tipe' => '2',
        ]);
        $this->testDb->table('konsumen')->insert([
            'id_konsumen'   => 1,
            'nama_konsumen' => 'Andi',
        ]);
        $this->testDb->table('mkdt')->insert([
            'id_mkdt'      => 1,
            'id_konsumen'  => 1,
            'id_hargajual' => 50,
            'status_mkdt'  => 'Akad',
        ]);
        $this->testDb->table('kavling')->insertBatch([
            // Kavling 101: has hargajual -> Tipe 45 (overrides tipe 1 & tipe_manual)
            [
                'id_kavling'  => 101,
                'id_mkdt'     => 1,
                'id_jalan'    => 1,
                'id_tipe'     => 1,
                'harga_akhir' => 50,
                'tipe_manual' => 'Manual 1',
                'luas_tanah'  => 90,
                'no_kavling'  => '1',
            ],
            // Kavling 102: no hargajual -> kavling.id_tipe=1 -> Tipe 36
            [
                'id_kavling'  => 102,
                'id_mkdt'     => null,
                'id_jalan'    => 1,
                'id_tipe'     => 1,
                'harga_akhir' => null,
                'tipe_manual' => 'Manual 2',
                'luas_tanah'  => 72,
                'no_kavling'  => '2',
            ],
            // Kavling 103: no hargajual, no id_tipe -> tipe_manual -> Custom 60
            [
                'id_kavling'  => 103,
                'id_mkdt'     => null,
                'id_jalan'    => 1,
                'id_tipe'     => null,
                'harga_akhir' => null,
                'tipe_manual' => 'Custom 60',
                'luas_tanah'  => 120,
                'no_kavling'  => '3',
            ],
        ]);
        $this->testDb->table('users')->insert([
            'id'       => 9,
            'username' => 'keu_user',
            'name'     => 'Keuangan User',
        ]);
        $this->testDb->table('auth_groups_users')->insert([
            'group_id' => 3,
            'user_id'  => 9,
        ]);
        $this->testDb->table('list_cashout')->insert([
            'id'         => 1,
            'item'       => 'Listrik / KWH',
            'sort'       => 1,
            'deleted_at' => null,
        ]);
        $this->testDb->table('coa')->insertBatch([
            [
                'id'         => 101,
                'id_proyek'  => 10,
                'no_akun'    => '5101',
                'nama_akun'  => 'Biaya Proyek',
                'tipe_akun'  => 'Beban',
                'level'      => 3,
                'parent_id'  => null,
                'is_header'  => 0,
                'is_active'  => 1,
                'deleted_at' => null,
            ],
            [
                'id'         => 102,
                'id_proyek'  => 10,
                'no_akun'    => '1101',
                'nama_akun'  => 'Kas Proyek',
                'tipe_akun'  => 'Kas/Bank',
                'level'      => 3,
                'parent_id'  => null,
                'is_header'  => 0,
                'is_active'  => 1,
                'deleted_at' => null,
            ],
        ]);
        $this->testDb->table('list_bayar_produksi')->insert([
            'id'         => 1,
            'item'       => 'Material Bangunan',
            'sort'       => 1,
            'deleted_at' => null,
        ]);
        $this->testDb->table('subkon')->insert([
            'id'          => 1,
            'nama_subkon' => 'CV Jaya Konstruksi',
            'is_deleted'  => 0,
        ]);
    }
}
