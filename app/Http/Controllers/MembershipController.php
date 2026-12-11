<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class MembershipController extends Controller
{
    /**
     * Página pública que explica los niveles y beneficios de la membresía.
     */
    public function index(): View
    {
        return view('membership.index', [
            'tiers' => config('membership.tiers', []),
            'benefits' => config('membership.benefits', []),
        ]);
    }
}
