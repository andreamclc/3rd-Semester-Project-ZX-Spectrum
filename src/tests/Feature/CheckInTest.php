<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\CleanerDeskPreference;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    private Desk $desk;

    protected function setUp(): void
    {
        parent::setUp();

        // sqlite doesn't have this one
        DB::connection()->getPdo()->sqliteCreateFunction('UNIX_TIMESTAMP', fn ($time) => strtotime($time));

        Http::fake(['*' => fn ($request) => Http::response(['position_mm' => $request['position_mm']])]);

        $this->desk = $this->makeDesk('Desk 1', 'cd:fb:1a:53:fb:e6');
    }

    private function makeDesk(string $name, string $linakId): Desk
    {
        $desk = new Desk();
        $desk->name = $name;
        $desk->linak_id = $linakId;
        $desk->min_height = 680;
        $desk->max_height = 1320;
        $desk->current_height = 1320;
        $desk->target_height = 1320;
        $desk->save();

        return $desk;
    }

    private function makeUser(string $role = 'client', ?int $sitting = 740, ?int $standing = 1120): User
    {
        $user = User::factory()->create(['role' => $role, 'sitting_mm' => $sitting, 'standing_mm' => $standing]);
        Card::create(['uid' => 'EB691E51', 'user_id' => $user->id, 'is_active' => true]);

        return $user;
    }

    private function book(User $user, string $status = 'active'): void
    {
        $user->bookings()->create([
            'desk_id' => $this->desk->id,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHour(),
            'status' => $status,
        ]);
    }

    public function test_unknown_card_is_rejected_and_saved(): void
    {
        $this->get('/verify-access/AABBCCDD')->assertJson(['access' => false]);

        $this->assertDatabaseHas('card_scans', ['uid' => 'AABBCCDD', 'was_recognized' => false]);
    }

    public function test_disabled_card_is_rejected(): void
    {
        $user = $this->makeUser();
        $this->book($user);
        Card::query()->update(['is_active' => false]);

        $this->get('/verify-access/EB691E51')->assertJson(['access' => false]);
    }

    public function test_client_needs_an_active_booking(): void
    {
        $user = $this->makeUser();
        $this->get('/verify-access/EB691E51')->assertJson(['access' => false]);

        $this->book($user, 'cancelled');
        $this->get('/verify-access/EB691E51')->assertJson(['access' => false]);

        $user->bookings()->update(['status' => 'active']);
        $this->get('/verify-access/EB691E51')->assertJson(['access' => true, 'user_id' => $user->id, 'role' => 'client']);
    }

    public function test_check_in_starts_a_session_and_check_out_ends_it(): void
    {
        $user = $this->makeUser();
        $this->book($user);

        $this->get("/check-in/{$this->desk->id}/{$user->id}")->assertJson(['success' => true]);
        $this->assertDatabaseHas('play_sessions', ['user_id' => $user->id, 'desk_id' => $this->desk->id, 'status' => 'active']);
        $this->assertEquals(740, $this->desk->fresh()->target_height);

        $this->get("/check-out/{$this->desk->id}/{$user->id}")->assertJson(['success' => true]);
        $this->assertDatabaseHas('play_sessions', ['user_id' => $user->id, 'status' => 'ended']);
        $this->assertEquals(1320, $this->desk->fresh()->target_height);
    }

    public function test_client_cannot_check_in_at_another_desk(): void
    {
        $user = $this->makeUser();
        $this->book($user);
        $other = $this->makeDesk('Desk 2', 'ee:62:5b:b8:73:1d');

        $this->get("/check-in/{$other->id}/{$user->id}")->assertJson(['success' => false]);

        $this->assertDatabaseCount('play_sessions', 0);
    }

    public function test_button_switches_between_sitting_and_standing(): void
    {
        $user = $this->makeUser();
        $this->desk->update(['current_height' => 740]);
        $this->get("/change-height/{$this->desk->id}/{$user->id}")->assertJson(['success' => true]);
        $this->assertEquals(1120, $this->desk->fresh()->target_height);

        $this->desk->update(['current_height' => 1120]);
        $this->get("/change-height/{$this->desk->id}/{$user->id}")->assertJson(['success' => true]);
        $this->assertEquals(740, $this->desk->fresh()->target_height);
    }

    public function test_user_without_saved_heights_gets_the_default(): void
    {
        $user = $this->makeUser('manager', null, null);

        $this->get('/verify-access/EB691E51')->assertJson(['access' => true]);
        $this->get("/check-in/{$this->desk->id}/{$user->id}")->assertJson(['success' => true]);

        $this->assertEquals(720, $this->desk->fresh()->target_height);
    }

    public function test_cleaner_moves_every_desk_to_the_saved_height(): void
    {
        $user = $this->makeUser('cleaning');
        $other = $this->makeDesk('Desk 2', 'ee:62:5b:b8:73:1d');
        CleanerDeskPreference::create(['user_id' => $user->id, 'desk_id' => $other->id, 'height_mm' => 1200]);

        $this->get("/check-in/{$this->desk->id}/{$user->id}")->assertJson(['success' => true]);

        $this->assertEquals(740, $this->desk->fresh()->target_height);
        $this->assertEquals(1200, $other->fresh()->target_height);
    }
}
