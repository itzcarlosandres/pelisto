<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('torrent_id')->constrained()->cascadeOnDelete();
            $table->string('user_ip', 45);
            $table->enum('reason', ['dead_link', 'fake', 'bad_audio', 'wrong_movie']);
            $table->text('comment')->nullable();
            $table->enum('status', ['pending', 'resolved'])->default('pending')->index();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
