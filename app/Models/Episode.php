<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Episode extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'series_id',
        'season_id',
        'episode_number',
        'name',
        'overview',
        'still_path',
        'air_date',
        'duration_minutes',
        'rating_tmdb',
    ];

    protected $casts = [
        'episode_number' => 'integer',
        'duration_minutes' => 'integer',
        'rating_tmdb' => 'decimal:1',
        'air_date' => 'date',
    ];

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function torrents(): HasMany
    {
        return $this->hasMany(Torrent::class);
    }

    public function videos(): MorphMany
    {
        return $this->morphMany(MediaVideo::class, 'media')->orderBy('sort_order')->orderBy('id');
    }

    public function activeVideos(): MorphMany
    {
        return $this->morphMany(MediaVideo::class, 'media')->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function downloadLinks(): MorphMany
    {
        return $this->morphMany(DownloadLink::class, 'media')->orderBy('sort_order')->orderBy('id');
    }

    public function activeDownloadLinks(): MorphMany
    {
        return $this->morphMany(DownloadLink::class, 'media')->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function getStillUrlAttribute(): string
    {
        if ($this->still_path) {
            if (Str::startsWith($this->still_path, ['https://', 'http://'])) {
                return $this->still_path;
            }

            return asset('storage/'.$this->still_path);
        }

        if ($this->series?->backdrop_path) {
            return asset('storage/'.$this->series->backdrop_path);
        }

        if ($this->series?->poster_path) {
            return asset('storage/'.$this->series->poster_path);
        }

        return asset('images/no-backdrop.svg');
    }
}
