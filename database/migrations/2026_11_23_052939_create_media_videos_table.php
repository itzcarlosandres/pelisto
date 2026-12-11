<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_videos', function (Blueprint $table) {
            $table->id();
            $table->string('media_type');
            $table->unsignedBigInteger('media_id');
            $table->index(['media_type', 'media_id']);

            $table->string('server_name')->default('Embed');
            $table->string('title')->nullable();
            $table->text('embed_url');
            $table->string('language')->default('Latino');
            $table->string('quality')->default('1080p');
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_videos');
    }
};
