<?php

namespace Tests\Feature;

use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MyDeskHeightTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_save_preferred_heights_as_millimetres(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('my-desk.heights'), [
                'sitting_cm' => '74.5',
                'standing_cm' => '112',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'sitting_mm' => 745,
            'standing_mm' => 1120,
        ]);
    }

    public function test_preferred_heights_outside_the_desk_range_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('my-desk'))
            ->post(route('my-desk.heights'), [
                'sitting_cm' => '61.9',
                'standing_cm' => '128',
            ])
            ->assertRedirect(route('my-desk'))
            ->assertSessionHasErrors(['sitting_cm', 'standing_cm']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'sitting_mm' => null,
            'standing_mm' => null,
        ]);
    }

    public function test_saved_heights_are_shown_on_the_desk_page(): void
    {
        $user = User::factory()->create([
            'sitting_mm' => 720,
            'standing_mm' => 1100,
        ]);

        $this->actingAs($user)
            ->get(route('my-desk'))
            ->assertOk()
            ->assertSee('value="72.0"', false)
            ->assertSee('value="110.0"', false)
            ->assertSee('Sit · 72.0 cm')
            ->assertSee('Stand · 110.0 cm');
    }

    public function test_user_can_send_a_saved_preset_to_their_active_desk(): void
    {
        $user = User::factory()->create([
            'sitting_mm' => 740,
            'standing_mm' => 1120,
        ]);
        $desk = Desk::create([
            'name' => 'Desk 1',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);
        $booking = $user->bookings()->create([
            'desk_id' => $desk->id,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);
        $user->playSessions()->create([
            'desk_id' => $desk->id,
            'booking_id' => $booking->id,
            'started_at' => now()->subMinutes(10),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('my-desk.move'), ['preset' => 'standing'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Desk target set to your standing height.');

        $this->assertDatabaseHas('desks', [
            'id' => $desk->id,
            'target_height' => 1120,
        ]);
        $this->assertDatabaseHas('height_changes', [
            'desk_id' => $desk->id,
            'user_id' => $user->id,
            'from_mm' => 720,
            'to_mm' => 1120,
            'reason' => 'preset',
        ]);
    }

    public function test_preset_move_sends_position_to_linked_desk_api(): void
    {
        Http::fake([
            '*/desks/cd:fb:1a:53:fb:e6/state' => Http::response(['position_mm' => 1120]),
        ]);

        $user = User::factory()->create([
            'sitting_mm' => 740,
            'standing_mm' => 1120,
        ]);
        $desk = Desk::create([
            'name' => 'Desk 1',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 680,
            'max_height' => 1320,
        ]);
        $desk->linak_id = 'cd:fb:1a:53:fb:e6';
        $desk->save();
        $booking = $user->bookings()->create([
            'desk_id' => $desk->id,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);
        $user->playSessions()->create([
            'desk_id' => $desk->id,
            'booking_id' => $booking->id,
            'started_at' => now()->subMinutes(10),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('my-desk.move'), ['preset' => 'standing'])
            ->assertRedirect();

        Http::assertSent(fn($request) => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/desks/cd:fb:1a:53:fb:e6/state')
            && $request['position_mm'] === 1120);
    }

    public function test_preset_requires_an_active_session(): void
    {
        $user = User::factory()->create(['standing_mm' => 1100]);

        $this->actingAs($user)
            ->from(route('my-desk'))
            ->post(route('my-desk.move'), ['preset' => 'standing'])
            ->assertRedirect(route('my-desk'))
            ->assertSessionHasErrors('preset');
    }

    public function test_preset_rejects_a_height_outside_the_desk_range(): void
    {
        $user = User::factory()->create(['standing_mm' => 1300]);

        $desk = Desk::create([
            'name' => 'Desk 1',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);

        $booking = $user->bookings()->create([
            'desk_id' => $desk->id,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        $user->playSessions()->create([
            'desk_id' => $desk->id,
            'booking_id' => $booking->id,
            'started_at' => now()->subMinutes(10),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->from(route('my-desk'))
            ->post(route('my-desk.move'), ['preset' => 'standing'])
            ->assertRedirect(route('my-desk'))
            ->assertSessionHasErrors('preset');

        $this->assertDatabaseHas('desks', [
            'id' => $desk->id,
            'target_height' => 720,
        ]);
    }
}
