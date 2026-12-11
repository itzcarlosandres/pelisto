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
        Schema::create('saved_titles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('media_type', 16);
            $table->unsignedBigInteger('media_id');
            $table->timestamps();
            $table->unique(['user_id', 'media_type', 'media_id']);
            $table->index(['user_id', 'created_at']);
        });
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('media_type', 16);
            $table->unsignedBigInteger('media_id');
            $table->text('body');
            $table->string('status', 16)->default('pending');
            $table->timestamps();
            $table->index(['media_type', 'media_id', 'status', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
        Schema::create('content_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->unsignedBigInteger('tmdb_id')->nullable();
            $table->string('title');
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('poster_path')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 16)->default('pending');
            $table->text('admin_reply')->nullable();
            $table->unsignedBigInteger('available_id')->nullable();
            $table->string('active_key', 64)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'active_key']);
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_requests');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('saved_titles');
    }
};
