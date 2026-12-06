<?php

use App\Controllers\Api\UserManagement\KaryawanController;
use App\Controllers\Api\UserManagement\PenggunaController;
use App\Repositories\UserManagement\PenggunaRepository;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Services;

final class UserManagementApiBridgeTest extends CIUnitTestCase
{
    private BaseConnection $conn;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_GET     = [];
        $_POST    = [];
        $_COOKIE  = [];
        cache()->clean();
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
        $_COOKIE  = [];
        cache()->clean();
        Services::resetSingle('response');
        Services::resetSingle('validation');
        Services::resetSingle('session');
        Services::resetSingle('authentication');
        Services::resetSingle('authorization');
        parent::tearDown();
    }

    public function testKaryawanMetaGuardPaginationFiltersAndLegacyCompatibility(): void
    {
        // Non-admin without karyawan menu -> 403 JSON
        $this->actAs(20);
        $forbiddenMeta = $this->karyawanController(
            $this->request('api/karyawan/meta', [], 'GET')
        )->meta();
        $this->assertSame(403, $forbiddenMeta->getStatusCode());
        $this->assertFalse($this->decodeJson($forbiddenMeta)['success']);

        // Admin -> 200 meta with normalized options
        $this->actAs(1);
        $metaResp = $this->karyawanController(
            $this->request('api/karyawan/meta', [], 'GET')
        )->meta();
        $metaBody = $this->decodeJson($metaResp);

        $this->assertSame(200, $metaResp->getStatusCode());
        $this->assertTrue($metaBody['success']);
        $this->assertNotEmpty($metaBody['data']['divisi_options']);
        $this->assertSame('Admin', $metaBody['data']['divisi_options'][0]['name']);
        $this->assertNotEmpty($metaBody['data']['level_options']);
        $this->assertTrue($metaBody['data']['permissions']['can_manage']);

        // Raw paginated list with filters, summary & search
        $rawResp = $this->karyawanController(
            $this->jsonRequest('api/karyawan/getall?format=raw', [
                'page'      => 1,
                'per_page'  => 2,
                'id_divisi' => 7,
                'status'    => 1,
            ])
        )->getAll();
        $rawBody = $this->decodeJson($rawResp);

        $this->assertSame(200, $rawResp->getStatusCode());
        $this->assertTrue($rawBody['success']);
        $this->assertSame(1, $rawBody['data']['meta']['page']);
        $this->assertSame(2, $rawBody['data']['meta']['per_page']);
        $this->assertSame(2, $rawBody['data']['meta']['total']);
        $this->assertSame(2, $rawBody['data']['summary']['aktif']);
        $this->assertSame(1, $rawBody['data']['summary']['linked_user']);
        $this->assertCount(2, $rawBody['data']['items']);

        $searchResp = $this->karyawanController(
            $this->request('api/karyawan/getall?format=raw', [
                'search'    => 'Dewi',
                'id_level'  => 3,
                'status'    => 0,
                'page'      => 1,
                'per_page'  => 10,
            ], 'GET')
        )->getAll();
        $searchBody = $this->decodeJson($searchResp);
        $this->assertSame(200, $searchResp->getStatusCode());
        $this->assertSame(1, $searchBody['data']['meta']['total']);
        $this->assertSame('K004', $searchBody['data']['items'][0]['nik']);
        $this->assertSame(0, $searchBody['data']['summary']['aktif']);
        $this->assertSame(1, $searchBody['data']['summary']['nonaktif']);

        // Legacy DataTables without ?format=raw remains intact
        $legacyResp = $this->karyawanController(
            $this->request('api/karyawan/getall', [], 'POST')
        )->getAll();
        $legacyBody = $this->decodeJson($legacyResp);

        $this->assertSame(200, $legacyResp->getStatusCode());
        $this->assertArrayHasKey('data', $legacyBody);
        $this->assertArrayHasKey('token', $legacyBody);
        $this->assertTrue(array_is_list($legacyBody['data'][0]));
        $this->assertStringContainsString('onclick="edit(', $legacyBody['data'][0][5]);
    }

    public function testKaryawanCrudSyncsLinkedUserAndSyncPermissionClearsOldPermissions(): void
    {
        $this->actAs(1);

        // Add karyawan with validation 422 on duplicate NIK
        $dupResp = $this->karyawanController(
            $this->jsonRequest('api/karyawan/add?format=raw', [
                'nik'           => 'K001',
                'nama_karyawan' => 'Duplikat',
            ])
        )->add();
        $this->assertSame(422, $dupResp->getStatusCode());
        $this->assertArrayHasKey('nik', $this->decodeJson($dupResp)['errors']);

        // Valid add -> 201 Created
        $addResp = $this->karyawanController(
            $this->jsonRequest('api/karyawan/add?format=raw', [
                'nik'           => 'K099',
                'nama_karyawan' => 'Siti Baru',
                'id_divisi'     => 7,
                'id_level'      => 2,
                'status'        => 1,
            ])
        )->add();
        $addBody = $this->decodeJson($addResp);
        $this->assertSame(201, $addResp->getStatusCode());
        $this->assertTrue($addBody['success']);
        $this->assertSame('K099', $addBody['data']['nik']);

        // Invalid add (empty nama_karyawan & invalid id_divisi) -> 422 errors map
        $invalidAddResp = $this->karyawanController(
            $this->jsonRequest('api/karyawan/add?format=raw', [
                'nik'           => 'K100',
                'nama_karyawan' => '',
                'id_divisi'     => 'abc',
            ])
        )->add();
        $invalidAddBody = $this->decodeJson($invalidAddResp);
        $this->assertSame(422, $invalidAddResp->getStatusCode());
        $this->assertArrayHasKey('nama_karyawan', $invalidAddBody['errors']);
        $this->assertArrayHasKey('id_divisi', $invalidAddBody['errors']);

        // getOne?format=raw -> 200 & 404
        $oneResp = $this->karyawanController(
            $this->request('api/karyawan/getone?format=raw', ['nik' => 'K099'], 'GET')
        )->getOne();
        $this->assertSame(200, $oneResp->getStatusCode());
        $this->assertSame('Siti Baru', $this->decodeJson($oneResp)['data']['nama_karyawan']);

        $notFoundOne = $this->karyawanController(
            $this->request('api/karyawan/getone?format=raw', ['nik' => 'NOPE'], 'GET')
        )->getOne();
        $this->assertSame(404, $notFoundOne->getStatusCode());

        // Edit K002 (linked to user 20, currently has permission 2) -> change to divisi 3 & level 3
        $editResp = $this->karyawanController(
            $this->jsonRequest('api/karyawan/edit?format=raw', [
                'nik'           => 'K002',
                'nama_karyawan' => 'Budi Updated',
                'id_divisi'     => 3,
                'id_level'      => 3,
                'status'        => 1,
            ])
        )->edit();
        $this->assertSame(200, $editResp->getStatusCode());

        // Edit validation 422 & 404
        $invalidEditResp = $this->karyawanController(
            $this->jsonRequest('api/karyawan/edit?format=raw', [
                'nik'           => 'K099',
                'nama_karyawan' => '',
            ])
        )->edit();
        $this->assertSame(422, $invalidEditResp->getStatusCode());
        $this->assertArrayHasKey('nama_karyawan', $this->decodeJson($invalidEditResp)['errors']);

        $notFoundEdit = $this->karyawanController(
            $this->jsonRequest('api/karyawan/edit?format=raw', [
                'nik'           => 'NOPE',
                'nama_karyawan' => 'Ghost',
            ])
        )->edit();
        $this->assertSame(404, $notFoundEdit->getStatusCode());

        // Toggle status via remove?format=raw -> 200 & 404
        $removeResp = $this->karyawanController(
            $this->jsonRequest('api/karyawan/remove?format=raw', [
                'nik'    => 'K099',
                'status' => 1,
            ])
        )->remove();
        $removeBody = $this->decodeJson($removeResp);
        $this->assertSame(200, $removeResp->getStatusCode());
        $this->assertSame(0, $removeBody['data']['status']);

        $notFoundRemove = $this->karyawanController(
            $this->jsonRequest('api/karyawan/remove?format=raw', ['nik' => 'NOPE'])
        )->remove();
        $this->assertSame(404, $notFoundRemove->getStatusCode());

        // Verify old permission (2) was removed and only new permission (3) exists
        $userPerms = $this->conn->table('auth_users_permissions')
            ->where('user_id', 20)
            ->get()
            ->getResultArray();
        $this->assertCount(1, $userPerms);
        $this->assertSame(3, (int) $userPerms[0]['permission_id']);

        // Also test syncPermission directly with 0 -> clears all user permissions
        $repo = new PenggunaRepository();
        $repo->syncPermission(20, 0);
        $this->assertSame(
            0,
            $this->conn->table('auth_users_permissions')->where('user_id', 20)->countAllResults()
        );
    }

    public function testPenggunaMetaAccessGuardAndZeroSensitiveColumnLeakage(): void
    {
        // 1. User 20 without pengguna menu -> 403 on meta, getAll, getOne, add, edit, remove
        $this->actAs(20);
        $this->assertSame(403, $this->penggunaController($this->request('api/pengguna/meta', [], 'GET'))->meta()->getStatusCode());
        $this->assertSame(403, $this->penggunaController($this->request('api/pengguna/getall?format=raw', [], 'GET'))->getAll()->getStatusCode());
        $this->assertSame(403, $this->penggunaController($this->request('api/pengguna/getone?format=raw', ['id_user' => 1], 'GET'))->getOne()->getStatusCode());
        $this->assertSame(403, $this->penggunaController($this->jsonRequest('api/pengguna/add?format=raw', []))->add()->getStatusCode());
        $this->assertSame(403, $this->penggunaController($this->jsonRequest('api/pengguna/edit_user?format=raw', []))->edit_user()->getStatusCode());
        $this->assertSame(403, $this->penggunaController($this->jsonRequest('api/pengguna/remove?format=raw', []))->remove()->getStatusCode());

        // 2. Non-admin granted pengguna/setuser menu WITHOUT auth.devices.manage -> can_manage_devices = false
        $this->actAs(21);
        $nonAdminMeta = $this->penggunaController($this->request('api/pengguna/meta', [], 'GET'))->meta();
        $nonAdminBody = $this->decodeJson($nonAdminMeta);
        $this->assertSame(200, $nonAdminMeta->getStatusCode());
        $this->assertTrue($nonAdminBody['data']['permissions']['can_manage']);
        $this->assertFalse($nonAdminBody['data']['permissions']['can_manage_devices']);

        // 3. Admin (user 1) -> can_manage_devices = true & unlinked_karyawan normalized
        $this->actAs(1);
        $metaResp = $this->penggunaController($this->request('api/pengguna/meta', [], 'GET'))->meta();
        $metaBody = $this->decodeJson($metaResp);

        $this->assertSame(200, $metaResp->getStatusCode());
        $this->assertTrue($metaBody['success']);
        $this->assertTrue($metaBody['data']['permissions']['can_manage']);
        $this->assertTrue($metaBody['data']['permissions']['can_manage_devices']);
        $this->assertCount(2, $metaBody['data']['unlinked_karyawan']);
        $this->assertSame('K003', $metaBody['data']['unlinked_karyawan'][0]['nik']);
        $this->assertSame('Produksi', $metaBody['data']['unlinked_karyawan'][0]['divisi']);
        $this->assertSame('Staff', $metaBody['data']['unlinked_karyawan'][0]['level']);
        $this->assertSame('Aktif', $metaBody['data']['unlinked_karyawan'][0]['status_label']);

        // 4. getAll?format=raw & getOne?format=raw NEVER expose password_hash/reset_hash/activate_hash
        $listResp = $this->penggunaController($this->request('api/pengguna/getall?format=raw', [], 'GET'))->getAll();
        $listBody = $this->decodeJson($listResp);
        $this->assertSame(200, $listResp->getStatusCode());
        foreach ($listBody['data']['items'] as $item) {
            $this->assertArrayNotHasKey('password_hash', $item);
            $this->assertArrayNotHasKey('reset_hash', $item);
            $this->assertArrayNotHasKey('activate_hash', $item);
        }

        $oneResp = $this->penggunaController($this->request('api/pengguna/getone?format=raw', ['id_user' => 20], 'GET'))->getOne();
        $oneBody = $this->decodeJson($oneResp);
        $this->assertSame(200, $oneResp->getStatusCode());
        $this->assertSame('budi_prod', $oneBody['data']['username']);
        $this->assertArrayNotHasKey('password_hash', $oneBody['data']);
        $this->assertArrayNotHasKey('reset_hash', $oneBody['data']);
        $this->assertArrayNotHasKey('activate_hash', $oneBody['data']);

        // 5. Legacy getAll & getOne without ?format=raw remain intact and safe
        $legacyListResp = $this->penggunaController($this->request('api/pengguna/getall', [], 'POST'))->getAll();
        $legacyListBody = $this->decodeJson($legacyListResp);
        $this->assertSame(200, $legacyListResp->getStatusCode());
        $this->assertArrayHasKey('data', $legacyListBody);
        $this->assertArrayHasKey('token', $legacyListBody);
        $this->assertStringContainsString('manageDevices(', $legacyListBody['data'][0][7]);

        $legacyOneResp = $this->penggunaController($this->request('api/pengguna/getone', ['id_user' => 20], 'POST'))->getOne();
        $legacyOneBody = $this->decodeJson($legacyOneResp);
        $this->assertSame(200, $legacyOneResp->getStatusCode());
        $this->assertSame('budi_prod', $legacyOneBody['username']);
        $this->assertArrayHasKey('token', $legacyOneBody);
        $this->assertArrayNotHasKey('password_hash', $legacyOneBody);
    }

    public function testPenggunaRawPaginationFiltersAndSummary(): void
    {
        $this->actAs(1);

        // Search by NIK / username / email / nama_karyawan
        $searchResp = $this->penggunaController(
            $this->jsonRequest('api/pengguna/getall?format=raw', [
                'search'   => 'K002',
                'page'     => 1,
                'per_page' => 10,
            ])
        )->getAll();
        $searchBody = $this->decodeJson($searchResp);
        $this->assertSame(200, $searchResp->getStatusCode());
        $this->assertSame(1, $searchBody['data']['meta']['total']);
        $this->assertSame(20, $searchBody['data']['items'][0]['id']);

        // Filter active=0
        $inactiveResp = $this->penggunaController(
            $this->request('api/pengguna/getall?format=raw', [
                'active'   => '0',
                'page'     => 1,
                'per_page' => 10,
            ], 'GET')
        )->getAll();
        $inactiveBody = $this->decodeJson($inactiveResp);
        $this->assertSame(200, $inactiveResp->getStatusCode());
        $this->assertSame(1, $inactiveBody['data']['meta']['total']);
        $this->assertSame(22, $inactiveBody['data']['items'][0]['id']);
        $this->assertSame(['total' => 1, 'aktif' => 0, 'nonaktif' => 1], $inactiveBody['data']['summary']);

        // Filter id_divisi=7 + pagination
        $divResp = $this->penggunaController(
            $this->request('api/pengguna/getall?format=raw', [
                'id_divisi' => 7,
                'page'      => 1,
                'per_page'  => 1,
            ], 'GET')
        )->getAll();
        $divBody = $this->decodeJson($divResp);
        $this->assertSame(200, $divResp->getStatusCode());
        $this->assertSame(2, $divBody['data']['meta']['total']);
        $this->assertSame(2, $divBody['data']['meta']['last_page']);
        $this->assertCount(1, $divBody['data']['items']);
    }

    public function testPenggunaAddEditToggleRawValidationAndAlreadyLinkedGuard(): void
    {
        $this->actAs(1);

        // 1. Add user for already-linked karyawan (K002 -> user 20) -> 422 & must not overwrite
        $alreadyLinkedResp = $this->penggunaController(
            $this->jsonRequest('api/pengguna/add?format=raw', [
                'nik'      => 'K002',
                'username' => 'new_user_x',
                'email'    => 'newx@sigapp.dev',
                'password' => 'secret123',
            ])
        )->add();
        $alreadyLinkedBody = $this->decodeJson($alreadyLinkedResp);
        $this->assertSame(422, $alreadyLinkedResp->getStatusCode());
        $this->assertFalse($alreadyLinkedBody['success']);
        $this->assertArrayHasKey('nik', $alreadyLinkedBody['errors']);
        $this->assertSame(
            20,
            (int) $this->conn->table('karyawan')->where('nik', 'K002')->get()->getRow()->id_user
        );

        // 2. Add user with invalid validation fields -> 422 with errors map
        $invalidAddResp = $this->penggunaController(
            $this->jsonRequest('api/pengguna/add?format=raw', [
                'nik'      => 'K003',
                'username' => 'ab',
                'email'    => 'not-an-email',
                'password' => '12',
            ])
        )->add();
        $invalidAddBody = $this->decodeJson($invalidAddResp);
        $this->assertSame(422, $invalidAddResp->getStatusCode());
        $this->assertArrayHasKey('username', $invalidAddBody['errors']);
        $this->assertArrayHasKey('email', $invalidAddBody['errors']);
        $this->assertArrayHasKey('password', $invalidAddBody['errors']);

        // 3. Valid add for unlinked karyawan K003 -> 201 Created + links karyawan + assigns group & permission
        $validAddResp = $this->penggunaController(
            $this->jsonRequest('api/pengguna/add?format=raw', [
                'nik'      => 'K003',
                'username' => 'andi_prod',
                'email'    => 'andi@sigapp.dev',
                'password' => 'secret123',
                'active'   => 1,
            ])
        )->add();
        $validAddBody = $this->decodeJson($validAddResp);
        $this->assertSame(201, $validAddResp->getStatusCode(), (string) $validAddResp->getBody());
        $this->assertTrue($validAddBody['success']);
        $newUserId = (int) $validAddBody['data']['id'];
        $this->assertGreaterThan(0, $newUserId);
        $this->assertSame('K003', $validAddBody['data']['nik']);
        $this->assertArrayNotHasKey('password_hash', $validAddBody['data']);

        // Verify K003 is no longer in meta().unlinked_karyawan
        $afterMeta = $this->decodeJson(
            $this->penggunaController($this->request('api/pengguna/meta', [], 'GET'))->meta()
        );
        $unlinkedNiks = array_column($afterMeta['data']['unlinked_karyawan'], 'nik');
        $this->assertNotContains('K003', $unlinkedNiks);
        $this->assertContains('K004', $unlinkedNiks);

        // 4. Edit user with blank password preserves password_hash & updates email
        $originalHash = (string) $this->conn->table('users')->where('id', $newUserId)->get()->getRow()->password_hash;
        $editResp = $this->penggunaController(
            $this->jsonRequest('api/pengguna/edit_user?format=raw', [
                'id'       => $newUserId,
                'nik'      => 'K003',
                'username' => 'andi_prod',
                'email'    => 'andi.updated@sigapp.dev',
                'password' => '',
                'active'   => 1,
            ])
        )->edit_user();
        $editBody = $this->decodeJson($editResp);
        $this->assertSame(200, $editResp->getStatusCode());
        $this->assertSame('andi.updated@sigapp.dev', $editBody['data']['email']);
        $this->assertSame(
            $originalHash,
            (string) $this->conn->table('users')->where('id', $newUserId)->get()->getRow()->password_hash
        );

        // 5. Edit user with unknown ID -> 404 JSON
        $notFoundEdit = $this->penggunaController(
            $this->jsonRequest('api/pengguna/edit?format=raw', ['id' => 99999, 'username' => 'ghost'])
        )->edit();
        $this->assertSame(404, $notFoundEdit->getStatusCode());

        // 6. Toggle active status via remove?format=raw
        $deactivateResp = $this->penggunaController(
            $this->jsonRequest('api/pengguna/remove?format=raw', [
                'id'     => $newUserId,
                'active' => 1,
            ])
        )->remove();
        $deactivateBody = $this->decodeJson($deactivateResp);
        $this->assertSame(200, $deactivateResp->getStatusCode());
        $this->assertSame(0, $deactivateBody['data']['active']);
        $this->assertSame('Pengguna berhasil dinonaktifkan', $deactivateBody['messages']);
    }

    public function testAdminDeviceRevokeRoutesExcludeCsrfFilter(): void
    {
        $routes = Services::routes(false);
        $routes->resetRoutes();
        require APPPATH . 'Config/Routes.php';

        $revokeRequest = $this->request('api/admin/users/10/devices/7/revoke', [], 'POST');
        $revokeRouter  = Services::router($routes, $revokeRequest, false);
        $revokeRouter->handle('api/admin/users/10/devices/7/revoke');
        $this->assertSame(['login'], $revokeRouter->getFilters());
        $this->assertNotContains('csrf', $revokeRouter->getFilters());

        $revokeAllRequest = $this->request('api/admin/users/10/devices/revoke-all', [], 'POST');
        $revokeAllRouter  = Services::router($routes, $revokeAllRequest, false);
        $revokeAllRouter->handle('api/admin/users/10/devices/revoke-all');
        $this->assertSame(['login'], $revokeAllRouter->getFilters());
        $this->assertNotContains('csrf', $revokeAllRouter->getFilters());

        $penggunaMetaRouter = Services::router($routes, $this->request('api/pengguna/meta', [], 'GET'), false);
        $penggunaMetaRouter->handle('api/pengguna/meta');
        $this->assertSame('\App\Controllers\Api\UserManagement\PenggunaController', $penggunaMetaRouter->controllerName());
        $this->assertSame('meta', $penggunaMetaRouter->methodName());
    }

    private function actAs(int $userId): void
    {
        cache()->clean();
        Services::resetSingle('authentication');
        Services::resetSingle('authorization');
        Services::session()->set('logged_in', $userId);
        $_SESSION['logged_in'] = $userId;
    }

    private function karyawanController(IncomingRequest $request): KaryawanController
    {
        $controller = new KaryawanController();
        $response   = Services::response(config('App'), false);
        $controller->initController($request, $response, Services::logger());

        return $controller;
    }

    private function penggunaController(IncomingRequest $request): PenggunaController
    {
        $controller = new PenggunaController();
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

    private function jsonRequest(string $path, array $payload = []): IncomingRequest
    {
        $config  = config('App');
        $uri     = new URI('http://example.com/' . ltrim($path, '/'));
        $body    = json_encode($payload, JSON_THROW_ON_ERROR);
        $request = new IncomingRequest($config, $uri, $body, new UserAgent());
        $request->setMethod('POST');
        $request->setHeader('Content-Type', 'application/json');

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
            'db_menu_user_access',
            'db_menu_roles',
            'db_menus',
            'db_auth_users_permissions',
            'db_auth_groups_permissions',
            'db_auth_permissions',
            'db_auth_groups_users',
            'db_auth_groups',
            'db_karyawan',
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
            profile_photo TEXT NULL,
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

        $this->conn->query('CREATE TABLE db_karyawan (
            nik TEXT PRIMARY KEY,
            nama_karyawan TEXT NOT NULL,
            id_user INTEGER NULL,
            id_divisi INTEGER NULL,
            id_level INTEGER NULL,
            status INTEGER DEFAULT 1
        )');

        $this->conn->query('CREATE TABLE db_auth_groups (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_auth_groups_users (
            group_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL
        )');

        $this->conn->query('CREATE TABLE db_auth_permissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_auth_groups_permissions (
            group_id INTEGER NOT NULL,
            permission_id INTEGER NOT NULL
        )');

        $this->conn->query('CREATE TABLE db_auth_users_permissions (
            user_id INTEGER NOT NULL,
            permission_id INTEGER NOT NULL
        )');

        $this->conn->query('CREATE TABLE db_menus (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            parent_id INTEGER DEFAULT 0,
            title TEXT NOT NULL,
            url TEXT NOT NULL,
            icon TEXT NULL,
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1
        )');

        $this->conn->query('CREATE TABLE db_menu_roles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_groups INTEGER NOT NULL,
            id_menu INTEGER NOT NULL,
            created_at TEXT NULL,
            updated_at TEXT NULL
        )');

        $this->conn->query('CREATE TABLE db_menu_user_access (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_user INTEGER NOT NULL,
            id_menu INTEGER NOT NULL,
            access_type TEXT NOT NULL,
            created_at TEXT NULL,
            updated_at TEXT NULL
        )');

        $this->conn->resetDataCache();
    }

    private function seedFixtures(): void
    {
        $this->conn->table('auth_groups')->insertBatch([
            ['id' => 1, 'name' => 'Admin', 'description' => 'Administrator'],
            ['id' => 3, 'name' => 'Keuangan', 'description' => 'Keuangan'],
            ['id' => 7, 'name' => 'Produksi', 'description' => 'Produksi'],
        ]);

        $this->conn->table('auth_permissions')->insertBatch([
            ['id' => 1, 'name' => 'auth.devices.manage', 'description' => 'Kelola perangkat'],
            ['id' => 2, 'name' => 'Staff', 'description' => 'Level Staff'],
            ['id' => 3, 'name' => 'Supervisor', 'description' => 'Level Supervisor'],
        ]);

        $this->conn->table('auth_groups_permissions')->insert([
            'group_id'      => 1,
            'permission_id' => 1,
        ]);

        $this->conn->table('users')->insertBatch([
            [
                'id'            => 1,
                'email'         => 'admin@sigapp.dev',
                'username'      => 'admin_sys',
                'name'          => 'Admin Utama',
                'password_hash' => '$2y$10$secretHashAdmin123456789012345678901234567890123',
                'reset_hash'    => 'reset-secret-1',
                'activate_hash' => 'act-secret-1',
                'active'        => 1,
            ],
            [
                'id'            => 20,
                'email'         => 'budi@sigapp.dev',
                'username'      => 'budi_prod',
                'name'          => 'Budi Santoso',
                'password_hash' => '$2y$10$secretHashBudi1234567890123456789012345678901234',
                'reset_hash'    => 'reset-secret-20',
                'activate_hash' => 'act-secret-20',
                'active'        => 1,
            ],
            [
                'id'            => 21,
                'email'         => 'hr@sigapp.dev',
                'username'      => 'hr_keuangan',
                'name'          => 'Rina HR',
                'password_hash' => '$2y$10$secretHashRina1234567890123456789012345678901234',
                'reset_hash'    => null,
                'activate_hash' => null,
                'active'        => 1,
            ],
            [
                'id'            => 22,
                'email'         => 'nonaktif@sigapp.dev',
                'username'      => 'dedi_nonaktif',
                'name'          => 'Dedi Nonaktif',
                'password_hash' => '$2y$10$secretHashDedi1234567890123456789012345678901234',
                'reset_hash'    => null,
                'activate_hash' => null,
                'active'        => 0,
            ],
        ]);

        $this->conn->table('auth_groups_users')->insertBatch([
            ['group_id' => 1, 'user_id' => 1],
            ['group_id' => 7, 'user_id' => 20],
            ['group_id' => 3, 'user_id' => 21],
            ['group_id' => 7, 'user_id' => 22],
        ]);

        $this->conn->table('auth_users_permissions')->insert([
            'user_id'       => 20,
            'permission_id' => 2,
        ]);

        $this->conn->table('karyawan')->insertBatch([
            ['nik' => 'K001', 'nama_karyawan' => 'Admin Utama', 'id_user' => 1, 'id_divisi' => 1, 'id_level' => 3, 'status' => 1],
            ['nik' => 'K002', 'nama_karyawan' => 'Budi Santoso', 'id_user' => 20, 'id_divisi' => 7, 'id_level' => 2, 'status' => 1],
            ['nik' => 'K005', 'nama_karyawan' => 'Dedi Nonaktif', 'id_user' => 22, 'id_divisi' => 7, 'id_level' => 2, 'status' => 0],
            ['nik' => 'K003', 'nama_karyawan' => 'Andi Unlinked', 'id_user' => null, 'id_divisi' => 7, 'id_level' => 2, 'status' => 1],
            ['nik' => 'K004', 'nama_karyawan' => 'Dewi Unlinked', 'id_user' => 0, 'id_divisi' => 3, 'id_level' => 3, 'status' => 0],
        ]);

        $this->conn->table('menus')->insertBatch([
            ['id' => 10, 'parent_id' => 0, 'title' => 'Karyawan', 'url' => 'karyawan', 'is_active' => 1],
            ['id' => 11, 'parent_id' => 0, 'title' => 'Manajemen Pengguna', 'url' => 'pengguna/setuser', 'is_active' => 1],
        ]);

        // Allow user 21 (group 3) to access pengguna/setuser (without auth.devices.manage)
        $this->conn->table('menu_roles')->insert([
            'id_groups' => 3,
            'id_menu'   => 11,
        ]);
    }
}
