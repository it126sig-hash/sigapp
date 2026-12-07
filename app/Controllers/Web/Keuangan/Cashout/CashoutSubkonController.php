<?php

namespace App\Controllers\Web\Keuangan\Cashout;

use App\Controllers\BaseController;
use App\Services\Keuangan\Cashout\CashoutSubkonService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class CashoutSubkonController extends BaseController
{
    private const MENU_URL = 'cashout/subkon';
    private const ALLOWED_GROUPS = [1, 3, 7];

    protected CashoutSubkonService $cashoutSubkonService;
    protected MenuAccessService $menuAccessService;

    public function __construct(
        ?CashoutSubkonService $cashoutSubkonService = null,
        ?MenuAccessService $menuAccessService = null
    ) {
        if ($cashoutSubkonService !== null) {
            $this->cashoutSubkonService = $cashoutSubkonService;
        }
        if ($menuAccessService !== null) {
            $this->menuAccessService = $menuAccessService;
        }
    }

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper('auth');
        $this->cashoutSubkonService ??= new CashoutSubkonService();
        $this->menuAccessService ??= new MenuAccessService();
    }

    public function index()
    {
        if (! $this->canAccessSubkonPage()) {
            return $this->response
                ->setStatusCode(403)
                ->setBody(view('errors/html/unauthorized'));
        }

        return view('template', [
            'content' => 'cashout_subkon/index',
            'data' => $this->cashoutSubkonService->getIndexData(),
        ]);
    }

    private function canAccessSubkonPage(): bool
    {
        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        if ($userId <= 0) {
            return false;
        }

        $groupIds = $this->menuAccessService->getUserGroupIds($userId);
        if (array_intersect($groupIds, self::ALLOWED_GROUPS) !== []) {
            return true;
        }

        return $this->menuAccessService->canAccessUrl($userId, self::MENU_URL);
    }
}
