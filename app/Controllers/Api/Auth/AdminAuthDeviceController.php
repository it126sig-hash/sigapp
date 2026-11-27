<?php

namespace App\Controllers\Api\Auth;

use App\Controllers\Api\BaseApiController;
use App\Services\Auth\DeviceManagementException;
use App\Services\Auth\DeviceManagementService;
use App\Services\Auth\DeviceSessionService;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Session\SessionInterface;

class AdminAuthDeviceController extends BaseApiController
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

    public function index(int $userId = 0): ResponseInterface
    {
        return $this->run(fn (): array => $this->devices->listForAdmin(
            $this->resolveAdminUserId(),
            $userId,
        ));
    }

    public function revoke(int $userId, int $deviceId): ResponseInterface
    {
        $reason = $this->resolveReason();

        return $this->run(function () use ($userId, $deviceId, $reason): array {
            $this->devices->revokeForAdmin(
                $this->resolveAdminUserId(),
                $userId,
                $deviceId,
                $reason,
            );

            return ['revoked' => true];
        });
    }

    public function revokeAll(int $userId): ResponseInterface
    {
        $reason = $this->resolveReason();

        return $this->run(fn (): array => [
            'revoked_count' => $this->devices->revokeAllForAdmin(
                $this->resolveAdminUserId(),
                $userId,
                $reason,
            ),
        ]);
    }

    private function resolveAdminUserId(): int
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

    private function resolveReason(): string
    {
        $payload = $this->readRequestData();
        $reason = $payload['reason'] ?? '';

        return is_scalar($reason) ? (string) $reason : '';
    }

    private function deviceSessions(): DeviceSessionService
    {
        return $this->deviceSessions ??= new DeviceSessionService();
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
