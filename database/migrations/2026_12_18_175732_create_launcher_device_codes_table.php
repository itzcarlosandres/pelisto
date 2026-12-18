<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('launcher_device_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('device_code', 80)->unique();
            $table->string('user_code', 16)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('device_name', 120);
            $table->string('platform', 40)->default('windows');
            $table->string('app_version', 32)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->text('plain_token_encrypted')->nullable();
            $table->unsignedBigInteger('launcher_device_id')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('launcher_device_codes');
    }
};
