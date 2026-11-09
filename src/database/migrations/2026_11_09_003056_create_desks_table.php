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
        Schema::create('desks', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('current_height')->default();      //dont know what to put here
            $table->unsignedSmallInteger('target_height')->default();        //same problem
            $table->unsignedSmallInteger('min_height')->default();           //guess what 
            $table->unsignedSmallInteger('max_height')->default();           //still dont know what to put here
            $table->dateTime ('last_seen_at')->nullable();              //last time table has been seen(incredible right?)
            $table->string ('api_token', 64)->nullable() -> unique();   //api token 64 char les go
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('desks');
    }
};
