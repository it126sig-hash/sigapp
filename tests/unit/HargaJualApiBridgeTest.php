<?php

use App\Controllers\Api\Transaksi\HargajualController;
use App\Repositories\AuditTrail\HistoryRepository;
use App\Repositories\Transaksi\HargaJualRepository;
use App\Repositories\TransaksiRepository;
use App\Services\AuditTrail\HistoryService as ModularHistoryService;
use App\Services\FileAccessService;
use App\Services\MkdtHistoryService;
use App\Services\Transaksi\HargaJualService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Services;

final class HargaJualApiBridgeTest extends CIUnitTestCase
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

    public function testGetDataTableRawPaginationMetaIsSubsidiFilterAndSignedUrl(): void
    {
        $this->actAs(17); // citra (MKDT, has modul_akses Hargajual)

        $service = $this->buildService();

        // 1. Page 1, per_page=2, active=1, proyek=3 via JSON body + ?format=raw
        $page1Resp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/get/all?format=raw', [
                'id_proyek' => 3,
                'page'      => 1,
                'per_page'  => 2,
                'is_active' => 1,
            ])
        )->getDataTable();
        $page1Body = $this->decodeJson($page1Resp);

        $this->assertSame(200, $page1Resp->getStatusCode());
        $this->assertTrue($page1Body['success']);
        $this->assertSame(4, $page1Body['recordsTotal']); // Proyek 3 has 4 rows total (excluding proyek 99)
        $this->assertSame(3, $page1Body['recordsFiltered']); // 3 active rows in proyek 3
        $this->assertCount(2, $page1Body['data']);
        $this->assertSame(1, $page1Body['meta']['page']);
        $this->assertSame(2, $page1Body['meta']['per_page']);
        $this->assertSame(3, $page1Body['meta']['total']);
        $this->assertSame(2, $page1Body['meta']['last_page']);
        $this->assertSame(3, $page1Body['meta']['filtered']);

        // Ordered by tgl_harga DESC: id=3 (2026-12-03, subsidi=1, file=501) then id=2 (2026-12-02, subsidi=0, no file)
        $first = $page1Body['data'][0];
        $this->assertSame(3, $first['id']);
        $this->assertSame(1, $first['is_subsidi']);
        $this->assertSame('Subsidi', $first['subsidi_label']);
        $this->assertSame(1, $first['is_active']);
        $this->assertSame('Aktif', $first['active_label']);
        $this->assertSame(501, $first['id_filehj']);
        $this->assertNotEmpty($first['access_url']);
        $this->assertSignedUrl($first['signed_url'], 501, 17);

        // 2. Filter is_subsidi=0 + page 1 -> only non-subsidi active rows (id=2 and id=1)
        $nonSubsidiResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/get/all?format=raw', [
                'id_proyek'  => 3,
                'page'       => 1,
                'per_page'   => 10,
                'is_active'  => 1,
                'is_subsidi' => 0,
            ])
        )->getDataTable();
        $nonSubsidiBody = $this->decodeJson($nonSubsidiResp);

        $this->assertSame(200, $nonSubsidiResp->getStatusCode());
        $this->assertSame(2, $nonSubsidiBody['meta']['total']);
        $this->assertCount(2, $nonSubsidiBody['data']);
        foreach ($nonSubsidiBody['data'] as $item) {
            $this->assertSame(0, $item['is_subsidi']);
            $this->assertSame('Non-Subsidi', $item['subsidi_label']);
        }

        // 3. Search by row or nama_proyek keeps condition isolated via groupStart/groupEnd
        $searchResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/get/all?format=raw', [
                'id_proyek' => 3,
                'is_active' => 1,
                'search'    => 'ROW-B',
            ])
        )->getDataTable();
        $searchBody = $this->decodeJson($searchResp);

        $this->assertSame(200, $searchResp->getStatusCode());
        $this->assertSame(1, $searchBody['meta']['total']);
        $this->assertSame(2, $searchBody['data'][0]['id']);
    }

    public function testGetDataTableLegacyFormatRemainsIntact(): void
    {
        $this->actAs(17);

        $service    = $this->buildService();
        $legacyResp = $this->buildController(
            $service,
            $this->request('hargajual/get/all', [
                'draw'      => 5,
                'start'     => 0,
                'length'    => 10,
                'id_proyek' => 3,
                'is_active' => 1,
            ], 'POST')
        )->getDataTable();
        $legacyBody = $this->decodeJson($legacyResp);

        $this->assertSame(200, $legacyResp->getStatusCode());
        $this->assertTrue($legacyBody['success']);
        $this->assertSame(5, (int) $legacyBody['draw']);
        $this->assertSame(4, $legacyBody['recordsTotal']);
        $this->assertSame(3, $legacyBody['recordsFiltered']);
        $this->assertArrayNotHasKey('meta', $legacyBody);
        $this->assertCount(3, $legacyBody['data']);

        // Legacy DataTables row must be an indexed array with HTML ops/badges intact
        $firstRow = $legacyBody['data'][0];
        $this->assertTrue(array_is_list($firstRow));
        $this->assertCount(11, $firstRow);
        $this->assertStringContainsString('onclick="edit(3)"', $firstRow[1]);
        $this->assertStringContainsString('onclick="remove(3, 1)"', $firstRow[1]);
        $this->assertStringContainsString('btn-primary', $firstRow[8]);
    }

    public function testGetOneSupportsJsonAndLegacyFormWithSignedUrl(): void
    {
        $this->actAs(17);
        $service = $this->buildService();

        // 1. JSON body { id: 3 }
        $jsonResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/getOne', ['id' => 3])
        )->getOne();
        $jsonBody = $this->decodeJson($jsonResp);

        $this->assertSame(200, $jsonResp->getStatusCode());
        $this->assertTrue($jsonBody['success']);
        $this->assertSame(3, (int) $jsonBody['id']);
        $this->assertSame(3, (int) $jsonBody['data']['id']);
        $this->assertSignedUrl($jsonBody['data']['signed_url'], 501, 17);

        // 2. Legacy form POST { id_cluster: 3 } used by hargajual.js
        $legacyResp = $this->buildController(
            $service,
            $this->request('hargajual/getOne', ['id_cluster' => 3], 'POST')
        )->getOne();
        $legacyBody = $this->decodeJson($legacyResp);

        $this->assertSame(200, $legacyResp->getStatusCode());
        $this->assertTrue($legacyBody['success']);
        $this->assertSame(3, (int) $legacyBody['id']);

        // 3. Missing ID -> 422 JSON
        $missingResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/getOne', [])
        )->getOne();
        $this->assertSame(422, $missingResp->getStatusCode());
        $this->assertFalse($this->decodeJson($missingResp)['success']);

        // 4. Not found -> 404 JSON
        $notFoundResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/getOne', ['id' => 9999])
        )->getOne();
        $this->assertSame(404, $notFoundResp->getStatusCode());
        $this->assertFalse($this->decodeJson($notFoundResp)['success']);
    }

    public function testMutationsEnforceAccessGuard422ValidationOnRawAndDynamicToggleActiveMessages(): void
    {
        $service = $this->buildService();

        // 1. Unauthenticated -> 401
        $unauthResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/add?format=raw', [])
        )->add();
        $this->assertSame(401, $unauthResp->getStatusCode());

        // 2. Authenticated user WITHOUT modul_akses Hargajual (user 20 = planning) -> 403 on add/edit/remove
        $this->actAs(20);
        $forbiddenAdd = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/add?format=raw', ['id_proyek' => 3])
        )->add();
        $this->assertSame(403, $forbiddenAdd->getStatusCode());

        $forbiddenEdit = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/edit?format=raw', ['id' => 1])
        )->edit();
        $this->assertSame(403, $forbiddenEdit->getStatusCode());

        $forbiddenRemove = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/remove?format=raw', ['id' => 1, 'is_active' => 1])
        )->remove();
        $this->assertSame(403, $forbiddenRemove->getStatusCode());

        // 3. Authorized user (17 = citra) with invalid raw payload -> HTTP 422 + errors
        $this->actAs(17);
        $invalidAddResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/add?format=raw', [
                'id_proyek' => '',
                'hargajual' => '',
            ])
        )->add();
        $invalidAddBody = $this->decodeJson($invalidAddResp);
        $this->assertSame(422, $invalidAddResp->getStatusCode());
        $this->assertFalse($invalidAddBody['success']);
        $this->assertArrayHasKey('errors', $invalidAddBody);
        $this->assertArrayHasKey('tgl_harga', $invalidAddBody['errors']);
        $this->assertArrayHasKey('hargajual', $invalidAddBody['errors']);

        // 4. Authorized add?format=raw with valid JSON payload -> inserts row & enforces subsidi net rule
        $validAddResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/add?format=raw', [
                'id_proyek'     => 3,
                'tgl_harga'     => '2026-12-06',
                'row'           => 'ROW-NEW',
                'id_tipe'       => '30/60',
                'lb'            => '30',
                'lt'            => '60',
                'hargajual'     => '166,000,000',
                'hargajual_net' => '150,000,000',
                'kpr'           => '150,000,000',
                'uang_muka'     => '16,000,000',
                'is_subsidi'    => 1,
                'keterangan'    => '<p>Promo Subsidi</p>',
            ])
        )->add();
        $validAddBody = $this->decodeJson($validAddResp);
        $this->assertSame(200, $validAddResp->getStatusCode(), (string) $validAddResp->getBody());
        $this->assertTrue($validAddBody['success']);

        $inserted = $this->conn->table('hargajual')->where('row', 'ROW-NEW')->get()->getRow();
        $this->assertNotNull($inserted);
        $this->assertEquals(166000000.0, (float) $inserted->hargajual_net);

        // 5. Authorized edit?format=raw validation error -> HTTP 422
        $invalidEditResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/edit?format=raw', [
                'id'        => (int) $inserted->id,
                'id_proyek' => 3,
                'tgl_harga' => 'invalid-date',
            ])
        )->edit();
        $this->assertSame(422, $invalidEditResp->getStatusCode());
        $this->assertArrayHasKey('errors', $this->decodeJson($invalidEditResp));

        // 6. Authorized edit?format=raw success
        $validEditResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/edit?format=raw', [
                'id'            => (int) $inserted->id,
                'id_proyek'     => 3,
                'tgl_harga'     => '2026-12-06',
                'row'           => 'ROW-UPD',
                'id_tipe'       => '36/72',
                'lb'            => '36',
                'lt'            => '72',
                'hargajual'     => '300,000,000',
                'hargajual_net' => '280,000,000',
                'is_subsidi'    => 0,
            ])
        )->edit();
        $this->assertSame(200, $validEditResp->getStatusCode());
        $this->assertTrue($this->decodeJson($validEditResp)['success']);

        // 7. remove() via JSON body returns dynamic toggleActive messages
        $deactivateResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/remove?format=raw', [
                'id'        => (int) $inserted->id,
                'is_active' => 1,
            ])
        )->remove();
        $deactivateBody = $this->decodeJson($deactivateResp);
        $this->assertSame(200, $deactivateResp->getStatusCode());
        $this->assertTrue($deactivateBody['success']);
        $this->assertSame('Pricelist berhasil dinonaktifkan', $deactivateBody['messages']);
        $this->assertSame(0, (int) $this->conn->table('hargajual')->where('id', (int) $inserted->id)->get()->getRow()->is_active);

        $activateResp = $this->buildController(
            $service,
            $this->jsonRequest('api/hargajual/remove?format=raw', [
                'id'        => (int) $inserted->id,
                'is_active' => 0,
            ])
        )->remove();
        $activateBody = $this->decodeJson($activateResp);
        $this->assertSame(200, $activateResp->getStatusCode());
        $this->assertTrue($activateBody['success']);
        $this->assertSame('Pricelist berhasil diaktifkan', $activateBody['messages']);
        $this->assertSame(1, (int) $this->conn->table('hargajual')->where('id', (int) $inserted->id)->get()->getRow()->is_active);
    }

    public function testSiteplanGetAllAndSetHargaWorkWithoutHargajualManageAccess(): void
    {
        // User 20 (Planning) does NOT have modul_akses Hargajual, but uses SiteplanSetHargaModal
        $this->actAs(20);
        $service = $this->buildService();

        // 1. POST /hargajual/get?format=raw
        $getAllResp = $this->buildController(
            $service,
            $this->request('hargajual/get?format=raw', ['id_proyek' => 3], 'POST')
        )->getAll();
        $getAllBody = $this->decodeJson($getAllResp);

        $this->assertSame(200, $getAllResp->getStatusCode());
        $this->assertTrue($getAllBody['success']);
        $this->assertCount(3, $getAllBody['data']);
        $this->assertSignedUrl($getAllBody['data'][0]['signed_url'], 501, 20);

        // 2. POST /hargajual/set_harga?format=raw with invalid empty payload -> 422
        $invalidSetResp = $this->buildController(
            $service,
            $this->jsonRequest('hargajual/set_harga?format=raw', [])
        )->set_harga();
        $this->assertSame(422, $invalidSetResp->getStatusCode());

        // 3. POST /hargajual/set_harga?format=raw with JSON array id_kavling -> 200 & updates kavling
        $setResp = $this->buildController(
            $service,
            $this->jsonRequest('hargajual/set_harga?format=raw', [
                'id_kavling'   => [101],
                'id_hargajual' => 3,
            ])
        )->set_harga();
        $setBody = $this->decodeJson($setResp);

        $this->assertSame(200, $setResp->getStatusCode(), (string) $setResp->getBody());
        $this->assertTrue($setBody['success']);
        $kavling = $this->conn->table('kavling')->where('id_kavling', 101)->get()->getRow();
        $this->assertSame(3, (int) $kavling->harga_akhir);
    }

    private function actAs(int $userId): void
    {
        Services::resetSingle('authentication');
        Services::resetSingle('authorization');
        Services::session()->set('logged_in', $userId);
        $_SESSION['logged_in'] = $userId;
    }

    private function buildService(): HargaJualService
    {
        $repo        = new HargaJualRepository($this->conn);
        $fileAccess  = new FileAccessService($this->conn);
        $historyRepo = new HistoryRepository($this->conn);
        $historySvc  = new class ($historyRepo) extends ModularHistoryService {
            public function __construct(HistoryRepository $repo)
            {
                parent::__construct($repo);
            }
        };
        $transaksiRepo = new TransaksiRepository($this->conn);
        $mkdtHistory   = new MkdtHistoryService($historySvc, $transaksiRepo, $fileAccess);

        return new HargaJualService($repo, $fileAccess, $mkdtHistory, $this->conn);
    }

    private function buildController(HargaJualService $service, IncomingRequest $request): HargajualController
    {
        $controller = new HargajualController($service);
        $response   = Services::response(config('App'), false);
        $controller->initController($request, $response, Services::logger());

        return $controller;
    }

    private function request(string $path, array $data = [], string $method = 'GET'): IncomingRequest
    {
        $config  = config('App');
        $uri     = new URI('http://example.com/' . ltrim($path, '/'));
        $request = new IncomingRequest($config, $uri, null, new UserAgent());
        $request->setMethod($method);

        parse_str((string) $uri->getQuery(), $queryParams);
        if ($method === 'GET') {
            $request->setGlobal('get', array_merge($queryParams, $data));
        } else {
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

    private function assertSignedUrl(?string $url, int $expectedFileId, int $expectedUid): void
    {
        $this->assertNotNull($url);
        $parts = parse_url($url);
        $this->assertStringContainsString('/files/file_hargajual/' . $expectedFileId, $parts['path'] ?? '');
        parse_str($parts['query'] ?? '', $query);

        $this->assertArrayHasKey('expires', $query);
        $this->assertArrayHasKey('uid', $query);
        $this->assertArrayHasKey('sig', $query);
        $this->assertSame((string) $expectedUid, (string) $query['uid']);
        $this->assertNotEmpty($query['sig']);
    }

    private function resetSchema(): void
    {
        $tables = [
            'db_history_log',
            'db_kavling',
            'db_jalan',
            'db_cluster',
            'db_hargajual',
            'db_file_hargajual',
            'db_modul_akses',
            'db_tipe',
            'db_proyek',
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
            id_tipe TEXT PRIMARY KEY,
            tipe_rumah TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_modul_akses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            module TEXT NOT NULL,
            `create` INTEGER DEFAULT 1,
            `read` INTEGER DEFAULT 1,
            `update` INTEGER DEFAULT 1,
            `delete` INTEGER DEFAULT 0,
            user_id INTEGER NOT NULL
        )');

        $this->conn->query('CREATE TABLE db_file_hargajual (
            id_filehj INTEGER PRIMARY KEY AUTOINCREMENT,
            lokasi TEXT NULL,
            default_filename TEXT NULL,
            file_name TEXT NULL,
            upload_at TEXT NULL,
            upload_by INTEGER NULL
        )');

        $this->conn->query('CREATE TABLE db_hargajual (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_proyek INTEGER NOT NULL,
            tgl_harga TEXT NULL,
            row TEXT NULL,
            id_tipe TEXT NULL,
            lb TEXT NULL,
            lt TEXT NULL,
            hargajual REAL DEFAULT 0,
            hargajual_net REAL DEFAULT 0,
            kpr REAL DEFAULT 0,
            uang_muka REAL DEFAULT 0,
            bphtb REAL DEFAULT 0,
            biaya_adm REAL DEFAULT 0,
            biaya_proses REAL DEFAULT 0,
            ppn REAL DEFAULT 0,
            keterangan TEXT NULL,
            id_filehj INTEGER NULL,
            is_subsidi INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1,
            add_by INTEGER NULL,
            created_at TEXT NULL,
            edit_by INTEGER NULL,
            updated_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_kavling (
            id_kavling INTEGER PRIMARY KEY,
            id_jalan INTEGER NULL,
            id_tipe INTEGER NULL,
            id_mkdt INTEGER NULL,
            no_kavling TEXT NULL,
            harga_akhir INTEGER NULL,
            harga_akhir_tgl TEXT NULL,
            harga_akhir_oleh INTEGER NULL,
            edit_by INTEGER NULL,
            created_at TEXT NULL,
            updated_at TEXT NULL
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

        $this->conn->resetDataCache();
    }

    private function seedFixtures(): void
    {
        $this->conn->table('users')->insertBatch([
            ['id' => 17, 'username' => 'citra', 'name' => 'Citra Ayu', 'email' => 'citra@sigapp.dev', 'active' => 1, 'deleted_at' => null],
            ['id' => 20, 'username' => 'purnama', 'name' => 'Purnama', 'email' => 'purnama@sigapp.dev', 'active' => 1, 'deleted_at' => null],
        ]);

        $this->conn->table('modul_akses')->insert([
            'id'      => 1,
            'module'  => 'Hargajual',
            'create'  => 1,
            'read'    => 1,
            'update'  => 1,
            'delete'  => 0,
            'user_id' => 17,
        ]);

        $this->conn->table('proyek')->insertBatch([
            ['id_proyek' => 3, 'nama_proyek' => 'Grand Harmoni Cibitung'],
            ['id_proyek' => 99, 'nama_proyek' => 'Proyek Lain'],
        ]);

        $this->conn->table('cluster')->insert([
            'id_cluster'   => 10,
            'id_proyek'    => 3,
            'nama_cluster' => 'Cluster Aster',
        ]);

        $this->conn->table('jalan')->insert([
            'id_jalan'   => 10,
            'id_cluster' => 10,
            'nama_jalan' => 'Jl. Merpati',
        ]);

        $this->conn->table('tipe')->insertBatch([
            ['id_tipe' => '36/72', 'tipe_rumah' => 'Tipe 36/72'],
            ['id_tipe' => '30/60', 'tipe_rumah' => 'Tipe 30/60'],
        ]);

        $this->conn->table('file_hargajual')->insert([
            'id_filehj'        => 501,
            'lokasi'           => 'uploads/pricelist/20261203/',
            'default_filename' => 'SK-Pricelist-Des.pdf',
            'file_name'        => 'sk_des_2026.pdf',
            'upload_at'        => '2026-12-03 10:00:00',
            'upload_by'        => 17,
        ]);

        $this->conn->table('hargajual')->insertBatch([
            [
                'id'            => 1,
                'id_proyek'     => 3,
                'tgl_harga'     => '2026-12-01',
                'row'           => 'ROW-A',
                'id_tipe'       => '36/72',
                'lb'            => '36',
                'lt'            => '72',
                'hargajual'     => 290000000,
                'hargajual_net' => 270000000,
                'kpr'           => 260000000,
                'uang_muka'     => 30000000,
                'bphtb'         => 8000000,
                'biaya_adm'     => 5000000,
                'biaya_proses'  => 2000000,
                'ppn'           => 10000000,
                'keterangan'    => '<p>Non Subsidi A</p>',
                'id_filehj'     => null,
                'is_subsidi'    => 0,
                'is_active'     => 1,
                'add_by'        => 17,
                'created_at'    => '2026-12-01 08:00:00',
                'edit_by'       => 17,
                'updated_at'    => '2026-12-01 08:00:00',
            ],
            [
                'id'            => 2,
                'id_proyek'     => 3,
                'tgl_harga'     => '2026-12-02',
                'row'           => 'ROW-B',
                'id_tipe'       => '36/72',
                'lb'            => '36',
                'lt'            => '72',
                'hargajual'     => 320000000,
                'hargajual_net' => 300000000,
                'kpr'           => 288000000,
                'uang_muka'     => 32000000,
                'bphtb'         => 9000000,
                'biaya_adm'     => 5000000,
                'biaya_proses'  => 2500000,
                'ppn'           => 11000000,
                'keterangan'    => '<p>Non Subsidi B</p>',
                'id_filehj'     => null,
                'is_subsidi'    => 0,
                'is_active'     => 1,
                'add_by'        => 17,
                'created_at'    => '2026-12-02 08:00:00',
                'edit_by'       => 17,
                'updated_at'    => '2026-12-02 08:00:00',
            ],
            [
                'id'            => 3,
                'id_proyek'     => 3,
                'tgl_harga'     => '2026-12-03',
                'row'           => 'ROW-C',
                'id_tipe'       => '30/60',
                'lb'            => '30',
                'lt'            => '60',
                'hargajual'     => 166000000,
                'hargajual_net' => 166000000,
                'kpr'           => 156000000,
                'uang_muka'     => 10000000,
                'bphtb'         => 0,
                'biaya_adm'     => 0,
                'biaya_proses'  => 0,
                'ppn'           => 0,
                'keterangan'    => '<p>Subsidi C</p>',
                'id_filehj'     => 501,
                'is_subsidi'    => 1,
                'is_active'     => 1,
                'add_by'        => 17,
                'created_at'    => '2026-12-03 08:00:00',
                'edit_by'       => 17,
                'updated_at'    => '2026-12-03 08:00:00',
            ],
            [
                'id'            => 4,
                'id_proyek'     => 3,
                'tgl_harga'     => '2026-11-15',
                'row'           => 'ROW-OLD',
                'id_tipe'       => '30/60',
                'lb'            => '30',
                'lt'            => '60',
                'hargajual'     => 150000000,
                'hargajual_net' => 150000000,
                'kpr'           => 140000000,
                'uang_muka'     => 10000000,
                'bphtb'         => 0,
                'biaya_adm'     => 0,
                'biaya_proses'  => 0,
                'ppn'           => 0,
                'keterangan'    => '<p>Arsip Lama</p>',
                'id_filehj'     => null,
                'is_subsidi'    => 1,
                'is_active'     => 0,
                'add_by'        => 17,
                'created_at'    => '2026-11-15 08:00:00',
                'edit_by'       => 17,
                'updated_at'    => '2026-11-15 08:00:00',
            ],
            [
                'id'            => 5,
                'id_proyek'     => 99,
                'tgl_harga'     => '2026-12-04',
                'row'           => 'ROW-X',
                'id_tipe'       => '36/72',
                'lb'            => '36',
                'lt'            => '72',
                'hargajual'     => 400000000,
                'hargajual_net' => 400000000,
                'kpr'           => 350000000,
                'uang_muka'     => 50000000,
                'bphtb'         => 0,
                'biaya_adm'     => 0,
                'biaya_proses'  => 0,
                'ppn'           => 0,
                'keterangan'    => '<p>Proyek Lain</p>',
                'id_filehj'     => null,
                'is_subsidi'    => 0,
                'is_active'     => 1,
                'add_by'        => 17,
                'created_at'    => '2026-12-04 08:00:00',
                'edit_by'       => 17,
                'updated_at'    => '2026-12-04 08:00:00',
            ],
        ]);

        $this->conn->table('kavling')->insert([
            'id_kavling' => 101,
            'id_jalan'   => 10,
            'id_tipe'    => 1,
            'no_kavling' => 'A1',
            'harga_akhir' => null,
        ]);
    }
}
