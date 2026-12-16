<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeskAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_desks_page_is_public(): void
    {
        Desk::create([
            'name' => 'Desk 1',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);

        $this->get(route('desks.index'))
            ->assertOk()
            ->assertSee('Desks')
            ->assertSee('Desk 1')
            ->assertSee('62.0')
            ->assertSee('127.0');
    }

    public function test_desks_are_sorted_by_name(): void
    {
        $this->makeDesk('Desk Z');
        $this->makeDesk('Desk A');

        $this->get(route('desks.index'))
            ->assertOk()
            ->assertSeeInOrder(['Desk A', 'Desk Z']);
    }

    public function test_empty_desk_list_has_an_empty_state(): void
    {
        $this->get(route('desks.index'))
            ->assertOk()
            ->assertSee('No desks found in the database.');
    }

    public function test_guest_must_log_in_to_book_an_available_desk(): void
    {
        $this->makeDesk('Desk 1');

        $start = now()->addDay()->setTime(10, 0);
        $end = now()->addDay()->setTime(12, 0);

        $this->get(route('desks.index', [
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'ends_at' => $end->format('Y-m-d\TH:i'),
        ]))
            ->assertOk()
            ->assertSee('Log in to book');
    }

    public function test_authenticated_user_can_book_an_available_desk(): void
    {
        $desk = $this->makeDesk('Desk 1');
        $user = User::factory()->create(['role' => 'client']);

        $start = now()->addDay()->setTime(10, 0);
        $end = now()->addDay()->setTime(12, 0);

        $this->actingAs($user)
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => $start->format('Y-m-d\TH:i'),
                'ends_at' => $end->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('bookings', [
            'desk_id' => $desk->id,
            'user_id' => $user->id,
            'status' => 'active',
        ]);
    }

    public function test_guest_cannot_create_a_booking(): void
    {
        $desk = $this->makeDesk('Desk 1');

        $this->post(route('bookings.store'), [
            'desk_id' => $desk->id,
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDay()->addHour()->format('Y-m-d\TH:i'),
        ])
            ->assertRedirect(route('login'));
    }

    public function test_booking_conflicting_with_another_booking_is_rejected(): void
    {
        $desk = $this->makeDesk('Desk 1');
        $existingUser = User::factory()->create();
        $bookingUser = User::factory()->create(['role' => 'client']);

        Booking::create([
            'desk_id' => $desk->id,
            'user_id' => $existingUser->id,
            'starts_at' => now()->addDay()->setTime(10, 0),
            'ends_at' => now()->addDay()->setTime(12, 0),
            'status' => 'active',
        ]);

        $this->actingAs($bookingUser)
            ->from(route('desks.index'))
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => now()->addDay()->setTime(11, 0)->format('Y-m-d\TH:i'),
                'ends_at' => now()->addDay()->setTime(13, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('desks.index'))
            ->assertSessionHasErrors('booking');
            
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_booking_end_must_be_after_booking_start(): void
    {
        $desk = $this->makeDesk('Desk 1');

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => now()->addDay()->setTime(12, 0)->format('Y-m-d\TH:i'),
                'ends_at' => now()->addDay()->setTime(11, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('ends_at');
    }

    public function test_booking_in_the_past_is_rejected(): void
    {
        $desk = $this->makeDesk('Desk 1');

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => now()->subHour()->format('Y-m-d\TH:i'),
                'ends_at' => now()->addHour()->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('starts_at');
    }

    public function test_booking_cannot_span_two_days(): void
    {
        $desk = $this->makeDesk('Desk 1');

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => now()->addDay()->setTime(22, 0)->format('Y-m-d\TH:i'),
                'ends_at' => now()->addDays(2)->setTime(10, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('booking');
    }

    public function test_booking_before_opening_hours_is_rejected(): void
    {
        $desk = $this->makeDesk('Desk 1');

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i'),
                'ends_at' => now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('booking');
    }

    public function test_booking_is_available_at_a_touching_time_boundary(): void
    {
        $desk = $this->makeDesk('Desk 1');
        $user = User::factory()->create();
        $day = now()->addDay()->startOfDay();

        $bookingStart = $day->copy()->setTime(10, 0);
        $boundary = $day->copy()->setTime(12, 0);
        $end = $day->copy()->setTime(14, 0);

        Booking::create([
            'desk_id' => $desk->id,
            'user_id' => $user->id,
            'starts_at' => $bookingStart,
            'ends_at' => $boundary,
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('desks.index', [
                'starts_at' => $boundary->format('Y-m-d\TH:i'),
                'ends_at' => $end->format('Y-m-d\TH:i'),
            ]))
            ->assertOk()
            ->assertSee('Book this desk');
    }

    public function test_cancelled_booking_does_not_block_desk_availability(): void
    {
        $desk = $this->makeDesk('Desk 1');
        $user = User::factory()->create();
        $day = now()->addDay()->startOfDay();
        $start = $day->copy()->setTime(10, 0);
        $end = $day->copy()->setTime(12, 0);

        Booking::create([
            'desk_id' => $desk->id,
            'user_id' => $user->id,
            'starts_at' => $start,
            'ends_at' => $end,
            'status' => 'cancelled',
        ]);

        $this->actingAs($user)
            ->get(route('desks.index', [
                'starts_at' => $start->format('Y-m-d\TH:i'),
                'ends_at' => $end->format('Y-m-d\TH:i'),
            ]))
            ->assertOk()
            ->assertSee('Book this desk')
            ->assertDontSee('Unavailable');
    }

    public function test_past_period_is_not_shown_as_bookable(): void
    {
        $this->makeDesk('Desk 1');
        $day = now()->subDay()->startOfDay();
        $start = $day->copy()->setTime(10, 0);
        $end = $day->copy()->setTime(12, 0);

        $this->actingAs(User::factory()->create())
            ->get(route('desks.index', [
                'starts_at' => $start->format('Y-m-d\TH:i'),
                'ends_at' => $end->format('Y-m-d\TH:i'),
            ]))
            ->assertOk()
            ->assertSee('Past time period')
            ->assertDontSee('Book this desk');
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