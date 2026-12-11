<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DownloadLink extends Model
{
    use HasFactory;

    protected $table = 'download_links';

    protected $fillable = [
        'media_type',
        'media_id',
        'server',
        'url',
        'quality',
        'file_size',
        'parts_count',
        'password',
        'audio_languages',
        'downloads_count',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'parts_count' => 'integer',
        'downloads_count' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'audio_languages' => 'array',
    ];

    public function media(): MorphTo
    {
        return $this->morphTo();
    }
}
