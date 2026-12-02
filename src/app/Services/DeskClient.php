<?php

namespace App\Services;

use App\Models\Desk;
use Illuminate\Http\Client\ConnectionException;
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

    // null if off or down
    public function moveTo(Desk $desk, int $mm): ?int
    {
        // keep within limits
        $mm = max($desk->min_height, min($mm, $desk->max_height));

        try {
            $response = Http::timeout(3)->put($this->url() . '/' . $desk->linak_id . '/state', [
                'position_mm' => $mm,
            ]);
        } catch (ConnectionException $e) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $target = $response->json('position_mm');

        if (! is_numeric($target)) {
            return null;
        }
        $target = (int) $target;

        $desk->target_height = $target;
        $desk->save();

        return $target;
    }
}
