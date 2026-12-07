<?php

namespace App\Controllers\Web\Keuangan\Cashout;

use App\Controllers\BaseController;
use App\Services\Keuangan\CashOutService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;

class CashoutController extends BaseController
{
    private const MENU_URL = 'keuangan/cashout';

    private CashOutService $cashoutService;
    private ActiveProyekService $activeProyekService;
    private MenuAccessService $menuAccessService;

    public function __construct(
        ?CashOutService $cashoutService = null,
        ?ActiveProyekService $activeProyekService = null,
        ?MenuAccessService $menuAccessService = null
    ) {
        $this->cashoutService      = $cashoutService ?? new CashOutService();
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
        $meta         = $this->cashoutService->getMetaV2(
            $activeProyek ? (int) $activeProyek->id_proyek : null
        );

        return view('template', [
            'content' => 'keuangan/cashout/index',
            'data'    => [
                'title'          => 'Cashout Keuangan',
                'active_project' => $activeProyek,
                'meta'           => $meta,
            ],
        ]);
    }
}
