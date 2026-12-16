<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\CardScan;
use App\Models\Desk;
use App\Models\HeightChange;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_desk_names_must_be_unique(): void
    {
        $this->makeDesk('Desk 1');

        $this->expectException(QueryException::class);

        $this->makeDesk('Desk 1');
    }

    public function test_rfid_uids_are_normalized_and_must_be_unique(): void
    {
        Card::create([
            'uid' => '73 e7-E8:fc',
            'label' => 'First card',
        ]);

        $this->assertDatabaseHas('cards', ['uid' => '73E7E8FC']);

        $this->expectException(QueryException::class);

        Card::create([
            'uid' => '73E7E8FC',
            'label' => 'Duplicate card',
        ]);
    }

    public function test_a_user_cannot_be_assigned_more_than_one_rfid_card(): void
{
    $user = User::factory()->create();

    Card::create([
        'uid' => '73E7E8FC',
        'user_id' => $user->id,
    ]);

    // verify that the first card was actually assigned
    $this->assertDatabaseHas('cards', [
        'uid' => '73E7E8FC',
        'user_id' => $user->id,
    ]);

    $this->expectException(QueryException::class);

    DB::table('cards')->insert([
        'uid' => '93B0E8F6',
        'user_id' => $user->id,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

    public function test_booking_foreign_key_rejects_a_nonexistent_user(): void
    {
        $desk = $this->makeDesk();

        $this->expectException(QueryException::class);

        DB::table('bookings')->insert([
            'desk_id' => $desk->id,
            'user_id' => 999999,
            'starts_at' => now()->addDays(2)->setTime(10, 0),
            'ends_at' => now()->addDays(2)->setTime(12, 0),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_booking_foreign_key_rejects_a_nonexistent_desk(): void
    {
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('bookings')->insert([
            'desk_id' => 999999,
            'user_id' => $user->id,
            'starts_at' => now()->addDays(2)->setTime(10, 0),
            'ends_at' => now()->addDays(2)->setTime(12, 0),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_cleaner_preferences_are_unique_for_each_user_and_desk_pair(): void
    {
        $user = User::factory()->create(['role' => 'cleaning']);
        $desk = $this->makeDesk();

        DB::table('cleaner_desk_preferences')->insert([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'height_mm' => 720,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('cleaner_desk_preferences')->insert([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'height_mm' => 740,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_unknown_rfid_scan_can_be_stored_without_a_card_record(): void
    {
        $desk = $this->makeDesk();

        CardScan::create([
            'card_id' => null,
            'desk_id' => $desk->id,
            'play_session_id' => null,
            'uid' => 'UNKNOWN123',
            'was_recognized' => false,
            'action' => 'unknown_card',
        ]);

        $this->assertDatabaseHas('card_scans', [
            'card_id' => null,
            'desk_id' => $desk->id,
            'uid' => 'UNKNOWN123',
            'was_recognized' => false,
        ]);
    }

    public function test_deleting_a_card_preserves_its_scan_history(): void
    {
        $desk = $this->makeDesk();
        $card = Card::create([
            'uid' => '73E7E8FC',
            'label' => 'Test card',
        ]);

        $scan = CardScan::create([
            'card_id' => $card->id,
            'desk_id' => $desk->id,
            'play_session_id' => null,
            'uid' => $card->uid,
            'was_recognized' => true,
            'action' => 'check_in',
        ]);

        $card->delete();

        $this->assertDatabaseHas('card_scans', [
            'id' => $scan->id,
            'card_id' => null,
            'uid' => '73E7E8FC',
            'was_recognized' => true,
        ]);
    }

    public function test_deleting_a_user_preserves_height_change_history(): void
    {
        $desk = $this->makeDesk();
        $user = User::factory()->create();

        $heightChange = HeightChange::create([
            'desk_id' => $desk->id,
            'user_id' => $user->id,
            'play_session_id' => null,
            'from_mm' => 720,
            'to_mm' => 1100,
            'reason' => 'preset',
        ]);

        $user->delete();

        $this->assertDatabaseHas('height_changes', [
            'id' => $heightChange->id,
            'desk_id' => $desk->id,
            'user_id' => null,
            'from_mm' => 720,
            'to_mm' => 1100,
        ]);
    }

    public function test_deleting_a_desk_cascades_to_its_bookings(): void
    {
        $desk = $this->makeDesk();
        $user = User::factory()->create();
        $booking = $user->bookings()->create([
            'desk_id' => $desk->id,
            'starts_at' => now()->addDays(2)->setTime(10, 0),
            'ends_at' => now()->addDays(2)->setTime(12, 0),
            'status' => 'active',
        ]);

        $desk->delete();

        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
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
}
