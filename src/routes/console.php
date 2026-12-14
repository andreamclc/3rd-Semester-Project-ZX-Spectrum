<?php

use App\Models\Desk;
use App\Models\HeightChange;
use App\Services\DeskClient;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\Booking;
use App\Models\PlaySession;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('desks:sync', function (DeskClient $client) {
    foreach ($client->desks() as $id) {
        $data = $client->desk($id);

        if (! $data) {
            continue;
        }

        // linked desk or next free one
        $desk = Desk::where('linak_id', $id)->first()
            ?? Desk::whereNull('linak_id')->orderBy('id')->first();

        if (! $desk) {
            $this->warn("no desk left for $id");
            continue;
        }

        $desk->linak_id = $id;
        // simulator range
        $desk->min_height = 680;
        $desk->max_height = 1320;
        $desk->current_height = $data['state']['position_mm'];
        $desk->last_seen_at = now();
        $desk->save();

        $this->info("$desk->name -> $id ({$desk->current_height} mm)");
    }
})->purpose('Link our desks to the simulator desks');

Artisan::command('desks:read', function (DeskClient $client) {
    foreach (Desk::whereNotNull('linak_id')->get() as $desk) {
        $data = $client->desk($desk->linak_id);

        // desk is off
        if (! $data) {
            continue;
        }

        $height = $data['state']['position_mm'];
        $stopped = $data['state']['speed_mms'] == 0;

        // log only where it stopped
        if ($stopped && abs($height - $desk->current_height) >= 10) {
            $change = new HeightChange();
            $change->desk_id = $desk->id;
            $change->from_mm = $desk->current_height;
            $change->to_mm = $height;
            $change->reason = $height == $desk->target_height ? 'preset' : 'manual';
            $change->save();

            $desk->current_height = $height;
        }

        // for staff and reports
        $desk->status = $data['state']['status'];
        $desk->activations = $data['usage']['activationsCounter'];
        $desk->sit_stands = $data['usage']['sitStandCounter'];

        $desk->last_seen_at = now();
        $desk->save();
    }
})->purpose('Read the desk heights and usage from the simulator');

Schedule::command('desks:read')->everyFiveSeconds();

Artisan::command('desks:token {deskId}', function (string $deskId) {

    $desk = Desk::query()->FindorFail($deskId);

    $plaintoken = bin2hex(random_bytes(32));//generates a random secret

    $desk->api_token = hash('sha256', $plaintoken);
    $desk->save(); //store the hash into database 

    $this->info("API token created for {$desk->name}:");

    $this->line($plaintoken); //display the token ONCE
})->purpose('Generate an API token for a desk');

Artisan::command('sessions:expire', function () {

    $now = now();

    // Find all sessions that have reached their end time.
    $expiredSessions = PlaySession::query()
        ->where('status', 'active')
        ->whereNull('ended_at')
        ->where('ends_at', '<=', $now)
        ->update([
            'status' => 'ended',
            'ended_at' => $now,
            'end_reason' => 'time_expired',
        ]);

    // Complete bookings that have ended.
    $completedBookings = Booking::query()
        ->where('status', 'active')
        ->where('ends_at', '<=', $now)
        ->update([
            'status' => 'completed',
        ]);

    $this->info(
        "Ended {$expiredSessions} sessions and completed {$completedBookings} bookings."
    );

})->purpose('End expired play sessions');

Schedule::command('sessions:expire')->everyFiveSeconds();