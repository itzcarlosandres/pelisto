<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('torrent_import_runs', function (Blueprint $table) {
            $table->id();
            $table->string('source_key', 64)->default('origin');
            $table->string('status', 32)->default('running')->index();
            $table->string('cursor_before')->nullable();
            $table->string('cursor_after')->nullable();
            $table->unsignedInteger('discovered_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('withdrawn_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('torrent_import_candidates', function (Blueprint $table) {
            $table->id();
            $table->string('source_key', 64)->default('origin');
            $table->string('external_id', 191);
            $table->string('state', 32)->default('pending')->index();
            $table->string('media_type', 16)->index();
            $table->unsignedBigInteger('tmdb_id')->nullable()->index();
            $table->string('imdb_id', 32)->nullable()->index();
            $table->string('title');
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->unsignedSmallInteger('season_number')->nullable();
            $table->unsignedSmallInteger('episode_number')->nullable();
            $table->string('quality', 64)->nullable();
            $table->string('codec', 64)->nullable();
            $table->json('audio_languages')->nullable();
            $table->json('subtitles')->nullable();
            $table->string('file_size', 32)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->text('magnet_link')->nullable();
            $table->char('info_hash', 40)->nullable()->index();
            $table->string('file_download_url', 2048)->nullable();
            $table->char('file_checksum', 64)->nullable();
            $table->unsignedInteger('seeders_count')->default(0);
            $table->unsignedInteger('leechers_count')->default(0);
            $table->unsignedBigInteger('downloads_count')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->string('source_status', 32)->default('active');
            $table->timestamp('source_updated_at')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('torrent_id')->nullable()->constrained()->nullOnDelete();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(['source_key', 'external_id']);
            $table->index(['state', 'media_type']);
        });

        Schema::table('torrents', function (Blueprint $table) {
            $table->string('editorial_status', 32)->default('published')->after('is_verified')->index();
            $table->string('import_source', 64)->nullable()->after('editorial_status');
            $table->string('external_id', 191)->nullable()->after('import_source');
            $table->char('file_checksum', 64)->nullable()->after('external_id');
            $table->unique(['import_source', 'external_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('torrents', function (Blueprint $table) {
            $table->dropUnique(['import_source', 'external_id']);
            $table->dropColumn(['editorial_status', 'import_source', 'external_id', 'file_checksum']);
        });

        Schema::dropIfExists('torrent_import_candidates');
        Schema::dropIfExists('torrent_import_runs');
    }
};
