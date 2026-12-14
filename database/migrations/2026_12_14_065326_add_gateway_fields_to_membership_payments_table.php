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
        Schema::table('membership_payments', function (Blueprint $table) {
            $table->string('gateway', 32)->default('manual')->after('method')->index();
            $table->string('external_id', 120)->nullable()->after('gateway')->index();
            $table->string('gateway_status', 32)->nullable()->after('external_id');
            $table->string('checkout_url', 500)->nullable()->after('gateway_status');
            $table->json('gateway_payload')->nullable()->after('checkout_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('membership_payments', function (Blueprint $table) {
            $table->dropIndex(['gateway']);
            $table->dropIndex(['external_id']);
            $table->dropColumn([
                'gateway',
                'external_id',
                'gateway_status',
                'checkout_url',
                'gateway_payload',
            ]);
        });
    }
};
