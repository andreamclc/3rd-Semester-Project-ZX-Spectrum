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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desk_id')->constrained()->cascadeOnDelete(); //desk usen in the bookking cascade allows deletion when a desk is deleted
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); //user in the booking crazy right 
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable(); //decided to make this one nullable cuz maybe the customer wants the desk for a unspecified time customer always right
            $table->enum('status', ['active', 'cancelled', 'completed' ]) -> default('active');
            $table->index(['desk_id', 'status', 'starts_at', 'ends_at'], 'bookings_desk_overlap_idx'); //indexes for the queries that will run the most
            $table->index(['user_id', 'status'], 'bookings_user_status_idx');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
