<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Quality extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'badge_color',
        'resolution',
        'description',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Quality $quality) {
            if (empty($quality->slug)) {
                $quality->slug = Str::slug($quality->name);
            }
            if (empty($quality->badge_color)) {
                $quality->badge_color = 'info';
            }
        });
    }

    public function torrents(): HasMany
    {
        return $this->hasMany(Torrent::class, 'quality', 'name');
    }
}
