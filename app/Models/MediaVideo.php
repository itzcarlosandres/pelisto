<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MediaVideo extends Model
{
    use HasFactory;

    protected $table = 'media_videos';

    protected $fillable = [
        'media_type',
        'media_id',
        'server_name',
        'title',
        'embed_url',
        'language',
        'quality',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function media(): MorphTo
    {
        return $this->morphTo();
    }
}
