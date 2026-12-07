<?php

use App\Controllers\Api\Siteplan\KalendarController;
use App\Controllers\Api\Siteplan\TargetController;
use App\Controllers\Api\Siteplan\TargetKerjaController;
use App\Data\NotificationAudience;
use App\Data\NotificationData;
use App\Models\TargetSiteplanHistoryModel;
use App\Models\TargetSiteplanKavlingModel;
use App\Models\TargetSiteplanModel;
use App\Models\TargetSiteplanRequestModel;
use App\Repositories\AuditTrail\HistoryRepository;
use App\Repositories\Siteplan\KalendarRepository;
use App\Repositories\Siteplan\TargetKerjaRepository;
use App\Repositories\Siteplan\TargetSiteplanRepository;
use App\Services\AuditTrail\HistoryService as ModularHistoryService;
use App\Services\HistoryService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Siteplan\KalendarService;
use App\Services\Siteplan\TargetKerjaService;
use App\Services\Siteplan\TargetSiteplanService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Services;

final class SiteplanPhase34ApiBridgeTest extends CIUnitTestCase
{
    private BaseConnection $conn;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_GET     = [];
        $_POST    = [];
        Services::resetSingle('response');
        Services::resetSingle('validation');
        Services::resetSingle('session');
        Services::resetSingle('authentication');
        Services::resetSingle('authorization');

