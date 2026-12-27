<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Series extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'series';

    protected $fillable = [
        'seo_title', 'seo_description', 'seo_image',
        'title',
        'original_title',
        'slug',
        'synopsis',
        'editorial_content',
        'first_air_year',
        'end_year',
        'status',
        'tmdb_id',
        'imdb_id',
        'poster_path',
        'backdrop_path',
        'trailer_youtube_id',
        'rating_tmdb',
        'imdb_rating',
        'number_of_seasons',
        'number_of_episodes',
        'views_count',
        'is_featured',
        'hot_until',
        'ai_enriched_at',
    ];

    protected $casts = [
        'first_air_year' => 'integer',
        'end_year' => 'integer',
        'tmdb_id' => 'integer',
        'rating_tmdb' => 'decimal:1',
        'imdb_rating' => 'decimal:1',
        'number_of_seasons' => 'integer',
        'number_of_episodes' => 'integer',
        'views_count' => 'integer',
        'is_featured' => 'boolean',
        'hot_until' => 'datetime',
        'telegram_sent_at' => 'datetime',
        'ai_enriched_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Series $series) {
            if (empty($series->slug)) {
                $series->slug = Str::slug($series->title).'-'.($series->first_air_year ?? now()->year);
            }
        });
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'genre_series');
    }

    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'series_person')
            ->withPivot('role', 'character_name')
            ->withTimestamps();
    }

    public function actors(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'series_person')
            ->wherePivot('role', 'actor')
            ->withPivot('character_name')
            ->withTimestamps();
    }

    public function creators(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'series_person')
            ->wherePivot('role', 'creator')
            ->withTimestamps();
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class)->orderBy('season_number');
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)->orderBy('episode_number');
    }

    public function torrents(): HasMany
    {
        return $this->hasMany(Torrent::class);
    }

    public function ratings(): MorphMany
    {
        return $this->morphMany(MediaRating::class, 'media');
    }

    public function scopePublished($query)
    {
        return $query->whereIn('status', ['published', 'returning', 'ended']);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function getPosterUrlAttribute(): string
    {
        return $this->poster_path
            ? asset('storage/'.$this->poster_path)
            : asset('images/no-poster.svg');
    }

    public function getBackdropUrlAttribute(): string
    {
        if ($this->backdrop_path) {
            return asset('storage/'.$this->backdrop_path);
        }

        if ($this->poster_path) {
            return asset('storage/'.$this->poster_path);
        }

        return asset('images/no-backdrop.svg');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
