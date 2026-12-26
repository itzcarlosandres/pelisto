<?php

use App\Http\Middleware\CheckMaintenanceMode;
use App\Http\Middleware\EnsureMembershipBenefit;
use App\Http\Middleware\EnsureNotInstalled;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\InstallerSession;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackSiteVisit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->prepend(InstallerSession::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [CheckMaintenanceMode::class, TrackSiteVisit::class]);
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'membership' => EnsureMembershipBenefit::class,
            'installer' => EnsureNotInstalled::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('account.list'));
        $middleware->validateCsrfTokens(except: [
            'webhooks/nowpayments',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
