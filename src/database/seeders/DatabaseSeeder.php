<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Desk;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
         User::create([
        'name' => 'Admin', 'email' => 'admin@example.com',
        'password' => 'password', 'role' => 'admin',
        'sitting_mm' => 720, 'standing_mm' => 1100,
    ]);

        Desk::create(['name' => 'Desk 1']);
        Desk::create(['name' => 'Desk 2']);
    }
}
