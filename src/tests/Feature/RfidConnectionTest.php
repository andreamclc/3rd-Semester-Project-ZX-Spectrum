<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Card;
use App\Models\CardScan;
use App\Models\Desk;
use App\Models\HeightChange;
use App\Models\PlaySession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RfidConnectionTest extends TestCase
{
    use RefreshDatabase;

    private const DESK_TOKEN = 'rfid-test-token';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.desks.url' => 'https://desk-simulator.test/api/v2',
            'services.desks.key' => 'test-simulator-key',
        ]);
    }

    public function test_valid_rfid_scan_starts_a_session_and_calls_the_desk_simulator(): void
    {
        $now = now()->startOfDay()->setTime(10, 0);
        $this->travelTo($now);

        $desk = $this->makeDesk();
        $user = User::factory()->create([
            'sitting_mm' => 720,
            'standing_mm' => 1100,
        ]);
        $card = $this->makeCard($user, '73E7E8FC');
        $booking = $this->makeBooking($user, $desk);

        Http::fake([
            '*' => Http::response(['position_mm' => 1100], 200),
        ]);

        $response = $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => '73 e7-e8:fc',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('action', 'check_in')
            ->assertJsonPath('message', 'Session started successfully.');

        $sessionId = $response->json('session_id');

        $this->assertDatabaseHas('play_sessions', [
            'id' => $sessionId,
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'booking_id' => $booking->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('card_scans', [
            'card_id' => $card->id,
            'desk_id' => $desk->id,
            'play_session_id' => $sessionId,
            'uid' => '73E7E8FC',
            'was_recognized' => true,
            'action' => 'check_in',
        ]);

        $this->assertDatabaseHas('desks', [
            'id' => $desk->id,
            'target_height' => 1100,
        ]);
        $this->assertNotNull($card->fresh()->last_used_at);

        Http::assertSent(fn ($request) =>
            $request->method() === 'PUT'
            && str_ends_with($request->url(), '/desks/sim-desk-01/state')
            && (int) $request['position_mm'] === 1100
        );
    }

    public function test_scanning_the_same_users_card_again_checks_out_the_active_session(): void
    {
        $now = now()->startOfDay()->setTime(10, 0);
        $this->travelTo($now);

        $desk = $this->makeDesk();
        $desk->target_height = 720;
        $desk->save();

        $user = User::factory()->create([
            'sitting_mm' => 720,
            'standing_mm' => 1100,
        ]);
        $card = $this->makeCard($user, '73E7E8FC');
        $booking = $this->makeBooking($user, $desk);

        $session = PlaySession::create([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'booking_id' => $booking->id,
            'started_at' => $now->copy()->subMinutes(20),
            'ends_at' => $booking->ends_at,
            'status' => 'active',
        ]);

        Http::fake([
            '*' => Http::response(['position_mm' => 1100], 200),
        ]);

        $response = $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => '73E7E8FC',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('action', 'check_out')
            ->assertJsonPath('session_id', $session->id);

        $this->assertSame('ended', $session->fresh()->status);
        $this->assertNotNull($session->fresh()->ended_at);

        $this->assertDatabaseHas('card_scans', [
            'card_id' => $card->id,
            'play_session_id' => $session->id,
            'action' => 'check_out',
            'was_recognized' => true,
        ]);

        $this->assertDatabaseHas('height_changes', [
            'desk_id' => $desk->id,
            'user_id' => $user->id,
            'play_session_id' => $session->id,
            'from_mm' => 720,
            'to_mm' => 1100,
            'reason' => 'preset',
        ]);
    }

    public function test_unknown_rfid_uid_is_rejected_and_the_scan_is_logged(): void
    {
        $desk = $this->makeDesk();
        Http::fake();

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => 'A1:B2:C3:D4',
        ])->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('code', 'unknown_card');

        $this->assertDatabaseHas('card_scans', [
            'card_id' => null,
            'desk_id' => $desk->id,
            'uid' => 'A1B2C3D4',
            'was_recognized' => false,
            'action' => 'unknown_card',
        ]);

        Http::assertNothingSent();
    }

    public function test_inactive_rfid_card_is_rejected_and_the_scan_is_logged(): void
    {
        $desk = $this->makeDesk();
        $user = User::factory()->create();
        $card = $this->makeCard($user, 'A1B2C3D4', false);
        Http::fake();

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => $card->uid,
        ])->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('code', 'inactive_card');

        $this->assertDatabaseHas('card_scans', [
            'card_id' => $card->id,
            'desk_id' => $desk->id,
            'uid' => $card->uid,
            'was_recognized' => false,
            'action' => 'inactive_card',
        ]);

        Http::assertNothingSent();
    }

    public function test_unassigned_rfid_card_is_rejected_and_the_scan_is_logged(): void
    {
        $desk = $this->makeDesk();
        $card = Card::create([
            'uid' => 'A1B2C3D4',
            'is_active' => true,
        ]);
        Http::fake();

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => $card->uid,
        ])->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('code', 'unassigned_card');

        $this->assertDatabaseHas('card_scans', [
            'card_id' => $card->id,
            'desk_id' => $desk->id,
            'uid' => $card->uid,
            'action' => 'unassigned_card',
        ]);

        Http::assertNothingSent();
    }

    public function test_request_without_a_bearer_token_is_rejected_without_logging_a_scan(): void
    {
        $this->makeDesk();
        Http::fake();

        $this->postJson('/api/rfid/tap', [
            'uid' => '73E7E8FC',
        ])->assertOk()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Missing token');

        $this->assertDatabaseCount('card_scans', 0);
        Http::assertNothingSent();
    }

    public function test_request_with_an_invalid_desk_token_is_rejected_without_logging_a_scan(): void
    {
        $this->makeDesk();
        Http::fake();

        $this->withToken('incorrect-token')->postJson('/api/rfid/tap', [
            'uid' => '73E7E8FC',
        ])->assertOk()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Invalid desk token');

        $this->assertDatabaseCount('card_scans', 0);
        Http::assertNothingSent();
    }

    public function test_malformed_or_too_short_uid_is_rejected_without_logging_a_scan(): void
    {
        $this->makeDesk();
        Http::fake();

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => '1234',
        ])->assertOk()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Invalid RFID UID');

        $this->assertDatabaseCount('card_scans', 0);
        Http::assertNothingSent();
    }

    public function test_valid_card_without_an_active_booking_cannot_start_a_session(): void
    {
        $desk = $this->makeDesk();
        $user = User::factory()->create();
        $card = $this->makeCard($user, '73E7E8FC');
        Http::fake();

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => $card->uid,
        ])->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('message', 'no active booking at this desk');

        $this->assertDatabaseCount('play_sessions', 0);
        $this->assertDatabaseHas('card_scans', [
            'card_id' => $card->id,
            'desk_id' => $desk->id,
            'was_recognized' => true,
            'action' => 'rejected',
            'play_session_id' => null,
        ]);

        Http::assertNothingSent();
    }

    public function test_check_in_is_rejected_when_the_desk_simulator_is_unavailable(): void
    {
        $desk = $this->makeDesk();
        $user = User::factory()->create([
            'sitting_mm' => 720,
            'standing_mm' => 1100,
        ]);
        $card = $this->makeCard($user, '73E7E8FC');
        $this->makeBooking($user, $desk);

        Http::fake([
            '*' => Http::failedConnection(),
        ]);

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => $card->uid,
        ])->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('message', 'The desk is currently unavailable.');

        $this->assertDatabaseCount('play_sessions', 0);
        $this->assertDatabaseHas('card_scans', [
            'card_id' => $card->id,
            'action' => 'rejected',
            'play_session_id' => null,
        ]);
    }

    public function test_check_in_is_rejected_when_the_simulator_returns_an_error_status(): void
    {
        $desk = $this->makeDesk();
        $user = User::factory()->create([
            'sitting_mm' => 720,
            'standing_mm' => 1100,
        ]);
        $card = $this->makeCard($user, '73E7E8FC');
        $this->makeBooking($user, $desk);

        Http::fake([
            '*' => Http::response(['error' => 'simulator unavailable'], 503),
        ]);

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => $card->uid,
        ])->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('message', 'The desk is currently unavailable.');

        $this->assertDatabaseCount('play_sessions', 0);
    }

    public function test_check_in_is_rejected_when_the_desk_is_not_configured_for_the_simulator(): void
    {
        $desk = $this->makeDesk(configured: false);
        $user = User::factory()->create();
        $card = $this->makeCard($user, '73E7E8FC');
        $this->makeBooking($user, $desk);
        Http::fake();

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => $card->uid,
        ])->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('message', 'This desk has not been connected to the simulator.');

        $this->assertDatabaseCount('play_sessions', 0);
        Http::assertNothingSent();
    }

    public function test_card_cannot_check_in_to_a_desk_occupied_by_another_user(): void
    {
        $now = now()->startOfDay()->setTime(10, 0);
        $this->travelTo($now);

        $desk = $this->makeDesk();
        $currentUser = User::factory()->create();
        $otherUser = User::factory()->create();
        $card = $this->makeCard($otherUser, '73E7E8FC');
        $booking = $this->makeBooking($otherUser, $desk);

        PlaySession::create([
            'user_id' => $currentUser->id,
            'desk_id' => $desk->id,
            'booking_id' => $this->makeBooking($currentUser, $desk)->id,
            'started_at' => $now->copy()->subMinutes(10),
            'ends_at' => $booking->ends_at,
            'status' => 'active',
        ]);

        Http::fake();

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/tap', [
            'uid' => $card->uid,
        ])->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('message', 'this desk is already occupied');

        $this->assertDatabaseCount('play_sessions', 1);
        Http::assertNothingSent();
    }

    public function test_pico_toggle_endpoint_changes_height_for_an_active_session(): void
    {
        $now = now()->startOfDay()->setTime(10, 0);
        $this->travelTo($now);

        $desk = $this->makeDesk();
        $desk->target_height = 1100;
        $desk->save();

        $user = User::factory()->create([
            'sitting_mm' => 720,
            'standing_mm' => 1100,
        ]);
        $booking = $this->makeBooking($user, $desk);

        $session = PlaySession::create([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'booking_id' => $booking->id,
            'started_at' => $now->copy()->subMinutes(10),
            'ends_at' => $booking->ends_at,
            'status' => 'active',
        ]);

        Http::fake([
            '*' => Http::response(['position_mm' => 720], 200),
        ]);

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/toggle', [])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('target_height', 720);

        $this->assertDatabaseHas('height_changes', [
            'desk_id' => $desk->id,
            'user_id' => $user->id,
            'play_session_id' => $session->id,
            'from_mm' => 1100,
            'to_mm' => 720,
            'reason' => 'preset',
        ]);

        Http::assertSent(fn ($request) =>
            $request->method() === 'PUT'
            && str_ends_with($request->url(), '/desks/sim-desk-01/state')
            && (int) $request['position_mm'] === 720
        );
    }

    public function test_pico_toggle_endpoint_rejects_a_request_without_an_active_session(): void
    {
        $this->makeDesk();
        Http::fake();

        $this->withToken(self::DESK_TOKEN)->postJson('/api/rfid/toggle', [])
            ->assertOk()
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('message', 'Nobody is checked in');

        Http::assertNothingSent();
    }

    private function makeDesk(bool $configured = true): Desk
    {
        $desk = Desk::create([
            'name' => 'Desk 1',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
            'api_token' => hash('sha256', self::DESK_TOKEN),
        ]);

        if ($configured) {
            // linak_id is assigned directly because it is not mass assignable
            // on the Desk model.
            $desk->linak_id = 'sim-desk-01';
            $desk->save();
        }

        return $desk;
    }

    private function makeCard(User $user, string $uid, bool $active = true): Card
    {
        return Card::create([
            'uid' => $uid,
            'user_id' => $user->id,
            'is_active' => $active,
        ]);
    }

    private function makeBooking(User $user, Desk $desk): Booking
    {
        return Booking::create([
            'desk_id' => $desk->id,
            'user_id' => $user->id,
            'starts_at' => now()->copy()->subHour(),
            'ends_at' => now()->copy()->addHour(),
            'status' => 'active',
        ]);
    }
}
