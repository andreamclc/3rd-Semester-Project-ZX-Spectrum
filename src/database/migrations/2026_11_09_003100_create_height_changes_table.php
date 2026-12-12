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
        Schema::create('height_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desk_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();//null on delete allows the row to exist even if the user id is deleted respect php
            $table->foreignId('play_session_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('from_mm');
            $table->unsignedInteger('to_mm');
            $table->enum('reason', ['preset', 'manual', 'time_expired'])->default('manual');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('height_changes');
    }
};
