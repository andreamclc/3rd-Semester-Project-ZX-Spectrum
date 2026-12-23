<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class TimeExtentionController extends Controller
{
    public function __invoke($PicoAtDeskID, $userID)
    {
        $now = now()->format('Y-m-d H:i:s');

        $bookingID = DB::select(
            'SELECT id
            FROM bookings
            WHERE starts_at <= :time_start
            AND ends_at > :time_end
            AND user_id = :user_id
            AND desk_id = :PicoAtDeskID
            AND status = "active"',
            [
                'time_start' => $now,
                'time_end'   => $now,
                'user_id'    => $userID,
                'PicoAtDeskID' => $PicoAtDeskID
            ]
        );

        if (empty($bookingID)) {
            return response()->json(['ends_at' => 0]);
        }

        $bookingID = $bookingID[0]->id;

        if ($bookingID == "NULL") {
            return response()->json(['ends_at' => 0]);
        }

        $endsAt = DB::select(
            'SELECT UNIX_TIMESTAMP(ends_at) AS ends_at
            FROM bookings
            WHERE id = :bookingID',
            [
                'bookingID' => $bookingID,
            ]
        );

        if (empty($endsAt)) {
            return response()->json(['ends_at' => 0]);
        }

        $endsAt = $endsAt[0]->ends_at;

        if ($endsAt == "NULL") {
            return response()->json(['ends_at' => 0]);
        }

        return response()->json(['ends_at' => $endsAt]);
    }
}
