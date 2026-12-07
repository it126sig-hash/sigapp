<?php

namespace App\Controllers\Api\Keuangan\Cashout;

use App\Controllers\Api\BaseApiController;
use App\Exceptions\ServiceException;
use App\Services\Keuangan\CashOutService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class CashoutV2Controller extends BaseApiController
{
    private const READ_MENU_URLS = [
        'keuangan/cashout',
        'keuangan/laporan-cashout',
    ];

    private const MANAGE_MENU_URLS = [
        'keuangan/cashout',
    ];

    protected CashOutService $cashoutService;
    protected ActiveProyekService $activeProyekService;

    public function __construct(
        ?CashOutService $cashoutService = null,
        ?ActiveProyekService $activeProyekService = null
    ) {
        if ($cashoutService !== null) {
            $this->cashoutService = $cashoutService;
        }
        if ($activeProyekService !== null) {
            $this->activeProyekService = $activeProyekService;
        }
    }

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['auth', 'active_proyek']);
        $this->cashoutService      ??= new CashOutService();
        $this->activeProyekService ??= new ActiveProyekService();
    }

    public function meta(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::READ_MENU_URLS)) {
            return $denied;
        }

        $idProyekRaw = $this->request->getGet('id_proyek');
        $idProyek    = ($idProyekRaw !== null && $idProyekRaw !== '' && (int) $idProyekRaw > 0)
            ? (int) $idProyekRaw
            : null;

        try {
            $meta = $this->cashoutService->getMetaV2($idProyek);

            return $this->success($meta, 'Metadata cashout berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutV2Controller::meta error: ' . $e->getMessage());

            return $this->error('Gagal memuat metadata cashout.', 500);
        }
    }

    public function list(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::READ_MENU_URLS)) {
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
            'id_proyek'   => $idProyek,
            'date_from'   => $input['date_from'] ?? '',
            'date_to'     => $input['date_to'] ?? '',
            'id_cluster'  => $input['id_cluster'] ?? null,
            'id_jalan'    => $input['id_jalan'] ?? null,
            'id_coa'      => $input['id_coa'] ?? null,
            'target_type' => $input['target_type'] ?? '',
            'status'      => $input['status'] ?? 'paid',
            'search'      => $input['search'] ?? '',
        ];
        if (array_key_exists('page', $input) && $input['page'] !== '' && $input['page'] !== null) {
            $filters['page'] = (int) $input['page'];
        }
        if (array_key_exists('per_page', $input) && $input['per_page'] !== '' && $input['per_page'] !== null) {
            $filters['per_page'] = (int) $input['per_page'];
        }

        $actorId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        try {
            $result = $this->cashoutService->getListV2($filters, $actorId > 0 ? $actorId : null);

            return $this->success($result, 'Daftar cashout berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutV2Controller::list error: ' . $e->getMessage());

            return $this->error('Gagal memuat daftar cashout.', 500);
        }
    }

    public function detail($id = null): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::READ_MENU_URLS)) {
            return $denied;
        }

        $idCashout = (int) ($id ?? $this->request->getGet('id') ?? 0);
        if ($idCashout <= 0) {
            return $this->error('ID cashout tidak valid.', 422);
        }

        $actorId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        try {
            $detail = $this->cashoutService->getDetailV2($idCashout, $actorId > 0 ? $actorId : null);
            if ($detail === null) {
                return $this->error('Data cashout tidak ditemukan.', 404);
            }

            return $this->success($detail, 'Detail cashout berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutV2Controller::detail error: ' . $e->getMessage());

            return $this->error('Gagal memuat detail cashout.', 500);
        }
    }

    public function save(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MANAGE_MENU_URLS)) {
            return $denied;
        }

        $input = $this->readRequestData();
        if (empty($input['id_proyek'])) {
            $active = $this->activeProyekService->resolveAndGet();
            if ($active) {
                $input['id_proyek'] = (int) $active->id_proyek;
            }
        }

        $lampiranFile = $this->request->getFile('lampiran') ?? $this->request->getFile('file');
        $userId       = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        try {
            $result = $this->cashoutService->saveCashOutV2(
                $input,
                $lampiranFile,
                $userId > 0 ? $userId : null
            );

            if (! ($result['success'] ?? false)) {
                return $this->error(
                    (string) ($result['messages'] ?? 'Gagal menyimpan cashout.'),
                    (int) ($result['status_code'] ?? 422),
                    $result['errors'] ?? null
                );
            }

            return $this->successCreated(
                $result['data'] ?? null,
                (string) ($result['messages'] ?? 'Cashout berhasil disimpan.')
            );
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutV2Controller::save error: ' . $e->getMessage());

            return $this->error('Gagal menyimpan transaksi cashout.', 500);
        }
    }

    public function updateCoa($id = null): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MANAGE_MENU_URLS)) {
            return $denied;
        }

        $input     = $this->readRequestData();
        $idCashout = (int) ($id ?? $input['id'] ?? 0);
        if ($idCashout <= 0) {
            return $this->error('ID cashout tidak valid.', 422);
        }

        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        try {
            $result = $this->cashoutService->updateCashOutCoa(
                $idCashout,
                $input,
                $userId > 0 ? $userId : null
            );

            if (! ($result['success'] ?? false)) {
                return $this->error(
                    (string) ($result['messages'] ?? 'Gagal memperbarui akun COA cashout.'),
                    (int) ($result['status_code'] ?? 422),
                    $result['errors'] ?? null
                );
            }

            return $this->success(
                $result['data'] ?? null,
                (string) ($result['messages'] ?? 'Akun COA cashout berhasil diperbarui.')
            );
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutV2Controller::updateCoa error: ' . $e->getMessage());

            return $this->error('Gagal memperbarui akun COA cashout.', 500);
        }
    }

    public function void($id = null): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MANAGE_MENU_URLS)) {
            return $denied;
        }

        $input     = $this->readRequestData();
        $idCashout = (int) ($id ?? $input['id'] ?? 0);
        if ($idCashout <= 0) {
            return $this->error('ID cashout tidak valid.', 422);
        }

        $reason = trim((string) ($input['void_reason'] ?? $input['reason'] ?? ''));
        if ($reason === '') {
            return $this->error('Alasan void wajib diisi.', 422, [
                'void_reason' => 'Alasan void wajib diisi.',
            ]);
        }

        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        try {
            $result = $this->cashoutService->voidCashOut(
                $idCashout,
                $reason,
                $userId > 0 ? $userId : null
            );

            if (! ($result['success'] ?? false)) {
                return $this->error(
                    (string) ($result['messages'] ?? 'Gagal membatalkan cashout.'),
                    (int) ($result['status_code'] ?? 422)
                );
            }

            return $this->success(
                $result['data'] ?? null,
                (string) ($result['messages'] ?? 'Transaksi cashout berhasil di-void.')
            );
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutV2Controller::void error: ' . $e->getMessage());

            return $this->error('Gagal membatalkan transaksi cashout.', 500);
        }
    }

    public function kavlingOptions(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::READ_MENU_URLS)) {
            return $denied;
        }

        $input    = $this->readRequestData();
        $idProyek = (int) ($input['id_proyek'] ?? 0);
        if ($idProyek <= 0) {
            $active   = $this->activeProyekService->resolveAndGet();
            $idProyek = $active ? (int) $active->id_proyek : 0;
        }

        if ($idProyek <= 0) {
            return $this->error('Proyek wajib dipilih.', 422);
        }

        $filters = [
            'id_cluster' => $input['id_cluster'] ?? null,
            'id_jalan'   => $input['id_jalan'] ?? null,
            'search'     => $input['search'] ?? '',
        ];

        try {
            $data = $this->cashoutService->getKavlingOptions($idProyek, $filters);

            return $this->success($data, 'Daftar opsi kavling berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutV2Controller::kavlingOptions error: ' . $e->getMessage());

            return $this->error('Gagal memuat daftar opsi kavling.', 500);
        }
    }

    public function kavlingContext($idKavling = null): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MANAGE_MENU_URLS)) {
            return $denied;
        }

        $resolvedId = (int) ($idKavling ?? $this->request->getGet('id_kavling') ?? 0);
        if ($resolvedId <= 0) {
            return $this->error('ID kavling tidak valid.', 422);
        }

        $actorId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        try {
            $data = $this->cashoutService->getKavlingContext($resolvedId, $actorId > 0 ? $actorId : null);
            if ($data === null) {
                return $this->error('Kavling tidak ditemukan.', 404);
            }

            return $this->success($data, 'OK');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutV2Controller::kavlingContext error: ' . $e->getMessage());

            return $this->error('Gagal memuat konteks cashout kavling.', 500);
        }
    }
}
