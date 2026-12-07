<?php

use App\Controllers\Api\TiketMasalah\TiketMasalahController;
use App\Models\TiketMasalahFotoModel;
use App\Models\TiketMasalahModel;
use App\Models\TiketMasalahProgressModel;
use App\Models\TiketMasalahUserModel;
use App\Repositories\TiketMasalah\TiketMasalahRepository;
use App\Services\FileAccessService;
use App\Services\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use App\Services\TiketMasalah\TiketMasalahService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Services;

final class TiketMasalahApiBridgeTest extends CIUnitTestCase
{
    private BaseConnection $memoryDb;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_GET     = [];
        $_POST    = [];
        Services::resetSingle('response');
        Services::resetSingle('validation');
        $this->memoryDb = $this->createInMemoryDb();
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_GET     = [];
        $_POST    = [];
        $this->memoryDb->close();
        Services::resetSingle('response');
        Services::resetSingle('validation');
        parent::tearDown();
    }

    public function testMetaEndpointReturnsFullJsonWithFiltersAndPermissions(): void
    {
        $_SESSION['logged_in'] = 14;

        $activeProyek = $this->createMock(ActiveProyekService::class);
        $activeProyek->method('getActiveId')->willReturn(3);

        $service    = $this->buildService($activeProyek, 14);
        $controller = $this->buildController($service, $activeProyek, $this->request('api/tiket-masalah/meta', [], 'GET'));

        $response = $controller->meta();
        $body     = $this->decodeJson($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($body['success']);
        $this->assertArrayHasKey('messages', $body);
        $this->assertSame(3, $body['data']['active_project_id']);
        $this->assertCount(2, $body['data']['clusters']);
        $this->assertCount(2, $body['data']['kavlings']);
        $this->assertSame('Tipe 45 HJ', $body['data']['kavlings'][0]['tipe_unit']);
        $this->assertArrayHasKey('others', $body['data']);
        $this->assertSame([], $body['data']['others']);
        $this->assertNotEmpty($body['data']['divisions']);
        $this->assertNotEmpty($body['data']['creators']);
        $this->assertNotEmpty($body['data']['users']);
        $this->assertNotEmpty($body['data']['status_options']);
        $this->assertNotEmpty($body['data']['prioritas_options']);
        $this->assertTrue($body['data']['permissions']['can_create']);
        $this->assertTrue($body['data']['permissions']['can_comment']);
        $this->assertFalse($body['data']['permissions']['is_supervisor']);
    }

    public function testDatatableSupportsRawPaginationClusterKavlingFilterAndLegacyFormat(): void
    {
        $_SESSION['logged_in'] = 14;

        $activeProyek = $this->createMock(ActiveProyekService::class);
        $activeProyek->method('getActiveId')->willReturn(3);

        $service = $this->buildService($activeProyek, 14);

        // 1. Raw mode via JSON body + ?format=raw + X-Project-Id fallback (filter_proyek omitted)
        $rawRequest = $this->jsonRequest(
            'api/tiket-masalah/datatable?format=raw',
            [
                'page'           => 1,
                'per_page'       => 1,
                'filter_cluster' => 10,
                'filter_kavling' => 101,
                'filter_status'  => 'active',
            ],
            ['X-Project-Id' => '3']
        );

        $rawResponse = $this->buildController($service, $activeProyek, $rawRequest)->datatable();
        $rawBody     = $this->decodeJson($rawResponse);

        $this->assertSame(200, $rawResponse->getStatusCode());
        $this->assertTrue($rawBody['success']);
        $this->assertSame(1, $rawBody['data']['meta']['page']);
        $this->assertSame(1, $rawBody['data']['meta']['per_page']);
        $this->assertSame(2, $rawBody['data']['meta']['total']);
        $this->assertSame(2, $rawBody['data']['meta']['total_pages']);
        $this->assertTrue($rawBody['data']['meta']['has_more']);
        $this->assertSame(
            ['aktif' => 2, 'selesai' => 0, 'batal' => 0, 'semua' => 2],
            $rawBody['data']['summary']['status_counts']
        );
        $this->assertCount(1, $rawBody['data']['items']);

        $firstItem = $rawBody['data']['items'][0];
        $this->assertSame('Merpati', $firstItem['nama_jalan']);
        $this->assertSame('A1', $firstItem['no_kavling']);
        $this->assertSame('Cluster Aster', $firstItem['nama_cluster']);
        $this->assertSame('Tipe 45 HJ', $firstItem['tipe_unit']);
        $this->assertNotEmpty($firstItem['foto_urls']);
        $this->assertSignedUrl($firstItem['foto_urls'][0], 14);

        // 2. Legacy DataTables mode (without ?format=raw) must stay 100% intact
        $legacyRequest = $this->request(
            'api/tiket-masalah/datatable',
            [
                'draw'          => 4,
                'start'         => 0,
                'length'        => 10,
                'filter_proyek' => 3,
                'filter_status' => 'active',
            ],
            'POST'
        );

        $legacyResponse = $this->buildController($service, $activeProyek, $legacyRequest)->datatable();
        $legacyBody     = $this->decodeJson($legacyResponse);

        $this->assertSame(200, $legacyResponse->getStatusCode());
        $this->assertSame(4, $legacyBody['draw']);
        $this->assertSame(3, $legacyBody['recordsTotal']);
        $this->assertSame(3, $legacyBody['recordsFiltered']);
        $this->assertCount(3, $legacyBody['data']);
    }

    public function testDetailProgressAndListIncludeSignedUrlsTotalAndPermissionsForNonPicVsSupervisor(): void
    {
        $activeProyek = $this->createMock(ActiveProyekService::class);

        // User 21 is regular Produksi user (group_id=7 in auth_groups_users, NO session group_id -> Bearer auth simulation)
        $_SESSION['logged_in'] = 21;
        $nonPicService         = $this->buildService($activeProyek, 21);

        $detailResp = $this->buildController(
            $nonPicService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/detail', ['id_tiket_masalah' => 1])
        )->detail();
        $detailBody = $this->decodeJson($detailResp);

        $this->assertSame(200, $detailResp->getStatusCode());
        $this->assertTrue($detailBody['success']);
        $this->assertSignedUrl($detailBody['data']['foto'][0]['url'], 21);
        $this->assertFalse($detailBody['data']['permissions']['can_edit']);
        $this->assertFalse($detailBody['data']['permissions']['can_change_status']);
        $this->assertFalse($detailBody['data']['permissions']['can_pin']);
        $this->assertTrue($detailBody['data']['permissions']['can_comment']);

        // List by ref also uses signedPathUrl
        $listRepo = $this->getMockBuilder(TiketMasalahRepository::class)
            ->setConstructorArgs([$this->memoryDb])
            ->onlyMethods(['getListWithSummary'])
            ->getMock();
        $listRepo->method('getListWithSummary')->with('kavling', 101)->willReturn([
            (object) [
                'id'          => 1,
                'ref_type'    => 'kavling',
                'ref_id'      => 101,
                'foto_path_1' => 'uploads/tiket_masalah/20261201/foto1.jpg',
            ],
        ]);
        $listService = $this->buildService($activeProyek, 21, $listRepo);
        $listResp    = $this->buildController(
            $listService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/list', ['ref_type' => 'kavling', 'ref_id' => 101])
        )->list();
        $listBody = $this->decodeJson($listResp);
        $this->assertSame(200, $listResp->getStatusCode());
        $this->assertSignedUrl($listBody['data'][0]['foto_url_1'], 21);

        // Progress raw format returns { items, total, limit, offset } with signed URLs
        $progressRawResp = $this->buildController(
            $nonPicService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/progress?format=raw', ['id_tiket_masalah' => 1, 'limit' => 1, 'offset' => 1])
        )->progress();
        $progressRawBody = $this->decodeJson($progressRawResp);
        $this->assertSame(200, $progressRawResp->getStatusCode());
        $this->assertSame(2, $progressRawBody['data']['total']);
        $this->assertSame(1, $progressRawBody['data']['limit']);
        $this->assertSame(1, $progressRawBody['data']['offset']);
        $this->assertCount(1, $progressRawBody['data']['items']);
        $this->assertSignedUrl($progressRawBody['data']['items'][0]['foto_urls'][0], 21);

        // Progress legacy format keeps data as array + top-level total for tiket-masalah.js
        $progressLegacyResp = $this->buildController(
            $nonPicService,
            $activeProyek,
            $this->request('api/tiket-masalah/progress', ['id_tiket_masalah' => 1, 'limit' => 1, 'offset' => 0], 'POST')
        )->progress();
        $progressLegacyBody = $this->decodeJson($progressLegacyResp);
        $this->assertSame(200, $progressLegacyResp->getStatusCode());
        $this->assertCount(1, $progressLegacyBody['data']);
        $this->assertSame(2, $progressLegacyBody['total']);

        // User 30 is Direksi (group_id=9 in auth_groups_users, NO session group_id -> Bearer auth fallback)
        $_SESSION['logged_in'] = 30;
        $supervisorService     = $this->buildService($activeProyek, 30);
        $supDetailResp         = $this->buildController(
            $supervisorService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/detail', ['id_tiket_masalah' => 1])
        )->detail();
        $supDetailBody = $this->decodeJson($supDetailResp);

        $this->assertTrue($supDetailBody['data']['permissions']['can_edit']);
        $this->assertTrue($supDetailBody['data']['permissions']['can_change_status']);
        $this->assertTrue($supDetailBody['data']['permissions']['can_pin']);
        $this->assertTrue($supDetailBody['data']['permissions']['can_comment']);
    }

    public function testBearerFallbackAllowsAdminAndPicMutationsWhileBlockingNonPicStatusAndPin(): void
    {
        $activeProyek = $this->createMock(ActiveProyekService::class);
        $activeProyek->method('getActiveId')->willReturn(3);

        // Non-PIC user 21 (group_id=7, session group_id unset) can comment without changing status
        $_SESSION['logged_in'] = 21;
        $nonPicService         = $this->buildService($activeProyek, 21);

        $commentResp = $this->buildController(
            $nonPicService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/add-progress', [
                'id_tiket_masalah' => 1,
                'keterangan'       => 'Sudah dicek tim lapangan',
            ])
        )->addProgress();
        $this->assertSame(200, $commentResp->getStatusCode());
        $this->assertTrue($this->decodeJson($commentResp)['success']);

        // Non-PIC user 21 CANNOT change status
        $statusDeniedResp = $this->buildController(
            $nonPicService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/add-progress', [
                'id_tiket_masalah' => 1,
                'keterangan'       => 'Coba tutup tiket',
                'status'           => 'selesai',
            ])
        )->addProgress();
        $this->assertSame(403, $statusDeniedResp->getStatusCode());
        $this->assertFalse($this->decodeJson($statusDeniedResp)['success']);

        // Non-PIC user 21 CANNOT toggle pin
        $pinDeniedResp = $this->buildController(
            $nonPicService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/toggle-pin', ['id_progress' => 1])
        )->togglePin();
        $this->assertSame(403, $pinDeniedResp->getStatusCode());
        $this->assertFalse($this->decodeJson($pinDeniedResp)['success']);

        // Admin user 1 (group_id=1 in auth_groups_users, NO session group_id!) CAN toggle pin & keep legacy is_pinned field
        $_SESSION['logged_in'] = 1;
        $adminService          = $this->buildService($activeProyek, 1);

        $pinAllowedResp = $this->buildController(
            $adminService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/toggle-pin', ['id_progress' => 1])
        )->togglePin();
        $pinAllowedBody = $this->decodeJson($pinAllowedResp);
        $this->assertSame(200, $pinAllowedResp->getStatusCode());
        $this->assertTrue($pinAllowedBody['success']);
        $this->assertSame(1, $pinAllowedBody['is_pinned']);
        $this->assertSame(1, $pinAllowedBody['data']['is_pinned']);

        // Store via JSON SPA with X-Project-Id fallback returns 201 + id + data.id
        $storeResp = $this->buildController(
            $adminService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/store', [
                'ref_type'        => 'kavling',
                'ref_id'          => 101,
                'tanggal_masalah' => '2026-12-04',
                'keterangan'      => 'Retak dinding teras',
                'prioritas'       => 'urgent',
                'assigned_users'  => [21],
            ])
        )->store();
        $storeBody = $this->decodeJson($storeResp);
        $this->assertSame(201, $storeResp->getStatusCode());
        $this->assertTrue($storeBody['success']);
        $this->assertGreaterThan(0, $storeBody['id']);
        $this->assertSame($storeBody['id'], $storeBody['data']['id']);

        // Validation failure returns 422 Full JSON with errors
        $invalidStoreResp = $this->buildController(
            $adminService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/store', ['ref_type' => 'invalid'])
        )->store();
        $invalidStoreBody = $this->decodeJson($invalidStoreResp);
        $this->assertSame(422, $invalidStoreResp->getStatusCode());
        $this->assertFalse($invalidStoreBody['success']);
        $this->assertArrayHasKey('errors', $invalidStoreBody);

        // Update via JSON SPA: non-PIC returns 403, supervisor (Direksi group 9) succeeds
        $updateDeniedResp = $this->buildController(
            $nonPicService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/update', [
                'id_tiket_masalah' => 1,
                'ref_type'         => 'kavling',
                'ref_id'           => 101,
                'tanggal_masalah'  => '2026-12-01',
                'keterangan'       => 'Ubah paksa',
                'prioritas'        => 'low',
            ])
        )->update();
        $this->assertSame(403, $updateDeniedResp->getStatusCode());
        $this->assertFalse($this->decodeJson($updateDeniedResp)['success']);

        $_SESSION['logged_in'] = 30;
        $supervisorService     = $this->buildService($activeProyek, 30);
        $updateAllowedResp     = $this->buildController(
            $supervisorService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/update', [
                'id_tiket_masalah' => 1,
                'ref_type'         => 'kavling',
                'ref_id'           => 101,
                'tanggal_masalah'  => '2026-12-01',
                'keterangan'       => 'Cat mengelupas diperbarui',
                'prioritas'        => 'medium',
            ])
        )->update();
        $updateAllowedBody = $this->decodeJson($updateAllowedResp);
        $this->assertSame(200, $updateAllowedResp->getStatusCode());
        $this->assertTrue($updateAllowedBody['success']);
        $this->assertSame(1, $updateAllowedBody['id']);
        $this->assertSame(1, $updateAllowedBody['data']['id']);

        // refInfo returns Pakem 5.1/5.2 fields with Harga Jual tipe priority
        $refInfoResp = $this->buildController(
            $supervisorService,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/ref-info', ['ref_type' => 'kavling', 'ref_id' => 101])
        )->refInfo();
        $refInfoBody = $this->decodeJson($refInfoResp);
        $this->assertSame(200, $refInfoResp->getStatusCode());
        $this->assertSame('Merpati', $refInfoBody['data']['nama_jalan']);
        $this->assertSame('A1', $refInfoBody['data']['no_kavling']);
        $this->assertSame('Tipe 45 HJ', $refInfoBody['data']['tipe_rumah']);
    }

    public function testMetaOthersAndRawDatatableStatusCountsWithHasMore(): void
    {
        $_SESSION['logged_in'] = 14;

        $this->memoryDb->query("INSERT INTO others (id, id_jalan, tipe, nama, scope, points, progres) VALUES (201, 100, 'fasum', 'Taman Melati', 'siteplan', '0,0,1,0,1,1', 25)");
        $this->memoryDb->query("INSERT INTO others (id, id_jalan, tipe, nama, scope, points, progres) VALUES (202, NULL, 'jalan', 'Jalan Manual Tanpa Jalan', 'masalah', '0,0,2,0,2,2', 0)");
        $this->memoryDb->query("INSERT INTO others (id, id_jalan, tipe, nama, scope, points, progres) VALUES (203, NULL, 'fasos', 'Fasos Proyek Lain', 'masalah', '0,0,3,0,3,3', 0)");

        $this->memoryDb->query("INSERT INTO tiket_masalah (id, ref_type, ref_id, id_proyek, tanggal_masalah, keterangan, prioritas, status, pic_user_id, created_at, updated_at) VALUES (4, 'others', 202, 3, '2026-12-04', 'Aspal retak area manual', 'normal', 'selesai', 14, '2026-12-04 09:00:00', '2026-12-04 09:00:00')");
        $this->memoryDb->query("INSERT INTO tiket_masalah (id, ref_type, ref_id, id_proyek, tanggal_masalah, keterangan, prioritas, status, pic_user_id, created_at, updated_at) VALUES (5, 'kavling', 101, 3, '2026-12-04', 'Tiket batal test', 'low', 'batal', 14, '2026-12-04 10:00:00', '2026-12-04 10:00:00')");
        $this->memoryDb->query("INSERT INTO tiket_masalah (id, ref_type, ref_id, id_proyek, tanggal_masalah, keterangan, prioritas, status, pic_user_id, created_at, updated_at) VALUES (6, 'others', 203, 99, '2026-12-04', 'Tiket proyek lain', 'normal', 'dibuat', 14, '2026-12-04 11:00:00', '2026-12-04 11:00:00')");

        $activeProyek = $this->createMock(ActiveProyekService::class);
        $activeProyek->method('getActiveId')->willReturn(3);
        $service = $this->buildService($activeProyek, 14);

        // 1. meta.others includes both jalan->cluster others AND manual others linked via tiket_masalah.id_proyek
        $metaResp = $this->buildController($service, $activeProyek, $this->request('api/tiket-masalah/meta', [], 'GET'))->meta();
        $metaBody = $this->decodeJson($metaResp);

        $this->assertSame(200, $metaResp->getStatusCode());
        $this->assertCount(2, $metaBody['data']['others']);

        $othersById = [];
        foreach ($metaBody['data']['others'] as $other) {
            $othersById[(int) $other['id']] = $other;
        }

        $this->assertArrayHasKey(201, $othersById);
        $this->assertArrayHasKey(202, $othersById);
        $this->assertArrayNotHasKey(203, $othersById);
        $this->assertSame('Taman Melati', $othersById[201]['nama']);
        $this->assertSame('fasum', $othersById[201]['tipe']);
        $this->assertSame('siteplan', $othersById[201]['scope']);
        $this->assertSame('Merpati', $othersById[201]['nama_jalan']);
        $this->assertSame(10, (int) $othersById[201]['id_cluster']);
        $this->assertSame('Cluster Aster', $othersById[201]['nama_cluster']);
        $this->assertNull($othersById[202]['id_jalan']);
        $this->assertNull($othersById[202]['nama_cluster']);
        $this->assertSame('masalah', $othersById[202]['scope']);

        // 2. datatable?format=raw page 1 (per_page=2, filter_status=active): has_more=true & full status_counts
        $page1Resp = $this->buildController(
            $service,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/datatable?format=raw', [
                'page'          => 1,
                'per_page'      => 2,
                'filter_status' => 'active',
            ], ['X-Project-Id' => '3'])
        )->datatable();
        $page1Body = $this->decodeJson($page1Resp);

        $this->assertSame(200, $page1Resp->getStatusCode());
        $this->assertSame(3, $page1Body['data']['meta']['total']);
        $this->assertSame(2, $page1Body['data']['meta']['total_pages']);
        $this->assertTrue($page1Body['data']['meta']['has_more']);
        $this->assertSame(
            ['aktif' => 3, 'selesai' => 1, 'batal' => 1, 'semua' => 5],
            $page1Body['data']['summary']['status_counts']
        );

        // 3. page 2 has has_more=false
        $page2Resp = $this->buildController(
            $service,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/datatable?format=raw', [
                'page'          => 2,
                'per_page'      => 2,
                'filter_status' => 'active',
            ], ['X-Project-Id' => '3'])
        )->datatable();
        $page2Body = $this->decodeJson($page2Resp);

        $this->assertSame(200, $page2Resp->getStatusCode());
        $this->assertFalse($page2Body['data']['meta']['has_more']);
        $this->assertCount(1, $page2Body['data']['items']);

        // 4. status_counts respects non-status filters (filter_prioritas='normal') while ignoring filter_status
        $filteredResp = $this->buildController(
            $service,
            $activeProyek,
            $this->jsonRequest('api/tiket-masalah/datatable?format=raw', [
                'page'             => 1,
                'per_page'         => 15,
                'filter_status'    => 'selesai',
                'filter_prioritas' => 'normal',
            ], ['X-Project-Id' => '3'])
        )->datatable();
        $filteredBody = $this->decodeJson($filteredResp);

        $this->assertSame(200, $filteredResp->getStatusCode());
        $this->assertCount(1, $filteredBody['data']['items']);
        $this->assertFalse($filteredBody['data']['meta']['has_more']);
        $this->assertSame(
            ['aktif' => 1, 'selesai' => 1, 'batal' => 0, 'semua' => 2],
            $filteredBody['data']['summary']['status_counts']
        );
    }

    private function buildService(
        ActiveProyekService $activeProyek,
        int $userId,
        ?TiketMasalahRepository $customRepo = null
    ): TiketMasalahService {
        $repo       = $customRepo ?? new TiketMasalahRepository($this->memoryDb);
        $fileAccess = new FileAccessService($this->memoryDb);
        $notif      = $this->createMock(NotifikasiService::class);
        $menuAccess = new class ($this->memoryDb) extends MenuAccessService {
            public function __construct(BaseConnection $db)
            {
                $this->db = $db;
            }
        };

        $tiketModel    = new TiketMasalahModel($this->memoryDb);
        $userModel     = new TiketMasalahUserModel($this->memoryDb);
        $fotoModel     = new TiketMasalahFotoModel($this->memoryDb);
        $progressModel = new TiketMasalahProgressModel($this->memoryDb);

        return new class (
            $repo,
            $fileAccess,
            $notif,
            $this->memoryDb,
            $tiketModel,
            $userModel,
            $fotoModel,
            $progressModel,
            $activeProyek,
            $menuAccess,
            $userId
        ) extends TiketMasalahService {
            public function __construct(
                TiketMasalahRepository $repository,
                FileAccessService $fileAccessService,
                NotifikasiService $notifikasiService,
                BaseConnection $db,
                TiketMasalahModel $tiketModel,
                TiketMasalahUserModel $tiketUserModel,
                TiketMasalahFotoModel $tiketFotoModel,
                TiketMasalahProgressModel $tiketProgressModel,
                ActiveProyekService $activeProyekService,
                MenuAccessService $menuAccessService,
                private readonly int $forcedActorId
            ) {
                parent::__construct(
                    $repository,
                    $fileAccessService,
                    $notifikasiService,
                    $db,
                    $tiketModel,
                    $tiketUserModel,
                    $tiketFotoModel,
                    $tiketProgressModel,
                    $activeProyekService,
                    $menuAccessService
                );
            }

            public function getListByRef(string $refType, int $refId, ?int $actorId = null): array
            {
                return parent::getListByRef($refType, $refId, $actorId ?? $this->forcedActorId);
            }

            public function getDetail(int $idTiket, ?int $actorId = null): ?object
            {
                return parent::getDetail($idTiket, $actorId ?? $this->forcedActorId);
            }

            public function getProgress(int $idTiket, int $limit = 10, int $offset = 0, ?int $actorId = null): array
            {
                return parent::getProgress($idTiket, $limit, $offset, $actorId ?? $this->forcedActorId);
            }

            public function getDatatableData(array $params, ?int $actorId = null): array
            {
                return parent::getDatatableData($params, $actorId ?? $this->forcedActorId);
            }

            public function getRawDatatableData(array $params, ?int $actorId = null): array
            {
                return parent::getRawDatatableData($params, $actorId ?? $this->forcedActorId);
            }

            public function getMetaPayload(?int $projectId = null, ?int $actorId = null): array
            {
                return parent::getMetaPayload($projectId, $actorId ?? $this->forcedActorId);
            }

            public function createTiket(array $data, array $files, ?int $actorId = null): array
            {
                return parent::createTiket($data, $files, $actorId ?? $this->forcedActorId);
            }

            public function updateTiket(int $idTiket, array $data, array $files, ?int $actorId = null): array
            {
                return parent::updateTiket($idTiket, $data, $files, $actorId ?? $this->forcedActorId);
            }

            public function addProgress(int $idTiket, array $data, array $files, ?int $actorId = null): array
            {
                return parent::addProgress($idTiket, $data, $files, $actorId ?? $this->forcedActorId);
            }

            public function togglePinProgress(int $idProgress, ?int $actorId = null): array
            {
                return parent::togglePinProgress($idProgress, $actorId ?? $this->forcedActorId);
            }
        };
    }

    private function buildController(
        TiketMasalahService $service,
        ActiveProyekService $activeProyek,
        IncomingRequest $request
    ): TiketMasalahController {
        $controller = new TiketMasalahController($service, $activeProyek);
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

    private function assertSignedUrl(string $url, int $expectedUid): void
    {
        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $query);

        $this->assertArrayHasKey('expires', $query);
        $this->assertArrayHasKey('uid', $query);
        $this->assertArrayHasKey('sig', $query);
        $this->assertArrayHasKey('path', $query);
        $this->assertSame((string) $expectedUid, (string) $query['uid']);
        $this->assertNotEmpty($query['sig']);
    }

    private function createInMemoryDb(): BaseConnection
    {
        $db = Database::connect([
            'DBDriver' => 'SQLite3',
            'database' => ':memory:',
            'DBDebug'  => true,
        ], false);

        $statements = [
            'CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT, name TEXT, active INTEGER DEFAULT 1, deleted_at TEXT NULL)',
            'CREATE TABLE auth_groups (id INTEGER PRIMARY KEY, name TEXT)',
            'CREATE TABLE auth_groups_users (group_id INTEGER, user_id INTEGER)',
            'CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER, nama_cluster TEXT, deleted_at TEXT NULL)',
            'CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT, deleted_at TEXT NULL)',
            'CREATE TABLE tipe (id_tipe INTEGER PRIMARY KEY, tipe_rumah TEXT, no_tipe_rumah TEXT, lb TEXT, lt TEXT, keterangan TEXT)',
            'CREATE TABLE hargajual (id INTEGER PRIMARY KEY, id_tipe TEXT, lb TEXT, lt TEXT)',
            'CREATE TABLE mkdt (id_mkdt INTEGER PRIMARY KEY, id_hargajual INTEGER)',
            'CREATE TABLE kavling (id_kavling INTEGER PRIMARY KEY, id_jalan INTEGER, id_tipe INTEGER, id_mkdt INTEGER, id_produksi INTEGER, harga_akhir INTEGER, no_kavling TEXT, tipe_manual TEXT)',
            'CREATE TABLE others (id INTEGER PRIMARY KEY, id_jalan INTEGER, tipe TEXT, nama TEXT, scope TEXT, points TEXT, progres INTEGER DEFAULT 0)',
            'CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY, nama_proyek TEXT)',
            'CREATE TABLE produksi (id_produksi INTEGER PRIMARY KEY, progres_bangunan INTEGER DEFAULT 0)',
            'CREATE TABLE tiket_masalah (id INTEGER PRIMARY KEY AUTOINCREMENT, ref_type TEXT, ref_id INTEGER, id_proyek INTEGER, tanggal_masalah TEXT, tanggal_kunjungan TEXT NULL, keterangan TEXT, prioritas TEXT, status TEXT, pic_user_id INTEGER, created_at TEXT, updated_at TEXT)',
            'CREATE TABLE tiket_masalah_foto (id INTEGER PRIMARY KEY AUTOINCREMENT, id_tiket_masalah INTEGER, file_path TEXT, file_name TEXT, uploaded_by INTEGER, created_at TEXT)',
            'CREATE TABLE tiket_masalah_progress (id INTEGER PRIMARY KEY AUTOINCREMENT, id_tiket_masalah INTEGER, user_id INTEGER, keterangan TEXT, status_sebelum TEXT NULL, status_sesudah TEXT NULL, is_pin_requested INTEGER DEFAULT 0, is_pinned INTEGER DEFAULT 0, foto_paths TEXT NULL, created_at TEXT)',
            'CREATE TABLE tiket_masalah_user (id INTEGER PRIMARY KEY AUTOINCREMENT, id_tiket_masalah INTEGER, user_id INTEGER, created_at TEXT)',
        ];

        foreach ($statements as $sql) {
            $db->query($sql);
        }

        $db->query("INSERT INTO auth_groups (id, name) VALUES (1, 'Admin'), (7, 'Produksi'), (9, 'Direksi')");
        $db->query("INSERT INTO users (id, username, name, active) VALUES (1, 'admin', 'Admin', 1), (14, 'pic_user', 'PIC User', 1), (21, 'produksi_a', 'Produksi A', 1), (30, 'direksi_1', 'Direksi 1', 1)");
        $db->query("INSERT INTO auth_groups_users (group_id, user_id) VALUES (1, 1), (7, 14), (7, 21), (9, 30)");

        $db->query("INSERT INTO proyek (id_proyek, nama_proyek) VALUES (3, 'Grand Harmoni')");
        $db->query("INSERT INTO cluster (id_cluster, id_proyek, nama_cluster) VALUES (10, 3, 'Cluster Aster'), (11, 3, 'Cluster Lily')");
        $db->query("INSERT INTO jalan (id_jalan, id_cluster, nama_jalan) VALUES (100, 10, 'Merpati'), (110, 11, 'Kenari')");
        $db->query("INSERT INTO tipe (id_tipe, tipe_rumah, no_tipe_rumah, lb, lt, keterangan) VALUES (1, 'Tipe 36 Kav', '36', '36', '60', 'Standar'), (2, 'Tipe 45 HJ', '45', '45', '72', 'Hook')");
        $db->query("INSERT INTO hargajual (id, id_tipe, lb, lt) VALUES (50, '2', '45', '72')");
        $db->query("INSERT INTO mkdt (id_mkdt, id_hargajual) VALUES (70, 50)");
        $db->query("INSERT INTO produksi (id_produksi, progres_bangunan) VALUES (80, 65)");
        $db->query("INSERT INTO kavling (id_kavling, id_jalan, id_tipe, id_mkdt, id_produksi, harga_akhir, no_kavling, tipe_manual) VALUES (101, 100, 1, 70, 80, 0, 'A1', NULL), (102, 110, 1, NULL, NULL, 0, 'B2', NULL)");

        $db->query("INSERT INTO tiket_masalah (id, ref_type, ref_id, id_proyek, tanggal_masalah, keterangan, prioritas, status, pic_user_id, created_at, updated_at) VALUES (1, 'kavling', 101, 3, '2026-12-01', 'Cat mengelupas', 'urgent', 'dalam_proses', 14, '2026-12-01 09:00:00', '2026-12-01 09:00:00')");
        $db->query("INSERT INTO tiket_masalah (id, ref_type, ref_id, id_proyek, tanggal_masalah, keterangan, prioritas, status, pic_user_id, created_at, updated_at) VALUES (2, 'kavling', 101, 3, '2026-12-02', 'Kusen pintu miring', 'medium', 'dibuat', 14, '2026-12-02 10:00:00', '2026-12-02 10:00:00')");
        $db->query("INSERT INTO tiket_masalah (id, ref_type, ref_id, id_proyek, tanggal_masalah, keterangan, prioritas, status, pic_user_id, created_at, updated_at) VALUES (3, 'kavling', 102, 3, '2026-12-03', 'Keramik retak', 'normal', 'dibuat', 14, '2026-12-03 11:00:00', '2026-12-03 11:00:00')");

        $db->query("INSERT INTO tiket_masalah_foto (id, id_tiket_masalah, file_path, file_name, uploaded_by, created_at) VALUES (1, 1, 'uploads/tiket_masalah/20261201/foto1.jpg', 'foto1.jpg', 14, '2026-12-01 09:00:00'), (2, 2, 'uploads/tiket_masalah/20261202/foto2.jpg', 'foto2.jpg', 14, '2026-12-02 10:00:00')");
        $db->query("INSERT INTO tiket_masalah_progress (id, id_tiket_masalah, user_id, keterangan, status_sebelum, status_sesudah, is_pinned, foto_paths, created_at) VALUES (1, 1, 14, 'Mulai perbaikan', 'dibuat', 'dalam_proses', 0, 'uploads/tiket_masalah/20261201/prog1.jpg', '2026-12-01 10:00:00')");
        $db->query("INSERT INTO tiket_masalah_progress (id, id_tiket_masalah, user_id, keterangan, status_sebelum, status_sesudah, is_pinned, foto_paths, created_at) VALUES (2, 1, 21, 'Cek material', NULL, NULL, 0, NULL, '2026-12-01 11:00:00')");

        return $db;
    }
}
