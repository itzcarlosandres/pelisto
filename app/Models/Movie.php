<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Movie extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'seo_title', 'seo_description', 'seo_image',
        'title', 'original_title', 'slug', 'synopsis', 'editorial_content', 'release_year',
        'duration_minutes', 'tmdb_id', 'imdb_id', 'poster_path', 'backdrop_path',
        'trailer_youtube_id', 'rating_tmdb', 'imdb_rating', 'views_count', 'is_featured', 'hot_until', 'status',
        'franchise_id', 'ai_enriched_at',
    ];

    protected $casts = [
        'franchise_id' => 'integer',
        'release_year' => 'integer',
        'duration_minutes' => 'integer',
        'tmdb_id' => 'integer',
        'rating_tmdb' => 'decimal:1',
        'imdb_rating' => 'decimal:1',
        'views_count' => 'integer',
        'is_featured' => 'boolean',
        'hot_until' => 'datetime',
        'telegram_sent_at' => 'datetime',
        'ai_enriched_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Movie $movie) {
            if (empty($movie->slug)) {
                $movie->slug = Str::slug($movie->title).'-'.($movie->release_year ?? now()->year);
            }
        });
    }

    public function genres()
    {
        return $this->belongsToMany(Genre::class, 'genre_movie');
    }

    public function people()
    {
        return $this->belongsToMany(Person::class, 'movie_person')
            ->withPivot('role', 'character_name')
            ->withTimestamps();
    }

    public function actors()
    {
        return $this->belongsToMany(Person::class, 'movie_person')
            ->wherePivot('role', 'actor')
            ->withPivot('character_name')
            ->withTimestamps();
    }

    public function directors()
    {
        return $this->belongsToMany(Person::class, 'movie_person')
            ->wherePivot('role', 'director')
            ->withTimestamps();
    }

    public function torrents()
    {
        return $this->hasMany(Torrent::class);
    }

    public function franchise()
    {
        return $this->belongsTo(Franchise::class);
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

    public function ratings(): MorphMany
    {
        return $this->morphMany(MediaRating::class, 'media');
    }

    public function publishedTorrents()
    {
        return $this->hasMany(Torrent::class)->whereNull('deleted_at');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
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
