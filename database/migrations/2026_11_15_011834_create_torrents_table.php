<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('torrents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->enum('quality', ['720p', '1080p', '2160p 4K', 'WEB-DL', 'BDRip'])->index();
            $table->enum('codec', ['x264', 'x265 HEVC', 'AV1'])->nullable();
            $table->json('audio_languages')->nullable();
            $table->json('subtitles')->nullable();
            $table->string('file_size', 32)->nullable();
            $table->text('magnet_link')->nullable();
            $table->string('torrent_file_path')->nullable();
            $table->char('info_hash', 40)->nullable()->unique();
            $table->unsignedInteger('seeders_count')->default(0);
            $table->unsignedInteger('leechers_count')->default(0);
            $table->unsignedBigInteger('downloads_count')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['movie_id', 'quality']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('torrents');
    }
};
