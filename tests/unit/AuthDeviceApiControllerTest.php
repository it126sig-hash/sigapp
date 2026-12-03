<?php

require_once APPPATH . 'Database/Migrations/2026-09-30-000001_CreateAuthDeviceSessions.php';

use App\Controllers\Api\AdminAuthDeviceController as LegacyAdminAuthDeviceController;
use App\Controllers\Api\Auth\AdminAuthDeviceController;
use App\Controllers\Api\Auth\AuthController;
use App\Controllers\Api\Auth\AuthDeviceController;
use App\Controllers\Api\AuthDeviceController as LegacyAuthDeviceController;
use App\Database\Migrations\CreateAuthDeviceSessions;
use App\Repositories\Auth\AuthUserRepository;
use App\Repositories\Auth\DeviceSessionRepository;
use App\Services\Auth\DeviceManagementException;
use App\Services\Auth\DeviceManagementService;
use App\Services\Auth\DeviceSessionService;
use App\Services\Auth\UserAgentDeviceParser;
use App\Services\FileAccessService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Session\SessionInterface;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Services;

final class AuthDeviceApiControllerTest extends CIUnitTestCase
{
    private SessionInterface $testSession;
    private ResponseInterface $testResponse;
    private ?string $previousForwardedProto = null;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_COOKIE = [];
        $this->previousForwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null;
        unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
        Services::resetSingle('response');
        $this->testSession = Services::session();
        $this->testResponse = Services::response(config('App'), false);
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_COOKIE = [];
        if ($this->previousForwardedProto === null) {
            unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
        } else {
            $_SERVER['HTTP_X_FORWARDED_PROTO'] = $this->previousForwardedProto;
        }
        Services::resetSingle('response');
        parent::tearDown();
    }

    public function testSelfEndpointsReturnConsistentUnauthorizedAndSuccessResponses(): void
    {
        $service = new TestDeviceManagementService();
        $controller = $this->selfController($service, $this->request('api/auth/devices'));
        $unauthorized = $controller->index();
        $this->assertSame(401, $unauthorized->getStatusCode());
        $unauthorizedBody = $this->json($unauthorized);
        $this->assertFalse($unauthorizedBody['success']);
        $this->assertSame('Sesi login tidak valid.', $unauthorizedBody['messages']);
        $this->assertArrayHasKey('token', $unauthorizedBody);

        $this->testSession->set('logged_in', 10);
        $controller = $this->selfController($service, $this->request('api/auth/devices', [], ['sigapp_device' => 'current-token']));
        $success = $controller->index();
        $this->assertSame(200, $success->getStatusCode());
        $successBody = $this->json($success);
        $this->assertTrue($successBody['success']);
        $this->assertSame('Permintaan berhasil.', $successBody['messages']);
        $this->assertSame([['id' => 7, 'is_current' => true]], $successBody['data']);
        $this->assertArrayHasKey('token', $successBody);
    }

    public function testSelfRevokeMapsPasswordFailureAndCurrentDeviceReloginSignal(): void
    {
        $this->testSession->set(['logged_in' => 10, 'sigapp_device_id' => 7]);
        $service = new TestDeviceManagementService();
        $service->exception = new DeviceManagementException('Password tidak valid.', 401);
        $controller = $this->selfController($service, $this->request('api/auth/devices/7/revoke', ['password' => 'wrong'], ['sigapp_device' => 'current-token']));
        $failed = $controller->revoke(7);
        $this->assertSame(401, $failed->getStatusCode());
        $failedBody = $this->json($failed);
        $this->assertFalse($failedBody['success']);
        $this->assertSame('Password tidak valid.', $failedBody['messages']);
        $this->assertArrayHasKey('token', $failedBody);

        $service->exception = null;
        $service->currentRevoked = true;
        $controller = $this->selfController($service, $this->request('api/auth/devices/7/revoke', ['password' => 'correct'], ['sigapp_device' => 'current-token']));
        $success = $controller->revoke(7);
        $successBody = $this->json($success);
        $this->assertSame(200, $success->getStatusCode());
        $this->assertTrue($successBody['success']);
        $this->assertSame('Permintaan berhasil.', $successBody['messages']);
        $this->assertTrue($successBody['data']['reauthenticate']);
        $this->assertNull($this->testSession->get('logged_in'));
        $this->assertNull($this->testSession->get('sigapp_device_id'));
        $this->assertTrue($success->getCookie('remember')->isExpired());
        $this->assertTrue($success->getCookie('sigapp_device')->isExpired());
        $this->assertTrue($success->getCookie('sigapp_spa_token')->isExpired());
    }

    public function testSelfEndpointsSupportJsonPayloadsAndTokenAuthenticationWithoutSession(): void
    {
        $db = $this->createInMemoryAuthDb();
        $deviceSessions = $this->createDeviceSessions($db);
        $deviceSessions->registerOrRotate(10, 'bearer-token-10', null, 'Mozilla/5.0 Chrome/130.0', '127.0.0.1');
        $deviceSessions->registerOrRotate(20, 'spa-token-20', null, 'Mozilla/5.0 Chrome/130.0', '127.0.0.1');

        $service = new TestDeviceManagementService();

        $bearerIndex = $this->selfController(
            $service,
            $this->jsonRequest('api/auth/devices', [], [], ['Authorization' => 'Bearer bearer-token-10'], 'GET'),
            $deviceSessions,
        )->index();
        $this->assertSame(200, $bearerIndex->getStatusCode());
        $this->assertSame(10, $service->lastUserId);
        $this->assertSame('bearer-token-10', $service->lastRawToken);

        $spaIndex = $this->selfController(
            $service,
            $this->jsonRequest('api/auth/devices', [], ['sigapp_spa_token' => 'spa-token-20'], [], 'GET'),
            $deviceSessions,
        )->index();
        $this->assertSame(200, $spaIndex->getStatusCode());
        $this->assertSame(20, $service->lastUserId);
        $this->assertSame('spa-token-20', $service->lastRawToken);

        $invalidBearer = $this->selfController(
            $service,
            $this->jsonRequest('api/auth/devices', [], [], ['Authorization' => 'Bearer invalid-token'], 'GET'),
            $deviceSessions,
        )->index();
        $this->assertSame(401, $invalidBearer->getStatusCode());
        $this->assertFalse($this->json($invalidBearer)['success']);

        $jsonRevoke = $this->selfController(
            $service,
            $this->jsonRequest(
                'api/auth/devices/7/revoke',
                ['password' => 'json-secret'],
                [],
                ['Authorization' => 'Bearer bearer-token-10'],
            ),
            $deviceSessions,
        )->revoke(7);
        $this->assertSame(200, $jsonRevoke->getStatusCode());
        $this->assertSame(10, $service->lastUserId);
        $this->assertSame('json-secret', $service->lastPassword);
        $this->assertSame('bearer-token-10', $service->lastRawToken);

        $jsonRevokeOthers = $this->selfController(
            $service,
            $this->jsonRequest(
                'api/auth/devices/revoke-others',
                ['password' => 'other-secret'],
                ['sigapp_spa_token' => 'spa-token-20'],
            ),
            $deviceSessions,
        )->revokeOthers();
        $this->assertSame(200, $jsonRevokeOthers->getStatusCode());
        $this->assertSame(20, $service->lastUserId);
        $this->assertSame('other-secret', $service->lastPassword);
        $this->assertSame(2, $this->json($jsonRevokeOthers)['data']['revoked_count']);

        $db->close();
    }

    public function testAdminEndpointsMapPermissionReasonAndJsonPayloads(): void
    {
        $this->testSession->set('logged_in', 30);
        $service = new TestDeviceManagementService();
        $service->exception = new DeviceManagementException('Anda tidak memiliki izin mengelola perangkat.', 403);
        $forbidden = $this->adminController($service, $this->request('api/admin/users/10/devices'))->index(10);
        $this->assertSame(403, $forbidden->getStatusCode());
        $forbiddenBody = $this->json($forbidden);
        $this->assertFalse($forbiddenBody['success']);
        $this->assertSame('Anda tidak memiliki izin mengelola perangkat.', $forbiddenBody['messages']);
        $this->assertArrayHasKey('token', $forbiddenBody);

        $service->exception = new DeviceManagementException('Alasan pencabutan wajib diisi.', 422);
        $invalid = $this->adminController($service, $this->request('api/admin/users/10/devices/7/revoke', ['reason' => '']))->revoke(10, 7);
        $this->assertSame(422, $invalid->getStatusCode());
        $invalidBody = $this->json($invalid);
        $this->assertFalse($invalidBody['success']);
        $this->assertSame('Alasan pencabutan wajib diisi.', $invalidBody['messages']);

        $service->exception = null;
        $revokeResponse = $this->adminController(
            $service,
            $this->jsonRequest('api/admin/users/10/devices/7/revoke', ['reason' => 'audit json reason']),
        )->revoke(10, 7);
        $this->assertSame(200, $revokeResponse->getStatusCode());
        $this->assertSame('audit json reason', $service->lastReason);
        $this->assertTrue($this->json($revokeResponse)['data']['revoked']);

        $revokeAllResponse = $this->adminController(
            $service,
            $this->jsonRequest('api/admin/users/10/devices/revoke-all', ['reason' => 'incident all']),
        )->revokeAll(10);
        $this->assertSame(200, $revokeAllResponse->getStatusCode());
        $revokeAllBody = $this->json($revokeAllResponse);
        $this->assertTrue($revokeAllBody['success']);
        $this->assertSame('Permintaan berhasil.', $revokeAllBody['messages']);
        $this->assertSame('incident all', $service->lastReason);
        $this->assertSame(2, $revokeAllBody['data']['revoked_count']);
        $this->assertArrayHasKey('token', $revokeAllBody);
    }

    public function testAuthControllerMePrioritizesTokenOverSessionAndFailsClosedOnRevokedToken(): void
    {
        $db = $this->createInMemoryAuthDb();
        $deviceSessions = $this->createDeviceSessions($db);
        $deviceSessions->registerOrRotate(20, 'active-token-20', null, 'Mozilla/5.0 Chrome/130.0', '127.0.0.1');
        $revoked = $deviceSessions->registerOrRotate(20, 'revoked-token-20', null, 'Mozilla/5.0 Chrome/130.0', '127.0.0.1');
        $deviceSessions->revokeOne(20, (int) $revoked['id'], 20, 'test_revoke');
        $deviceSessions->registerOrRotate(20, 'legacy-token-20', null, 'Mozilla/5.0 Chrome/130.0', '127.0.0.1');

        // 1. Valid Bearer token takes precedence over stale session('logged_in') = 10
        $this->testSession->set('logged_in', 10);
        $bearerResponse = $this->authController($db, $deviceSessions, $this->jsonRequest(
            'api/auth/me',
            [],
            [],
            ['Authorization' => 'Bearer active-token-20'],
            'GET',
        ))->me();
        $this->assertSame(200, $bearerResponse->getStatusCode());
        $bearerBody = $this->json($bearerResponse);
        $this->assertTrue($bearerBody['success']);
        $this->assertSame(20, $bearerBody['data']['user']['id']);
        $this->assertSame('user20', $bearerBody['data']['user']['username']);
        $this->assertSame('Produksi', $bearerBody['data']['roles'][0]['name']);

        // 2. Revoked Bearer token MUST return 401 without falling back to session('logged_in')
        $revokedResponse = $this->authController($db, $deviceSessions, $this->jsonRequest(
            'api/auth/me',
            [],
            [],
            ['Authorization' => 'Bearer revoked-token-20'],
            'GET',
        ))->me();
        $this->assertSame(401, $revokedResponse->getStatusCode());
        $this->assertFalse($this->json($revokedResponse)['success']);

        // 3. No Bearer/SPA token falls back to session('logged_in')
        $sessionResponse = $this->authController($db, $deviceSessions, $this->request('api/auth/me'))->me();
        $this->assertSame(200, $sessionResponse->getStatusCode());
        $this->assertSame(10, $this->json($sessionResponse)['data']['user']['id']);

        // 4. Empty session + no Bearer/SPA token falls back to sigapp_device cookie
        $this->testSession->remove('logged_in');
        $legacyCookieResponse = $this->authController(
            $db,
            $deviceSessions,
            $this->request('api/auth/me', [], ['sigapp_device' => 'legacy-token-20']),
        )->me();
        $this->assertSame(200, $legacyCookieResponse->getStatusCode());
        $this->assertSame(20, $this->json($legacyCookieResponse)['data']['user']['id']);

        $db->close();
    }

    public function testAuthControllerLogoutRevokesBothSpaAndLegacyTokensAndExpiresHttpsCookies(): void
    {
        $db = $this->createInMemoryAuthDb();
        $deviceSessions = $this->createDeviceSessions($db);
        $deviceSessions->registerOrRotate(10, 'spa-logout-token', null, 'Mozilla/5.0 Chrome/130.0', '127.0.0.1');
        $deviceSessions->registerOrRotate(10, 'legacy-logout-token', null, 'Mozilla/5.0 Chrome/130.0', '127.0.0.1');
        $this->testSession->set(['logged_in' => 10, 'sigapp_device_id' => 1]);

        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
        $request = new IncomingRequest(config('App'), new URI('http://example.com/api/auth/logout'), null, new UserAgent());
        $request->setMethod('POST');
        $_COOKIE = [
            'sigapp_spa_token' => 'spa-logout-token',
            'sigapp_device'    => 'legacy-logout-token',
            'remember'         => 'sel:val',
        ];

        $response = $this->authController($db, $deviceSessions, $request)->logout();
        $this->assertSame(200, $response->getStatusCode());
        $body = $this->json($response);
        $this->assertTrue($body['success']);
        $this->assertSame('Logout berhasil.', $body['messages']);
        $this->assertNull($deviceSessions->resolveActiveByToken('spa-logout-token'));
        $this->assertNull($deviceSessions->resolveActiveByToken('legacy-logout-token'));
        $this->assertNull($this->testSession->get('logged_in'));
        $this->assertNull($this->testSession->get('sigapp_device_id'));

        foreach (['sigapp_spa_token', 'sigapp_device', 'remember'] as $cookieName) {
            $cookie = $response->getCookie($cookieName);
            $this->assertNotNull($cookie);
            $this->assertTrue($cookie->isExpired());
            $this->assertTrue($cookie->isSecure());
        }

        $db->close();
    }

    public function testLegacyApiControllerShimsRemainCompatible(): void
    {
        $service = new TestDeviceManagementService();
        $selfShim = new LegacyAuthDeviceController($service, $this->testSession);
        $adminShim = new LegacyAdminAuthDeviceController($service, $this->testSession);

        $this->assertInstanceOf(AuthDeviceController::class, $selfShim);
        $this->assertInstanceOf(AdminAuthDeviceController::class, $adminShim);
    }

    private function selfController(
        TestDeviceManagementService $service,
        IncomingRequest $request,
        ?DeviceSessionService $deviceSessions = null,
    ): AuthDeviceController {
        $controller = new AuthDeviceController($service, $this->testSession, $deviceSessions);
        $controller->initController($request, $this->testResponse, service('logger'));

        return $controller;
    }

    private function adminController(
        TestDeviceManagementService $service,
        IncomingRequest $request,
        ?DeviceSessionService $deviceSessions = null,
    ): AdminAuthDeviceController {
        $controller = new AdminAuthDeviceController($service, $this->testSession, $deviceSessions);
        $controller->initController($request, $this->testResponse, service('logger'));

        return $controller;
    }

    private function authController(
        BaseConnection $db,
        DeviceSessionService $deviceSessions,
        IncomingRequest $request,
    ): AuthController {
        $controller = new AuthController(
            $deviceSessions,
            new TestActiveProyekService(),
            new TestMenuAccessService(),
            new FileAccessService(),
            new AuthUserRepository($db),
        );
        $controller->initController($request, $this->testResponse, service('logger'));

        return $controller;
    }

    private function request(string $path, array $post = [], array $cookies = []): IncomingRequest
    {
        $_COOKIE = $cookies;
        $request = new IncomingRequest(config('App'), new URI('https://example.com/' . $path), null, new UserAgent());
        $request->setMethod($post !== [] ? 'POST' : 'GET');
        $request->setGlobal('post', $post);
        $request->setGlobal('request', $post);

        return $request;
    }

    private function jsonRequest(
        string $path,
        array $json = [],
        array $cookies = [],
        array $headers = [],
        string $method = 'POST',
    ): IncomingRequest {
        $_COOKIE = $cookies;
        $body = $json !== [] ? json_encode($json, JSON_THROW_ON_ERROR) : null;
        $request = new IncomingRequest(config('App'), new URI('https://example.com/' . $path), $body, new UserAgent());
        $request->setMethod($method);
        $request->setHeader('Content-Type', 'application/json');
        foreach ($headers as $name => $value) {
            $request->setHeader($name, $value);
        }

        return $request;
    }

    private function createInMemoryAuthDb(): BaseConnection
    {
        $db = Database::connect([
            'DBDriver'    => 'SQLite3',
            'database'    => ':memory:',
            'DBPrefix'    => '',
            'DBDebug'     => true,
            'foreignKeys' => true,
        ], false);

        $db->query('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT NOT NULL, email TEXT NOT NULL, name TEXT NULL, profile_photo TEXT NULL, password_hash TEXT NULL)');
        $db->query('CREATE TABLE karyawan (id_karyawan INTEGER PRIMARY KEY AUTOINCREMENT, id_user INTEGER NOT NULL, nama_karyawan TEXT NULL)');
        $db->query('CREATE TABLE auth_groups (id INTEGER PRIMARY KEY, name TEXT NOT NULL, description TEXT NULL)');
        $db->query('CREATE TABLE auth_groups_users (group_id INTEGER NOT NULL, user_id INTEGER NOT NULL)');
        $db->query('CREATE TABLE auth_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, description TEXT NOT NULL)');
        $db->query('CREATE TABLE auth_groups_permissions (group_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, PRIMARY KEY (group_id, permission_id))');
        $db->query('CREATE TABLE auth_users_permissions (user_id INTEGER NOT NULL, permission_id INTEGER NOT NULL, PRIMARY KEY (user_id, permission_id))');
        $db->query('CREATE TABLE auth_tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, selector TEXT NOT NULL, hashedValidator TEXT NOT NULL, user_id INTEGER NOT NULL, expires TEXT NOT NULL)');
        (new CreateAuthDeviceSessions(Database::forge($db)))->up();

        $db->table('users')->insert(['id' => 10, 'username' => 'user10', 'email' => 'u10@example.com', 'name' => 'User Sepuluh', 'profile_photo' => null, 'password_hash' => 'hash']);
        $db->table('users')->insert(['id' => 20, 'username' => 'user20', 'email' => 'u20@example.com', 'name' => 'User Duapuluh', 'profile_photo' => null, 'password_hash' => 'hash']);
        $db->table('karyawan')->insert(['id_user' => 10, 'nama_karyawan' => 'Karyawan Sepuluh']);
        $db->table('auth_groups')->insert(['id' => 1, 'name' => 'Admin', 'description' => 'Administrator']);
        $db->table('auth_groups')->insert(['id' => 7, 'name' => 'Produksi', 'description' => 'Tim Produksi']);
        $db->table('auth_groups_users')->insert(['group_id' => 1, 'user_id' => 10]);
        $db->table('auth_groups_users')->insert(['group_id' => 7, 'user_id' => 20]);

        return $db;
    }

    private function createDeviceSessions(BaseConnection $db): DeviceSessionService
    {
        $now = new DateTimeImmutable('2026-11-27 10:00:00');

        return new DeviceSessionService(
            new DeviceSessionRepository($db),
            new UserAgentDeviceParser(),
            static fn (): DateTimeImmutable => $now,
        );
    }

    private function json(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}

