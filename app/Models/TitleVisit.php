<?php

namespace App\Models;

use Database\Factories\TitleVisitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TitleVisit extends Model
{
    /** @use HasFactory<TitleVisitFactory> */
    use HasFactory;

    protected $fillable = ['media_type', 'media_id', 'visited_at'];

    protected function casts(): array
    {
        return ['visited_at' => 'datetime'];
    }

    public function media(): MorphTo
    {
        return $this->morphTo();
    }
}
