<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Person extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'profile_path'];

    protected static function booted(): void
    {
        static::creating(function (Person $person) {
            if (empty($person->slug)) {
                $person->slug = Str::slug($person->name);
            }
        });
    }

    public function movies()
    {
        return $this->belongsToMany(Movie::class, 'movie_person')
            ->withPivot('role', 'character_name')
            ->withTimestamps();
    }

    public function series()
    {
        return $this->belongsToMany(Series::class, 'series_person')
            ->withPivot('role', 'character_name')
            ->withTimestamps();
    }
}
