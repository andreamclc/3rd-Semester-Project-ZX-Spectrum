<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_home_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Book a LINAK sit-stand desk')
            ->assertSee('Log in')
            ->assertSee('See desks');
    }

    public function test_home_page_calculates_desk_availability(): void
    {
        $deskOne = Desk::create([
            'name' => 'Desk 1',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);

        Desk::create([
            'name' => 'Desk 2',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);

        $user = User::factory()->create();

        Booking::create([
            'desk_id' => $deskOne->id,
            'user_id' => $user->id,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('1 of 2 desks are free')
            ->assertSee('1 desks occupied right now');
    }

    public function test_authenticated_user_is_redirected_to_my_desk(): void
    {
        $user = User::factory()->create(['role' => 'client']);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('my-desk'));
    }

    public function test_empty_database_shows_no_free_desks(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('0 of 0 desks are free');
    }

    public function test_all_desks_are_free_when_there_are_no_bookings(): void
    {
        $this->makeDesk('Desk 1');
        $this->makeDesk('Desk 2');

        $this->get('/')
            ->assertOk()
            ->assertSee('2 of 2 desks are free')
            ->assertSee('0 desks occupied right now')
            ->assertSee('width: 100%', false);
    }

    public function test_no_desks_are_free_when_all_desks_are_booked(): void
    {
        $deskOne = $this->makeDesk('Desk 1');
        $deskTwo = $this->makeDesk('Desk 2');
        $user = User::factory()->create();

        foreach ([$deskOne, $deskTwo] as $desk) {
            $user->bookings()->create([
                'desk_id' => $desk->id,
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addHour(),
                'status' => 'active',
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('0 of 2 desks are free')
            ->assertSee('2 desks occupied right now')
            ->assertSee('width: 0%', false);
    }

    public function test_future_booking_does_not_make_a_desk_occupied_now(): void
    {
        $desk = $this->makeDesk('Future desk');
        $user = User::factory()->create();

        $desk->bookings()->create([
            'user_id' => $user->id,
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
            'status' => 'active',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('1 of 1 desks are free')
            ->assertSee('0 desks occupied right now');
    }

    public function test_finished_booking_does_not_make_a_desk_occupied_now(): void
    {
        $desk = $this->makeDesk('Finished desk');
        $user = User::factory()->create();

        $desk->bookings()->create([
            'user_id' => $user->id,
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'status' => 'active',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('1 of 1 desks are free')
            ->assertSee('0 desks occupied right now');
    }

    public function test_cancelled_booking_does_not_make_a_desk_occupied(): void
    {
        $desk = $this->makeDesk('Cancelled desk');
        $user = User::factory()->create();

        $desk->bookings()->create([
            'user_id' => $user->id,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'cancelled',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('1 of 1 desks are free');
    }

    public function test_multiple_active_bookings_count_a_desk_only_once(): void
    {
        $desk = $this->makeDesk('Desk 1');
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        foreach ([$firstUser, $secondUser] as $user) {
            $desk->bookings()->create([
                'user_id' => $user->id,
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addHour(),
                'status' => 'active',
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('0 of 1 desks are free')
            ->assertSee('1 desks occupied right now');
    }

    public function test_guest_navigation_links_are_visible(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="/desks"', false)
            ->assertSee('href="/login"', false)
            ->assertSee('Memberships')
            ->assertSee('About')
            ->assertSee('FAQs');
    }

    public function test_guest_does_not_see_logged_in_navigation(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('logged-out', false)
            ->assertSee('only-logged-in', false);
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