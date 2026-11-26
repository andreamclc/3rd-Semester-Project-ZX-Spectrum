<?php

namespace App\Http\Controllers;

use App\Models\PlaySession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MyDeskController extends Controller
{
    public function show(Request $request): View
    {
        $session = $this->activeSession($request);

        return view('my-desk', compact('session'));
    }

    public function updateHeights(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sitting_cm' => ['required', 'numeric', 'decimal:0,1', 'min:62', 'max:127'],
            'standing_cm' => ['required', 'numeric', 'decimal:0,1', 'min:62', 'max:127'],
        ]);

        $request->user()->update([
            'sitting_mm' => (int) round((float) $validated['sitting_cm'] * 10),
            'standing_mm' => (int) round((float) $validated['standing_cm'] * 10),
        ]);

        return back()->with('status', 'Your sitting and standing heights have been saved.');
    }

    public function moveToPreset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'preset' => ['required', 'in:sitting,standing'],
        ]);

        $session = $this->activeSession($request);
        if ($session === null) {
            return back()->withErrors([
                'preset' => 'You need an active desk session to use a height preset.',
            ]);
        }

        $user = $request->user();
        $height = $validated['preset'] === 'sitting' ? $user->sitting_mm : $user->standing_mm;

        if ($height === null) {
            return back()->withErrors([
                'preset' => 'Save your sitting and standing heights before using a preset.',
            ]);
        }

        $desk = $session->desk;
        if ($height < $desk->min_height || $height > $desk->max_height) {
            return back()->withErrors([
                'preset' => 'That saved height is outside this desk’s range.',
            ]);
        }

        DB::transaction(function () use ($desk, $height, $session, $user): void {
            $desk->update(['target_height' => $height]);
            $session->heightChanges()->create([
                'desk_id' => $desk->id,
                'user_id' => $user->id,
                'from_mm' => $desk->current_height,
                'to_mm' => $height,
                'reason' => 'preset',
            ]);
        });

        $label = $validated['preset'] === 'sitting' ? 'sitting' : 'standing';

        return back()->with('status', "Desk target set to your {$label} height.");
    }

    private function activeSession(Request $request): ?PlaySession
    {
        return $request->user()
            ->playSessions()
            ->with('desk')
            ->where('status', 'active')
            ->whereNull('ended_at')
            ->where('started_at', '<=', now())
            ->where('ends_at', '>', now())
            ->latest('started_at')
            ->first();
    }
}
