<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMembershipBenefit
{
    /**
     * Exige que el visitante tenga sesión y un beneficio de membresía activo.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $benefit): Response
    {
        if (! (bool) config('membership.require_membership', true)) {
            return $next($request);
        }

        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        if (! $user->hasMembershipBenefit($benefit)) {
            return redirect()->route('membership.index')
                ->with('status', 'Necesitas una membresía activa para acceder a este contenido.');
        }

        return $next($request);
    }
}
