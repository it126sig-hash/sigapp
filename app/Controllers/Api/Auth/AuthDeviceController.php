<?php

namespace App\Controllers\Api\Auth;

use App\Controllers\Api\BaseApiController;
use App\Services\Auth\DeviceManagementException;
use App\Services\Auth\DeviceManagementService;
use App\Services\Auth\DeviceSessionService;
use CodeIgniter\Cookie\Cookie;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Session\SessionInterface;
use Config\App;

class AuthDeviceController extends BaseApiController
{
    private const LEGACY_DEVICE_COOKIE = 'sigapp_device';

    private DeviceManagementService $devices;
    private SessionInterface $authSession;
    private ?DeviceSessionService $deviceSessions;

    public function __construct(
        ?DeviceManagementService $devices = null,
        ?SessionInterface $session = null,
        ?DeviceSessionService $deviceSessions = null,
    ) {
        $this->devices = $devices ?? new DeviceManagementService();
        $this->authSession = $session ?? service('session');
        $this->deviceSessions = $deviceSessions;
    }

    public function index(): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi login tidak valid.', 401);
        }

        return $this->run(fn (): array => $this->devices->listOwn(
            $userId,
            $this->resolveCurrentToken(),
        ));
    }

    public function revoke(int $deviceId): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi login tidak valid.', 401);
        }

        try {
            $data = $this->devices->revokeOwn(
                $userId,
                $deviceId,
                $this->resolvePassword(),
                $this->resolveCurrentToken(),
            );
        } catch (DeviceManagementException $e) {
            return $this->error($e->getMessage(), $e->statusCode());
        }

        if (! empty($data['current_device_revoked'])) {
            $this->authSession->remove(['logged_in', 'sigapp_device_id']);
            $this->expireAuthCookies();
            $data['reauthenticate'] = true;
        }

        return $this->success($data, 'Permintaan berhasil.');
    }

    public function revokeOthers(): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi login tidak valid.', 401);
        }

        return $this->run(fn (): array => [
            'revoked_count' => $this->devices->revokeOthers(
                $userId,
                $this->resolveCurrentToken(),
                $this->resolvePassword(),
            ),
        ]);
    }

    private function resolveUserId(): int
    {
        $sessionUserId = (int) ($this->authSession->get('logged_in') ?? 0);
        if ($sessionUserId > 0) {
            return $sessionUserId;
        }

        $token = $this->resolveCurrentToken();
        if ($token === '') {
            return 0;
        }

        $device = $this->deviceSessions()->resolveActiveByToken($token);

        return (int) ($device['user_id'] ?? 0);
    }

    private function resolveCurrentToken(): string
    {
        $authHeader = $this->request->header('Authorization')?->getValue()
            ?? $this->request->getServer('HTTP_AUTHORIZATION')
            ?? $this->request->getServer('REDIRECT_HTTP_AUTHORIZATION')
            ?? '';

        if (preg_match('/^Bearer\s+(\S+)/i', trim((string) $authHeader), $matches)) {
            return $matches[1];
        }

        $spaToken = trim((string) $this->request->getCookie(DeviceSessionService::SPA_TOKEN_COOKIE));
        if ($spaToken !== '') {
            return $spaToken;
        }

        return trim((string) $this->request->getCookie(self::LEGACY_DEVICE_COOKIE));
    }

    private function resolvePassword(): string
    {
        $payload = $this->readRequestData();
        $password = $payload['password'] ?? '';

        return is_scalar($password) ? (string) $password : '';
    }

    private function deviceSessions(): DeviceSessionService
    {
        return $this->deviceSessions ??= new DeviceSessionService();
    }

    private function expireAuthCookies(): void
    {
        $app = config(App::class);
        $secure = (bool) ($app->cookieSecure || $this->isHttpsRequest());

        foreach (['remember', self::LEGACY_DEVICE_COOKIE, DeviceSessionService::SPA_TOKEN_COOKIE] as $cookieName) {
            $this->response->setCookie(new Cookie(
                $cookieName,
                '',
                [
                    'expires'  => time() - 3600,
                    'path'     => $app->cookiePath ?: '/',
                    'domain'   => $app->cookieDomain ?? '',
                    'prefix'   => $app->cookiePrefix ?? '',
                    'secure'   => $secure,
                    'httponly' => true,
                    'samesite' => Cookie::SAMESITE_LAX,
                    'raw'      => true,
                ],
            ));
        }
    }

    private function isHttpsRequest(): bool
    {
        return $this->request->isSecure()
            || strtolower(trim((string) $this->request->getServer('HTTP_X_FORWARDED_PROTO'))) === 'https';
    }

    private function run(callable $callback): ResponseInterface
    {
        try {
            return $this->success($callback(), 'Permintaan berhasil.');
        } catch (DeviceManagementException $e) {
            return $this->error($e->getMessage(), $e->statusCode());
        }
    }
}
