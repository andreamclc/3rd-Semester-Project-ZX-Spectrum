<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AuthorisationController extends Controller
{
    public function __invoke($userID)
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

        // by default desk sets to sitting height at check in
        $sittingHeight = DB::select(
            'SELECT sitting_mm
            FROM users
            WHERE user_id = :userID',
            [
                'userID'    => $userID,
            ]
        );

        if (empty($sittingHeight)) {
            return response()->json(['success' => false, 'error' => 'maxHeight is empty']);
        }

        try {
            moveTo(Desk $deskID, int $sittingHeight);  // move to top
        } catch {
            return response()->json(['success' => false, 'error' => 'Eror moving desk.']);
        }

        return response()->json(['success' => true, 'error' => '']);
    }
}