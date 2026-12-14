<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function __construct(
        protected SettingsService $settings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->shouldBypass($request)) {
            return $next($request);
        }

        $site = $this->settings->site();

        if (empty($site['maintenance_enabled'])) {
            return $next($request);
        }

        return response()
            ->view('maintenance', ['site' => $site], 503)
            ->header('Retry-After', '900');
    }

    private function shouldBypass(Request $request): bool
    {
        if ($request->user()?->is_admin) {
            return true;
        }

        return $request->is(
            'admin',
            'admin/*',
            'acceder',
            'salir',
            'up',
            'robots.txt',
            'webhooks/*',
            'livewire/*',
            'storage/*',
        );
    }
}
