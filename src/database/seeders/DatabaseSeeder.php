<?php

namespace Database\Seeders;

use App\Models\Card;
use App\Models\Desk;
use App\Models\User;
use App\Models\Booking;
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
            'Andrea'  => ['uid' => '6B 41 20 51', 'role' => 'admin'],
            'Bianka'  => ['uid' => '2B 5D 30 51', 'role' => 'manager'],
            'Claudiu' => ['uid' => '9B 1F B1 4C', 'role' => 'cleaning'],
            'Gosia'   => ['uid' => '0B BE 8F 50', 'role' => 'manager'],
            'Martina' => ['uid' => '7B A7 A1 50', 'role' => 'admin'],
            'Vlad'    => ['uid' => 'EB 69 1E 51', 'role' => 'client'],
        ];

        foreach ($members as $name => $member) {
            $user = User::updateOrCreate(['email' => Str::lower($name) . '@example.com'], [
                'name' => $name,
                'password' => 'password',
                'role' => $member['role'],
                'sitting_mm' => 720,
                'standing_mm' => 1100,
            ]);

            Card::updateOrCreate(['uid' => Card::normalizeUid($member['uid'])], [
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

        //demooooo
        $demoAccounts = [
            [
                'name' => 'Demo Admin',
                'email' => 'admin.demo@example.com',
                'role' => 'admin',
                'sitting_mm' => 720,
                'standing_mm' => 1100,
            ],
            [
                'name' => 'Demo Manager',
                'email' => 'manager.demo@example.com',
                'role' => 'manager',
                'sitting_mm' => 700,
                'standing_mm' => 1080,
            ],
            [
                'name' => 'Demo Cleaning',
                'email' => 'cleaning.demo@example.com',
                'role' => 'cleaning',
                'sitting_mm' => null,
                'standing_mm' => null,
            ],
            [
                'name' => 'Alex',
                'email' => 'alex@example.com',
                'role' => 'client',
                'sitting_mm' => 720,
                'standing_mm' => 1100,
            ],
            [
                'name' => 'Nicoleta',
                'email' => 'niko@example.com',
                'role' => 'client',
                'sitting_mm' => 680,
                'standing_mm' => 1050,
            ],
            [
                'name' => 'Fred',
                'email' => 'freddy@example.com',
                'role' => 'client',
                'sitting_mm' => 550,
                'standing_mm' => 2150, //he has long legssss
            ],
        ];

        $demoUsers = [];

        foreach ($demoAccounts as $account) {
            $demoUsers[$account['email']] = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'role' => $account['role'],
                    'sitting_mm' => $account['sitting_mm'],
                    'standing_mm' => $account['standing_mm'],
                ]
            );
        }


        //some demo booking 
        $demoBookings = [

            // December 1
            [
                'desk' => 1,
                'email' => 'alex@example.com',
                'starts_at' => '2026-12-01 09:00:00',
                'ends_at' => '2026-12-01 11:00:00',
            ],
            [
                'desk' => 1,
                'email' => 'niko@example.com',
                'starts_at' => '2026-12-01 11:00:00',
                'ends_at' => '2026-12-01 13:00:00',
            ],
            [
                'desk' => 2,
                'email' => 'niko@example.com',
                'starts_at' => '2026-12-01 10:00:00',
                'ends_at' => '2026-12-01 12:00:00',
            ],

            // December 2
            [
                'desk' => 3,
                'email' => 'alex@example.com',
                'starts_at' => '2026-12-02 13:00:00',
                'ends_at' => '2026-12-02 15:00:00',
            ],

            // December 3
            [
                'desk' => 1,
                'email' => 'niko@example.com',
                'starts_at' => '2026-12-03 09:00:00',
                'ends_at' => '2026-12-03 10:00:00',
            ],
            [
                'desk' => 1,
                'email' => 'alex@example.com',
                'starts_at' => '2026-12-03 10:00:00',
                'ends_at' => '2026-12-03 12:00:00',
            ],

            // December 4
            [
                'desk' => 4,
                'email' => 'freddy@example.com',
                'starts_at' => '2026-12-04 15:00:00',
                'ends_at' => '2026-12-04 17:00:00',
            ],

            // December 5
            [
                'desk' => 5,
                'email' => 'niko@example.com',
                'starts_at' => '2026-12-05 10:00:00',
                'ends_at' => '2026-12-05 12:00:00',
            ],

            // December 7
            [
                'desk' => 2,
                'email' => 'alex@example.com',
                'starts_at' => '2026-12-07 12:00:00',
                'ends_at' => '2026-12-07 14:00:00',
            ],

            // December 9
            [
                'desk' => 6,
                'email' => 'freddy@example.com',
                'starts_at' => '2026-12-09 09:00:00',
                'ends_at' => '2026-12-09 11:00:00',
            ],

            // December 10
            [
                'desk' => 3,
                'email' => 'niko@example.com',
                'starts_at' => '2026-12-10 16:00:00',
                'ends_at' => '2026-12-10 18:00:00',
            ],

            // December 12
            [
                'desk' => 4,
                'email' => 'alex@example.com',
                'starts_at' => '2026-12-12 10:00:00',
                'ends_at' => '2026-12-12 12:00:00',
            ],
        ];


        
        //create bookings, check that no other bookings are in the database
        foreach ($demoBookings as $bookingData) {

            $desk = Desk::where(
                'name',
                "Desk {$bookingData['desk']}"
            )->firstOrFail();

            $user = $demoUsers[$bookingData['email']];

            $startsAt = $bookingData['starts_at'];
            $endsAt = $bookingData['ends_at'];

            // Create or update the demo booking.
            Booking::updateOrCreate(
                [
                    'desk_id' => $desk->id,
                    'user_id' => $user->id,
                    'starts_at' => $startsAt,
                ],
                [
                    'ends_at' => $endsAt,
                    'status' => 'active',
                ]
            );
        }

        $this->command?->info(
            'Demo accounts and December bookings seeded successfully.'
        );
    }
}
