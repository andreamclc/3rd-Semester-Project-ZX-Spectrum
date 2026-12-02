<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegularUserHomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_sees_only_their_own_bookings_and_remaining_time(): void
    {
        $this->travelTo(now()->startOfSecond());

        $ownDesk = $this->makeDesk('My Desk');
        $privateDesk = $this->makeDesk('Private Desk');
        $user = User::factory()->create(['role' => 'client']);
        $otherUser = User::factory()->create(['name' => 'Another user', 'role' => 'client']);

        $user->bookings()->create([
            'desk_id' => $ownDesk->id,
            'starts_at' => now()->subMinutes(15),
            'ends_at' => now()->addMinutes(45),
            'status' => 'active',
        ]);
        Booking::create([
            'desk_id' => $privateDesk->id,
            'user_id' => $otherUser->id,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addMinutes(50),
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('my-desk'))
            ->assertOk()
            ->assertSee('Your bookings')
            ->assertSee('My Desk')
            ->assertSee('In progress')
            ->assertSee('Time left:')
            ->assertSee('45m')
            ->assertSee('data-booking-countdown="'.now()->addMinutes(45)->timestamp.'"', false)
            ->assertDontSee('Private Desk')
            ->assertDontSee('Another user')
            ->assertSee('My preferred heights')
            ->assertSee('Sitting height (cm)');
    }

    public function test_regular_user_can_view_memberships_but_cannot_manage_prices(): void
    {
        $user = User::factory()->create(['role' => 'client']);

        $this->actingAs($user)
            ->get(route('memberships.index'))
            ->assertOk()
            ->assertSee('One time use')
            ->assertSee('Weekly access')
            ->assertSee('Monthly access')
            ->assertDontSee('Save prices');

        $this->post(route('memberships.prices'), [
            'prices' => [
                'one_time' => 1,
                'weekly' => 1,
                'monthly' => 1,
            ],
        ])->assertForbidden();
    }

    private function makeDesk(string $name): Desk
    {
        return Desk::create([
            'name' => $name,
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);
    }
}
