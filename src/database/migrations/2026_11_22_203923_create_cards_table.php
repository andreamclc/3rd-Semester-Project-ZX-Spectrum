<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // one physical RFID chip  user_id is nullable so unassigned
        // cards can exist before being given to someone
        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 32)->unique();   // normalized hex, no spaces, uppercase: "73E7E8FC"
            $table->string('label')->nullable();   // "Blank Card", "Chip", ...
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true); // lets you disable a lost card without deleting it
            $table->dateTime('last_used_at')->nullable();
            $table->timestamps();
        });

        // log of every scan  including unknown cards
        Schema::create('card_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('desk_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('play_session_id')->nullable()->constrained()->nullOnDelete(); 
            $table->string('uid', 32)->index();    // raw scanned uid, kept even if card is unknown/deleted
            $table->boolean('was_recognized')->default(false);
            $table->timestamp('scanned_at')->useCurrent();
            $table->string('action', 24)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_scans');
        Schema::dropIfExists('cards');
    }
};
