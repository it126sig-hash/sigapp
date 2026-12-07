<?php

namespace App\Controllers\Web\Pajak;

use App\Controllers\BaseController;
use App\Services\Pajak\PajakService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;

class PajakController extends BaseController
{
    private const MENU_URL          = 'pajak';
    private const LEGACY_MENU_URL   = 'keuangan/pajak';
    private const ALLOWED_GROUP_IDS = [1, 3, 10];

    private PajakService $pajakService;
    private ActiveProyekService $activeProyekService;
    private MenuAccessService $menuAccessService;

    public function __construct(
        ?PajakService $pajakService = null,
        ?ActiveProyekService $activeProyekService = null,
        ?MenuAccessService $menuAccessService = null
    ) {
        $this->pajakService        = $pajakService ?? new PajakService();
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
        $this->menuAccessService   = $menuAccessService ?? new MenuAccessService();
    }

    public function index()
    {
        if (! $this->canAccessPajak()) {
            return $this->response
                ->setStatusCode(403)
                ->setBody(view('errors/html/unauthorized'));
        }

        $activeProyek = $this->activeProyekService->resolveAndGet();
        $meta         = $this->pajakService->getMetaPayload(
            $activeProyek ? (int) $activeProyek->id_proyek : null
        );

        $pphObjects = array_map(
            static fn (array $row): object => (object) $row,
            $meta['tarif_pph'] ?? []
        );
        $ppnObjects = array_map(
            static fn (array $row): object => (object) $row,
            $meta['tarif_ppn'] ?? []
        );

        // Zero-Downtime fallback hingga view kanonik app/Views/pajak/index.php dibuat pada Fase C
        $contentView = is_file(APPPATH . 'Views/pajak/index.php')
            ? 'pajak/index'
            : 'keuangan/pajak/index';

        return view('template', [
            'content' => $contentView,
            'data'    => [
                'title'            => 'Kelola Pajak (PPh 4(2) & PPN)',
                'activeProyek'     => $activeProyek,
                'active_project'   => $activeProyek,
                'proyekList'       => $meta['proyek_list'] ?? [],
                'pph'              => $pphObjects,
                'ppn'              => $ppnObjects,
                'meta'             => $meta,
                'pajakMetaJson'    => json_encode(
                    $meta,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                ),
                'canCreateCashout' => (bool) ($meta['permissions']['can_create_cashout'] ?? false),
            ],
        ]);
    }

    private function canAccessPajak(): bool
    {
        if (! function_exists('user_id') || ! function_exists('in_groups')) {
            helper('auth');
        }

        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        if ($userId <= 0) {
            return false;
        }

        $allowedStrings = array_map('strval', self::ALLOWED_GROUP_IDS);
        if (function_exists('in_groups') && in_groups($allowedStrings)) {
            return true;
        }

        if (
            $this->menuAccessService->canAccessUrl($userId, self::MENU_URL)
            || $this->menuAccessService->canAccessUrl($userId, self::LEGACY_MENU_URL)
        ) {
            return true;
        }

        $groupIds = $this->menuAccessService->getUserGroupIds($userId);

        return array_intersect(self::ALLOWED_GROUP_IDS, $groupIds) !== [];
    }
}
