<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_visits', function (Blueprint $table): void {
            $table->id();
            $table->date('visited_date')->index();
            $table->string('country_code', 2)->nullable()->index();
            $table->string('device_type', 16)->default('desktop')->index();
            $table->string('source', 40)->default('Directo')->index();
            $table->string('path', 255)->nullable();
            $table->string('visitor_hash', 32)->nullable()->index();
            $table->timestamp('created_at')->nullable();

            $table->index(['visited_date', 'country_code']);
            $table->index(['visited_date', 'device_type']);
            $table->index(['visited_date', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
