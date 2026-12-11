<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Franchise extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'overview',
        'poster_path',
        'backdrop_path',
        'tmdb_id',
    ];

    protected $casts = [
        'tmdb_id' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Franchise $franchise) {
            if (empty($franchise->slug)) {
                $franchise->slug = Str::slug($franchise->name);
            }
        });
    }

    public function movies(): HasMany
    {
        return $this->hasMany(Movie::class)->orderBy('release_year', 'asc');
    }

    public function getPosterUrlAttribute(): string
    {
        return $this->poster_path
            ? asset('storage/'.$this->poster_path)
            : asset('images/no-poster.svg');
    }

    public function getBackdropUrlAttribute(): string
    {
        return $this->backdrop_path
            ? asset('storage/'.$this->backdrop_path)
            : asset('images/no-backdrop.svg');
    }
}
