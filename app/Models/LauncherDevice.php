<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\PersonalAccessToken;

class LauncherDevice extends Model
{
    protected $fillable = [
        'user_id',
        'token_id',
        'device_name',
        'platform',
        'app_version',
        'ip_address',
        'last_used_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public static function maxSlotsFor(User $user): int
    {
        return $user->isMember() ? 5 : 2;
    }

    public function revoke(): void
    {
        if ($this->token_id !== null) {
            PersonalAccessToken::query()->whereKey($this->token_id)->delete();
        }

        $this->forceFill([
            'token_id' => null,
            'revoked_at' => now(),
        ])->save();
    }
}
