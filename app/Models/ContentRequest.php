<?php

namespace App\Models;

use App\Services\MediaCatalog;
use Database\Factories\ContentRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContentRequest extends Model
{
    /** @use HasFactory<ContentRequestFactory> */
    use HasFactory;

    public const STATUSES = ['pending' => 'Pendiente', 'reviewing' => 'En revisión', 'available' => 'Disponible', 'rejected' => 'Rechazado'];

    protected $fillable = ['type', 'tmdb_id', 'title', 'year', 'poster_path', 'note', 'status', 'admin_reply', 'available_id', 'active_key'];

    protected $attributes = ['status' => 'pending'];

    protected $casts = ['year' => 'integer', 'tmdb_id' => 'integer', 'available_id' => 'integer'];

    protected static function booted(): void
    {
        static::saving(function (ContentRequest $request): void {
            if (! array_key_exists($request->status, self::STATUSES) || ! in_array($request->type, ['movie', 'series'], true)) {
                throw ValidationException::withMessages(['status' => 'El estado o el tipo no son válidos.']);
            }
            if ($request->status === 'available' && (! $request->available_id || ! MediaCatalog::query($request->type)->whereKey($request->available_id)->exists())) {
                throw ValidationException::withMessages(['available_id' => 'Selecciona una ficha pública del mismo tipo.']);
            }
            $request->active_key = in_array($request->status, ['pending', 'reviewing'], true) ? self::identity($request->type, $request->title, $request->year, $request->tmdb_id) : null;
            if ($request->active_key && self::where('user_id', $request->user_id)->where('active_key', $request->active_key)->when($request->exists, fn ($query) => $query->whereKeyNot($request->id))->exists()) {
                throw ValidationException::withMessages(['status' => 'Este usuario ya tiene un pedido activo para ese título.']);
            }
            if ($request->status !== 'available') {
                $request->available_id = null;
            }
        });
    }

    public static function identity(string $type, string $title, ?int $year, ?int $tmdbId): string
    {
        return hash('sha256', $type.'|'.($tmdbId ? 'tmdb:'.$tmdbId : Str::lower(Str::ascii(Str::squish($title))).'|'.$year));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getAvailableUrlAttribute(): ?string
    {
        $media = $this->status === 'available' && $this->available_id ? $this->available : null;

        return MediaCatalog::isPublic($media) ? MediaCatalog::url($media) : null;
    }

    public function available(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'type', 'available_id');
    }
}
