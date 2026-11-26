<?php

use App\Models\Desk;
use App\Models\HeightChange;
use App\Services\DeskClient;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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
