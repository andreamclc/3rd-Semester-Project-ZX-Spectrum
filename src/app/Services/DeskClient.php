<?php

namespace App\Services;

use App\Models\Desk;
use Illuminate\Support\Facades\Http;

class DeskClient
{
    private function url(): string
    {
        return config('services.desks.url') . '/' . config('services.desks.key') . '/desks';
    }

    // desks that are on
    public function desks(): array
    {
        return Http::timeout(3)->get($this->url())->throw()->json();
    }

    // one desk, null if off
    public function desk(string $id): ?array
    {
        $response = Http::timeout(3)->get($this->url() . '/' . $id);

        if ($response->notFound()) {
            return null;
        }

        return $response->throw()->json();
    }

    // null if the desk is off
    public function moveTo(Desk $desk, int $mm): ?int
    {
        // keep within limits
        $mm = max($desk->min_height, min($mm, $desk->max_height));

        $response = Http::timeout(3)->put($this->url() . '/' . $desk->linak_id . '/state', [
            'position_mm' => $mm,
        ]);

        if ($response->notFound()) {
            return null;
        }

        $target = $response->throw()->json('position_mm');

        $desk->target_height = $target;
        $desk->save();

        return $target;
    }
}
