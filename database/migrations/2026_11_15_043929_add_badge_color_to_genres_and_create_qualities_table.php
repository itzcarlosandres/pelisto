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
        // 1. Add badge_color and description to genres table
        Schema::table('genres', function (Blueprint $table) {
            if (! Schema::hasColumn('genres', 'badge_color')) {
                $table->string('badge_color', 32)->default('purple')->after('slug');
            }
            if (! Schema::hasColumn('genres', 'description')) {
                $table->text('description')->nullable()->after('badge_color');
            }
        });

        // 2. Create qualities table
        if (! Schema::hasTable('qualities')) {
            Schema::create('qualities', function (Blueprint $table) {
                $table->id();
                $table->string('name', 50)->unique();
                $table->string('slug', 60)->unique();
                $table->string('badge_color', 32)->default('info');
                $table->string('resolution', 32)->nullable();
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 3. Make sure torrents.quality is flexible (string instead of strict enum)
        Schema::table('torrents', function (Blueprint $table) {
            $table->string('quality', 64)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('genres', function (Blueprint $table) {
            if (Schema::hasColumn('genres', 'description')) {
                $table->dropColumn('description');
            }
            if (Schema::hasColumn('genres', 'badge_color')) {
                $table->dropColumn('badge_color');
            }
        });

        Schema::dropIfExists('qualities');
    }
};
