<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cleaner_desk_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('desk_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('height_mm');
            $table->timestamps();
            $table->unique(['user_id', 'desk_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaner_desk_preferences');
    }
};
