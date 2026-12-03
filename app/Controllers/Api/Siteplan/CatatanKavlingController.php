<?php

namespace App\Controllers\Api\Siteplan;

use App\Controllers\Api\BaseApiController;
use App\Exceptions\ServiceException;
use App\Services\Siteplan\KavlingCatatanService;
use CodeIgniter\HTTP\ResponseInterface;

class CatatanKavlingController extends BaseApiController
{
    protected KavlingCatatanService $catatanService;

    public function __construct(?KavlingCatatanService $catatanService = null)
    {
        helper(['auth', 'active_proyek']);
        $this->catatanService = $catatanService ?? new KavlingCatatanService();
    }

    /**
     * Metadata opsi departemen dan hak akses penulisan catatan kavling.
     */
    public function meta(): ResponseInterface
    {
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            return $this->error('Silakan login terlebih dahulu.', 401);
        }

        $meta = $this->catatanService->getMeta($userId);

        return $this->success($meta, 'Metadata catatan kavling berhasil dimuat.');
    }

    /**
     * Menambahkan catatan kavling baru (single atau batch multi-kavling).
     * POST api/catatan-kavling
     */
    public function create(): ResponseInterface
    {
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            return $this->error('Silakan login terlebih dahulu.', 401);
        }

        $input = $this->readRequestData();

        try {
            $result = $this->catatanService->appendCatatan($input, $userId, true);

            return $this->successCreated($result, 'Catatan kavling berhasil disimpan.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() !== [] ? $e->getErrors() : null);
        } catch (\Throwable $e) {
            log_message('error', '[CatatanKavlingController::create] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal menyimpan catatan kavling.', 500);
        }
    }

    /**
     * Mengambil riwayat catatan kavling berpaginasi.
     * GET api/catatan-kavling/(:num)?departemen=&page=&per_page=
     */
    public function history(int $idKavling = 0): ResponseInterface
    {
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            return $this->error('Silakan login terlebih dahulu.', 401);
        }

        $query      = $this->readRequestData();
        $departemen = isset($query['departemen']) ? (string) $query['departemen'] : null;
        $page       = max(1, (int) ($query['page'] ?? 1));
        $perPage    = max(1, min(100, (int) ($query['per_page'] ?? 20)));

        try {
            $result = $this->catatanService->getHistory($idKavling, $departemen, $page, $perPage, $userId);

            return $this->success($result, 'Riwayat catatan kavling berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() !== [] ? $e->getErrors() : null);
        } catch (\Throwable $e) {
            log_message('error', '[CatatanKavlingController::history] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal memuat riwayat catatan kavling.', 500);
        }
    }

    private function currentUserId(): int
    {
        return function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
    }
}
