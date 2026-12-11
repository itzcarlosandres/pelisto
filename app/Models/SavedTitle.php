<?php

namespace App\Models;

use Database\Factories\SavedTitleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SavedTitle extends Model
{
    /** @use HasFactory<SavedTitleFactory> */
    use HasFactory;

    protected $fillable = ['media_type', 'media_id'];

    public function media(): MorphTo
    {
        return $this->morphTo();
    }
}
