<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movie_person', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['actor', 'director'])->index();
            $table->string('character_name')->nullable();
            $table->timestamps();

            $table->index(['movie_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movie_person');
    }
};
