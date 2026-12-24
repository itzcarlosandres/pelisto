<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NetworkSite extends Model
{
    protected $fillable = [
        'name',
        'url',
        'token_hash',
        'token_prefix',
        'filter_type',
        'filter_language',
        'is_active',
        'last_synced_at',
        'last_status',
        'last_error',
        'synced_items_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_synced_at' => 'datetime',
        'synced_items_count' => 'integer',
    ];

    protected $hidden = [
        'token_hash',
    ];

    /**
     * @return array{plain: string, hash: string, prefix: string}
     */
    public static function generateToken(): array
    {
        $plain = 'pm_net_'.Str::random(40);

        return [
            'plain' => $plain,
            'hash' => hash('sha256', $plain),
            'prefix' => substr($plain, 0, 14).'…',
        ];
    }

    public static function findByPlainToken(string $token): ?self
    {
        $trimmed = trim($token);
        if ($trimmed === '') {
            return null;
        }

        return static::query()
            ->where('token_hash', hash('sha256', $trimmed))
            ->first();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function markSynced(int $itemsCount = 0, ?string $error = null): void
    {
        $this->update([
            'last_synced_at' => now(),
            'last_status' => $error === null ? 'ok' : 'error',
            'last_error' => $error,
            'synced_items_count' => $this->synced_items_count + max(0, $itemsCount),
        ]);
    }
}
