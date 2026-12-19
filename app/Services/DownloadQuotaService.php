<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;

class DownloadQuotaService
{
    public const GUEST_LIMIT = 1;

    public const FREE_USER_LIMIT = 5;

    public const COOKIE_NAME = 'pt_guest_downloads';

    public const SESSION_KEY = 'guest_downloads_used';

    public const GUEST_IP_TTL_DAYS = 7;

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
        if (! (bool) config('membership.require_membership', true) || ($user && ($user->is_admin || $user->hasMembershipBenefit('torrent_downloads') || $user->hasMembershipBenefit('direct_downloads')))) {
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
            $this->resetFreeDownloadsIfNewDay($user);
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

        $ipUsed = $this->guestIpUsed($request);
        $used = max(
            (int) $request->session()->get(self::SESSION_KEY, 0),
            (int) $request->cookie(self::COOKIE_NAME, 0),
            $ipUsed,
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
            $user->forceFill([
                'free_downloads_used' => $user->free_downloads_used + 1,
                'free_downloads_reset_date' => now()->toDateString(),
            ])->save();

            return $this->status($request, $user->fresh());
        }

        $newUsed = $status['used'] + 1;
        $request->session()->put(self::SESSION_KEY, $newUsed);
        Cookie::queue(Cookie::make(self::COOKIE_NAME, (string) $newUsed, 60 * 24 * 365));
        $this->storeGuestIpUsed($request, $newUsed);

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
     * Reinicia el contador diario de descargas gratuitas si cambió el día.
     */
    private function resetFreeDownloadsIfNewDay(User $user): void
    {
        $lastReset = $user->free_downloads_reset_date;
        $needsReset = $lastReset !== null
            ? ! $lastReset->isToday()
            : ($user->free_downloads_used > 0 && $user->updated_at !== null && ! $user->updated_at->isToday());

        if (! $needsReset) {
            return;
        }

        $user->forceFill([
            'free_downloads_used' => 0,
            'free_downloads_reset_date' => now()->toDateString(),
        ])->save();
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

    private function guestIpCacheKey(Request $request): ?string
    {
        $ip = $request->ip();

        return is_string($ip) && $ip !== ''
            ? 'guest_download_quota:'.hash('sha256', $ip)
            : null;
    }

    private function guestIpUsed(Request $request): int
    {
        $key = $this->guestIpCacheKey($request);

        return $key ? (int) Cache::get($key, 0) : 0;
    }

    private function storeGuestIpUsed(Request $request, int $used): void
    {
        $key = $this->guestIpCacheKey($request);
        if ($key) {
            Cache::put($key, $used, now()->addDays(self::GUEST_IP_TTL_DAYS));
        }
    }
}
