<?php

namespace App\Services;

use App\Models\MembershipCode;
use App\Models\MembershipGrant;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Otorga, revoca y canjea membresías, manteniendo el nivel agregado del usuario.
 */
class MembershipService
{
    public function __construct(
        protected RecommendationService $recommendations,
    ) {}

    /**
     * Crea un grant de membresía y recalcula el nivel del usuario.
     */
    public function grant(
        User $user,
        string $tier,
        ?CarbonInterface $endsAt = null,
        string $source = 'admin',
        ?string $reference = null,
        ?string $note = null,
        ?int $createdBy = null,
    ): MembershipGrant {
        $this->assertTier($tier);

        $grant = $user->membershipGrants()->create([
            'tier' => $tier,
            'starts_at' => now(),
            'ends_at' => $endsAt,
            'source' => $source,
            'reference' => $reference,
            'note' => $note,
            'created_by' => $createdBy,
        ]);

        $this->recompute($user);

        return $grant;
    }

    /**
     * Finaliza los grants vigentes del usuario y lo devuelve al nivel gratuito.
     */
    public function revoke(User $user): int
    {
        $ended = $user->membershipGrants()
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->update(['ends_at' => now()]);

        $this->recompute($user);

        return $ended;
    }

    /**
     * Canjea un código de membresía de forma atómica.
     */
    public function redeem(User $user, string $code): MembershipGrant
    {
        $code = strtoupper(trim($code));

        return DB::transaction(function () use ($user, $code): MembershipGrant {
            /** @var MembershipCode|null $membershipCode */
            $membershipCode = MembershipCode::query()->where('code', $code)->lockForUpdate()->first();

            if ($membershipCode === null) {
                throw ValidationException::withMessages(['code' => 'El código no existe.']);
            }

            if (! $membershipCode->is_active) {
                throw ValidationException::withMessages(['code' => 'El código está desactivado.']);
            }

            if ($membershipCode->expires_at !== null && $membershipCode->expires_at->isPast()) {
                throw ValidationException::withMessages(['code' => 'El código ha caducado.']);
            }

            if ($membershipCode->uses >= $membershipCode->max_uses) {
                throw ValidationException::withMessages(['code' => 'El código ya no tiene canjes disponibles.']);
            }

            $endsAt = $membershipCode->duration_days !== null
                ? now()->addDays($membershipCode->duration_days)
                : null;

            $grant = $this->grant($user, $membershipCode->tier, $endsAt, 'code', $membershipCode->code);

            $membershipCode->increment('uses');

            return $grant;
        });
    }

    /**
     * Recalcula el nivel del usuario a partir de sus grants vigentes.
     */
    public function recompute(User $user): void
    {
        $active = $user->membershipGrants()
            ->where('starts_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderByRaw('CASE WHEN ends_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('ends_at')
            ->first();

        $tier = $active?->tier ?? config('membership.default_tier', 'free');
        $expiresAt = $active?->ends_at;

        $changed = $user->membership_tier !== $tier
            || $user->membership_expires_at?->toIso8601String() !== $expiresAt?->toIso8601String();

        $user->forceFill([
            'membership_tier' => $tier,
            'membership_expires_at' => $expiresAt,
        ])->save();

        if ($changed) {
            $this->recommendations->forget($user);
        }
    }

    /**
     * Degrada a gratuito a los usuarios con membresía vencida.
     */
    public function expire(): int
    {
        $expired = User::query()
            ->where('membership_tier', '!=', config('membership.default_tier', 'free'))
            ->whereNotNull('membership_expires_at')
            ->where('membership_expires_at', '<=', now())
            ->get();

        foreach ($expired as $user) {
            $this->recompute($user);
        }

        return $expired->count();
    }

    protected function assertTier(string $tier): void
    {
        if (! array_key_exists($tier, config('membership.tiers', []))) {
            throw ValidationException::withMessages(['tier' => "El nivel de membresía «{$tier}» no existe."]);
        }
    }
}
