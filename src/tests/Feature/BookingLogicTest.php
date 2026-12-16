<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingLogicTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_booking_that_contains_an_existing_booking_is_rejected(): void
    {
        $desk = $this->makeDesk();
        $existingUser = User::factory()->create();
        $requestingUser = User::factory()->create();
        [$day, $ten, $eleven, $twelve, $thirteen] = $this->times();

        $this->makeBooking($desk, $existingUser, $eleven, $twelve);

        $this->actingAs($requestingUser)
            ->from(route('desks.index'))
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => $ten->format('Y-m-d\TH:i'),
                'ends_at' => $thirteen->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('desks.index'))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_a_booking_inside_an_existing_booking_is_rejected(): void
    {
        $desk = $this->makeDesk();
        $existingUser = User::factory()->create();
        $requestingUser = User::factory()->create();
        [, $ten, $eleven, $twelve, $thirteen] = $this->times();

        $this->makeBooking($desk, $existingUser, $ten, $thirteen);

        $this->actingAs($requestingUser)
            ->from(route('desks.index'))
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => $eleven->format('Y-m-d\TH:i'),
                'ends_at' => $twelve->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('desks.index'))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_a_booking_can_start_when_an_existing_booking_ends(): void
    {
        $desk = $this->makeDesk();
        $existingUser = User::factory()->create();
        $requestingUser = User::factory()->create();
        [, $ten, , $twelve, $thirteen] = $this->times();

        $this->makeBooking($desk, $existingUser, $ten, $twelve);

        $this->actingAs($requestingUser)
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => $twelve->format('Y-m-d\TH:i'),
                'ends_at' => $thirteen->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_a_cancelled_booking_does_not_prevent_a_new_booking(): void
    {
        $desk = $this->makeDesk();
        $existingUser = User::factory()->create();
        $requestingUser = User::factory()->create();
        [, $ten, $eleven, $twelve] = $this->times();

        $this->makeBooking($desk, $existingUser, $ten, $twelve, 'cancelled');

        $this->actingAs($requestingUser)
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => $eleven->format('Y-m-d\TH:i'),
                'ends_at' => $twelve->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseCount('bookings', 2);
        $this->assertDatabaseHas('bookings', [
            'desk_id' => $desk->id,
            'user_id' => $requestingUser->id,
            'status' => 'active',
        ]);
    }

    public function test_the_same_time_period_can_be_booked_on_a_different_desk(): void
    {
        $firstDesk = $this->makeDesk('Desk 1');
        $secondDesk = $this->makeDesk('Desk 2');
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();
        [, $ten, , $twelve] = $this->times();

        $this->makeBooking($firstDesk, $firstUser, $ten, $twelve);

        $this->actingAs($secondUser)
            ->post(route('bookings.store'), [
                'desk_id' => $secondDesk->id,
                'starts_at' => $ten->format('Y-m-d\TH:i'),
                'ends_at' => $twelve->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_a_booking_for_a_nonexistent_desk_is_rejected(): void
    {
        $user = User::factory()->create();
        [, $ten, , $twelve] = $this->times();

        $this->actingAs($user)
            ->post(route('bookings.store'), [
                'desk_id' => 999999,
                'starts_at' => $ten->format('Y-m-d\TH:i'),
                'ends_at' => $twelve->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('desk_id');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_a_booking_with_identical_start_and_end_times_is_rejected(): void
    {
        $desk = $this->makeDesk();
        $user = User::factory()->create();
        [, $ten] = $this->times();

        $formattedTime = $ten->format('Y-m-d\TH:i');

        $this->actingAs($user)
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'starts_at' => $formattedTime,
                'ends_at' => $formattedTime,
            ])
            ->assertSessionHasErrors('ends_at');

        $this->assertDatabaseCount('bookings', 0);
    }

    private function makeDesk(string $name = 'Desk 1'): Desk
    {
        return Desk::create([
            'name' => $name,
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);
    }

    private function makeBooking(
        Desk $desk,
        User $user,
        $startsAt,
        $endsAt,
        string $status = 'active'
    ): Booking {
        return Booking::create([
            'desk_id' => $desk->id,
            'user_id' => $user->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => $status,
        ]);
    }

    /** @return array{0: \Carbon\Carbon, 1: \Carbon\Carbon, 2: \Carbon\Carbon, 3: \Carbon\Carbon, 4: \Carbon\Carbon} */
    private function times(): array
    {
        $day = now()->addDays(2)->startOfDay();

        return [
            $day,
            $day->copy()->setTime(10, 0),
            $day->copy()->setTime(11, 0),
            $day->copy()->setTime(12, 0),
            $day->copy()->setTime(13, 0),
        ];
    }
}
