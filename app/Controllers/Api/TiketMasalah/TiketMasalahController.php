<?php

namespace App\Controllers\Api\TiketMasalah;

use App\Controllers\Api\BaseApiController;
use App\Services\Proyek\ActiveProyekService;
use App\Services\TiketMasalah\TiketMasalahService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class TiketMasalahController extends BaseApiController
{
    protected $helpers = ['auth', 'active_proyek'];

    protected TiketMasalahService $service;
    protected ActiveProyekService $activeProyekService;

    public function __construct(
        ?TiketMasalahService $service = null,
        ?ActiveProyekService $activeProyekService = null
    ) {
        helper(['auth', 'active_proyek']);
        $this->service             = $service ?? new TiketMasalahService();
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
    }

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['auth', 'active_proyek']);
        $this->service             ??= new TiketMasalahService();
        $this->activeProyekService ??= new ActiveProyekService();
    }

    public function meta(): ResponseInterface
    {
        $input     = $this->readRequestData();
        $projectId = $this->resolveProjectId($input);

        return $this->success(
            $this->service->getMetaPayload($projectId),
            'Metadata tiket masalah berhasil dimuat.'
        );
    }

    public function list(): ResponseInterface
    {
        $input   = $this->readRequestData();
        $refType = trim((string) ($input['ref_type'] ?? ''));
        $refId   = (int) ($input['ref_id'] ?? 0);

        if ($refType === '' || $refId <= 0 || !in_array($refType, ['kavling', 'others'], true)) {
            return $this->apiError('Parameter tidak lengkap', 400);
        }

        $list = $this->service->getListByRef($refType, $refId);

        return $this->success($list, 'Daftar tiket masalah berhasil dimuat.');
    }

    public function detail(): ResponseInterface
    {
        $input   = $this->readRequestData();
        $idTiket = (int) ($input['id_tiket_masalah'] ?? $input['id'] ?? 0);

        if ($idTiket <= 0) {
            return $this->apiError('ID Tiket diperlukan', 400);
        }

        $detail = $this->service->getDetail($idTiket);
        if (!$detail) {
            return $this->apiError('Tiket tidak ditemukan', 404);
        }

        return $this->success($detail, 'Detail tiket masalah berhasil dimuat.');
    }

    public function progress(): ResponseInterface
    {
        $input   = $this->readRequestData();
        $idTiket = (int) ($input['id_tiket_masalah'] ?? $input['id'] ?? 0);
        $limit   = (int) ($input['limit'] ?? 10);
        $limit   = $limit > 0 ? min(100, $limit) : 10;

        if (isset($input['offset'])) {
            $offset = max(0, (int) $input['offset']);
        } elseif (isset($input['page'])) {
            $page   = max(1, (int) $input['page']);
            $offset = ($page - 1) * $limit;
        } else {
            $offset = 0;
        }

        if ($idTiket <= 0) {
            return $this->apiError('ID Tiket diperlukan', 400);
        }

        $progress = $this->service->getProgress($idTiket, $limit, $offset);

        if ($this->shouldReturnRaw($input)) {
            return $this->success($progress, 'Daftar progress tiket berhasil dimuat.');
        }

        return $this->respond([
            'success'  => true,
            'messages' => 'Success',
            'data'     => $progress['items'],
            'total'    => $progress['total'],
            'limit'    => $progress['limit'],
            'offset'   => $progress['offset'],
            'token'    => csrf_hash(),
        ]);
    }

    public function store(): ResponseInterface
    {
        $input = $this->readRequestData();
        if (empty($input['id_proyek']) || (int) $input['id_proyek'] <= 0) {
            $resolvedProyekId = $this->resolveProjectId($input);
            if ($resolvedProyekId !== null) {
                $input['id_proyek'] = $resolvedProyekId;
            }
        }

        $rules = [
            'ref_type'          => 'required|in_list[kavling,others]',
            'ref_id'            => 'required|numeric',
            'id_proyek'         => 'required|numeric',
            'tanggal_masalah'   => 'required|valid_date[Y-m-d]',
            'tanggal_kunjungan' => 'permit_empty|valid_date[Y-m-d]',
            'keterangan'        => 'required',
            'prioritas'         => 'required|in_list[urgent,medium,normal,low,laporan]',
        ];

        $validation = Services::validation(null, false);
        if (!$validation->reset()->setRules($rules)->run($input)) {
            return $this->apiError('Validasi gagal.', 422, $validation->getErrors());
        }

        $files  = $this->extractUploadedPhotos();
        $result = $this->service->createTiket($input, $files);

        if (!empty($result['success'])) {
            return $this->respondCreated([
                'success'  => true,
                'messages' => 'Tiket berhasil dibuat',
                'message'  => 'Tiket berhasil dibuat',
                'id'       => $result['id'],
                'data'     => ['id' => $result['id']],
                'token'    => csrf_hash(),
            ]);
        }

        return $this->apiError($result['message'] ?? 'Gagal membuat tiket', 500);
    }

    public function update($id = null): ResponseInterface
    {
        $input = $this->readRequestData();
        if (empty($input['id_tiket_masalah']) && $id !== null) {
            $input['id_tiket_masalah'] = (int) $id;
        }
        if (empty($input['id_proyek']) || (int) $input['id_proyek'] <= 0) {
            $resolvedProyekId = $this->resolveProjectId($input);
            if ($resolvedProyekId !== null) {
                $input['id_proyek'] = $resolvedProyekId;
            }
        }

        $rules = [
            'id_tiket_masalah'  => 'required|numeric',
            'ref_type'          => 'required|in_list[kavling,others]',
            'ref_id'            => 'required|numeric',
            'id_proyek'         => 'permit_empty|numeric',
            'tanggal_masalah'   => 'required|valid_date[Y-m-d]',
            'tanggal_kunjungan' => 'permit_empty|valid_date[Y-m-d]',
            'keterangan'        => 'required',
            'prioritas'         => 'required|in_list[urgent,medium,normal,low,laporan]',
        ];

        $validation = Services::validation(null, false);
        if (!$validation->reset()->setRules($rules)->run($input)) {
            return $this->apiError('Validasi gagal.', 422, $validation->getErrors());
        }

        $idTiket = (int) ($input['id_tiket_masalah'] ?? $id ?? 0);
        $files   = $this->extractUploadedPhotos();
        $result  = $this->service->updateTiket($idTiket, $input, $files);

        if (!empty($result['success'])) {
            return $this->respond([
                'success'  => true,
                'messages' => 'Tiket berhasil diperbarui',
                'message'  => 'Tiket berhasil diperbarui',
                'id'       => $idTiket,
                'data'     => ['id' => $idTiket],
                'token'    => csrf_hash(),
            ]);
        }

        return $this->apiError(
            $result['message'] ?? 'Gagal memperbarui tiket',
            (int) ($result['code'] ?? 422)
        );
    }

    public function addProgress(): ResponseInterface
    {
        $input = $this->readRequestData();

        $rules = [
            'id_tiket_masalah' => 'required|numeric',
        ];

        $validation = Services::validation(null, false);
        if (!$validation->reset()->setRules($rules)->run($input)) {
            return $this->apiError('Validasi gagal.', 422, $validation->getErrors());
        }

        $idTiket = (int) $input['id_tiket_masalah'];
        $files   = $this->extractUploadedPhotos();
        $result  = $this->service->addProgress($idTiket, $input, $files);

        if (!empty($result['success'])) {
            return $this->respond([
                'success'  => true,
                'messages' => 'Progress berhasil ditambahkan',
                'message'  => 'Progress berhasil ditambahkan',
                'data'     => ['id_tiket_masalah' => $idTiket],
                'token'    => csrf_hash(),
            ]);
        }

        return $this->apiError(
            $result['message'] ?? 'Gagal menambahkan progress',
            (int) ($result['code'] ?? 400)
        );
    }

    public function togglePin(): ResponseInterface
    {
        $input = $this->readRequestData();

        $rules = [
            'id_progress' => 'required|numeric',
        ];

        $validation = Services::validation(null, false);
        if (!$validation->reset()->setRules($rules)->run($input)) {
            return $this->apiError('Validasi gagal.', 422, $validation->getErrors());
        }

        $idProgress = (int) $input['id_progress'];
        $result     = $this->service->togglePinProgress($idProgress);

        if (!empty($result['success'])) {
            $msg = !empty($result['is_pinned']) ? 'Progress berhasil dipin' : 'Progress berhasil di-unpin';
            return $this->respond([
                'success'   => true,
                'messages'  => $msg,
                'message'   => $msg,
                'is_pinned' => $result['is_pinned'],
                'data'      => ['is_pinned' => $result['is_pinned']],
                'token'     => csrf_hash(),
            ]);
        }

        return $this->apiError(
            $result['message'] ?? 'Gagal mengubah pin progress',
            (int) ($result['code'] ?? 400)
        );
    }

    public function refInfo(): ResponseInterface
    {
        $input   = $this->readRequestData();
        $refType = trim((string) ($input['ref_type'] ?? ''));
        $refId   = (int) ($input['ref_id'] ?? 0);

        if ($refType === '' || $refId <= 0 || !in_array($refType, ['kavling', 'others'], true)) {
            return $this->apiError('Parameter tidak lengkap', 400);
        }

        $info = $this->service->getRefInfo($refType, $refId);
        if (!$info) {
            return $this->apiError('Data tidak ditemukan', 404);
        }

        return $this->success($info, 'Informasi referensi berhasil dimuat.');
    }

    public function users(): ResponseInterface
    {
        $input        = $this->readRequestData();
        $creatorsOnly = !empty($input['creators_only']);
        $users        = $creatorsOnly ? $this->service->getCreatorList() : $this->service->getUserList();

        return $this->success($users, 'Daftar pengguna berhasil dimuat.');
    }

    public function creators(): ResponseInterface
    {
        $creators = $this->service->getCreatorList();

        return $this->success($creators, 'Daftar pembuat tiket berhasil dimuat.');
    }

    public function divisions(): ResponseInterface
    {
        $divisions = $this->service->getDivisionList();

        return $this->success($divisions, 'Daftar divisi berhasil dimuat.');
    }

    public function datatable(): ResponseInterface
    {
        $input = $this->readRequestData();

        $rawProyek = $input['filter_proyek'] ?? null;
        if ($rawProyek === 'all') {
            $input['filter_proyek'] = null;
        } elseif ($rawProyek === null || $rawProyek === '' || (int) $rawProyek <= 0) {
            $input['filter_proyek'] = $this->resolveProjectId($input);
        } else {
            $input['filter_proyek'] = (int) $rawProyek;
        }

        if ($this->shouldReturnRaw($input)) {
            $result = $this->service->getRawDatatableData($input);

            return $this->success($result, 'Daftar tiket masalah berhasil dimuat.');
        }

        $result = $this->service->getDatatableData($input);

        return $this->respond($result);
    }

    public function createOthersArea(): ResponseInterface
    {
        $input  = $this->readRequestData();
        $userId = $this->resolveCurrentUserId();
        $result = $this->service->createOthersArea($input, $userId);

        if (empty($result['success'])) {
            return $this->apiError(
                $result['message'] ?? 'Gagal membuat area',
                (int) ($result['code'] ?? 400)
            );
        }

        return $this->respondCreated([
            'success'  => true,
            'messages' => 'Area baru berhasil dibuat.',
            'message'  => 'Area baru berhasil dibuat.',
            'data'     => ['id' => $result['id']],
            'token'    => csrf_hash(),
        ]);
    }

    private function shouldReturnRaw(array $input): bool
    {
        return $this->isRawFormat() || (($input['format'] ?? null) === 'raw');
    }

    private function resolveProjectId(array $input): ?int
    {
        foreach (['filter_proyek', 'id_proyek'] as $key) {
            if (isset($input[$key]) && $input[$key] !== '' && (int) $input[$key] > 0) {
                return (int) $input[$key];
            }
        }

        $activeId = $this->activeProyekService->getActiveId();
        if ($activeId !== null && $activeId > 0) {
            return $activeId;
        }

        $resolvedId = $this->activeProyekService->resolveOnRequest();

        return ($resolvedId !== null && $resolvedId > 0) ? $resolvedId : null;
    }

    private function resolveCurrentUserId(): int
    {
        if (function_exists('user_id')) {
            try {
                $uid = (int) (user_id() ?? 0);
                if ($uid > 0) {
                    return $uid;
                }
            } catch (\Throwable) {
                // Fallback to session in isolated contexts
            }
        }

        return (int) (session()->get('logged_in') ?? 0);
    }

    /**
     * @return UploadedFile[]
     */
    private function extractUploadedPhotos(): array
    {
        $files = $this->request->getFiles();
        if (!is_array($files)) {
            return [];
        }

        $collected = [];
        foreach (['foto', 'files', 'file'] as $key) {
            if (!isset($files[$key])) {
                continue;
            }
            $entry = $files[$key];
            if ($entry instanceof UploadedFile) {
                $collected[] = $entry;
            } elseif (is_array($entry)) {
                foreach ($entry as $item) {
                    if ($item instanceof UploadedFile) {
                        $collected[] = $item;
                    }
                }
            }
        }

        return $collected;
    }

    private function apiError(string $message, int $code = 400, mixed $errors = null): ResponseInterface
    {
        $body = [
            'success'  => false,
            'messages' => $message,
            'message'  => $message,
            'data'     => null,
            'token'    => csrf_hash(),
        ];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        return $this->respond($body, $code);
    }
}
