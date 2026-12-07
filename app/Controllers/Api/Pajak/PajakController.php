<?php

namespace App\Controllers\Api\Pajak;

use App\Controllers\Api\BaseApiController;
use App\Services\Pajak\PajakService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class PajakController extends BaseApiController
{
    private const ALLOWED_GROUP_IDS         = [1, 3, 10];
    private const CASHOUT_ALLOWED_GROUP_IDS = [1, 3];

    protected PajakService $pajakService;
    protected ActiveProyekService $activeProyekService;

    public function __construct(
        ?PajakService $pajakService = null,
        ?ActiveProyekService $activeProyekService = null
    ) {
        if ($pajakService !== null) {
            $this->pajakService = $pajakService;
        }
        if ($activeProyekService !== null) {
            $this->activeProyekService = $activeProyekService;
        }
    }

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['auth', 'active_proyek']);
        $this->pajakService ??= new PajakService();
        $this->activeProyekService ??= new ActiveProyekService();
    }

    public function meta(): ResponseInterface
    {
        if ($denied = $this->ensurePajakAccess()) {
            return $denied;
        }

        $activeProjectId = $this->request->getGet('id_proyek');
        $projectId = ($activeProjectId !== null && $activeProjectId !== '' && (int) $activeProjectId > 0)
            ? (int) $activeProjectId
            : null;

        try {
            return $this->success(
                $this->pajakService->getMetaPayload($projectId),
                'Metadata pajak berhasil dimuat.'
            );
        } catch (Throwable $e) {
            log_message('error', 'Api\Pajak\PajakController::meta error: ' . $e->getMessage());

            return $this->error('Gagal memuat metadata pajak.', 500);
        }
    }

    public function list(): ResponseInterface
    {
        if ($denied = $this->ensurePajakAccess()) {
            return $denied;
        }

        $input    = $this->readRequestData();
        $idProyek = null;
        if (array_key_exists('id_proyek', $input)) {
            $idProyekVal = (int) ($input['id_proyek'] ?? 0);
            $idProyek    = $idProyekVal > 0 ? $idProyekVal : null;
        } else {
            $active   = $this->activeProyekService->resolveAndGet();
            $idProyek = $active ? (int) $active->id_proyek : null;
        }

        $filters = [
            'id_proyek'      => $idProyek,
            'id_cluster'     => $input['id_cluster'] ?? null,
            'id_jalan'       => $input['id_jalan'] ?? null,
            'status_pajak'   => $input['status_pajak'] ?? 'all',
            'status_cashout' => $input['status_cashout'] ?? 'all',
            'search'         => $input['search'] ?? '',
        ];

        $hasPage    = array_key_exists('page', $input) && $input['page'] !== '' && $input['page'] !== null;
        $hasPerPage = array_key_exists('per_page', $input) && $input['per_page'] !== '' && $input['per_page'] !== null;
        if ($hasPage) {
            $filters['page'] = (int) $input['page'];
        }
        if ($hasPerPage) {
            $filters['per_page'] = (int) $input['per_page'];
        }
        if (! $hasPage && ! $hasPerPage && ($this->isRawFormat() || ($input['format'] ?? null) === 'raw')) {
            $filters['paginate'] = true;
        }

        try {
            $result = $this->pajakService->getKelolaPajakList($filters);

            return $this->success($result, 'Daftar kelola pajak berhasil dimuat.');
        } catch (Throwable $e) {
            log_message('error', 'Api\Pajak\PajakController::list error: ' . $e->getMessage());

            return $this->error('Gagal memuat daftar kelola pajak.', 500);
        }
    }

    public function getOne(): ResponseInterface
    {
        if ($denied = $this->ensurePajakAccess()) {
            return $denied;
        }

        $input     = $this->readRequestData();
        $idKavling = (int) ($input['id_kavling'] ?? 0);
        $useRaw    = $this->shouldReturnRawEnvelope();

        if ($idKavling <= 0) {
            if ($useRaw) {
                return $this->error('ID kavling tidak valid.', 422);
            }

            return $this->respond(['token' => csrf_hash()]);
        }

        $actorId = function_exists('user_id') && user_id() ? (int) user_id() : null;
        $data = $this->pajakService->getOneBundle($idKavling, $actorId);

        if (! $data) {
            if ($useRaw) {
                return $this->error('Data pajak kavling tidak ditemukan.', 404);
            }

            return $this->respond(['token' => csrf_hash()]);
        }

        if ($useRaw) {
            return $this->success($data, 'Data pajak kavling berhasil dimuat.');
        }

        $data->token = csrf_hash();

        return $this->respond($data);
    }

    public function save(): ResponseInterface
    {
        if ($denied = $this->ensurePajakAccess()) {
            return $denied;
        }

        $postData = $this->readRequestData();
        $useRaw   = $this->shouldReturnRawEnvelope();

        $rules = [
            'id_mkdt' => ['label' => 'Tidak ada data konsumen', 'rules' => 'permit_empty|max_length[255]'],
        ];

        $validation = \Config\Services::validation();
        if (! $validation->setRules($rules)->run($postData)) {
            if ($useRaw) {
                return $this->error('Validasi gagal.', 422, $validation->getErrors());
            }

            return $this->respond([
                'token'    => csrf_hash(),
                'success'  => false,
                'messages' => $validation->listErrors(),
            ]);
        }

        $uploadedFiles = [
            'pph42_file-bpn'      => $this->request->getFile('pph42_file-bpn'),
            'pph42_file-ebilling' => $this->request->getFile('pph42_file-ebilling'),
            'ppn_file-bpn'        => $this->request->getFile('ppn_file-bpn'),
            'ppn_file-faktur'     => $this->request->getFile('ppn_file-faktur'),
            'ppn_file-ebilling'   => $this->request->getFile('ppn_file-ebilling'),
        ];

        $actorId = (int) (function_exists('user_id') ? (user_id() ?? 0) : 0);
        $result = $this->pajakService->savePajakData($postData, $uploadedFiles, $actorId);

        if ($useRaw) {
            if (! ($result['success'] ?? false)) {
                return $this->error($result['messages'] ?? 'Gagal menyimpan pajak.', 422);
            }

            return $this->success($result['data'] ?? null, $result['messages'] ?? 'Data berhasil disimpan.');
        }

        return $this->respond([
            'token'    => csrf_hash(),
            'success'  => (bool) ($result['success'] ?? false),
            'messages' => $result['messages'] ?? '',
        ]);
    }

    public function createCashout(): ResponseInterface
    {
        if ($denied = $this->ensureCashoutAccess()) {
            return $denied;
        }

        $postData = $this->readRequestData();
        $actorId  = (int) (function_exists('user_id') ? (user_id() ?? 0) : 0);

        try {
            $result = $this->pajakService->createCashoutFromPajak($postData, $actorId);
        } catch (Throwable $e) {
            log_message('error', 'Api\Pajak\PajakController::createCashout error: ' . $e->getMessage());

            return $this->error('Gagal membuat voucher CashOut pajak.', 500);
        }

        if (! ($result['success'] ?? false)) {
            $statusCode = (int) ($result['status_code'] ?? 422);

            return $this->error(
                (string) ($result['messages'] ?? 'Gagal membuat voucher CashOut pajak.'),
                $statusCode >= 400 ? $statusCode : 422,
                $result['errors'] ?? null
            );
        }

        return $this->successCreated(
            $result['data'] ?? null,
            (string) ($result['messages'] ?? 'Voucher CashOut pajak berhasil dibuat.')
        );
    }

    protected function ensurePajakAccess(): ?ResponseInterface
    {
        return $this->ensureGroupAccess(
            self::ALLOWED_GROUP_IDS,
            'Akses ditolak. Hanya Admin, Keuangan, atau Pajak yang diizinkan mengakses fitur ini.'
        );
    }

    protected function ensureCashoutAccess(): ?ResponseInterface
    {
        return $this->ensureGroupAccess(
            self::CASHOUT_ALLOWED_GROUP_IDS,
            'Akses ditolak. Hanya Admin atau Keuangan yang diizinkan membuat voucher CashOut pajak.'
        );
    }

    /**
     * @param int[] $allowedGroups
     */
    private function ensureGroupAccess(array $allowedGroups, string $deniedMessage): ?ResponseInterface
    {
        if (! function_exists('user_id') || ! function_exists('in_groups')) {
            helper('auth');
        }

        $isUnauthenticated = function_exists('logged_in') && ! logged_in();
        $userId            = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        if ($isUnauthenticated || $userId <= 0) {
            return $this->jsonDenied('Akses ditolak. Silakan login terlebih dahulu.', 401);
        }

        $allowedStringGroups = array_map('strval', $allowedGroups);
        if (function_exists('in_groups') && in_groups($allowedStringGroups)) {
            return null;
        }

        try {
            $groupIds = (new MenuAccessService())->getUserGroupIds($userId);
            if (array_intersect($allowedGroups, $groupIds) !== []) {
                return null;
            }
        } catch (Throwable) {
            // Fallback failed; deny access safely below.
        }

        return $this->jsonDenied($deniedMessage, 403);
    }

    protected function shouldReturnRawEnvelope(): bool
    {
        if ($this->isRawFormat()) {
            return true;
        }

        $path = ltrim((string) $this->request->getUri()->getPath(), '/');

        return str_starts_with($path, 'api/');
    }

    private function jsonDenied(string $message, int $statusCode): ResponseInterface
    {
        return $this->respond([
            'success'  => false,
            'messages' => $message,
            'data'     => null,
            'token'    => csrf_hash(),
        ], $statusCode);
    }
}
