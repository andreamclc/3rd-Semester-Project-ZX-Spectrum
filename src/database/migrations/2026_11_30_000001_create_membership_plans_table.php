<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('membership_plans')) {
            Schema::create('membership_plans', function (Blueprint $table) {
                $table->id();
                $table->string('slug')->unique();
                $table->string('name');
                $table->unsignedInteger('price');
                $table->string('price_unit');
                $table->timestamps();
            });
        }

        $now = now();
        DB::table('membership_plans')->insertOrIgnore([
            ['slug' => 'one_time', 'name' => 'One time use', 'price' => 15, 'price_unit' => 'per booking', 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'weekly', 'name' => 'Weekly access', 'price' => 59, 'price_unit' => 'per week', 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'monthly', 'name' => 'Monthly access', 'price' => 179, 'price_unit' => 'per month', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        // The table may predate this migration, so preserve existing plan prices.
    }
};
