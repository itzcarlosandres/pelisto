<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('languages')) {
            Schema::create('languages', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                $table->string('code', 16)->unique();
                $table->string('flag', 16)->default('🌐');
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $now = now();
        DB::table('languages')->upsert([
            ['name' => 'Español latino', 'code' => 'lat', 'flag' => '🇲🇽', 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Castellano', 'code' => 'cas', 'flag' => '🇪🇸', 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Inglés', 'code' => 'eng', 'flag' => '🇺🇸', 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ], ['code']);

        $known = ['latino' => 'lat', 'castellano' => 'cas', 'inglés' => 'eng', 'ingles' => 'eng', 'english' => 'eng'];
        DB::table('torrents')->orderBy('id')->each(function (object $torrent) use ($known, $now): void {
            $audioLanguages = json_decode($torrent->audio_languages ?? '[]', true);
            if (! is_array($audioLanguages)) {
                return;
            }

            $codes = collect($audioLanguages)->filter(fn (mixed $language): bool => is_string($language))->map(function (string $language) use ($known, $now): string {
                $normalized = mb_strtolower(trim($language));
                if (isset($known[$normalized])) {
                    return $known[$normalized];
                }

                $code = substr(preg_replace('/[^a-z0-9]+/', '-', $normalized) ?: 'otro', 0, 16);
                if (! DB::table('languages')->where('code', $code)->exists()) {
                    DB::table('languages')->insert(['name' => $language, 'code' => $code, 'flag' => '🌐', 'sort_order' => 99, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
                }

                return $code;
            })->unique()->values()->all();

            DB::table('torrents')->where('id', $torrent->id)->update(['audio_languages' => json_encode($codes)]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('languages');
    }
};
