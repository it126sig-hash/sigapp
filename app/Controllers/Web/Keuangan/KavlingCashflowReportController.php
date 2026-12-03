<?php

namespace App\Controllers\Web\Keuangan;

use App\Controllers\BaseController;
use App\Services\Keuangan\KavlingCashflowReportService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;

class KavlingCashflowReportController extends BaseController
{
    private const MENU_URL = 'laporan/cash-in-out-kavling';

    private KavlingCashflowReportService $reportService;
    private ActiveProyekService $activeProyekService;
    private MenuAccessService $menuAccessService;

    public function __construct(
        ?KavlingCashflowReportService $reportService = null,
        ?ActiveProyekService $activeProyekService = null,
        ?MenuAccessService $menuAccessService = null
    ) {
        $this->reportService       = $reportService ?? new KavlingCashflowReportService();
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
        $this->menuAccessService   = $menuAccessService ?? new MenuAccessService();
    }

    public function index()
    {
        if (! $this->canAccess()) {
            return $this->response
                ->setStatusCode(403)
                ->setBody(view('errors/html/unauthorized'));
        }

        $activeProyek = $this->activeProyekService->resolveAndGet();
        $meta         = $this->reportService->getMetaPayload(
            $activeProyek ? (int) $activeProyek->id_proyek : null
        );

        return view('template', [
            'content' => 'laporan/cash-in-out-kavling',
            'data'    => [
                'title'        => 'Summary Cash In & Out Kavling',
                'activeProyek' => $activeProyek,
                'meta'         => $meta,
            ],
        ]);
    }

    public function exportExcel(): ResponseInterface
    {
        if (! $this->canAccess()) {
            return $this->response
                ->setStatusCode(403)
                ->setBody(view('errors/html/unauthorized'));
        }

        $filters = [
            'id_proyek'     => $this->request->getGet('id_proyek'),
            'id_cluster'    => $this->request->getGet('id_cluster'),
            'id_jalan'      => $this->request->getGet('id_jalan'),
            'status_filter' => $this->request->getGet('status_filter') ?? 'all',
            'date_from'     => $this->request->getGet('date_from') ?? '',
            'date_to'       => $this->request->getGet('date_to') ?? '',
            'search'        => $this->request->getGet('search') ?? '',
            'order_by'      => $this->request->getGet('order_by') ?? 'default',
            'order_dir'     => $this->request->getGet('order_dir') ?? 'ASC',
        ];

        try {
            $export = $this->reportService->exportExcel($filters);

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $export['filename'] . '"')
                ->setHeader('Cache-Control', 'max-age=0')
                ->setBody($export['content']);
        } catch (InvalidArgumentException $e) {
            return $this->response->setStatusCode(422)->setBody($e->getMessage());
        }
    }

    private function canAccess(): bool
    {
        if (! function_exists('user_id')) {
            helper('auth');
        }

        $userId = (int) (user_id() ?? 0);
        if ($userId <= 0) {
            return false;
        }

        if (in_array(1, $this->menuAccessService->getUserGroupIds($userId), true)) {
            return true;
        }

        return $this->menuAccessService->canAccessUrl($userId, self::MENU_URL);
    }
}