        $this->conn = Database::connect();
        $this->resetSchema();
        $this->seedFixtures();
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_GET     = [];
        $_POST    = [];
        Services::resetSingle('response');
        Services::resetSingle('validation');
        Services::resetSingle('session');
        Services::resetSingle('authentication');
        Services::resetSingle('authorization');
        parent::tearDown();
    }

    public function testTargetKerjaListSupportsOptionalPaginationAndPreservesLegacyPayload(): void
    {
        $this->actAs(10);

        $activeProyek = $this->createMock(ActiveProyekService::class);
        $activeProyek->method('getActiveId')->willReturn(1);
        $activeProyek->method('userCanAccess')->with(1, 10)->willReturn(true);

        $service = $this->buildTargetKerjaService();

        // Seed 3 target kerja aktif + 1 selesai
        foreach ([
            ['nama_target' => 'Target 1', 'tanggal_target' => '2026-12-05', 'urgensi' => 'normal', 'status' => 'aktif'],
            ['nama_target' => 'Target 2', 'tanggal_target' => '2026-12-06', 'urgensi' => 'urgent', 'status' => 'aktif'],
            ['nama_target' => 'Target 3', 'tanggal_target' => '2026-12-07', 'urgensi' => 'tinggi', 'status' => 'aktif'],
            ['nama_target' => 'Target Selesai', 'tanggal_target' => '2026-12-01', 'urgensi' => 'rendah', 'status' => 'selesai'],
        ] as $idx => $row) {
            $created = $service->save([
                'id_proyek'      => 1,
                'nama_target'    => $row['nama_target'],
                'tanggal_target' => $row['tanggal_target'],
                'urgensi'        => $row['urgensi'],
                'status'         => $row['status'],
                'kavling_ids'    => [101],
                'pic_user_ids'   => [10],
            ], 10);
            $this->assertGreaterThan(0, $created['id']);
        }

        // 1. Legacy call without page/per_page returns ALL matching items & NO meta key
        $legacyResp = $this->buildTargetKerjaController(
            $service,
            $activeProyek,
            $this->request('api/target-kerja/list', ['id_proyek' => 1, 'status' => 'aktif'], 'GET')
        )->list();
        $legacyBody = $this->decodeJson($legacyResp);

        $this->assertSame(200, $legacyResp->getStatusCode());
        $this->assertTrue($legacyBody['success']);
        $this->assertCount(3, $legacyBody['data']['items']);
        $this->assertSame(3, $legacyBody['data']['counts']['aktif']);
        $this->assertSame(1, $legacyBody['data']['counts']['selesai']);
        $this->assertArrayNotHasKey('meta', $legacyBody['data']);

        // 2. Paginated SPA call (page=1, per_page=2)
        $page1Resp = $this->buildTargetKerjaController(
            $service,
            $activeProyek,
            $this->request('api/target-kerja/list', ['id_proyek' => 1, 'status' => 'aktif', 'page' => 1, 'per_page' => 2], 'GET')
        )->list();
        $page1Body = $this->decodeJson($page1Resp);

        $this->assertSame(200, $page1Resp->getStatusCode());
        $this->assertTrue($page1Body['success']);
        $this->assertCount(2, $page1Body['data']['items']);
        $this->assertSame('Target 1', $page1Body['data']['items'][0]['nama_target']);
        $this->assertSame('Target 2', $page1Body['data']['items'][1]['nama_target']);
        $this->assertSame(1, $page1Body['data']['meta']['page']);
        $this->assertSame(2, $page1Body['data']['meta']['per_page']);
        $this->assertSame(3, $page1Body['data']['meta']['total']);
        $this->assertSame(2, $page1Body['data']['meta']['total_pages']);
        $this->assertSame(2, $page1Body['data']['meta']['last_page']);
        $this->assertSame(3, $page1Body['data']['counts']['aktif']);

        // 3. Page 2 with filter urgensi
        $page2Resp = $this->buildTargetKerjaController(
            $service,
            $activeProyek,
            $this->request('api/target-kerja/list', ['id_proyek' => 1, 'status' => 'aktif', 'page' => 2, 'per_page' => 2], 'GET')
        )->list();
        $page2Body = $this->decodeJson($page2Resp);

        $this->assertCount(1, $page2Body['data']['items']);
        $this->assertSame('Target 3', $page2Body['data']['items'][0]['nama_target']);
        $this->assertSame(2, $page2Body['data']['meta']['page']);

        $filteredResp = $this->buildTargetKerjaController(
            $service,
            $activeProyek,
            $this->request('api/target-kerja/list', ['id_proyek' => 1, 'status' => 'aktif', 'urgensi' => 'urgent', 'page' => 1, 'per_page' => 10], 'GET')
        )->list();
        $filteredBody = $this->decodeJson($filteredResp);

        $this->assertCount(1, $filteredBody['data']['items']);
        $this->assertSame(1, $filteredBody['data']['meta']['total']);
        $this->assertSame(1, $filteredBody['data']['meta']['last_page']);
        $this->assertSame(3, $filteredBody['data']['counts']['aktif']);
    }

    public function testTargetHistoryAndRequestsSupportOptionalPaginationAndPreserveLegacyShape(): void
    {
        $this->actAs(7); // MKDT user (group_id=4)

        $activeProyek = $this->createMock(ActiveProyekService::class);
        $activeProyek->method('getActiveId')->willReturn(1);
        $activeProyek->method('userCanAccess')->with(1, 7)->willReturn(true);

        $targetService = $this->buildTargetSiteplanService();

        // Create target v1 & v2 so history has 2 entries
        $res1 = $targetService->addKavlingToYear([
            'id_proyek'    => 1,
            'tahun_target' => 2026,
            'id_kavling'   => 101,
            'id_tipe'      => 10,
        ], 7);
        $idTarget = (int) $res1['target']->id_target;

        $targetService->addKavlingToYear([
            'id_proyek'    => 1,
            'tahun_target' => 2026,
            'id_kavling'   => 102,
            'id_tipe'      => 12,
        ], 7);

        // Create 2 change requests
        $targetService->requestTipeChange([
            'id_target'       => $idTarget,
            'id_kavling'      => 101,
            'new_id_tipe'     => 12,
            'catatan_request' => 'Ubah unit 101',
        ], 6);
        $targetService->requestTipeChange([
            'id_target'       => $idTarget,
            'id_kavling'      => 102,
            'new_id_tipe'     => 10,
            'catatan_request' => 'Ubah unit 102',
        ], 6);

        // 1. History legacy (no page/per_page) -> data is sequential array
        $histLegacyResp = $this->buildTargetController(
            $targetService,
            $activeProyek,
            $this->jsonRequest('api/target/history', ['id_target' => $idTarget])
        )->history();
        $histLegacyBody = $this->decodeJson($histLegacyResp);

        $this->assertSame(200, $histLegacyResp->getStatusCode());
        $this->assertTrue($histLegacyBody['success']);
        $this->assertTrue(array_is_list($histLegacyBody['data']));
        $this->assertCount(2, $histLegacyBody['data']);
        $this->assertSame(2, $histLegacyBody['data'][0]['version']);

        // 2. History paginated (page=2, per_page=1) -> data.items + data.meta
        $histPagedResp = $this->buildTargetController(
            $targetService,
            $activeProyek,
            $this->jsonRequest('api/target/history', ['id_target' => $idTarget, 'page' => 2, 'per_page' => 1])
        )->history();
        $histPagedBody = $this->decodeJson($histPagedResp);

        $this->assertSame(200, $histPagedResp->getStatusCode());
        $this->assertTrue($histPagedBody['success']);
        $this->assertCount(1, $histPagedBody['data']['items']);
        $this->assertSame(1, $histPagedBody['data']['items'][0]['version']);
        $this->assertSame('v1', $histPagedBody['data']['items'][0]['version_label']);
        $this->assertSame(2, $histPagedBody['data']['meta']['page']);
        $this->assertSame(1, $histPagedBody['data']['meta']['per_page']);
        $this->assertSame(2, $histPagedBody['data']['meta']['total']);
        $this->assertSame(2, $histPagedBody['data']['meta']['last_page']);

        // 3. Requests legacy (no page/per_page) -> data.requests + data.counts without meta
        $reqLegacyResp = $this->buildTargetController(
            $targetService,
            $activeProyek,
            $this->jsonRequest('api/target/requests', ['id_proyek' => 1, 'status' => 'pending'])
        )->requests();
        $reqLegacyBody = $this->decodeJson($reqLegacyResp);

        $this->assertSame(200, $reqLegacyResp->getStatusCode());
        $this->assertTrue($reqLegacyBody['success']);
        $this->assertCount(2, $reqLegacyBody['data']['requests']);
        $this->assertSame(2, $reqLegacyBody['data']['counts']['pending']);
        $this->assertArrayNotHasKey('meta', $reqLegacyBody['data']);

        // 4. Requests paginated (page=1, per_page=1) -> data.requests + data.items + data.counts + data.meta
        $reqPagedResp = $this->buildTargetController(
            $targetService,
            $activeProyek,
            $this->jsonRequest('api/target/requests', ['id_proyek' => 1, 'status' => 'pending', 'page' => 1, 'per_page' => 1])
        )->requests();
        $reqPagedBody = $this->decodeJson($reqPagedResp);

        $this->assertSame(200, $reqPagedResp->getStatusCode());
        $this->assertTrue($reqPagedBody['success']);
        $this->assertCount(1, $reqPagedBody['data']['requests']);
        $this->assertCount(1, $reqPagedBody['data']['items']);
        $this->assertSame(2, $reqPagedBody['data']['counts']['pending']);
        $this->assertSame(1, $reqPagedBody['data']['meta']['page']);
        $this->assertSame(1, $reqPagedBody['data']['meta']['per_page']);
        $this->assertSame(2, $reqPagedBody['data']['meta']['total']);
        $this->assertSame(2, $reqPagedBody['data']['meta']['total_pages']);
        $this->assertSame(2, $reqPagedBody['data']['meta']['last_page']);
    }

    public function testKalendarEventsEnforcesAuthAndProjectGuardAndReturnsStructuredExtendedProps(): void
    {
        $kalendarRepo    = new KalendarRepository($this->conn);
        $kalendarService = new KalendarService($kalendarRepo);

        // 1. Unauthenticated request on /api/kalendar/events -> 401 JSON
        $activeProyekUnauth = $this->createMock(ActiveProyekService::class);
        $activeProyekUnauth->method('getActiveId')->willReturn(1);

        $unauthResp = $this->buildKalendarController(
            $kalendarService,
            $activeProyekUnauth,
            $this->request('api/kalendar/events', ['start' => '2026-12-01', 'end' => '2026-12-31'], 'GET')
        )->getEvents();
        $unauthBody = $this->decodeJson($unauthResp);

        $this->assertSame(401, $unauthResp->getStatusCode());
        $this->assertFalse($unauthBody['success']);

        // 2. Authenticated user WITHOUT project access -> 403 JSON
        $this->actAs(10); // non-admin (group_id=7)
        $activeProyekDenied    = $this->createMock(ActiveProyekService::class);
        $activeProyekDenied->method('getActiveId')->willReturn(1);
        $activeProyekDenied->method('userCanAccess')->with(1, 10)->willReturn(false);

        $deniedResp = $this->buildKalendarController(
            $kalendarService,
            $activeProyekDenied,
            $this->request('api/kalendar/events', ['id_proyek' => 1, 'start' => '2026-12-01', 'end' => '2026-12-31'], 'GET')
        )->getEvents();
        $deniedBody = $this->decodeJson($deniedResp);

        $this->assertSame(403, $deniedResp->getStatusCode());
        $this->assertFalse($deniedBody['success']);

        // 3. Authenticated user WITH project access -> 200 envelope with structured extendedProps + intact title
        $activeProyekAllowed = $this->createMock(ActiveProyekService::class);
        $activeProyekAllowed->method('getActiveId')->willReturn(1);
        $activeProyekAllowed->method('userCanAccess')->with(1, 10)->willReturn(true);

        $okResp = $this->buildKalendarController(
            $kalendarService,
            $activeProyekAllowed,
            $this->request('api/kalendar/events', ['start' => '2026-12-01', 'end' => '2026-12-31'], 'GET', ['X-Project-Id' => '1'])
        )->getEvents();
        $okBody = $this->decodeJson($okResp);

        $this->assertSame(200, $okResp->getStatusCode());
        $this->assertTrue($okBody['success']);
        $this->assertCount(5, $okBody['data']);

        $byType = [];
        foreach ($okBody['data'] as $ev) {
            $byType[$ev['extendedProps']['event_type']] = $ev;
        }

        // Pembayaran
        $pembayaran = $byType['pembayaran'];
        $this->assertStringContainsString('Angsuran DP 1', $pembayaran['title']);
        $this->assertSame('pembayaran', $pembayaran['extendedProps']['eventKey']);
        $this->assertSame('pembayaran', $pembayaran['extendedProps']['event_type']);
        $this->assertSame(101, $pembayaran['extendedProps']['id_kavling']);
        $this->assertSame(202, $pembayaran['extendedProps']['id_mkdt']);
        $this->assertSame('Jl. Mawar A1', $pembayaran['extendedProps']['kavling_label']);
        $this->assertEquals(5000000.0, $pembayaran['extendedProps']['nominal']);
        $this->assertSame('Angsuran DP 1', $pembayaran['extendedProps']['keterangan']);

        // Jatuh Tempo
        $jatuhTempo = $byType['jatuh_tempo'];
        $this->assertStringContainsString("Jatuh Tempo \n Andi Wijaya \n Jl. Mawar No. A1 (36/72)", $jatuhTempo['title']);
        $this->assertSame(101, $jatuhTempo['extendedProps']['id_kavling']);
        $this->assertSame(202, $jatuhTempo['extendedProps']['id_mkdt']);
        $this->assertSame('Jl. Mawar A1', $jatuhTempo['extendedProps']['kavling_label']);
        $this->assertSame('Andi Wijaya', $jatuhTempo['extendedProps']['nama_konsumen']);
        $this->assertEquals(2500000.0, $jatuhTempo['extendedProps']['nominal']);
        $this->assertSame('Termin 1', $jatuhTempo['extendedProps']['keterangan']);

        // Akad, Rencana Akad, Perintah Bangun
        $this->assertSame(101, $byType['akad']['extendedProps']['id_kavling']);
        $this->assertSame(202, $byType['akad']['extendedProps']['id_mkdt']);
        $this->assertSame('Jl. Mawar A1', $byType['akad']['extendedProps']['kavling_label']);
        $this->assertSame('Andi Wijaya', $byType['akad']['extendedProps']['nama_konsumen']);

        $this->assertSame('rencana_akad', $byType['rencana_akad']['extendedProps']['event_type']);
        $this->assertSame('perintah_bangun', $byType['perintah_bangun']['extendedProps']['event_type']);

        // 4. Legacy FullCalendar endpoint (/kalendar/getEvents) stays plain array without envelope
        $legacyFcResp = $this->buildKalendarController(
            $kalendarService,
            $activeProyekAllowed,
            $this->request('kalendar/getEvents', [
                'id_proyek' => 1,
                'start'     => '2026-12-01',
                'end'       => '2026-12-31',
                'types'     => ['pembayaran', 'akad'],
            ], 'POST')
        )->getEvents();
        $legacyFcBody = $this->decodeJson($legacyFcResp);

        $this->assertSame(200, $legacyFcResp->getStatusCode());
        $this->assertTrue(array_is_list($legacyFcBody));
        $this->assertCount(2, $legacyFcBody);
    }

    private function actAs(int $userId): void
    {
        Services::resetSingle('authentication');
        Services::resetSingle('authorization');
        Services::session()->set('logged_in', $userId);
        $_SESSION['logged_in'] = $userId;
    }

    private function buildTargetKerjaService(): TargetKerjaService
    {
        $notifStub = new class extends NotifikasiService {
            public function __construct()
            {
            }

            public function create(NotificationData $data, NotificationAudience $audience): int
            {
                return 1;
            }
        };

        return new TargetKerjaService(new TargetKerjaRepository($this->conn), $notifStub, $this->conn);
    }

    private function buildTargetKerjaController(
        TargetKerjaService $service,
        ActiveProyekService $activeProyek,
        IncomingRequest $request
    ): TargetKerjaController {
        $controller = new TargetKerjaController($service, $activeProyek);
        $response   = Services::response(config('App'), false);
        $controller->initController($request, $response, Services::logger());

        return $controller;
    }

    private function buildTargetSiteplanService(): TargetSiteplanService
    {
        $historyRepo    = new HistoryRepository($this->conn);
        $historyService = new class ($historyRepo) extends HistoryService {
            public function __construct(HistoryRepository $repo)
            {
                parent::__construct($repo);
            }
        };
        // Ensure modular HistoryService constructor also uses $this->conn if needed
        $ref = new ReflectionProperty(ModularHistoryService::class, 'repo');
        $ref->setAccessible(true);
        $ref->setValue($historyService, $historyRepo);

        $targetModel        = new TargetSiteplanModel($this->conn);
        $targetKavlingModel = new TargetSiteplanKavlingModel($this->conn);
        $historyModel       = new TargetSiteplanHistoryModel($this->conn);
        $requestModel       = new TargetSiteplanRequestModel($this->conn);
        $repository         = new TargetSiteplanRepository($this->conn, $historyService, $historyRepo, $requestModel);

        return new TargetSiteplanService(
            $repository,
            $targetModel,
            $targetKavlingModel,
            $historyModel,
            $historyService,
            $this->conn
        );
    }

    private function buildTargetController(
        TargetSiteplanService $service,
        ActiveProyekService $activeProyek,
        IncomingRequest $request
    ): TargetController {
        $controller = new TargetController($service, $activeProyek);
        $response   = Services::response(config('App'), false);
        $controller->initController($request, $response, Services::logger());

        return $controller;
    }

    private function buildKalendarController(
        KalendarService $service,
        ActiveProyekService $activeProyek,
        IncomingRequest $request
    ): KalendarController {
        $controller = new KalendarController($service, $activeProyek);
        $response   = Services::response(config('App'), false);
        $controller->initController($request, $response, Services::logger());

        return $controller;
    }

    private function request(string $path, array $data = [], string $method = 'GET', array $headers = []): IncomingRequest
    {
        $config  = config('App');
        $uri     = new URI('http://example.com/' . ltrim($path, '/'));
        $request = new IncomingRequest($config, $uri, null, new UserAgent());
        $request->setMethod($method);

        foreach ($headers as $name => $value) {
            $request->setHeader($name, $value);
        }

        if ($method === 'GET') {
            $request->setGlobal('get', $data);
        } else {
            parse_str((string) $uri->getQuery(), $queryParams);
            $request->setGlobal('get', $queryParams);
            $request->setGlobal('post', $data);
        }

        return $request;
    }

    private function jsonRequest(string $path, array $payload = [], array $headers = []): IncomingRequest
    {
        $config  = config('App');
        $uri     = new URI('http://example.com/' . ltrim($path, '/'));
        $body    = json_encode($payload, JSON_THROW_ON_ERROR);
        $request = new IncomingRequest($config, $uri, $body, new UserAgent());
        $request->setMethod('POST');
        $request->setHeader('Content-Type', 'application/json');

        foreach ($headers as $name => $value) {
            $request->setHeader($name, $value);
        }

        parse_str((string) $uri->getQuery(), $queryParams);
        $request->setGlobal('get', $queryParams);

        return $request;
    }

    private function decodeJson(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    private function resetSchema(): void
    {
        $tables = [
            'db_log_pembayaran',
            'db_keuangan',
            'db_konsumen',
            'db_target_kerja_komentar',
            'db_target_kerja_pic',
            'db_target_kerja_kavling',
            'db_target_kerja',
            'db_target_siteplan_request',
            'db_target_siteplan_kavling',
            'db_target_siteplan',
            'db_kavling_request_kavling',
            'db_kavling_request',
            'db_history_log',
            'db_config_shape',
            'db_kavling',
            'db_mkdt',
            'db_tipe',
            'db_jalan',
            'db_cluster',
            'db_proyek',
            'db_auth_groups_users',
            'db_auth_groups',
            'db_users',
        ];

        foreach ($tables as $table) {
            $this->conn->query('DROP TABLE IF EXISTS ' . $table);
        }

        $this->conn->query('CREATE TABLE db_users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NULL,
            username TEXT NOT NULL,
            name TEXT NULL,
            password_hash TEXT NULL,
            reset_hash TEXT NULL,
            reset_at TEXT NULL,
            reset_expires TEXT NULL,
            activate_hash TEXT NULL,
            status TEXT NULL,
            status_message TEXT NULL,
            active INTEGER DEFAULT 1,
            force_pass_reset INTEGER DEFAULT 0,
            created_at TEXT NULL,
            updated_at TEXT NULL,
            deleted_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_auth_groups (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL,
            description TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_auth_groups_users (
            group_id TEXT NOT NULL,
            user_id INTEGER NOT NULL
        )');

        $this->conn->query('CREATE TABLE db_proyek (
            id_proyek INTEGER PRIMARY KEY,
            nama_proyek TEXT NOT NULL
        )');

        $this->conn->query('CREATE TABLE db_cluster (
            id_cluster INTEGER PRIMARY KEY,
            id_proyek INTEGER NOT NULL,
            nama_cluster TEXT NOT NULL
        )');

        $this->conn->query('CREATE TABLE db_jalan (
            id_jalan INTEGER PRIMARY KEY,
            id_cluster INTEGER NOT NULL,
            nama_jalan TEXT NOT NULL
        )');

        $this->conn->query('CREATE TABLE db_tipe (
            id_tipe INTEGER PRIMARY KEY,
            id_proyek INTEGER NOT NULL,
            no_tipe_rumah TEXT NULL,
            tipe_rumah TEXT NULL,
            is_subsidi INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1
        )');

        $this->conn->query('CREATE TABLE db_mkdt (
            id_mkdt INTEGER PRIMARY KEY,
            id_kavling INTEGER NULL,
            status_mkdt TEXT NULL,
            is_batal INTEGER DEFAULT 0,
            akad INTEGER DEFAULT 0,
            akad_tgl TEXT NULL,
            rencana_akad_tgl TEXT NULL,
            akad_indent INTEGER DEFAULT 0,
            akad_indent_tgl TEXT NULL,
            booking_tgl TEXT NULL,
            sp3k INTEGER DEFAULT 0,
            sp3k_tgl TEXT NULL,
            wawancara INTEGER DEFAULT 0,
            wawancara_tgl TEXT NULL,
            perintah_bangun INTEGER DEFAULT 0,
            perintah_bangun_tgl TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_konsumen (
            id_konsumen INTEGER PRIMARY KEY,
            nama_konsumen TEXT NOT NULL
        )');

        $this->conn->query('CREATE TABLE db_kavling (
            id_kavling INTEGER PRIMARY KEY,
            id_jalan INTEGER NOT NULL,
            id_tipe INTEGER NULL,
            id_mkdt INTEGER NULL,
            is_selesai_backfill INTEGER DEFAULT 0,
            no_kavling TEXT NOT NULL,
            points TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_config_shape (
            config_name TEXT PRIMARY KEY,
            fill TEXT NULL,
            stroke TEXT NULL,
            strokeWidth INTEGER DEFAULT 0,
            dashed TEXT NULL,
            keterangan TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_kerja (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_proyek INTEGER NOT NULL,
            nama_target TEXT NOT NULL,
            deskripsi TEXT NULL,
            tanggal_target TEXT NOT NULL,
            urgensi TEXT DEFAULT "normal",
            status TEXT DEFAULT "aktif",
            created_by INTEGER NOT NULL,
            updated_by INTEGER NULL,
            created_at TEXT NULL,
            updated_at TEXT NULL,
            deleted_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_kerja_kavling (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_target_kerja INTEGER NOT NULL,
            id_kavling INTEGER NOT NULL,
            created_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_kerja_pic (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_target_kerja INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            created_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_kerja_komentar (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_target_kerja INTEGER NOT NULL,
            parent_id INTEGER NULL,
            user_id INTEGER NOT NULL,
            komentar TEXT NOT NULL,
            tagged_user_ids TEXT NULL,
            created_at TEXT NULL,
            updated_at TEXT NULL,
            deleted_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_siteplan (
            id_target INTEGER PRIMARY KEY AUTOINCREMENT,
            id_proyek INTEGER NOT NULL,
            tahun_target INTEGER NOT NULL,
            deskripsi TEXT NULL,
            status INTEGER DEFAULT 1,
            add_by INTEGER NULL,
            edit_by INTEGER NULL,
            created_at TEXT NULL,
            updated_at TEXT NULL,
            deleted_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_siteplan_kavling (
            id_target_kavling INTEGER PRIMARY KEY AUTOINCREMENT,
            id_target INTEGER NOT NULL,
            id_kavling INTEGER NOT NULL,
            id_tipe INTEGER NULL,
            tipe_manual TEXT NULL,
            created_at TEXT NULL,
            updated_by INTEGER NULL,
            updated_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_target_siteplan_request (
            id_request INTEGER PRIMARY KEY AUTOINCREMENT,
            id_target INTEGER NOT NULL,
            id_kavling INTEGER NOT NULL,
            old_id_tipe INTEGER NULL,
            old_tipe_manual TEXT NULL,
            new_id_tipe INTEGER NULL,
            new_tipe_manual TEXT NULL,
            catatan_request TEXT NULL,
            status TEXT DEFAULT "pending",
            request_by INTEGER NULL,
            request_at TEXT NULL,
            approve_by INTEGER NULL,
            approve_at TEXT NULL,
            catatan_approval TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_history_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            module TEXT NOT NULL,
            reference_type TEXT NULL,
            reference_id INTEGER NULL,
            id_proyek INTEGER NULL,
            id_kavling INTEGER NULL,
            action TEXT NOT NULL,
            summary TEXT NULL,
            old_data TEXT NULL,
            new_data TEXT NULL,
            metadata TEXT NULL,
            add_by INTEGER NULL,
            created_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_log_pembayaran (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_mkdt INTEGER NOT NULL,
            tanggal_bayar TEXT NOT NULL,
            nominal REAL NOT NULL,
            keterangan TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_keuangan (
            id_keuangan INTEGER PRIMARY KEY AUTOINCREMENT,
            id_mkdt INTEGER NOT NULL,
            jatuh_tempo_tgl TEXT NOT NULL,
            berita_acara TEXT NULL,
            nominal REAL DEFAULT 0
        )');

        $this->conn->resetDataCache();
    }

    private function seedFixtures(): void
    {
        $this->conn->table('users')->insertBatch([
            ['id' => 6, 'username' => 'planning_user', 'name' => 'Planning User', 'email' => 'planning@sigapp.dev', 'active' => 1, 'deleted_at' => null],
            ['id' => 7, 'username' => 'mkdt_user', 'name' => 'MKDT User', 'email' => 'mkdt@sigapp.dev', 'active' => 1, 'deleted_at' => null],
            ['id' => 10, 'username' => 'produksi_user', 'name' => 'Produksi User', 'email' => 'produksi@sigapp.dev', 'active' => 1, 'deleted_at' => null],
        ]);

        $this->conn->table('auth_groups')->insertBatch([
            ['id' => 4, 'name' => 'MKDT', 'description' => 'MKDT'],
            ['id' => 6, 'name' => 'Planning', 'description' => 'Planning'],
            ['id' => 7, 'name' => 'Produksi', 'description' => 'Produksi'],
        ]);

        $this->conn->table('auth_groups_users')->insertBatch([
            ['group_id' => '6', 'user_id' => 6],
            ['group_id' => '4', 'user_id' => 7],
            ['group_id' => '7', 'user_id' => 10],
        ]);

        $this->conn->table('proyek')->insert(['id_proyek' => 1, 'nama_proyek' => 'Grand Harmoni']);
        $this->conn->table('cluster')->insert(['id_cluster' => 1, 'id_proyek' => 1, 'nama_cluster' => 'Cluster A']);
        $this->conn->table('jalan')->insert(['id_jalan' => 1, 'id_cluster' => 1, 'nama_jalan' => 'Jl. Mawar']);

        $this->conn->table('tipe')->insertBatch([
            ['id_tipe' => 10, 'id_proyek' => 1, 'no_tipe_rumah' => 'T36', 'tipe_rumah' => '36/72', 'is_subsidi' => 1, 'is_active' => 1],
            ['id_tipe' => 12, 'id_proyek' => 1, 'no_tipe_rumah' => 'T54', 'tipe_rumah' => '54/108', 'is_subsidi' => 0, 'is_active' => 1],
        ]);

        $this->conn->table('kavling')->insertBatch([
            ['id_kavling' => 101, 'id_jalan' => 1, 'id_tipe' => 10, 'id_mkdt' => null, 'no_kavling' => 'A1', 'points' => '[[0,0],[10,0],[10,10]]'],
            ['id_kavling' => 102, 'id_jalan' => 1, 'id_tipe' => 10, 'id_mkdt' => null, 'no_kavling' => 'A2', 'points' => '[[10,0],[20,0],[20,10]]'],
        ]);

        $this->conn->table('mkdt')->insert([
            'id_mkdt'             => 202,
            'id_kavling'          => 101,
            'status_mkdt'         => 'Akad',
            'is_batal'            => 0,
            'akad'                => 1,
            'akad_tgl'            => '2026-12-15',
            'rencana_akad_tgl'    => '2026-12-10',
            'perintah_bangun'     => 1,
            'perintah_bangun_tgl' => '2026-12-08',
        ]);

        $this->conn->table('konsumen')->insert([
            'id_konsumen'   => 202,
            'nama_konsumen' => 'Andi Wijaya',
        ]);

        $this->conn->table('log_pembayaran')->insert([
            'id_mkdt'       => 202,
            'tanggal_bayar' => '2026-12-03',
            'nominal'       => 5000000,
            'keterangan'    => 'Angsuran DP 1',
        ]);

        $this->conn->table('keuangan')->insert([
            'id_mkdt'         => 202,
            'jatuh_tempo_tgl' => '2026-12-20',
            'berita_acara'    => 'Termin 1',
            'nominal'         => 2500000,
        ]);
    }
}
