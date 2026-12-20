<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\DeskClient;
use App\Models\Desk;

class CheckOutController extends Controller
{
    public function __invoke($userID)
    {
        // Get the desk where the user is currently checked in
        $now = now()->format('Y-m-d H:i:s');

        $deskID = DB::select(
            'SELECT desk_id 
            FROM bookings
            WHERE starts_at <= :time_start
            AND ends_at > :time_end
            AND user_id = :user_id',
            [
                'time_start' => $now,
                'time_end'   => $now,
                'user_id'    => $userID
            ]
        );

        if (empty($deskID)) {
            return response()->json(['success' => false, 'error' => 'deskID is empty']);
        }

        $deskID = $deskID[0]->desk_id;

        $maxHeight = DB::select(
            'SELECT max_height
            FROM desks
            WHERE id = :desk_id',
            ['desk_id' => $deskID]
        );

        if (empty($maxHeight)) {
            return response()->json(['success' => false, 'error' => 'maxHeight is empty']);
        }

        $maxHeight = $maxHeight[0]->max_height;

        $desk = Desk::find($deskID);

        if (!$desk) {
            return response()->json(['success' => false, 'error' => 'Desk not found.']);
        }

        try {
            $deskClient = new DeskClient();
            $desk->target_height = (int) $maxHeight;
            
            $deskClient->moveTo($desk, $maxHeight);  // move to top
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }

        return response()->json(['success' => true, 'error' => '']);
    }
}