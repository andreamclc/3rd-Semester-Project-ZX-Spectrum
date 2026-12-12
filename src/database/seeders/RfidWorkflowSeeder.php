<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Card;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Database\Seeder;

class RfidWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Team members
        |--------------------------------------------------------------------------
        */

        $members = [
            [
                'name' => 'Andrea',
                'email' => 'andrea@example.com',
                'role' => 'admin',
                'uid' => '6B 41 20 51',
                'desk' => 1,
                'sitting_mm' => 720,
                'standing_mm' => 1100,
            ],
            [
                'name' => 'Bianka',
                'email' => 'bianka@example.com',
                'role' => 'manager',
                'uid' => '2B 5D 30 51',
                'desk' => 2,
                'sitting_mm' => 700,
                'standing_mm' => 1080,
            ],
            [
                'name' => 'Claudiu',
                'email' => 'claudiu@example.com',
                'role' => 'cleaning',
                'uid' => '9B 1F B1 4C',
                'desk' => 3,
                'sitting_mm' => 740,
                'standing_mm' => 1120,
            ],
            [
                'name' => 'Gosia',
                'email' => 'gosia@example.com',
                'role' => 'client',
                'uid' => '0B BE 8F 50',
                'desk' => 4,
                'sitting_mm' => 680,
                'standing_mm' => 1050,
            ],
            [
                'name' => 'Martina',
                'email' => 'martina@example.com',
                'role' => 'manager',
                'uid' => '7B A7 A1 50',
                'desk' => 5,
                'sitting_mm' => 730,
                'standing_mm' => 1100,
            ],
            [
                'name' => 'Vlad',
                'email' => 'vlad@example.com',
                'role' => 'client',
                'uid' => 'EB 69 1E 51',
                'desk' => 6,
                'sitting_mm' => 760,
                'standing_mm' => 1150,
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | 2. Create or find six desks
        |--------------------------------------------------------------------------
        */

        $desks = [];

        foreach (range(1, 6) as $number) {
            $desks[$number] = Desk::firstOrCreate(
                [
                    'name' => "Desk {$number}",
                    'id' => "{$number}",
                ],
                [
                    'current_height' => 720,
                    'target_height' => 720,
                    'min_height' => 620,
                    'max_height' => 1270,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Create users and RFID cards
        |--------------------------------------------------------------------------
        */

        foreach ($members as $member) {

            $user = User::updateOrCreate(
                [
                    'email' => $member['email'],
                ],
                [
                    'name' => $member['name'],
                    'password' => 'password',
                    'role' => $member['role'],
                    'sitting_mm' => $member['sitting_mm'],
                    'standing_mm' => $member['standing_mm'],
                ]
            );

            Card::updateOrCreate(
                [
                    'uid' => Card::normalizeUid($member['uid']),
                ],
                [
                    'label' => $member['name'] . "'s card",
                    'user_id' => $user->id,
                    'is_active' => true,
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | 4. Create a booking for each user
            |--------------------------------------------------------------------------
            */

            $desk = $desks[$member['desk']];

            // Use today's booking period.
            $bookingDate = now()->startOfDay();

            $startsAt = $bookingDate->copy()->setTime(0, 0);

            $endsAt = $bookingDate->copy()->setTime(23, 59);

            // If today's booking period has ended, use tomorrow.
            if (now()->greaterThanOrEqualTo($endsAt)) {
                $startsAt->addDay();
                $endsAt->addDay();
            }

            Booking::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'desk_id' => $desk->id,
                    'starts_at' => $startsAt,
                ],
                [
                    'ends_at' => $endsAt,
                    'status' => 'active',
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Create spare RFID cards
        |--------------------------------------------------------------------------
        */

        $spareCards = [
            [
                'label' => 'Blank Card',
                'uid' => '73 E7 E8 FC',
            ],
            [
                'label' => 'Spare Chip',
                'uid' => '93 B0 E8 F6',
            ],
        ];

        foreach ($spareCards as $spare) {
            Card::updateOrCreate(
                [
                    'uid' => Card::normalizeUid($spare['uid']),
                ],
                [
                    'label' => $spare['label'],
                    'user_id' => null,
                    'is_active' => true,
                ]
            );
        }

        $this->command?->info(
            'RFID workflow test data created successfully!'
        );

        $this->command?->info(
            '6 users, 6 cards, 6 desks and 6 bookings.'
        );

        $this->command?->info(
            '2 additional unassigned RFID cards created.'
        );

        $this->command?->info(
            'All test accounts use the password: password'
        );
    }
}