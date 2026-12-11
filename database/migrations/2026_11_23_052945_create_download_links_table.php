<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('download_links', function (Blueprint $table) {
            $table->id();
            $table->string('media_type');
            $table->unsignedBigInteger('media_id');
            $table->index(['media_type', 'media_id']);

            $table->string('server')->default('Mega');
            $table->text('url');
            $table->string('quality')->default('1080p');
            $table->string('file_size')->nullable();
            $table->unsignedSmallInteger('parts_count')->default(1);
            $table->string('password')->nullable();
            $table->json('audio_languages')->nullable();
            $table->unsignedBigInteger('downloads_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('download_links');
    }
};
