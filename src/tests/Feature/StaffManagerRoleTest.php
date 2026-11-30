<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffManagerRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_login_opens_the_bookings_homepage(): void
    {
        $deskOne = Desk::create([
            'name' => 'Desk 1',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);
        $deskTwo = Desk::create([
            'name' => 'Desk 2',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);
        $firstCustomer = User::factory()->create(['name' => 'Alex', 'role' => 'client']);
        $secondCustomer = User::factory()->create(['name' => 'Nicoleta', 'role' => 'client']);

        Booking::create([
            'desk_id' => $deskOne->id,
            'user_id' => $firstCustomer->id,
            'starts_at' => now()->addDay()->setTime(9, 0),
            'ends_at' => now()->addDay()->setTime(10, 0),
            'status' => 'active',
        ]);
        Booking::create([
            'desk_id' => $deskTwo->id,
            'user_id' => $secondCustomer->id,
            'starts_at' => now()->addDay()->setTime(10, 0),
            'ends_at' => now()->addDay()->setTime(11, 0),
            'status' => 'active',
        ]);

        $manager = User::factory()->create(['role' => 'manager']);

        $this->post(route('login'), [
            'email' => $manager->email,
            'password' => 'password',
        ])->assertRedirect(route('my-desk'));

        $this->get(route('my-desk'))
            ->assertOk()
            ->assertSee('Desk 1')
            ->assertSee('Desk 2')
            ->assertSee('Alex')
            ->assertSee('Nicoleta');

        $this->get('/')
            ->assertRedirect(route('my-desk'));
    }

    public function test_manager_cannot_open_memberships_or_update_prices(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'manager']))
            ->get(route('memberships.index'))
            ->assertForbidden();

        $this->post(route('memberships.prices'), [
            'prices' => [
                'one_time' => 1,
                'weekly' => 1,
                'monthly' => 1,
            ],
        ])->assertForbidden();
    }
}
