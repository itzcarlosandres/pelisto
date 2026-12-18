<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LauncherDeviceCode extends Model
{
    protected $fillable = [
        'device_code',
        'user_code',
        'user_id',
        'device_name',
        'platform',
        'app_version',
        'ip_address',
        'status',
        'plain_token_encrypted',
        'launcher_device_id',
        'expires_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function launcherDevice(): BelongsTo
    {
        return $this->belongsTo(LauncherDevice::class);
    }

    public static function normalizeUserCode(?string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Z0-9]/i', '', (string) $code));
    }

    public function formattedUserCode(): string
    {
        $raw = self::normalizeUserCode($this->user_code);

        return strlen($raw) === 8
            ? substr($raw, 0, 4).'-'.substr($raw, 4, 4)
            : $raw;
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }
}
