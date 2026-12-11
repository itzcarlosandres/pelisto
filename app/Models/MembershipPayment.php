<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipPayment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'tier',
        'plan_key',
        'amount',
        'currency',
        'duration_days',
        'method',
        'reference',
        'proof_path',
        'note',
        'status',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'duration_days' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function planLabel(): string
    {
        return config('membership.plans.'.$this->plan_key.'.label', ucfirst($this->tier));
    }

    public function methodLabel(): string
    {
        return config('membership.payment_methods.'.$this->method.'.label', ucfirst($this->method));
    }

    public function formattedAmount(): string
    {
        return config('membership.currency_symbol', '$').number_format((float) $this->amount, 2).' '.$this->currency;
    }
}
