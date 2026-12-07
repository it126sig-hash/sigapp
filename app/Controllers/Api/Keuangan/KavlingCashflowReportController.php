<?php

namespace App\Controllers\Api\Keuangan;

use App\Controllers\Api\BaseApiController;
use App\Services\Keuangan\KavlingCashflowReportService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Throwable;

class KavlingCashflowReportController extends BaseApiController
{
    private const MENU_URL = 'laporan/cash-in-out-kavling';

    protected KavlingCashflowReportService $reportService;
    protected ActiveProyekService $activeProyekService;

    public function __construct(
        ?KavlingCashflowReportService $reportService = null,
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
        $this->reportService       ??= new KavlingCashflowReportService();
        $this->activeProyekService ??= new ActiveProyekService();
    }

    public function meta(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URL)) {
            return $denied;
        }

        $idProyekRaw = $this->request->getGet('id_proyek');
        $idProyek    = null;
        if ($idProyekRaw !== null && $idProyekRaw !== '') {
            $parsed   = (int) $idProyekRaw;
            $idProyek = $parsed > 0 ? $parsed : 0;
        }

        try {
            $meta = $this->reportService->getMetaPayload($idProyek);

            return $this->success($meta, 'Metadata laporan Summary Cash-In & Cash-Out Kavling berhasil dimuat.');
        } catch (Throwable $e) {
            log_message('error', 'KavlingCashflowReportController::meta error: ' . $e->getMessage());

            return $this->error('Gagal memuat metadata laporan Summary Cash-In & Cash-Out Kavling.', 500);
        }
    }

    public function summary(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URL)) {
            return $denied;
        }

        $input   = $this->readRequestData();
        $filters = [
            'id_proyek'     => $this->resolveProyekFilter($input),
            'id_cluster'    => $input['id_cluster'] ?? null,
            'id_jalan'      => $input['id_jalan'] ?? null,
            'status_filter' => $input['status_filter'] ?? 'all',
            'date_from'     => $input['date_from'] ?? '',
            'date_to'       => $input['date_to'] ?? '',
            'search'        => $input['search']['value'] ?? ($input['search'] ?? ''),
        ];

        try {
            $summary = $this->reportService->getSummary($filters, $input);

            return $this->success($summary, 'Laporan Summary Cash-In & Cash-Out Kavling berhasil dimuat.');
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        } catch (Throwable $e) {
            log_message('error', 'KavlingCashflowReportController::summary error: ' . $e->getMessage());

            return $this->error('Gagal memuat laporan Summary Cash-In & Cash-Out Kavling.', 500);
        }
    }

    public function detail(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URL)) {
            return $denied;
        }

        $input     = $this->readRequestData();
        $idKavling = (int) ($input['id_kavling'] ?? 0);
        if ($idKavling <= 0) {
            return $this->error('ID Kavling wajib diisi.', 422);
        }

        $filters = [
            'date_from' => $input['date_from'] ?? '',
            'date_to'   => $input['date_to'] ?? '',
        ];

        $actorId = function_exists('user_id') ? (int) (user_id() ?? 0) : null;

        try {
            $detail = $this->reportService->getDetail($idKavling, $filters, $actorId ?: null);

            return $this->success($detail, 'Detail transaksi Cash-In & Cash-Out kavling berhasil dimuat.');
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        } catch (Throwable $e) {
            log_message('error', 'KavlingCashflowReportController::detail error: ' . $e->getMessage());

            return $this->error('Gagal memuat detail transaksi kavling.', 500);
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    private function resolveProyekFilter(array $input): ?int
    {
        if (array_key_exists('id_proyek', $input)) {
            $raw = $input['id_proyek'];
            if ($raw === '' || $raw === null || (int) $raw <= 0) {
                return null;
            }

            return (int) $raw;
        }

        return $this->activeProyekService->getActiveId();
    }
}
