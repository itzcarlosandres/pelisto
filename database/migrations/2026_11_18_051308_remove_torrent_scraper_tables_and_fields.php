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
        Schema::dropIfExists('torrent_import_candidates');
        Schema::dropIfExists('torrent_import_runs');

        Schema::table('torrents', function (Blueprint $table) {
            $table->dropUnique(['import_source', 'external_id']);
            $table->dropIndex(['editorial_status']);
            $table->dropColumn(['editorial_status', 'import_source', 'external_id', 'file_checksum']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('torrents', function (Blueprint $table) {
            $table->string('editorial_status', 32)->default('published')->index();
            $table->string('import_source', 64)->nullable();
            $table->string('external_id', 191)->nullable();
            $table->char('file_checksum', 64)->nullable();
            $table->unique(['import_source', 'external_id']);
        });
    }
};
