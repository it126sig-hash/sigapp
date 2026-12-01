<?php

namespace App\Controllers\Api\Keuangan\Cashout;

use App\Controllers\Api\BaseApiController;
use App\Services\Keuangan\Cashout\CashoutKavlingService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class CashoutKavlingController extends BaseApiController
{
    private const MENU_URLS = [
        '/cashout/kavling',
        '/siteplan',
    ];

    protected CashoutKavlingService $cashoutKavlingService;
    protected ActiveProyekService $activeProyekService;

    public function __construct(
        ?CashoutKavlingService $cashoutKavlingService = null,
        ?ActiveProyekService $activeProyekService = null
    ) {
        if ($cashoutKavlingService !== null) {
            $this->cashoutKavlingService = $cashoutKavlingService;
        }
        if ($activeProyekService !== null) {
            $this->activeProyekService = $activeProyekService;
        }
    }

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['auth', 'active_proyek']);
        $this->cashoutKavlingService ??= new CashoutKavlingService();
        $this->activeProyekService ??= new ActiveProyekService();
    }

    public function meta(): ResponseInterface
    {
        if ($denied = $this->ensureAuthorized()) {
            return $denied;
        }

        $idProyekRaw = $this->request->getGet('id_proyek');
        if ($idProyekRaw !== null && $idProyekRaw !== '' && (int) $idProyekRaw > 0) {
            $idProyek = (int) $idProyekRaw;
        } else {
            $activeProyek = $this->activeProyekService->resolveAndGet();
            $idProyek = $activeProyek ? (int) $activeProyek->id_proyek : null;
        }

        try {
            return $this->success(
                $this->cashoutKavlingService->getMetaPayload($idProyek),
                'Metadata cashout kavling berhasil dimuat.'
            );
        } catch (Throwable $e) {
            log_message('error', 'CashoutKavlingController::meta error: ' . $e->getMessage());

            return $this->error('Gagal memuat metadata cashout kavling.', 500);
        }
    }

    public function getDataTables(): ResponseInterface
    {
        if ($denied = $this->ensureAuthorized()) {
            return $denied;
        }

        $input = $this->readRequestData();
        if (empty($input['id_proyek'])) {
            $activeProyek = $this->activeProyekService->resolveAndGet();
            $input['id_proyek'] = $activeProyek
                ? (int) $activeProyek->id_proyek
                : $this->activeProyekService->getActiveId();
        }

        if ($this->shouldReturnRawEnvelope($input)) {
            $rawParams = array_merge($input, [
                'page' => $input['page'] ?? null,
                'per_page' => $input['per_page'] ?? null,
                'id_cluster' => $input['id_cluster'] ?? null,
                'id_jalan' => $input['id_jalan'] ?? null,
                'search' => $input['search'] ?? '',
            ]);

            try {
                return $this->success(
                    $this->cashoutKavlingService->getDataTablesRaw($rawParams),
                    'Daftar rekap cashout kavling berhasil dimuat.'
                );
            } catch (Throwable $e) {
                log_message('error', 'CashoutKavlingController::getDataTables error: ' . $e->getMessage());

                return $this->error('Gagal memuat daftar rekap cashout kavling.', 500);
            }
        }

        $payload = $this->cashoutKavlingService->getDataTables($input);
        $payload['token'] = $payload['token'] ?? csrf_hash();

        return $this->respond($payload);
    }

    public function getDetailList(): ResponseInterface
    {
        if ($denied = $this->ensureAuthorized()) {
            return $denied;
        }

        $input = $this->readRequestData();
        $idKavling = (int) ($input['id_kavling'] ?? 0);
        $actorId = $this->resolveActorId();
        $useRaw = $this->shouldReturnRawEnvelope();

        try {
            $result = $this->cashoutKavlingService->getDetailList($idKavling, $actorId);
        } catch (Throwable $e) {
            log_message('error', 'CashoutKavlingController::getDetailList error: ' . $e->getMessage());

            if ($useRaw) {
                return $this->error('Gagal memuat detail cashout kavling.', 500);
            }

            return $this->respond([
                'status' => 'error',
                'message' => 'Gagal memuat detail cashout kavling.',
                'token' => csrf_hash(),
            ], 500);
        }

        if ($useRaw) {
            if (($result['status'] ?? 'error') !== 'success') {
                return $this->error((string) ($result['message'] ?? 'ID kavling tidak valid'), 422);
            }

            $items = $result['data'] ?? [];

            return $this->success([
                'items' => $items,
                'meta' => [
                    'total' => count($items),
                ],
            ], 'Detail cashout kavling berhasil dimuat.');
        }

        $result['token'] = $result['token'] ?? csrf_hash();

        return $this->respond($result);
    }

    private function ensureAuthorized(): ?ResponseInterface
    {
        if (! function_exists('user_id') || ! function_exists('logged_in')) {
            helper('auth');
        }

        $actorId = $this->resolveActorId();
        if ($actorId === null || (function_exists('logged_in') && ! logged_in())) {
            return $this->error('Silakan login terlebih dahulu.', 401);
        }

        return $this->ensureMenuAccess(self::MENU_URLS);
    }

    private function resolveActorId(): ?int
    {
        if (! function_exists('user_id')) {
            helper('auth');
        }

        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        return $userId > 0 ? $userId : null;
    }

    private function shouldReturnRawEnvelope(array $input = []): bool
    {
        if ($this->isRawFormat()) {
            return true;
        }

        $path = ltrim((string) $this->request->getUri()->getPath(), '/');
        if (str_starts_with($path, 'api/')) {
            return true;
        }

        return array_key_exists('page', $input) || array_key_exists('per_page', $input);
    }
}
