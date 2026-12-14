<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'avatar_path', 'password', 'is_admin', 'personalized_recommendations', 'membership_tier', 'membership_expires_at', 'free_downloads_used', 'free_downloads_reset_date'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'personalized_recommendations' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'personalized_recommendations' => 'boolean',
            'membership_expires_at' => 'datetime',
            'free_downloads_used' => 'integer',
            'free_downloads_reset_date' => 'date',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin;
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar_path
            ? asset('storage/'.$this->avatar_path)
            : null;
    }

    /**
     * Nivel de membresía vigente (un nivel caducado se trata como gratuito).
     */
    public function membershipTier(): string
    {
        $tiers = config('membership.tiers', []);
        $tier = (string) ($this->membership_tier ?: config('membership.default_tier', 'free'));

        if (! array_key_exists($tier, $tiers) || $tier === config('membership.default_tier', 'free')) {
            return config('membership.default_tier', 'free');
        }

        if ($this->membership_expires_at !== null && $this->membership_expires_at->isPast()) {
            return config('membership.default_tier', 'free');
        }

        return $tier;
    }

    public function isMember(): bool
    {
        return $this->membershipTier() !== config('membership.default_tier', 'free');
    }

    public function hasMembershipBenefit(string $benefit): bool
    {
        if ($this->is_admin) {
            return true;
        }

        $benefits = config('membership.tiers.'.$this->membershipTier().'.benefits', []);

        return in_array($benefit, $benefits, true);
    }

    /**
     * Etiqueta y color del nivel vigente para mostrarlo en la interfaz.
     *
     * @return array{label: string, color: string, tier: string}
     */
    public function membershipBadge(): array
    {
        $tier = $this->membershipTier();
        $config = config('membership.tiers.'.$tier, []);

        return [
            'label' => $config['label'] ?? ucfirst($tier),
            'color' => $config['badge_color'] ?? 'gray',
            'tier' => $tier,
        ];
    }

    public function membershipGrants(): HasMany
    {
        return $this->hasMany(MembershipGrant::class);
    }

    public function membershipPayments(): HasMany
    {
        return $this->hasMany(MembershipPayment::class);
    }

    public function savedTitles(): HasMany
    {
        return $this->hasMany(SavedTitle::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function contentRequests(): HasMany
    {
        return $this->hasMany(ContentRequest::class);
    }

    public function titleVisits(): HasMany
    {
        return $this->hasMany(TitleVisit::class);
    }

    public function mediaRatings(): HasMany
    {
        return $this->hasMany(MediaRating::class);
    }
}
