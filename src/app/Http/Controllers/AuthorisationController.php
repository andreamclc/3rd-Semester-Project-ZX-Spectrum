<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class AuthorisationController extends Controller
{
    public function __invoke($rfid)
    {
        // 1. Find the user_id belonging to this RFID card
        $cardUser = DB::select(
            'SELECT user_id 
            FROM cards 
            WHERE uid = :rfid', 
            ['rfid' => $rfid]
        );

        if (empty($cardUser)) {
            return response()->json(['user_id' => "", 'access' => false]);
        }

        $userId = $cardUser[0]->user_id;

        // 2. Check if that user_id is currently in the active schedule
        $now = now()->format('Y-m-d H:i:s');

        $activeSchedule = DB::select(
            'SELECT user_id
            FROM bookings
            WHERE starts_at <= :time_start
            AND ends_at > :time_end
            AND user_id = :user_id',
            [
                'time_start' => $now,
                'time_end'   => $now,
                'user_id'    => $userId,
            ]
        );

        // 3. Return true if they are scheduled right now, false otherwise
        $isScheduled = !empty($activeSchedule);

        return response()->json(
            [
                'user_id' => $userId,
                'access' => $isScheduled
            ]
        );
    }
}