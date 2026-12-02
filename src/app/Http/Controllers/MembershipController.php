<?php

namespace App\Http\Controllers;

use App\Models\MembershipPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MembershipController extends Controller
{
    public function index(Request $request): View
    {
        abort_if(
            $request->user() && in_array($request->user()->role, ['manager', 'cleaning'], true),
            403
        );

        $plans = MembershipPlan::query()->orderBy('id')->get();

        return view('memberships', compact('plans'));
    }

    public function updatePrices(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate([
            'prices' => ['required', 'array:one_time,weekly,monthly'],
            'prices.one_time' => ['required', 'integer', 'min:0', 'max:100000'],
            'prices.weekly' => ['required', 'integer', 'min:0', 'max:100000'],
            'prices.monthly' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ($validated['prices'] as $slug => $price) {
                MembershipPlan::query()
                    ->where('slug', $slug)
                    ->firstOrFail()
                    ->update(['price' => $price]);
            }
        });

        return back()->with('status', 'Membership prices have been updated.');
    }
}
