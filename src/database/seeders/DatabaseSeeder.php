<?php

namespace Database\Seeders;

use App\Models\Card;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // every account uses the password "password"
        User::updateOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Admin',
            'password' => 'password',
            'role' => 'admin',
            'sitting_mm' => 720,
            'standing_mm' => 1100,
        ]);

        // name => card uid 
        $members = [
            'Andrea'  => '6B 41 20 51',
            'Bianka'  => '2B 5D 30 51',
            'Claudiu' => '9B 1F B1 4C',
            'Gosia'   => '0B BE 8F 50',
            'Martina' => '7B A7 A1 50',
            'Vlad'    => 'EB 69 1E 51',
        ];

        foreach ($members as $name => $uid) {
            $user = User::updateOrCreate(['email' => Str::lower($name) . '@example.com'], [
                'name' => $name,
                'password' => 'password',
                'role' => 'admin',
                'sitting_mm' => 720,
                'standing_mm' => 1100,
            ]);

            Card::updateOrCreate(['uid' => Card::normalizeUid($uid)], [
                'label' => "{$name}'s card",
                'user_id' => $user->id,
                'is_active' => true,
            ]);
        }

        // spare cards that aren't assigned to anyone yet.
        $spares = [
            'Blank Card' => '73 E7 E8 FC',
            'Chip'       => '93 B0 E8 F6',
        ];

        foreach ($spares as $label => $uid) {
            Card::updateOrCreate(['uid' => Card::normalizeUid($uid)], [
                'label' => $label,
                'user_id' => null,
                'is_active' => true,
            ]);
        }

        // The dashboard mock-up shows 6 desks.
        foreach (range(1, 6) as $n) {
            Desk::firstOrCreate(['name' => "Desk {$n}"], [
                'current_height' => 720,
                'target_height' => 720,
                'min_height' => 620,
                'max_height' => 1270,
                'api_token' => Str::random(64), // plain for now
            ]);
        }
    }
}
