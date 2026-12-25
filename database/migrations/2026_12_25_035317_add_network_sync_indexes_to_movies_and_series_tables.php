<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->index(['status', 'updated_at', 'id'], 'movies_network_sync_idx');
        });

        Schema::table('series', function (Blueprint $table) {
            $table->index(['status', 'updated_at', 'id'], 'series_network_sync_idx');
        });
    }

    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropIndex('movies_network_sync_idx');
        });

        Schema::table('series', function (Blueprint $table) {
            $table->dropIndex('series_network_sync_idx');
        });
    }
};
