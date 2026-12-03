<?php

namespace App\Controllers\Web\Keuangan;

use App\Controllers\BaseController;
use App\Services\Keuangan\CoaService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;

class CoaController extends BaseController
{
    private const MENU_URL = 'keuangan/coa';

    private CoaService $coaService;
    private ActiveProyekService $activeProyekService;
    private MenuAccessService $menuAccessService;

    public function __construct()
    {
        $this->coaService          = new CoaService();
        $this->activeProyekService = new ActiveProyekService();
        $this->menuAccessService   = new MenuAccessService();
    }

    public function index()
    {
        if (! $this->menuAccessService->canAccessUrl((int) user_id(), self::MENU_URL)) {
            return $this->response
                ->setStatusCode(403)
                ->setBody(view('errors/html/unauthorized'));
        }

        $activeProyek = $this->activeProyekService->resolveAndGet();
        $meta         = $this->coaService->getMetaPayload(
            $activeProyek ? (int) $activeProyek->id_proyek : null
        );

        return view('template', [
            'content' => 'keuangan/coa/index',
            'data'    => [
                'title'          => 'Master COA',
                'active_project' => $activeProyek,
                'meta'           => $meta,
            ],
        ]);
    }
}
