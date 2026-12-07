<?php

namespace App\Controllers\Api\Keuangan;

use App\Controllers\Api\BaseApiController;
use App\Exceptions\ServiceException;
use App\Services\Keuangan\CashoutReportService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class CashoutReportController extends BaseApiController
{
    private const MENU_URL = 'keuangan/laporan-cashout';

    protected CashoutReportService $reportService;
    protected ActiveProyekService $activeProyekService;

    public function __construct(
        ?CashoutReportService $reportService = null,
        ?ActiveProyekService $activeProyekService = null
    ) {
        if ($reportService !== null) {
            $this->reportService = $reportService;
        }
        if ($activeProyekService !== null) {
            $this->activeProyekService = $activeProyekService;
        }
    }

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['auth', 'active_proyek']);
        $this->reportService       ??= new CashoutReportService();
        $this->activeProyekService ??= new ActiveProyekService();
    }

    public function meta(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URL)) {
            return $denied;
        }

        $idProyekRaw = $this->request->getGet('id_proyek');
        $idProyek    = ($idProyekRaw !== null && $idProyekRaw !== '' && (int) $idProyekRaw > 0)
            ? (int) $idProyekRaw
            : null;

        try {
            $meta = $this->reportService->getMetaPayload($idProyek);

            return $this->success($meta, 'Metadata laporan cashout berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutReportController::meta error: ' . $e->getMessage());

            return $this->error('Gagal memuat metadata laporan cashout.', 500);
        }
    }

    public function perCoa(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URL)) {
            return $denied;
        }

        $input   = $this->readRequestData();
        $filters = [
            'id_proyek'   => $this->resolveProyekFilter($input),
            'date_from'   => $input['date_from'] ?? '',
            'date_to'     => $input['date_to'] ?? '',
            'id_cluster'  => $input['id_cluster'] ?? null,
            'id_jalan'    => $input['id_jalan'] ?? null,
            'target_type' => $input['target_type'] ?? 'all',
            'id_coa'      => $input['id_coa'] ?? null,
        ];

        try {
            $data = $this->reportService->getPerCoaReport($filters);

            return $this->success($data, 'Laporan cashout per COA berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutReportController::perCoa error: ' . $e->getMessage());

            return $this->error('Gagal memuat laporan cashout per COA.', 500);
        }
    }

    public function kavlingVsUmum(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URL)) {
            return $denied;
        }

        $input   = $this->readRequestData();
        $filters = [
            'id_proyek'  => $this->resolveProyekFilter($input),
            'date_from'  => $input['date_from'] ?? '',
            'date_to'    => $input['date_to'] ?? '',
            'id_cluster' => $input['id_cluster'] ?? null,
            'id_jalan'   => $input['id_jalan'] ?? null,
            'search'     => $input['search'] ?? '',
        ];

        try {
            $data = $this->reportService->getKavlingVsUmumReport($filters);

            return $this->success($data, 'Laporan cashout kavling vs umum berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutReportController::kavlingVsUmum error: ' . $e->getMessage());

            return $this->error('Gagal memuat laporan cashout kavling vs umum.', 500);
        }
    }

    public function belumDicashout(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URL)) {
            return $denied;
        }

        $input   = $this->readRequestData();
        $filters = [
            'id_proyek'      => $this->resolveProyekFilter($input),
            'id_cluster'     => $input['id_cluster'] ?? null,
            'id_jalan'       => $input['id_jalan'] ?? null,
            'departemen'     => $input['departemen'] ?? '',
            'source_type'    => $input['source_type'] ?? '',
            'status_mode'    => $input['status_mode'] ?? ($input['status_cashout'] ?? ($input['status'] ?? 'belum_tuntas')),
            'date_from'      => $input['date_from'] ?? '',
            'date_to'        => $input['date_to'] ?? '',
            'search'         => $input['search'] ?? '',
        ];

        try {
            $data = $this->reportService->getBelumDicashoutReport($filters);

            return $this->success($data, 'Laporan pembayaran departemen belum dicashout berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutReportController::belumDicashout error: ' . $e->getMessage());

            return $this->error('Gagal memuat laporan pembayaran departemen belum dicashout.', 500);
        }
    }

    public function transaksi(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URL)) {
            return $denied;
        }

        $input   = $this->readRequestData();
        $filters = [
            'id_proyek'   => $this->resolveProyekFilter($input),
            'date_from'   => $input['date_from'] ?? '',
            'date_to'     => $input['date_to'] ?? '',
            'id_cluster'  => $input['id_cluster'] ?? null,
            'id_jalan'    => $input['id_jalan'] ?? null,
            'target_type' => $input['target_type'] ?? 'all',
            'id_coa'      => $input['id_coa'] ?? null,
            'id_kavling'  => $input['id_kavling'] ?? null,
            'search'      => $input['search'] ?? '',
        ];

        $page    = isset($input['page']) && (int) $input['page'] > 0 ? (int) $input['page'] : 1;
        $perPage = isset($input['per_page']) && (int) $input['per_page'] > 0 ? (int) $input['per_page'] : 10;
        $actorId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        try {
            $data = $this->reportService->getTransaksiListPaginated(
                $filters,
                $page,
                $perPage,
                $actorId > 0 ? $actorId : null
            );

            return $this->success($data, 'Daftar transaksi laporan cashout berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            log_message('error', 'CashoutReportController::transaksi error: ' . $e->getMessage());

            return $this->error('Gagal memuat daftar transaksi laporan cashout.', 500);
        }
    }

    private function resolveProyekFilter(array $input): ?int
    {
        if (array_key_exists('id_proyek', $input)) {
            $idProyekVal = (int) ($input['id_proyek'] ?? 0);

            return $idProyekVal > 0 ? $idProyekVal : null;
        }

        $active = $this->activeProyekService->resolveAndGet();

        return $active ? (int) $active->id_proyek : null;
    }
}
