<?php

namespace App\Controllers\Web\Auth;

use App\Controllers\BaseController;

class LandingController extends BaseController
{
    public function index(): string
    {
        return view('public/landing', [
            'pageTitle' => 'SIGAPP - Sistem Internal Sanggar Indah Group',
        ]);
    }
}
