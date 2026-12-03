<?php

namespace App\Controllers\Api\Copilot;

use App\Controllers\Api\BaseApiController;
use App\Exceptions\ServiceException;
use App\Services\Copilot\MemoryService;
use CodeIgniter\HTTP\ResponseInterface;

class MemoryController extends BaseApiController
{
    private MemoryService $memoryService;

    public function __construct(?MemoryService $memoryService = null)
    {
        if (! function_exists('user_id')) {
            helper('auth');
        }

        $this->memoryService = $memoryService ?? new MemoryService();
    }

    /**
     * GET /api/copilot/memories
     */
    public function index(): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $input = $this->readRequestData();
        $scope = isset($input['scope']) && is_string($input['scope']) ? $input['scope'] : null;

        try {
            $items = $this->memoryService->listManageable($userId, $scope);
            $referenceOptions = $this->memoryService->getAdminReferenceOptions($userId);

            return $this->success([
                'items'             => $items,
                'reference_options' => $referenceOptions,
            ], 'Daftar memori AI Copilot berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() !== [] ? $e->getErrors() : null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Copilot\MemoryController::index] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal memuat daftar memori AI Copilot.', 500);
        }
    }

    /**
     * POST /api/copilot/memories
     */
    public function create(): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $input = $this->readRequestData();

        try {
            $created = $this->memoryService->createMemory($userId, $input, 'manual');

            return $this->successCreated($created, 'Memori AI Copilot berhasil dibuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() !== [] ? $e->getErrors() : null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Copilot\MemoryController::create] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal membuat memori AI Copilot.', 500);
        }
    }

    /**
     * PUT /api/copilot/memories/(:num)
     * POST /api/copilot/memories/(:num)
     */
    public function update($id = null): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $memoryId = is_numeric($id) ? (int) $id : 0;
        $input = $this->readRequestData();

        try {
            $updated = $this->memoryService->updateMemory($userId, $memoryId, $input);

            return $this->success($updated, 'Memori AI Copilot berhasil diperbarui.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() !== [] ? $e->getErrors() : null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Copilot\MemoryController::update] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal memperbarui memori AI Copilot.', 500);
        }
    }

    /**
     * DELETE /api/copilot/memories/(:num)
     */
    public function delete($id = null): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $memoryId = is_numeric($id) ? (int) $id : 0;

        try {
            $this->memoryService->deleteMemory($userId, $memoryId);

            return $this->success(['id' => $memoryId], 'Memori AI Copilot berhasil dihapus.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() !== [] ? $e->getErrors() : null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Copilot\MemoryController::delete] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal menghapus memori AI Copilot.', 500);
        }
    }

    protected function resolveUserId(): int
    {
        return (int) (user_id() ?? 0);
    }
}
