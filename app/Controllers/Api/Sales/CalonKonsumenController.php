<?php

namespace App\Controllers\Api\Sales;

use App\Controllers\Api\BaseApiController;
use App\Exceptions\ServiceException;
use App\Services\Sales\CalonKonsumenService;
use CodeIgniter\HTTP\ResponseInterface;

class CalonKonsumenController extends BaseApiController
{
    protected CalonKonsumenService $service;

    public function __construct(?CalonKonsumenService $service = null)
    {
        if (! function_exists('user_id')) {
            helper('auth');
        }

        $this->service = $service ?? new CalonKonsumenService();
    }

    /**
     * GET /api/calon-konsumen/meta
     */
    public function meta(): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        try {
            $meta = $this->service->getMeta($userId);

            return $this->success($meta, 'Metadata calon konsumen berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Sales\CalonKonsumenController::meta] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal memuat metadata calon konsumen.', 500);
        }
    }

    /**
     * POST /api/calon-konsumen/list
     */
    public function list(): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $params = $this->readRequestData();

        try {
            $result = $this->service->getList($userId, $params);

            if ($this->isRawFormat()) {
                return $this->success([
                    'items' => $result['data'],
                    'meta'  => [
                        'draw'            => $result['draw'],
                        'recordsTotal'    => $result['recordsTotal'],
                        'recordsFiltered' => $result['recordsFiltered'],
                    ],
                ], 'Daftar calon konsumen berhasil dimuat.');
            }

            return $this->response->setJSON([
                'success'         => true,
                'messages'        => 'Daftar calon konsumen berhasil dimuat.',
                'draw'            => $result['draw'],
                'recordsTotal'    => $result['recordsTotal'],
                'recordsFiltered' => $result['recordsFiltered'],
                'data'            => $result['data'],
                'token'           => csrf_hash(),
            ]);
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Sales\CalonKonsumenController::list] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal memuat daftar calon konsumen.', 500);
        }
    }

    /**
     * GET /api/calon-konsumen/detail/(:num)
     */
    public function detail(int $id = 0): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        try {
            $detail = $this->service->getDetail($id, $userId);

            return $this->success($detail, 'Detail calon konsumen berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Sales\CalonKonsumenController::detail] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal memuat detail calon konsumen.', 500);
        }
    }

    /**
     * POST /api/calon-konsumen/save
     */
    public function save(): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $input = $this->readRequestData();
        $isCreate = empty($input['id']);

        try {
            $saved = $this->service->save($input, $userId);

            return $isCreate
                ? $this->successCreated($saved, 'Data calon konsumen berhasil ditambahkan.')
                : $this->success($saved, 'Data calon konsumen berhasil diperbarui.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Sales\CalonKonsumenController::save] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal menyimpan data calon konsumen.', 500);
        }
    }

    /**
     * POST /api/calon-konsumen/status/(:num)
     */
    public function updateStatus(int $id = 0): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $input  = $this->readRequestData();
        $status = trim((string) ($input['status'] ?? ''));

        try {
            $updated = $this->service->updateStatus($id, $status, $userId);

            return $this->success($updated, 'Status calon konsumen berhasil diperbarui.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Sales\CalonKonsumenController::updateStatus] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal memperbarui status calon konsumen.', 500);
        }
    }

    /**
     * GET /api/calon-konsumen/catatan/(:num)
     */
    public function getCatatan(int $id = 0): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $input   = $this->readRequestData();
        $page    = max(1, (int) ($input['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($input['per_page'] ?? 20)));

        try {
            $data = $this->service->getCatatan($id, $userId, $page, $perPage);

            return $this->success($data, 'Riwayat catatan calon konsumen berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Sales\CalonKonsumenController::getCatatan] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal memuat riwayat catatan calon konsumen.', 500);
        }
    }

    /**
     * POST /api/calon-konsumen/catatan/(:num)
     */
    public function addCatatan(int $id = 0): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $input     = $this->readRequestData();
        $catatan   = (string) ($input['catatan'] ?? '');
        $idKavling = ! empty($input['id_kavling']) ? (int) $input['id_kavling'] : null;

        try {
            $result = $this->service->appendCatatan($id, $catatan, $userId, $idKavling);

            return $this->successCreated($result, 'Catatan calon konsumen berhasil ditambahkan.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Sales\CalonKonsumenController::addCatatan] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal menambahkan catatan calon konsumen.', 500);
        }
    }

    /**
     * POST /api/calon-konsumen/request-tarik/(:num)
     */
    public function requestTarik(int $id = 0): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $input = $this->readRequestData();

        try {
            $result = $this->service->requestTarik($id, $input, $userId);

            return $this->successCreated($result, 'Request tarik data berhasil diajukan ke MKDT.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Sales\CalonKonsumenController::requestTarik] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal mengajukan request tarik data.', 500);
        }
    }

    /**
     * POST /api/calon-konsumen/request-respond/(:num)
     */
    public function requestRespond(int $idRequest = 0): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $input = $this->readRequestData();

        try {
            $result = $this->service->respondRequest($idRequest, $input, $userId);

            return $this->success($result, 'Respon request tarik data berhasil disimpan.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Sales\CalonKonsumenController::requestRespond] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal memproses respon request tarik data.', 500);
        }
    }

    /**
     * GET /api/calon-konsumen/kavling-options
     */
    public function kavlingOptions(): ResponseInterface
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        $input    = $this->readRequestData();
        $idProyek = (int) ($input['id_proyek'] ?? 0);
        $search   = isset($input['search']) ? (string) $input['search'] : null;

        try {
            $options = $this->service->getKavlingOptions($idProyek, $search, $userId);

            return $this->success($options, 'Daftar kavling berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (\Throwable $e) {
            log_message('error', '[Api\Sales\CalonKonsumenController::kavlingOptions] {message}', ['message' => $e->getMessage()]);

            return $this->error('Gagal memuat daftar kavling.', 500);
        }
    }

    private function resolveUserId(): int
    {
        return (int) (user_id() ?? 0);
    }
}
