<?php

namespace App\Http\Controllers;

use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function index(Request $request): View
    {
        $this->denyStaff($request);

        $members = TeamMember::query()->orderBy('position')->get();

        return view('about', compact('members'));
    }

    public function faqs(Request $request): View
    {
        $this->denyStaff($request);

        return view('faqs');
    }

    public function updateTeamMembers(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate([
            'members' => ['required', 'array'],
            'members.*.id' => ['required', 'integer', 'distinct', 'exists:team_members,id'],
            'members.*.description' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ($validated['members'] as $member) {
                TeamMember::query()->whereKey($member['id'])->firstOrFail()->update([
                    'description' => $member['description'],
                ]);
            }
        });

        return back()->with('status', 'Team members have been updated.');
    }

    private function denyStaff(Request $request): void
    {
        abort_if(
            $request->user() !== null
            && in_array($request->user()->role, ['manager', 'cleaning'], true),
            403
        );
    }
}