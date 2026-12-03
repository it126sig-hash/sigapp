<?php

namespace App\Controllers\Web\Sales;

use App\Controllers\BaseController;
use App\Services\Sales\CalonKonsumenService;
use CodeIgniter\HTTP\RedirectResponse;

class CalonKonsumenController extends BaseController
{
    protected string $activeMenu = 'calon-konsumen';
    protected CalonKonsumenService $service;

    public function __construct(?CalonKonsumenService $service = null)
    {
        $this->service = $service ?? new CalonKonsumenService();
    }

    public function index(): string|RedirectResponse
    {
        if (! function_exists('user_id')) {
            helper('auth');
        }

        $userId = (int) (user_id() ?? 0);
        if ($userId <= 0 || ! in_groups(['1', '4', '8', '12'])) {
            return redirect()->to(base_url('dashboard'))->with('error', 'Anda tidak memiliki hak akses ke halaman Calon Konsumen.');
        }

        $meta = $this->service->getMeta($userId);

        return view('template', [
            'content' => 'sales/calon_konsumen',
            'data'    => [
                'title'      => 'Calon Konsumen',
                'activeMenu' => $this->activeMenu,
                'proyek'     => $meta['projects'] ?? [],
                'meta'       => $meta,
            ],
        ]);
    }
}
