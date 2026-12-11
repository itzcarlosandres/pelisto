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
        Schema::table('torrent_import_candidates', function (Blueprint $table) {
            $table->string('source_url', 2048)->nullable()->after('external_id');
            $table->string('poster_url', 2048)->nullable()->after('source_url');
            $table->foreignId('last_seen_run_id')->nullable()->after('poster_url')->constrained('torrent_import_runs')->nullOnDelete();
            $table->index(['source_key', 'last_seen_run_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('torrent_import_candidates', function (Blueprint $table) {
            $table->dropForeign(['last_seen_run_id']);
            $table->dropIndex(['source_key', 'last_seen_run_id']);
            $table->dropColumn(['source_url', 'poster_url', 'last_seen_run_id']);
        });
    }
};
