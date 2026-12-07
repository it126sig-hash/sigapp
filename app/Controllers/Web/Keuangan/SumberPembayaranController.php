<?php

namespace App\Controllers\Web\Keuangan;

use App\Controllers\BaseController;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;

class SumberPembayaranController extends BaseController
{
    private const MENU_URL = 'keuangan/sumber-pembayaran';

    private SumberPembayaranService $sumberService;
    private ActiveProyekService $activeProyekService;
    private MenuAccessService $menuAccessService;

    public function __construct()
    {
        $this->sumberService       = new SumberPembayaranService();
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
        $meta         = $this->sumberService->getMetaPayload(
            $activeProyek ? (int) $activeProyek->id_proyek : null
        );

        return view('template', [
            'content' => 'keuangan/sumber_pembayaran/index',
            'data'    => [
                'title'          => 'Pembayaran Departemen',
                'active_project' => $activeProyek,
                'meta'           => $meta,
            ],
        ]);
    }
}
