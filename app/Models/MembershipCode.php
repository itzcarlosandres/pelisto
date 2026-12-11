<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'tier',
        'duration_days',
        'max_uses',
        'uses',
        'expires_at',
        'is_active',
        'note',
        'created_by',
    ];

    protected $casts = [
        'duration_days' => 'integer',
        'max_uses' => 'integer',
        'uses' => 'integer',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Códigos que aún se pueden canjear.
     */
    public function scopeRedeemable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereColumn('uses', '<', 'max_uses')
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()));
    }

    public function isRedeemable(): bool
    {
        return $this->is_active
            && $this->uses < $this->max_uses
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function remainingUses(): int
    {
        return max(0, $this->max_uses - $this->uses);
    }
}
