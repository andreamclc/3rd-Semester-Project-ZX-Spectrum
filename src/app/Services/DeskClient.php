<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DeskClient
{
    private function url(): string
    {
        return config('services.desks.url') . '/' . config('services.desks.key') . '/desks';
    }

    // ids of the desks that are on right now
    public function desks(): array
    {
        return Http::timeout(3)->get($this->url())->throw()->json();
    }

    // everything about one desk, or null if it is turned off
    public function desk(string $id): ?array
    {
        $response = Http::timeout(3)->get($this->url() . '/' . $id);

        if ($response->notFound()) {
            return null;
        }

        return $response->throw()->json();
    }
}
