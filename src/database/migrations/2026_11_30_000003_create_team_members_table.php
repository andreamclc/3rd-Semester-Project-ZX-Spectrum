<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description');
            $table->string('avatar_class')->default('');
            $table->unsignedInteger('position');
            $table->timestamps();
        });

        $now = now();

        DB::table('team_members')->insert([
            ['name' => 'Andreea', 'description' => 'Frontend, Backend, Report', 'avatar_class' => 'red', 'position' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Bianka', 'description' => 'Frontend, Backend, Report', 'avatar_class' => 'purple', 'position' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Gosia', 'description' => 'Frontend, Backend, Report', 'avatar_class' => 'pink', 'position' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Claudiu', 'description' => 'Docker, Database, Backend, Report', 'avatar_class' => 'green', 'position' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Vlad', 'description' => 'Diagrams, Frontend, Backend, Report', 'avatar_class' => '', 'position' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Martina', 'description' => 'Pico, Backend, Report', 'avatar_class' => 'orange', 'position' => 6, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
    }
};