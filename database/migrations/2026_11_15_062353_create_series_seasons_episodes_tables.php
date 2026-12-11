<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('original_title')->nullable();
            $table->string('slug')->unique();
            $table->text('synopsis')->nullable();
            $table->unsignedSmallInteger('first_air_year')->nullable()->index();
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->string('status', 32)->default('published')->index();
            $table->unsignedBigInteger('tmdb_id')->nullable()->index();
            $table->string('imdb_id', 20)->nullable()->index();
            $table->string('poster_path')->nullable();
            $table->string('backdrop_path')->nullable();
            $table->string('trailer_youtube_id', 32)->nullable();
            $table->decimal('rating_tmdb', 3, 1)->nullable();
            $table->decimal('imdb_rating', 3, 1)->nullable();
            $table->unsignedInteger('number_of_seasons')->default(0);
            $table->unsignedInteger('number_of_episodes')->default(0);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->unsignedInteger('season_number');
            $table->string('name')->nullable();
            $table->text('overview')->nullable();
            $table->string('poster_path')->nullable();
            $table->date('air_date')->nullable();
            $table->unsignedInteger('episode_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['series_id', 'season_number']);
        });

        Schema::create('episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->unsignedInteger('episode_number');
            $table->string('name');
            $table->text('overview')->nullable();
            $table->string('still_path')->nullable();
            $table->date('air_date')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->decimal('rating_tmdb', 3, 1)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['season_id', 'episode_number']);
            $table->index(['series_id', 'season_id']);
        });

        Schema::create('genre_series', function (Blueprint $table) {
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->foreignId('genre_id')->constrained('genres')->cascadeOnDelete();
            $table->primary(['series_id', 'genre_id']);
        });

        Schema::create('series_person', function (Blueprint $table) {
            $table->id();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->string('role', 32)->default('actor');
            $table->string('character_name')->nullable();
            $table->timestamps();

            $table->index(['series_id', 'role']);
        });

        Schema::table('torrents', function (Blueprint $table) {
            $table->foreignId('movie_id')->nullable()->change();
            $table->foreignId('series_id')->nullable()->after('movie_id')->constrained('series')->cascadeOnDelete();
            $table->foreignId('season_id')->nullable()->after('series_id')->constrained('seasons')->cascadeOnDelete();
            $table->foreignId('episode_id')->nullable()->after('season_id')->constrained('episodes')->cascadeOnDelete();
            $table->index(['series_id', 'season_id']);
        });
    }

    public function down(): void
    {
        Schema::table('torrents', function (Blueprint $table) {
            $table->dropForeign(['series_id']);
            $table->dropForeign(['season_id']);
            $table->dropForeign(['episode_id']);
            $table->dropColumn(['series_id', 'season_id', 'episode_id']);
            $table->foreignId('movie_id')->nullable(false)->change();
        });

        Schema::dropIfExists('series_person');
        Schema::dropIfExists('genre_series');
        Schema::dropIfExists('episodes');
        Schema::dropIfExists('seasons');
        Schema::dropIfExists('series');
    }
};
