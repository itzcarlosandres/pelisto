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
        foreach (['movies', 'series'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('seo_title')->nullable();
                $table->text('seo_description')->nullable();
                $table->string('seo_image')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['movies', 'series'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn(['seo_title', 'seo_description', 'seo_image']);
            });
        }
    }
};
