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
        Schema::table('movies', function (Blueprint $table): void {
            $table->timestamp('telegram_sent_at')->nullable()->after('status')->index();
        });

        Schema::table('series', function (Blueprint $table): void {
            $table->timestamp('telegram_sent_at')->nullable()->after('status')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table): void {
            $table->dropIndex(['telegram_sent_at']);
            $table->dropColumn('telegram_sent_at');
        });

        Schema::table('series', function (Blueprint $table): void {
            $table->dropIndex(['telegram_sent_at']);
            $table->dropColumn('telegram_sent_at');
        });
    }
};
