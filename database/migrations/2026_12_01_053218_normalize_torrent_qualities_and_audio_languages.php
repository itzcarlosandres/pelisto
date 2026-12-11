<?php

use App\Services\MediaNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Alinea los torrents existentes con el vocabulario canónico del catálogo
     * y crea las calidades que los datos usan pero aún no están registradas.
     */
    public function up(): void
    {
        $normalizer = app(MediaNormalizer::class);

        DB::table('torrents')
            ->select(['id', 'quality', 'audio_languages'])
            ->orderBy('id')
            ->chunkById(200, function ($torrents) use ($normalizer): void {
                foreach ($torrents as $torrent) {
                    $languages = json_decode((string) $torrent->audio_languages, true);

                    DB::table('torrents')->where('id', $torrent->id)->update([
                        'quality' => $normalizer->normalizeQuality((string) $torrent->quality),
                        'audio_languages' => json_encode(
                            $normalizer->normalizeAudioLanguages(is_array($languages) ? $languages : []),
                            JSON_UNESCAPED_UNICODE
                        ),
                    ]);
                }
            });

        foreach (MediaNormalizer::QUALITY_SORT_ORDER as $name => $sortOrder) {
            DB::table('qualities')->where('name', $name)->update(['sort_order' => $sortOrder]);
        }

        $usedQualities = DB::table('torrents')
            ->distinct()
            ->pluck('quality')
            ->filter()
            ->values();

        $now = now();

        foreach ($usedQualities as $name) {
            DB::table('qualities')->insertOrIgnore(
                MediaNormalizer::qualityAttributes((string) $name) + [
                    'name' => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    /**
     * No se revierte: la normalización es idempotente y no destructiva.
     */
    public function down(): void
    {
        //
    }
};
