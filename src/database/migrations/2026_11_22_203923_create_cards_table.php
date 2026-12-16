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
            $table->string('uid', 16)->unique();   // normalized hex, no spaces, uppercase: "73E7E8FC"
            $table->string('label')->nullable();   // "Blank Card", "Chip", ...
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->unique('user_id', 'cards_user_id_unique');
            $table->boolean('is_active')->default(true); // lets you disable a lost card without deleting it
            $table->dateTime('last_used_at')->nullable();
            $table->timestamps();
        });

        // log of every scan  including unknown cards
        Schema::create('card_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('desk_id')->nullable()->constrained()->nullOnDelete();
            $table->string('uid', 16)->index();    // raw scanned uid, kept even if card is unknown/deleted
            $table->boolean('was_recognized')->default(false);
            $table->timestamp('scanned_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_scans');
        Schema::dropIfExists('cards');
    }
};