final class TestDeviceManagementService extends DeviceManagementService
{
    public ?DeviceManagementException $exception = null;
    public bool $currentRevoked = false;
    public ?int $lastUserId = null;
    public string $lastRawToken = '';
    public string $lastPassword = '';
    public string $lastReason = '';

    public function __construct()
    {
    }

    public function listOwn(int $userId, string $currentRawToken): array
    {
        $this->lastUserId = $userId;
        $this->lastRawToken = $currentRawToken;
        $this->throwIfNeeded();

        return [['id' => 7, 'is_current' => true]];
    }

    public function revokeOwn(int $userId, int $deviceId, string $password, string $currentRawToken): array
    {
        $this->lastUserId = $userId;
        $this->lastPassword = $password;
        $this->lastRawToken = $currentRawToken;
        $this->throwIfNeeded();

        return ['current_device_revoked' => $this->currentRevoked];
    }

    public function revokeOthers(int $userId, string $currentRawToken, string $password): int
    {
        $this->lastUserId = $userId;
        $this->lastPassword = $password;
        $this->lastRawToken = $currentRawToken;
        $this->throwIfNeeded();

        return 2;
    }

    public function listForAdmin(int $adminUserId, int $targetUserId): array
    {
        $this->throwIfNeeded();

        return [['id' => 7]];
    }

    public function revokeForAdmin(int $adminUserId, int $targetUserId, int $deviceId, string $reason): bool
    {
        $this->lastReason = $reason;
        $this->throwIfNeeded();

        return true;
    }

    public function revokeAllForAdmin(int $adminUserId, int $targetUserId, string $reason): int
    {
        $this->lastReason = $reason;
        $this->throwIfNeeded();

        return 2;
    }

    private function throwIfNeeded(): void
    {
        if ($this->exception) {
            throw $this->exception;
        }
    }
}

final class TestActiveProyekService extends ActiveProyekService
{
    public function __construct()
    {
    }

    public function setActive(int $idProyek): array
    {
        return ['success' => true];
    }

    public function getActive(): ?object
    {
        return null;
    }

    public function resolveAndGet(): ?object
    {
        return null;
    }

    public function getAccessibleList(int $userId): array
    {
        return [];
    }
}

final class TestMenuAccessService extends MenuAccessService
{
    public function __construct()
    {
    }

    public function getMenuTreeForUser(int $userId): array
    {
        return [];
    }
}
