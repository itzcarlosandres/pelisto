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
        Schema::table('movies', function (Blueprint $table) {
            $table->longText('editorial_content')->nullable()->after('synopsis');
            $table->timestamp('ai_enriched_at')->nullable()->after('telegram_sent_at')->index();
        });

        Schema::table('series', function (Blueprint $table) {
            $table->longText('editorial_content')->nullable()->after('synopsis');
            $table->timestamp('ai_enriched_at')->nullable()->after('telegram_sent_at')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropIndex(['ai_enriched_at']);
            $table->dropColumn(['editorial_content', 'ai_enriched_at']);
        });

        Schema::table('series', function (Blueprint $table) {
            $table->dropIndex(['ai_enriched_at']);
            $table->dropColumn(['editorial_content', 'ai_enriched_at']);
        });
    }
};
