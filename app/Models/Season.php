<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Season extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'series_id',
        'season_number',
        'name',
        'overview',
        'poster_path',
        'air_date',
        'episode_count',
    ];

    protected $casts = [
        'season_number' => 'integer',
        'episode_count' => 'integer',
        'air_date' => 'date',
    ];

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)->orderBy('episode_number');
    }

    public function torrents(): HasMany
    {
        return $this->hasMany(Torrent::class);
    }

    public function getPosterUrlAttribute(): string
    {
        if ($this->poster_path) {
            return asset('storage/'.$this->poster_path);
        }

        return $this->series?->poster_url ?? asset('images/no-poster.svg');
    }
}
