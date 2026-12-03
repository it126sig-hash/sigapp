<?php

namespace App\Controllers\Api\Keuangan;

use App\Controllers\Api\BaseApiController;
use App\Services\Keuangan\KeuanganService;
use App\Services\Keuangan\PembayaranService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\HTTP\ResponseInterface;

class PembayaranController extends BaseApiController
{
    protected PembayaranService $pembayaranService;
    protected KeuanganService $keuanganService;
    protected ActiveProyekService $activeProyekService;

    public function __construct(
        ?PembayaranService $pembayaranService = null,
        ?KeuanganService $keuanganService = null,
        ?ActiveProyekService $activeProyekService = null
    ) {
        $this->pembayaranService = $pembayaranService ?? new PembayaranService();
        $this->keuanganService = $keuanganService ?? new KeuanganService();
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
    }

    public function meta(): ResponseInterface
    {
        $canManage = $this->canManagePembayaran();
        $activeProyek = $this->activeProyekService->resolveAndGet();

        return $this->success([
            'active_project' => $activeProyek ? [
                'id' => (int) $activeProyek->id_proyek,
                'name' => (string) ($activeProyek->nama_proyek ?? ''),
            ] : null,
            'list_item_keuangan' => $this->keuanganService->getListItemKeuangan(),
            'permissions' => [
                'can_view' => true,
                'can_pay' => $canManage,
                'can_delete' => $canManage,
                'can_verify_booking' => $canManage,
                'can_unverify_booking' => $canManage,
                'can_recalculate' => $canManage,
            ],
        ], 'Metadata pembayaran berhasil dimuat.');
    }

    public function getByID($idMkdt = null): ResponseInterface
    {
        $input = $this->readRequestData();
        $resolvedIdMkdt = (int) ($idMkdt ?? $input['id_mkdt'] ?? 0);
        $includeLog = (string) ($input['include_log'] ?? '1') !== '0';

        if ($resolvedIdMkdt <= 0) {
            if ($this->isRawFormat()) {
                return $this->error('ID MKDT tidak valid.', 422);
            }

            return $this->respond([
                'token' => csrf_hash(),
                'success' => false,
                'messages' => 'ID MKDT tidak valid.',
            ], 422);
        }

        if ($denied = $this->checkHeaderProjectAccess()) {
            return $denied;
        }

        $projectId = $this->pembayaranService->findProjectIdByMkdt($resolvedIdMkdt);
        if ($projectId !== null && ! $this->activeProyekService->userCanAccess($projectId, (int) user_id())) {
            return $this->forbiddenResponse('Anda tidak memiliki akses ke proyek transaksi ini.');
        }

        $bundle = $this->keuanganService->getTagihanBundle($resolvedIdMkdt, $includeLog);
        if (empty($bundle['mkdt'])) {
            if ($this->isRawFormat()) {
                return $this->error('Data transaksi MKDT tidak ditemukan.', 404);
            }

            return $this->respond([
                'token' => csrf_hash(),
                'success' => false,
                'messages' => 'Data transaksi MKDT tidak ditemukan.',
            ], 404);
        }

        $canManage = $this->canManagePembayaran();
        $payload = array_merge($bundle, [
            'list_item_keuangan' => $this->keuanganService->getListItemKeuangan(),
            'permissions' => [
                'can_view' => true,
                'can_pay' => $canManage,
                'can_delete' => $canManage,
                'can_verify_booking' => $canManage,
                'can_unverify_booking' => $canManage,
                'can_recalculate' => $canManage,
            ],
        ]);

        if ($this->isRawFormat()) {
            return $this->success($payload, 'Data pembayaran unit berhasil dimuat.');
        }

        return $this->respond(array_merge([
            'token' => csrf_hash(),
            'success' => true,
            'messages' => 'Data pembayaran unit berhasil dimuat.',
        ], $payload));
    }

    public function save(): ResponseInterface
    {
        $input = $this->readRequestData();
        $idMkdt = (int) ($input['id_mkdt'] ?? 0);

        if ($denied = $this->authorizeMutation($idMkdt > 0 ? $idMkdt : null)) {
            return $denied;
        }

        $result = $this->pembayaranService->simpan($input);
        $httpStatus = (int) ($result['http_status'] ?? 422);
        unset($result['http_status']);

        if ($this->isRawFormat()) {
            if (! ($result['status'] ?? false)) {
                return $this->respond([
                    'success' => false,
                    'messages' => $result['message'] ?? 'Gagal menambahkan pembayaran',
                    'data' => null,
                    'token' => csrf_hash(),
                ], $httpStatus);
            }

            return $this->success([
                'id_pembayaran' => $result['id_pembayaran'] ?? null,
                'pembayaran' => $result['data'] ?? [],
                'tagihan_allocations' => $result['tagihan_allocations'] ?? [],
            ], $result['message'] ?? 'Pembayaran berhasil');
        }

        $responseCode = (! ($result['status'] ?? false) && $httpStatus === 403) ? 403 : 200;

        return $this->respond($result, $responseCode);
    }

