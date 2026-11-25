<?php

use App\Models\Desk;
use App\Services\DeskClient;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('desks:sync', function (DeskClient $client) {
    foreach ($client->desks() as $id) {
        $data = $client->desk($id);

        if (! $data) {
            continue;
        }

        // already linked, otherwise the next desk without a simulator id
        $desk = Desk::where('linak_id', $id)->first()
            ?? Desk::whereNull('linak_id')->orderBy('id')->first();

        if (! $desk) {
            $this->warn("no desk left for $id");
            continue;
        }

        $desk->linak_id = $id;
        $desk->current_height = $data['state']['position_mm'];
        $desk->last_seen_at = now();
        $desk->save();

        $this->info("$desk->name -> $id ({$desk->current_height} mm)");
    }
})->purpose('Link our desks to the simulator desks');
