<?php

namespace App\Controllers\Api\Siteplan;

use App\Controllers\Api\BaseApiController;
use App\Exceptions\ServiceException;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Siteplan\TargetKerjaService;
use CodeIgniter\HTTP\ResponseInterface;

class TargetKerjaController extends BaseApiController
{
    protected TargetKerjaService $service;
    protected ActiveProyekService $activeProyekService;

    public function __construct(
        ?TargetKerjaService $service = null,
        ?ActiveProyekService $activeProyekService = null
    ) {
        helper(['auth', 'active_proyek']);
        $this->service             = $service ?? new TargetKerjaService();
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
    }

    public function meta(): ResponseInterface
    {
        if ($denied = $this->ensureAuthenticated()) {
            return $denied;
        }

        $input    = $this->readRequestData();
        $idProyek = $this->resolveProyekIdFromRequest($input);
        if ($idProyek <= 0) {
            return $this->error('Proyek harus diisi.', 422, ['id_proyek' => 'Proyek harus diisi.']);
        }

        if ($denied = $this->authorizeProjectAccess($idProyek)) {
            return $denied;
        }

        try {
            return $this->success($this->service->getMeta($idProyek));
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[TargetKerjaController::meta] ' . $e->getMessage());

            return $this->error('Gagal memuat metadata target kerja.', 500);
        }
    }

    public function list(): ResponseInterface
    {
        if ($denied = $this->ensureAuthenticated()) {
            return $denied;
        }

        $input    = $this->readRequestData();
        $idProyek = $this->resolveProyekIdFromRequest($input);
        if ($idProyek <= 0) {
            return $this->error('Proyek harus diisi.', 422, ['id_proyek' => 'Proyek harus diisi.']);
        }

        if ($denied = $this->authorizeProjectAccess($idProyek)) {
            return $denied;
        }

        try {
            $filters = [
                'status'  => $input['status'] ?? 'aktif',
                'urgensi' => $input['urgensi'] ?? '',
                'q'       => $input['q'] ?? '',
                'sort'    => $input['sort'] ?? 'deadline_asc',
            ];
            if (isset($input['page']) && (int) $input['page'] > 0) {
                $filters['page'] = (int) $input['page'];
            }
            if (isset($input['per_page']) && (int) $input['per_page'] > 0) {
                $filters['per_page'] = (int) $input['per_page'];
            }

            $result = $this->service->list($idProyek, $filters);

            return $this->success($result);
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[TargetKerjaController::list] ' . $e->getMessage());

            return $this->error('Gagal memuat daftar target kerja.', 500);
        }
    }

    public function detail($id = null): ResponseInterface
    {
        if ($denied = $this->ensureAuthenticated()) {
            return $denied;
        }

        $targetId = (int) $id;
        if ($targetId <= 0) {
            return $this->error('ID target kerja tidak valid.', 422, ['id' => 'ID target kerja tidak valid.']);
        }

        $input    = $this->readRequestData();
        $idProyek = $this->resolveProyekIdFromRequest($input);
        if ($idProyek <= 0) {
            $resolvedProyekId = $this->service->resolveProjectId($targetId);
            if ($resolvedProyekId === null) {
                return $this->error('Target kerja tidak ditemukan.', 404);
            }
            $idProyek = $resolvedProyekId;
        }

        if ($denied = $this->authorizeProjectAccess($idProyek)) {
            return $denied;
        }

        try {
            return $this->success($this->service->detail($targetId, $idProyek));
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[TargetKerjaController::detail] ' . $e->getMessage());

            return $this->error('Gagal memuat detail target kerja.', 500);
        }
    }

    public function save(): ResponseInterface
    {
        if ($denied = $this->ensureAuthenticated()) {
            return $denied;
        }

        $input    = $this->readRequestData();
        $idProyek = $this->resolveProyekIdFromRequest($input);
        if ($idProyek <= 0) {
            return $this->error('Proyek harus diisi.', 422, ['id_proyek' => 'Proyek harus diisi.']);
        }

        if ($denied = $this->authorizeProjectAccess($idProyek)) {
            return $denied;
        }

        $input['id_proyek'] = $idProyek;
        $isCreate           = (int) ($input['id'] ?? 0) <= 0;

        try {
            $detail = $this->service->save($input, $this->currentUserId());

            if ($isCreate) {
                return $this->successCreated($detail, 'Target kerja berhasil dibuat.');
            }

            return $this->success($detail, 'Target kerja berhasil diperbarui.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[TargetKerjaController::save] ' . $e->getMessage());

            return $this->error('Gagal menyimpan target kerja.', 500);
        }
    }

