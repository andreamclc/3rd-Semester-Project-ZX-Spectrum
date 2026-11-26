<?php

namespace Tests\Feature;

use App\Models\Desk;
use App\Services\DeskClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeskTest extends TestCase
{
    use RefreshDatabase;

    private function makeDesk(): Desk
    {
        $desk = new Desk();
        $desk->name = 'Desk 1';
        $desk->linak_id = 'cd:fb:1a:53:fb:e6';
        $desk->min_height = 680;
        $desk->max_height = 1320;
        $desk->current_height = 680;
        $desk->target_height = 680;
        $desk->save();

        return $desk;
    }

    public function test_move_stays_within_limits(): void
    {
        Http::fake(['*' => Http::response(['position_mm' => 1320])]);

        $target = app(DeskClient::class)->moveTo($this->makeDesk(), 2000);

        Http::assertSent(fn ($request) => $request['position_mm'] == 1320);
        $this->assertEquals(1320, $target);
    }

    public function test_move_gives_null_when_simulator_is_down(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->assertNull(app(DeskClient::class)->moveTo($this->makeDesk(), 900));
    }

    public function test_read_logs_where_the_desk_stopped(): void
    {
        $desk = $this->makeDesk();
        $desk->target_height = 1000;
        $desk->save();

        Http::fake(['*' => Http::response([
            'state' => ['position_mm' => 1000, 'speed_mms' => 0, 'status' => 'Normal'],
            'usage' => ['activationsCounter' => 5, 'sitStandCounter' => 2],
        ])]);

        $this->artisan('desks:read')->assertSuccessful();

        $this->assertDatabaseHas('height_changes', [
            'desk_id' => $desk->id,
            'from_mm' => 680,
            'to_mm' => 1000,
            'reason' => 'preset',
        ]);
        $this->assertDatabaseHas('desks', [
            'id' => $desk->id,
            'current_height' => 1000,
            'status' => 'Normal',
            'sit_stands' => 2,
        ]);
    }
}
