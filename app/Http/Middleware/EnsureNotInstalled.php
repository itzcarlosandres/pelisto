<?php

namespace App\Http\Middleware;

use App\Services\Installation\InstallerService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Oculta el instalador cuando el proyecto ya está instalado.
 */
class EnsureNotInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(app(InstallerService::class)->isInstalled(), 404);

        return $next($request);
    }
}
