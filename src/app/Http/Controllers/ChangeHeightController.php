<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AuthorisationController extends Controller
{
    public function __invoke($$userID)
    {
        // Get the desk where the user is currently checked in
        $now = now()->format('Y-m-d H:i:s');

        $deskID = DB::select(
            'SELECT desk_id 
            FROM play_sessions
            WHERE started_at <= :time_start
            AND ends_at > :time_end
            AND user_id = :user_id',
            [
                'time_start' => $now,
                'time_end'   => $now,
                'user_id'    => $userID,
            ]
        );

        if (empty($deskID)) {
            return response()->json(['success' => false, 'error' => 'deskID is empty']);
        }
        
        $deskInfo = desk($deskID);

        if (empty($deskInfo)) {
            return response()->json(['success' => false, 'error' => 'deskInfo is empty']);
        }

        $currHeight = $deskInfo[0]->current_height;

        $userHeights = DB::select(
            'SELECT sitting_mm, standing_mm
            FROM users
            WHERE user_id = :user_id',
            [
                'user_id'    => $userID,
            ]
        );

        if (empty($userHeights)) {
            return response()->json(['success' => false, 'error' => 'userHeights is empty']);
        }

        $sittingHeight = $userHeights[0]->sititng_mm;
        $standingHeight = $userHeights[0]->standing_mm;

        try {
            if ($currHeight == $sittingHeight) {
                moveTo(Desk $deskID, int $standingHeight);
            } elseif ($currHeight == $standingHeight) {
                moveTo(Desk $deskID, int $sittingHeight);
            } else {
                moveTo(Desk $deskID, int $sittingHeight);  // if desk is in an unexpected position, default to sitting height
            }
        } catch {
            return response()->json(['success' => false, 'error' => 'Eror moving desk.']);
        }

        return response()->json(['success' => true, 'error' => '']);
    }
}