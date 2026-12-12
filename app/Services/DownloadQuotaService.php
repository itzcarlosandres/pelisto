<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class DownloadQuotaService
{
    public const GUEST_LIMIT = 1;

    public const FREE_USER_LIMIT = 5;

    public const COOKIE_NAME = 'pt_guest_downloads';

    public const SESSION_KEY = 'guest_downloads_used';

    /**
     * Calcula el estado de cuota de descargas para el visitante o usuario actual.
     *
     * @return array{
     *     mode: 'unlimited'|'free_user'|'guest',
     *     allowed: bool,
     *     used: int,
     *     limit: int|null,
     *     remaining: int|null,
     *     requires_login: bool,
     *     requires_membership: bool
     * }
     */
    public function status(Request $request, ?User $user = null): array
    {
        if ($user && ($user->is_admin || $user->hasMembershipBenefit('torrent_downloads') || $user->hasMembershipBenefit('direct_downloads'))) {
            return [
                'mode' => 'unlimited',
                'allowed' => true,
                'used' => 0,
                'limit' => null,
                'remaining' => null,
                'requires_login' => false,
                'requires_membership' => false,
            ];
        }

        if ($user) {
            $used = max(0, (int) $user->free_downloads_used);
            $remaining = max(0, self::FREE_USER_LIMIT - $used);

            return [
                'mode' => 'free_user',
                'allowed' => $remaining > 0,
                'used' => $used,
                'limit' => self::FREE_USER_LIMIT,
                'remaining' => $remaining,
                'requires_login' => false,
                'requires_membership' => $remaining === 0,
            ];
        }

        $used = max(
            (int) $request->session()->get(self::SESSION_KEY, 0),
            (int) $request->cookie(self::COOKIE_NAME, 0),
        );
        $remaining = max(0, self::GUEST_LIMIT - $used);

        return [
            'mode' => 'guest',
            'allowed' => $remaining > 0,
            'used' => $used,
            'limit' => self::GUEST_LIMIT,
            'remaining' => $remaining,
            'requires_login' => $remaining === 0,
            'requires_membership' => false,
        ];
    }

    /**
     * Consume 1 descarga del cupo disponible si está permitido.
     *
     * @return array{
     *     mode: 'unlimited'|'free_user'|'guest',
     *     allowed: bool,
     *     used: int,
     *     limit: int|null,
     *     remaining: int|null,
     *     requires_login: bool,
     *     requires_membership: bool
     * }
     */
    public function consume(Request $request, ?User $user = null): array
    {
        $status = $this->status($request, $user);

        if (! $status['allowed'] || $status['mode'] === 'unlimited') {
            return $status;
        }

        if ($status['mode'] === 'free_user' && $user) {
            $user->increment('free_downloads_used');

            return $this->status($request, $user->fresh());
        }

        $newUsed = $status['used'] + 1;
        $request->session()->put(self::SESSION_KEY, $newUsed);
        Cookie::queue(Cookie::make(self::COOKIE_NAME, (string) $newUsed, 60 * 24 * 365));

        $remaining = max(0, self::GUEST_LIMIT - $newUsed);

        return [
            'mode' => 'guest',
            'allowed' => $remaining > 0,
            'used' => $newUsed,
            'limit' => self::GUEST_LIMIT,
            'remaining' => $remaining,
            'requires_login' => $remaining === 0,
            'requires_membership' => false,
        ];
    }

    /**
     * @param  array{mode: string, requires_login: bool, requires_membership: bool}  $status
     */
    public function blockedMessage(array $status): string
    {
        if (! empty($status['requires_login'])) {
            return 'Ya utilizaste tu descarga de prueba. Inicia sesión o regístrate gratis para desbloquear 5 descargas adicionales.';
        }

        return 'Has alcanzado el límite de '.self::FREE_USER_LIMIT.' descargas de tu plan gratuito. Actualiza a una membresía para seguir descargando sin límites.';
    }
}
