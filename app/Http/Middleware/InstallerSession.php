<?php

namespace App\Http\Middleware;

use App\Services\Installation\InstallerService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permite que el instalador funcione antes de que exista una base de datos:
 * usa sesión y caché en archivos y una clave temporal si aún no hay APP_KEY.
 */
class InstallerSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('instalar') && ! $request->is('instalar/*')) {
            return $next($request);
        }

        if (app(InstallerService::class)->isInstalled()) {
            return $next($request);
        }

        if (empty(config('app.key'))) {
            config(['app.key' => 'base64:'.base64_encode(str_repeat('i', 32))]);
        }

        if (config('session.driver') === 'database') {
            config(['session.driver' => 'file']);
            if (app()->bound('session')) {
                app('session')->setDefaultDriver('file');
            }
        }

        if (config('cache.default') === 'database') {
            config(['cache.default' => 'file']);
            if (app()->bound('cache')) {
                app('cache')->setDefaultDriver('file');
            }
        }

        return $next($request);
    }
}
