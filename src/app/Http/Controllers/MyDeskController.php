<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CleanerDeskPreference;
use App\Models\Desk;
use App\Models\PlaySession;
use App\Services\DeskClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MyDeskController extends Controller
{
    public function show(Request $request): View
    {
        if (in_array($request->user()->role, ['admin', 'manager'], true)) {
            $bookings = Booking::query()
                ->with(['desk', 'user'])
                ->orderBy('starts_at')
                ->get();

            return view('admin-home', compact('bookings'));
        }

        if ($request->user()->role === 'cleaning') {
            $desks = Desk::query()->orderBy('name')->get();
            $preferences = CleanerDeskPreference::query()
                ->where('user_id', $request->user()->id)
                ->get()
                ->keyBy('desk_id');

            return view('cleaner-home', compact('desks', 'preferences'));
        }

        $session = $this->activeSession($request);
        $now = now();
        $bookings = $request->user()
            ->bookings()
            ->with('desk:id,name')
            ->orderByDesc('starts_at')
            ->get();

        return view('my-desk', compact('session', 'bookings', 'now'));
    }

    public function saveCleaningHeights(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'cleaning', 403);

        $validated = $request->validate([
            'heights' => ['required', 'array'],
            'heights.*' => ['required', 'numeric', 'decimal:0,1'],
        ]);

        $desks = Desk::query()->orderBy('id')->get();
        $submittedIds = array_map('strval', array_keys($validated['heights']));
        $deskIds = array_map('strval', $desks->modelKeys());
        sort($submittedIds);
        sort($deskIds);

        if ($submittedIds !== $deskIds) {
            throw ValidationException::withMessages([
                'heights' => 'Choose a cleaning height for every table.',
            ]);
        }

        $preferences = [];
        foreach ($desks as $desk) {
            $height = (int) round((float) $validated['heights'][$desk->id] * 10);

            if ($height < $desk->min_height || $height > $desk->max_height) {
                throw ValidationException::withMessages([
                    "heights.{$desk->id}" => 'Choose a height within this table’s fixed range.',
                ]);
            }

            $preferences[] = [
                'user_id' => $request->user()->id,
                'desk_id' => $desk->id,
                'height_mm' => $height,
            ];
        }

        DB::transaction(function () use ($preferences): void {
            foreach ($preferences as $preference) {
                CleanerDeskPreference::query()->updateOrCreate(
                    [
                        'user_id' => $preference['user_id'],
                        'desk_id' => $preference['desk_id'],
                    ],
                    ['height_mm' => $preference['height_mm']]
                );
            }
        });

        return back()->with('status', 'Your cleaning heights have been saved for every table.');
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

    public function moveToPreset(Request $request, DeskClient $deskClient): RedirectResponse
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

        if ($desk->linak_id !== null && $deskClient->moveTo($desk, $height) === null) {
            return back()->withErrors([
                'preset' => 'The desk is not answering, try again later.',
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
