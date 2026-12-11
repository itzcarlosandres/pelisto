<?php

namespace App\Models;

use App\Services\MembershipService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipGrant extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'tier',
        'starts_at',
        'ends_at',
        'source',
        'reference',
        'note',
        'created_by',
        'celebrated_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'celebrated_at' => 'datetime',
    ];

    /**
     * Mantiene el nivel del usuario sincronizado ante cualquier alta, edición o borrado.
     */
    protected static function booted(): void
    {
        $recompute = function (MembershipGrant $grant): void {
            if ($grant->user !== null) {
                app(MembershipService::class)->recompute($grant->user);
            }
        };

        static::saved($recompute);
        static::deleted($recompute);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Grants vigentes en este momento.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('starts_at', '<=', now())
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('ends_at')
                ->orWhere('ends_at', '>', now()));
    }

    public function isActive(): bool
    {
        return $this->starts_at->isPast() && ($this->ends_at === null || $this->ends_at->isFuture());
    }
}
