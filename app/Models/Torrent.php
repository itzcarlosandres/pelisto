<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Torrent extends Model
{
    use HasFactory, SoftDeletes;

    protected $touches = ['movie', 'series'];

    protected $fillable = [
        'movie_id', 'series_id', 'season_id', 'episode_id', 'quality', 'codec', 'audio_languages', 'subtitles',
        'file_size', 'file_size_bytes', 'magnet_link', 'torrent_file_path', 'info_hash',
        'seeders_count', 'leechers_count', 'downloads_count', 'is_verified',
    ];

    protected $casts = [
        'audio_languages' => 'array',
        'subtitles' => 'array',
        'file_size_bytes' => 'integer',
        'seeders_count' => 'integer',
        'leechers_count' => 'integer',
        'downloads_count' => 'integer',
        'is_verified' => 'boolean',
    ];

    public function movie()
    {
        return $this->belongsTo(Movie::class);
    }

    public function series()
    {
        return $this->belongsTo(Series::class);
    }

    public function season()
    {
        return $this->belongsTo(Season::class);
    }

    public function episode()
    {
        return $this->belongsTo(Episode::class);
    }

    public function qualityModel()
    {
        return $this->belongsTo(Quality::class, 'quality', 'name');
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function isPubliclyAvailable(): bool
    {
        return static::query()->publiclyAvailable()->whereKey($this->getKey())->exists();
    }

    public function scopePubliclyAvailable(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereHas('movie', fn (Builder $query): Builder => $query->published())
                ->orWhere(function (Builder $query): void {
                    $query->whereNull('movie_id')->whereHas('series', fn (Builder $query): Builder => $query->published())
                        ->where(fn (Builder $query): Builder => $query->whereNull('season_id')->orWhereHas('season', fn (Builder $query): Builder => $query->whereColumn('seasons.series_id', 'torrents.series_id')))
                        ->where(fn (Builder $query): Builder => $query->whereNull('episode_id')->orWhereHas('episode', fn (Builder $query): Builder => $query->whereColumn('episodes.series_id', 'torrents.series_id')->whereColumn('episodes.season_id', 'torrents.season_id')));
                });
        });
    }

    public function getSafeMagnetLinkAttribute(): ?string
    {
        return is_string($this->magnet_link) && preg_match('/^magnet:\?[^\r\n]+$/iD', $this->magnet_link)
            ? $this->magnet_link : null;
    }
}