    public function status(): ResponseInterface
    {
        if ($denied = $this->ensureAuthenticated()) {
            return $denied;
        }

        $input    = $this->readRequestData();
        $targetId = (int) ($input['id'] ?? $input['id_target_kerja'] ?? 0);
        if ($targetId <= 0) {
            return $this->error('ID target kerja harus diisi.', 422, ['id' => 'ID target kerja harus diisi.']);
        }

        $idProyek = $this->resolveProyekIdFromRequest($input);
        if ($idProyek <= 0) {
            $resolvedProyekId = $this->service->resolveProjectId($targetId);
            if ($resolvedProyekId === null) {
                return $this->error('Target kerja tidak ditemukan.', 404);
            }
            $idProyek = $resolvedProyekId;
        }

        if ($denied = $this->authorizeProjectAccess($idProyek)) {
            return $denied;
        }

        try {
            $detail = $this->service->updateStatus(
                $targetId,
                $idProyek,
                (string) ($input['status'] ?? ''),
                isset($input['catatan']) ? (string) $input['catatan'] : null,
                $this->currentUserId()
            );

            return $this->success($detail, 'Status target kerja berhasil diperbarui.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[TargetKerjaController::status] ' . $e->getMessage());

            return $this->error('Gagal memperbarui status target kerja.', 500);
        }
    }

    public function addComment(): ResponseInterface
    {
        if ($denied = $this->ensureAuthenticated()) {
            return $denied;
        }

        $input         = $this->readRequestData();
        $idTargetKerja = (int) ($input['id_target_kerja'] ?? $input['id'] ?? 0);
        if ($idTargetKerja <= 0) {
            return $this->error('ID target kerja harus diisi.', 422, ['id_target_kerja' => 'ID target kerja harus diisi.']);
        }

        $idProyek = $this->resolveProyekIdFromRequest($input);
        if ($idProyek <= 0) {
            $resolvedProyekId = $this->service->resolveProjectId($idTargetKerja);
            if ($resolvedProyekId === null) {
                return $this->error('Target kerja tidak ditemukan.', 404);
            }
            $idProyek = $resolvedProyekId;
        }

        if ($denied = $this->authorizeProjectAccess($idProyek)) {
            return $denied;
        }

        try {
            $result = $this->service->addComment($idTargetKerja, $idProyek, $input, $this->currentUserId());

            return $this->successCreated($result, 'Komentar berhasil ditambahkan.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[TargetKerjaController::addComment] ' . $e->getMessage());

            return $this->error('Gagal menambahkan komentar.', 500);
        }
    }

    private function ensureAuthenticated(): ?ResponseInterface
    {
        if ($this->currentUserId() <= 0) {
            return $this->error('Silakan login terlebih dahulu.', 401);
        }

        return null;
    }

    private function authorizeProjectAccess(int $idProyek): ?ResponseInterface
    {
        if (function_exists('in_groups') && in_groups(['1'])) {
            return null;
        }

        $userId = $this->currentUserId();
        if ($userId <= 0 || ! $this->activeProyekService->userCanAccess($idProyek, $userId)) {
            return $this->error('Anda tidak memiliki akses ke proyek ini.', 403);
        }

        return null;
    }

    private function resolveProyekIdFromRequest(array $input): int
    {
        $fromInput = (int) ($input['id_proyek'] ?? 0);
        if ($fromInput > 0) {
            return $fromInput;
        }

        $fromHeader = (int) ($this->request->header('X-Project-Id')?->getValue() ?? 0);
        if ($fromHeader > 0) {
            return $fromHeader;
        }

        return (int) ($this->activeProyekService->getActiveId() ?? 0);
    }

    private function currentUserId(): int
    {
        return function_exists('user_id') && user_id() ? (int) user_id() : 0;
    }
}
