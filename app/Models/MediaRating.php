<?php

namespace App\Models;

use Database\Factories\MediaRatingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MediaRating extends Model
{
    /** @use HasFactory<MediaRatingFactory> */
    use HasFactory;

    protected $fillable = [
        'media_type',
        'media_id',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function media(): MorphTo
    {
        return $this->morphTo();
    }
}
