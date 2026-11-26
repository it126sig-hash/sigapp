<?php

namespace App\Controllers\Web\Keuangan;

use App\Controllers\BaseController;
use App\Services\Keuangan\CashoutReportService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;

class CashoutReportController extends BaseController
{
    private const MENU_URL = 'keuangan/laporan-cashout';

    private CashoutReportService $reportService;
    private ActiveProyekService $activeProyekService;
    private MenuAccessService $menuAccessService;

    public function __construct(
        ?CashoutReportService $reportService = null,
        ?ActiveProyekService $activeProyekService = null,
        ?MenuAccessService $menuAccessService = null
    ) {
        $this->reportService       = $reportService ?? new CashoutReportService();
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
        $this->menuAccessService   = $menuAccessService ?? new MenuAccessService();
    }

    public function index()
    {
        if (! $this->menuAccessService->canAccessUrl((int) user_id(), self::MENU_URL)) {
            return $this->response
                ->setStatusCode(403)
                ->setBody(view('errors/html/unauthorized'));
        }

        $activeProyek = $this->activeProyekService->resolveAndGet();
        $meta         = $this->reportService->getMetaPayload(
            $activeProyek ? (int) $activeProyek->id_proyek : null
        );

        return view('template', [
            'content' => 'keuangan/laporan_cashout/index',
            'data'    => [
                'title'          => 'Laporan Cashout',
                'active_project' => $activeProyek,
                'meta'           => $meta,
            ],
        ]);
    }
}
