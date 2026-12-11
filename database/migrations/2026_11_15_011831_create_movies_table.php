<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movies', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('original_title')->nullable();
            $table->string('slug')->unique();
            $table->text('synopsis')->nullable();
            $table->unsignedSmallInteger('release_year')->nullable()->index();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->unsignedInteger('tmdb_id')->nullable()->unique();
            $table->string('imdb_id', 20)->nullable()->index();
            $table->string('poster_path')->nullable();
            $table->string('backdrop_path')->nullable();
            $table->string('trailer_youtube_id', 20)->nullable();
            $table->decimal('rating_tmdb', 3, 1)->nullable();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->boolean('is_featured')->default(false)->index();
            $table->enum('status', ['published', 'draft'])->default('draft')->index();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'is_featured', 'release_year']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movies');
    }
};