    public function removeLP(): ResponseInterface
    {
        $input = $this->readRequestData();
        $idPembayaran = (int) ($input['id_pembayaran'] ?? 0);

        if ($denied = $this->authorizeMutation(null, $idPembayaran > 0 ? $idPembayaran : null)) {
            return $denied;
        }

        $result = $this->pembayaranService->removeLP($input);
        $httpStatus = (int) ($result['http_status'] ?? 422);
        unset($result['http_status']);

        if ($this->isRawFormat()) {
            if (! ($result['success'] ?? false)) {
                return $this->respond([
                    'success' => false,
                    'messages' => $result['messages'] ?? 'Gagal menghapus data',
                    'data' => null,
                    'token' => csrf_hash(),
                ], $httpStatus);
            }

            return $this->success(null, $result['messages'] ?? 'Berhasil menghapus data');
        }

        $responseCode = (! ($result['success'] ?? false) && $httpStatus === 403) ? 403 : 200;

        return $this->respond($result, $responseCode);
    }

    public function recalculateSummary($idMkdt = null): ResponseInterface
    {
        $input = $this->readRequestData();
        $resolvedIdMkdt = (int) ($idMkdt ?? $input['id_mkdt'] ?? 0);

        if ($denied = $this->authorizeMutation($resolvedIdMkdt > 0 ? $resolvedIdMkdt : null)) {
            return $denied;
        }

        try {
            if ($resolvedIdMkdt > 0) {
                $projectId = $this->pembayaranService->findProjectIdByMkdt($resolvedIdMkdt);
                if ($projectId === null) {
                    if ($this->isRawFormat()) {
                        return $this->error('Data transaksi MKDT tidak ditemukan.', 404);
                    }

                    return $this->respond([
                        'token' => csrf_hash(),
                        'success' => false,
                        'messages' => 'Data transaksi MKDT tidak ditemukan.',
                    ], 404);
                }

                $this->pembayaranService->recalculateSummary($resolvedIdMkdt);
                $processedCount = 1;
            } else {
                $processedCount = $this->pembayaranService->recalculateAllSummaries();
            }
        } catch (\RuntimeException $e) {
            if ((int) $e->getCode() === 403) {
                return $this->forbiddenResponse($e->getMessage());
            }

            throw $e;
        }

        if ($this->isRawFormat()) {
            return $this->success([
                'id_mkdt' => $resolvedIdMkdt > 0 ? $resolvedIdMkdt : null,
                'processed_count' => $processedCount,
            ], 'Recalculate summary pembayaran berhasil.');
        }

        return $this->respond([
            'success' => true,
            'messages' => 'Recalculate summary pembayaran berhasil.',
            'processed_count' => $processedCount,
            'token' => csrf_hash(),
        ]);
    }

    protected function canManagePembayaran(): bool
    {
        if (! function_exists('in_groups') && function_exists('helper')) {
            helper('auth');
        }

        return function_exists('in_groups') && in_groups(['1', '3']);
    }

    protected function checkHeaderProjectAccess(): ?ResponseInterface
    {
        $headerVal = $this->request->header('X-Project-Id')?->getValue();
        if ($headerVal !== null && $headerVal !== '' && is_numeric($headerVal) && (int) $headerVal > 0) {
            $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
            if ($userId <= 0 || ! $this->activeProyekService->userCanAccess((int) $headerVal, $userId)) {
                return $this->forbiddenResponse('Anda tidak memiliki akses ke proyek ini.');
            }
        }

        return null;
    }

    protected function authorizeMutation(?int $idMkdt = null, ?int $idPembayaran = null): ?ResponseInterface
    {
        if (! $this->canManagePembayaran()) {
            return $this->forbiddenResponse('Anda tidak memiliki izin untuk aksi pembayaran ini.');
        }

        if ($denied = $this->checkHeaderProjectAccess()) {
            return $denied;
        }

        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        if ($userId <= 0) {
            return $this->forbiddenResponse('Anda tidak memiliki izin untuk aksi pembayaran ini.');
        }

        if ($idMkdt !== null && $idMkdt > 0) {
            $projectId = $this->pembayaranService->findProjectIdByMkdt($idMkdt);
            if ($projectId !== null && ! $this->activeProyekService->userCanAccess($projectId, $userId)) {
                return $this->forbiddenResponse('Anda tidak memiliki akses ke proyek transaksi ini.');
            }

            return null;
        }

        if ($idPembayaran !== null && $idPembayaran > 0) {
            $projectId = $this->pembayaranService->findProjectIdByPembayaran($idPembayaran);
            if ($projectId !== null && ! $this->activeProyekService->userCanAccess($projectId, $userId)) {
                return $this->forbiddenResponse('Anda tidak memiliki akses ke proyek pembayaran ini.');
            }

            return null;
        }

        $activeProjectId = $this->activeProyekService->resolveOnRequest();
        if ($activeProjectId === null || ! $this->activeProyekService->userCanAccess($activeProjectId, $userId)) {
            return $this->forbiddenResponse('Anda tidak memiliki akses ke proyek aktif.');
        }

        return null;
    }

    protected function forbiddenResponse(string $message): ResponseInterface
    {
        if ($this->isRawFormat()) {
            return $this->error($message, 403);
        }

        return $this->respond([
            'token' => csrf_hash(),
            'success' => false,
            'status' => false,
            'message' => $message,
            'messages' => $message,
        ], 403);
    }
}
